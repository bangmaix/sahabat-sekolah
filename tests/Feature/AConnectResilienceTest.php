<?php

namespace Tests\Feature;

use App\Helpers\AConnect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AConnectResilienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget(AConnect::SCHOOLS_CACHE_KEY);
        Cache::forget(AConnect::SCHOOLS_STALE_CACHE_KEY);
        Cache::forget(AConnect::SCHOOLS_MAP_CACHE_KEY);
    }

    public function test_public_schools_and_reports_return_503_with_retry_after_when_aconnect_down_and_cache_empty(): void
    {
        Http::fake([
            '*/v1/data-sekolah*' => Http::response(['message' => 'Server Error'], 500),
        ]);

        $schoolsRes = $this->getJson('/api/v1/public/schools');
        $schoolsRes->assertStatus(503);
        $schoolsRes->assertHeader('Retry-After');
        $schoolsRes->assertJsonPath('success', false);
        $this->assertNotEmpty($schoolsRes->json('message'));

        $reportRes = $this->postJson('/api/v1/public/reports', [
            'school_npsn' => '10307512',
            'reporter_role' => 'VICTIM',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Cyberbullying',
            'subcategory' => 'Ancaman digital',
            'description' => 'Laporan uji saat AConnect error 500 dan cache masih kosong.',
        ]);
        $reportRes->assertStatus(503);
        $reportRes->assertHeader('Retry-After');
        $reportRes->assertJsonPath('success', false);

        $webCreate = $this->get('/reports/create');
        $webCreate->assertStatus(503);
        $webCreate->assertHeader('Retry-After');

        $webStore = $this->post('/reports', [
            'school_npsn' => '10307512',
            'reporter_role' => 'VICTIM',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Cyberbullying',
            'subcategory' => 'Ancaman digital',
            'description' => 'Laporan web uji saat AConnect error 500 dan cache kosong.',
        ]);
        $webStore->assertStatus(503);
        $webStore->assertHeader('Retry-After');
    }

    public function test_public_endpoints_return_503_when_aconnect_times_out_with_cold_cache(): void
    {
        Http::fake([
            '*/v1/data-sekolah*' => fn () => throw new ConnectionException('Connection timed out after 5000 ms'),
        ]);

        $this->getJson('/api/v1/public/schools')
            ->assertStatus(503)
            ->assertHeader('Retry-After');

        $this->postJson('/api/v1/public/reports', [
            'school_npsn' => '10307512',
            'reporter_role' => 'WITNESS',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Cyberbullying',
            'subcategory' => 'Ancaman digital',
            'description' => 'Laporan uji saat AConnect timeout dengan cache kosong.',
        ])->assertStatus(503)->assertHeader('Retry-After');
    }

    public function test_public_endpoints_return_503_when_aconnect_returns_empty_with_cold_cache(): void
    {
        Http::fake([
            '*/v1/data-sekolah*' => Http::response(['data' => []], 200),
        ]);

        $this->getJson('/api/v1/public/schools')
            ->assertStatus(503)
            ->assertHeader('Retry-After');

        $this->postJson('/api/v1/public/reports', [
            'school_npsn' => '10307512',
            'reporter_role' => 'WITNESS',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Cyberbullying',
            'subcategory' => 'Ancaman digital',
            'description' => 'Laporan uji saat AConnect mengembalikan daftar kosong.',
        ])->assertStatus(503)->assertHeader('Retry-After');
    }

    public function test_stale_while_error_preserves_last_good_school_list_when_refresh_fails_or_returns_empty(): void
    {
        $schools = [
            ['npsn' => '10307512', 'nama_sekolah' => 'SMP NEGERI 2 BUKITTINGGI'],
            ['npsn' => '10307412', 'nama_sekolah' => 'SMP NEGERI 1 BUKITTINGGI'],
        ];

        Http::fakeSequence('*/v1/data-sekolah*')
            ->push(['data' => $schools], 200)
            ->whenEmpty(Http::response(['data' => []], 200));

        // 1. Pemanasan cache berhasil
        $this->getJson('/api/v1/public/schools')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // 2. Cache jangka pendek kedaluwarsa, lalu AConnect mengembalikan data kosong -> stale tetap dipakai
        Cache::forget(AConnect::SCHOOLS_CACHE_KEY);
        Cache::forget(AConnect::SCHOOLS_MAP_CACHE_KEY);

        $this->getJson('/api/v1/public/schools')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // 3. Pengiriman laporan ke sekolah yang dikenal dari cache stale tetap berhasil (201)
        $knownReport = $this->postJson('/api/v1/public/reports', [
            'school_npsn' => '10307512',
            'reporter_role' => 'VICTIM',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Cyberbullying',
            'subcategory' => 'Ancaman digital',
            'description' => 'Laporan tetap masuk saat AConnect gagal karena sekolah ada di cache stale.',
        ]);
        $knownReport->assertStatus(201);

        // 4. NPSN tidak dikenal saat AConnect gagal tetap mengembalikan 503 (bukan 500)
        $unknownWhileDown = $this->postJson('/api/v1/public/reports', [
            'school_npsn' => '99990000',
            'reporter_role' => 'VICTIM',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Cyberbullying',
            'subcategory' => 'Ancaman digital',
            'description' => 'Laporan dengan NPSN yang belum ada di cache saat AConnect gagal.',
        ]);
        $unknownWhileDown->assertStatus(503)->assertHeader('Retry-After');
    }

    public function test_stale_while_error_serves_cached_schools_and_reports_when_aconnect_throws_timeout(): void
    {
        $schools = [
            ['npsn' => '10307512', 'nama_sekolah' => 'SMP NEGERI 2 BUKITTINGGI'],
        ];

        $calls = 0;
        Http::fake([
            '*/v1/data-sekolah*' => function () use (&$calls, $schools) {
                $calls++;
                if ($calls === 1) {
                    return Http::response(['data' => $schools], 200);
                }

                throw new ConnectionException('Connection timed out after 5000 ms');
            },
        ]);

        $this->getJson('/api/v1/public/schools')->assertOk()->assertJsonCount(1, 'data');

        Cache::forget(AConnect::SCHOOLS_CACHE_KEY);
        Cache::forget(AConnect::SCHOOLS_MAP_CACHE_KEY);

        $this->getJson('/api/v1/public/schools')->assertOk()->assertJsonCount(1, 'data');

        $this->postJson('/api/v1/public/reports', [
            'school_npsn' => '10307512',
            'reporter_role' => 'VICTIM',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Cyberbullying',
            'subcategory' => 'Ancaman digital',
            'description' => 'Laporan tetap masuk saat AConnect timeout karena ada di cache stale.',
        ])->assertStatus(201);
    }

    public function test_unregistered_school_returns_422_when_aconnect_responds_authoritatively(): void
    {
        Http::fake([
            '*/v1/data-sekolah*' => Http::response([
                'data' => [
                    ['npsn' => '10307512', 'nama_sekolah' => 'SMP NEGERI 2 BUKITTINGGI'],
                ],
            ], 200),
        ]);

        $this->postJson('/api/v1/public/reports', [
            'school_npsn' => '00000000',
            'reporter_role' => 'WITNESS',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Cyberbullying',
            'subcategory' => 'Ancaman digital',
            'description' => 'Laporan uji ke NPSN yang tidak terdaftar di daftar resmi AConnect.',
        ])->assertStatus(422)->assertJsonValidationErrors(['school_npsn']);
    }

    public function test_web_report_notification_routing_survives_aconnect_outage_via_stale_cache(): void
    {
        $now = now();
        DB::table('users')->insert([
            'name' => 'Admin Kota Fallback',
            'email' => 'admin-kota@example.test',
            'password' => Hash::make('SandiKuat#2026!Aman'),
            'role' => 'ADMIN',
            'school_npsn' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Http::fakeSequence('*/v1/data-sekolah*')
            ->push([
                'data' => [
                    ['npsn' => '10307512', 'nama_sekolah' => 'SMP NEGERI 2 BUKITTINGGI'],
                ],
            ], 200)
            ->push(['message' => 'Slow upstream timeout'], 504);

        $this->artisan('sahabat:warm-schools-cache')->assertSuccessful();

        Cache::forget(AConnect::SCHOOLS_CACHE_KEY);
        Cache::forget(AConnect::SCHOOLS_MAP_CACHE_KEY);

        $response = $this->post('/reports', [
            'school_npsn' => '10307512',
            'reporter_role' => 'WITNESS',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Cyberbullying',
            'subcategory' => 'Ancaman digital',
            'description' => 'Laporan web ke sekolah tanpa Guru BK lokal saat AConnect error 504.',
        ]);

        $response->assertRedirect(route('reports.receipt'));
        $this->assertDatabaseHas('reports', ['school_npsn' => '10307512']);
    }

    public function test_warm_schools_cache_command_handles_success_and_failure(): void
    {
        Http::fakeSequence('*/v1/data-sekolah*')
            ->push([
                'data' => [
                    ['npsn' => '10307512', 'nama_sekolah' => 'SMP NEGERI 2 BUKITTINGGI'],
                ],
            ], 200)
            ->push(['data' => []], 503);

        $this->artisan('sahabat:warm-schools-cache')->assertExitCode(0);
        $this->assertNotEmpty(Cache::get(AConnect::SCHOOLS_STALE_CACHE_KEY));

        Cache::forget(AConnect::SCHOOLS_CACHE_KEY);

        $this->artisan('sahabat:warm-schools-cache')->assertExitCode(1);
        $this->assertNotEmpty(Cache::get(AConnect::SCHOOLS_STALE_CACHE_KEY));
    }
}
