<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Domain\Clients\Entities\Client\Client;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientEmail;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientGoogleId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\ClientModel;

final class EloquentClientRepository extends EloquentRepository implements ClientRepositoryInterface
{
    public function find(ClientId $id): ?Client
    {
        /** @var ClientModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findByPhone(ShopId $shopId, ClientPhone $phone): ?Client
    {
        return $this->findBy($shopId, 'phone', $phone->getValue());
    }

    public function findByEmail(ShopId $shopId, ClientEmail $email): ?Client
    {
        return $this->findBy($shopId, 'email', $email->getValue());
    }

    public function findByGoogleId(ShopId $shopId, ClientGoogleId $googleId): ?Client
    {
        return $this->findBy($shopId, 'google_id', $googleId->getValue());
    }

    public function existsByPhone(ShopId $shopId, ClientPhone $phone, ?ClientId $except = null): bool
    {
        return $this->existsBy($shopId, 'phone', $phone->getValue(), $except);
    }

    public function existsByEmail(ShopId $shopId, ClientEmail $email, ?ClientId $except = null): bool
    {
        return $this->existsBy($shopId, 'email', $email->getValue(), $except);
    }

    public function existsByGoogleId(ShopId $shopId, ClientGoogleId $googleId, ?ClientId $except = null): bool
    {
        return $this->existsBy($shopId, 'google_id', $googleId->getValue(), $except);
    }

    public function save(Client $client): void
    {
        if ($client->isCreated()) {
            ClientModel::query()->create([
                'id' => $client->getId()->getValueAsBinary(),
                'shop_id' => $client->getShopId()->getValueAsBinary(),
                'name' => $client->getName()?->getValue(),
                'phone' => $client->getPhone()?->getValue(),
                'email' => $client->getEmail()?->getValue(),
                'password' => $client->getPasswordHash()?->getValue(),
                'birth_date' => $client->getBirthDate()?->format('Y-m-d'),
                'google_id' => $client->getGoogleId()?->getValue(),
                'note' => $client->getNote()?->getValue(),
                'is_active' => $client->getIsActive()->getValue(),
                'phone_verified_at' => $client->getPhoneVerifiedAt(),
                'email_verified_at' => $client->getEmailVerifiedAt(),
            ]);
        } elseif ($client->isDirty()) {
            ClientModel::query()
                ->where('id', $client->getId()->getValueAsBinary())
                ->update($this->onlyDirty($client, [
                    'name' => ['name' => $client->getName()?->getValue()],
                    'phone' => ['phone' => $client->getPhone()?->getValue()],
                    'email' => ['email' => $client->getEmail()?->getValue()],
                    'passwordHash' => ['password' => $client->getPasswordHash()?->getValue()],
                    'birthDate' => ['birth_date' => $client->getBirthDate()?->format('Y-m-d')],
                    'googleId' => ['google_id' => $client->getGoogleId()?->getValue()],
                    'note' => ['note' => $client->getNote()?->getValue()],
                    'isActive' => ['is_active' => $client->getIsActive()->getValue()],
                    'phoneVerifiedAt' => ['phone_verified_at' => $client->getPhoneVerifiedAt()],
                    'emailVerifiedAt' => ['email_verified_at' => $client->getEmailVerifiedAt()],
                ]));
        }

        $client->markAsPersisted();
    }

    public function delete(ClientId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return ClientModel::class;
    }

    private function findBy(ShopId $shopId, string $column, string $value): ?Client
    {
        /** @var ClientModel|null $model */
        $model = ClientModel::query()
            ->where('shop_id', $shopId->getValueAsBinary())
            ->where($column, $value)
            ->first();

        return $model?->toEntity();
    }

    private function existsBy(ShopId $shopId, string $column, string $value, ?ClientId $except): bool
    {
        return ClientModel::query()
            ->where('shop_id', $shopId->getValueAsBinary())
            ->where($column, $value)
            ->when(!is_null($except), fn ($query) => $query->where('id', '!=', $except->getValueAsBinary()))
            ->exists();
    }
}
