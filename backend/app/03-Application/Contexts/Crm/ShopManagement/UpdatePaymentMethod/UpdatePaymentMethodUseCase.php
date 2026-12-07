<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\ShopManagement\UpdatePaymentMethod;

use App\Application\Contexts\Crm\ShopManagement\Shared\PaymentMethodResponse;
use App\Application\Interfaces\Repositories\PaymentMethod\PaymentMethodRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\ShopManagement\Entities\PaymentMethod\Contexts\PaymentMethodCrmContext;
use App\Domain\ShopManagement\Entities\PaymentMethod\Enums\PaymentMethodType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\CheckboxPaymentType;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\PaymentMethodId;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\SortOrder;
use App\Domain\ShopManagement\Entities\PaymentMethod\ValueObjects\WayforpayConfig;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;
use App\Shared\ValueObjects\TranslatableString;
use Illuminate\Validation\ValidationException;

final readonly class UpdatePaymentMethodUseCase
{
    public function __construct(
        private PaymentMethodRepositoryInterface $paymentMethods,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(UpdatePaymentMethodInput $input): PaymentMethodResponse
    {
        $paymentMethodId = PaymentMethodId::fromString($input->id);

        $paymentMethod = $this->paymentMethods->find($paymentMethodId);

        if (is_null($paymentMethod)) {
            throw EntityNotFoundException::create('PaymentMethod', $input->id);
        }

        $region = $this->regions->find($paymentMethod->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $paymentMethod->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::PaymentMethods,
            PermissionAction::Update,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $paymentMethod = $this->transaction->execute(function () use ($input, $paymentMethodId) {
            $paymentMethod = $this->paymentMethods->lockForUpdate()->find($paymentMethodId);

            if (is_null($paymentMethod)) {
                throw EntityNotFoundException::create('PaymentMethod', $input->id);
            }

            // `setWayforpayConfig` runs before `retype`: the config mutator
            // assigns silently and `retype` re-runs guard() on the final
            // type+config pair, so transitions to/from wayforpay validate the
            // combined end state instead of an inconsistent intermediate one.
            (new PaymentMethodCrmContext($paymentMethod))
                ->rename(TranslatableString::fromArray($input->name))
                ->setCheckboxPaymentType(CheckboxPaymentType::fromString($input->checkboxPaymentType))
                ->setWayforpayConfig($this->resolveWayforpayConfig($input, $paymentMethod->getWayforpayConfig()))
                ->retype(PaymentMethodType::from($input->type))
                ->reorder(SortOrder::fromInt($input->sortOrder))
                ->recordUpdated();

            $this->paymentMethods->save($paymentMethod);

            return $paymentMethod;
        });

        $this->eventDispatcher->dispatchAll([$paymentMethod]);

        return PaymentMethodResponse::fromEntity($paymentMethod);
    }

    /**
     * Секрет — write-only: якщо при оновленні його не передали, зберігаємо
     * вже сконфігурований. Перший перехід на wayforpay без секрета — помилка.
     */
    private function resolveWayforpayConfig(
        UpdatePaymentMethodInput $input,
        ?WayforpayConfig $current,
    ): ?WayforpayConfig {
        if (is_null($input->wayforpayConfig)) {
            return null;
        }

        $secret = (string) ($input->wayforpayConfig['merchant_secret'] ?? '');

        if ($secret === '') {
            if (is_null($current)) {
                throw ValidationException::withMessages([
                    'wayforpay_config.merchant_secret' => __('validation.required', ['attribute' => 'merchant secret']),
                ]);
            }

            $secret = $current->getMerchantSecret();
        }

        return new WayforpayConfig(
            merchantAccount: (string) ($input->wayforpayConfig['merchant_account'] ?? ''),
            merchantSecret: $secret,
        );
    }
}
