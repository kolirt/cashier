<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands;

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Services\CheckboxClientInterface;
use Illuminate\Console\Command;

/**
 * Daily shift close for every active register: when a shift is OPENED with a
 * positive cash balance it withdraws the balance (an incasation — a negative
 * service receipt) and then closes the shift.
 */
final class CloseShiftsCommand extends Command
{
    protected $signature = 'checkbox:close-shifts';

    protected $description = 'Close open Checkbox shifts (with incasation when needed)';

    public function handle(
        CashRegisterRepositoryInterface $registers,
        CheckboxClientInterface $client,
    ): int {
        $closed = 0;

        foreach ($registers->allActive() as $register) {
            if (!$register->isCheckboxConfigured()) {
                continue;
            }

            $signedIn = $client->signIn(
                (string) $register->getCheckboxLogin(),
                (string) $register->getCheckboxPassword(),
                (string) $register->getCheckboxLicenseKey(),
                $register->getIsProduction(),
            );

            if (!$signedIn) {
                continue;
            }

            try {
                if ($client->getShiftStatus() !== 'OPENED') {
                    continue;
                }

                $balance = $client->getBalance();

                if ($balance > 0) {
                    // Incasation: withdraw the drawer balance before closing.
                    $client->serviceReceipt(-$balance);
                }

                $client->closeShift();
                $closed++;
            } finally {
                $client->signOut();
            }
        }

        $this->info(sprintf('Closed %d shift(s).', $closed));

        return self::SUCCESS;
    }
}
