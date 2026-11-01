<?php

namespace App\Livewire\Panitia;

use App\Actions\Registration\CancelCheckIn;
use App\Actions\Registration\CheckInParticipant;
use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Komponen reaktif Livewire untuk pengelolaan check-in digital peserta (F-28, Step 9.8).
 *
 * Fitur:
 * - Pencarian instan (kode tiket, NIM, nama, nomor telepon).
 * - Filter status kehadiran (semua, sudah hadir, belum hadir).
 * - Tombol aksi cepat Hadir / Batalkan Hadir tanpa reload halaman.
 * - Indikator live counter kehadiran (hadir / total terkonfirmasi).
 */
class CheckInList extends Component
{
    use WithPagination;

    public Event $event;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $filter = 'all';

    public ?string $feedbackMessage = null;

    public ?string $feedbackType = null; // 'success' | 'error'

    public function mount(Event $event): void
    {
        $this->event = $event;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    /**
     * Tandai kehadiran peserta (check-in digital).
     */
    public function checkIn(int $registrationId, CheckInParticipant $action): void
    {
        /** @var Registration $registration */
        $registration = Registration::query()
            ->where('event_id', $this->event->id)
            ->whereKey($registrationId)
            ->firstOrFail();

        Gate::authorize('checkin', $registration);

        /** @var User $actor */
        $actor = auth()->user();

        try {
            $updated = $action->handle($registration, $actor);
            $time = $updated->checked_in_at ? $updated->checked_in_at->timezone('Asia/Jakarta')->format('H:i') : '';

            $this->feedbackMessage = sprintf(
                'Berhasil: %s (%s) telah check-in pada pukul %s WIB.',
                $updated->user->name,
                $updated->ticket_code,
                $time
            );
            $this->feedbackType = 'success';
        } catch (RegistrationException $e) {
            $this->feedbackMessage = $e->getMessage();
            $this->feedbackType = 'error';
        }
    }

    /**
     * Batalkan status check-in kehadiran peserta.
     */
    public function cancelCheckIn(int $registrationId, CancelCheckIn $action): void
    {
        /** @var Registration $registration */
        $registration = Registration::query()
            ->where('event_id', $this->event->id)
            ->whereKey($registrationId)
            ->firstOrFail();

        Gate::authorize('checkin', $registration);

        /** @var User $actor */
        $actor = auth()->user();

        try {
            $updated = $action->handle($registration, $actor);

            $this->feedbackMessage = sprintf(
                'Check-in untuk %s (%s) berhasil dibatalkan.',
                $updated->user->name,
                $updated->ticket_code
            );
            $this->feedbackType = 'success';
        } catch (RegistrationException $e) {
            $this->feedbackMessage = $e->getMessage();
            $this->feedbackType = 'error';
        }
    }

    public function render(): View
    {
        // Hitungan statistik kehadiran
        $totalConfirmed = $this->event->registrations()
            ->where('status', RegistrationStatus::Confirmed)
            ->count();

        $totalCheckedIn = $this->event->registrations()
            ->where('status', RegistrationStatus::Confirmed)
            ->whereNotNull('checked_in_at')
            ->count();

        $totalPending = $totalConfirmed - $totalCheckedIn;
        $attendanceRate = $totalConfirmed > 0 ? (int) round(($totalCheckedIn / $totalConfirmed) * 100) : 0;

        /** @var Builder<Registration> $query */
        $query = $this->event->registrations()
            ->where('status', RegistrationStatus::Confirmed)
            ->with(['user.studyProgram', 'checkedInBy']);

        // Filter status kehadiran
        if ($this->filter === 'checked_in') {
            $query->whereNotNull('checked_in_at');
        } elseif ($this->filter === 'not_checked_in') {
            $query->whereNull('checked_in_at');
        }

        // Pencarian teks instan
        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $query->where(function (Builder $q) use ($term) {
                $q->where('ticket_code', 'like', "%{$term}%")
                    ->orWhereHas('user', function (Builder $uq) use ($term) {
                        $uq->where('name', 'like', "%{$term}%")
                            ->orWhere('nim', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%");
                    });
            });
        }

        // Urutan: yang baru check-in atau yang belum
        $query->orderByRaw('CASE WHEN checked_in_at IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('registrations.updated_at', 'desc');

        $registrations = $query->paginate(20);

        return view('livewire.panitia.check-in-list', [
            'registrations' => $registrations,
            'totalConfirmed' => $totalConfirmed,
            'totalCheckedIn' => $totalCheckedIn,
            'totalPending' => $totalPending,
            'attendanceRate' => $attendanceRate,
        ]);
    }
}

