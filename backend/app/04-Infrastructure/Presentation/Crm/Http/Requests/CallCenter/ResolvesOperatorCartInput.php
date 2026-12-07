<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Crm\Http\Requests\CallCenter;

use App\Application\Contexts\Crm\CallCenter\Shared\ManualDiscountInput;

/**
 * Shared mapping for the operator cart requests (`cart/calc`, `orders`): the
 * `items` list and the `manual` discount block. `sale_amount` is entered by the
 * operator in hryvnias and stored as cents.
 */
trait ResolvesOperatorCartInput
{
    /**
     * @param  array<int, array{variation_id: string, quantity: int|string}>  $items
     * @return list<array{variationId: string, quantity: int}>
     */
    protected function operatorItems(array $items): array
    {
        return array_values(array_map(
            static fn (array $item) => [
                'variationId' => (string) $item['variation_id'],
                'quantity' => (int) $item['quantity'],
            ],
            $items,
        ));
    }

    protected function operatorManual(): ManualDiscountInput
    {
        $saleAmount = $this->input('manual.sale_amount');

        return new ManualDiscountInput(
            sale: is_null($this->input('manual.sale')) ? null : (int) $this->input('manual.sale'),
            personalSale: is_null($this->input('manual.personal_sale')) ? null : (int) $this->input('manual.personal_sale'),
            amount: is_null($saleAmount) ? null : (int) round(((float) $saleAmount) * 100),
            reason: $this->input('manual.reason'),
        );
    }
}
