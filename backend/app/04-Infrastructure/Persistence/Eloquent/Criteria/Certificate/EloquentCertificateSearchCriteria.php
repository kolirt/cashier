<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Criteria\Certificate;

use App\Application\Interfaces\Repositories\Certificate\Criteria\CertificateSearchCriteria;
use App\Infrastructure\Persistence\Eloquent\Core\EloquentCriteriaInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentCertificateSearchCriteria implements EloquentCriteriaInterface
{
    public function __construct(
        private CertificateSearchCriteria $criteria,
    ) {}

    public function apply(Builder $query): Builder
    {
        return $query->where('code', 'like', '%'.$this->criteria->term.'%');
    }
}
