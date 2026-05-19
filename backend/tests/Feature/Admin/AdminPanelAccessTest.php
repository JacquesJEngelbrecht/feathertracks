<?php

declare(strict_types=1);

use App\Models\User;

it('redirects guests to the panel login page', function (): void {
    $response = $this->get('/admin');

    $response->assertRedirect('/admin/login');
});

it('serves the panel login page to guests', function (): void {
    $response = $this->get('/admin/login');

    $response->assertOk();
});

it('allows an admin to reach the dashboard', function (): void {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get('/admin');

    $response->assertOk();
});

it('forbids a non-admin user from reaching the panel', function (): void {
    $breeder = User::factory()->create();

    $response = $this->actingAs($breeder)->get('/admin');

    $response->assertForbidden();
});

it('forbids a staff user from reaching the admin panel at this stage', function (): void {
    $staff = User::factory()->staff()->create();

    $response = $this->actingAs($staff)->get('/admin');

    $response->assertForbidden();
});
