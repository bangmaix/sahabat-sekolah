<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicReportRateLimitTest extends TestCase
{
    use RefreshDatabase;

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
}
