<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Application\Interfaces\Repositories\Certificate\CertificateRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Promo\Entities\Certificate\Certificate;
use App\Domain\Promo\Entities\Certificate\ValueObjects\CertificateId;
use App\Domain\Promo\ValueObjects\CertificateCode;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentRepository;
use App\Infrastructure\Persistence\Eloquent\Models\CertificateModel;
use App\Infrastructure\Persistence\Eloquent\Models\RegionModel;

final class EloquentCertificateRepository extends EloquentRepository implements CertificateRepositoryInterface
{
    public function find(CertificateId $id): ?Certificate
    {
        /** @var CertificateModel|null $model */
        $model = $this->query()->find($id->getValueAsBinary());

        return $model?->toEntity();
    }

    public function findByCodeForShop(ShopId $shopId, CertificateCode $code): ?Certificate
    {
        /** @var CertificateModel|null $model */
        $model = CertificateModel::query()
            ->where('code', $code->getValue())
            ->whereIn('region_id', function ($sub) use ($shopId) {
                $sub->select('id')
                    ->from(RegionModel::table())
                    ->where('shop_id', $shopId->getValueAsBinary());
            })
            ->first();

        return $model?->toEntity();
    }

    public function forClient(ClientId $clientId): array
    {
        return CertificateModel::query()
            ->where('client_id', $clientId->getValueAsBinary())
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (CertificateModel $model) => $model->toEntity())
            ->all();
    }

    public function existsByCode(RegionId $regionId, CertificateCode $code, ?CertificateId $except = null): bool
    {
        return CertificateModel::query()
            ->where('region_id', $regionId->getValueAsBinary())
            ->where('code', $code->getValue())
            ->when(!is_null($except), fn ($query) => $query->where('id', '!=', $except->getValueAsBinary()))
            ->exists();
    }

    public function save(Certificate $certificate): void
    {
        if ($certificate->isCreated()) {
            CertificateModel::query()->create([
                'id' => $certificate->getId()->getValueAsBinary(),
                'region_id' => $certificate->getRegionId()->getValueAsBinary(),
                'client_id' => $certificate->getClientId()?->getValueAsBinary(),
                'code' => $certificate->getCode()->getValue(),
                'nominal' => $certificate->getNominal()->getValue(),
                'balance' => $certificate->getBalance()->getValue(),
                'expires_at' => $certificate->getExpiresAt(),
                'status' => $certificate->getStatus(),
            ]);
        } elseif ($certificate->isDirty()) {
            CertificateModel::query()
                ->where('id', $certificate->getId()->getValueAsBinary())
                ->update($this->onlyDirty($certificate, [
                    'code' => ['code' => $certificate->getCode()->getValue()],
                    'clientId' => ['client_id' => $certificate->getClientId()?->getValueAsBinary()],
                    'balance' => ['balance' => $certificate->getBalance()->getValue()],
                    'expiresAt' => ['expires_at' => $certificate->getExpiresAt()],
                    'status' => ['status' => $certificate->getStatus()],
                ]));
        }

        $certificate->markAsPersisted();
    }

    public function delete(CertificateId $id): void
    {
        $this->query()->where('id', $id->getValueAsBinary())->delete();
    }

    protected function model(): string
    {
        return CertificateModel::class;
    }
}
