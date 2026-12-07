<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Fiscal\GetReceiptPage;

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\OrderReceipt\OrderReceiptRepositoryInterface;
use App\Application\Interfaces\Services\CheckboxClientInterface;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Exceptions\EntityNotFoundException;

/**
 * Public storefront receipt page: fetches the signed receipt HTML from Checkbox
 * for a receipt that belongs to the requesting shop. A receipt of another shop
 * (or an unsigned/unknown uid) is a 404.
 */
final readonly class GetReceiptPageUseCase
{
    public function __construct(
        private OrderReceiptRepositoryInterface $receipts,
        private CashRegisterRepositoryInterface $registers,
        private CheckboxClientInterface $client,
    ) {}

    public function execute(GetReceiptPageInput $input): GetReceiptPageResponse
    {
        $receipt = $this->receipts->findByReceiptUid($input->uid);

        $shopId = ShopId::fromString($input->shopId);

        if (is_null($receipt) || $receipt->getShopId()->notEquals($shopId) || is_null($receipt->getReceiptUid())) {
            throw EntityNotFoundException::create('OrderReceipt', $input->uid);
        }

        $register = $this->registers->find($receipt->getCashRegisterId());

        if (is_null($register)) {
            throw EntityNotFoundException::create('OrderReceipt', $input->uid);
        }

        $this->client->signIn(
            (string) $register->getCheckboxLogin(),
            (string) $register->getCheckboxPassword(),
            (string) $register->getCheckboxLicenseKey(),
            $register->getIsProduction(),
        );

        $html = $this->client->getReceiptHtml($input->uid) ?? '';
        $this->client->signOut();

        return new GetReceiptPageResponse(uid: $input->uid, html: $html);
    }
}
