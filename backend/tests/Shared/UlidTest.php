<?php

declare(strict_types=1);

use App\Shared\ValueObjects\Ulid;
use Symfony\Component\Uid\Ulid as SymfonyUlid;

it('generates a 16-byte binary ulid', function () {
    $ulid = Ulid::generate();

    expect(strlen($ulid->getValueAsBinary()))->toBe(16);
});

it('round-trips through string and binary representations', function () {
    $ulid = Ulid::generate();

    $fromString = Ulid::fromString($ulid->getValueAsString());
    $fromBinary = Ulid::fromBinary($ulid->getValueAsBinary());

    expect($fromString->getValueAsString())->toBe($ulid->getValueAsString())
        ->and($fromBinary->getValueAsBinary())->toBe($ulid->getValueAsBinary())
        ->and($fromString->getValueAsString())->toBe((new SymfonyUlid($ulid->getValueAsString()))->toString());
});

it('compares two ulids by value', function () {
    $ulid = Ulid::generate();

    $same = Ulid::fromBinary($ulid->getValueAsBinary());
    $other = Ulid::generate();

    expect($ulid->equals($same))->toBeTrue()
        ->and($ulid->equals($other))->toBeFalse()
        ->and($ulid->notEquals($other))->toBeTrue();
});

it('rejects binary input that is not 16 bytes', function () {
    Ulid::fromBinary('too-short');
})->throws(DomainException::class);
