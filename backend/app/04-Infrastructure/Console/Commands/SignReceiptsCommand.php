<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands;

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\OrderReceipt\OrderReceiptRepositoryInterface;
use App\Application\Interfaces\Services\CheckboxClientInterface;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Domain\Fiscal\Entities\OrderReceipt\OrderReceipt;
use App\Infrastructure\Jobs\Checkbox\OpenShiftJob;
use App\Infrastructure\Jobs\Checkbox\SignReceiptJob;
use App\Infrastructure\Services\Checkbox\CheckboxSchedule;
use Illuminate\Console\Command;

/**
 * Drives the receipt-signing pipeline. Groups the pending unsigned receipts by
 * register; for an OPENED shift it dispatches a SignReceiptJob per receipt,
 * otherwise it queues an OpenShiftJob to bring the shift up. Skips entirely
 * during the shift-closing window.
 */
final class SignReceiptsCommand extends Command
{
    protected $signature = 'checkbox:sign-receipts';

    protected $description = 'Dispatch signing jobs for pending fiscal receipts';

    public function handle(
        OrderReceiptRepositoryInterface $receipts,
        CashRegisterRepositoryInterface $registers,
        CheckboxClientInterface $client,
        CheckboxSchedule $schedule,
    ): int {
        if ($schedule->isInClosingWindow()) {
            $this->info('Inside the closing window — skipping receipt signing.');

            return self::SUCCESS;
        }

        /** @var array<string, list<OrderReceipt>> $byRegister */
        $byRegister = [];

        foreach ($receipts->pendingUnsigned() as $receipt) {
            $byRegister[$receipt->getCashRegisterId()->getValueAsString()][] = $receipt;
        }

        $dispatched = 0;

        foreach ($byRegister as $registerId => $group) {
            $register = $registers->find(CashRegisterId::fromString($registerId));

            if (is_null($register) || !$register->getIsActive() || !$register->isCheckboxConfigured()) {
                continue;
            }

            $signedIn = $client->signIn(
                (string) $register->getCheckboxLogin(),
                (string) $register->getCheckboxPassword(),
                (string) $register->getCheckboxLicenseKey(),
                $register->getIsProduction(),
            );

            $status = $signedIn ? $client->getShiftStatus() : null;
            $client->signOut();

            if ($status === 'OPENED') {
                foreach ($group as $receipt) {
                    SignReceiptJob::dispatch($receipt->getId()->getValueAsString());
                    $dispatched++;
                }
            } else {
                OpenShiftJob::dispatch($registerId);
            }
        }

        $this->info(sprintf('Dispatched %d receipt-signing job(s).', $dispatched));

        return self::SUCCESS;
    }
}
