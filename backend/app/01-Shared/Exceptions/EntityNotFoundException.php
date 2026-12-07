<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use DomainException;

class EntityNotFoundException extends DomainException
{
    public static function create(string $entityName, string $id): self
    {
        return new self("{$entityName} with id [{$id}] not found.");
    }

    public static function createBySlug(string $entityName, string $slug): self
    {
        return new self("{$entityName} with slug [{$slug}] not found.");
    }

    public static function createNotFound(string $entityName): self
    {
        return new self("{$entityName} not found.");
    }
}
