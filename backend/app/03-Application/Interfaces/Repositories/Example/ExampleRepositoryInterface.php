<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Example;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Example\Entities\Example\Example;
use App\Domain\Example\Entities\Example\ValueObjects\ExampleId;
use Closure;

interface ExampleRepositoryInterface
{
    public function find(ExampleId $id): ?Example;

    /** @return array<Example> */
    public function get(): array;

    public function save(Example $example): void;

    public function delete(ExampleId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
