<?php

declare(strict_types=1);

use App\Application\Interfaces\Repositories\ClientMessage\ClientMessageRepositoryInterface;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Infrastructure\Persistence\Eloquent\Models\ClientModel;
use App\Infrastructure\Persistence\Eloquent\Models\ShopModel;
use App\Shared\ValueObjects\Ulid;

function makeOtpClient(): ClientId
{
    $shopId = Ulid::generate()->getValueAsBinary();
    ShopModel::query()->create([
        'id' => $shopId,
        'name' => 'OTP Shop',
        'type' => 'web',
        'domain' => 'otp.example.com',
        'languages' => ['uk'],
        'auth_methods' => ['phone_otp'],
        'is_active' => true,
    ]);

    $clientId = Ulid::generate();
    ClientModel::query()->create([
        'id' => $clientId->getValueAsBinary(),
        'shop_id' => $shopId,
        'phone' => '+380670000099',
        'is_active' => true,
    ]);

    return ClientId::fromBinary($clientId->getValueAsBinary());
}

it('consumes a valid, unexpired OTP exactly once', function () {
    $repo = app(ClientMessageRepositoryInterface::class);
    $clientId = makeOtpClient();

    $repo->createOtp($clientId, 'code', '123456', (new DateTimeImmutable)->modify('+5 minutes'));

    expect($repo->consumeOtp($clientId, '123456', new DateTimeImmutable))->toBeTrue()
        ->and($repo->consumeOtp($clientId, '123456', new DateTimeImmutable))->toBeFalse();
});

it('rejects a wrong OTP code', function () {
    $repo = app(ClientMessageRepositoryInterface::class);
    $clientId = makeOtpClient();

    $repo->createOtp($clientId, 'code', '123456', (new DateTimeImmutable)->modify('+5 minutes'));

    expect($repo->consumeOtp($clientId, '000000', new DateTimeImmutable))->toBeFalse();
});

it('rejects an expired OTP code', function () {
    $repo = app(ClientMessageRepositoryInterface::class);
    $clientId = makeOtpClient();

    $repo->createOtp($clientId, 'code', '123456', (new DateTimeImmutable)->modify('-1 minute'));

    expect($repo->consumeOtp($clientId, '123456', new DateTimeImmutable))->toBeFalse();
});
