<?php

use App\Http\Controllers\Api\v1\Admin\ClinicController;
use App\Http\Controllers\Api\v1\Admin\DoctorManagementController;
use App\Http\Controllers\Api\v1\Admin\StatsController;
use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\Clinic\AppointmentController;
use App\Http\Controllers\Api\v1\Clinic\ConsultationController;
use App\Http\Controllers\Api\v1\Clinic\DashboardController;
use App\Http\Controllers\Api\v1\Clinic\DoctorScheduleController;
use App\Http\Controllers\Api\v1\Clinic\ExpenseController;
use App\Http\Controllers\Api\v1\Clinic\FavoriteInvestigationController;
use App\Http\Controllers\Api\v1\Clinic\InvestigationController;
use App\Http\Controllers\Api\v1\Clinic\MedicationController;
use App\Http\Controllers\Api\v1\Clinic\NotificationController;
use App\Http\Controllers\Api\v1\Clinic\PatientController;
use App\Http\Controllers\Api\v1\Clinic\PatientHistoryController;
use App\Http\Controllers\Api\v1\Clinic\PrescriptionTemplateController;
use App\Http\Controllers\Api\v1\Clinic\QueueController;
use App\Http\Controllers\Api\v1\Clinic\SettingsController;
use App\Http\Controllers\Api\v1\Clinic\SuggestionRuleController;
use App\Http\Controllers\Api\v1\Patient\PatientPortalController;
use App\Http\Controllers\Api\v1\ProfileController;
use App\Http\Controllers\Api\v1\Public\AppointmentBookingController as PublicBookingController;
use App\Http\Controllers\Api\v1\Public\BloodBankController;
use App\Http\Controllers\Api\v1\Public\DoctorController as PublicDoctorController;
use App\Http\Controllers\Api\v1\Public\ReviewController as PublicReviewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json(['message' => 'pong']);
});

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::post('/forgot-password', [AuthController::class, 'sendOtp'])->middleware('throttle:3,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/refresh-token', [AuthController::class, 'refreshToken']);

