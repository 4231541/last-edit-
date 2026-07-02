@extends('layouts.app')

@section('title', app()->getLocale() === 'ar' ? 'إشعاراتي' : 'My Notifications')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">
            {{ app()->getLocale() === 'ar' ? 'إشعاراتي' : 'My Notifications' }}
            @if($unreadCount > 0)
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; background: var(--danger); color: white; border-radius: 50%; font-size: 11px; font-weight: 700; margin-inline-start: 6px; vertical-align: middle;">
                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
            </span>
            @endif
        </h1>
        <p class="page-subtitle">{{ app()->getLocale() === 'ar' ? 'تأكيدات الحجز وتحديثات الدور والإشعارات الطبية' : 'Booking confirmations, queue updates, and medical notifications' }}</p>
    </div>
    @if($unreadCount > 0)
    <form action="{{ route('patient.notifications.read-all') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-outline">
            <i class="ph-bold ph-checks"></i>
            <span>{{ app()->getLocale() === 'ar' ? 'قراءة الكل' : 'Mark all read' }}</span>
        </button>
    </form>
    @endif
</div>

@if($notifications->isEmpty())
<div class="card" style="padding: 64px; text-align: center; color: var(--text-muted);">
    <i class="ph ph-bell-slash" style="font-size: 48px; display: block; margin-bottom: 16px; opacity: .3;"></i>
    <div style="font-size: 16px; font-weight: 600; margin-bottom: 8px;">
        {{ app()->getLocale() === 'ar' ? 'لا توجد إشعارات' : 'No notifications yet' }}
    </div>
</div>
@else
<div class="card">
    @foreach($notifications as $notif)
    <div id="notif-{{ $notif->id }}"
         style="display: flex; align-items: flex-start; gap: 14px; padding: 16px 20px; border-bottom: 1px solid var(--border-color); transition: background .2s;
                {{ ! $notif->is_read ? 'background: rgba(59,130,246,.04);' : '' }}">

        {{-- Icon --}}
        <div style="font-size: 22px; flex-shrink: 0; margin-top: 2px;">
            @if($notif->type === 'appointment') 📅
            @elseif($notif->type === 'payment')  💰
            @else 🔔
            @endif
        </div>

        {{-- Content --}}
        <div style="flex: 1; min-width: 0;">
            <div style="font-weight: {{ $notif->is_read ? '500' : '700' }}; font-size: 13px; color: var(--text-primary);">
                {{ $notif->title }}
            </div>
            @if($notif->message)
            <div style="font-size: 12px; color: var(--text-muted); margin-top: 3px; line-height: 1.5;">
                {{ $notif->message }}
            </div>
            @endif
            <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">
                {{ $notif->created_at?->diffForHumans() }}
            </div>
        </div>

        {{-- Unread dot + mark read button --}}
        <div style="display: flex; align-items: center; gap: 8px; flex-shrink: 0;">
            @if(! $notif->is_read)
            <span style="width: 8px; height: 8px; border-radius: 50%; background: var(--primary); flex-shrink: 0;"></span>
            <button onclick="markRead({{ $notif->id }}, this)"
                    style="background: none; border: none; font-size: 11px; color: var(--primary); cursor: pointer; padding: 4px 8px; border-radius: var(--radius-sm);">
                {{ app()->getLocale() === 'ar' ? 'قراءة' : 'Mark read' }}
            </button>
            @endif
        </div>
    </div>
    @endforeach
</div>

@if($notifications->hasPages())
<div style="margin-top: 16px;">{{ $notifications->links() }}</div>
@endif
@endif
@endsection

@push('scripts')
<script>
async function markRead(id, btn) {
    await fetch(`/patient/notifications/${id}/read`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json',
        },
    });
    const row = document.getElementById(`notif-${id}`);
    if (row) row.style.background = '';
    const dot = btn?.previousElementSibling;
    if (dot) dot.remove();
    btn?.remove();
}
</script>
@endpush
