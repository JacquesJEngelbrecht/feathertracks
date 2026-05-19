<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a
| specific PHPUnit test case class. By default, that class is
| "Tests\TestCase". Here you can change that to suit the needs of
| individual directories.
|
*/

pest()->extend(TestCase::class)
    ->in('Feature');

uses(RefreshDatabase::class)->in(
    'Feature/Auth',
    'Feature/Admin',
    'Feature/Reference',
    'Feature/Birds',
    'Feature/Pairs',
    'Feature/Clutches',
    'Feature/HealthEvents',
    'Feature/Transfers',
    'Feature/Dashboard',
    'Feature/Activity',
    'Feature/Notifications',
    'Feature/Media',
);

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| Pest's expectation API is extendable here.
|
*/

expect()->extend('toBeOne', fn () => $this->toBe(1));

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| Test helpers shared across the entire suite live here.
|
*/
