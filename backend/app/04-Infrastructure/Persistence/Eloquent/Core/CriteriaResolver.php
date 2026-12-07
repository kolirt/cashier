<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Core;

use App\Application\Interfaces\Repositories\CriteriaInterface;
use DomainException;

final class CriteriaResolver
{
    /** @var array<class-string<CriteriaInterface>, class-string<EloquentCriteriaInterface>> */
    private static array $map = [];

    /**
     * @param  class-string<CriteriaInterface>  $criteria
     * @param  class-string<EloquentCriteriaInterface>  $eloquent
     */
    public static function register(string $criteria, string $eloquent): void
    {
        self::$map[$criteria] = $eloquent;
    }

    public static function resolve(CriteriaInterface $criteria): EloquentCriteriaInterface
    {
        $eloquentClass = self::$map[$criteria::class] ?? null;

        if (is_null($eloquentClass)) {
            throw new DomainException('No Eloquent criteria found for '.$criteria::class);
        }

        return new $eloquentClass($criteria);
    }
}
