<?php

use App\Models\core\Appointment;
use App\Models\core\Clinic;
use App\Models\core\Consultation;
use App\Models\core\Doctor;
use App\Models\core\Medication;
use App\Models\core\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->clinic = Clinic::factory()->create();
    $this->user = User::factory()->create(['role' => 'doctor', 'clinic_id' => $this->clinic->id]);
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id]);
    $this->doctor->clinics()->attach($this->clinic->id, ['role' => 'doctor']);

    $this->patient = Patient::factory()->create(['clinic_id' => $this->clinic->id]);
    $this->appointment = Appointment::factory()->create([
        'clinic_id' => $this->clinic->id,
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
    ]);

    $this->actingAs($this->user);
});

it('stores a diagnosis for the clinic', function () {
    $response = $this->postJson(route('clinic.consultations.diagnoses.store'), [
        'name' => 'Acute Tonsillitis',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['id', 'name'])
        ->assertJsonPath('name', 'Acute Tonsillitis');

    $this->assertDatabaseHas('diagnoses', [
        'clinic_id' => $this->clinic->id,
        'name' => 'Acute Tonsillitis',
    ]);
});

it('searches medications for the consultation doctor', function () {
    Medication::create(['name' => 'Panadol 500mg', 'created_by' => $this->doctor->id]);

    $response = $this->getJson(route('clinic.medications.search', [
        'search' => 'Panadol',
        'doctor_id' => $this->doctor->id,
    ]));

    $response->assertOk()
        ->assertJsonFragment(['name' => 'Panadol 500mg']);
});

it('stores a medication using appointment doctor context', function () {
    $response = $this->postJson(route('clinic.medications.store'), [
        'name' => 'Augmentin 625mg',
        'doctor_id' => $this->doctor->id,
    ]);

    $response->assertOk()
        ->assertJsonPath('name', 'Augmentin 625mg');

    $this->assertDatabaseHas('medications', [
        'name' => 'Augmentin 625mg',
        'created_by' => $this->doctor->id,
    ]);
});

it('renders consultation create page with working diagnosis and medication actions', function () {
    $response = $this->get(route('clinic.consultations.create', $this->appointment));

    $response->assertOk()
        ->assertSee('data-action="add-dx"', false)
        ->assertSee('data-action="add-med"', false)
        ->assertSee('function addDxFromInput()', false)
        ->assertSee('function addNewMedRow()', false);
});

it('renders clinic and clinicone logos on prescription print view', function () {
    $consultation = Consultation::create([
        'appointment_id' => $this->appointment->id,
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'clinic_id' => $this->clinic->id,
        'diagnosis' => 'Test',
    ]);

    $response = $this->get(route('clinic.prescriptions.print', $consultation));

    $response->assertOk()
        ->assertSee('rx-print-header', false)
        ->assertSee('rx-print-logos', false);
});
