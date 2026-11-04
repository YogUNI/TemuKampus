<?php

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use App\Notifications\EventCancelledNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Notification::fake();
});

if (! function_exists('createRealImage')) {
    function createRealImage(int $width, int $height, string $format = 'jpeg', string $name = 'poster.jpg'): UploadedFile
    {
        $im = imagecreatetruecolor($width, $height);
        $bg = imagecolorallocate($im, 36, 71, 245);
        imagefilledrectangle($im, 0, 0, $width, $height, (int) $bg);

        $tempPath = (string) tempnam(sys_get_temp_dir(), 'test_img_');

        if ($format === 'png') {
            imagepng($im, $tempPath);
            $mime = 'image/png';
        } elseif ($format === 'webp') {
            imagewebp($im, $tempPath);
            $mime = 'image/webp';
        } else {
            imagejpeg($im, $tempPath, 90);
            $mime = 'image/jpeg';
        }

        imagedestroy($im);

        return new UploadedFile($tempPath, $name, $mime, null, true);
    }
}

function seedTestEnvironment(): array
{
    $faculty = Faculty::firstOrCreate(
        ['code' => 'FASILKOM'],
        ['name' => 'Fakultas Ilmu Komputer']
    );

    $prodiTi = StudyProgram::firstOrCreate(
        ['code' => '415'],
        ['name' => 'Teknik Informatika', 'faculty_id' => $faculty->id, 'degree_level' => 'S1']
    );

    $prodiSi = StudyProgram::firstOrCreate(
        ['code' => '418'],
        ['name' => 'Sistem Informasi', 'faculty_id' => $faculty->id, 'degree_level' => 'S1']
    );

    $category = Category::firstOrCreate(
        ['slug' => 'seminar-teknologi'],
        ['name' => 'Seminar Teknologi']
    );

    // Organisasi A (HIMA TI)
    $orgA = Organization::forceCreate([
        'name' => 'HIMA TI Testing',
        'slug' => 'himati-test-'.uniqid(),
        'type' => OrganizationType::Hima,
        'faculty_id' => $faculty->id,
        'study_program_id' => $prodiTi->id,
        'status' => OrganizationStatus::Active,
    ]);

    // Organisasi B (HIMA SI)
    $orgB = Organization::forceCreate([
        'name' => 'HIMA SI Testing',
        'slug' => 'himasi-test-'.uniqid(),
        'type' => OrganizationType::Hima,
        'faculty_id' => $faculty->id,
        'study_program_id' => $prodiSi->id,
        'status' => OrganizationStatus::Active,
    ]);

    // Panitia A (HIMA TI)
    $panitiaA = User::factory()->admin()->create([
        'status' => UserStatus::Active,
    ]);
    OrganizationMember::create([
        'organization_id' => $orgA->id,
        'user_id' => $panitiaA->id,
        'role' => OrganizationRole::Owner,
    ]);

    // Staf A (HIMA TI)
    $stafA = User::factory()->admin()->create([
        'status' => UserStatus::Active,
    ]);
    OrganizationMember::create([
        'organization_id' => $orgA->id,
        'user_id' => $stafA->id,
        'role' => OrganizationRole::Staff,
    ]);

    // Panitia B (HIMA SI)
    $panitiaB = User::factory()->admin()->create([
        'status' => UserStatus::Active,
    ]);
    OrganizationMember::create([
        'organization_id' => $orgB->id,
        'user_id' => $panitiaB->id,
        'role' => OrganizationRole::Owner,
    ]);

    // User reguler (Mahasiswa)
    $regularUser = User::factory()->create([
        'role' => Role::User,
        'status' => UserStatus::Active,
        'study_program_id' => $prodiTi->id,
        'cohort_year' => 2024,
    ]);

    // Superadmin
    $superadmin = User::factory()->superadmin()->create([
        'status' => UserStatus::Active,
    ]);

    return compact('faculty', 'prodiTi', 'prodiSi', 'category', 'orgA', 'orgB', 'panitiaA', 'stafA', 'panitiaB', 'regularUser', 'superadmin');
}

