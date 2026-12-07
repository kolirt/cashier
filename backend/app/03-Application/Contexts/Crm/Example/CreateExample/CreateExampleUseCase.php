<?php

declare(strict_types=1);

namespace App\Application\Contexts\Crm\Example\CreateExample;

use App\Application\Interfaces\Repositories\Example\ExampleRepositoryInterface;
use App\Application\Interfaces\Services\EventDispatcherInterface;
use App\Application\Interfaces\Services\TransactionInterface;
use App\Domain\Example\Entities\Example\Contexts\ExampleCrmContext;
use App\Domain\Example\Entities\Example\ValueObjects\ExampleName;

final readonly class CreateExampleUseCase
{
    public function __construct(
        private ExampleRepositoryInterface $exampleRepository,
        private EventDispatcherInterface $eventDispatcher,
        private TransactionInterface $transaction,
    ) {}

    public function execute(CreateExampleInput $input): CreateExampleOutput
    {
        $example = $this->transaction->execute(function () use ($input) {
            $example = ExampleCrmContext::create(
                name: ExampleName::fromString($input->name),
            )->getExample();

            $this->exampleRepository->save($example);

            return $example;
        });

        $this->eventDispatcher->dispatchAll([$example]);

        return new CreateExampleOutput(
            id: $example->getId()->getValueAsString(),
            createdAt: $example->getCreatedAt(),
            updatedAt: $example->getUpdatedAt(),
        );
    }
}
