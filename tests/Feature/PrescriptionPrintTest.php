<?php

use App\Models\core\Appointment;
use App\Models\core\Clinic;
use App\Models\core\Consultation;
use App\Models\core\ConsultationMedication;
use App\Models\core\Doctor;
use App\Models\core\Patient;
use App\Models\User;
use App\Support\PrescriptionPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Clinic::factory()->create(['name' => 'ClinicOne Medical Center']);
    $this->user = User::factory()->create(['role' => 'doctor', 'clinic_id' => $this->clinic->id]);
    $this->doctor = Doctor::factory()->create([
        'user_id' => $this->user->id,
        'name' => 'Ahmed Suliman',
        'specialty' => 'Pediatric Consultant',
    ]);
    $this->doctor->clinics()->attach($this->clinic->id, ['role' => 'admin']);

    $this->patient = Patient::factory()->create([
        'clinic_id' => $this->clinic->id,
        'full_name' => 'Abdullah Mohammed Ali',
        'age' => 29,
        'gender' => 'male',
    ]);

    $this->appointment = Appointment::factory()->create([
        'clinic_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
    ]);

    $this->consultation = Consultation::create([
        'appointment_id' => $this->appointment->id,
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'clinic_id' => $this->clinic->id,
        'symptoms' => 'Fever, sore throat, and difficulty swallowing.',
        'diagnosis' => 'Acute Tonsillitis',
        'treatment' => 'Rest, warm fluids, and complete the medication course.',
        'notes' => 'Follow up after 5 days if fever persists.',
        'bp' => '120/80',
        'temp' => '38.5',
        'pulse' => '88',
        'rr' => '18',
        'spo2' => '98',
        'weight' => '75',
        'height' => '178',
    ]);

    ConsultationMedication::create([
        'consultation_id' => $this->consultation->id,
        'name' => 'Amoxicillin 500mg',
        'dosage' => '1 Capsule',
        'frequency' => 'Every 8 hours',
        'duration' => '7 Days',
        'instructions' => 'After meals',
        'sort_order' => 1,
    ]);

    $this->actingAs($this->user, 'sanctum');
});

it('detects standard layout when symptoms are plain text', function () {
    $rx = PrescriptionPresenter::make($this->consultation);

    expect($rx->isDetailedHistory())->toBeFalse()
        ->and($rx->plainSymptoms())->toBe('Fever, sore throat, and difficulty swallowing.')
        ->and($rx->patientGender())->toBe('Male')
        ->and($rx->recordId())->toBe('#'.str_pad((string) $this->consultation->id, 6, '0', STR_PAD_LEFT));
});

it('detects detailed history layout from json symptoms', function () {
    $this->consultation->update([
        'symptoms' => json_encode([
            'is_detailed_history' => true,
            'married_since' => '5',
            'gplad' => 'G3P2A0',
            'lmp' => '2026-05-10',
            'edd' => '2027-02-14',
            'medications_history' => 'Folic Acid 800mcg',
            'past_history' => 'No chronic diseases',
            'surgical_history' => 'Appendectomy in 2021',
            'husband_age' => '32',
            'husband_job' => 'Engineer',
            'residency' => 'Cairo',
            'consanguinity' => 'None',
            'investigations' => [
                'cbc' => true,
                'pt_ptt_inr' => false,
                'rbs' => true,
                'abo_rh' => true,
                'tsh' => false,
                'urina' => true,
            ],
        ]),
    ]);

    $rx = PrescriptionPresenter::make($this->consultation->fresh());

    expect($rx->isDetailedHistory())->toBeTrue()
        ->and($rx->plainSymptoms())->toBeNull()
        ->and($rx->historyFields())->not->toBeEmpty()
        ->and($rx->hasInvestigationsSection())->toBeTrue();

    $checked = collect($rx->investigations())->where('checked', true)->pluck('key')->all();
    expect($checked)->toBe(['cbc', 'rbs', 'abo_rh', 'urina']);
});

it('returns print payload matching the specification structure', function () {
    $payload = PrescriptionPresenter::make($this->consultation)->toPrintArray();

    expect($payload)->toHaveKeys(['clinic', 'consultation'])
        ->and($payload['clinic']['name'])->toBe('ClinicOne Medical Center')
        ->and($payload['consultation']['diagnosis'])->toBe('Acute Tonsillitis')
        ->and($payload['consultation']['patient']['full_name'])->toBe('Abdullah Mohammed Ali')
        ->and($payload['consultation']['patient']['gender'])->toBe('Male')
        ->and($payload['consultation']['vitals']['bp'])->toBe('120/80')
        ->and($payload['consultation']['medications'])->toHaveCount(1)
        ->and($payload['consultation']['medications'][0]['name'])->toBe('Amoxicillin 500mg');
});

it('returns prescription print data from clinic api endpoint', function () {
    $response = $this->getJson('/api/clinic/consultations/'.$this->consultation->id.'/print');

    $response->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.clinic.name', 'ClinicOne Medical Center')
        ->assertJsonPath('data.consultation.diagnosis', 'Acute Tonsillitis')
        ->assertJsonPath('data.consultation.patient.gender', 'Male')
        ->assertJsonPath('data.consultation.medications.0.name', 'Amoxicillin 500mg');
});

it('renders standard prescription html with medication plan table', function () {
    $html = view('prescriptions.print', [
        'consultation' => $this->consultation->load(['patient', 'doctor', 'medicationRecords', 'clinic']),
        'rx' => PrescriptionPresenter::make($this->consultation),
    ])->render();

    expect($html)
        ->toContain('rx-print-header')
        ->toContain('Medication Plan')
        ->toContain('Amoxicillin 500mg')
        ->toContain('Clinical Diagnosis');
});

it('renders obgyn prescription html with history column', function () {
    ConsultationMedication::where('consultation_id', $this->consultation->id)->delete();

    $this->consultation->update([
        'symptoms' => json_encode([
            'is_detailed_history' => true,
            'gplad' => 'G3P2A0',
            'lmp' => '2026-05-10',
            'husband_age' => '30',
            'husband_job' => 'Engineer',
            'blood_pressure' => '120/80',
            'weight' => '83',
            'investigations' => ['cbc' => true],
        ]),
        'diagnosis' => 'Proliferative Diabetic Retinopathy',
        'treatment' => 'Follow-up in 4 weeks.',
    ]);

    $html = view('prescriptions.print', [
        'consultation' => $this->consultation->fresh()->load(['patient', 'doctor', 'medicationRecords', 'clinic']),
        'rx' => PrescriptionPresenter::make($this->consultation->fresh()),
    ])->render();

    expect($html)
        ->toContain('rx-print-header')
        ->toContain('rx-inv-dot')
        ->toContain('History')
        ->toContain('Husband age')
        ->toContain('Blood pressure')
        ->toContain('Last diagnosis:')
        ->toContain('Investigations')
        ->toContain('cbc')
        ->toContain('No medications prescribed.');
});
