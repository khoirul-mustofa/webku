<?php

namespace App\Listeners;

use App\Models\AuditLog;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationDisabled;

/**
 * Perubahan 2FA staf masuk audit log. Didaftarkan otomatis lewat event discovery
 * (setiap method `handle*` dengan type-hint event).
 */
class RecordTwoFactorAuditLog
{
    public function handleConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        AuditLog::record('user.two_factor_enabled', $event->user, actor: $event->user);
    }

    public function handleDisabled(TwoFactorAuthenticationDisabled $event): void
    {
        AuditLog::record('user.two_factor_disabled', $event->user, actor: $event->user);
    }

    public function handleRecoveryCodesGenerated(RecoveryCodesGenerated $event): void
    {
        AuditLog::record('user.recovery_codes_regenerated', $event->user, actor: $event->user);
    }
}
