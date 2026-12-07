<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Certificate;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Promo\Entities\Certificate\Certificate;
use App\Domain\Promo\Entities\Certificate\ValueObjects\CertificateId;
use App\Domain\Promo\ValueObjects\CertificateCode;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\PaginatedResult;
use Closure;

interface CertificateRepositoryInterface
{
    public function find(CertificateId $id): ?Certificate;

    public function findByCodeForShop(ShopId $shopId, CertificateCode $code): ?Certificate;

    /** @return list<Certificate> */
    public function forClient(ClientId $clientId): array;

    public function existsByCode(RegionId $regionId, CertificateCode $code, ?CertificateId $except = null): bool;

    /** @return PaginatedResult<Certificate> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Certificate $certificate): void;

    public function delete(CertificateId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