test('Journey 1: Guest dan Mahasiswa Reguler ditolak dari seluruh area manajemen panitia', function () {
    $env = seedTestEnvironment();

    // 1. Guest diarahkan ke login
    $this->get(route('organizer.dashboard'))->assertRedirect(route('login'));
    $this->get(route('organizer.events.index'))->assertRedirect(route('login'));
    $this->get(route('panitia.events.create'))->assertRedirect(route('login'));

    // 2. Mahasiswa reguler (role user) mendapat 403 Forbidden pada dashboard & index
    $this->actingAs($env['regularUser'])->get(route('organizer.dashboard'))->assertForbidden();
    $this->actingAs($env['regularUser'])->get(route('organizer.events.index'))->assertForbidden();

    // Pada /panitia/acara/buat, mahasiswa tanpa organisasi melihat panduan onboarding (200 OK)
    $this->actingAs($env['regularUser'])->get(route('panitia.events.create'))
        ->assertOk()
        ->assertSee('Kamu belum punya organisasi');

    // 3. Mahasiswa reguler mencoba POST store event -> 403 Forbidden
    $this->actingAs($env['regularUser'])->post(route('organizer.events.store'), [
        'title' => 'Percobaan Ilegal Mahasiswa',
        'category_id' => $env['category']->id,
        'start_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
        'end_at' => now()->addDays(3)->addHours(2)->format('Y-m-d\TH:i'),
    ])->assertForbidden();
});

test('Journey 2: Panitia dan Staf dapat membuat draf dan mengelolanya, tapi Panitia Org lain diblokir (IDOR)', function () {
    $env = seedTestEnvironment();

    // Panitia A membuka form buat event
    $createPage = $this->actingAs($env['panitiaA'])->get(route('panitia.events.create'));
    $createPage->assertOk()
        ->assertSee('Buat acara')
        ->assertSee('Info')
        ->assertSee('Waktu & tempat')
        ->assertSee('Peserta & kuota')
        ->assertSee('Pembayaran');

    // Panitia A membuat draf event baru (tanpa poster dulu sesuai Errata #2)
    $storeResponse = $this->actingAs($env['panitiaA'])->post(route('organizer.events.store'), [
        'title' => 'Workshop AI Terapan HIMA TI',
        'category_id' => $env['category']->id,
        'summary' => 'Belajar dasar AI praktis untuk mahasiswa',
        'description' => 'Workshop komprehensif implementasi model AI terkini dalam web modern.',
        'format' => 'offline',
        'location_name' => 'Lab Komputer FASILKOM',
        'location_address' => 'Kampus Meruya Gedung D',
        'start_at' => now()->addDays(5)->setTime(9, 0)->format('Y-m-d\TH:i'),
        'end_at' => now()->addDays(5)->setTime(16, 0)->format('Y-m-d\TH:i'),
        'registration_open_at' => now()->addDay()->format('Y-m-d\TH:i'),
        'registration_close_at' => now()->addDays(4)->format('Y-m-d\TH:i'),
        'quota' => 50,
        'audience' => 'umb_only',
        'is_paid' => 0,
        'terms_agreed' => '1',
    ]);

    $event = Event::where('title', 'Workshop AI Terapan HIMA TI')->first();
    expect($event)->not->toBeNull();
    expect($event->organization_id)->toBe($env['orgA']->id);
    expect($event->status)->toBe(EventStatus::Draft);

    $storeResponse->assertRedirect(route('organizer.events.edit', $event));

    // Staf dari Org yang sama (Staf A) boleh melihat halaman edit & mengubahnya
    $this->actingAs($env['stafA'])
        ->get(route('organizer.events.edit', $event))
        ->assertOk()
        ->assertSee('Workshop AI Terapan HIMA TI');

    // IDOR Protection: Panitia B (HIMA SI) dilarang mengakses acara HIMA TI
    $this->actingAs($env['panitiaB'])->get(route('organizer.events.edit', $event))->assertForbidden();
    $this->actingAs($env['panitiaB'])->get(route('organizer.events.preview', $event))->assertForbidden();
    $this->actingAs($env['panitiaB'])->put(route('organizer.events.update', $event), [
        'title' => 'Hacked by Panitia B',
        'category_id' => $env['category']->id,
        'start_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
        'end_at' => now()->addDays(5)->addHours(2)->format('Y-m-d\TH:i'),
        'is_paid' => 0,
    ])->assertForbidden();
    $this->actingAs($env['panitiaB'])->post(route('organizer.events.publish', $event))->assertForbidden();
    $this->actingAs($env['panitiaB'])->post(route('organizer.events.cancel', $event), [
        'cancellation_reason' => 'Dibatalkan oleh organisasi lain secara ilegal',
    ])->assertForbidden();
    $this->actingAs($env['panitiaB'])->delete(route('organizer.events.destroy', $event))->assertForbidden();
});

