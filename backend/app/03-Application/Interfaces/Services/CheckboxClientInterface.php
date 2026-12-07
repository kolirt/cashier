<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Services;

/**
 * Port for the Checkbox (checkbox.in.ua) cashier API. Instances are stateful:
 * `signIn()` establishes a cashier session token that the subsequent calls
 * reuse. Implementations never throw on a business error — they return a
 * falsy/`null` result instead so the queue pipeline can react.
 */
interface CheckboxClientInterface
{
    /**
     * Sign in the cashier for the given register credentials. Returns whether
     * the session was established.
     */
    public function signIn(string $login, string $password, string $licenseKey, bool $isProduction): bool;

    /**
     * Current cashier shift status: CREATED / OPENING / OPENED / CLOSING /
     * CLOSED, or null when unknown / no shift.
     */
    public function getShiftStatus(): ?string;

    /**
     * Current shift cash balance in cents (for the closing incasation).
     */
    public function getBalance(): int;

    public function createShift(): bool;

    public function closeShift(): bool;

    /**
     * Sign a SELL/RETURN receipt. Returns the receipt uid or null on failure.
     *
     * @param  array<string, mixed>  $body
     */
    public function createReceipt(array $body): ?string;

    /**
     * Service receipt (deposit when positive, incasation when negative), value
     * in cents.
     */
    public function serviceReceipt(int $valueCents): bool;

    public function getReceiptHtml(string $uid): ?string;

    public function signOut(): void;
}
