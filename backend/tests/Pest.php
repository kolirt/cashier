<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Infrastructure & Application tests need the Laravel container (and a
| fresh database), so they bind Tests\TestCase + RefreshDatabase.
|
| Domain & Shared tests must remain framework-free — no binding here, they
| instantiate entities and value objects directly.
|
*/

uses(TestCase::class, RefreshDatabase::class)->in('Infrastructure', 'Application');
