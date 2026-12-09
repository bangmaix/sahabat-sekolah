-- =============================================================================
-- Sahabat Sekolah — Pembersihan Data Uji Persiapan Pilot (PostgreSQL)
-- =============================================================================
-- Tujuan:
--   Menghapus data uji (kasus SS-2026-000020 dan seterusnya, fixture 990098/990099,
--   laporan terkait, catatan, lampiran, token/pesan anonim, notifikasi uji, dan
--   prestasi uji) TANPA menyentuh tabel master sekolah, kategori, periode
--   akademik, konfigurasi SLA, RBAC, maupun pengguna.
--
-- Tabel master yang TIDAK disentuh:
--   schools (bila ada), bullying_categories, bullying_subcategories,
--   achievement_categories, academic_periods, sla_configurations,
--   roles, permissions, role_permissions, users.
--
-- Cara pakai aman (Dry-Run terlebih dahulu):
--   1. Jalankan apa adanya: transaksi diakhiri ROLLBACK sehingga tidak ada data
--      yang terhapus permanen sambil menampilkan jumlah target baris.
--   2. Jika jumlah target sudah sesuai, ubah ROLLBACK; di akhir menjadi COMMIT;
--      lalu jalankan ulang dengan:
--        psql -h <HOST> -p <PORT> -U <USER> -d <DB_NAME> -f database/scripts/purge_pilot_test_data.sql
-- =============================================================================

BEGIN;

CREATE TEMP TABLE _target_cases ON COMMIT DROP AS
SELECT id, report_id, case_number
FROM cases
WHERE (
    case_number ~ '^SS-[0-9]{4}-[0-9]{6}$'
    AND CAST(RIGHT(case_number, 6) AS INTEGER) >= 20
)
OR case_number IN ('SS-2026-990098', 'SS-2026-990099');

CREATE TEMP TABLE _target_reports ON COMMIT DROP AS
SELECT DISTINCT id, report_number
FROM reports
WHERE id IN (SELECT report_id FROM _target_cases WHERE report_id IS NOT NULL)
   OR report_number IN ('RPT-E3B-ACTIVE', 'RPT-E3B-EXPIRED')
   OR (
       report_number ~ '^SS-[0-9]{4}-[0-9]{6}$'
       AND CAST(RIGHT(report_number, 6) AS INTEGER) >= 20
   );

CREATE TEMP TABLE _target_achievements ON COMMIT DROP AS
SELECT id, nisn, student_name, achievement_name
FROM student_achievements
WHERE student_name ILIKE '%E2E%'
   OR achievement_name ILIKE '%E2E%'
   OR achievement_name ILIKE '%Uji%'
   OR nisn LIKE '0099%';

-- Pratinjau target yang akan dihapus
SELECT
    (SELECT COUNT(*) FROM _target_cases) AS jumlah_kasus_uji,
    (SELECT COUNT(*) FROM _target_reports) AS jumlah_laporan_uji,
    (SELECT COUNT(*) FROM case_notes WHERE case_id IN (SELECT id FROM _target_cases)) AS jumlah_catatan_uji,
    (SELECT COUNT(*) FROM notifications WHERE case_number IN (SELECT case_number FROM _target_cases)) AS jumlah_notifikasi_uji,
    (SELECT COUNT(*) FROM _target_achievements) AS jumlah_prestasi_uji;

-- 1. Hapus tabel turunan kasus
DELETE FROM case_slas                WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_status_histories    WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_actions             WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_evidences           WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_resolution_documents WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_risk_assessments    WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_risk_histories      WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_notes               WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_escalations         WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_participants        WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_parent_involvements WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_reminders           WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_access_logs         WHERE case_id IN (SELECT id FROM _target_cases);

-- 2. Hapus notifikasi dan audit log terkait kasus uji
DELETE FROM notifications
WHERE case_number IN (SELECT case_number FROM _target_cases);

DELETE FROM audit_logs
WHERE resource_type = 'CASE'
  AND resource_id IN (SELECT case_number FROM _target_cases);

-- 3. Hapus tabel turunan laporan anonim/terbuka
DELETE FROM anonymous_report_tokens WHERE report_id IN (SELECT id FROM _target_reports);
DELETE FROM anonymous_messages      WHERE report_id IN (SELECT id FROM _target_reports);
DELETE FROM reporter_identities     WHERE report_id IN (SELECT id FROM _target_reports);

-- 4. Hapus kasus, laporan, dan prestasi uji
DELETE FROM cases                WHERE id IN (SELECT id FROM _target_cases);
DELETE FROM reports              WHERE id IN (SELECT id FROM _target_reports);
DELETE FROM student_achievements WHERE id IN (SELECT id FROM _target_achievements);

-- Default aman: batalkan transaksi (dry-run).
-- Ganti menjadi COMMIT; hanya setelah pratinjau terverifikasi.
ROLLBACK;
