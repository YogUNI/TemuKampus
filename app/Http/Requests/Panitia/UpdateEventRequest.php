<?php

namespace App\Http\Requests\Panitia;

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateEventRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna berwenang membuat request ini (F-10, ARCHITECTURE §11).
     */
    public function authorize(): bool
    {
        $event = $this->route('event');

        if (! $event instanceof Event) {
            return false;
        }

        return $this->user()?->can('update', $event) ?? false;
    }

    /**
     * Persiapkan dan normalisasi input sebelum validasi.
     */
    protected function prepareForValidation(): void
    {
        $isPaid = $this->boolean('is_paid');

        $this->merge([
            'is_paid' => $isPaid,
            'price' => $isPaid ? (int) $this->input('price', 0) : 0,
            'use_unique_code' => $isPaid && $this->boolean('use_unique_code', true),
            'certificate_provided' => $this->boolean('certificate_provided'),
            'slug' => $this->filled('slug') ? strtolower(trim((string) $this->input('slug'))) : null,
        ]);
    }

    /**
     * Aturan validasi pembaruan draf acara (F-10, BR-14, BR-19..21).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $currentYear = (int) now()->year;

        return [
            'title' => ['required', 'string', 'min:5', 'max:160'],
            'slug' => ['nullable', 'string', 'min:3', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'summary' => ['nullable', 'string', 'max:280'],
            'description' => ['nullable', 'string', 'max:10000'],
            'format' => ['required', Rule::enum(EventFormat::class)],
            'location_name' => ['nullable', 'string', 'max:160'],
            'location_address' => ['nullable', 'string', 'max:255'],
            'online_url' => ['nullable', 'string', 'url', 'starts_with:https://', 'max:500'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date'],
            'registration_open_at' => ['nullable', 'date'],
            'registration_close_at' => ['nullable', 'date'],
            'quota' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'publish_now' => ['nullable', 'boolean'],
            'is_paid' => ['required', 'boolean'],
            'price' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'use_unique_code' => ['nullable', 'boolean'],
            'payment_bank_name' => ['nullable', 'string', 'max:60'],
            'payment_account_number' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/'],
            'payment_account_name' => ['nullable', 'string', 'max:100'],
            'payment_qris' => [
                'nullable',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp',
                'mimes:jpeg,jpg,png,webp',
                'max:2048',
            ],
            'remove_qris' => ['nullable', 'boolean'],
            'payment_instructions' => ['nullable', 'string', 'max:1000'],
            'skp_points' => ['nullable', 'integer', 'min:1', 'max:100'],
            'certificate_provided' => ['nullable', 'boolean'],
            'audience' => ['required', Rule::enum(Audience::class)],
            'cohort_min' => ['nullable', 'integer', 'min:2000', 'max:'.($currentYear + 1)],
            'cohort_max' => ['nullable', 'integer', 'min:2000', 'max:'.($currentYear + 1)],
            'wa_group_link' => ['nullable', 'string', 'url', 'max:500'],
            'poster' => [
                'nullable',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp',
                'mimes:jpeg,jpg,png,webp',
                'max:'.(int) config('temukampus.max_poster_kb', 3072),
                'dimensions:min_width=600,min_height=750,max_width=6000,max_height=6000',
            ],
            'remove_poster' => ['nullable', 'boolean'],
            'faculty_ids' => ['nullable', 'array'],
            'faculty_ids.*' => ['integer', 'exists:faculties,id'],
            'study_program_ids' => ['nullable', 'array'],
            'study_program_ids.*' => ['integer', 'exists:study_programs,id'],
        ];
    }

    /**
     * Validasi lanjutan lintas-field (BR-14, BR-21, BR-19, F-10, F-12).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Event $event */
                $event = $this->route('event');

                // BR-14: Batasan edit event setelah ada pendaftaran aktif
                $activeRegistrationsCount = $event->registrations()->active()->count();

                if ($activeRegistrationsCount > 0) {
                    if ($this->has('is_paid') && $this->boolean('is_paid') !== $event->is_paid) {
                        $validator->errors()->add('is_paid', 'Jenis acara tidak dapat diubah setelah ada pendaftaran aktif.');
                    }

                    if ($this->has('price') && (int) $this->input('price') !== $event->price) {
                        $validator->errors()->add('price', 'Harga tiket tidak dapat diubah setelah ada pendaftaran aktif.');
                    }

                    if ($this->has('quota') && $this->filled('quota') && (int) $this->input('quota') < $activeRegistrationsCount) {
                        $validator->errors()->add('quota', "Kuota tidak boleh kurang dari jumlah pendaftaran aktif ({$activeRegistrationsCount}).");
                    }
                }

                $startAt = $this->date('start_at');
                $endAt = $this->date('end_at');

                if ($startAt && $endAt) {
                    if ($endAt->lessThanOrEqualTo($startAt)) {
                        $validator->errors()->add('end_at', 'Waktu selesai harus setelah waktu mulai.');
                    } elseif ($startAt->diffInDays($endAt, false) > 14) {
                        $validator->errors()->add('end_at', 'Durasi acara maksimal 14 hari sejak waktu mulai.');
                    }
                }

                $regOpen = $this->date('registration_open_at');
                $regClose = $this->date('registration_close_at');

                if ($regOpen && $regClose && $regClose->lessThan($regOpen)) {
                    $validator->errors()->add('registration_close_at', 'Penutupan pendaftaran tidak boleh sebelum pembukaan pendaftaran.');
                }

                if ($regClose && $endAt && $regClose->greaterThan($endAt)) {
                    $validator->errors()->add('registration_close_at', 'Penutupan pendaftaran tidak boleh melebihi waktu selesai acara.');
                }

                $cohortMin = $this->input('cohort_min');
                $cohortMax = $this->input('cohort_max');

                if ($cohortMin && $cohortMax && (int) $cohortMin > (int) $cohortMax) {
                    $validator->errors()->add('cohort_min', 'Angkatan awal tidak boleh lebih besar dari angkatan akhir.');
                }

                if ($this->input('audience') === Audience::Restricted->value) {
                    $hasFaculties = ! empty($this->input('faculty_ids'));
                    $hasPrograms = ! empty($this->input('study_program_ids'));
                    $hasCohort = ! empty($cohortMin) || ! empty($cohortMax);

                    if (! $hasFaculties && ! $hasPrograms && ! $hasCohort) {
                        $validator->errors()->add('audience', 'Pilih minimal satu fakultas, program studi, atau angkatan untuk audiens terbatas.');
                    }
                }

                if ($this->boolean('is_paid')) {
                    $price = (int) $this->input('price');
                    if ($price < 1000 || $price > 10000000) {
                        $validator->errors()->add('price', 'Harga tiket untuk acara berbayar harus antara Rp 1.000 sampai Rp 10.000.000.');
                    }

                    $hasNewQris = $this->hasFile('payment_qris');
                    $qrisRemoved = $this->boolean('remove_qris');
                    $hasExistingQris = ! empty($event->payment_qris_path) && ! $qrisRemoved;
                    $hasQris = $hasNewQris || $hasExistingQris;

                    $accountNumber = $this->input('payment_account_number');
                    $bankName = $this->input('payment_bank_name');
                    $accountName = $this->input('payment_account_name');

                    $hasBankAccount = ! empty($accountNumber) || ! empty($bankName) || ! empty($accountName);

                    if (! $hasQris && ! $hasBankAccount) {
                        $validator->errors()->add('payment_bank_name', 'Acara berbayar wajib menyertakan minimal salah satu: rekening bank atau gambar QRIS.');
                    }

                    if ($hasBankAccount) {
                        if (empty($bankName)) {
                            $validator->errors()->add('payment_bank_name', 'Nama bank wajib diisi jika menggunakan rekening.');
                        }
                        if (empty($accountNumber)) {
                            $validator->errors()->add('payment_account_number', 'Nomor rekening wajib diisi.');
                        } elseif (strlen((string) $accountNumber) < 5 || strlen((string) $accountNumber) > 30) {
                            $validator->errors()->add('payment_account_number', 'Nomor rekening harus terdiri dari 5 sampai 30 digit angka.');
                        }
                        if (empty($accountName)) {
                            $validator->errors()->add('payment_account_name', 'Atas nama rekening wajib diisi.');
                        }
                    }
                }

                if ($waLink = $this->input('wa_group_link')) {
                    if (! preg_match('/^(https?:\/\/)?(chat\.whatsapp\.com|wa\.me|whatsapp\.com\/channel)\/.+/i', (string) $waLink)) {
                        $validator->errors()->add('wa_group_link', 'Tautan grup WhatsApp harus berupa tautan resmi WhatsApp (chat.whatsapp.com).');
                    }
                }
            },
        ];
    }

    /**
     * Pesan kustom untuk validasi berkas poster (F-11).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'poster.file' => 'Berkas poster tidak valid.',
            'poster.mimetypes' => 'Poster harus berupa gambar bertipe JPG, PNG, atau WebP.',
            'poster.mimes' => 'Poster harus berupa berkas bertipe: jpeg, jpg, png, atau webp.',
            'poster.max' => 'Ukuran poster tidak boleh lebih dari 3 MB.',
            'poster.dimensions' => 'Dimensi poster minimal 600×750 piksel dan maksimal 6000×6000 piksel.',
            'payment_qris.file' => 'Berkas QRIS tidak valid.',
            'payment_qris.mimetypes' => 'QRIS harus berupa gambar bertipe JPG, PNG, atau WebP.',
            'payment_qris.mimes' => 'QRIS harus berupa berkas bertipe: jpeg, jpg, png, atau webp.',
            'payment_qris.max' => 'Ukuran QRIS tidak boleh lebih dari 2 MB.',
            'payment_account_number.regex' => 'Nomor rekening hanya boleh berisi angka.',
        ];
    }
}
