<?php

namespace App\Helpers;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class SlaCalculator
{
    public const WORK_START_HOUR = 7;

    public const WORK_START_MINUTE = 30;

    public const WORK_END_HOUR = 15;

    public const WORK_END_MINUTE = 30;

    /**
     * Menghitung batas waktu (deadline) SLA.
     * Kasus CRITICAL dihitung 24/7 tanpa henti (darurat darurat/ancaman nyawa).
     * Kasus lain (HIGH, MEDIUM, LOW) dihitung mengikuti jam operasional sekolah Kota Bukittinggi:
     * Senin - Jumat, 07:30 - 15:30 WIB.
     */
    public static function calculateDeadline(Carbon $from, int $hours, string $riskLevel = 'MEDIUM'): Carbon
    {
        if (strtoupper($riskLevel) === 'CRITICAL') {
            return $from->copy()->addHours($hours);
        }

        $originalTz = $from->getTimezone();
        $current = $from->copy()->setTimezone('Asia/Jakarta');

        $remainingMinutes = $hours * 60;

        while ($remainingMinutes > 0) {
            // Jika akhir pekan (Sabtu = 6, Minggu = 7 / 0)
            if ($current->isWeekend()) {
                $current->next(CarbonInterface::MONDAY)->setTime(self::WORK_START_HOUR, self::WORK_START_MINUTE);

                continue;
            }

            $dayStart = $current->copy()->setTime(self::WORK_START_HOUR, self::WORK_START_MINUTE);
            $dayEnd = $current->copy()->setTime(self::WORK_END_HOUR, self::WORK_END_MINUTE);

            if ($current->lt($dayStart)) {
                $current = $dayStart->copy();
            } elseif ($current->gte($dayEnd)) {
                $current->addDay()->setTime(self::WORK_START_HOUR, self::WORK_START_MINUTE);

                continue;
            }

            // Hitung menit yang tersedia hari ini hingga jam 15:30
            $availableMinutesToday = $current->diffInMinutes($dayEnd, false);

            if ($availableMinutesToday <= 0) {
                $current->addDay()->setTime(self::WORK_START_HOUR, self::WORK_START_MINUTE);

                continue;
            }

            if ($remainingMinutes <= $availableMinutesToday) {
                $current->addMinutes($remainingMinutes);
                $remainingMinutes = 0;
            } else {
                $remainingMinutes -= $availableMinutesToday;
                $current->addDay()->setTime(self::WORK_START_HOUR, self::WORK_START_MINUTE);
            }
        }

        return $current->setTimezone($originalTz);
    }

    /**
     * Mengevaluasi status SLA efektif dari data tersimpan dan tenggat waktu terkini.
     */
    public static function effectiveStatus(
        ?string $caseStatus,
        ?string $storedSlaStatus,
        mixed $responseDeadline = null,
        mixed $initialResponseAt = null,
        mixed $resolutionDeadline = null,
        ?string $resolutionStatus = null,
        ?Carbon $now = null,
    ): string {
        $stored = strtoupper((string) ($storedSlaStatus ?? 'ON_TIME'));
        if ($stored === 'OVERDUE') {
            return 'OVERDUE';
        }

        $resStatus = strtoupper((string) ($resolutionStatus ?? ''));
        if ($resStatus === 'OVERDUE') {
            return 'OVERDUE';
        }

        $now ??= Carbon::now();
        $warningLimit = $now->copy()->addHours(6);

        if ($caseStatus === 'PENDING_RESPONSE') {
            if ($responseDeadline) {
                $deadline = Carbon::parse($responseDeadline);
                if ($deadline->lte($now)) {
                    return 'OVERDUE';
                }
                if ($deadline->lte($warningLimit) && $stored === 'ON_TIME') {
                    return 'WARNING';
                }
            }

            return $stored;
        }

        if ($initialResponseAt && $responseDeadline && Carbon::parse($initialResponseAt)->gt(Carbon::parse($responseDeadline))) {
            return 'OVERDUE';
        }

        if (in_array($caseStatus, ['UNDER_VERIFICATION', 'IN_HANDLING'], true)) {
            if ($resolutionDeadline) {
                $resDeadline = Carbon::parse($resolutionDeadline);
                if ($resDeadline->lte($now)) {
                    return 'OVERDUE';
                }
                if ($resDeadline->lte($warningLimit) && $stored === 'ON_TIME' && $resStatus !== 'COMPLETED') {
                    return 'WARNING';
                }
            }
            if ($resStatus === 'WARNING') {
                return 'WARNING';
            }
        }

        return $stored;
    }

    /**
     * Menerapkan status SLA efektif pada baris objek query kasus/SLA.
     */
    public static function applyEffectiveStatus(object $row, ?Carbon $now = null): object
    {
        $row->sla_status = self::effectiveStatus(
            caseStatus: $row->status ?? ($row->case_status ?? null),
            storedSlaStatus: $row->sla_status ?? null,
            responseDeadline: $row->response_deadline ?? null,
            initialResponseAt: $row->initial_response_at ?? null,
            resolutionDeadline: $row->resolution_deadline ?? null,
            resolutionStatus: $row->resolution_status ?? null,
            now: $now,
        );

        return $row;
    }
}
