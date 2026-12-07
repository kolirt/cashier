<?php

declare(strict_types=1);

use App\Infrastructure\Broadcasting\CallStartEvent;
use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;

/**
 * Invokes a registered broadcast-channel authorization callback directly (the
 * test broadcaster is the `null` driver, which does not run channel auth over
 * HTTP).
 */
function authorizeChannel(string $channel, User $user, string ...$args): mixed
{
    $broadcaster = Broadcast::driver();

    $property = (new ReflectionClass(Broadcaster::class))->getProperty('channels');
    $property->setAccessible(true);

    $callback = $property->getValue($broadcaster)[$channel];

    return $callback($user, ...$args);
}

it('broadcasts an incoming call to the operator resolved by softphone login', function () {
    Event::fake([CallStartEvent::class]);

    User::factory()->create(['softphone_login' => 'op-100']);

    $this->postJson('/api/callback/softphone', [
        'login' => 'op-100',
        'number' => '+380671112233',
    ])->assertOk();

    Event::assertDispatched(
        CallStartEvent::class,
        fn (CallStartEvent $event) => $event->softphoneLogin === 'op-100'
            && $event->phone === '+380671112233',
    );
});

it('answers 200 without broadcasting for an unknown softphone login', function () {
    Event::fake([CallStartEvent::class]);

    $this->postJson('/api/callback/softphone', [
        'login' => 'nobody',
        'number' => '+380670000000',
    ])->assertOk();

    Event::assertNotDispatched(CallStartEvent::class);
});

it('authorizes the call-center channel only for the operator that owns the login', function () {
    $operator = User::factory()->create(['softphone_login' => 'op-200']);

    expect(authorizeChannel('call-center.{login}', $operator, 'op-200'))->toBeTrue()
        ->and(authorizeChannel('call-center.{login}', $operator, 'someone-else'))->toBeFalse();
});
