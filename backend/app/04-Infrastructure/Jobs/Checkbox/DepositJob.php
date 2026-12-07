<?php

declare(strict_types=1);

namespace App\Infrastructure\Jobs\Checkbox;

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Services\CheckboxClientInterface;
use App\Domain\Fiscal\Entities\CashRegister\ValueObjects\CashRegisterId;
use App\Infrastructure\Services\Checkbox\CheckboxSchedule;
use App\Shared\Queue\QueueType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Seeds the cash drawer with a service deposit (amount from
 * `checkbox.deposit_amount`, default 1000 UAH) right after a shift opens.
 */
final class DepositJob implements ShouldQueue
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
        CheckboxSchedule $schedule,
    ): void {
        $register = $registers->find(CashRegisterId::fromString($this->cashRegisterId));

        if (is_null($register) || !$register->getEnableCash() || !$register->isCheckboxConfigured()) {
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
            $client->serviceReceipt($schedule->depositAmount());
        } finally {
            $client->signOut();
        }
    }
}
