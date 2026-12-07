<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Aggregators\Entities\AggregatorProductMapping\AggregatorProductMapping;
use App\Domain\Aggregators\Entities\AggregatorProductMapping\ValueObjects\AggregatorProductMappingId;
use App\Domain\Aggregators\Enums\AggregatorType;
use App\Domain\Aggregators\ValueObjects\ExternalCode;
use App\Domain\Aggregators\ValueObjects\FrontpadCode;
use App\Domain\Catalog\Entities\ProductVariation\ValueObjects\ProductVariationId;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use DateTimeImmutable;

class AggregatorProductMappingModel extends ModelWithUlid
{
    protected $table = 'aggregator_product_mappings';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'aggregator',
        'shop_id',
        'external_code',
        'product_variation_id',
        'frontpad_code',
    ];

    protected $casts = [
        'aggregator' => AggregatorType::class,
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): AggregatorProductMapping
    {
        return new AggregatorProductMapping(
            id: AggregatorProductMappingId::fromBinary($this->id),
            aggregator: $this->aggregator,
            shopId: ShopId::fromBinary($this->shop_id),
            externalCode: ExternalCode::fromString($this->external_code),
            productVariationId: is_null($this->product_variation_id)
                ? null
                : ProductVariationId::fromBinary($this->product_variation_id),
            frontpadCode: FrontpadCode::fromOptionalString($this->frontpad_code),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
