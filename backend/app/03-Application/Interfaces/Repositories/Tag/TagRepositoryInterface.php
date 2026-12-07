<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Tag;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Catalog\Entities\Tag\Tag;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Shared\PaginatedResult;
use Closure;

interface TagRepositoryInterface
{
    public function find(TagId $id): ?Tag;

    /** @return PaginatedResult<Tag> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Tag $tag): void;

    public function delete(TagId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