test('Journey 3: Alur Pratinjau, Checklist Validasi Publikasi, dan Publikasi Berhasil', function () {
    $env = seedTestEnvironment();

    // Buat draf event yang belum punya poster
    $event = Event::forceCreate([
        'organization_id' => $env['orgA']->id,
        'created_by' => $env['panitiaA']->id,
        'category_id' => $env['category']->id,
        'title' => 'Seminar Cloud Computing',
        'slug' => 'seminar-cloud-computing',
        'summary' => 'Pengenalan cloud architecture',
        'description' => 'Seminar mendalam mengenai best practice arsitektur cloud serverless.',
        'format' => EventFormat::Offline,
        'location_name' => 'Auditorium UMB',
        'start_at' => now()->addDays(7),
        'end_at' => now()->addDays(7)->addHours(4),
        'registration_close_at' => now()->addDays(6),
        'quota' => 100,
        'audience' => Audience::UmbOnly,
        'is_paid' => false,
        'status' => EventStatus::Draft,
    ]);

    // 1. Panitia melihat halaman pratinjau
    $preview = $this->actingAs($env['panitiaA'])->get(route('organizer.events.preview', $event));
    $preview->assertOk()
        ->assertSee('Pratinjau')
        ->assertSee('Seminar Cloud Computing')
        ->assertSee('Checklist Kelengkapan Publikasi')
        ->assertSee('Lengkapi semua checklist di atas untuk menerbitkan acara.');

    // 2. Panitia mencoba publish padahal poster belum ada -> dilarang
    $this->actingAs($env['panitiaA'])
        ->post(route('organizer.events.publish', $event))
        ->assertSessionHasErrors();

    // 3. Panitia mengunggah poster (masih gratis)
    $poster = createRealImage(1080, 1350, 'jpeg', 'poster.jpg');
    $upRes = $this->actingAs($env['panitiaA'])->post(route('organizer.events.update', $event), [
        '_method' => 'PUT',
        'title' => 'Seminar Cloud Computing',
        'category_id' => $env['category']->id,
        'summary' => 'Pengenalan cloud architecture',
        'description' => 'Seminar mendalam mengenai best practice arsitektur cloud serverless.',
        'format' => 'offline',
        'location_name' => 'Auditorium UMB',
        'start_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
        'end_at' => now()->addDays(7)->addHours(4)->format('Y-m-d\TH:i'),
        'registration_close_at' => now()->addDays(6)->format('Y-m-d\TH:i'),
        'quota' => 100,
        'audience' => 'umb_only',
        'is_paid' => 0,
        'poster' => $poster,
    ]);
    $upRes->assertSessionHasNoErrors();

    $event->refresh();
    expect($event->poster_path)->not->toBeNull();

    // 4. Ubah menjadi acara berbayar lengkap dengan rekening bank (BR-19)
    $upRes2 = $this->actingAs($env['panitiaA'])->post(route('organizer.events.update', $event), [
        '_method' => 'PUT',
        'title' => 'Seminar Cloud Computing',
        'category_id' => $env['category']->id,
        'summary' => 'Pengenalan cloud architecture',
        'description' => 'Seminar mendalam mengenai best practice arsitektur cloud serverless.',
        'format' => 'offline',
        'location_name' => 'Auditorium UMB',
        'start_at' => now()->addDays(7)->format('Y-m-d\TH:i'),
        'end_at' => now()->addDays(7)->addHours(4)->format('Y-m-d\TH:i'),
        'registration_close_at' => now()->addDays(6)->format('Y-m-d\TH:i'),
        'quota' => 100,
        'audience' => 'umb_only',
        'is_paid' => 1,
        'price' => 35000,
        'use_unique_code' => 1,
        'payment_bank_name' => 'BCA',
        'payment_account_number' => '1234567890',
        'payment_account_name' => 'HIMA TI UMB',
    ]);
    $upRes2->assertSessionHasNoErrors();

    // 5. Sekarang pratinjau siap dipublikasikan
    $preview3 = $this->actingAs($env['panitiaA'])->get(route('organizer.events.preview', $event));
    $preview3->assertOk()
        ->assertSee('syarat terpenuhi')
        ->assertSee('Publikasikan Acara')
        ->assertDontSee('Lengkapi semua checklist di atas untuk menerbitkan acara.');

    // 6. Klik Publikasikan
    $publishResponse = $this->actingAs($env['panitiaA'])->post(route('organizer.events.publish', $event));
    $publishResponse->assertRedirect(route('organizer.events.preview', $event))
        ->assertSessionHas('status', 'Dipublikasikan. Bagikan link-nya ke temanmu.');

    $event->refresh();
    expect($event->status)->toBe(EventStatus::Published);
    expect($event->published_at)->not->toBeNull();
});

