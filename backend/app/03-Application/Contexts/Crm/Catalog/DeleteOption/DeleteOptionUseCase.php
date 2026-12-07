<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Catalog\DeleteOption;

use App\Application\Interfaces\Repositories\Option\OptionRepositoryInterface;
use App\Application\Interfaces\Repositories\Region\RegionRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\PermissionCheckerInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Catalog\Entities\Option\Contexts\OptionCrmContext;
use App\Domain\Catalog\Entities\Option\ValueObjects\OptionId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Permissions\PermissionAction;
use App\Domain\UserManagement\Permissions\PermissionSection;
use App\Shared\Exceptions\EntityNotFoundException;

final readonly class DeleteOptionUseCase
{
    public function __construct(
        private OptionRepositoryInterface $options,
        private RegionRepositoryInterface $regions,
        private PermissionCheckerInterface $permissions,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(DeleteOptionInput $input): void
    {
        $optionId = OptionId::fromString($input->id);

        $option = $this->options->find($optionId);

        if (is_null($option)) {
            throw EntityNotFoundException::create('Option', $input->id);
        }

        $region = $this->regions->find($option->getRegionId());

        if (is_null($region)) {
            throw EntityNotFoundException::create('Region', $option->getRegionId()->getValueAsString());
        }

        $this->permissions->ensure(
            CrmUserId::fromString($input->actingUserId),
            PermissionSection::Catalog,
            PermissionAction::Delete,
            scopeShopId: $region->getShopId(),
            scopeRegionId: $region->getId(),
        );

        $option = $this->transaction->execute(function () use ($input, $optionId) {
            $option = $this->options->lockForUpdate()->find($optionId);

            if (is_null($option)) {
                throw EntityNotFoundException::create('Option', $input->id);
            }

            $this->options->delete($optionId);

            return $option;
        });

        (new OptionCrmContext($option))->recordDeleted();

        $this->eventDispatcher->dispatchAll([$option]);
    }
}
