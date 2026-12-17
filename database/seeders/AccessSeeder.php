<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Roles (with module permissions) and staff accounts.
 *  - local/staging : the demo staff accounts (one per role) with demo passwords
 *  - production    : ONLY the administrator, password from UPC_ADMIN_PASSWORD
 *                    (or a random one printed once in the console)
 */
class AccessSeeder extends Seeder
{
    use ReadsSeedData;

    public function run(): void
    {
        $erp = $this->data('erp');

        foreach ($erp['roles'] as $r) {
            $role = Role::updateOrCreate(['slug' => $r['id']], ['name' => $r['name'], 'modules' => $r['modules']]);
            $this->remember('role', $r['id'], $role->id);
        }

        if (app()->isProduction()) {
            $this->seedProductionAdmin();

            return;
        }

        foreach ($erp['users'] as $u) {
            $user = User::updateOrCreate(['email' => $u['email']], [
                'name' => $u['name'],
                'password' => $u['password'],          // hashed by the model cast — demo only
                'phone' => $u['phone'] ?? null,
                'status' => $u['status'] ?? 'active',
                'role_id' => $this->idOf('role', $u['role']),
            ]);
            $this->remember('user', $u['id'], $user->id);
        }
    }

    private function seedProductionAdmin(): void
    {
        $email = env('UPC_ADMIN_EMAIL', 'admin@ultra-progress.com');
        if (User::where('email', $email)->exists()) {
            return;   // never overwrite an existing admin password
        }
        $password = env('UPC_ADMIN_PASSWORD') ?: Str::password(16);

        $user = User::create([
            'name' => env('UPC_ADMIN_NAME', 'System Administrator'),
            'email' => $email,
            'password' => $password,
            'status' => 'active',
            'role_id' => $this->idOf('role', 'admin'),
        ]);
        $this->remember('user', 'u1', $user->id);

        if (! env('UPC_ADMIN_PASSWORD')) {
            $this->command?->warn("Admin created: $email / $password  — change it after the first login.");
        }
    }
}
