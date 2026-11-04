<?php

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\UniqueCodeGenerator;
use Illuminate\Support\Facades\Cache;

/*
|--------------------------------------------------------------------------
| Sub-step 8.1b: UniqueCodeGenerator Tests (BR-09, ARCHITECTURE §7.3, F-19)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    Cache::flush();
    $this->generator = app(UniqueCodeGenerator::class);
});

describe('Step 8.1b: UniqueCodeGenerator (reserve, claim, release)', function () {

    it('returns 0 for free events', function () {
        $event = Event::factory()->published()->free()->create(['use_unique_code' => true]);
        $user = User::factory()->umb()->create();

        $code = $this->generator->reserve($event, $user);

        expect($code)->toBe(0)
            ->and($this->generator->claim($event, $user))->toBe(0);
    });

    it('returns 0 for paid events when use_unique_code is disabled', function () {
        $event = Event::factory()->published()->paid(50_000)->create([
            'use_unique_code' => false,
        ]);
        $user = User::factory()->umb()->create();

        $code = $this->generator->reserve($event, $user);

        expect($code)->toBe(0)
            ->and($this->generator->claim($event, $user))->toBe(0);
    });

    it('generates a valid unique code (1-999) for paid event with use_unique_code enabled', function () {
        $event = Event::factory()->published()->paid(50_000)->create([
            'use_unique_code' => true,
        ]);
        $user = User::factory()->umb()->create();

        $code = $this->generator->reserve($event, $user);

        expect($code)->toBeGreaterThanOrEqual(1)
            ->and($code)->toBeLessThanOrEqual(999);
    });

    it('keeps the code shown in the form (preferred code) even when the reserve cache expired', function () {
        $event = Event::factory()->published()->paid(50_000)->create([
            'use_unique_code' => true,
        ]);
        $user = User::factory()->umb()->create();

        $code = $this->generator->reserve($event, $user);
        expect($code)->toBeGreaterThanOrEqual(1);

        // Skenario nyata: form dibuka, lalu TTL cache habis sebelum submit.
        Cache::flush();

        expect($this->generator->claim($event, $user, $code))->toBe($code);
    });

    it('ignores a preferred code that another active registration already uses', function () {
        $event = Event::factory()->published()->paid(50_000)->create([
            'use_unique_code' => true,
        ]);
        $userA = User::factory()->umb()->create();
        $userB = User::factory()->umb()->create();

        $codeA = $this->generator->reserve($event, $userA);

        Registration::factory()->create([
            'event_id' => $event->id,
            'user_id' => $userA->id,
            'unique_code' => $codeA,
            'amount_due' => 50_000 + $codeA,
            'status' => RegistrationStatus::Confirmed,
        ]);

        $claimedB = $this->generator->claim($event, $userB, $codeA);

        expect($claimedB)->not->toBe($codeA)
            ->and($claimedB)->toBeGreaterThanOrEqual(0);
    });

    it('is idempotent: returns the same code on subsequent reserve calls for the same user', function () {
        $event = Event::factory()->published()->paid(75_000)->create([
            'use_unique_code' => true,
        ]);
        $user = User::factory()->umb()->create();

        $firstCode = $this->generator->reserve($event, $user);
        $secondCode = $this->generator->reserve($event, $user);
        $thirdCode = $this->generator->reserve($event, $user);

        expect($firstCode)->toBeGreaterThan(0)
            ->and($secondCode)->toBe($firstCode)
            ->and($thirdCode)->toBe($firstCode)
            ->and($this->generator->getReservedCode($event, $user))->toBe($firstCode);
    });

    it('allocates distinct unique codes to different users without collision', function () {
        $event = Event::factory()->published()->paid(25_000)->create([
            'use_unique_code' => true,
        ]);
        $user1 = User::factory()->umb()->create();
        $user2 = User::factory()->umb()->create();
        $user3 = User::factory()->umb()->create();

        $code1 = $this->generator->reserve($event, $user1);
        $code2 = $this->generator->reserve($event, $user2);
        $code3 = $this->generator->reserve($event, $user3);

        expect($code1)->not->toBe($code2)
            ->and($code2)->not->toBe($code3)
            ->and($code1)->not->toBe($code3);
    });

    it('never assigns codes that are currently active in the database', function () {
        $event = Event::factory()->published()->paid(30_000)->create([
            'use_unique_code' => true,
        ]);
        $existingUser = User::factory()->umb()->create();
        $newUser = User::factory()->umb()->create();

        // Buat registrasi aktif yang memakai unique_code = 100
        Registration::factory()->for($event)->for($existingUser)->confirmed()->create([
            'unique_code' => 100,
        ]);

        // Mock Cache agar candidate code = 100 tidak terpilih
        $codes = [];
        for ($i = 0; $i < 20; $i++) {
            $user = User::factory()->umb()->create();
            $code = $this->generator->reserve($event, $user);
            $codes[] = $code;
        }

        expect($codes)->not->toContain(100);
    });

    it('allows reusing unique codes that belonged to cancelled registrations', function () {
        $event = Event::factory()->published()->paid(40_000)->create([
            'use_unique_code' => true,
        ]);
        $priorUser = User::factory()->umb()->create();

        // Registrasi yang sudah dibatalkan
        Registration::factory()->for($event)->for($priorUser)->cancelled()->create([
            'unique_code' => 777,
        ]);

        // Simulasikan reservasi kode 777 oleh user baru
        $newUser = User::factory()->umb()->create();
        Cache::put($this->generator->userKey($event, $newUser), 777, now()->addMinutes(120));
        Cache::put($this->generator->codeKey($event, 777), $newUser->id, now()->addMinutes(120));

        $reserved = $this->generator->reserve($event, $newUser);
        expect($reserved)->toBe(777);
    });

    it('claims the reserved code and clears the temporary cache keys', function () {
        $event = Event::factory()->published()->paid(100_000)->create([
            'use_unique_code' => true,
        ]);
        $user = User::factory()->umb()->create();

        $reservedCode = $this->generator->reserve($event, $user);
        expect($reservedCode)->toBeGreaterThan(0);

        // Verifikasi cache terisi sebelum claim
        expect(Cache::has($this->generator->userKey($event, $user)))->toBeTrue()
            ->and(Cache::has($this->generator->codeKey($event, $reservedCode)))->toBeTrue();

        // Jalankan claim
        $claimedCode = $this->generator->claim($event, $user);
        expect($claimedCode)->toBe($reservedCode);

        // Verifikasi cache dibersihkan setelah claim
        expect(Cache::has($this->generator->userKey($event, $user)))->toBeFalse()
            ->and(Cache::has($this->generator->codeKey($event, $reservedCode)))->toBeFalse();
    });

    it('generates a fresh code during claim if user had no prior reservation', function () {
        $event = Event::factory()->published()->paid(60_000)->create([
            'use_unique_code' => true,
        ]);
        $user = User::factory()->umb()->create();

        // Langsung claim tanpa reserve terlebih dahulu
        $claimedCode = $this->generator->claim($event, $user);

        expect($claimedCode)->toBeGreaterThanOrEqual(1)
            ->and($claimedCode)->toBeLessThanOrEqual(999)
            // Cache langsung bersih setelah claim
            ->and(Cache::has($this->generator->userKey($event, $user)))->toBeFalse();
    });

    it('releases reserved cache keys on demand', function () {
        $event = Event::factory()->published()->paid(50_000)->create([
            'use_unique_code' => true,
        ]);
        $user = User::factory()->umb()->create();

        $code = $this->generator->reserve($event, $user);

        expect(Cache::has($this->generator->userKey($event, $user)))->toBeTrue()
            ->and(Cache::has($this->generator->codeKey($event, $code)))->toBeTrue();

        $this->generator->release($event, $code, $user);

        expect(Cache::has($this->generator->userKey($event, $user)))->toBeFalse()
            ->and(Cache::has($this->generator->codeKey($event, $code)))->toBeFalse();
    });

    it('calculates amount due and formats transfer instructions properly', function () {
        $event = Event::factory()->published()->paid(50_000)->create();

        // Tanpa kode unik
        expect($this->generator->calculateAmountDue($event, 0))->toBe(50_000)
            ->and($this->generator->transferInstruction($event, 0))->toContain('Rp 50.000');

        // Dengan kode unik 137 -> 50.137
        expect($this->generator->calculateAmountDue($event, 137))->toBe(50_137)
            ->and($this->generator->transferInstruction($event, 137))->toBe('Transfer persis Rp 50.137 agar panitia lebih cepat memverifikasi.');
    });
});
