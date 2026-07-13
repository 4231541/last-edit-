<?php

use App\Models\core\Appointment;
use App\Models\core\Clinic;
use App\Models\core\Consultation;
use App\Models\core\Doctor;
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
        'is_paid' => false,
        'total_price' => 0,
    ]);

    $this->actingAs($this->user);
});

// ── 1. Diagnosis capitalization ──────────────────────────────────────────────
it('capitalizes the first letter of each Latin word when saving a diagnosis', function () {
    $this->postJson(route('clinic.consultations.diagnoses.store'), ['name' => 'acute tonsillitis'])
        ->assertOk()
        ->assertJsonPath('name', 'Acute Tonsillitis');

    $this->assertDatabaseHas('diagnoses', [
        'clinic_id' => $this->clinic->id,
        'name' => 'Acute Tonsillitis',
    ]);
});

it('leaves Arabic diagnoses and existing capitals untouched', function () {
    $this->postJson(route('clinic.consultations.diagnoses.store'), ['name' => 'التهاب الحلق مع DM'])
        ->assertOk()
        ->assertJsonPath('name', 'التهاب الحلق مع DM');
});

it('capitalizes the diagnosis stored on the consultation itself', function () {
    $this->post(route('clinic.consultations.store', $this->appointment), [
        'diagnosis' => 'viral fever; mild cough',
    ])->assertRedirect();

    $this->assertDatabaseHas('consultations', [
        'appointment_id' => $this->appointment->id,
        'diagnosis' => 'Viral Fever; Mild Cough',
    ]);
});

// ── 2. Payment auto-calculates the price by booking type ─────────────────────
it('auto-calculates the consultation price by booking type when marking paid', function () {
    $this->doctor->update(['price' => 200, 'followup_price' => 120]);
    $this->appointment->update(['type' => 'consultation', 'total_price' => 0]);

    $this->post(route('clinic.appointments.mark-paid', $this->appointment))
        ->assertRedirect();

    $this->assertDatabaseHas('appointments', [
        'id' => $this->appointment->id,
        'is_paid' => true,
        'total_price' => 200,
    ]);
});

it('auto-calculates the follow-up price by booking type when marking paid', function () {
    $this->doctor->update(['price' => 200, 'followup_price' => 120]);
    $this->appointment->update(['type' => 'followup', 'total_price' => 0]);

    $this->post(route('clinic.appointments.mark-paid', $this->appointment))
        ->assertRedirect();

    $this->assertDatabaseHas('appointments', [
        'id' => $this->appointment->id,
        'is_paid' => true,
        'total_price' => 120,
    ]);
});

// ── 4. Patient Medical History step always renders first ─────────────────────
it('always renders the patient medical history step on the consultation page', function () {
    $this->get(route('clinic.consultations.create', $this->appointment))
        ->assertOk()
        ->assertSee('id="block-history"', false)
        ->assertSee(__('clinic.consultations.patient_medical_history'), false);
});

// ── 3. Previous diagnoses appear as one-click quick picks ────────────────────
it('shows the patient previous diagnoses as quick-pick chips', function () {
    Consultation::create([
        'appointment_id' => $this->appointment->id,
        'patient_id' => $this->patient->id,
        'doctor_id' => $this->doctor->id,
        'clinic_id' => $this->clinic->id,
        'diagnosis' => 'Hypertension',
    ]);

    $this->get(route('clinic.consultations.create', $this->appointment))
        ->assertOk()
        ->assertSee('dx-quick-chip', false)
        ->assertSee(__('clinic.consultations.patient_previous_diagnoses'), false)
        ->assertSee('Hypertension', false);
});
