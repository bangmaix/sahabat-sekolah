<?php

namespace Tests\Feature;

use App\Console\Commands\CreateUserCommand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CreateUserCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('aconnect_sekolah_list');
        Cache::forget('aconnect_sekolah_map');

        Http::fake([
            '*/v1/data-sekolah*' => Http::response([
                'data' => [
                    ['npsn' => '10307512', 'nama_sekolah' => 'SMP NEGERI 2 BUKITTINGGI'],
                ],
            ], 200),
            '*/rest/v1/sekolah*' => Http::response([
                ['npsn' => '10307512', 'nama' => 'SMP NEGERI 2 BUKITTINGGI'],
            ], 200),
        ]);
    }

    public function test_creates_admin_user_with_hidden_password_prompt(): void
    {
        $strongSecret = 'AdminPilot!2026#VeryStrong';

        $this->artisan('sahabat:create-user', [
            '--role' => 'ADMIN',
            '--name' => 'Admin Produksi',
            '--email' => 'Admin.Prod@Sahabat.id ',
        ])
            ->expectsQuestion('Masukkan kata sandi (minimal 12 karakter)', $strongSecret)
            ->expectsQuestion('Konfirmasi kata sandi', $strongSecret)
            ->assertSuccessful();

        $user = User::query()->where('email', 'admin.prod@sahabat.id')->first();
        $this->assertNotNull($user);
        $this->assertSame('ADMIN', $user->role);
        $this->assertSame('ACTIVE', $user->status);
        $this->assertNull($user->school_npsn);
        $this->assertSame('Administrator Sistem', $user->school_name);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check($strongSecret, $user->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'CREATE_USER',
            'resource_type' => 'USER',
            'resource_id' => 'admin.prod@sahabat.id',
        ]);
    }

    public function test_creates_city_admin_user_with_agency_name(): void
    {
        $strongSecret = 'CityAdmin!2026#SecurePass';

        $this->artisan('sahabat:create-user', [
            '--role' => 'CITY_ADMIN',
            '--name' => 'Satgas PPKSP Kota',
            '--email' => 'satgas.kota@bukittinggi.go.id',
            '--school-name' => 'UPTD PPA Kota Bukittinggi',
        ])
            ->expectsQuestion('Masukkan kata sandi (minimal 12 karakter)', $strongSecret)
            ->expectsQuestion('Konfirmasi kata sandi', $strongSecret)
            ->assertSuccessful();

        $user = User::query()->where('email', 'satgas.kota@bukittinggi.go.id')->first();
        $this->assertNotNull($user);
        $this->assertSame('CITY_ADMIN', $user->role);
        $this->assertNull($user->school_npsn);
        $this->assertSame('UPTD PPA Kota Bukittinggi', $user->school_name);
        $this->assertTrue(Hash::check($strongSecret, $user->password));
    }

    public function test_creates_counselor_and_resolves_school_name_from_aconnect(): void
    {
        $strongSecret = 'Counselor!2026#StrongPass';

        $this->artisan('sahabat:create-user', [
            '--role' => 'COUNSELOR',
            '--name' => 'Guru BK SMPN 2',
            '--email' => 'bk.smpn2@bukittinggi.sch.id',
            '--school' => '10307512',
        ])
            ->expectsQuestion('Masukkan kata sandi (minimal 12 karakter)', $strongSecret)
            ->expectsQuestion('Konfirmasi kata sandi', $strongSecret)
            ->assertSuccessful();

        $user = User::query()->where('email', 'bk.smpn2@bukittinggi.sch.id')->first();
        $this->assertNotNull($user);
        $this->assertSame('COUNSELOR', $user->role);
        $this->assertSame('10307512', $user->school_npsn);
        $this->assertSame('SMP NEGERI 2 BUKITTINGGI', $user->school_name);
        $this->assertTrue(Hash::check($strongSecret, $user->password));
    }

    public function test_creates_principal_and_allows_api_login(): void
    {
        $strongSecret = 'Principal!2026#StrongPass';

        $this->artisan('sahabat:create-user', [
            '--role' => 'PRINCIPAL',
            '--name' => 'Kepala Sekolah SMPN 2',
            '--email' => 'kepsek.smpn2@bukittinggi.sch.id',
            '--school' => '10307512',
        ])
            ->expectsQuestion('Masukkan kata sandi (minimal 12 karakter)', $strongSecret)
            ->expectsQuestion('Konfirmasi kata sandi', $strongSecret)
            ->assertSuccessful();

        $user = User::query()->where('email', 'kepsek.smpn2@bukittinggi.sch.id')->first();
        $this->assertNotNull($user);
        $this->assertSame('PRINCIPAL', $user->role);
        $this->assertSame('10307512', $user->school_npsn);
        $this->assertSame('SMP NEGERI 2 BUKITTINGGI', $user->school_name);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'kepsek.smpn2@bukittinggi.sch.id',
            'password' => $strongSecret,
        ])->assertOk()->assertJsonPath('data.user.role', 'PRINCIPAL');
    }

    public function test_rejects_weak_password_under_twelve_characters(): void
    {
        $this->artisan('sahabat:create-user', [
            '--role' => 'ADMIN',
            '--name' => 'Admin Lemah',
            '--email' => 'weak@sahabat.id',
        ])
            ->expectsQuestion('Masukkan kata sandi (minimal 12 karakter)', 'short123456')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'weak@sahabat.id']);
    }

    public function test_rejects_existing_email_without_update_and_updates_when_flag_given(): void
    {
        $initialSecret = 'InitialPass!2026#Secure';
        $updatedSecret = 'UpdatedPass!2026#Secure';

        $user = new User;
        $user->name = 'Guru BK Lama';
        $user->email = 'bk.dup@bukittinggi.sch.id';
        $user->password = $initialSecret;
        $user->role = 'COUNSELOR';
        $user->status = 'ACTIVE';
        $user->school_npsn = '10307512';
        $user->school_name = 'SMP NEGERI 2 BUKITTINGGI';
        $user->save();

        $this->artisan('sahabat:create-user', [
            '--role' => 'COUNSELOR',
            '--name' => 'Guru BK Baru',
            '--email' => 'bk.dup@bukittinggi.sch.id',
            '--school' => '10307512',
        ])->assertFailed();

        $this->artisan('sahabat:create-user', [
            '--role' => 'PRINCIPAL',
            '--name' => 'Kepala Sekolah Baru',
            '--email' => 'bk.dup@bukittinggi.sch.id',
            '--school' => '10307512',
            '--update' => true,
        ])
            ->expectsQuestion('Masukkan kata sandi (minimal 12 karakter)', $updatedSecret)
            ->expectsQuestion('Konfirmasi kata sandi', $updatedSecret)
            ->assertSuccessful();

        $user->refresh();
        $this->assertSame('Kepala Sekolah Baru', $user->name);
        $this->assertSame('PRINCIPAL', $user->role);
        $this->assertTrue(Hash::check($updatedSecret, $user->password));
    }

    public function test_rejects_counselor_without_school_npsn_and_mismatched_confirmation(): void
    {
        $this->artisan('sahabat:create-user', [
            '--role' => 'COUNSELOR',
            '--name' => 'Guru Tanpa Sekolah',
            '--email' => 'noschool@bukittinggi.sch.id',
        ])
            ->expectsQuestion('NPSN sekolah (wajib untuk Guru BK / Kepala Sekolah)', '')
            ->assertFailed();

        $this->artisan('sahabat:create-user', [
            '--role' => 'ADMIN',
            '--name' => 'Admin Mismatch',
            '--email' => 'mismatch@sahabat.id',
        ])
            ->expectsQuestion('Masukkan kata sandi (minimal 12 karakter)', 'StrongPass!2026#One')
            ->expectsQuestion('Konfirmasi kata sandi', 'StrongPass!2026#Two')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'mismatch@sahabat.id']);
    }

    public function test_command_does_not_define_password_cli_option(): void
    {
        $command = $this->app->make(CreateUserCommand::class);
        $this->assertFalse($command->getDefinition()->hasOption('password'));
    }
}
