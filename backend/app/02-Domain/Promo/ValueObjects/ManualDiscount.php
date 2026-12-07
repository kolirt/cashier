<?php

declare(strict_types=1);

namespace App\Domain\Promo\ValueObjects;

use App\Domain\Promo\Enums\ManualDiscountType;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use DomainException;

/**
 * An operator manual discount (from the legacy CRM: personal percent, order
 * percent, fixed order amount) with a mandatory reason and author. Not a
 * persisted entity — it is attached to the order at checkout and disables all
 * automatic promotion candidates.
 */
final readonly class ManualDiscount
{
    public function __construct(
        protected ManualDiscountType $type,
        protected ?Percent $percent,
        protected ?Cents $amount,
        protected Reason $reason,
        protected CrmUserId $authorId,
    ) {
        if ($type->isPercent() && is_null($percent)) {
            throw new DomainException('Відсоткова ручна знижка має містити відсоток.');
        }

        if ($type === ManualDiscountType::Amount && is_null($amount)) {
            throw new DomainException('Ручна знижка фіксованою сумою має містити суму.');
        }
    }

    public function getType(): ManualDiscountType
    {
        return $this->type;
    }

    public function getPercent(): ?Percent
    {
        return $this->percent;
    }

    public function getAmount(): ?Cents
    {
        return $this->amount;
    }

    public function getReason(): Reason
    {
        return $this->reason;
    }

    public function getAuthorId(): CrmUserId
    {
        return $this->authorId;
    }
}
