<?php

namespace Tests\Feature;

use App\Helpers\NotificationHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NotificationTemplateTest extends TestCase
{
    use RefreshDatabase;

    private string $schoolNpsn = '10307412';

    private int $counselorId = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now();
        $this->counselorId = DB::table('users')->insertGetId([
            'name' => 'Guru BK Template',
            'email' => 'bk-template@school.test',
            'password' => Hash::make('password123'),
            'role' => 'COUNSELOR',
            'school_npsn' => $this->schoolNpsn,
            'school_name' => 'SMP Negeri Template Bukittinggi',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function seedCase(string $caseNumber, string $status = 'PENDING_RESPONSE'): int
    {
        $now = now();
        $reportId = DB::table('reports')->insertGetId([
            'report_number' => 'RPT-'.$caseNumber,
            'school_npsn' => $this->schoolNpsn,
            'reporter_role' => 'VICTIM',
            'identity_mode' => 'CONFIDENTIAL',
            'category' => 'Perundungan',
            'description' => 'Laporan uji template notifikasi Bahasa Indonesia.',
            'submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $caseId = DB::table('cases')->insertGetId([
            'report_id' => $reportId,
            'case_number' => $caseNumber,
            'school_npsn' => $this->schoolNpsn,
            'category' => 'Perundungan',
            'risk_level' => 'HIGH',
            'status' => $status,
            'opened_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('case_slas')->insert([
            'case_id' => $caseId,
            'status' => 'ON_TIME',
            'response_deadline' => $now->copy()->addHours(12),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return $caseId;
    }

    public function test_web_notifications_use_indonesian_templates_for_status_risk_parent_and_note(): void
    {
        $caseNumber = 'SS-2026-880001';
        $this->seedCase($caseNumber);

        $session = [
            'user_id' => $this->counselorId,
            'user_name' => 'Guru BK Template',
            'user_role' => 'COUNSELOR',
            'school_npsn' => $this->schoolNpsn,
        ];

        $this->withSession($session)->post(route('cases.status', $caseNumber), [
            'status' => 'UNDER_VERIFICATION',
            'reason' => 'Mulai verifikasi laporan.',
        ])->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'type' => 'STATUS_CHANGED',
            'case_number' => $caseNumber,
            'title' => 'Status kasus diperbarui',
            'message' => "Status kasus {$caseNumber} diperbarui menjadi Dalam Verifikasi.",
        ]);

        $this->withSession($session)->post(route('cases.risk', $caseNumber), [
            'category_score' => 22,
            'safety_score' => 20,
            'repetition_score' => 18,
            'impact_score' => 20,
            'reason' => 'Risiko eskalasi cepat.',
        ])->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'type' => 'RISK_ASSESSED',
            'case_number' => $caseNumber,
            'title' => 'Penilaian risiko tersimpan',
            'message' => "Kasus {$caseNumber} dinilai berisiko Kritis dengan skor 80.",
        ]);

        $this->withSession($session)->post(route('cases.parent-involvement', $caseNumber), [
            'parent_name' => 'Ibu Siti',
            'parent_contact' => '081200001111',
            'status' => 'CONTACTED',
            'reason' => 'Sudah dihubungi via telepon.',
        ])->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'type' => 'PARENT_INVOLVEMENT',
            'case_number' => $caseNumber,
            'title' => 'Pelibatan orang tua diperbarui',
            'message' => "Status pelibatan orang tua pada kasus {$caseNumber} diubah menjadi Dihubungi.",
        ]);

        $this->withSession($session)->post(route('cases.notes', $caseNumber), [
            'note_type' => 'FOLLOW_UP',
            'content' => 'Tindak lanjut pertemuan dengan orang tua besok pagi.',
        ])->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'type' => 'NOTE_ADDED',
            'case_number' => $caseNumber,
            'title' => 'Catatan kasus ditambahkan',
            'message' => "Catatan Tindak Lanjut baru ditambahkan pada kasus {$caseNumber}.",
        ]);
    }

    public function test_api_notifications_match_web_indonesian_templates(): void
    {
        $caseNumber = 'SS-2026-880002';
        $this->seedCase($caseNumber);

        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'bk-template@school.test',
            'password' => 'password123',
        ])->json('data.token');

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/cases/{$caseNumber}/actions", [
                'status' => 'UNDER_VERIFICATION',
                'reason' => 'Verifikasi via mobile.',
                'note_type' => 'COUNSELING',
                'note_content' => 'Catatan konseling awal via aplikasi.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'type' => 'STATUS_CHANGED',
            'case_number' => $caseNumber,
            'title' => 'Status kasus diperbarui',
            'message' => "Status kasus {$caseNumber} diperbarui menjadi Dalam Verifikasi.",
        ]);

        $this->assertDatabaseHas('notifications', [
            'type' => 'NOTE_ADDED',
            'case_number' => $caseNumber,
            'title' => 'Catatan kasus ditambahkan',
            'message' => "Catatan Konseling baru ditambahkan pada kasus {$caseNumber}.",
        ]);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/cases/{$caseNumber}/notes", [
                'note_type' => 'PARENT_COMMUNICATION',
                'content' => 'Komunikasi langsung dengan orang tua pelapor.',
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('notifications', [
            'type' => 'NOTE_ADDED',
            'case_number' => $caseNumber,
            'title' => 'Catatan kasus ditambahkan',
            'message' => "Catatan Komunikasi Orang Tua baru ditambahkan pada kasus {$caseNumber}.",
        ]);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/cases/{$caseNumber}/risk", [
                'category_score' => 25,
                'safety_score' => 25,
                'repetition_score' => 15,
                'impact_score' => 15,
                'reason' => 'Nilai kritis via mobile.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'type' => 'RISK_ASSESSED',
            'case_number' => $caseNumber,
            'title' => 'Penilaian risiko tersimpan',
            'message' => "Kasus {$caseNumber} dinilai berisiko Kritis dengan skor 80.",
        ]);

        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson("/api/v1/cases/{$caseNumber}/parent-involvement", [
                'parent_name' => 'Pak Ahmad',
                'parent_contact' => '081300002222',
                'status' => 'COMPLETED',
            ])
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'type' => 'PARENT_INVOLVEMENT',
            'case_number' => $caseNumber,
            'title' => 'Pelibatan orang tua diperbarui',
            'message' => "Status pelibatan orang tua pada kasus {$caseNumber} diubah menjadi Selesai.",
        ]);
    }

    public function test_sla_scan_escalation_notification_uses_indonesian_template(): void
    {
        $caseNumber = 'SS-2026-880003';
        $caseId = $this->seedCase($caseNumber, 'PENDING_RESPONSE');

        DB::table('case_slas')->where('case_id', $caseId)->update([
            'status' => 'ON_TIME',
            'response_deadline' => now()->subHours(2),
        ]);

        $this->artisan('sahabat:sla-scan')->assertExitCode(0);

        $expected = NotificationHelper::slaEscalation($caseNumber);
        $this->assertDatabaseHas('notifications', [
            'type' => 'SLA_ESCALATION',
            'case_number' => $caseNumber,
            'recipient_name' => 'Kepala Sekolah',
            'title' => $expected['title'],
            'message' => $expected['message'],
        ]);
    }
}
