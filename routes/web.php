<?php

use App\Http\Controllers\AidController;
use App\Http\Controllers\AssociationRegistrationController;
use App\Http\Controllers\AssociationWorkspaceController;
use App\Http\Controllers\OfficeController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\RegistryController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\RepresentativeInvitationController;
use App\Http\Middleware\ActiveAccount;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : view('public', ['mode' => 'home']))->name('home');
Route::get('/apply', [PortalController::class, 'apply'])->name('apply');
Route::post('/apply', [PortalController::class, 'submit'])->middleware('throttle:8,1');
Route::get('/track', [PortalController::class, 'track'])->name('track');
Route::post('/track', [PortalController::class, 'track'])->middleware('throttle:15,1');
Route::middleware('guest')->group(function () {
    Route::view('/register/association', 'associations.apply')->name('associations.apply');
    Route::post('/register/association', [AssociationRegistrationController::class, 'store'])->middleware('throttle:5,10');
    Route::view('/login', 'login')->name('login');
    Route::get('/login/{portal}', [PortalController::class, 'login'])->name('login.portal');
    Route::post('/login/{portal}', [PortalController::class, 'authenticate'])->middleware('throttle:20,1');
    Route::get('/representative/activate/{token}', [RepresentativeInvitationController::class, 'show'])
        ->where('token', '[a-f0-9]{64}')->name('representative.activation');
    Route::post('/representative/activate/{token}', [RepresentativeInvitationController::class, 'accept'])
        ->where('token', '[a-f0-9]{64}')->middleware('throttle:10,1');
});

Route::middleware(['auth', ActiveAccount::class])->group(function () {
    Route::post('/logout', [PortalController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [OfficeController::class, 'dashboard'])->name('dashboard');

    Route::prefix('admin')->name('admin.')->middleware('can:manage-platform')->group(function () {
        Route::get('/associations', [AssociationRegistrationController::class, 'index'])->name('associations');
        Route::patch('/associations/{association}', [AssociationRegistrationController::class, 'review'])->name('associations.review');
    });

    Route::prefix('association')->name('association.')->controller(AssociationWorkspaceController::class)->group(function () {
        Route::get('/', 'index')->name('workspace');
        Route::get('/camps/{camp}', 'camp')->name('camp');
        Route::post('/camps/{camp}/deliveries', 'storeDelivery')->middleware('throttle:30,1')->name('deliveries.store');
        Route::delete('/camps/{camp}/deliveries/{delivery}', 'cancelDelivery')->whereNumber('delivery')->name('deliveries.cancel');
        Route::get('/staff', 'staff')->name('staff');
        Route::post('/staff', 'storeStaff')->middleware('throttle:20,1')->name('staff.store');
        Route::patch('/staff/{employee}', 'updateStaff')->whereNumber('employee')->middleware('throttle:30,1')->name('staff.update');
        Route::get('/password', 'password')->name('password');
        Route::put('/password', 'changePassword')->middleware('throttle:6,1')->name('password.update');
    });

    Route::controller(RegistryController::class)->group(function () {
        Route::get('/applications', 'applications')->name('applications');
        Route::get('/applications/{application}', 'application')->name('applications.show');
        Route::post('/applications/{application}', 'review')->name('applications.review');
        Route::get('/camps', 'camps')->name('camps');
        Route::get('/camps/{camp}', 'camp')->name('camps.show');
        Route::put('/camps/{camp}', 'updateCamp')->name('camps.update');
        Route::post('/camps/{camp}/households', 'addHousehold')->name('households.create');
        Route::get('/households/{household}', 'household')->name('households.show');
        Route::put('/households/{household}', 'updateHousehold')->name('households.update');
        Route::post('/households/{household}/verify', 'verify')->name('households.verify');
        Route::post('/households/{household}/persons', 'savePerson')->name('persons.create');
        Route::put('/households/{household}/persons/{person}', 'savePerson')->name('persons.update');
        Route::post('/households/{household}/persons/{person}/deactivate', 'deactivatePerson')->name('persons.deactivate');
    });

    Route::controller(AidController::class)->group(function () {
        Route::get('/campaigns', 'campaigns')->name('campaigns');
        Route::post('/aid-types', 'type')->name('aid-types.create');
        Route::post('/campaigns', 'createCampaign')->name('campaigns.create');
        Route::get('/campaigns/{campaign}', 'campaign')->name('campaigns.show');
        Route::post('/campaigns/{campaign}/state', 'campaignState')->name('campaigns.state');
        Route::post('/campaigns/{campaign}/allocations', 'allocate')->name('allocations.create');
        Route::post('/allocations/{allocation}/staff', 'staff')->name('allocations.staff');
        Route::post('/allocations/{allocation}/events', 'createEvent')->name('events.create');
        Route::get('/distribution', 'events')->name('distribution');
        Route::get('/distribution/{event}', 'event')->name('distribution.show');
        Route::get('/distribution/{event}/records/{record}/receipt', 'receipt')->name('records.receipt');
        Route::post('/distribution/{event}/state', 'eventState')->name('events.state');
        Route::post('/distribution/{event}/records/{record}/deliver', 'deliver')->name('records.deliver');
        Route::post('/distribution/{event}/records/{record}/cancel', 'cancelReceipt')->name('records.cancel');
    });

    Route::controller(OfficeController::class)->group(function () {
        Route::middleware('can:manage-platform')->group(function () {
            Route::get('/users', 'users')->name('users');
            Route::post('/users', 'createUser')->name('users.create');
            Route::put('/users/admin-account', 'updateAdminAccount')->middleware('throttle:6,1')->name('users.admin-account');
            Route::patch('/users/{user}/name', 'renameUser')->name('users.rename');
            Route::post('/users/{user}', 'userState')->name('users.state');
            Route::get('/camps/{camp}/assignments', 'assignmentPage')->name('assignments');
            Route::post('/camps/{camp}/assignments', 'assignment')->name('assignments.create');
            Route::post('/camps/{camp}/assignments/{assignment}/end', 'endAssignment')->name('assignments.end');
            Route::get('/audit', 'audit')->name('audit');
        });
        Route::get('/complaints', 'complaints')->name('complaints');
        Route::post('/complaints', 'createComplaint')->name('complaints.create');
        Route::get('/complaints/{complaint}', 'complaint')->name('complaints.show');
        Route::post('/complaints/{complaint}', 'resolve')->name('complaints.resolve');
    });

    Route::get('/reports', [ReportsController::class, 'index'])->name('reports');
    Route::post('/camps/{camp}/representative-invitation', [RepresentativeInvitationController::class, 'issue'])
        ->middleware('throttle:10,1')->name('assignments.invite');
    Route::delete('/camps/{camp}/representative-invitation', [RepresentativeInvitationController::class, 'revoke'])
        ->name('assignments.invite.revoke');
});
