<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\PaymentMethod;

use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\Traits\PaymentMethodGuards;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\CheckboxPaymentType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\WayforpayConfig;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\Entities\Entity;
use App\Shared\ValueObjects\TranslatableString;
use DateTimeImmutable;

final class PaymentMethod extends Entity
{
    use PaymentMethodGuards;

    public function __construct(
        protected PaymentMethodId $id,
        protected RegionId $regionId,
        protected TranslatableString $name,
        protected PaymentMethodType $type,
        protected CheckboxPaymentType $checkboxPaymentType,
        protected ?WayforpayConfig $wayforpayConfig,
        protected IsActive $isActive,
        protected SortOrder $sortOrder,
        DateTimeImmutable $updatedAt,
        DateTimeImmutable $createdAt,
    ) {
        parent::__construct($updatedAt, $createdAt);
    }

    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        PaymentMethodType $type,
        CheckboxPaymentType $checkboxPaymentType,
        ?WayforpayConfig $wayforpayConfig,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $date = new DateTimeImmutable;

        $entity = new self(
            id: PaymentMethodId::generate(),
            regionId: $regionId,
            name: $name,
            type: $type,
            checkboxPaymentType: $checkboxPaymentType,
            wayforpayConfig: $wayforpayConfig,
            isActive: $isActive,
            sortOrder: $sortOrder,
            updatedAt: $date,
            createdAt: $date,
        );

        $entity->guard();
        $entity->markAsCreated();

        return $entity;
    }

    protected function changeable(): array
    {
        return ['name', 'type', 'checkboxPaymentType', 'wayforpayConfig', 'isActive', 'sortOrder'];
    }
}
