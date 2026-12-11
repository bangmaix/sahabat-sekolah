<?php

namespace App\Helpers;

class NotificationHelper
{
    public static function caseStatusLabel(string $status): string
    {
        return match (strtoupper(trim($status))) {
            'PENDING_RESPONSE' => 'Menunggu Respons',
            'UNDER_VERIFICATION' => 'Dalam Verifikasi',
            'WAITING_REPORTER_INFO' => 'Menunggu Info Pelapor',
            'IN_HANDLING' => 'Dalam Penanganan',
            'RESOLVED' => 'Selesai',
            'CLOSED' => 'Ditutup',
            default => str_replace('_', ' ', $status),
        };
    }

    public static function riskLevelLabel(string $riskLevel): string
    {
        return match (strtoupper(trim($riskLevel))) {
            'LOW' => 'Rendah',
            'MEDIUM' => 'Sedang',
            'HIGH' => 'Tinggi',
            'CRITICAL' => 'Kritis',
            default => $riskLevel,
        };
    }

    public static function parentInvolvementStatusLabel(string $status): string
    {
        return match (strtoupper(trim($status))) {
            'NOT_REQUIRED' => 'Tidak Perlu',
            'PENDING' => 'Menunggu',
            'APPROVED' => 'Disetujui',
            'CONTACTED' => 'Dihubungi',
            'COMPLETED' => 'Selesai',
            default => str_replace('_', ' ', $status),
        };
    }

    public static function noteTypeLabel(string $noteType): string
    {
        return match (strtoupper(trim($noteType))) {
            'INTERNAL' => 'Internal',
            'PARENT_COMMUNICATION' => 'Komunikasi Orang Tua',
            'MEDIATION' => 'Mediasi',
            'COUNSELING' => 'Konseling',
            'VERIFICATION' => 'Verifikasi',
            'HANDLING' => 'Penanganan',
            'FOLLOW_UP' => 'Tindak Lanjut',
            'OTHER' => 'Lainnya',
            default => str_replace('_', ' ', $noteType),
        };
    }

    /**
     * @return array{title: string, message: string}
     */
    public static function statusChanged(string $caseNumber, string $nextStatus): array
    {
        $statusLabel = self::caseStatusLabel($nextStatus);

        return [
            'title' => 'Status kasus diperbarui',
            'message' => "Status kasus {$caseNumber} diperbarui menjadi {$statusLabel}.",
        ];
    }

    /**
     * @return array{title: string, message: string}
     */
    public static function riskAssessed(string $caseNumber, string $riskLevel, int $score): array
    {
        $riskLabel = self::riskLevelLabel($riskLevel);

        return [
            'title' => 'Penilaian risiko tersimpan',
            'message' => "Kasus {$caseNumber} dinilai berisiko {$riskLabel} dengan skor {$score}.",
        ];
    }

    /**
     * @return array{title: string, message: string}
     */
    public static function parentInvolvement(string $caseNumber, string $status): array
    {
        $statusLabel = self::parentInvolvementStatusLabel($status);

        return [
            'title' => 'Pelibatan orang tua diperbarui',
            'message' => "Status pelibatan orang tua pada kasus {$caseNumber} diubah menjadi {$statusLabel}.",
        ];
    }

    /**
     * @return array{title: string, message: string}
     */
    public static function noteAdded(string $caseNumber, string $noteType): array
    {
        $noteTypeLabel = self::noteTypeLabel($noteType);

        return [
            'title' => 'Catatan kasus ditambahkan',
            'message' => "Catatan {$noteTypeLabel} baru ditambahkan pada kasus {$caseNumber}.",
        ];
    }

    /**
     * @return array{title: string, message: string}
     */
    public static function slaEscalation(string $caseNumber): array
    {
        return [
            'title' => 'Batas waktu SLA terlewati',
            'message' => "{$caseNumber} telah melewati batas waktu penanganan dan memerlukan perhatian segera.",
        ];
    }
}
