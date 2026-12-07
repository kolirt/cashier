<?php

declare(strict_types=1);

use App\Application\Contexts\Crm\Example\CreateExample\CreateExampleInput;
use App\Application\Contexts\Crm\Example\CreateExample\CreateExampleOutput;
use App\Application\Contexts\Crm\Example\CreateExample\CreateExampleUseCase;
use App\Shared\ValueObjects\Ulid;

it('creates an example and persists it', function () {
    $useCase = app(CreateExampleUseCase::class);

    $output = $useCase->execute(new CreateExampleInput(name: 'Widget'));

    expect($output)->toBeInstanceOf(CreateExampleOutput::class)
        ->and($output->id)->not->toBeEmpty();

    $this->assertDatabaseHas('examples', [
        'id' => Ulid::fromString($output->id)->getValueAsBinary(),
        'name' => 'Widget',
    ]);
});
