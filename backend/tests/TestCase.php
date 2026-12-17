<?php

namespace Tests;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Feature tests run against MySQL `upc_platform_test`, migrated + seeded once
 * (real brochure/CRM data + demo ERP data), each test wrapped in a transaction.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function staff(string $role = 'admin'): User
    {
        return User::whereHas('role', fn ($q) => $q->where('slug', $role))->firstOrFail();
    }

    protected function client(string $email = 'client@bunat.sa'): Client
    {
        return Client::where('email', $email)->firstOrFail();
    }

    /** JSON request as the browser store sends it (CSRF is skipped in tests) */
    protected function api(string $method, string $uri, array $data = [])
    {
        return $this->json($method, $uri, $data, ['X-Requested-With' => 'XMLHttpRequest']);
    }
}
