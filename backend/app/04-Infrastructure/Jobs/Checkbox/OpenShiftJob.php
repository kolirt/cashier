<?php

declare(strict_types=1);

namespace App\Infrastructure\Jobs\Checkbox;

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Services\CheckboxClientInterface;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Shared\Queue\QueueType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Opens a fresh cashier shift on a register. When the register is a cash
 * register (`enable_cash`) it queues a DepositJob to seed the drawer.
 */
final class OpenShiftJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly string $cashRegisterId,
    ) {}

    public function viaQueue(): string
    {
        return QueueType::Checkbox->getValue();
    }

    public function handle(
        CashRegisterRepositoryInterface $registers,
        CheckboxClientInterface $client,
    ): void {
        $register = $registers->find(CashRegisterId::fromString($this->cashRegisterId));

        if (is_null($register) || !$register->getIsActive() || !$register->isCheckboxConfigured()) {
            return;
        }

        $signedIn = $client->signIn(
            (string) $register->getCheckboxLogin(),
            (string) $register->getCheckboxPassword(),
            (string) $register->getCheckboxLicenseKey(),
            $register->getIsProduction(),
        );

        if (!$signedIn) {
            return;
        }

        try {
            $status = $client->getShiftStatus();

            if ($status !== 'OPENED') {
                $client->createShift();
            }

            if ($register->getEnableCash()) {
                DepositJob::dispatch($this->cashRegisterId);
            }
        } finally {
            $client->signOut();
        }
    }
}
