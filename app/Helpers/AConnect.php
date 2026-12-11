<?php

namespace App\Helpers;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AConnect
{
    public const SCHOOLS_CACHE_KEY = 'sekolah_list';

    public const SCHOOLS_STALE_CACHE_KEY = 'sekolah_list_stale';

    public const SCHOOLS_MAP_CACHE_KEY = 'sekolah_map';

    private const SCHOOLS_TTL_SECONDS = 3600;

    public function __construct(
        protected string $baseUrl = 'https://api.bukittinggikota.go.id/sekolah',
        protected string $apiKey = 'l5j4zTkz3xMV35pSqTkc9Epe800y1BoB'
    ) {}

    /**
     * Get the configured HTTP client.
     */
    protected function client(): PendingRequest
    {
        return Http::withHeaders([
            'x-api-key' => $this->apiKey,
        ])->baseUrl($this->baseUrl);
    }

    /**
     * Mengambil detail data siswa berdasarkan NPSN, Semester, dan NISN.
     */
    public function getDataSiswa(string $npsn, string $semester, string $nisn): array
    {
        try {
            return $this->client()->timeout(5)->get("/v1/data-siswa/{$npsn}/{$semester}/{$nisn}")->json() ?? [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Mengambil daftar kelas (rombongan belajar) berdasarkan NPSN dan Semester.
     */
    public function getDataKelas(string $npsn, string $semester): array
    {
        try {
            return $this->client()->timeout(5)->get("/v1/data-kelas/{$npsn}/{$semester}")->json() ?? [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Mengambil payload mentah daftar sekolah dari AConnect.
     *
     * @return array<string, mixed>
     */
    public function getDataSekolah(): array
    {
        try {
            $response = $this->client()->timeout(5)->get('/v1/data-sekolah');
            if (! $response->successful()) {
                Log::warning('AConnect /v1/data-sekolah mengembalikan status gagal.', [
                    'status' => $response->status(),
                ]);

                return [];
            }

            $json = $response->json();

            return is_array($json) ? $json : [];
        } catch (\Throwable $e) {
            Log::warning('AConnect /v1/data-sekolah gagal dihubungi: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Memanggil AConnect dan mengembalikan daftar sekolah non-kosong atau null saat gagal/kosong.
     *
     * @return list<array<string, mixed>>|null
     */
    protected function fetchRawSchoolList(): ?array
    {
        $payload = $this->getDataSekolah();
        $rows = $payload['data'] ?? null;

        if (! is_array($rows) || $rows === []) {
            return null;
        }

        $normalized = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                $row = (array) $row;
            }
            $npsn = trim((string) ($row['npsn'] ?? ''));
            $name = trim((string) ($row['nama_sekolah'] ?? ''));
            if ($npsn === '' || $name === '') {
                continue;
            }
            $row['npsn'] = $npsn;
            $row['nama_sekolah'] = $name;
            $normalized[] = $row;
        }

        return $normalized !== [] ? $normalized : null;
    }

    /**
     * Menyimpan daftar sekolah non-kosong ke cache utama (1 jam) dan cadangan jangka panjang (stale-while-error).
     *
     * @param  list<array<string, mixed>>  $rows
     */
    protected function storeSchoolCaches(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        Cache::put(self::SCHOOLS_CACHE_KEY, $rows, self::SCHOOLS_TTL_SECONDS);
        Cache::forever(self::SCHOOLS_STALE_CACHE_KEY, $rows);

        $map = collect($rows)->pluck('nama_sekolah', 'npsn')->toArray();
        Cache::put(self::SCHOOLS_MAP_CACHE_KEY, $map, self::SCHOOLS_TTL_SECONDS);
    }

    /**
     * Mengubah array sekolah menjadi Collection terurut berdasarkan nama sekolah.
     *
     * @param  array<int, array<string, mixed>|object>  $rows
     * @return Collection<int, object>
     */
    protected function toSchoolCollection(array $rows): Collection
    {
        return collect($rows)
            ->map(fn ($item) => (object) $item)
            ->sortBy('nama_sekolah')
            ->values();
    }

    /**
     * Memanaskan cache daftar sekolah langsung dari AConnect tanpa menghapus cadangan stale saat gagal.
     *
     * @return Collection<int, object>
     */
    public function warmSekolahCache(): Collection
    {
        $fresh = $this->fetchRawSchoolList();
        if ($fresh === null) {
            return collect();
        }

        $this->storeSchoolCaches($fresh);

        return $this->toSchoolCollection($fresh);
    }

    /**
     * Get a sorted list of school objects with stale-while-error fallback.
     *
     * @return Collection<int, object>
     */
    public function getSekolahList(): Collection
    {
        $cached = Cache::get(self::SCHOOLS_CACHE_KEY);
        if (is_array($cached) && $cached !== []) {
            return $this->toSchoolCollection($cached);
        }

        $fresh = $this->fetchRawSchoolList();
        if ($fresh !== null) {
            $this->storeSchoolCaches($fresh);

            return $this->toSchoolCollection($fresh);
        }

        $stale = Cache::get(self::SCHOOLS_STALE_CACHE_KEY);
        if (is_array($stale) && $stale !== []) {
            return $this->toSchoolCollection($stale);
        }

        return collect();
    }

    /**
     * Get a map of NPSN => nama_sekolah with stale-while-error fallback.
     *
     * @return array<string, string>
     */
    public function getSekolahMap(): array
    {
        $cachedMap = Cache::get(self::SCHOOLS_MAP_CACHE_KEY);
        if (is_array($cachedMap) && $cachedMap !== []) {
            return $cachedMap;
        }

        return $this->getSekolahList()
            ->pluck('nama_sekolah', 'npsn')
            ->toArray();
    }

    /**
     * Memvalidasi NPSN sekolah terhadap cache segar, AConnect live, dan cache stale.
     *
     * @return array{valid: bool, school_name: ?string, reason: string}
     */
    public function validateSchoolNpsn(string $npsn): array
    {
        $normalizedNpsn = trim($npsn);
        if ($normalizedNpsn === '') {
            return ['valid' => false, 'school_name' => null, 'reason' => 'not_found'];
        }

        $cached = Cache::get(self::SCHOOLS_CACHE_KEY);
        if (is_array($cached) && $cached !== []) {
            $matched = $this->toSchoolCollection($cached)->firstWhere('npsn', $normalizedNpsn);
            if ($matched !== null) {
                return [
                    'valid' => true,
                    'school_name' => (string) ($matched->nama_sekolah ?? $normalizedNpsn),
                    'reason' => 'ok',
                ];
            }

            return ['valid' => false, 'school_name' => null, 'reason' => 'not_found'];
        }

        $fresh = $this->fetchRawSchoolList();
        if ($fresh !== null) {
            $this->storeSchoolCaches($fresh);
            $matched = $this->toSchoolCollection($fresh)->firstWhere('npsn', $normalizedNpsn);
            if ($matched !== null) {
                return [
                    'valid' => true,
                    'school_name' => (string) ($matched->nama_sekolah ?? $normalizedNpsn),
                    'reason' => 'ok',
                ];
            }

            return ['valid' => false, 'school_name' => null, 'reason' => 'not_found'];
        }

        $stale = Cache::get(self::SCHOOLS_STALE_CACHE_KEY);
        if (is_array($stale) && $stale !== []) {
            $matched = $this->toSchoolCollection($stale)->firstWhere('npsn', $normalizedNpsn);
            if ($matched !== null) {
                return [
                    'valid' => true,
                    'school_name' => (string) ($matched->nama_sekolah ?? $normalizedNpsn),
                    'reason' => 'ok',
                ];
            }
        }

        return ['valid' => false, 'school_name' => null, 'reason' => 'service_unavailable'];
    }

    /**
     * Mengambil detail daftar siswa dalam satu rombongan belajar (kelas).
     */
    public function getDataSiswaKelas(string $npsn, string $semester, string $rombonganBelajarId): array
    {
        try {
            return $this->client()->timeout(5)->get("/v1/data-kelas/{$npsn}/{$semester}/{$rombonganBelajarId}")->json() ?? [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Mengambil seluruh data siswa di suatu sekolah untuk semester tertentu.
     * Mengambil daftar kelas terlebih dahulu, lalu menarik siswa seluruh rombel via parallel HTTP pool.
     * Data di-cache selama 1 jam untuk performa instan.
     *
     * @return list<array{nisn: string, nm_siswa: string, nm_kelas: string|null, rombongan_belajar_id: string|null}>
     */
    public function getSiswaSekolah(string $npsn, string $semester): array
    {
        if (empty($npsn) || empty($semester)) {
            return [];
        }

        $cacheKey = "siswa_sekolah_{$npsn}_{$semester}";

        return Cache::remember($cacheKey, 3600, function () use ($npsn, $semester) {
            $classesData = $this->getDataKelas($npsn, $semester);
            $classes = $classesData['data'] ?? [];

            $validClasses = collect($classes)
                ->filter(fn ($cls) => is_array($cls) && ! empty($cls['rombongan_belajar_id']))
                ->values();

            if ($validClasses->isEmpty()) {
                return [];
            }

            $responses = Http::pool(function ($pool) use ($validClasses, $npsn, $semester) {
                return $validClasses->map(function ($cls) use ($pool, $npsn, $semester) {
                    $rombelId = (string) $cls['rombongan_belajar_id'];

                    return $pool->as($rombelId)
                        ->withHeaders(['x-api-key' => $this->apiKey])
                        ->baseUrl($this->baseUrl)
                        ->timeout(10)
                        ->get("/v1/data-kelas/{$npsn}/{$semester}/{$rombelId}");
                })->all();
            });

            $students = [];
            foreach ($validClasses as $cls) {
                $rombelId = (string) $cls['rombongan_belajar_id'];
                $className = $cls['nm_kelas'] ?? '';
                $resp = $responses[$rombelId] ?? null;

                if ($resp && $resp->successful()) {
                    $json = $resp->json();
                    $members = $json['data'] ?? [];
                    foreach ($members as $m) {
                        if (! empty($m['nisn'])) {
                            $students[] = [
                                'nisn' => trim((string) $m['nisn']),
                                'nm_siswa' => trim((string) ($m['nm_siswa'] ?? '')),
                                'nm_kelas' => $className,
                                'rombongan_belajar_id' => $rombelId,
                            ];
                        }
                    }
                }
            }

            return collect($students)
                ->unique('nisn')
                ->sortBy('nm_siswa', SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
                ->all();
        });
    }

    /**
     * Health check endpoint.
     */
    public function healthCheck(): array
    {
        try {
            return $this->client()->timeout(5)->get('/v1/health-check')->json() ?? [];
        } catch (\Throwable $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Mengambil rekap data siswa untuk semua sekolah.
     */
    public function rekapDataSiswaAll(string $semester): array
    {
        return $this->client()->get("/v1/data-siswa/rekap/all/{$semester}")->json() ?? [];
    }

    /**
     * Mengambil rekap data siswa per sekolah.
     */
    public function rekapDataSiswa(string $npsn, string $semester): array
    {
        return $this->client()->get("/v1/data-siswa/rekap/{$npsn}/{$semester}")->json() ?? [];
    }
}
