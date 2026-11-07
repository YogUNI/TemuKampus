<?php

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventModerationController;
use App\Http\Controllers\Admin\Master\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\Master\FacultyController as AdminFacultyController;
use App\Http\Controllers\Admin\Master\StudyProgramController as AdminStudyProgramController;
use App\Http\Controllers\Admin\ModerationLogController as AdminModerationLogController;
use App\Http\Controllers\Admin\OrganizationController as AdminOrganizationController;
use App\Http\Controllers\Admin\OrganizerApplicationController as AdminOrganizerApplicationController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\OrganizerApplicationController;
use App\Http\Controllers\Panitia\DashboardController as PanitiaDashboardController;
use App\Http\Controllers\Panitia\EventController as PanitiaEventController;
use App\Http\Controllers\Panitia\OrganizationMemberController;
use App\Http\Controllers\Panitia\OrganizationProfileController as PanitiaOrganizationProfileController;
use App\Http\Controllers\Panitia\RegistrationController as PanitiaRegistrationController;
use App\Http\Controllers\Panitia\SwitchOrganizationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\OrganizationController as PublicOrganizationController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\TicketController;
use App\Models\Event;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Fortify;

/*
| Halaman publik (route map: docs/02-ARCHITECTURE.md §10.1).
*/
Route::get('/', HomeController::class)->name('home');

Route::get('/acara', [EventController::class, 'index'])->name('events.index');

Route::get('/e/{event:slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/e/{event:slug}/kalender.ics', [EventController::class, 'calendar'])->name('events.calendar');

Route::get('/o/{organization:slug}', [PublicOrganizationController::class, 'show'])->name('organizations.show');
Route::get('/organisasi', [PublicOrganizationController::class, 'index'])->name('organizations.directory');

