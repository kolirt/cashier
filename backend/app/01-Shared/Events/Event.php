<?php

declare(strict_types=1);

namespace App\Shared\Events;

use DateTimeImmutable;

abstract readonly class Event
{
    public DateTimeImmutable $occurredAt;

    public function __construct()
    {
        $this->occurredAt = new DateTimeImmutable;
    }

    /**
     * Тип сутності, до якої відноситься подія (наприклад 'listing', 'trade', 'trade_contract').
     * За замовчуванням — '' (подія не приписана до сутності, у лог не потрапить).
     * Конкретні події повинні перевизначити.
     */
    public function subjectType(): string
    {
        return '';
    }

    /**
     * Hex ULID сутності-сабджекта. За замовчуванням '' (без сабджекта).
     */
    public function subjectId(): string
    {
        return '';
    }

    /**
     * Snapshot стану сутності до мутації. null якщо не застосовно (Created, системна подія).
     */
    public function previousSnapshot(): ?array
    {
        return null;
    }

    /**
     * Snapshot стану сутності після мутації.
     */
    public function currentSnapshot(): ?array
    {
        return null;
    }

    /**
     * Додатковий контекст (actorId, actorType, вхідні параметри).
     */
    public function payload(): array
    {
        return [];
    }

    /**
     * Коротка назва події (basename класу).
     */
    public function name(): string
    {
        return class_basename(static::class);
    }
}
