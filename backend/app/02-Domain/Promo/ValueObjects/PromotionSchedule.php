<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use DateTimeImmutable;
use DomainException;

/**
 * A typed weekly schedule for a promotion (the happy-hours case): a map of
 * ISO weekday (1 = Monday .. 7 = Sunday) to a list of `{from, to}` time
 * intervals in HH:MM. The promotion is active only inside a listed interval.
 * Persisted as a JSON column.
 */
readonly class PromotionSchedule
{
    private const TIME_PATTERN = '/^(?:[01]\d|2[0-3]):[0-5]\d$/';

    /**
     * @param  array<int|string, list<array{from: string, to: string}>>  $days
     */
    public function __construct(protected array $days)
    {
        foreach ($days as $weekday => $intervals) {
            $day = (int) $weekday;

            if ($day < 1 || $day > 7 || (string) $day !== (string) $weekday) {
                throw new DomainException('День тижня розкладу має бути числом від 1 (понеділок) до 7 (неділя).');
            }

            if (!is_array($intervals) || $intervals === []) {
                throw new DomainException('День розкладу повинен містити хоча б один інтервал.');
            }

            foreach ($intervals as $interval) {
                $from = $interval['from'] ?? null;
                $to = $interval['to'] ?? null;

                if (!is_string($from) || !preg_match(self::TIME_PATTERN, $from)) {
                    throw new DomainException('Час початку інтервалу має бути у форматі HH:MM.');
                }

                if (!is_string($to) || !preg_match(self::TIME_PATTERN, $to)) {
                    throw new DomainException('Час завершення інтервалу має бути у форматі HH:MM.');
                }

                if ($from >= $to) {
                    throw new DomainException('Початок інтервалу розкладу має бути раніше за його завершення.');
                }
            }
        }

        if ($days === []) {
            throw new DomainException('Розклад акції повинен містити хоча б один день.');
        }
    }

    /**
     * @param  array<int|string, list<array{from: string, to: string}>>  $days
     */
    public static function fromArray(array $days): static
    {
        return new static($days);
    }

    /**
     * @param  array<int|string, list<array{from: string, to: string}>>|null  $days
     */
    public static function fromOptionalArray(?array $days): ?static
    {
        return is_null($days) ? null : new static($days);
    }

    public function isActiveAt(DateTimeImmutable $moment): bool
    {
        $weekday = (int) $moment->format('N');
        $time = $moment->format('H:i');

        foreach ($this->days[$weekday] ?? [] as $interval) {
            if ($time >= $interval['from'] && $time <= $interval['to']) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, list<array{from: string, to: string}>>
     */
    public function toArray(): array
    {
        $normalized = [];

        foreach ($this->days as $weekday => $intervals) {
            $normalized[(int) $weekday] = array_map(
                static fn (array $interval) => ['from' => $interval['from'], 'to' => $interval['to']],
                $intervals,
            );
        }

        return $normalized;
    }

    public function equals(self $other): bool
    {
        return $this->toArray() == $other->toArray();
    }
}
