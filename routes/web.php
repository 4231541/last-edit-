<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\Clinic\AppointmentController;
use App\Http\Controllers\Web\Clinic\ConsultationController;
use App\Http\Controllers\Web\Clinic\ExpenseController;
use App\Http\Controllers\Web\Clinic\MedicationController;
use App\Http\Controllers\Web\Clinic\NotificationController;
use App\Http\Controllers\Web\Clinic\PatientHistoryController;
use App\Http\Controllers\Web\Clinic\QueueController;
use App\Http\Controllers\Web\Clinic\ReportController;
use App\Http\Controllers\Web\Clinic\ScheduleController;
use App\Http\Controllers\Web\Clinic\SettingsController;
use App\Http\Controllers\Web\Clinic\TemplateController;
use App\Http\Controllers\Web\LocaleController;
use App\Http\Controllers\Web\Patient\PatientController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\Public\LandingController;
use App\Http\Controllers\Web\SuperAdmin\AppointmentManagementController;
use App\Http\Controllers\Web\SuperAdmin\BloodBankController;
use App\Http\Controllers\Web\SuperAdmin\ClinicManagementController;
use App\Http\Controllers\Web\SuperAdmin\DashboardController;
use App\Http\Controllers\Web\SuperAdmin\DoctorManagementController;
use App\Http\Controllers\Web\SuperAdmin\DoctorScheduleController;
use App\Http\Controllers\Web\SuperAdmin\PatientManagementController;
use App\Http\Controllers\Web\SuperAdmin\PlanController;
use App\Http\Controllers\Web\SuperAdmin\ReportsController;
use App\Http\Controllers\Web\SuperAdmin\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware('cache.headers:3600')->group(function () {
    Route::get('/', [LandingController::class, 'index'])->name('public.index');
    Route::get('/doctor', [LandingController::class, 'doctor'])->name('public.doctor');
    Route::get('/blood-bank', [LandingController::class, 'bloodBank'])->name('public.blood-bank');
});

