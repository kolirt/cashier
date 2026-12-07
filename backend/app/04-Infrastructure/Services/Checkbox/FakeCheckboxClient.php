<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Checkbox;

use App\Application\Interfaces\Services\CheckboxClientInterface;

/**
 * Deterministic in-memory Checkbox client for tests. Bound as a singleton in
 * the testing environment so the scheduled command, the queued jobs and the
 * test share one shift/receipt state. Drive the outcome via the setters; every
 * signed receipt body is recorded in $signedReceipts.
 */
final class FakeCheckboxClient implements CheckboxClientInterface
{
    private bool $signInOk = true;

    private ?string $shiftStatus = 'OPENED';

    private int $balance = 0;

    private int $receiptSeq = 0;

    public bool $signedIn = false;

    /** @var list<array<string, mixed>> */
    public array $signedReceipts = [];

    /** @var list<int> */
    public array $serviceReceipts = [];

    public int $shiftsCreated = 0;

    public int $shiftsClosed = 0;

    public int $signOutCount = 0;

    public function willFailSignIn(): self
    {
        $this->signInOk = false;

        return $this;
    }

    public function setShiftStatus(?string $status): self
    {
        $this->shiftStatus = $status;

        return $this;
    }

    public function setBalance(int $cents): self
    {
        $this->balance = $cents;

        return $this;
    }

    public function signIn(string $login, string $password, string $licenseKey, bool $isProduction): bool
    {
        $this->signedIn = $this->signInOk;

        return $this->signInOk;
    }

    public function getShiftStatus(): ?string
    {
        return $this->shiftStatus;
    }

    public function getBalance(): int
    {
        return $this->balance;
    }

    public function createShift(): bool
    {
        $this->shiftsCreated++;
        $this->shiftStatus = 'OPENED';

        return true;
    }

    public function closeShift(): bool
    {
        $this->shiftsClosed++;
        $this->shiftStatus = 'CLOSED';

        return true;
    }

    public function createReceipt(array $body): ?string
    {
        $this->signedReceipts[] = $body;

        return 'RCPT-'.(++$this->receiptSeq);
    }

    public function serviceReceipt(int $valueCents): bool
    {
        $this->serviceReceipts[] = $valueCents;
        $this->balance += $valueCents;

        return true;
    }

    public function getReceiptHtml(string $uid): ?string
    {
        return '<html><body>Чек '.$uid.'</body></html>';
    }

    public function signOut(): void
    {
        $this->signOutCount++;
        $this->signedIn = false;
    }
}