test('Journey 4: Interaksi Peserta dan Kunci Aturan Bisnis (BR-14 edit-lock & BR-28 unpublish-lock)', function () {
    $env = seedTestEnvironment();

    $event = Event::forceCreate([
        'organization_id' => $env['orgA']->id,
        'created_by' => $env['panitiaA']->id,
        'category_id' => $env['category']->id,
        'title' => 'Web Development Bootcamp',
        'slug' => 'web-dev-bootcamp',
        'summary' => 'Bootcamp coding web',
        'description' => 'Pelatihan intensif pembuatan aplikasi web modern bersertifikat resmi.',
        'format' => EventFormat::Offline,
        'location_name' => 'Lab 301',
        'start_at' => now()->addDays(10),
        'end_at' => now()->addDays(10)->addHours(6),
        'registration_close_at' => now()->addDays(8),
        'quota' => 30,
        'audience' => Audience::UmbOnly,
        'is_paid' => true,
        'price' => 50000,
        'payment_bank_name' => 'Mandiri',
        'payment_account_number' => '987654321',
        'payment_account_name' => 'Bendahara Panitia',
        'poster_path' => 'posters/test.webp',
        'status' => EventStatus::Published,
        'published_at' => now()->subDay(),
    ]);

    // Simulasi 1: Belum ada pendaftar -> Panitia bebas batalkan publikasi (kembali ke draf)
    $unpubResponse = $this->actingAs($env['panitiaA'])->post(route('organizer.events.unpublish', $event));
    $unpubResponse->assertRedirect(route('organizer.events.edit', $event))
        ->assertSessionHas('status', 'Publikasi acara dibatalkan. Acara kembali menjadi draf.');

    $event->refresh();
    expect($event->status)->toBe(EventStatus::Draft);

    // Publikasikan lagi
    $this->actingAs($env['panitiaA'])->post(route('organizer.events.publish', $event));
    $event->refresh();
    expect($event->status)->toBe(EventStatus::Published);

    // Simulasi 2: User reguler mendaftar (status pending_verification)
    Registration::forceCreate([
        'event_id' => $event->id,
        'user_id' => $env['regularUser']->id,
        'ticket_code' => 'TIK-TEST-001',
        'status' => RegistrationStatus::PendingVerification,
        'amount_due' => 50000,
        'consent_at' => now(),
    ]);

    // E-17: Panitia mencoba mengubah is_paid / harga setelah ada pendaftar -> DITOLAK
    $updatePaidAttempt = $this->actingAs($env['panitiaA'])->put(route('organizer.events.update', $event), [
        'title' => 'Web Development Bootcamp',
        'category_id' => $env['category']->id,
        'start_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
        'end_at' => now()->addDays(10)->addHours(6)->format('Y-m-d\TH:i'),
        'registration_close_at' => now()->addDays(8)->format('Y-m-d\TH:i'),
        'quota' => 30,
        'is_paid' => 0, // Mencoba mengubah jadi gratis
    ]);
    $updatePaidAttempt->assertSessionHasErrors(['is_paid']);

    // E-16: Panitia mencoba menurunkan kuota di bawah jumlah pendaftar aktif (misal jadi 0) -> DITOLAK
    $updateQuotaAttempt = $this->actingAs($env['panitiaA'])->put(route('organizer.events.update', $event), [
        'title' => 'Web Development Bootcamp',
        'category_id' => $env['category']->id,
        'start_at' => now()->addDays(10)->format('Y-m-d\TH:i'),
        'end_at' => now()->addDays(10)->addHours(6)->format('Y-m-d\TH:i'),
        'registration_close_at' => now()->addDays(8)->format('Y-m-d\TH:i'),
        'quota' => 0, // Di bawah 1 peserta aktif
        'is_paid' => 1,
        'price' => 50000,
    ]);
    $updateQuotaAttempt->assertSessionHasErrors(['quota']);

    // BR-28: Panitia mencoba batal-publikasi saat ada pendaftar aktif -> DITOLAK
    $this->actingAs($env['panitiaA'])->post(route('organizer.events.unpublish', $event))->assertForbidden();

    // Hapus acara saat ada pendaftar -> DITOLAK
    $this->actingAs($env['panitiaA'])->delete(route('organizer.events.destroy', $event))->assertForbidden();
});

