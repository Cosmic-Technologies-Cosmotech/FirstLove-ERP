<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\BacentaController;
// use App\Http\Controllers\BacentaAuthController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\MinistryController;
use App\Http\Controllers\Bacenta\MembersController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Bacenta\Auth\BacentaAuthController;
use App\Http\Controllers\Bacenta\BacentaAttendanceController;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::prefix('admin')->group(function () {

    Route::middleware('auth:web')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        // BACENTA CONTROLLER ROUTES
        Route::get('/bacentas', [BacentaController::class, 'index'])->name('bacenta.index');
        Route::get('/bacentas/compare', [BacentaController::class, 'compare'])->name('bacenta.compare');
        Route::get('/bacentas/{id}/overview', [BacentaController::class, 'overview'])->name('bacenta.overview');
        Route::post('/add-bacenta', [BacentaController::class, 'addEdit'])->name('bacenta.add');
        Route::get('/bacenta-members/{id}', [BacentaController::class, 'eachBacentaMember'])->name('bacenta.member');

        Route::patch('/bacentas/{id}/leader', [BacentaController::class, 'assignLeader'])->name('bacenta.leader');
        Route::get('/shepherds', [MemberController::class, 'shepherds'])->name('shepherds.index');
        Route::patch('/members/{id}/shepherd', [MemberController::class, 'shepherd'])->name('member.shepherd');

        Route::get('/member-search', [MemberController::class, 'search'])->middleware('throttle:90,1')->name('member.search');

        // MEMBER CONTROLLER ROUTES
        Route::get('/members', [MemberController::class, 'index'])->name('member.index');
        Route::post('/member-store', [MemberController::class, 'store'])->name('member.store');
        Route::get('/member-create', [MemberController::class, 'create'])->name('member.create');
        Route::get('/member-details/{id}', [MemberController::class, 'edit'])->name('member.details');
        Route::get('/member-attendance/{id}', [MemberController::class, 'attendanceLog'])->name('member.attendance');
        Route::post('/member-picture-update', [MemberController::class, 'change_profile_image'])->name('member.image');
        Route::put('/member-update/{id}', [MemberController::class, 'update'])->name('member.update');
        Route::post('/member-transfer/{id}', [MemberController::class, 'transfer'])->name('member.transfer');

        // MINISTRY CONTROLLER ROUTES
        Route::get('/ministries', [MinistryController::class, 'index'])->name('ministry.index');
        Route::get('/ministry-members/{id}', [MinistryController::class, 'members'])->name('ministry.member');
        Route::post('/add-update-ministry', [MinistryController::class, 'addEdit'])->name('ministry.addEdit');

        // SERVICE CONTROLLER ROUTES
        Route::get('/services', [ServiceController::class, 'index'])->name('service.index');
        Route::post('/add-update-service', [ServiceController::class, 'addEdit'])->name('service.addEdit');

        // ATTENDANCE CONTROLLER ROUTES
        Route::prefix('attendance')->group(function () {
            Route::get('/', [AttendanceController::class, 'index'])->name('attendance.index');
            Route::get('/present-members', [AttendanceController::class, 'presentMembers'])->name('attendance.present-members');
            Route::get('/record', [AttendanceController::class, 'record'])->name('attendance.record');
            Route::get('/busing', [AttendanceController::class, 'busing_home'])->name('attendance.busing');
            Route::post('/busing-submit', [AttendanceController::class, 'saveBusingAttendance'])->name('attendance.busing.submit');
            Route::post('/headcount', [AttendanceController::class, 'saveHeadcount'])->name('attendance.headcount');
        });
    });
});

// DASHBOARD ROUTE
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth:web,bacenta', 'verified'])->name('dashboard');


// BACENTA AUTH & ROUTES 

Route::prefix('bacenta')->group(function () {
    Route::get('login', [BacentaAuthController::class, 'showLoginForm'])->name('bacenta.login');
    Route::post('login', [BacentaAuthController::class, 'login']);
    Route::post('logout', [BacentaAuthController::class, 'logout'])->name('bacenta.logout');

    // ALL BACENTA ROUTES GOES HERE
    Route::middleware('auth:bacenta')->group(function () {
        Route::patch('members/{id}/shepherd', [MembersController::class, 'shepherd'])->name('members.shepherd');
        Route::get('shepherds', [MembersController::class, 'shepherds'])->name('bacenta.shepherds');
        Route::get('dashboard', [DashboardController::class, 'index'])->name('bacenta.dashboard');

        Route::get('member', [MembersController::class, 'index'])->name('members.index');
        Route::get('member-create', [MembersController::class, 'create'])->name('members.create');
        Route::post('member-store', [MembersController::class, 'store'])->name('members.store');
        Route::get('member-detail/{id}', [MembersController::class, 'detail'])->name('members.detail');
        Route::get('member-attendance/{id}', [MembersController::class, 'attendanceLog'])->name('members.attendance');
        Route::put('/member-update/{id}', [MembersController::class, 'update'])->name('members.update');
        Route::post('/member-transfer/{id}', [MembersController::class, 'transfer'])->name('members.transfer');
        Route::post('/member-picture-update', [MembersController::class, 'change_profile_image'])->name('members.image');
        Route::get('membership/attendance', [BacentaAttendanceController::class, 'index'])->name('membership.index');
        Route::get('membership/attendance/present-members', [BacentaAttendanceController::class, 'presentMembers'])->name('membership.present-members');
        Route::post('membership-submiit', [BacentaAttendanceController::class, 'membershipAttendance'])->name('membership.submit');
    });
});

Route::prefix('sonta')->name('sonta.')->group(function () {
    Route::get('login', [\App\Http\Controllers\Sonta\AuthController::class, 'show'])->name('login');
    Route::post('login', [\App\Http\Controllers\Sonta\AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::middleware(['auth:sonta', \App\Http\Middleware\ActiveSonta::class])->group(function () {
        Route::get('overview', [\App\Http\Controllers\Sonta\PortalController::class, 'overview'])->name('overview');
        Route::get('ministry-register', [\App\Http\Controllers\Sonta\PortalController::class, 'register'])->name('register');
        Route::post('ministry-register', [\App\Http\Controllers\Sonta\PortalController::class, 'save'])->name('register.save');
    });
    Route::post('logout', [\App\Http\Controllers\Sonta\AuthController::class, 'logout'])->middleware('auth:sonta')->name('logout');
});

require __DIR__.'/auth.php';
