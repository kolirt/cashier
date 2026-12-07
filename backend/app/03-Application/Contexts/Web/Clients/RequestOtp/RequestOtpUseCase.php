<?php

declare(strict_types=1);

namespace App\Application\Contexts\Web\Clients\RequestOtp;

use App\Application\Interfaces\Repositories\Client\ClientRepositoryInterface;
use App\Application\Interfaces\Repositories\ClientMessage\ClientMessageRepositoryInterface;
use App\Application\Interfaces\Repositories\Shop\ShopRepositoryInterface;
use App\Application\Interfaces\Services\SmsSenderInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientPhone;
use App\Domain\ShopManagement\Entities\Shop\Enums\ClientAuthMethod;
use App\Domain\ShopManagement\Entities\Shop\ValueObjects\ShopId;
use App\Shared\Exceptions\EntityNotFoundException;
use DateTimeImmutable;
use DomainException;
use Illuminate\Validation\ValidationException;

/**
 * Send (or resend) a login OTP to a client's phone. Throttled: no more than
 * one OTP per {RESEND_COOLDOWN_SECONDS}; the response carries the cooldown so
 * the storefront can arm its resend timer.
 */
final readonly class RequestOtpUseCase
{
    public const RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(
        private ClientRepositoryInterface $clients,
        private ShopRepositoryInterface $shops,
        private ClientMessageRepositoryInterface $messages,
        private SmsSenderInterface $sms,
    ) {}

    public function execute(RequestOtpInput $input): RequestOtpResponse
    {
        $shopId = ShopId::fromString($input->shopId);

        $shop = $this->shops->find($shopId);

        if (is_null($shop)) {
            throw EntityNotFoundException::create('Shop', $input->shopId);
        }

        if (!$shop->getAuthMethods()->contains(ClientAuthMethod::PhoneOtp)) {
            throw new DomainException(__('clients.method_not_allowed'));
        }

        $client = $this->clients->findByPhone($shopId, ClientPhone::fromString($input->phone));

        if (is_null($client)) {
            throw ValidationException::withMessages(['phone' => __('clients.phone_not_found')]);
        }

        $now = new DateTimeImmutable;
        $lastSentAt = $this->messages->latestOtpSentAt($client->getId());

        if (!is_null($lastSentAt)) {
            $elapsed = $now->getTimestamp() - $lastSentAt->getTimestamp();

            if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
                throw new DomainException(__('clients.otp_throttled', [
                    'seconds' => self::RESEND_COOLDOWN_SECONDS - $elapsed,
                ]));
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $message = __('clients.otp_message', ['code' => $code]);

        $this->messages->createOtp(
            $client->getId(),
            $message,
            $code,
            $now->modify('+5 minutes'),
        );
        $this->sms->send($input->phone, $message);

        return new RequestOtpResponse(retryAfter: self::RESEND_COOLDOWN_SECONDS);
    }
}
