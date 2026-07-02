<?php

namespace App\Http\Controllers\Api\v1\Clinic;

use App\Http\Controllers\Controller;
use App\Models\core\ClinicNotification;
use App\Models\Scopes\ClinicScope;
use App\Models\User;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use HttpResponses;

    /** List paginated notifications. Patients see only their own; clinic staff see clinic-wide. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role === User::ROLE_PATIENT) {
            return $this->patientNotifications($request, $user);
        }

        $clinicId = $this->resolveClinicId($request);

        $base = ClinicNotification::withoutGlobalScope(ClinicScope::class)
            ->where('clinic_id', $clinicId)
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('user_id'));

        $notifications = (clone $base)->latest()->paginate($request->integer('per_page', 20));

        return $this->success([
            'data' => $notifications->items(),
            'unread' => (clone $base)->where('is_read', false)->count(),
            'total' => $notifications->total(),
            'current_page' => $notifications->currentPage(),
            'last_page' => $notifications->lastPage(),
        ]);
    }

    /** Mark a single notification as read. */
    public function markRead(int $id, Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role === User::ROLE_PATIENT) {
            $notification = ClinicNotification::withoutGlobalScope(ClinicScope::class)
                ->where('id', $id)
                ->where('user_id', $user->id)
                ->firstOrFail();
        } else {
            $clinicId = $this->resolveClinicId($request);
            $notification = ClinicNotification::withoutGlobalScope(ClinicScope::class)
                ->where('clinic_id', $clinicId)
                ->where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('user_id'))
                ->findOrFail($id);
        }

        $notification->markAsRead();

        return $this->success(null, 'Notification marked as read.');
    }

    /** Mark all notifications as read. */
    public function markAllRead(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = ClinicNotification::withoutGlobalScope(ClinicScope::class)->where('is_read', false);

        if ($user->role === User::ROLE_PATIENT) {
            $query->where('user_id', $user->id);
        } else {
            $clinicId = $this->resolveClinicId($request);
            $query->where('clinic_id', $clinicId)
                ->where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('user_id'));
        }

        $query->update(['is_read' => true, 'read_at' => now()]);

        return $this->success(null, 'All notifications marked as read.');
    }

    /** Unread count (for badge polling). */
    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->role === User::ROLE_PATIENT) {
            $count = ClinicNotification::withoutGlobalScope(ClinicScope::class)
                ->where('user_id', $user->id)
                ->where('is_read', false)
                ->count();
        } else {
            $clinicId = $this->resolveClinicId($request);
            $count = ClinicNotification::withoutGlobalScope(ClinicScope::class)
                ->where('clinic_id', $clinicId)
                ->where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('user_id'))
                ->where('is_read', false)
                ->count();
        }

        return $this->success(['count' => $count]);
    }

    private function patientNotifications(Request $request, $user): JsonResponse
    {
        $notifications = ClinicNotification::withoutGlobalScope(ClinicScope::class)
            ->where('user_id', $user->id)
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return $this->success([
            'data' => $notifications->items(),
            'unread' => ClinicNotification::withoutGlobalScope(ClinicScope::class)->where('user_id', $user->id)->where('is_read', false)->count(),
            'total' => $notifications->total(),
            'current_page' => $notifications->currentPage(),
            'last_page' => $notifications->lastPage(),
        ]);
    }

    private function resolveClinicId(Request $request): int
    {
        $user = $request->user();

        $clinicId = $user?->clinic_id
            ?? $user?->doctor?->clinics()->value('clinics.id');

        abort_if(! $clinicId, 403, 'No clinic context found for this user.');

        return (int) $clinicId;
    }
}
