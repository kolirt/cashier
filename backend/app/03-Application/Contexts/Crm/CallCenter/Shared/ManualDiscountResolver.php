<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\CallCenter\Shared;

use App\Domain\Promo\Enums\ManualDiscountType;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\Promo\ValueObjects\ManualDiscount;
use App\Domain\Promo\ValueObjects\Percent;
use App\Domain\Promo\ValueObjects\Reason;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use Illuminate\Validation\ValidationException;

/**
 * Translates an operator manual-discount request into the domain
 * {@see ManualDiscount} value object. At most one kind may be set; a manual
 * discount always disables the automatic promo candidates. When placing an
 * order the reason is mandatory (`$reasonRequired`); on a preview a service
 * default is allowed. The acting operator is recorded as the author.
 */
final readonly class ManualDiscountResolver
{
    public function resolve(
        ManualDiscountInput $input,
        CrmUserId $authorId,
        bool $reasonRequired,
    ): ?ManualDiscount {
        if (!$input->isPresent()) {
            return null;
        }

        $set = count(array_filter(
            [$input->sale, $input->personalSale, $input->amount],
            static fn ($value) => !is_null($value),
        ));

        if ($set > 1) {
            throw ValidationException::withMessages(['manual' => __('orders.manual_discount_single')]);
        }

        if ($reasonRequired && (is_null($input->reason) || trim($input->reason) === '')) {
            throw ValidationException::withMessages(['manual.reason' => __('orders.manual_discount_reason_required')]);
        }

        $reason = Reason::fromString(
            is_null($input->reason) || trim($input->reason) === '' ? 'Прев’ю оператора' : $input->reason,
        );

        [$type, $percent, $amount] = match (true) {
            !is_null($input->sale) => [ManualDiscountType::Percent, Percent::fromInt($input->sale), null],
            !is_null($input->personalSale) => [ManualDiscountType::PersonalPercent, Percent::fromInt($input->personalSale), null],
            default => [ManualDiscountType::Amount, null, Cents::fromInt($input->amount)],
        };

        return new ManualDiscount(
            type: $type,
            percent: $percent,
            amount: $amount,
            reason: $reason,
            authorId: $authorId,
        );
    }
}
