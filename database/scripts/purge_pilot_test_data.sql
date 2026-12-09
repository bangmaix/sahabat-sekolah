-- =============================================================================
-- **PERINGATAN KERAS: SKRIP INI HANYA UNTUK BASIS DATA LOKAL / DEV.**
-- **JANGAN PERNAH DIJALANKAN PADA BASIS DATA PRODUKSI!**
-- =============================================================================
-- Tujuan:
--   Mengosongkan data uji persiapan pilot pada lingkungan LOKAL/DEV:
--   - Kasus eksplisit SS-2026-000020 s.d. SS-2026-000027 + fixture 990098/990099
--   - Catatan, SLA, lampiran/histori kasus, token/pesan anonim, notifikasi terkait
--   - Prestasi uji (created_by akun uji eksplisit ATAU judul berawalan '[E2E]')
--   TANPA menyentuh tabel master sekolah, kategori, SLA config, periode, RBAC,
--   maupun tabel pengguna.
--
-- PENTING — Berkas di Penyimpanan Objek / Disk TIDAK Ikut Terhapus:
--   Menghapus baris SQL di `case_evidences`, `case_resolution_documents`, atau
--   `student_achievements` TIDAK menghapus berkas fisiknya pada storage lokal
--   (`storage/app/private/...`) maupun object storage (S3/MinIO).
--   Sebelum menjalankan COMMIT, cetak daftar path berkas dari query pratinjau
--   di bawah lalu bersihkan manual berkasnya:
--   - Contoh penyimpanan lokal:
--       Remove-Item "storage\app\private\<file_path>"      # PowerShell
--       rm -f storage/app/private/<file_path>              # Linux/macOS
--   - Contoh MinIO / S3 (memakai MinIO Client `mc` atau AWS CLI):
--       mc rm <ALIAS>/<BUCKET>/<PREFIX_PRIVATE>/<file_path>
--       aws --endpoint-url <ENDPOINT> s3 rm s3://<BUCKET>/<PREFIX_PRIVATE>/<file_path>
--
-- Cara pakai aman (Dry-Run default):
--   1. Jalankan apa adanya: transaksi diakhiri ROLLBACK dan menampilkan daftar
--      lengkap nomor/baris yang akan terhapus.
--   2. Hanya setelah seluruh daftar terverifikasi aman di DB lokal/dev, ubah
--      ROLLBACK; di akhir berkas menjadi COMMIT; lalu jalankan:
--        psql -h 127.0.0.1 -p 5433 -U <USER> -d <DB_LOKAL> -f database/scripts/purge_pilot_test_data.sql
-- =============================================================================

BEGIN;

-- -----------------------------------------------------------------------------
-- 1. SATU TEMPAT KONFIGURASI TARGET & KRITERIA PENJAGA
-- -----------------------------------------------------------------------------
CREATE TEMP TABLE _cleanup_config ON COMMIT DROP AS
SELECT
    ARRAY[
        'SS-2026-000020',
        'SS-2026-000021',
        'SS-2026-000022',
        'SS-2026-000023',
        'SS-2026-000024',
        'SS-2026-000025',
        'SS-2026-000026',
        'SS-2026-000027',
        'SS-2026-990098',
        'SS-2026-990099'
    ]::TEXT[] AS target_case_numbers,
    ARRAY[
        'RPT-E3B-ACTIVE',
        'RPT-E3B-EXPIRED'
    ]::TEXT[] AS target_report_numbers,
    -- Isi ID akun uji secara eksplisit bila ingin menghapus prestasi buatannya (mis. ARRAY[5, 6]::BIGINT[]).
    -- Biarkan ARRAY[]::BIGINT[] bila hanya mengandalkan penanda awalan '[E2E]'.
    ARRAY[]::BIGINT[] AS test_creator_user_ids,
    '[E2E]%'::TEXT AS achievement_name_prefix,
    -- Kriteria kasus non-target yang diizinkan tetap ada di DB lokal/dev (ubah di sini saja).
    -- Jika ada kasus DI LUAR target_case_numbers yang TIDAK cocok regex ini (mis. data nyata),
    -- blok penjaga di bawah akan membatalkan seluruh skrip via RAISE EXCEPTION.
    '^SS-2026-0000(0[1-9]|1[0-9])$'::TEXT AS allowed_non_target_case_regex;

-- -----------------------------------------------------------------------------
-- 2. PENJAGA KEAMANAN (BATALKAN BILA ADA KASUS NYATA DI LUAR TARGET)
-- -----------------------------------------------------------------------------
DO $$
DECLARE
    v_target_cases TEXT[];
    v_allowed_regex TEXT;
    v_unexpected_count INTEGER;
    v_unexpected_sample TEXT;
