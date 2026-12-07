<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\PaymentMethod;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Shared\PaginatedResult;
use Closure;

interface PaymentMethodRepositoryInterface
{
    public function find(PaymentMethodId $id): ?PaymentMethod;

    /**
     * The first active payment method of a region (optionally of a given type),
     * ordered by sort order — used to attach a plausible method to an
     * aggregator order whose payment is already settled externally.
     */
    public function firstForRegion(RegionId $regionId, ?PaymentMethodType $type = null): ?PaymentMethod;

    /** @return PaginatedResult<PaymentMethod> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(PaymentMethod $paymentMethod): void;

    public function delete(PaymentMethodId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
