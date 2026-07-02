<?php

namespace App\Support;

use App\Models\core\Clinic;
use App\Models\core\Consultation;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PrescriptionPresenter
{
    /** @var array<string, string> */
    public const INVESTIGATION_LABELS = [
        'cbc' => 'cbc',
        'pt_ptt_inr' => 'pt.ptt.INR',
        'rbs' => 'RBS',
        'abo_rh' => 'Abo & RH',
        'tsh' => 'Tsh',
        'urina' => 'Urina',
    ];

    public function __construct(
        public Consultation $consultation,
        public ?Clinic $clinic = null,
    ) {}

    public static function make(Consultation $consultation, ?Clinic $clinic = null): self
    {
        $consultation->loadMissing(['patient', 'doctor', 'medicationRecords', 'clinic']);

        return new self($consultation, $clinic ?? $consultation->clinic);
    }

    public function isDetailedHistory(): bool
    {
        $history = $this->parseDetailedHistory();

        return is_array($history) && ($history['is_detailed_history'] ?? false) === true;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function parseDetailedHistory(): ?array
    {
        $symptoms = $this->consultation->symptoms;

        if (empty($symptoms)) {
            return null;
        }

        $trimmed = trim($symptoms);

        if (! str_starts_with($trimmed, '{') || ! str_ends_with($trimmed, '}')) {
            return null;
        }

        $decoded = json_decode($trimmed, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function plainSymptoms(): ?string
    {
        if ($this->isDetailedHistory()) {
            return null;
        }

        $symptoms = $this->consultation->symptoms;

        return filled($symptoms) ? $symptoms : null;
    }

    /**
     * @return array<int, array{label: string, value: string}>
     */
    public function historyFields(): array
    {
        $history = $this->parseDetailedHistory();

        if (! is_array($history)) {
            return [];
        }

        $fields = [];

        $simpleFields = [
            'married_since'       => 'Married since',
            'gplad'               => 'GPLAD',
            'lmp'                 => 'LMP',
            'edd'                 => 'EDD',
            'present_history'     => 'Present History',
            'medications_history' => 'Medications History',
            'past_history'        => 'Past History',
            'surgical_history'    => 'Surgical History',
            'residency'           => 'Residency',
            'consanguinity'       => 'Consanguinity',
            'notes'               => 'Notes',
        ];

        foreach ($simpleFields as $key => $label) {
            $this->appendField($fields, $label, $history[$key] ?? null);
        }

        $this->appendField($fields, 'Husband age', $history['husband_age'] ?? null);
        $this->appendField($fields, 'Husband job', $history['husband_job'] ?? null);

        $bp = $history['blood_pressure'] ?? $history['bp'] ?? $this->consultation->bp;
        $weight = $history['weight'] ?? $this->consultation->weight;

        $this->appendField($fields, 'Blood pressure', $bp);
        $this->appendField($fields, 'Weight', filled($weight) ? $weight.' kg' : null);

        return $fields;
    }

    public function investigations(): array
    {
        $history = $this->parseDetailedHistory();
        $raw = [];

        if (is_array($history['investigations'] ?? null)) {
            $raw = $history['investigations'];
        } elseif (is_array($this->consultation->dynamic_data['investigations'] ?? null)) {
            $raw = $this->consultation->dynamic_data['investigations'];
        }

        $items = [];

        if (array_is_list($raw)) {
            // New format: sequential array of selected investigation names
            foreach ($raw as $val) {
                if (is_string($val) && filled($val)) {
                    $items[] = [
                        'key' => strtolower(str_replace(' ', '_', $val)),
                        'label' => $val,
                        'checked' => true,
                    ];
                }
            }
        } else {
            // Old format: associative array of keys to boolean
            foreach ($raw as $key => $val) {
                if ($val) {
                    $label = self::INVESTIGATION_LABELS[$key] ?? $key;
                    $items[] = [
                        'key' => $key,
                        'label' => $label,
                        'checked' => true,
                    ];
                }
            }
        }

        return $items;
    }

    public function hasInvestigationsSection(): bool
    {
        // Show investigations box if detailed history OR if any investigation was selected in dynamic_data
        if ($this->isDetailedHistory()) {
            return true;
        }

        $raw = $this->consultation->dynamic_data['investigations'] ?? [];

        return is_array($raw) && count(array_filter($raw)) > 0;
    }

    public function patientAddress(): ?string
    {
        return filled($this->consultation->patient->address)
            ? $this->consultation->patient->address
            : null;
    }

    public function nextVisit(): ?string
    {
        $date = $this->consultation->next_visit;

        if (! $date) {
            return null;
        }

        return $date->format('Y-m-d');
    }

    public function nextVisitNote(): ?string
    {
        return filled($this->consultation->next_visit_note)
            ? $this->consultation->next_visit_note
            : null;
    }

    public function tenantLogoUrl(): ?string
    {
        if ($url = $this->clinic?->logoUrl()) {
            return $url;
        }

        $photo = $this->consultation->doctor?->photo_path;

        return $photo ? asset('storage/'.$photo) : null;
    }

    public function doctorPhotoPath(): ?string
    {
        return $this->consultation->doctor?->photo_path;
    }

    public function doctorInitials(): string
    {
        $name = $this->consultation->doctor?->name ?? 'Dr';

        return mb_substr($name, 0, 2);
    }

    public function primaryColor(): string
    {
        return $this->clinic?->primaryColor() ?? '#2A7F62';
    }

    /**
     * @return Collection<int, object|array<string, mixed>>
     */
    public function medications(): Collection
    {
        if ($this->consultation->medicationRecords->isNotEmpty()) {
            return $this->consultation->medicationRecords->sortBy('sort_order')->values();
        }

        return collect($this->consultation->medications ?? []);
    }

    /**
     * @return array<int, array{label: string, value: string}>
     */
    public function vitals(): array
    {
        $consultation = $this->consultation;

        $map = [
            'BP' => filled($consultation->bp) ? $consultation->bp.' mmHg' : null,
            'Temp' => filled($consultation->temp) ? $consultation->temp.' °C' : null,
            'Pulse' => filled($consultation->pulse) ? $consultation->pulse.' bpm' : null,
            'HR' => filled($consultation->hr) ? $consultation->hr.' bpm' : null,
            'RR' => filled($consultation->rr) ? $consultation->rr.' /min' : null,
            'SpO2' => filled($consultation->spo2) ? $consultation->spo2.' %' : null,
            'Weight' => filled($consultation->weight) ? $consultation->weight.' kg' : null,
            'Height' => filled($consultation->height) ? $consultation->height.' cm' : null,
        ];

        $vitals = [];

        foreach ($map as $label => $value) {
            if (filled($value)) {
                $vitals[] = ['label' => $label, 'value' => $value];
            }
        }

        return $vitals;
    }

    public function patientAge(): int|string
    {
        $patient = $this->consultation->patient;

        if ($patient->birth_date) {
            return Carbon::parse($patient->birth_date)->age;
        }

        return $patient->age ?? '—';
    }

    public function patientGender(): string
    {
        return match ($this->consultation->patient->gender) {
            'male' => 'Male',
            'female' => 'Female',
            default => ucfirst((string) ($this->consultation->patient->gender ?? '—')),
        };
    }

    public function recordId(): string
    {
        return '#'.str_pad((string) $this->consultation->id, 6, '0', STR_PAD_LEFT);
    }

    public function clinicName(): string
    {
        return $this->clinic?->name ?? Setting::get('system_name', 'ClinicOne');
    }

    public function clinicLogoUrl(): ?string
    {
        return $this->clinic?->logoUrl();
    }

    public static function clinicOneLogoUrl(): ?string
    {
        $logo = Setting::get('public_logo');

        return $logo ? asset('uploads/settings/'.$logo) : null;
    }

    public function doctorName(): string
    {
        return $this->consultation->doctor->display_name;
    }

    public function doctorSpecialty(): string
    {
        return $this->consultation->doctor->specialty ?? 'Specialist';
    }

    public function visitDate(): string
    {
        return $this->consultation->created_at->format('Y-m-d');
    }

    public function footerDate(): string
    {
        return $this->visitDate().' | '.$this->clinicName();
    }

    /**
     * @return array{clinic: array{name: string|null}, consultation: array<string, mixed>}
     */
    public function toPrintArray(): array
    {
        $medications = $this->medications()->map(function ($med) {
            if (is_array($med)) {
                return [
                    'name' => $med['name'] ?? '',
                    'dosage' => $med['dosage'] ?? '',
                    'frequency' => $med['frequency'] ?? '',
                    'duration' => $med['duration'] ?? '',
                    'instructions' => $med['instructions'] ?? '',
                ];
            }

            return [
                'name' => $med->name,
                'dosage' => $med->dosage ?? '',
                'frequency' => $med->frequency ?? '',
                'duration' => $med->duration ?? '',
                'instructions' => $med->instructions ?? '',
            ];
        })->values()->all();

        return [
            'clinic' => [
                'name' => $this->clinicName(),
            ],
            'consultation' => [
                'id' => $this->consultation->id,
                'diagnosis' => $this->consultation->diagnosis,
                'symptoms' => $this->consultation->symptoms,
                'treatment' => $this->consultation->treatment,
                'notes' => $this->consultation->notes,
                'created_at' => $this->consultation->created_at?->toIso8601String(),
                'patient' => [
                    'full_name' => $this->consultation->patient->full_name,
                    'age' => $this->patientAge(),
                    'gender' => $this->patientGender(),
                ],
                'doctor' => [
                    'name' => $this->doctorName(),
                    'specialty' => $this->doctorSpecialty(),
                ],
                'vitals' => [
                    'bp' => $this->consultation->bp,
                    'temp' => $this->consultation->temp,
                    'pulse' => $this->consultation->pulse,
                    'hr' => $this->consultation->hr,
                    'rr' => $this->consultation->rr,
                    'spo2' => $this->consultation->spo2,
                    'weight' => $this->consultation->weight,
                    'height' => $this->consultation->height,
                ],
                'medications' => $medications,
            ],
        ];
    }

    /**
     * @param  array<int, array{label: string, value: string}>  $fields
     */
    private function appendField(array &$fields, string $label, mixed $value): void
    {
        if (! filled($value) || $value === '—') {
            return;
        }

        $fields[] = [
            'label' => $label,
            'value' => (string) $value,
        ];
    }
}
