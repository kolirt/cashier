<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Certificate;

use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateIsActiveCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentCertificateIsActiveCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private CertificateIsActiveCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        if ($this->criteria->isActive) {
            return $query->where('status', 'active');
        }

        return $query->where('status', '!=', 'active');
    }
}
