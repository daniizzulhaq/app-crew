<?php

use App\Http\Controllers\Crew;
use App\Http\Controllers\Crew\RecordVerificationController;
use App\Http\Controllers\Crew\VerificationQueueController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Directories;
use App\Http\Controllers\Fleet;
use App\Http\Controllers\Payroll;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Services;
use App\Http\Controllers\System;
use App\Http\Controllers\System\OperationsController;
use App\Http\Controllers\Training;
use App\Http\Controllers\Travel;
use App\Http\Controllers\Vessels;
use App\Http\Middleware\SetLocale;
use App\Support\PrivateFiles;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Ganti bahasa (ID / EN)
Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(array_key_exists($locale, SetLocale::LOCALES), 404);
    session(['locale' => $locale]);

    return back()->withCookie(cookie()->forever('locale', $locale));
})->name('locale.switch');

Route::middleware(['auth', 'active'])->group(function () {

    Route::get('/files/{type}/{id}', PrivateFileController::class)
        ->whereIn('type', array_keys(PrivateFiles::TYPES))->whereNumber('id')->name('files.show');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/search', SearchController::class)->name('search');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // ===================== FLEET MANAGEMENT =====================
    Route::prefix('fleet')->name('fleet.')->group(function () {
        Route::get('/', [Fleet\FleetController::class, 'index'])->name('index');
        Route::resource('groups', Fleet\FleetGroupController::class)->except('show');

        Route::get('pics', [Fleet\VesselPicController::class, 'index'])->name('pics.index');
        Route::post('vessels/{vessel}/pics', [Fleet\VesselPicController::class, 'store'])->name('pics.store');
        Route::patch('pics/{pic}/primary', [Fleet\VesselPicController::class, 'primary'])->name('pics.primary');
        Route::delete('pics/{pic}', [Fleet\VesselPicController::class, 'destroy'])->name('pics.destroy');
        Route::patch('vessels/{vessel}/fleet', [Fleet\VesselPicController::class, 'assignFleet'])->name('pics.assign-fleet');
        Route::get('vessels/{vessel}', [Fleet\FleetController::class, 'vessel'])->name('vessel');
        Route::get('vessels/{vessel}/crew/{crew}', [Fleet\FleetController::class, 'crew'])->name('crew')->withTrashed();
    });

    // ===================== SYSTEM =====================
    Route::prefix('system')->name('system.')->group(function () {
        Route::get('operations', OperationsController::class)->name('operations');
        Route::patch('users/{user}/toggle-active', [System\UserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::resource('users', System\UserController::class)->except('show');
        Route::resource('roles', System\RoleController::class)->except('show');
        Route::get('settings', [System\CompanySettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [System\CompanySettingController::class, 'update'])->name('settings.update');
        Route::get('activity-logs', [System\ActivityLogController::class, 'index'])->name('activity-logs.index');
        Route::get('activity-logs/{activityLog}', [System\ActivityLogController::class, 'show'])->name('activity-logs.show');
    });

    // ===================== CREW =====================
    Route::prefix('crew')->name('crew.')->group(function () {
        Route::get('verification', VerificationQueueController::class)->name('verification.index');
        Route::patch('crews/{crew}/records/{type}/{id}/verify', RecordVerificationController::class)
            ->whereIn('type', ['documents', 'certificates', 'medicals'])->whereNumber('id')->name('records.verify');
        Route::patch('applicants/{applicant}/status', [Crew\ApplicantController::class, 'changeStatus'])->name('applicants.status');
        Route::post('applicants/{applicant}/convert', [Crew\ApplicantController::class, 'convert'])->name('applicants.convert');
        Route::get('applicants/experience/template', [Crew\ApplicantExperienceController::class, 'template'])->name('applicants.experience.template');
        Route::post('applicants/experience/import', [Crew\ApplicantExperienceController::class, 'import'])->name('applicants.experience.import');
        Route::get('applicants/{applicant}/experience/export', [Crew\ApplicantExperienceController::class, 'export'])->name('applicants.experience.export');
        Route::resource('applicants', Crew\ApplicantController::class);

        Route::controller(Crew\ApplicantRecordController::class)->prefix('applicants/{applicant}/records/{type}')->name('applicant-records.')
            ->whereIn('type', array_keys(Crew\ApplicantRecordController::TYPES))->group(function () {
                Route::post('/', 'store')->name('store');
                Route::get('{id}/edit', 'edit')->whereNumber('id')->name('edit');
                Route::put('{id}', 'update')->whereNumber('id')->name('update');
                Route::delete('{id}', 'destroy')->whereNumber('id')->name('destroy');
            });

        Route::resource('crews', Crew\CrewController::class);

        // Data turunan crew (tab detail)
        Route::controller(Crew\CrewRecordController::class)->prefix('crews/{crew}/records/{type}')->name('records.')
            ->whereIn('type', array_keys(Crew\CrewRecordController::TYPES))->group(function () {
                Route::post('/', 'store')->name('store');
                Route::get('{id}/edit', 'edit')->whereNumber('id')->name('edit');
                Route::put('{id}', 'update')->whereNumber('id')->name('update');
                Route::delete('{id}', 'destroy')->whereNumber('id')->name('destroy');
            });

        Route::get('eligible', [Crew\EligibleSearchController::class, 'index'])->name('eligible.index');
        Route::get('expiry', [Crew\ExpiryController::class, 'index'])->name('expiry.index');
        Route::resource('appraisals', Crew\AppraisalController::class);

        Route::get('blacklist', [Crew\BlacklistController::class, 'index'])->name('blacklist.index');
        Route::post('blacklist', [Crew\BlacklistController::class, 'store'])->name('blacklist.store');
        Route::patch('blacklist/{blacklist}/lift', [Crew\BlacklistController::class, 'lift'])->name('blacklist.lift');
    });

    // ===================== PAYROLL =====================
    Route::prefix('payroll')->name('payroll.')->group(function () {
        Route::resource('wage-scales', Payroll\WageScaleController::class)->except('show');

        Route::controller(Payroll\PayrollController::class)->group(function () {
            Route::get('payrolls', 'index')->name('payrolls.index');
            Route::post('payrolls', 'store')->name('payrolls.store');
            Route::get('payrolls/{payroll}', 'show')->name('payrolls.show');
            Route::delete('payrolls/{payroll}', 'destroy')->name('payrolls.destroy');
            Route::post('payrolls/{payroll}/generate', 'generate')->name('payrolls.generate');
            Route::patch('payrolls/{payroll}/approve', 'approve')->name('payrolls.approve');
            Route::patch('payrolls/{payroll}/reopen', 'reopen')->name('payrolls.reopen');
            Route::patch('payrolls/{payroll}/paid', 'markPaid')->name('payrolls.paid');
            Route::get('payroll-items/{item}', 'item')->name('payrolls.item');
            Route::post('payroll-items/{item}/lines', 'addLine')->name('payrolls.lines.store');
            Route::delete('payroll-items/{item}/lines/{line}', 'removeLine')->name('payrolls.lines.destroy');
        });

        Route::resource('allotments', Payroll\AllotmentController::class)->except('show');
        Route::resource('cash-advances', Payroll\CashAdvanceController::class)->except('show');

        Route::get('payslips', [Payroll\PayslipController::class, 'index'])->name('payslips.index');
        Route::get('payslips/item/{item}', [Payroll\PayslipController::class, 'show'])->name('payslips.show');
        Route::get('payslips/period/{period}', [Payroll\PayslipController::class, 'period'])->name('payslips.period');

        Route::get('reports', [Payroll\PayrollReportController::class, 'index'])->name('reports.index');
    });

    // ===================== TRAVEL TICKETING =====================
    Route::prefix('travel')->name('travel.')->group(function () {
        Route::patch('requests/{travelRequest}/status', [Travel\TravelRequestController::class, 'changeStatus'])->name('requests.status');
        Route::resource('requests', Travel\TravelRequestController::class)->parameters(['requests' => 'travelRequest']);
        Route::resource('tickets', Travel\TicketController::class)->except('show');
        Route::resource('hotels', Travel\HotelController::class)->except('show');
        Route::resource('visas', Travel\VisaController::class)->except('show');
        Route::get('reports', [Travel\TravelReportController::class, 'index'])->name('reports.index');
    });

    // ===================== DIRECTORIES =====================
    Route::prefix('directories')->name('directories.')->group(function () {
        Route::resource('ranks', Directories\RankController::class)->except('show');
        Route::resource('vessel-types', Directories\VesselTypeController::class)->except('show');
        Route::resource('certificate-types', Directories\CertificateTypeController::class)->except('show');
        Route::resource('document-types', Directories\DocumentTypeController::class)->except('show');
        Route::resource('principals', Directories\PrincipalController::class)->except('show');
        Route::resource('countries', Directories\CountryController::class)->except('show');
        Route::resource('ports', Directories\PortController::class)->except('show');
        Route::resource('vendors', Directories\VendorController::class)->except('show');
        Route::resource('banks', Directories\BankController::class)->except('show');
        Route::resource('currencies', Directories\CurrencyController::class)->except('show');

        Route::get('certificate-matrix', [Directories\CertificateMatrixController::class, 'index'])->name('certificate-matrix.index');
        Route::put('certificate-matrix/{vesselType}', [Directories\CertificateMatrixController::class, 'update'])->name('certificate-matrix.update');
        Route::post('certificate-matrix/{vesselType}/copy', [Directories\CertificateMatrixController::class, 'copy'])->name('certificate-matrix.copy');
    });

    // ===================== TRAINING =====================
    Route::prefix('training')->name('training.')->group(function () {
        Route::resource('courses', Training\CourseController::class)->except('show');
        Route::resource('schedules', Training\ScheduleController::class);
        Route::get('participants', [Training\ParticipantController::class, 'index'])->name('participants.index');
        Route::post('participants', [Training\ParticipantController::class, 'store'])->name('participants.store');
        Route::put('participants/{participant}', [Training\ParticipantController::class, 'update'])->name('participants.update');
        Route::delete('participants/{participant}', [Training\ParticipantController::class, 'destroy'])->name('participants.destroy');
        Route::post('participants/{participant}/certificate', [Training\ParticipantController::class, 'generateCertificate'])->name('participants.certificate');
    });

    // ===================== SERVICES =====================
    Route::prefix('services')->name('services.')->group(function () {
        Route::get('assignments/check', [Services\AssignmentController::class, 'check'])->name('assignments.check');
        Route::patch('assignments/{assignment}/approve', [Services\AssignmentController::class, 'approve'])->name('assignments.approve');
        Route::patch('assignments/{assignment}/cancel', [Services\AssignmentController::class, 'cancel'])->name('assignments.cancel');
        Route::resource('assignments', Services\AssignmentController::class)->except('destroy');

        Route::get('sign-on-off', [Services\SignOnOffController::class, 'index'])->name('sign.index');
        Route::post('assignments/{assignment}/sign-on', [Services\SignOnOffController::class, 'signOn'])->name('sign.on');
        Route::post('assignments/{assignment}/sign-off', [Services\SignOnOffController::class, 'signOff'])->name('sign.off');

        Route::get('contracts', [Services\ContractController::class, 'index'])->name('contracts.index');
        Route::post('assignments/{assignment}/contract', [Services\ContractController::class, 'save'])->name('contracts.save');
        Route::get('contracts/{contract}/pdf', [Services\ContractController::class, 'pdf'])->name('contracts.pdf');

        Route::resource('sea-services', Services\SeaServiceController::class)->except('show')->parameters(['sea-services' => 'seaService']);
        Route::get('crew-change', [Services\CrewChangeController::class, 'index'])->name('crew-change.index');
    });

    // ===================== VESSELS =====================
    Route::prefix('vessels')->name('vessels.')->group(function () {
        Route::resource('vessels', Vessels\VesselController::class);
        Route::get('manning-scales', [Vessels\ManningScaleController::class, 'index'])->name('manning-scales.index');
        Route::get('manning-scales/{vessel}/edit', [Vessels\ManningScaleController::class, 'edit'])->name('manning-scales.edit');
        Route::put('manning-scales/{vessel}', [Vessels\ManningScaleController::class, 'update'])->name('manning-scales.update');
        Route::get('crew', [Vessels\VesselCrewController::class, 'index'])->name('crew.index');
        Route::get('crew/{vessel}', [Vessels\VesselCrewController::class, 'show'])->name('crew.show');
    });

    // ===================== LAPORAN UMUM =====================
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('crews', [ReportController::class, 'crews'])->name('crews');
        Route::get('crews/{crew}/profile', [ReportController::class, 'crewProfile'])->name('crew-profile');
        Route::get('vessels/{vessel}/crew-list', [ReportController::class, 'vesselCrew'])->name('vessel-crew');
    });
});

require __DIR__.'/auth.php';
