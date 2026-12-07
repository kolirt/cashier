<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\PaymentMethod\Contexts;

use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\Events\PaymentMethodWasCreated;
use App\Domain\ShopManagement\Entities\PaymentMethod\Events\PaymentMethodWasDeleted;
use App\Domain\ShopManagement\Entities\PaymentMethod\Events\PaymentMethodWasUpdated;
use App\Domain\ShopManagement\Entities\PaymentMethod\PaymentMethod;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\CheckboxPaymentType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\WayforpayConfig;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Domain\ShopManagement\ValueObjects\IsActive;
use App\Shared\ValueObjects\TranslatableString;

final readonly class PaymentMethodCrmContext
{
    public function __construct(
        private PaymentMethod $paymentMethod,
    ) {}

    public static function create(
        RegionId $regionId,
        TranslatableString $name,
        PaymentMethodType $type,
        CheckboxPaymentType $checkboxPaymentType,
        ?WayforpayConfig $wayforpayConfig,
        IsActive $isActive,
        SortOrder $sortOrder,
    ): self {
        $paymentMethod = PaymentMethod::create(
            regionId: $regionId,
            name: $name,
            type: $type,
            checkboxPaymentType: $checkboxPaymentType,
            wayforpayConfig: $wayforpayConfig,
            isActive: $isActive,
            sortOrder: $sortOrder,
        );

        $paymentMethod->recordEvent(new PaymentMethodWasCreated($paymentMethod));

        return new self($paymentMethod);
    }

    public function rename(TranslatableString $name): self
    {
        $this->paymentMethod->changeName($name);
        $this->paymentMethod->guard();

        return $this;
    }

    /**
     * Re-runs guard() so the type/config invariant is validated. Always call
     * `setWayforpayConfig()` BEFORE `retype()` when both change: guarding
     * inside both mutators would make type transitions impossible (each order
     * hits an inconsistent intermediate state), so the config mutator assigns
     * silently and this one validates the final combined state.
     */
    public function retype(PaymentMethodType $type): self
    {
        $this->paymentMethod->changeType($type);
        $this->paymentMethod->guard();

        return $this;
    }

    public function setCheckboxPaymentType(CheckboxPaymentType $checkboxPaymentType): self
    {
        $this->paymentMethod->changeCheckboxPaymentType($checkboxPaymentType);

        return $this;
    }

    /**
     * Assigns without guarding — the guard runs in `retype()`, which the
     * update flow always calls after this (see retype() for the rationale).
     */
    public function setWayforpayConfig(?WayforpayConfig $wayforpayConfig): self
    {
        $this->paymentMethod->changeWayforpayConfig($wayforpayConfig);

        return $this;
    }

    public function setActive(IsActive $isActive): self
    {
        $this->paymentMethod->changeIsActive($isActive);

        return $this;
    }

    public function reorder(SortOrder $sortOrder): self
    {
        $this->paymentMethod->changeSortOrder($sortOrder);

        return $this;
    }

    public function recordUpdated(): self
    {
        $this->paymentMethod->recordEvent(new PaymentMethodWasUpdated($this->paymentMethod));

        return $this;
    }

    public function recordDeleted(): self
    {
        $this->paymentMethod->recordEvent(new PaymentMethodWasDeleted($this->paymentMethod->getId()));

        return $this;
    }

    public function getPaymentMethod(): PaymentMethod
    {
        return $this->paymentMethod;
    }
}
