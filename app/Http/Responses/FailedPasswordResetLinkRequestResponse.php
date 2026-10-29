<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedPasswordResetLinkRequestResponseContract;
use Symfony\Component\HttpFoundation\Response;

class FailedPasswordResetLinkRequestResponse implements FailedPasswordResetLinkRequestResponseContract
{
    /**
     * The response status language key.
     */
    protected string $status;

    /**
     * Create a new response instance.
     */
    public function __construct(string $status)
    {
        $this->status = $status;
    }

    /**
     * Create an HTTP response that represents the object.
     *
     * Menerapkan prinsip anti-enumerasi (docs/05-FEATURE-SPECS-A.md §F-04, ARCH §13):
     * Jika email pengguna tidak ditemukan (Password::INVALID_USER), kirim respons sukses yang
     * identik ("Jika email terdaftar, tautan atur ulang sudah dikirim.") sehingga penyerang
     * tidak dapat membedakan mana email yang terdaftar dan mana yang tidak.
     *
     * @param  Request  $request
     * @return Response
     *
     * @throws ValidationException
     */
    public function toResponse($request)
    {
        if ($this->status === Password::INVALID_USER) {
            return $request->wantsJson()
                ? new JsonResponse(['message' => trans('passwords.sent')], 200)
                : back()->with('status', trans('passwords.sent'));
        }

        if ($request->wantsJson()) {
            throw ValidationException::withMessages([
                'email' => [trans($this->status)],
            ]);
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => trans($this->status)]);
    }
}
