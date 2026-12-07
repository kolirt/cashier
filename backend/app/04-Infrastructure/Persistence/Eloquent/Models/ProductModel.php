<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Catalog\Entities\Category\ValueObjects\CategoryId;
use App\Domain\Catalog\Entities\Ingredient\ValueObjects\IngredientId;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Domain\Catalog\Entities\Product\Product;
use App\Domain\Catalog\Entities\Product\ValueObjects\ProductId;
use App\Domain\Catalog\Entities\Tag\ValueObjects\TagId;
use App\Domain\Catalog\ValueObjects\IsActive;
use App\Domain\Catalog\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

class ProductModel extends ModelWithUlid
{
    protected $table = 'products';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'region_id',
        'category_id',
        'name',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'name' => 'array',
        'description' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Product
    {
        $tagIds = DB::table('product_tag')
            ->where('product_id', $this->id)
            ->pluck('tag_id')
            ->map(fn ($binary) => TagId::fromBinary($binary))
            ->all();

        $ingredientIds = DB::table('product_ingredient')
            ->where('product_id', $this->id)
            ->pluck('ingredient_id')
            ->map(fn ($binary) => IngredientId::fromBinary($binary))
            ->all();

        $optionIds = DB::table('product_option')
            ->where('product_id', $this->id)
            ->pluck('option_id')
            ->map(fn ($binary) => OptionId::fromBinary($binary))
            ->all();

        return new Product(
            id: ProductId::fromBinary($this->id),
            regionId: RegionId::fromBinary($this->region_id),
            categoryId: is_null($this->category_id) ? null : CategoryId::fromBinary($this->category_id),
            name: TranslatableString::fromArray($this->name ?? []),
            description: TranslatableString::fromOptionalArray($this->description),
            isActive: IsActive::fromBool($this->is_active),
            sortOrder: SortOrder::fromInt($this->sort_order ?? 0),
            tagIds: $tagIds,
            ingredientIds: $ingredientIds,
            optionIds: $optionIds,
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
