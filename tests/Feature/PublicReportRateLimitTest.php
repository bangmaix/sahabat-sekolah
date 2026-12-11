<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicReportRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            '*/v1/data-sekolah*' => Http::response([
                'data' => [
                    ['npsn' => '10307412', 'nama_sekolah' => 'SMP Negeri Uji Bukittinggi'],
                ],
            ], 200),
        ]);
    }

    public function test_track_report_throttles_eleventh_request_per_minute_per_ip_with_retry_after(): void
    {
        $this->assertSame(10, config('app.public_report_rate_limit'));

        for ($i = 1; $i <= 10; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.1'])
                ->postJson('/api/v1/public/reports/track', [
                    'tracking_code' => 'SS-2026-000999',
                ]);

            $this->assertNotSame(429, $response->getStatusCode(), "Request #{$i} should not be throttled.");
        }

        $throttled = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.1'])
            ->postJson('/api/v1/public/reports/track', [
                'tracking_code' => 'SS-2026-000999',
            ]);

        $throttled->assertStatus(429);
        $throttled->assertHeader('Retry-After');
        $throttled->assertJsonPath('success', false);

        // IP berbeda tetap mendapat kuota sendiri
        $otherIp = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.2'])
            ->postJson('/api/v1/public/reports/track', [
                'tracking_code' => 'SS-2026-000999',
            ]);
        $this->assertNotSame(429, $otherIp->getStatusCode());
    }

    public function test_create_report_throttles_eleventh_request_with_retry_after(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.3'])
                ->postJson('/api/v1/public/reports', [
                    'school_npsn' => '10307412',
                    'reporter_role' => 'STUDENT',
                    'identity_mode' => 'ANONYMOUS',
                    'category' => 'Cyberbullying',
                    'subcategory' => 'Ancaman digital',
                    'description' => "Laporan uji rate limit #{$i}.",
                ]);

            $response->assertStatus(201);
        }

        $throttled = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.3'])
            ->postJson('/api/v1/public/reports', [
                'school_npsn' => '10307412',
                'reporter_role' => 'STUDENT',
                'identity_mode' => 'ANONYMOUS',
                'category' => 'Cyberbullying',
                'subcategory' => 'Ancaman digital',
                'description' => 'Laporan uji rate limit ke-11 harus ditolak.',
            ]);

        $throttled->assertStatus(429);
        $throttled->assertHeader('Retry-After');
        $throttled->assertJsonPath('success', false);
    }

    public function test_public_report_rate_limiter_respects_configured_limit(): void
    {
        config()->set('app.public_report_rate_limit', 2);

        for ($i = 1; $i <= 2; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.4'])
                ->postJson('/api/v1/public/reports/track', [
                    'tracking_code' => 'SS-2026-000999',
                ])
                ->assertStatus(404);
        }

        $throttled = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.4'])
            ->postJson('/api/v1/public/reports/track', [
                'tracking_code' => 'SS-2026-000999',
            ]);

        $throttled->assertStatus(429);
        $throttled->assertHeader('Retry-After');
    }

    public function test_report_and_track_use_separate_rate_limit_buckets_for_same_ip(): void
    {
        $ip = '10.20.30.5';

        for ($i = 1; $i <= 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->postJson('/api/v1/public/reports/track', [
                    'tracking_code' => 'SS-2026-000999',
                ])
                ->assertStatus(404);
        }

        // Permintaan ke-11 pada /track kena 429, namun /reports pada IP sama harus tetap punya kuota sendiri.
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/api/v1/public/reports/track', [
                'tracking_code' => 'SS-2026-000999',
            ])
            ->assertStatus(429);

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/api/v1/public/reports', [
                'school_npsn' => '10307412',
                'reporter_role' => 'STUDENT',
                'identity_mode' => 'ANONYMOUS',
                'category' => 'Cyberbullying',
                'subcategory' => 'Ancaman digital',
                'description' => 'Bucket report terpisah dari bucket track.',
            ])
            ->assertStatus(201);
    }

    public function test_trusted_proxies_resolves_real_client_ip_for_rate_limiter(): void
    {
        config()->set('app.public_report_rate_limit', 2);
        config()->set('trustedproxy.proxies', '127.0.0.1');

        for ($i = 1; $i <= 2; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
                ->withHeaders(['X-Forwarded-For' => '203.0.113.10'])
                ->postJson('/api/v1/public/reports/track', [
                    'tracking_code' => 'SS-2026-000999',
                ])
                ->assertStatus(404);
        }

        // Permintaan ke-3 dari IP klien 203.0.113.10 lewat proxy 127.0.0.1 harus diblokir 429
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.10'])
            ->postJson('/api/v1/public/reports/track', [
                'tracking_code' => 'SS-2026-000999',
            ])
            ->assertStatus(429)
            ->assertHeader('Retry-After');

        // IP klien lain lewat proxy yang sama (127.0.0.1) tetap memiliki bucket tersendiri
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.11'])
            ->postJson('/api/v1/public/reports/track', [
                'tracking_code' => 'SS-2026-000999',
            ])
            ->assertStatus(404);
    }
}