BEGIN
    SELECT target_case_numbers, allowed_non_target_case_regex
      INTO v_target_cases, v_allowed_regex
      FROM _cleanup_config;

    SELECT COUNT(*), STRING_AGG(case_number, ', ')
      INTO v_unexpected_count, v_unexpected_sample
      FROM cases
     WHERE NOT (case_number = ANY(v_target_cases))
       AND case_number !~ v_allowed_regex;

    IF v_unexpected_count > 0 THEN
        RAISE EXCEPTION
            'DIBATALKAN: Ditemukan % kasus di luar daftar target dan di luar kriteria allowed_non_target_case_regex (contoh: %). Pastikan skrip hanya dijalankan pada DB lokal/dev.',
            v_unexpected_count, v_unexpected_sample;
    END IF;
END $$;

-- -----------------------------------------------------------------------------
-- 3. KUMPULKAN TARGET EKSPLISIT
-- -----------------------------------------------------------------------------
CREATE TEMP TABLE _target_cases ON COMMIT DROP AS
SELECT c.id, c.report_id, c.case_number, c.status, c.opened_at
FROM cases c
CROSS JOIN _cleanup_config cfg
WHERE c.case_number = ANY(cfg.target_case_numbers);

CREATE TEMP TABLE _target_reports ON COMMIT DROP AS
SELECT DISTINCT r.id, r.report_number
FROM reports r
CROSS JOIN _cleanup_config cfg
WHERE r.id IN (SELECT report_id FROM _target_cases WHERE report_id IS NOT NULL)
   OR r.report_number = ANY(cfg.target_report_numbers)
   OR r.report_number = ANY(cfg.target_case_numbers);

CREATE TEMP TABLE _target_achievements ON COMMIT DROP AS
SELECT sa.id, sa.nisn, sa.student_name, sa.achievement_name, sa.created_by, sa.certificate_path
FROM student_achievements sa
CROSS JOIN _cleanup_config cfg
WHERE sa.created_by = ANY(cfg.test_creator_user_ids)
   OR sa.achievement_name LIKE cfg.achievement_name_prefix;

-- -----------------------------------------------------------------------------
-- 4. PRATINJAU LENGKAP SEMUA BARIS YANG AKAN DIHAPUS
-- -----------------------------------------------------------------------------
SELECT id AS case_id, case_number, status, opened_at
FROM _target_cases
ORDER BY case_number;

SELECT id AS report_id, report_number
FROM _target_reports
ORDER BY report_number;

SELECT n.id AS notification_id, n.case_number, n.type, n.title
FROM notifications n
WHERE n.case_number IN (SELECT case_number FROM _target_cases)
ORDER BY n.id;

SELECT cn.id AS note_id, tc.case_number, cn.note_type, LEFT(cn.content, 80) AS content_preview
FROM case_notes cn
JOIN _target_cases tc ON tc.id = cn.case_id
ORDER BY cn.id;

SELECT id AS achievement_id, nisn, student_name, achievement_name, created_by, certificate_path
FROM _target_achievements
ORDER BY id;

-- Daftar path berkas fisik yang perlu dibersihkan manual dari storage/object storage:
SELECT 'evidence' AS kind, tc.case_number, ce.file_path
FROM case_evidences ce
JOIN _target_cases tc ON tc.id = ce.case_id
UNION ALL
SELECT 'resolution_doc' AS kind, tc.case_number, crd.file_path
FROM case_resolution_documents crd
JOIN _target_cases tc ON tc.id = crd.case_id
UNION ALL
SELECT 'certificate' AS kind, CAST(ta.id AS TEXT) AS case_number, ta.certificate_path AS file_path
FROM _target_achievements ta
WHERE ta.certificate_path IS NOT NULL;

-- -----------------------------------------------------------------------------
-- 5. EKSEKUSI PENGHAPUSAN DATA UJI (MASTER SEKOLAH/KATEGORI/USER TETAP UTUH)
-- -----------------------------------------------------------------------------
DELETE FROM case_slas                 WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_status_histories     WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_actions              WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_evidences            WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_resolution_documents WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_risk_assessments     WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_risk_histories       WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_notes                WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_escalations          WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_participants         WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_parent_involvements  WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_reminders            WHERE case_id IN (SELECT id FROM _target_cases);
DELETE FROM case_access_logs          WHERE case_id IN (SELECT id FROM _target_cases);

DELETE FROM notifications
WHERE case_number IN (SELECT case_number FROM _target_cases);

DELETE FROM anonymous_report_tokens WHERE report_id IN (SELECT id FROM _target_reports);
DELETE FROM anonymous_messages      WHERE report_id IN (SELECT id FROM _target_reports);
DELETE FROM reporter_identities     WHERE report_id IN (SELECT id FROM _target_reports);

DELETE FROM cases                WHERE id IN (SELECT id FROM _target_cases);
DELETE FROM reports              WHERE id IN (SELECT id FROM _target_reports);
DELETE FROM student_achievements WHERE id IN (SELECT id FROM _target_achievements);

-- OPSIONAL (default dimatikan agar jejak audit tidak hilang tanpa sengaja):
-- DELETE FROM audit_logs
-- WHERE resource_type = 'CASE'
--   AND resource_id IN (SELECT case_number FROM _target_cases);

-- Default aman: batalkan transaksi (dry-run).
-- Ganti menjadi COMMIT; hanya pada DB lokal/dev setelah pratinjau diverifikasi.
ROLLBACK;
