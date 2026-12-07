<?php

declare(strict_types=1);

namespace App\Shared\Entities;

use App\Shared\Entities\Traits\HasDomainEvents;
use App\Shared\Entities\Traits\HasProperties;
use DateTimeImmutable;

abstract class Entity
{
    use HasDomainEvents;
    use HasProperties;

    protected bool $created = false;

    protected bool $dirty = false;

    /** @var list<string> */
    protected array $dirtyProperties = [];

    public function __construct(
        protected DateTimeImmutable $updatedAt,
        protected DateTimeImmutable $createdAt,
    ) {}

    public function isCreated(): bool
    {
        return $this->created;
    }

    public function isDirty(): bool
    {
        return $this->dirty;
    }

    /** @return list<string> */
    public function getDirtyProperties(): array
    {
        return $this->dirtyProperties;
    }

    public function isPropertyDirty(string $property): bool
    {
        return in_array($property, $this->dirtyProperties, true);
    }

    public function markAsCreated(): void
    {
        $this->created = true;
        $this->dirty = true;
        $this->updatedAt = new DateTimeImmutable;
    }

    public function touch(): void
    {
        $this->dirty = true;
        $this->updatedAt = new DateTimeImmutable;
    }

    public function markPropertyDirty(string $property): void
    {
        if (!in_array($property, $this->dirtyProperties, true)) {
            $this->dirtyProperties[] = $property;
        }
    }

    public function markAsPersisted(): void
    {
        $this->created = false;
        $this->dirty = false;
        $this->dirtyProperties = [];
    }
}
