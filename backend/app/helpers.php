<?php

declare(strict_types=1);

function isDev(): bool
{
    return app()->environment('local') || app()->environment('development');
}

function isLocal(): bool
{
    return app()->environment('local');
}

function array_map_kv(array $arr, callable $fn): array
{
    return array_column(
        array_map($fn, $arr, array_keys($arr)),
        1,
        0,
    );
}

function array_filter_map(array $arr, callable $fn): array
{
    return array_filter(array_map($fn, $arr));
}
