<?php

declare(strict_types=1);

use App\Domain\UserManagement\Entities\CrmUser\Contexts\CrmUserCrmContext;
use App\Domain\UserManagement\Entities\CrmUser\CrmUser;
use App\Domain\UserManagement\Entities\CrmUser\Events\CrmUserWasCreated;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserEmail;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserId;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\CrmUserName;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\HashedPassword;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsActive;
use App\Domain\UserManagement\Entities\CrmUser\ValueObjects\IsAdmin;

function makeCrmUser(): CrmUser
{
    return CrmUserCrmContext::create(
        name: CrmUserName::fromString('Jane'),
        email: CrmUserEmail::fromString('jane@cashier.test'),
        passwordHash: HashedPassword::fromString('hashed-value'),
        isAdmin: IsAdmin::fromBool(false),
        isActive: IsActive::fromBool(true),
    )->getUser();
}

it('creates a crm user as created and dirty with a generated ulid id', function () {
    $user = makeCrmUser();

    expect($user->isCreated())->toBeTrue()
        ->and($user->isDirty())->toBeTrue()
        ->and($user->getId())->toBeInstanceOf(CrmUserId::class)
        ->and($user->getId()->getValueAsString())->toHaveLength(26)
        ->and($user->getName()->getValue())->toBe('Jane')
        ->and($user->getEmail()->getValue())->toBe('jane@cashier.test')
        ->and($user->getIsAdmin()->getValue())->toBeFalse()
        ->and($user->getIsActive()->getValue())->toBeTrue();
});

it('records a CrmUserWasCreated event through the crm context', function () {
    $user = makeCrmUser();

    $events = $user->releaseEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(CrmUserWasCreated::class);
});

it('mutates name, email, password and active state through the context', function () {
    $user = makeCrmUser();
    $user->markAsPersisted();

    $context = new CrmUserCrmContext($user);
    $context
        ->rename(CrmUserName::fromString('Janet'))
        ->changeEmail(CrmUserEmail::fromString('janet@cashier.test'))
        ->changePassword(HashedPassword::fromString('new-hash'))
        ->setActive(IsActive::fromBool(false));

    expect($user->getName()->getValue())->toBe('Janet')
        ->and($user->getEmail()->getValue())->toBe('janet@cashier.test')
        ->and($user->getPasswordHash()->getValue())->toBe('new-hash')
        ->and($user->getIsActive()->getValue())->toBeFalse()
        ->and($user->isPropertyDirty('name'))->toBeTrue()
        ->and($user->isPropertyDirty('isActive'))->toBeTrue();
});

it('rejects an invalid email value object', function () {
    CrmUserEmail::fromString('not-an-email');
})->throws(DomainException::class);