Route::get('/locale/{locale}', [LocaleController::class, 'switch'])->name('locale.switch');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate']);

    Route::get('/register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback']);

    Route::get('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.request');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/settings', [ProfileController::class, 'settings'])->name('settings');
    Route::post('/settings', [ProfileController::class, 'updateSystemSettings'])->name('settings.update');

    // Redirection after login
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');

    // Booking requires authentication
    Route::get('/booking', [LandingController::class, 'booking'])->name('public.booking');

    // ── Patient Portal ───────────────────────────────────────────────────────
    Route::prefix('patient')->name('patient.')->middleware('patient.portal')->group(function () {
        Route::get('/dashboard', [PatientController::class, 'dashboard'])->name('dashboard');
        Route::get('/queue/status', [PatientController::class, 'queueStatus'])->name('queue.status');

        // Profile
        Route::get('/profile', [PatientController::class, 'profile'])->name('profile');
        Route::put('/profile', [PatientController::class, 'updateProfile'])->name('profile.update');

        // Appointments
        Route::get('/appointments', [PatientController::class, 'appointments'])->name('appointments');
        Route::get('/appointments/{id}/reschedule', [PatientController::class, 'rescheduleForm'])->name('appointments.reschedule.form');
        Route::patch('/appointments/{id}/reschedule', [PatientController::class, 'reschedule'])->name('appointments.reschedule');

        // Medical history (consultations)
        Route::get('/consultations', [PatientController::class, 'consultations'])->name('consultations');
        Route::get('/consultations/{id}', [PatientController::class, 'showConsultation'])->name('consultations.show');
        Route::get('/consultations/{id}/print', [PatientController::class, 'printPrescription'])->name('prescription.print');
        Route::post('/consultations/{id}/review', [PatientController::class, 'storeReview'])->name('consultations.review');

        // Notifications
        Route::get('/notifications', [PatientController::class, 'notifications'])->name('notifications');
        Route::get('/notifications/check', [PatientController::class, 'checkNotifications'])->name('notifications.check');
        Route::post('/notifications/{id}/read', [PatientController::class, 'markNotificationRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [PatientController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
    });

    // Super Admin Routes
    Route::prefix('admin')->name('admin.')->middleware('super_admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('clinics', ClinicManagementController::class);
        Route::post('clinics/{clinic}/toggle-status', [ClinicManagementController::class, 'toggleStatus'])->name('clinics.toggle-status');
        Route::get('clinics/{clinic}/assign-plan', [ClinicManagementController::class, 'assignPlanForm'])->name('clinics.assign-plan');
        Route::post('clinics/{clinic}/assign-plan', [ClinicManagementController::class, 'assignPlan']);

        Route::resource('doctors', DoctorManagementController::class)->except(['show']);
        Route::get('doctors/{doctor}/schedule', [DoctorScheduleController::class, 'edit'])->name('doctors.schedule.edit');
        Route::put('doctors/{doctor}/schedule', [DoctorScheduleController::class, 'update'])->name('doctors.schedule.update');
        Route::resource('patients', PatientManagementController::class);
        Route::get('appointments', [AppointmentManagementController::class, 'index'])->name('appointments.index');

        Route::resource('plans', PlanController::class)->except('show');
        Route::resource('subscriptions', SubscriptionController::class)->only(['index', 'create', 'store']);
        Route::get('reports', [ReportsController::class, 'index'])->name('reports.index');

        // Blood Bank Management
        Route::prefix('blood-bank')->name('blood-bank.')->group(function () {
            Route::get('/', [BloodBankController::class, 'index'])->name('index');
            Route::get('/requests/{request}', [BloodBankController::class, 'showRequest'])->name('requests.show');
            Route::post('/requests/{request}/status', [BloodBankController::class, 'updateRequestStatus'])->name('requests.update-status');
            Route::get('/donors', [BloodBankController::class, 'donors'])->name('donors');
            Route::post('/donors/{donor}/toggle-status', [BloodBankController::class, 'toggleDonorStatus'])->name('donors.toggle-status');
        });
    });

    // Clinic Admin Routes — guarded by clinic.context to prevent cross-tenant access
    Route::prefix('clinic')->name('clinic.')->middleware('clinic.context')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Web\Clinic\DashboardController::class, 'index'])->name('dashboard');

        // Patients
        Route::resource('patients', App\Http\Controllers\Web\Clinic\PatientController::class);

        // Appointments & Consultations
        Route::resource('appointments', AppointmentController::class);
        Route::post('appointments/{appointment}/confirm', [AppointmentController::class, 'confirm'])->name('appointments.confirm');
        Route::post('appointments/{appointment}/mark-paid', [AppointmentController::class, 'markPaid'])->name('appointments.mark-paid');
        Route::get('consultations/create/{appointment}', [ConsultationController::class, 'create'])->name('consultations.create');
        Route::post('consultations/{appointment}', [ConsultationController::class, 'store'])->name('consultations.store');
        Route::get('consultations/{consultation}', [ConsultationController::class, 'show'])->name('consultations.show');
        Route::get('consultations/{consultation}/edit', [ConsultationController::class, 'edit'])->name('consultations.edit');
        Route::put('consultations/{consultation}', [ConsultationController::class, 'update'])->name('consultations.update');
        Route::post('consultations/diagnoses/store', [ConsultationController::class, 'storeDiagnosis'])->name('consultations.diagnoses.store');
        Route::post('consultations/symptoms/store', [ConsultationController::class, 'storeSymptom'])->name('consultations.symptoms.store');

        // Patient Medical Histories
        Route::get('histories/suggestions', [PatientHistoryController::class, 'suggestions'])->name('histories.suggestions');

        // Smart Medication System
        Route::get('medications/search', [MedicationController::class, 'search'])->name('medications.search');
        Route::post('medications', [MedicationController::class, 'store'])->name('medications.store');
        Route::post('medications/{medication}/favorite', [MedicationController::class, 'toggleFavorite'])->name('medications.favorite');

        // Prescription Templates
        Route::get('prescription-templates', [TemplateController::class, 'index'])->name('prescription-templates.index');
        Route::post('prescription-templates', [TemplateController::class, 'store'])->name('prescription-templates.store');
        Route::get('prescription-templates/{template}/load', [TemplateController::class, 'load'])->name('prescription-templates.load');

        // Professional Print View
        Route::get('prescriptions/{consultation}/print', [ConsultationController::class, 'printView'])->name('prescriptions.print');

        // Queue
        Route::get('/queue', [QueueController::class, 'show'])->name('queue.show');
        Route::get('/queue/data', [QueueController::class, 'data'])->name('queue.data'); // For AJAX polling

        // Schedule
        Route::resource('schedule', ScheduleController::class)->only(['index', 'store']);

        // Expenses
        Route::resource('expenses', ExpenseController::class);

        // Settings & OTP & Locale
        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('settings/public-profile', [SettingsController::class, 'updatePublicProfile'])->name('settings.public-profile');
        Route::post('settings/diagnostic-template', [SettingsController::class, 'updateDiagnosticTemplate'])->name('settings.diagnostic-template');
        Route::post('settings/otp/request', [SettingsController::class, 'requestOtp'])->name('settings.request-otp');
        Route::post('settings/verify-otp', [SettingsController::class, 'verifyOtp'])->name('settings.verify-otp');
        Route::post('settings/locale', [SettingsController::class, 'updateLocale'])->name('settings.locale');
        Route::post('settings/prices', [SettingsController::class, 'updatePrices'])->name('settings.prices');
        Route::post('settings/services', [SettingsController::class, 'storeService'])->name('settings.services.store');
        Route::delete('settings/services/{service}', [SettingsController::class, 'destroyService'])->name('settings.services.destroy');
        Route::post('settings/branding', [SettingsController::class, 'updateBranding'])->name('settings.branding');
        Route::post('settings/clinic-phones', [SettingsController::class, 'updateClinicPhones'])->name('settings.clinic-phones');
        Route::post('settings/photo', [SettingsController::class, 'updatePhoto'])->name('settings.photo');

        // Reports
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');

        // Notifications
        Route::get('/notifications/check', [NotificationController::class, 'check'])->name('notifications.check');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    });
});
