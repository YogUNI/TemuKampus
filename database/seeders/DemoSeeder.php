<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Enums\ApplicationStatus;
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
use App\Models\ModerationLog;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\Registration;
use App\Models\RegistrationStatusLog;
use App\Models\StudyProgram;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data demo untuk local/staging (docs/06-DB-RULES-AND-EDGE-CASES.md §D).
 * Semua email `@example.test`, semua gambar bukti sintetis.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'password';

    /**
     * Kode prodi yang belum terkonfirmasi tim (uji "prodi tak dikenal").
     */
    protected const UNKNOWN_PROGRAM_CODES = ['999', '888', '777'];

    /**
     * @var array<int, User>
     */
    protected array $participants = [];

    public function run(): void
    {
        if (! app()->environment(['local', 'staging'])) {
            $this->command?->warn('DemoSeeder dilewati: hanya untuk local/staging.');

            return;
        }

        // Demo bisa dijalankan sendiri: pastikan data referensi ada.
        $this->call([
            FacultySeeder::class,
            StudyProgramSeeder::class,
            CategorySeeder::class,
        ]);

        $organizations = $this->seedOrganizations();
        $committees = $this->seedCommittees($organizations);
        $this->seedParticipants();
        $events = $this->seedEvents($organizations, $committees);
        $this->seedRegistrations($events, $organizations, $committees);
        $this->seedApplications();
        $this->backfillStudyPrograms();
        $this->seedModerationLogs();

        $this->command?->info(sprintf(
            'DemoSeeder: %d organisasi, %d panitia, %d peserta, %d event, %d pendaftaran, %d pengajuan.',
            Organization::count(),
            User::where('role', 'admin')->count(),
            count($this->participants),
            Event::withTrashed()->count(),
            Registration::count(),
            OrganizerApplication::count(),
        ));
    }

    /**
     * @return array<string, Organization>
     */
    protected function seedOrganizations(): array
    {
        $faculty = Faculty::query()->where('code', 'FASILKOM')->first();
        $informatika = StudyProgram::query()->where('code', '415')->first();
        $sistemInformasi = StudyProgram::query()->where('code', '418')->first();

        $specs = [
            'BEM FASILKOM' => [OrganizationType::BemFakultas, $faculty?->id, null, false],
            'HIMA TI' => [OrganizationType::Hima, $faculty?->id, $informatika?->id, false],
            'HIMA SI' => [OrganizationType::Hima, $faculty?->id, $sistemInformasi?->id, false],
            'UKK OASE' => [OrganizationType::Ukk, null, null, false],
            'UKM Fotografi' => [OrganizationType::Ukm, null, null, false],
            'UKM Musik' => [OrganizationType::Ukm, null, null, false],
            'BEM Universitas' => [OrganizationType::BemUniversitas, null, null, false],
            'UKM Debat' => [OrganizationType::Ukm, null, null, true],
        ];

        $organizations = [];

        foreach ($specs as $name => [$type, $facultyId, $programId, $suspended]) {
            $organization = Organization::firstOrNew(['slug' => Str::slug($name)]);

            $organization->forceFill([
                'name' => $name,
                'type' => $type->value,
                'faculty_id' => $facultyId,
                'study_program_id' => $programId,
                'description' => 'Organisasi kemahasiswaan Universitas Mercu Buana (data demo).',
                'instagram' => '@'.Str::replace('-', '', Str::slug($name)),
                'contact_email' => Str::slug($name).'@example.test',
                'status' => $suspended
                    ? OrganizationStatus::Suspended->value
                    : OrganizationStatus::Active->value,
            ]);

            $organization->save();

            $organizations[$name] = $organization;
        }

        return $organizations;
    }

    /**
     * 8 akun panitia: 1–2 per organisasi, satu akun di dua organisasi.
     *
     * @param  array<string, Organization>  $organizations
     * @return array<string, User>
     */
    protected function seedCommittees(array $organizations): array
    {
        $specs = [
            ['panitia.bemfasilkom@example.test', 'Panitia BEM FASILKOM', 'BEM FASILKOM', OrganizationRole::Owner],
            ['staff.bemfasilkom@example.test', 'Staf BEM FASILKOM', 'BEM FASILKOM', OrganizationRole::Staff],
            ['panitia.himati@example.test', 'Panitia HIMA TI', 'HIMA TI', OrganizationRole::Owner],
            ['staff.himati@example.test', 'Staf HIMA TI', 'HIMA TI', OrganizationRole::Staff],
            ['panitia.himasi@example.test', 'Panitia HIMA SI', 'HIMA SI', OrganizationRole::Owner],
            ['panitia.oase@example.test', 'Panitia UKK OASE', 'UKK OASE', OrganizationRole::Owner],
            ['panitia.fotografi@example.test', 'Panitia UKM Fotografi', 'UKM Fotografi', OrganizationRole::Owner],
            ['panitia.multi@example.test', 'Panitia Dua Organisasi', 'UKM Musik', OrganizationRole::Owner],
        ];

        $committees = [];

        foreach ($specs as [$email, $name, $organizationName, $role]) {
            $user = User::query()->where('email', $email)->first()
                ?? User::factory()->umb()->admin()->create(['email' => $email, 'name' => $name]);

            $organization = $organizations[$organizationName];

            OrganizationMember::updateOrCreate(
                ['organization_id' => $organization->id, 'user_id' => $user->id],
                ['role' => $role->value],
            );

            $committees[$organizationName] = $committees[$organizationName] ?? $user;
            $committees[$email] = $user;
        }

        // Akun switcher: juga anggota UKM Debat.
        OrganizationMember::updateOrCreate(
            [
                'organization_id' => $organizations['UKM Debat']->id,
                'user_id' => $committees['panitia.multi@example.test']->id,
            ],
            ['role' => OrganizationRole::Staff->value],
        );

        return $committees;
    }

    /**
     * 80 peserta: 70 UMB (3 dengan kode prodi tak dikenal, 5 belum verifikasi
     * email), 8 eksternal, 2 suspended.
     */
    protected function seedParticipants(): void
    {
        $programs = StudyProgram::query()->orderBy('code')->get();

        for ($i = 1; $i <= 70; $i++) {
            $email = "peserta{$i}@example.test";
            $user = User::query()->where('email', $email)->first();

            if ($user === null) {
                $program = $programs[($i - 1) % max($programs->count(), 1)] ?? null;
                $cohort = 2021 + (($i - 1) % 5);
                $unknown = in_array($i, [7, 21, 42], true);

                $user = User::factory()->umb($cohort)->create([
                    'name' => 'Peserta '.$i,
                    'email' => $email,
                    'study_program_id' => $unknown ? null : $program?->id,
                ]);

                if ($unknown) {
                    $code = self::UNKNOWN_PROGRAM_CODES[array_search($i, [7, 21, 42], true)];
                    $user->forceFill([
                        'nim' => $code.sprintf('%02d', $cohort % 100).sprintf('%06d', $i),
                    ])->save();
                }

                if (in_array($i, [3, 14, 27, 38, 55], true)) {
                    $user->forceFill(['email_verified_at' => null])->save();
                }
            }

            $this->participants[] = $user;
        }

        for ($i = 1; $i <= 8; $i++) {
            $email = "eksternal{$i}@example.test";

            $this->participants[] = User::query()->where('email', $email)->first()
                ?? User::factory()->external()->create(['email' => $email, 'name' => 'Peserta Eksternal '.$i]);
        }

        for ($i = 1; $i <= 2; $i++) {
            $email = "suspend{$i}@example.test";

            $this->participants[] = User::query()->where('email', $email)->first()
                ?? User::factory()->umb()->suspended()->create(['email' => $email, 'name' => 'Peserta Suspend '.$i]);
        }
    }

    /**
     * 18 event dengan semua kondisi UI (gratis/berbayar, SKP, restricted,
     * penuh, kuota null, lewat, berlangsung, draf, cancelled, hidden,
     * online/hybrid, jendela belum dibuka & sudah ditutup).
     *
     * @param  array<string, Organization>  $organizations
     * @param  array<string, User>  $committees
     * @return array<int, Event>
     */
    protected function seedEvents(array $organizations, array $committees): array
    {
        $specs = [
            [
                'slug' => 'seminar-ai-2026',
                'title' => 'Seminar Kecerdasan Artifisial 2026',
                'org' => 'HIMA TI',
                'category' => 'seminar',
                'start' => 10,
                'quota' => 100,
                'skp' => 2,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'workshop-ui-ux',
                'title' => 'Workshop UI/UX untuk Pemula',
                'org' => 'HIMA SI',
                'category' => 'workshop',
                'start' => 14,
                'quota' => 30,
                'price' => 25_000,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'pameran-foto-kampus',
                'title' => 'Pameran Foto Kampus',
                'org' => 'UKM Fotografi',
                'category' => 'seni-budaya',
                'start' => 7,
                'quota' => 50,
                'audience' => Audience::Public,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'konser-akustik',
                'title' => 'Konser Akustik Malam Kampus',
                'org' => 'UKM Musik',
                'category' => 'seni-budaya',
                'start' => 21,
                'quota' => 200,
                'price' => 35_000,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'oase-tech-summit',
                'title' => 'OASE Technology Summit',
                'org' => 'UKK OASE',
                'category' => 'seminar',
                'start' => 30,
                'quota' => 150,
                'price' => 50_000,
                'skp' => 4,
                'format' => EventFormat::Hybrid,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'bem-orientasi-kampus',
                'title' => 'Orientasi Kehidupan Kampus',
                'org' => 'BEM Universitas',
                'category' => 'pelatihan',
                'start' => 45,
                'quota' => null,
                'audience' => Audience::Public,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'lomba-debat-nasional',
                'title' => 'Lomba Debat Nasional',
                'org' => 'UKM Debat',
                'category' => 'lomba',
                'start' => 25,
                'quota' => 32,
                'price' => 75_000,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'hima-ti-coding-bootcamp',
                'title' => 'Coding Bootcamp HIMA TI',
                'org' => 'HIMA TI',
                'category' => 'pelatihan',
                'start' => 5,
                'quota' => 5,
                'price' => 20_000,
                'status' => EventStatus::Published,
                'full' => true,
            ],
            [
                'slug' => 'seminar-karier-fasilkom',
                'title' => 'Seminar Karier FASILKOM',
                'org' => 'BEM FASILKOM',
                'category' => 'seminar',
                'start' => 12,
                'quota' => 80,
                'skp' => 2,
                'audience' => Audience::Restricted,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'webinar-cyber-security',
                'title' => 'Webinar Cyber Security',
                'org' => 'HIMA TI',
                'category' => 'seminar',
                'start' => 9,
                'quota' => 500,
                'format' => EventFormat::Online,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'workshop-figma-hybrid',
                'title' => 'Workshop Figma (Hybrid)',
                'org' => 'HIMA SI',
                'category' => 'workshop',
                'start' => 16,
                'quota' => 60,
                'price' => 15_000,
                'format' => EventFormat::Hybrid,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'rekrutmen-panitia-fasilkom',
                'title' => 'Rekrutmen Panitia FASILKOM',
                'org' => 'BEM FASILKOM',
                'category' => 'rekrutmen-kepanitiaan',
                'start' => 6,
                'quota' => 40,
                'registration_open_at' => 3,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'turnamen-futsal-umb',
                'title' => 'Turnamen Futsal UMB',
                'org' => 'BEM Universitas',
                'category' => 'olahraga',
                'start' => 28,
                'quota' => 64,
                'price' => 100_000,
                'registration_close_at' => -1,
                'status' => EventStatus::Published,
            ],
            [
                'slug' => 'draft-seminar-blockchain',
                'title' => 'Seminar Blockchain (draf)',
                'org' => 'HIMA TI',
                'category' => 'seminar',
                'start' => 20,
                'quota' => 60,
                'status' => EventStatus::Draft,
            ],
            [
                'slug' => 'cancelled-workshop-musik',
                'title' => 'Workshop Produksi Musik (dibatalkan)',
                'org' => 'UKM Musik',
                'category' => 'workshop',
                'start' => 18,
                'quota' => 40,
                'price' => 10_000,
                'status' => EventStatus::Cancelled,
            ],
            [
                'slug' => 'hidden-seminar-data',
                'title' => 'Seminar Data Science (disembunyikan)',
                'org' => 'HIMA SI',
                'category' => 'seminar',
                'start' => 11,
                'quota' => 90,
                'status' => EventStatus::Published,
                'hidden' => true,
            ],
            [
                'slug' => 'ended-seminar-startup',
                'title' => 'Seminar Startup Digital',
                'org' => 'HIMA TI',
                'category' => 'seminar',
                'start' => -4,
                'quota' => 120,
                'status' => EventStatus::Published,
                'ended' => true,
            ],
            [
                'slug' => 'ongoing-oase-hackathon',
                'title' => 'OASE Hackathon 24 Jam',
                'org' => 'UKK OASE',
                'category' => 'lomba',
                'start' => 0,
                'quota' => 100,
                'price' => 40_000,
                'status' => EventStatus::Published,
                'ongoing' => true,
            ],
        ];

        $events = [];

        foreach ($specs as $spec) {
            $organization = $organizations[$spec['org']];
            // BEM Universitas belum punya akun panitia di set demo 8 orang;
            // `created_by` hanya menandai pencatat, bukan keanggotaan.
            $creator = $committees[$spec['org']] ?? $committees['panitia.bemfasilkom@example.test'];
            $category = Category::query()->where('slug', $spec['category'])->first();
            $isPaid = isset($spec['price']);

            $event = Event::firstOrNew(['slug' => $spec['slug']]);

            if ($event->exists) {
                $events[] = $event;

                continue;
            }

            $startAt = $this->startAt($spec);
            $status = $spec['status'];

            $event->forceFill([
                'organization_id' => $organization->id,
                'created_by' => $creator->id,
                'category_id' => $category?->id,
                'title' => $spec['title'],
                'slug' => $spec['slug'],
                'summary' => 'Acara kemahasiswaan UMB: '.$spec['title'].'.',
                'description' => 'Deskripsi demo untuk '.$spec['title'].'. '
                    .'Data ini dihasilkan DemoSeeder dan bukan acara sungguhan.',
                'format' => ($spec['format'] ?? EventFormat::Offline)->value,
                'location_name' => isset($spec['format']) && $spec['format'] !== EventFormat::Offline
                    ? 'Gedung Serbaguna UMB'
                    : 'Gedung '.chr(65 + count($events) % 5).' UMB',
                'location_address' => 'Jl. Meruya Selatan No. 1, Jakarta Barat',
                'online_url' => isset($spec['format']) && $spec['format'] !== EventFormat::Offline
                    ? 'https://zoom.us/j/'.fake()->numerify('##########')
                    : null,
                // Grup WhatsApp peserta: hanya ditampilkan untuk pendaftar berstatus
                // confirmed (BR-13), jadi aman diisi untuk semua acara demo.
                'wa_group_link' => 'https://chat.whatsapp.com/'.Str::random(22),
                'start_at' => $startAt,
                'end_at' => $startAt->addHours(3),
                'registration_open_at' => isset($spec['registration_open_at'])
                    ? CarbonImmutable::now()->addDays($spec['registration_open_at'])
                    : null,
                'registration_close_at' => isset($spec['registration_close_at'])
                    ? CarbonImmutable::now()->addDays($spec['registration_close_at'])
                    : null,
                'quota' => $spec['quota'],
                'is_paid' => $isPaid,
                'price' => $spec['price'] ?? 0,
                'use_unique_code' => $isPaid,
                'payment_bank_name' => $isPaid ? 'BCA' : null,
                'payment_account_number' => $isPaid ? '1234567890' : null,
                'payment_account_name' => $isPaid ? 'Kemahasiswaan UMB' : null,
                'skp_points' => $spec['skp'] ?? null,
                'certificate_provided' => true,
                'audience' => ($spec['audience'] ?? Audience::UmbOnly)->value,
                'status' => $status->value,
                'published_at' => $status === EventStatus::Draft ? null : CarbonImmutable::now()->subDays(2),
                'hidden_at' => isset($spec['hidden']) ? CarbonImmutable::now() : null,
                'hidden_reason' => isset($spec['hidden']) ? 'Dilaporkan karena judul menyesatkan.' : null,
            ]);

            $event->save();

            if (($spec['audience'] ?? null) === Audience::Restricted) {
                $this->restrictToFasilkom($event);
            }

            if (isset($spec['full'])) {
                $this->fillQuota($event);
            }

            $events[] = $event;
        }

        return $events;
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    protected function startAt(array $spec): CarbonImmutable
    {
        if (isset($spec['ongoing'])) {
            return CarbonImmutable::now()->subHours(2);
        }

        if (isset($spec['ended'])) {
            return CarbonImmutable::now()->subDays(4);
        }

        return CarbonImmutable::now()->addDays($spec['start']);
    }

    protected function restrictToFasilkom(Event $event): void
    {
        $faculty = Faculty::query()->where('code', 'FASILKOM')->first();
        $programs = StudyProgram::query()->whereIn('code', ['415', '418'])->pluck('id');

        if ($faculty !== null) {
            $event->faculties()->sync([$faculty->id]);
        }

        $event->studyPrograms()->sync($programs->all());

        $event->forceFill(['cohort_min' => 2022, 'cohort_max' => 2025])->save();
    }

    /**
     * Isi kuota sampai penuh dengan pendaftaran `confirmed`.
     */
    protected function fillQuota(Event $event): void
    {
        $seats = (int) $event->quota;

        for ($i = 0; $i < $seats; $i++) {
            $participant = $this->participants[$i];

            if (Registration::query()->where('event_id', $event->id)->where('user_id', $participant->id)->exists()) {
                continue;
            }

            Registration::factory()->confirmed()->create([
                'event_id' => $event->id,
                'user_id' => $participant->id,
                'amount_due' => 0,
            ]);
        }
    }

    /**
     * 300 pendaftaran tersebar dengan semua status, beberapa memakai hash
     * bukti yang sama, beberapa sudah check-in.
     *
     * @param  array<int, Event>  $events
     * @param  array<string, Organization>  $organizations
     * @param  array<string, User>  $committees
     */
    protected function seedRegistrations(array $events, array $organizations, array $committees): void
    {
        $target = 300;
        $existing = Registration::query()->count();

        if ($existing >= $target) {
            $this->command?->info("Pendaftaran sudah {$existing}, seeding pendaftaran dilewati.");

            return;
        }

        // Event draf tidak pernah menerima pendaftaran; event yang sudah penuh dilewati.
        $registrable = array_values(array_filter(
            $events,
            fn (Event $event): bool => $event->status !== EventStatus::Draft
                && ($event->quota === null || $event->registrationsCount < $event->quota),
        ));

        $verifierByEvent = [];

        foreach ($registrable as $event) {
            $organizationName = array_search($event->organization_id, array_map(
                fn (Organization $organization): int => $organization->id,
                $organizations,
            ), true);

            $verifierByEvent[$event->id] = $organizationName !== false
                ? ($committees[$organizationName] ?? null)
                : null;
        }

        $pairs = [];

        foreach ($registrable as $event) {
            foreach ($this->participants as $participant) {
                $pairs[] = [$event->id, $participant->id];
            }
        }

        // Deterministik: seed tetap agar urutan hasil sama di setiap mesin.
        mt_srand(20261028);
        shuffle($pairs);

        $proofImages = $this->proofImages();
        $created = 0;

        foreach ($pairs as $index => [$eventId, $userId]) {
            if ($created >= $target - $existing) {
                break;
            }

            if (Registration::query()->where('event_id', $eventId)->where('user_id', $userId)->exists()) {
                continue;
            }

            $event = $registrable[array_search($eventId, array_column($registrable, 'id'), true)] ?? null;

            if ($event === null) {
                continue;
            }

            $status = $this->statusFor($index);
            $verifier = $verifierByEvent[$event->id] ?? null;

            $registration = Registration::factory()->create([
                'event_id' => $eventId,
                'user_id' => $userId,
                'amount_due' => $event->is_paid ? $event->price : 0,
            ]);

            $updates = ['status' => $status->value];

            if ($event->is_paid && in_array($status, [
                RegistrationStatus::PendingVerification,
                RegistrationStatus::NeedsRevision,
                RegistrationStatus::Confirmed,
            ], true)) {
                $path = $this->copyProof($proofImages[$index % count($proofImages)]);
                $updates['payment_proof_path'] = $path;
                // Hash ISI berkas (bukan path): beberapa pendaftaran sengaja
                // memakai gambar yang sama agar duplikat bukti bisa diuji.
                $updates['payment_proof_hash'] = hash('sha256', (string) Storage::disk('proofs')->get($path));
                $updates['proof_uploaded_at'] = now();
            }

            if (in_array($status, [
                RegistrationStatus::Confirmed,
                RegistrationStatus::NeedsRevision,
                RegistrationStatus::Rejected,
            ], true)) {
                $updates['verified_by'] = $verifier?->id;
                $updates['verified_at'] = now();
            }

            if ($status === RegistrationStatus::NeedsRevision) {
                $updates['review_note'] = 'Bukti transfer buram, mohon unggah ulang.';
            }

            if ($status === RegistrationStatus::Rejected) {
                $updates['review_note'] = 'Bukti transfer bukan untuk acara ini.';
            }

            if ($status === RegistrationStatus::Cancelled) {
                $updates['cancelled_at'] = now();
            }

            $eventHasStarted = $event->start_at !== null && $event->start_at->isPast();

            if ($status === RegistrationStatus::Confirmed && $eventHasStarted && $index % 3 === 0) {
                $updates['checked_in_at'] = now();
                $updates['checked_in_by'] = $verifier?->id;
            }

            $registration->forceFill($updates)->save();

            if ($status !== RegistrationStatus::PendingVerification) {
                RegistrationStatusLog::create([
                    'registration_id' => $registration->id,
                    'from_status' => RegistrationStatus::PendingVerification->value,
                    'to_status' => $status->value,
                    'actor_id' => $verifier?->id,
                ]);
            }

            $created++;
        }
    }

    protected function statusFor(int $index): RegistrationStatus
    {
        return match (true) {
            $index % 17 === 0 => RegistrationStatus::Rejected,
            $index % 13 === 0 => RegistrationStatus::Cancelled,
            $index % 11 === 0 => RegistrationStatus::NeedsRevision,
            $index % 4 === 0 => RegistrationStatus::PendingVerification,
            default => RegistrationStatus::Confirmed,
        };
    }

    /**
     * Enam gambar bukti sintetis (bukan data asli) di disk privat.
     *
     * @return array<int, string>
     */
    protected function proofImages(): array
    {
        $disk = Storage::disk('proofs');
        $paths = [];

        for ($i = 1; $i <= 6; $i++) {
            $path = "demo/bukti-{$i}.jpg";

            if (! $disk->exists($path)) {
                $disk->put($path, $this->syntheticJpeg($i));
            }

            $paths[] = $path;
        }

        return $paths;
    }

    protected function copyProof(string $source): string
    {
        $disk = Storage::disk('proofs');
        $target = '2026/11/'.Str::uuid().'.jpg';

        $disk->copy($source, $target);

        return $target;
    }

    /**
     * JPEG sintetis: kotak warna + nomor bukti, tanpa data pribadi.
     */
    protected function syntheticJpeg(int $index): string
    {
        $image = imagecreatetruecolor(480, 640);
        $palette = [[36, 71, 245], [16, 185, 129], [245, 158, 11], [198, 47, 47], [18, 22, 43], [99, 102, 241]];

        [$r, $g, $b] = $palette[($index - 1) % count($palette)];

        imagefilledrectangle($image, 0, 0, 479, 639, imagecolorallocate($image, 245, 245, 240));
        imagefilledrectangle($image, 24, 24, 456, 140, imagecolorallocate($image, $r, $g, $b));
        imagestring($image, 5, 40, 70, "BUKTI TRANSFER DEMO {$index}", imagecolorallocate($image, 255, 255, 255));
        imagestring($image, 3, 40, 180, 'TemuKampus - data sintetis, bukan transaksi asli', imagecolorallocate($image, 60, 60, 60));
        imagestring($image, 3, 40, 210, 'Nominal: Rp '.(25_000 * $index), imagecolorallocate($image, 60, 60, 60));

        ob_start();
        imagejpeg($image, null, 70);
        $contents = (string) ob_get_clean();

        imagedestroy($image);

        return $contents;
    }

    /**
     * 6 pengajuan penyelenggara: 3 pending, 2 approved, 1 rejected.
     */
    protected function seedApplications(): void
    {
        $specs = [
            ['ajuan.fotografi@example.test', 'UKM Sinematografi', OrganizationType::Ukm, ApplicationStatus::Pending],
            ['ajuan.robotik@example.test', 'UKK Robotika', OrganizationType::Ukk, ApplicationStatus::Pending],
            ['ajuan.esport@example.test', 'UKM Esport', OrganizationType::Ukm, ApplicationStatus::Pending],
            ['ajuan.padus@example.test', 'UKM Paduan Suara', OrganizationType::Ukm, ApplicationStatus::Approved],
            ['ajuan.riset@example.test', 'UKK Riset Ilmiah', OrganizationType::Ukk, ApplicationStatus::Approved],
            ['ajuan.koperasi@example.test', 'Koperasi Mahasiswa', OrganizationType::Lainnya, ApplicationStatus::Rejected],
        ];

        foreach ($specs as [$email, $orgName, $type, $status]) {
            $user = User::query()->where('email', $email)->first()
                ?? User::factory()->umb()->create(['email' => $email, 'name' => 'Pengaju '.$orgName]);

            $application = OrganizerApplication::firstOrNew(['user_id' => $user->id]);

            $application->forceFill([
                'proposed_org_name' => $orgName,
                'proposed_org_type' => $type->value,
                'reason' => 'Kami ingin menyelenggarakan kegiatan rutin dan membutuhkan kanal pendaftaran resmi.',
                'status' => $status->value,
                'reviewed_at' => $status === ApplicationStatus::Pending ? null : now(),
                'review_note' => $status === ApplicationStatus::Rejected
                    ? 'Dokumen pendirian organisasi belum lengkap.'
                    : null,
            ]);

            $application->save();
        }
    }

    /**
     * Log moderasi mengikuti keadaan yang sudah dibuat seeder: acara yang
     * disembunyikan dan akun yang ditangguhkan. Tabelnya append-only.
     */
    protected function seedModerationLogs(): void
    {
        $superadmin = User::query()->where('role', Role::Superadmin->value)->first();

        if ($superadmin === null) {
            return;
        }

        $hiddenEvents = Event::query()->whereNotNull('hidden_at')->get(['id', 'hidden_reason']);

        foreach ($hiddenEvents as $event) {
            ModerationLog::query()->firstOrCreate(
                ['action' => 'event.hide', 'target_type' => 'event', 'target_id' => $event->id],
                [
                    'actor_id' => $superadmin->id,
                    'reason' => $event->hidden_reason ?? 'Melanggar syarat penggunaan.',
                ],
            );
        }

        $suspended = User::query()->where('status', UserStatus::Suspended->value)->get(['id', 'suspended_reason']);

        foreach ($suspended as $user) {
            ModerationLog::query()->firstOrCreate(
                ['action' => 'user.suspend', 'target_type' => 'user', 'target_id' => $user->id],
                [
                    'actor_id' => $superadmin->id,
                    'reason' => $user->suspended_reason ?? 'Laporan pelanggaran dari pengguna.',
                ],
            );
        }
    }

    /**
     * NIM UMB = 3 digit kode prodi + 2 digit angkatan + 4 digit urut.
     * Seeder ulang harus memperbaiki akun lama yang belum tertaut prodi,
     * kecuali kode prodinya memang sengaja tidak dikenal (data uji BR-01).
     */
    protected function backfillStudyPrograms(): void
    {
        $programs = StudyProgram::query()->pluck('id', 'code');

        // Semua pengguna ber-NIM, bukan hanya yang study_program_id-nya kosong:
        // data demo lama sempat mengisi prodi secara acak sehingga NIM 415xxx
        // (Teknik Informatika) tercatat sebagai Teknik Sipil. Prodi selalu
        // diturunkan ulang dari 3 digit pertama NIM (BR-02).
        User::query()
            ->where('account_type', AccountType::Umb->value)
            ->whereNotNull('nim')
            ->get(['id', 'nim', 'study_program_id'])
            ->each(function (User $user) use ($programs): void {
                $programId = $programs[substr((string) $user->nim, 0, 3)] ?? null;

                if ($programId !== null) {
                    $user->forceFill(['study_program_id' => $programId])->save();
                }
            });
    }
}
