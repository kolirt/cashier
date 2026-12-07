<?php

declare(strict_types=1);

namespace App\Application\Interfaces\Repositories\Client;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use App\Domain\Clients\Entities\Client\Client;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientGoogleId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\PaginatedResult;
use Closure;

interface ClientRepositoryInterface
{
    public function find(ClientId $id): ?Client;

    public function findByPhone(ShopId $shopId, ClientPhone $phone): ?Client;

    public function findByEmail(ShopId $shopId, ClientEmail $email): ?Client;

    public function findByGoogleId(ShopId $shopId, ClientGoogleId $googleId): ?Client;

    public function existsByPhone(ShopId $shopId, ClientPhone $phone, ?ClientId $except = null): bool;

    public function existsByEmail(ShopId $shopId, ClientEmail $email, ?ClientId $except = null): bool;

    public function existsByGoogleId(ShopId $shopId, ClientGoogleId $googleId, ?ClientId $except = null): bool;

    /** @return PaginatedResult<Client> */
    public function paginate(int $page, int $perPage): PaginatedResult;

    public function save(Client $client): void;

    public function delete(ClientId $id): void;

    public function withCriteria(CriteriaInterface $criteria): static;

    public function withWhenCriteria(bool $condition, Closure|CriteriaInterface $criteria): static;

    public function lockForUpdate(): static;
}