test('Journey 5: Pembatalan Acara dengan Notifikasi M8 ke Peserta Terdaftar', function () {
    $env = seedTestEnvironment();

    $event = Event::forceCreate([
        'organization_id' => $env['orgA']->id,
        'created_by' => $env['panitiaA']->id,
        'category_id' => $env['category']->id,
        'title' => 'Seminar Cyber Security',
        'slug' => 'seminar-cyber-security',
        'summary' => 'Mengenal keamanan siber',
        'description' => 'Seminar pertahanan keamanan aplikasi web dan identifikasi celah injeksi.',
        'format' => EventFormat::Offline,
        'location_name' => 'Aula Gedung C',
        'start_at' => now()->addDays(4),
        'end_at' => now()->addDays(4)->addHours(3),
        'registration_close_at' => now()->addDays(3),
        'quota' => 50,
        'audience' => Audience::Public,
        'is_paid' => false,
        'status' => EventStatus::Published,
        'published_at' => now()->subDays(2),
    ]);

    // Peserta terdaftar
    $reg = Registration::forceCreate([
        'event_id' => $event->id,
        'user_id' => $env['regularUser']->id,
        'ticket_code' => 'TIK-CYBER-001',
        'status' => RegistrationStatus::Confirmed,
        'amount_due' => 0,
        'consent_at' => now(),
    ]);

    // 1. Panitia mencoba membatalkan tanpa alasan valid (kurang dari 10 karakter)
    $failCancel = $this->actingAs($env['panitiaA'])->post(route('organizer.events.cancel', $event), [
        'cancellation_reason' => 'Batal ya', // < 10 char
    ]);
    $failCancel->assertSessionHasErrors(['cancellation_reason']);

    // 2. Panitia membatalkan dengan alasan memadai
    $reason = 'Pemateri berhalangan hadir secara mendadak karena tugas kenegaraan.';
    $cancelResponse = $this->actingAs($env['panitiaA'])->post(route('organizer.events.cancel', $event), [
        'cancellation_reason' => $reason,
    ]);

    $cancelResponse->assertRedirect(route('organizer.events.preview', $event))
        ->assertSessionHas('status', 'Event dibatalkan. Peserta dikabari lewat email.');

    $event->refresh();
    expect($event->status)->toBe(EventStatus::Cancelled);
    expect($event->cancellation_reason)->toBe($reason);
    expect($event->cancelled_at)->not->toBeNull();

    // Notifikasi M8 terkirim ke peserta aktif
    Notification::assertSentTo($env['regularUser'], EventCancelledNotification::class);
});