Route::middleware(['auth:sanctum', 'check.token.expiry'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // ── Profile (authenticated user) ─────────────────────────────────────────
    Route::prefix('profile')->group(function () {
        Route::get('/', [ProfileController::class, 'show']);
        Route::put('/', [ProfileController::class, 'update']);
        Route::post('/photo', [ProfileController::class, 'updatePhoto']);
        Route::put('/password', [ProfileController::class, 'changePassword']);
    });

    // ── Patient Portal ───────────────────────────────────────────────────────
    Route::prefix('patient')->group(function () {
        Route::get('appointments/{id}/consultation', [PatientPortalController::class, 'consultation']);
        Route::get('consultations/{id}/print', [PatientPortalController::class, 'printData']);
        Route::post('appointments/{id}/reschedule', [PatientPortalController::class, 'reschedule']);
    });

    // ── Patient Medical Histories ────────────────────────────────────────────
    Route::get('patients/{patientId}/histories', [PatientHistoryController::class, 'index']);
    Route::get('histories/suggestions', [PatientHistoryController::class, 'suggestions']);
    Route::post('histories', [PatientHistoryController::class, 'store']);
    Route::post('visits/{visitId}/histories', [PatientHistoryController::class, 'bulkStore']);

    Route::prefix('admin')->group(function () {
        Route::middleware('super_admin')->group(function () {
            Route::apiResource('doctors', DoctorManagementController::class);
            Route::get('stats', [StatsController::class, 'index']);
        });

        Route::apiResource('clinics', ClinicController::class);
    });

    Route::prefix('clinic')->group(function () {
        // ── Dashboard ────────────────────────────────────────────────────────
        Route::get('dashboard', [DashboardController::class, 'index']);

        // ── Patients ─────────────────────────────────────────────────────────
        Route::apiResource('patients', PatientController::class);

        // ── Doctor Schedules ─────────────────────────────────────────────────
        Route::get('schedules', [DoctorScheduleController::class, 'index']);
        Route::post('schedules', [DoctorScheduleController::class, 'store']);
        Route::post('schedules/bulk', [DoctorScheduleController::class, 'bulkSet']);
        Route::delete('schedules/{id}', [DoctorScheduleController::class, 'destroy']);

        // ── Appointments ─────────────────────────────────────────────────────
        Route::get('appointments/available-slots', [AppointmentController::class, 'availableSlots']);
        Route::apiResource('appointments', AppointmentController::class)->only(['index', 'store', 'show']);
        Route::patch('appointments/{id}/cancel', [AppointmentController::class, 'cancel']);
        Route::patch('appointments/{id}/confirm', [AppointmentController::class, 'confirm']);
        Route::patch('appointments/{id}/complete', [AppointmentController::class, 'complete']);

        // ── Queue ────────────────────────────────────────────────────────────
        Route::get('queue/{doctorId}', [QueueController::class, 'show']);
        Route::put('queue/{doctorId}/advance', [QueueController::class, 'advance']);

        // ── Consultations & Diagnoses ────────────────────────────────────────
        Route::get('consultations', [ConsultationController::class, 'index']);
        Route::post('consultations/{appointmentId}', [ConsultationController::class, 'store']);
        Route::get('consultations/{id}', [ConsultationController::class, 'show']);
        Route::get('consultations/{id}/print', [ConsultationController::class, 'printData']);
        Route::get('consultations/{id}/prescription', [ConsultationController::class, 'prescriptionHtml']);
        Route::get('diagnoses', [ConsultationController::class, 'listDiagnoses']);
        Route::post('diagnoses', [ConsultationController::class, 'storeDiagnosis']);

        // ── Medications ──────────────────────────────────────────────────────
        Route::get('medications/search', [MedicationController::class, 'search']);
        Route::post('medications', [MedicationController::class, 'store']);
        Route::post('medications/{medicationId}/favorite', [MedicationController::class, 'toggleFavorite']);

        // ── Investigations & Suggestions ─────────────────────────────────────
        Route::get('investigations', [InvestigationController::class, 'index']);

        Route::get('favorite-investigations', [FavoriteInvestigationController::class, 'index']);
        Route::post('favorite-investigations/toggle', [FavoriteInvestigationController::class, 'toggleFavorite']);

        Route::get('suggestion-rules', [SuggestionRuleController::class, 'index']);
        Route::post('suggestion-rules', [SuggestionRuleController::class, 'store']);
        Route::delete('suggestion-rules/{id}', [SuggestionRuleController::class, 'destroy']);

        // ── Prescription Templates ───────────────────────────────────────────
        Route::get('prescription-templates', [PrescriptionTemplateController::class, 'index']);
        Route::post('prescription-templates', [PrescriptionTemplateController::class, 'store']);
        Route::get('prescription-templates/{id}', [PrescriptionTemplateController::class, 'show']);
        Route::delete('prescription-templates/{id}', [PrescriptionTemplateController::class, 'destroy']);

        // ── Expenses & Stats ─────────────────────────────────────────────────
        Route::apiResource('expenses', ExpenseController::class);
        Route::get('reports', [App\Http\Controllers\Api\v1\Clinic\StatsController::class, 'index']);

        // ── Settings ─────────────────────────────────────────────────────────
        Route::get('settings', [SettingsController::class, 'index']);
        Route::put('settings/prices', [SettingsController::class, 'updatePrices']);
        Route::post('settings/services', [SettingsController::class, 'storeService']);
        Route::delete('settings/services/{id}', [SettingsController::class, 'destroyService']);
        Route::post('settings/branding', [SettingsController::class, 'updateBranding']);
        Route::post('settings/otp/request', [SettingsController::class, 'requestOtp']);
        Route::post('settings/otp/verify', [SettingsController::class, 'verifyOtp']);

        // ── Notifications ────────────────────────────────────────────────────
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
    });
});

Route::prefix('public')->middleware('throttle:120,1')->group(function () {
    Route::get('doctors', [PublicDoctorController::class, 'index']);
    Route::get('doctors/{doctor}', [PublicDoctorController::class, 'show']);
    Route::get('specialties', [PublicDoctorController::class, 'specialties']);
    Route::get('locations', [PublicDoctorController::class, 'locations']);

    Route::prefix('blood-bank')->group(function () {
        // Donor and Blood Request APIs
        Route::get('donors', [BloodBankController::class, 'donors']);
        Route::post('donors', [BloodBankController::class, 'storeDonor']);
        Route::get('requests', [BloodBankController::class, 'requests']);
        Route::post('requests', [BloodBankController::class, 'storeRequest']);
        Route::get('hospitals', [BloodBankController::class, 'getHospitals']);
    });

    Route::get('reviews', [PublicReviewController::class, 'index']);
    Route::post('reviews', [PublicReviewController::class, 'store']);

    Route::get('appointments/available-slots', [PublicBookingController::class, 'availableSlots']);
    Route::post('appointments/book', [PublicBookingController::class, 'store']);
});
