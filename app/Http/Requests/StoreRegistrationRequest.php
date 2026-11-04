<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreRegistrationRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diotorisasi untuk mengajukan request ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pendaftaran event (F-19, docs/05-FEATURE-SPECS-B.md).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Event|null $event */
        $event = $this->route('event');
        $isPaid = $event instanceof Event ? $event->is_paid : false;

        $rules = [
            'consent' => ['required', 'accepted'],
            'answers' => ['nullable', 'array'],
        ];

        if ($isPaid) {
            $rules['payment_proof'] = [
                'required',
                'file',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:4096', // 4 MB (ProofStorage::MAX_KB)
            ];

            // Kode unik yang di-reserve saat form dibuka (lihat GET create).
            if ($event->use_unique_code) {
                $rules['unique_code'] = ['nullable', 'integer', 'min:1', 'max:999'];
            }
        } else {
            $rules['payment_proof'] = ['nullable'];
        }

        return $rules;
    }

    /**
     * Kuota penuh ditolak sedini mungkin (defense-in-depth; cek final di dalam
     * transaksi RegisterToEvent tetap sumber kebenaran, BR-06).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Event|null $event */
            $event = $this->route('event');

            if (! $event instanceof Event || $event->quota === null) {
                return;
            }

            $activeCount = $event->registrations()->active()->count();

            if ($activeCount >= $event->quota) {
                $validator->errors()->add('quota', __('registration.errors.FULL'));
            }
        });
    }

    /**
     * Pesan kustom validasi dari kamus teks bahasa Indonesia (docs/07-MESSAGES-AND-EMAILS.md §2).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'consent.required' => __('registration.errors.CONSENT_REQUIRED'),
            'consent.accepted' => __('registration.errors.CONSENT_REQUIRED'),
            'payment_proof.required' => __('registration.errors.PROOF_REQUIRED'),
            'payment_proof.file' => __('registration.errors.PROOF_INVALID'),
            'payment_proof.image' => __('registration.errors.PROOF_INVALID'),
            'payment_proof.mimes' => __('registration.errors.PROOF_INVALID'),
            'payment_proof.max' => __('registration.errors.PROOF_INVALID'),
        ];
    }
}
