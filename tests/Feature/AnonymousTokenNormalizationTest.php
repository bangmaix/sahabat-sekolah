<?php

namespace Tests\Feature;

use App\Helpers\AnonymousTokenHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnonymousTokenNormalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_space_and_hyphen_inputs_produce_identical_hashes(): void
    {
        $hyphenHash = AnonymousTokenHelper::hash('kucing-biru-melompat-pagi');
        $spaceHash = AnonymousTokenHelper::hash('kucing biru melompat pagi');
        $mixedHash = AnonymousTokenHelper::hash('  Kucing  Biru - Melompat   Pagi  ');

        $this->assertSame($hyphenHash, $spaceHash);
        $this->assertSame($hyphenHash, $mixedHash);
    }

    public function test_legacy_alphanumeric_and_existing_hyphen_tokens_remain_compatible(): void
    {
        $now = now();
        $schoolNpsn = '10307412';

        // Seed kasus dengan token lama 12-karakter alfanumerik (tersimpan pakai hash lama)
        $legacyToken = 'ABC987XYZ123';
        $legacyReportId = DB::table('reports')->insertGetId([
            'report_number' => 'RPT-LEGACY-01',
            'school_npsn' => $schoolNpsn,
            'reporter_role' => 'VICTIM',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Perundungan',
            'description' => 'Laporan token lama 12 karakter.',
            'submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('cases')->insert([
            'report_id' => $legacyReportId,
            'case_number' => 'SS-2026-990001',
            'school_npsn' => $schoolNpsn,
            'category' => 'Perundungan',
            'risk_level' => 'MEDIUM',
            'status' => 'PENDING_RESPONSE',
            'opened_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('anonymous_report_tokens')->insert([
            'report_id' => $legacyReportId,
            'token_hash' => hash('sha256', strtoupper($legacyToken)),
            'status' => true,
            'expires_at' => $now->copy()->addMonths(6),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Seed kasus dengan token 4-kata lama yang tersimpan sebelum pembaruan normalisasi
        $existingWordToken = 'kucing-biru-melompat-pagi';
        $wordReportId = DB::table('reports')->insertGetId([
            'report_number' => 'RPT-WORD-01',
            'school_npsn' => $schoolNpsn,
            'reporter_role' => 'WITNESS',
            'identity_mode' => 'ANONYMOUS',
            'category' => 'Intimidasi',
            'description' => 'Laporan token 4 kata lama.',
            'submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('cases')->insert([
            'report_id' => $wordReportId,
            'case_number' => 'SS-2026-990002',
            'school_npsn' => $schoolNpsn,
            'category' => 'Intimidasi',
            'risk_level' => 'MEDIUM',
            'status' => 'UNDER_VERIFICATION',
            'opened_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('anonymous_report_tokens')->insert([
            'report_id' => $wordReportId,
            'token_hash' => hash('sha256', strtoupper($existingWordToken)),
            'status' => true,
            'expires_at' => $now->copy()->addMonths(6),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Token lama alfanumerik harus tetap cocok
        $this->assertSame(hash('sha256', 'ABC987XYZ123'), AnonymousTokenHelper::hash('abc987xyz123'));
        $this->postJson('/api/v1/public/reports/track', [
            'tracking_code' => 'abc987xyz123',
        ])->assertOk()->assertJsonPath('data.case_number', 'SS-2026-990001');

        // Token 4 kata lama dapat dilacak dengan spasi maupun tanda hubung
        $this->postJson('/api/v1/public/reports/track', [
            'tracking_code' => 'kucing biru melompat pagi',
        ])->assertOk()->assertJsonPath('data.case_number', 'SS-2026-990002');

        $this->getJson('/api/v1/public/anonymous/kucing%20biru%20melompat%20pagi/messages')
            ->assertOk()
            ->assertJsonPath('data.case_number', 'SS-2026-990002');
    }
}