test('Journey 6: Pembersihan Berkas saat Draf Tanpa Pendaftar Dihapus', function () {
    $env = seedTestEnvironment();

    $posterPath = 'posters/draft-to-delete.webp';
    $qrisPath = 'qris/draft-to-delete.webp';
    Storage::disk('public')->put($posterPath, 'dummy poster content');
    Storage::disk('public')->put($qrisPath, 'dummy qris content');

    $event = Event::forceCreate([
        'organization_id' => $env['orgA']->id,
        'created_by' => $env['panitiaA']->id,
        'category_id' => $env['category']->id,
        'title' => 'Draf yang Akan Dihapus',
        'slug' => 'draf-dihapus',
        'summary' => 'Draf untuk tes hapus',
        'description' => 'Deskripsi draf yang akan segera dibuang oleh panitia.',
        'format' => EventFormat::Online,
        'online_url' => 'https://meet.google.com/test',
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
        'registration_close_at' => now()->addDays(4),
        'quota' => 20,
        'audience' => Audience::Public,
        'is_paid' => false,
        'poster_path' => $posterPath,
        'payment_qris_path' => $qrisPath,
        'status' => EventStatus::Draft,
    ]);

    $response = $this->actingAs($env['panitiaA'])->delete(route('organizer.events.destroy', $event));
    $response->assertRedirect(route('organizer.events.index'))
        ->assertSessionHas('status', 'Draf acara berhasil dihapus.');

    expect(Event::find($event->id))->toBeNull();
    expect(Event::withTrashed()->find($event->id)->trashed())->toBeTrue();

    // Storage files cleaned up
    Storage::disk('public')->assertMissing($posterPath);
    Storage::disk('public')->assertMissing($qrisPath);
});

