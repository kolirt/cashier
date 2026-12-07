<?php

declare(strict_types=1);

namespace App\Domain\ShopManagement\Entities\Shop\ValueObjects;

use App\Domain\ShopManagement\Entities\Shop\Enums\ClientAuthMethod;
use DomainException;

/**
 * The set of client authorization methods a shop enables for its storefront.
 * Stored as a flag list; order is not significant, duplicates are collapsed.
 */
readonly class ShopAuthMethods
{
    /** @var list<ClientAuthMethod> */
    protected array $methods;

    /**
     * @param  list<ClientAuthMethod>  $methods
     */
    public function __construct(array $methods)
    {
        $unique = [];

        foreach ($methods as $method) {
            if (!$method instanceof ClientAuthMethod) {
                throw new DomainException('Метод авторизації клієнта має неприпустиме значення.');
            }

            if (!in_array($method, $unique, true)) {
                $unique[] = $method;
            }
        }

        $this->methods = $unique;
    }

    /**
     * @param  list<string>  $values
     */
    public static function fromArray(array $values): self
    {
        return new self(array_map(
            static fn (string $value) => ClientAuthMethod::from($value),
            $values,
        ));
    }

    public function contains(ClientAuthMethod $method): bool
    {
        return in_array($method, $this->methods, true);
    }

    public function isEmpty(): bool
    {
        return $this->methods === [];
    }

    /**
     * @return list<string>
     */
    public function toArray(): array
    {
        return array_map(
            static fn (ClientAuthMethod $method) => $method->getValue(),
            $this->methods,
        );
    }

    public function equals(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }
}
