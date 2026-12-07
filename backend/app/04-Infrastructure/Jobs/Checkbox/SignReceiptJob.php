<?php

declare(strict_types=1);

namespace App\Infrastructure\Jobs\Checkbox;

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\OrderReceipt\OrderReceiptRepositoryInterface;
use App\Application\Interfaces\Services\CheckboxClientInterface;
use App\Application\Services\Fiscal\CheckboxReceiptBuilder;
use App\Domain\Fiscal\Entities\OrderReceipt\ValueObjects\OrderReceiptId;
use App\Infrastructure\Jobs\Notifications\NotifyReceiptJob;
use App\Infrastructure\Services\Checkbox\CheckboxSchedule;
use App\Shared\Queue\QueueType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Signs one order receipt on its cash register. Idempotent: it only acts on an
 * unsigned, not-sending, not-canceled receipt and raises a `sending` semaphore
 * for the duration. It never signs inside the shift-closing window, and it only
 * signs while the shift is OPENED. On the first signed receipt of an order it
 * queues the customer notification. The semaphore is always lowered.
 */
final class SignReceiptJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 5;

    public function __construct(
        public readonly string $receiptId,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 60, 120, 300];
    }

    public function viaQueue(): string
    {
        return QueueType::Checkbox->getValue();
    }

    public function handle(
        OrderReceiptRepositoryInterface $receipts,
        CashRegisterRepositoryInterface $registers,
        OrderRepositoryInterface $orders,
        CheckboxClientInterface $client,
        CheckboxReceiptBuilder $builder,
        CheckboxSchedule $schedule,
    ): void {
        $receipt = $receipts->find(OrderReceiptId::fromString($this->receiptId));

        if (is_null($receipt) || $receipt->isSigned() || $receipt->isSending() || $receipt->isCanceled()) {
            return;
        }

        // Never sign while the daily close runs.
        if ($schedule->isInClosingWindow()) {
            return;
        }

        $register = $registers->find($receipt->getCashRegisterId());

        if (is_null($register) || !$register->getIsActive() || !$register->isCheckboxConfigured()) {
            return;
        }

        // Raise the semaphore before the network work.
        $receipt->markSending();
        $receipts->save($receipt);

        $signedIn = $client->signIn(
            (string) $register->getCheckboxLogin(),
            (string) $register->getCheckboxPassword(),
            (string) $register->getCheckboxLicenseKey(),
            $register->getIsProduction(),
        );

        try {
            if (!$signedIn || $client->getShiftStatus() !== 'OPENED') {
                return;
            }

            $order = $orders->find($receipt->getOrderId());

            if (is_null($order)) {
                return;
            }

            $uid = $client->createReceipt($builder->build($order, $receipt));

            if (is_null($uid)) {
                return;
            }

            $firstSigned = !$receipts->hasSignedForOrder($receipt->getOrderId());

            $receipt->markSigned($uid);
            $receipts->save($receipt);

            if ($firstSigned) {
                NotifyReceiptJob::dispatch($this->receiptId);
            }
        } finally {
            $client->signOut();

            // Lower the semaphore if it is still up (any early return above).
            if ($receipt->isSending()) {
                $receipt->clearSending();
                $receipts->save($receipt);
            }
        }
    }
}
