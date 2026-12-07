<?php

declare(strict_types=1);

namespace App\Infrastructure\Providers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ForeignIdColumnDefinition;
use Illuminate\Support\ServiceProvider;

class BlueprintServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Blueprint::macro('binaryUlid', function (string $column = 'id') {
            return $this->binary($column, 16);
        });

        Blueprint::macro('foreignBinaryUlid', function (string $column) {
            return $this->addColumnDefinition(new ForeignIdColumnDefinition($this, [
                'type' => 'binary',
                'name' => $column,
                'length' => 16,
            ]));
        });

        Blueprint::macro('sortOrder', function (string $column = 'sort_order') {
            return $this->bigInteger($column)->nullable();
        });

        Blueprint::macro('isActive', function (string $column = 'is_active') {
            return $this->boolean($column)->default(false);
        });

        Blueprint::macro('frontpad', function ($column) {
            return $this->unsignedInteger($column)->nullable();
        });

        Blueprint::macro('cents', function ($column) {
            return $this->bigInteger($column);
        });

        Blueprint::macro('coordinates', function () {
            $this->decimal('lat', 10, 8)->nullable();
            $this->decimal('lon', 10, 8)->nullable();
        });

        Blueprint::macro('weight', function ($column = 'weight') {
            return $this->bigInteger($column)->nullable();
        });

        Blueprint::macro('quantity', function ($column = 'quantity') {
            return $this->bigInteger($column);
        });
    }
}
