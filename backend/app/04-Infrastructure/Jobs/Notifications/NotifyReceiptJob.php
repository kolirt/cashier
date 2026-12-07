<?php

declare(strict_types=1);

namespace App\Infrastructure\Jobs\Notifications;

use App\Application\Interfaces\Repositories\CashRegister\CashRegisterRepositoryInterface;
use App\Application\Interfaces\Repositories\Order\OrderRepositoryInterface;
use App\Application\Interfaces\Repositories\OrderReceipt\OrderReceiptRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\CheckboxClientInterface;
use App\Application\Interfaces\Services\SmsSenderInterface;
use App\Domain\Fiscal\Entities\CashRegister\CashRegister;
use App\Domain\Fiscal\Entities\OrderReceipt\OrderReceipt;
use App\Domain\Fiscal\Entities\OrderReceipt\ValueObjects\OrderReceiptId;
use App\Domain\Ordering\Entities\Order\Order;
use App\Domain\ShopManagement\Entities\Shop\Shop;
use App\Shared\Queue\QueueType;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Delivers a signed receipt to the customer. Email wins when the order carries
 * an email, the register + shop allow email and the shop has SMTP configured
 * (the receipt HTML is fetched from Checkbox and sent via an on-the-fly SMTP
 * transport built from the shop's credentials). Otherwise it falls back to an
 * SMS containing the public receipt page URL.
 */
final class NotifyReceiptJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly string $receiptId,
    ) {}

    public function viaQueue(): string
    {
        return QueueType::Notifications->getValue();
    }

    public function handle(
        OrderReceiptRepositoryInterface $receipts,
        CashRegisterRepositoryInterface $registers,
        ShopRepositoryInterface $shops,
        OrderRepositoryInterface $orders,
        CheckboxClientInterface $client,
        SmsSenderInterface $sms,
    ): void {
        $receipt = $receipts->find(OrderReceiptId::fromString($this->receiptId));

        if (is_null($receipt) || !$receipt->getNeedReceipt() || is_null($receipt->getReceiptUid())) {
            return;
        }

        $register = $registers->find($receipt->getCashRegisterId());
        $shop = $shops->find($receipt->getShopId());
        $order = $orders->find($receipt->getOrderId());

        if (is_null($register) || is_null($shop) || is_null($order)) {
            return;
        }

        $email = $order->getCustomer()->email;

        if (!is_null($email) && $email !== '' && $register->getEnableEmailNotification() && !is_null($shop->getSmtpConfig())) {
            $this->sendEmail($receipt, $register, $shop, $order, $email);

            $receipt->markEmailSent();
            $receipts->save($receipt);

            return;
        }

        $phone = $order->getCustomer()->phone;

        if (!is_null($phone) && $phone !== '' && $register->getEnableSmsNotification()) {
            $sms->send($phone, $this->receiptUrl($shop, (string) $receipt->getReceiptUid()));

            $receipt->markSmsSent((string) Str::uuid());
            $receipts->save($receipt);
        }
    }

    private function sendEmail(
        OrderReceipt $receipt,
        CashRegister $register,
        Shop $shop,
        Order $order,
        string $email,
    ): void {
        $client = app(CheckboxClientInterface::class);
        $client->signIn(
            (string) $register->getCheckboxLogin(),
            (string) $register->getCheckboxPassword(),
            (string) $register->getCheckboxLicenseKey(),
            $register->getIsProduction(),
        );

        $html = $client->getReceiptHtml((string) $receipt->getReceiptUid()) ?? '';
        $client->signOut();

        $smtp = $shop->getSmtpConfig();

        // On-the-fly SMTP transport from the shop's credentials. In tests the
        // array transport keeps the mail in memory (no real network).
        config(['mail.mailers.shop_smtp' => app()->environment('testing')
            ? ['transport' => 'array']
            : [
                'transport' => 'smtp',
                'host' => $smtp->getHost(),
                'port' => $smtp->getPort(),
                'encryption' => $smtp->getEncryption(),
                'username' => $smtp->getUsername(),
                'password' => $smtp->getPassword(),
            ]]);

        Mail::mailer('shop_smtp')->html($html, function ($message) use ($email, $smtp) {
            $message->to($email)
                ->from($smtp->getFromAddress(), $smtp->getFromName() ?? config('app.name'))
                ->subject('Ваш чек');
        });
    }

    private function receiptUrl(Shop $shop, string $uid): string
    {
        $domain = $shop->getDomain()?->getValue() ?? $shop->getId()->getValueAsString();

        return 'https://'.$domain.'/receipts/'.$uid;
    }
}
