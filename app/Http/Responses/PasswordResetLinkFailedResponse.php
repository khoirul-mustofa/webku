<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Http\Responses\FailedPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Email tidak terdaftar atau permintaan yang di-throttle mendapat respons yang sama
 * dengan permintaan berhasil, agar daftar email terdaftar tidak bisa ditebak.
 */
class PasswordResetLinkFailedResponse extends FailedPasswordResetLinkRequestResponse
{
    public function toResponse($request): Response
    {
        if (in_array($this->status, [Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            return $request->wantsJson()
                ? response()->json(['message' => trans(Password::RESET_LINK_SENT)])
                : back()->with('status', trans(Password::RESET_LINK_SENT));
        }

        return parent::toResponse($request);
    }
}
