<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DefaultAccountsSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_keep_default_accounts_in_non_production_environments(): void
    {
        $this->assertDatabaseHas('users', ['email' => 'admin@sahabat.test']);
        $this->assertDatabaseHas('users', ['email' => 'dinas@sahabat.test']);
        $this->assertDatabaseHas('users', ['email' => 'ppa@sahabat.test']);
    }

    public function test_migrations_skip_default_test_accounts_when_environment_is_production(): void
    {
        DB::table('users')
            ->whereIn('email', ['admin@sahabat.test', 'dinas@sahabat.test', 'ppa@sahabat.test'])
            ->delete();

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $migrations = [
                'database/migrations/2026_09_10_000021_add_admin_rbac_and_account.php',
                'database/migrations/2026_10_27_091500_add_city_admin_role_and_account.php',
                'database/migrations/2026_10_27_101000_add_uptd_ppa_city_admin_account.php',
            ];

            foreach ($migrations as $path) {
                $migration = require base_path($path);
                $migration->up();
            }
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $this->assertDatabaseMissing('users', ['email' => 'admin@sahabat.test']);
        $this->assertDatabaseMissing('users', ['email' => 'dinas@sahabat.test']);
        $this->assertDatabaseMissing('users', ['email' => 'ppa@sahabat.test']);
        $this->assertDatabaseHas('roles', ['code' => 'ADMIN']);
        $this->assertDatabaseHas('roles', ['code' => 'CITY_ADMIN']);
    }

    public function test_check_default_accounts_fails_when_sahabat_test_or_demo_password_exists(): void
    {
        $user = new User;
        $user->name = 'Guru BK Demo Password';
        $user->email = 'bk.real@bukittinggi.sch.id';
        $user->password = 'GuruBK#2026!';
        $user->role = 'COUNSELOR';
        $user->status = 'ACTIVE';
        $user->school_npsn = '10307512';
        $user->school_name = 'SMP NEGERI 2 BUKITTINGGI';
        $user->save();

        $this->artisan('sahabat:check-default-accounts')
            ->expectsOutputToContain('admin@sahabat.test')
            ->expectsOutputToContain('dinas@sahabat.test')
            ->expectsOutputToContain('ppa@sahabat.test')
            ->expectsOutputToContain('bk.real@bukittinggi.sch.id')
            ->assertExitCode(1);
    }

    public function test_check_default_accounts_passes_when_production_database_is_clean(): void
    {
        DB::table('users')
            ->whereIn('email', ['admin@sahabat.test', 'dinas@sahabat.test', 'ppa@sahabat.test'])
            ->delete();

        $user = new User;
        $user->name = 'Admin Produksi Resmi';
        $user->email = 'admin.resmi@bukittinggikota.go.id';
        $user->password = 'SandiProduksi#Unik2026!Aman';
        $user->role = 'ADMIN';
        $user->status = 'ACTIVE';
        $user->school_name = 'Administrator Sistem';
        $user->save();

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->artisan('sahabat:check-default-accounts')
                ->assertExitCode(0);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_check_default_accounts_fails_in_production_when_violations_remain(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->artisan('sahabat:check-default-accounts')
                ->expectsOutputToContain('admin@sahabat.test')
                ->assertExitCode(1);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}
