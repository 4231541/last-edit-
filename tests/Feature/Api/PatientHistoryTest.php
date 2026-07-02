<?php

use App\Models\core\Appointment;
use App\Models\core\Clinic;
use App\Models\core\Doctor;
use App\Models\core\Patient;
use App\Models\core\PatientHistory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Clinic::factory()->create();
    $this->user = User::factory()->create(['role' => 'doctor']);
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id]);
    $this->doctor->clinics()->attach($this->clinic->id, ['role' => 'admin']);

    $this->patient = Patient::factory()->create(['clinic_id' => $this->clinic->id]);

    $this->appointment = Appointment::factory()->create([
        'clinic_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'status' => Appointment::STATUS_CONFIRMED,
    ]);

    $this->actingAs($this->user, 'sanctum');
});

it('lists patient medical histories with pagination', function () {
    PatientHistory::factory()->count(3)->create([
        'patient_id' => $this->patient->id,
        'visit_id' => $this->appointment->id,
        'doctor_id' => $this->doctor->id,
        'history_text' => 'Diabetes Mellitus',
    ]);

    $response = $this->getJson("/api/patients/{$this->patient->id}/histories");

    $response->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonCount(3, 'data.histories')
        ->assertJsonPath('data.pagination.total', 3);
});

it('returns history suggestions for patient and clinic records', function () {
    PatientHistory::factory()->create([
        'patient_id' => $this->patient->id,
        'visit_id' => $this->appointment->id,
        'doctor_id' => $this->doctor->id,
        'history_text' => 'Diabetes Type 2',
    ]);

    $otherPatient = Patient::factory()->create(['clinic_id' => $this->clinic->id]);
    $otherAppointment = Appointment::factory()->create([
        'clinic_id' => $this->clinic->id,
        'patient_id' => $otherPatient->id,
        'doctor_id' => $this->doctor->id,
        'start_time' => '11:00:00',
    ]);

    PatientHistory::factory()->create([
        'patient_id' => $otherPatient->id,
        'visit_id' => $otherAppointment->id,
        'doctor_id' => $this->doctor->id,
        'history_text' => 'Family history of diabetes',
    ]);

    $response = $this->getJson('/api/histories/suggestions?q=dia&patient_id='.$this->patient->id);

    $response->assertSuccessful()
        ->assertJsonPath('status', true)
        ->assertJsonStructure(['data' => ['suggestions']]);

    expect($response->json('data.suggestions'))->toContain('Diabetes Type 2');
});

it('creates a single patient history record', function () {
    $payload = [
        'patient_id' => $this->patient->id,
        'visit_id' => $this->appointment->id,
        'doctor_id' => $this->doctor->id,
        'history_text' => 'Hypertension',
    ];

    $response = $this->postJson('/api/histories', $payload);

    $response->assertCreated()
        ->assertJsonPath('status', true)
        ->assertJsonPath('data.history_text', 'Hypertension');

    $this->assertDatabaseHas('patient_histories', [
        'patient_id' => $this->patient->id,
        'visit_id' => $this->appointment->id,
        'history_text' => 'Hypertension',
    ]);
});

it('bulk saves histories for a visit', function () {
    $payload = [
        'histories' => [
            ['history_text' => 'Diabetes'],
            ['history_text' => 'Hypertension'],
        ],
    ];

    $response = $this->postJson("/api/visits/{$this->appointment->id}/histories", $payload);

    $response->assertCreated()
        ->assertJsonPath('status', true);

    $this->assertDatabaseHas('patient_histories', [
        'visit_id' => $this->appointment->id,
        'history_text' => 'Diabetes',
    ]);

    $this->assertDatabaseHas('patient_histories', [
        'visit_id' => $this->appointment->id,
        'history_text' => 'Hypertension',
    ]);
});

it('validates history text on create', function () {
    $response = $this->postJson('/api/histories', [
        'patient_id' => $this->patient->id,
        'visit_id' => $this->appointment->id,
        'doctor_id' => $this->doctor->id,
        'history_text' => 'A',
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['history_text']);
});

it('cannot access histories from another clinic', function () {
    $otherClinic = Clinic::factory()->create();
    $otherPatient = Patient::factory()->create(['clinic_id' => $otherClinic->id]);

    $response = $this->getJson("/api/patients/{$otherPatient->id}/histories");

    $response->assertNotFound();
});

it('saves histories when finishing a web consultation', function () {
    $this->user->update(['clinic_id' => $this->clinic->id]);
    $this->actingAs($this->user);

    $response = $this->post(route('clinic.consultations.store', $this->appointment->id), [
        'symptoms' => ['Fever'],
        'diagnosis' => 'Flu',
        'histories' => [
            'Patient has hypertension.',
            'Previous appendectomy in 2020.',
        ],
    ]);

    $response->assertRedirect();

    $this->assertDatabaseHas('patient_histories', [
        'patient_id' => $this->patient->id,
        'visit_id' => $this->appointment->id,
        'history_text' => 'Patient has hypertension.',
    ]);

    $this->assertDatabaseHas('consultations', [
        'appointment_id' => $this->appointment->id,
        'diagnosis' => 'Flu',
    ]);
});