test('Journey 7: Pengguna dengan Banyak Organisasi (Org Switcher) Terisolasi dengan Benar', function () {
    $env = seedTestEnvironment();

    // Buat Organisasi C
    $orgC = Organization::forceCreate([
        'name' => 'UKM Robotika Testing',
        'slug' => 'ukm-robotika-'.uniqid(),
        'type' => OrganizationType::Ukm,
        'status' => OrganizationStatus::Active,
    ]);

    // Panitia Multi terdaftar di Org A dan Org C
    $multiPanitia = User::factory()->admin()->create([
        'status' => UserStatus::Active,
    ]);
    OrganizationMember::create(['organization_id' => $env['orgA']->id, 'user_id' => $multiPanitia->id, 'role' => OrganizationRole::Owner]);
    OrganizationMember::create(['organization_id' => $orgC->id, 'user_id' => $multiPanitia->id, 'role' => OrganizationRole::Owner]);

    // Buat event untuk Org A dan Org C
    $eventA = Event::forceCreate([
        'organization_id' => $env['orgA']->id,
        'created_by' => $multiPanitia->id,
        'category_id' => $env['category']->id,
        'title' => 'Acara Spesifik Org A',
        'slug' => 'acara-org-a',
        'summary' => 'Ringkasan Org A',
        'description' => 'Deskripsi lengkap acara khusus organisasi A untuk pengujian switcher.',
        'format' => EventFormat::Offline,
        'location_name' => 'Gedung A',
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
        'status' => EventStatus::Draft,
    ]);

    $eventC = Event::forceCreate([
        'organization_id' => $orgC->id,
        'created_by' => $multiPanitia->id,
        'category_id' => $env['category']->id,
        'title' => 'Acara Spesifik Org C Robotika',
        'slug' => 'acara-org-c',
        'summary' => 'Ringkasan Org C',
        'description' => 'Deskripsi lengkap acara khusus organisasi C untuk pengujian switcher.',
        'format' => EventFormat::Offline,
        'location_name' => 'Lab Robotika',
        'start_at' => now()->addDays(6),
        'end_at' => now()->addDays(6)->addHours(3),
        'status' => EventStatus::Draft,
    ]);

    // Saat aktif di Org A:
    $resA = $this->actingAs($multiPanitia)
        ->withSession(['active_organization_id' => $env['orgA']->id])
        ->get(route('organizer.events.index'));

    $resA->assertOk()
        ->assertSee('Acara Spesifik Org A')
        ->assertDontSee('Acara Spesifik Org C Robotika');

    // Beralih ke Org C via Org Switcher
    $switchResponse = $this->actingAs($multiPanitia)
        ->post(route('organizer.switch'), ['organization_id' => $orgC->id]);
    $switchResponse->assertRedirect();

    // Sekarang daftar acara menampilkan acara Org C saja
    $resC = $this->actingAs($multiPanitia)
        ->withSession(['active_organization_id' => $orgC->id])
        ->get(route('organizer.events.index'));

    $resC->assertOk()
        ->assertSee('Acara Spesifik Org C Robotika')
        ->assertDontSee('Acara Spesifik Org A');
});

test('Journey 8: Acara Tersembunyi (Hidden oleh Superadmin) Terkunci dari Edit dan Publish Panitia (BR-15)', function () {
    $env = seedTestEnvironment();

    $event = Event::forceCreate([
        'organization_id' => $env['orgA']->id,
        'created_by' => $env['panitiaA']->id,
        'category_id' => $env['category']->id,
        'title' => 'Acara Kontroversial',
        'slug' => 'acara-kontroversial',
        'summary' => 'Acara yang bermasalah',
        'description' => 'Deskripsi acara yang disembunyikan oleh pihak kampus/superadmin.',
        'format' => EventFormat::Offline,
        'location_name' => 'Aula Utama',
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
        'status' => EventStatus::Published,
        'hidden_at' => now(),
        'hidden_reason' => 'Melanggar norma kampus',
    ]);

    // Panitia A mencoba mengedit -> 403 Forbidden
    $this->actingAs($env['panitiaA'])->get(route('organizer.events.edit', $event))->assertForbidden();
    $this->actingAs($env['panitiaA'])->put(route('organizer.events.update', $event), [
        'title' => 'Ubah Judul Acara Kontroversial',
        'category_id' => $env['category']->id,
        'start_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
        'end_at' => now()->addDays(5)->addHours(2)->format('Y-m-d\TH:i'),
    ])->assertForbidden();

    // Panitia A mencoba mempublikasikan -> 403 Forbidden
    $this->actingAs($env['panitiaA'])->post(route('organizer.events.publish', $event))->assertForbidden();

    // Superadmin tetap memiliki otoritas
    $this->actingAs($env['superadmin'])->get(route('organizer.events.preview', $event))->assertOk();
});
