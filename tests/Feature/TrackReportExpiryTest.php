<?php

namespace Tests\Feature;

use App\Helpers\AnonymousTokenHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TrackReportExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_track_report_and_anonymous_messages_reject_expired_token_with_404_message(): void
    {
        $now = now();
        $token = 'merpati-tenang-bersinar-fajar';

        $reportId = DB::table('reports')->insertGetId([
            'report_number' => 'RPT-EXP-01',
            'school_npsn' => '10307412',
            'reporter_role' => 'VICTIM',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Perundungan',
            'description' => 'Laporan uji token anonim kedaluwarsa.',
            'submitted_at' => $now->copy()->subMonths(7),
            'created_at' => $now->copy()->subMonths(7),
            'updated_at' => $now->copy()->subMonths(7),
        ]);

        DB::table('cases')->insert([
            'report_id' => $reportId,
            'case_number' => 'SS-2026-990010',
            'school_npsn' => '10307412',
            'category' => 'Perundungan',
            'risk_level' => 'LOW',
            'status' => 'PENDING_RESPONSE',
            'opened_at' => $now->copy()->subMonths(7),
            'created_at' => $now->copy()->subMonths(7),
            'updated_at' => $now->copy()->subMonths(7),
        ]);

        DB::table('anonymous_report_tokens')->insert([
            'report_id' => $reportId,
            'token_hash' => AnonymousTokenHelper::hash($token),
            'status' => true,
            'expires_at' => $now->copy()->subMinute(),
            'created_at' => $now->copy()->subMonths(7),
            'updated_at' => $now->copy()->subMonths(7),
        ]);

        $expectedMsg = 'Masa berlaku token anonim (6 bulan) telah berakhir. Silakan hubungi pihak sekolah atau buat laporan baru bila masih membutuhkan pendampingan.';

        $this->postJson('/api/v1/public/reports/track', [
            'tracking_code' => $token,
        ])
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', $expectedMsg);

        $this->getJson("/api/v1/public/anonymous/{$token}/messages")
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', $expectedMsg);

        $this->postJson("/api/v1/public/anonymous/{$token}/messages", [
            'message' => 'Halo masih ada tindak lanjut?',
        ])
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', $expectedMsg);
    }

    public function test_track_report_allows_unexpired_token(): void
    {
        $now = now();
        $token = 'elang-cerah-terbang-pagi';

        $reportId = DB::table('reports')->insertGetId([
            'report_number' => 'RPT-ACT-01',
            'school_npsn' => '10307412',
            'reporter_role' => 'VICTIM',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Perundungan',
            'description' => 'Laporan uji token anonim aktif.',
            'submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('cases')->insert([
            'report_id' => $reportId,
            'case_number' => 'SS-2026-990011',
            'school_npsn' => '10307412',
            'category' => 'Perundungan',
            'risk_level' => 'LOW',
            'status' => 'PENDING_RESPONSE',
            'opened_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('anonymous_report_tokens')->insert([
            'report_id' => $reportId,
            'token_hash' => AnonymousTokenHelper::hash($token),
            'status' => true,
            'expires_at' => $now->copy()->addMonths(6),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->postJson('/api/v1/public/reports/track', [
            'tracking_code' => $token,
        ])
            ->assertOk()
            ->assertJsonPath('data.case_number', 'SS-2026-990011');
    }
}