/*
| Halaman informasi publik (docs/12 V6.1 & V6.2). Semua tautan di footer
| mengarah ke sini, jadi tidak ada lagi tautan mati di kaki halaman.
*/
Route::get('/bantuan', [PageController::class, 'help'])->name('pages.help');
Route::get('/privasi', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('/syarat', [PageController::class, 'terms'])->name('pages.terms');
Route::get('/tentang', [PageController::class, 'about'])->name('pages.about');
Route::get('/panduan-penyelenggara', [PageController::class, 'organizerGuide'])->name('pages.organizer-guide');

/*
| Rute peserta yang memerlukan autentikasi, status aktif, dan email terverifikasi (docs/02-ARCHITECTURE.md §10.3).
| Halaman formulir pendaftaran penuh menyusul di fase pendaftaran (F-19).
| Pengajuan penyelenggara menyusul di Fase 5 (F-07).
*/
Route::middleware(['auth', 'active', 'verified'])->group(function () {
    Route::get('/e/{event:slug}/daftar', [RegistrationController::class, 'create'])
        ->middleware('profile.complete')
        ->name('registrations.create');
    Route::post('/e/{event:slug}/daftar', [RegistrationController::class, 'store'])
        ->middleware(['profile.complete', 'throttle:upload'])
        ->name('registrations.store');

    Route::get('/ajukan-penyelenggara', [OrganizerApplicationController::class, 'create'])
        ->name('applications.create');
    Route::post('/ajukan-penyelenggara', [OrganizerApplicationController::class, 'store'])
        ->middleware('throttle:organizer-application')
        ->name('applications.store');

    /*
    | Profil & pemilih organisasi aktif oleh panitia (sub-step 5.4 & 5.5, F-09).
    */
    Route::get('/panitia/organisasi/{organization}/ubah', [PanitiaOrganizationProfileController::class, 'edit'])
        ->name('organizer.organization.edit');
    Route::put('/panitia/organisasi/{organization}/ubah', [PanitiaOrganizationProfileController::class, 'update'])
        ->middleware('throttle:upload')
        ->name('organizer.organization.update');
    Route::post('/panitia/organisasi-aktif', SwitchOrganizationController::class)
        ->name('organizer.switch');

    /*
    | Manajemen anggota organisasi oleh owner (FR-ORG-008, F-09).
    */
    Route::get('/panitia/organisasi/{organization}/anggota', [OrganizationMemberController::class, 'index'])
        ->name('organizer.organization.members.index');
    Route::post('/panitia/organisasi/{organization}/anggota', [OrganizationMemberController::class, 'store'])
        ->name('organizer.organization.members.store');
    Route::delete('/panitia/organisasi/{organization}/anggota/{user}', [OrganizationMemberController::class, 'destroy'])
        ->name('organizer.organization.members.destroy');
});

/*
| Tampilan masuk & daftar (sub-step 3.3c). Setelah Laravel Fortify dipasang di
| Fase 4, paket itu yang mendaftarkan rute ini (Fortify::loginView/registerView)
| sehingga blok bersyarat ini otomatis mati dan tidak ada rute ganda.
*/
if (! class_exists(Fortify::class)) {
    Route::view('/login', 'auth.login')->name('login');

    Route::get('/register', fn () => view('auth.register', [
        // Kode prodi → nama, untuk pratinjau NIM di sisi klien (F-01).
        'programs' => StudyProgram::query()->orderBy('code')->pluck('name', 'code'),
    ]))->name('register');
}

/*
| Tiket saya (sub-step 3.3d, F-21). Detail tiket tunggal menyusul di 8.4.
*/
Route::middleware(['auth', 'active'])->group(function () {
    /*
    | Profil & Keamanan Akun (sub-step 4.6, F-05).
    */
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::post('/profil/avatar', [ProfileController::class, 'updateAvatar'])
        ->middleware('throttle:upload')
        ->name('profile.avatar.update');
    Route::delete('/profil/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');

    /*
    | Verifikasi email via kode 6 angka (V2.4). Periksa kode dibatasi 10 kali
    | per menit, kirim ulang 6 kali per menit — pembatasan percobaan kode
    | yang lebih ketat (5 salah = kunci) ditangani di EmailVerificationCodes.
    */
    Route::post('/email/verification-code', [EmailVerificationController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('verification.code.verify');
    Route::post('/email/verification-code/resend', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.code.resend');

    Route::get('/tiket', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tiket/{code}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tiket/{code}/bukti', [TicketController::class, 'proof'])->name('tickets.proof.show');
    Route::post('/tiket/{code}/bukti', [TicketController::class, 'resubmitProof'])->middleware('throttle:upload')->name('tickets.proof.update');
    Route::post('/tiket/{code}/batal', [TicketController::class, 'cancel'])->name('tickets.cancel');

    /*
    | Dashboard & manajemen acara panitia (F-10, F-14, F-24).
    */
    Route::get('/panitia', PanitiaDashboardController::class)->name('organizer.dashboard');
    Route::get('/panitia/acara', [PanitiaEventController::class, 'index'])->name('organizer.events.index');
    Route::get('/panitia/acara/buat', [PanitiaEventController::class, 'create'])->name('panitia.events.create');
    Route::post('/panitia/acara/buat', [PanitiaEventController::class, 'store'])->name('organizer.events.store');
    Route::get('/panitia/acara/{event}/ubah', [PanitiaEventController::class, 'edit'])->name('organizer.events.edit');
    Route::put('/panitia/acara/{event}/ubah', [PanitiaEventController::class, 'update'])->name('organizer.events.update');
    Route::get('/panitia/acara/{event}/pratinjau', [PanitiaEventController::class, 'preview'])->name('organizer.events.preview');
    Route::post('/panitia/acara/{event}/publikasi', [PanitiaEventController::class, 'publish'])->name('organizer.events.publish');
    Route::post('/panitia/acara/{event}/batal-publikasi', [PanitiaEventController::class, 'unpublish'])->name('organizer.events.unpublish');
    Route::post('/panitia/acara/{event}/batalkan', [PanitiaEventController::class, 'cancel'])->name('organizer.events.cancel');
    Route::delete('/panitia/acara/{event}', [PanitiaEventController::class, 'destroy'])->name('organizer.events.destroy');

    /*
    | Verifikasi pendaftaran & daftar hadir peserta (Fase 9, F-25, docs/02-ARCHITECTURE.md §10.4).
    */
    Route::get('/panitia/verifikasi', [PanitiaRegistrationController::class, 'queueHub'])->name('organizer.verification.hub');
    Route::get('/panitia/acara/{event}/peserta', [PanitiaRegistrationController::class, 'index'])->name('organizer.registrations.index');
    Route::get('/panitia/acara/{event}/peserta.csv', [PanitiaRegistrationController::class, 'csv'])->name('organizer.registrations.csv');
    Route::get('/panitia/acara/{event}/daftar-hadir.pdf', [PanitiaRegistrationController::class, 'sheet'])->name('organizer.registrations.sheet');
    Route::get('/panitia/acara/{event}/verifikasi', [PanitiaRegistrationController::class, 'verification'])->name('organizer.verification.index');
    Route::post('/panitia/acara/{event}/verifikasi/bulk-setujui', [PanitiaRegistrationController::class, 'bulkApprove'])->name('organizer.verification.bulk-approve');
    Route::get('/panitia/acara/{event}/check-in', [PanitiaRegistrationController::class, 'checkInList'])->name('organizer.registrations.checkin-list');
    Route::get('/panitia/pendaftaran/{registration}/bukti', [PanitiaRegistrationController::class, 'proof'])->name('organizer.registrations.proof');
    Route::post('/panitia/pendaftaran/{registration}/setujui', [PanitiaRegistrationController::class, 'approve'])->name('organizer.registrations.approve');
    Route::post('/panitia/pendaftaran/{registration}/revisi', [PanitiaRegistrationController::class, 'revise'])->name('organizer.registrations.revise');
    Route::post('/panitia/pendaftaran/{registration}/tolak', [PanitiaRegistrationController::class, 'reject'])->name('organizer.registrations.reject');
    Route::post('/panitia/pendaftaran/{registration}/hadir', [PanitiaRegistrationController::class, 'checkin'])->name('organizer.registrations.checkin');
    Route::post('/panitia/pendaftaran/{registration}/batal-hadir', [PanitiaRegistrationController::class, 'uncheckin'])->name('organizer.registrations.uncheckin');

    /*
    | Rute Superadmin (F-08, F-29, docs/02-ARCHITECTURE.md §10.5).
    */
    Route::middleware('role:superadmin')->prefix('admin')->as('admin.')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/pengajuan', [AdminOrganizerApplicationController::class, 'index'])->name('applications.index');
        Route::get('/pengajuan/{application}', [AdminOrganizerApplicationController::class, 'show'])->name('applications.show');
        Route::post('/pengajuan/{application}/setujui', [AdminOrganizerApplicationController::class, 'approve'])->name('applications.approve');
        Route::post('/pengajuan/{application}/tolak', [AdminOrganizerApplicationController::class, 'reject'])->name('applications.reject');

        /*
        | Moderasi Acara (F-30, sub-step 10.2).
        */
        Route::get('/acara', [EventModerationController::class, 'index'])->name('events.index');
        Route::post('/acara/{event}/sembunyikan', [EventModerationController::class, 'hide'])->name('events.hide');
        Route::post('/acara/{event}/tampilkan', [EventModerationController::class, 'unhide'])->name('events.unhide');

        /*
        | Manajemen & Moderasi Pengguna (F-31, sub-step 10.3).
        */
        Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/pengguna/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
        Route::post('/pengguna/{user}/aktifkan', [AdminUserController::class, 'unsuspend'])->name('users.unsuspend');
        Route::post('/pengguna/{user}/koreksi-nim', [AdminUserController::class, 'correctNim'])->name('users.correct-nim');
        Route::post('/pengguna/{user}/rilis-nim', [AdminUserController::class, 'releaseNim'])->name('users.release-nim');
        Route::post('/pengguna/{user}/anonimkan', [AdminUserController::class, 'anonymize'])->name('users.anonymize');

        /*
        | Moderasi Organisasi (FR-SA-005, sub-step 10.4).
        */
        Route::get('/organisasi', [AdminOrganizationController::class, 'index'])->name('organizations.index');
        Route::post('/organisasi/{organization}/suspend', [AdminOrganizationController::class, 'suspend'])->name('organizations.suspend');
        Route::post('/organisasi/{organization}/aktifkan', [AdminOrganizationController::class, 'unsuspend'])->name('organizations.unsuspend');

        /*
        | Master Data CRUD (F-32, sub-step 10.5).
        */
        Route::prefix('master')->as('master.')->group(function () {
            // Fakultas
            Route::get('/fakultas', [AdminFacultyController::class, 'index'])->name('faculties.index');
            Route::post('/fakultas', [AdminFacultyController::class, 'store'])->name('faculties.store');
            Route::put('/fakultas/{faculty}', [AdminFacultyController::class, 'update'])->name('faculties.update');
            Route::delete('/fakultas/{faculty}', [AdminFacultyController::class, 'destroy'])->name('faculties.destroy');

            // Program Studi
            Route::get('/prodi', [AdminStudyProgramController::class, 'index'])->name('study-programs.index');
            Route::post('/prodi', [AdminStudyProgramController::class, 'store'])->name('study-programs.store');
            Route::put('/prodi/{studyProgram}', [AdminStudyProgramController::class, 'update'])->name('study-programs.update');
            Route::delete('/prodi/{studyProgram}', [AdminStudyProgramController::class, 'destroy'])->name('study-programs.destroy');

            // Kategori
            Route::get('/kategori', [AdminCategoryController::class, 'index'])->name('categories.index');
            Route::post('/kategori', [AdminCategoryController::class, 'store'])->name('categories.store');
            Route::put('/kategori/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
            Route::delete('/kategori/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');
        });

        /*
        | Log Moderasi (F-33, sub-step 10.6).
        */
        Route::get('/log', [AdminModerationLogController::class, 'index'])->name('logs.index');
        Route::get('/log/export', [AdminModerationLogController::class, 'export'])->name('logs.export');
    });
});

/*
| Halaman internal: hanya hidup di laptop developer (sub-step 2.8 dan 3.1).
*/
if (app()->environment('local')) {
    Route::view('/_dev/komponen', 'dev.komponen')->name('dev.komponen');
    Route::view('/_dev/layout', 'dev.layout')->name('dev.layout');
    Route::view('/_dev/layout/panel', 'dev.panel-preview')->name('dev.layout.panel');
    Route::view('/_dev/layout/auth', 'dev.auth-preview')->name('dev.layout.auth');

    /*
    | Jalan pintas demo: masuk sebagai pengguna mana pun TANPA password, hanya
    | di APP_ENV=local. Dibutuhkan sebelum Fortify dipasang di Fase 4 supaya
    | halaman ber-login (tiket, panel) bisa dicoba. Tidak pernah aktif di
    | staging/produksi.
    */
    Route::get('/_dev/masuk/{user}', function (User $user) {
        Auth::login($user);

        return redirect()->route('tickets.index');
    })->name('dev.masuk');

    /*
    | Katalog komponen halaman (sub-step 3.2) memakai data seeder sungguhan.
    */
    Route::get('/_dev/halaman', function () {
        $events = Event::query()
            ->with(['organization', 'category'])
            ->withCount(['registrations as registrations_count' => fn ($query) => $query->active()])
            ->visible()
            ->upcoming()
            ->orderBy('start_at')
            ->take(4)
            ->get();

        $registration = Registration::query()
            ->with(['event.organization'])
            ->where('status', RegistrationStatus::Confirmed->value)
            ->first();

        $registrations = Registration::query()
            ->with(['user', 'event'])
            ->orderByDesc('id')
            ->paginate(5)
            ->withQueryString();

        return view('dev.halaman', [
            'events' => $events,
            'registration' => $registration,
            'registrations' => $registrations,
            'stats' => [
                ['label' => 'Pendaftaran aktif', 'value' => Registration::active()->count(), 'hint' => 'Dihitung terhadap kuota', 'icon' => 'ticket'],
                ['label' => 'Acara tayang', 'value' => Event::visible()->count(), 'hint' => 'Terbit dan tidak disembunyikan', 'icon' => 'calendar'],
                ['label' => 'Pengguna terdaftar', 'value' => User::query()->count(), 'hint' => 'Termasuk panitia dan superadmin', 'icon' => 'users'],
                ['label' => 'Menunggu verifikasi', 'value' => Registration::query()->where('status', RegistrationStatus::PendingVerification->value)->count(), 'hint' => 'Perlu tindakan panitia', 'icon' => 'clipboard-check'],
            ],
            'tabs' => [
                ['id' => 'semua', 'label' => 'Semua', 'count' => Registration::query()->count()],
                ['id' => 'menunggu', 'label' => 'Menunggu', 'count' => Registration::query()->where('status', RegistrationStatus::PendingVerification->value)->count()],
                ['id' => 'terkonfirmasi', 'label' => 'Terkonfirmasi', 'count' => Registration::query()->where('status', RegistrationStatus::Confirmed->value)->count()],
            ],
        ]);
    })->name('dev.halaman');
}
