<?php

namespace App\Services;

use App\Models\core\Appointment;
use App\Models\core\Patient;
use App\Models\core\PatientHistory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class PatientHistoryService
{
    /**
     * List patient history records with optional search and doctor filter.
     *
     * @param  array<string, mixed>  $filters
     */
    public function listForPatient(Patient $patient, array $filters = []): LengthAwarePaginator
    {
        $query = PatientHistory::query()
            ->where('patient_id', $patient->id)
            ->with(['doctor:id,name,arabic_name', 'visit:id,appointment_date'])
            ->latest();

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where('history_text', 'like', '%'.$search.'%');
        }

        if (! empty($filters['doctor_id'])) {
            $query->where('doctor_id', $filters['doctor_id']);
        }

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * @return Collection<int, PatientHistory>
     */
    public function recentForPatient(int $patientId, int $limit = 50): Collection
    {
        return PatientHistory::query()
            ->where('patient_id', $patientId)
            ->with(['doctor:id,name,arabic_name', 'visit:id,appointment_date'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * @return SupportCollection<int, string>
     */
    public function suggestions(string $query, int $patientId, int $clinicId, int $limit = 15): SupportCollection
    {
        $term = trim($query);

        if ($term === '') {
            return collect();
        }

        return PatientHistory::query()
            ->where('history_text', 'like', '%'.$term.'%')
            ->where(function ($builder) use ($patientId, $clinicId) {
                $builder->where('patient_id', $patientId)
                    ->orWhereHas('patient', fn ($patientQuery) => $patientQuery->where('clinic_id', $clinicId));
            })
            ->orderByRaw('CASE WHEN patient_id = ? THEN 0 ELSE 1 END', [$patientId])
            ->select('history_text')
            ->distinct()
            ->limit($limit)
            ->pluck('history_text')
            ->values();
    }

    public function store(array $data): PatientHistory
    {
        return DB::transaction(fn () => PatientHistory::create($data));
    }

    /**
     * @param  array<int, array{history_text: string}>  $histories
     * @return Collection<int, PatientHistory>
     */
    public function bulkStoreForVisit(Appointment $visit, int $doctorId, array $histories): Collection
    {
        return DB::transaction(function () use ($visit, $doctorId, $histories) {
            $created = new Collection;

            foreach ($histories as $history) {
                $text = trim($history['history_text'] ?? '');

                if ($text === '') {
                    continue;
                }

                $created->push(PatientHistory::create([
                    'patient_id' => $visit->patient_id,
                    'visit_id' => $visit->id,
                    'doctor_id' => $doctorId,
                    'history_text' => $text,
                ]));
            }

            return $created;
        });
    }
}
