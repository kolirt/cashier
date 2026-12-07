<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\Content\Entities\Page\Page;
use App\Domain\Content\Entities\Page\ValueObjects\PageId;
use App\Domain\Content\Enums\PageType;
use App\Domain\Content\ValueObjects\PageKey;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

class PageModel extends ModelWithUlid
{
    protected $table = 'pages';

    public $timestamps = true;

    protected $fillable = [
        'id',
        'shop_id',
        'type',
        'key',
        'title',
    ];

    protected $casts = [
        'type' => PageType::class,
        'title' => 'array',
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): Page
    {
        return new Page(
            id: PageId::fromBinary($this->id),
            shopId: ShopId::fromBinary($this->shop_id),
            type: $this->type,
            key: PageKey::fromString($this->key),
            title: TranslatableString::fromArray($this->title ?? []),
            updatedAt: DateTimeImmutable::createFromInterface($this->updated_at ?? new DateTimeImmutable),
            createdAt: DateTimeImmutable::createFromInterface($this->created_at ?? new DateTimeImmutable),
        );
    }
}
