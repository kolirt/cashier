<?php

declare(strict_types=1);

namespace App\Shared\Entities\Traits;

use BadMethodCallException;

trait HasProperties
{
    /**
     * Auto-resolve get{Property}() and change{Property}($value) calls
     * based on the entity's protected properties.
     */
    public function __call(string $method, array $arguments): mixed
    {
        // get{Property}() → return $this->{property}
        if (str_starts_with($method, 'get') && strlen($method) > 3) {
            $property = lcfirst(substr($method, 3));

            if (property_exists($this, $property)) {
                return $this->{$property};
            }
        }

        // change{Property}($value) → $this->{property} = $value
        if (str_starts_with($method, 'change') && strlen($method) > 6) {
            $property = lcfirst(substr($method, 6));

            if (property_exists($this, $property) && in_array($property, $this->changeable(), true)) {
                if ($this->{$property} == $arguments[0]) {
                    return null;
                }

                $this->{$property} = $arguments[0];
                $this->markPropertyDirty($property);
                $this->touch();

                return null;
            }

            if (property_exists($this, $property)) {
                throw new BadMethodCallException(
                    sprintf('Property "%s" is not changeable on %s.', $property, static::class),
                );
            }
        }

        throw new BadMethodCallException(
            sprintf('Method %s::%s() does not exist.', static::class, $method),
        );
    }

    /**
     * List of property names that are allowed to be changed via change*() calls.
     * Override in child entities to enable setters for specific properties.
     *
     * @return list<string>
     */
    protected function changeable(): array
    {
        return [];
    }
}
