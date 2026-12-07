<?php

declare(strict_types=1);

namespace App\Infrastructure\Services\Checkbox;

use App\Application\Interfaces\Services\SystemSettingsInterface;
use DateTimeImmutable;

/**
 * Reads the Checkbox timing / amount settings (all overridable via
 * SystemSettings) and answers the "are we inside the shift-closing window?"
 * question so a receipt is never signed while the daily close runs.
 */
final readonly class CheckboxSchedule
{
    public const DEFAULT_CLOSE_AT = '23:54';

    public const DEFAULT_WINDOW_FROM = '23:54';

    public const DEFAULT_WINDOW_TO = '00:01';

    public const DEFAULT_DEPOSIT = 100000;

    public function __construct(
        private SystemSettingsInterface $settings,
    ) {}

    public function closeAt(): string
    {
        return $this->settings->get('checkbox.close_at', self::DEFAULT_CLOSE_AT) ?? self::DEFAULT_CLOSE_AT;
    }

    public function depositAmount(): int
    {
        $value = $this->settings->get('checkbox.deposit_amount', (string) self::DEFAULT_DEPOSIT);

        return is_numeric($value) ? (int) $value : self::DEFAULT_DEPOSIT;
    }

    public function isInClosingWindow(?DateTimeImmutable $now = null): bool
    {
        $now ??= new DateTimeImmutable;
        $current = $now->format('H:i');

        $from = $this->settings->get('checkbox.close_window_from', self::DEFAULT_WINDOW_FROM) ?? self::DEFAULT_WINDOW_FROM;
        $to = $this->settings->get('checkbox.close_window_to', self::DEFAULT_WINDOW_TO) ?? self::DEFAULT_WINDOW_TO;

        // Window wraps past midnight when `from` > `to` (e.g. 23:54 → 00:01).
        if ($from <= $to) {
            return $current >= $from && $current <= $to;
        }

        return $current >= $from || $current <= $to;
    }
}
