<?php

namespace App\Console\Commands;

use App\Enums\LicenseStatus;
use App\Models\License;
use App\Notifications\LicenseRenewalReminderNotification;
use App\Services\Licenses\LicenseRenewer;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Number;

/**
 * Kirim email pengingat perpanjangan ke lisensi aktif yang masa updatenya berakhir dalam
 * REMIND_DAYS_BEFORE hari (RTD-069). Sekali per masa update: `renewal_reminded_for`
 * menyimpan `updates_until` saat pengingat dikirim.
 */
class RemindLicenseRenewals extends Command
{
    public const REMIND_DAYS_BEFORE = 14;

    protected $signature = 'licenses:remind-renewal';

    protected $description = 'Kirim pengingat perpanjangan masa update lisensi';

    public function handle(LicenseRenewer $renewer): int
    {
        $sent = 0;

        License::query()
            ->with('user')
            ->where('status', LicenseStatus::Active)
            ->whereBetween('updates_until', [now(), now()->addDays(self::REMIND_DAYS_BEFORE)])
            ->where(fn ($query) => $query->whereNull('renewal_reminded_for')->orWhereColumn('renewal_reminded_for', '!=', 'updates_until'))
            ->chunkById(100, function (Collection $licenses) use ($renewer, &$sent): void {
                $quotes = $renewer->quotes($licenses);

                foreach ($licenses as $license) {
                    $quote = $quotes[$license->id] ?? null;
                    if ($quote === null) {
                        continue;
                    }

                    $price = Number::currency($quote['amount'], in: $quote['product']->currency, locale: 'id', precision: 0);
                    $license->user->notify(new LicenseRenewalReminderNotification($license, $price));
                    $license->forceFill(['renewal_reminded_for' => $license->updates_until])->save();
                    $sent++;
                }
            });

        $this->components->info("Pengingat terkirim: {$sent}.");

        return self::SUCCESS;
    }
}
