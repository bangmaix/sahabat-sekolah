<?php

namespace App\Console\Commands;

use App\Helpers\AConnect;
use App\Models\User;
use Illuminate\Console\Command;

class CreateUserCommand extends Command
{
    /**
     * Peran pengguna resmi yang diizinkan oleh sistem.
     *
     * @var list<string>
     */
    private const ALLOWED_ROLES = [
        'ADMIN',
        'CITY_ADMIN',
        'COUNSELOR',
        'PRINCIPAL',
    ];

    /**
     * Panjang minimum kata sandi akun produksi.
     */
    private const MIN_PASSWORD_LENGTH = 12;

    /**
     * The name and signature of the console command.
     *
     * Sengaja tidak menyediakan opsi kata sandi di CLI agar sandi tidak tercatat di riwayat shell.
     *
     * @var string
     */
    protected $signature = 'sahabat:create-user
        {--role= : Peran akun (ADMIN, CITY_ADMIN, COUNSELOR, PRINCIPAL)}
        {--name= : Nama lengkap pengguna}
        {--email= : Alamat email pengguna}
        {--school= : NPSN sekolah (wajib untuk COUNSELOR dan PRINCIPAL)}
        {--school-name= : Nama sekolah/instansi (opsional untuk CITY_ADMIN atau fallback offline)}
        {--update : Perbarui akun yang sudah ada jika email terdaftar}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Buat atau perbarui akun pengguna melalui model User dengan prompt sandi tersembunyi';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $role = $this->resolveRole();
        if ($role === null) {
            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Nama lengkap pengguna')));
        if ($name === '') {
            $this->error('Nama pengguna wajib diisi.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) ($this->option('email') ?: $this->ask('Alamat email pengguna'))));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        $existingUser = User::query()->where('email', $email)->first();
        if ($existingUser !== null && ! (bool) $this->option('update')) {
            $this->error("Akun dengan email {$email} sudah terdaftar. Gunakan --update untuk memperbarui.");

            return self::FAILURE;
        }

        $schoolResolution = $this->resolveSchoolScope($role);
        if ($schoolResolution === null) {
            return self::FAILURE;
        }

        $password = (string) $this->secret('Masukkan kata sandi (minimal '.self::MIN_PASSWORD_LENGTH.' karakter)');
        if (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $this->error('Kata sandi ditolak: minimal '.self::MIN_PASSWORD_LENGTH.' karakter.');

            return self::FAILURE;
        }

        $confirmPassword = (string) $this->secret('Konfirmasi kata sandi');
        if ($password !== $confirmPassword) {
            $this->error('Konfirmasi kata sandi tidak cocok.');

            return self::FAILURE;
        }

        $isUpdate = $existingUser !== null;
        $user = $existingUser ?? new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = $password;
        $user->role = $role;
        $user->status = 'ACTIVE';
        $user->school_npsn = $schoolResolution['school_npsn'];
        $user->school_name = $schoolResolution['school_name'];
        $user->email_verified_at = $user->email_verified_at ?? now();
        $user->save();

        if (function_exists('auditAction')) {
            auditAction(
                $isUpdate ? 'UPDATE_USER' : 'CREATE_USER',
                'USER',
                $user->email,
                [
                    'role' => $user->role,
                    'school_npsn' => $user->school_npsn,
                    'source' => 'sahabat:create-user',
                ],
            );
        }

        $verb = $isUpdate ? 'diperbarui' : 'dibuat';
        $this->info("Akun {$user->role} ({$user->email}) berhasil {$verb} [ID: {$user->id}].");

        return self::SUCCESS;
    }

    /**
     * Validasi dan normalisasi peran pengguna.
     */
    private function resolveRole(): ?string
    {
        $rawRole = $this->option('role');
        if ($rawRole === null || trim((string) $rawRole) === '') {
            $rawRole = $this->choice('Pilih peran akun', self::ALLOWED_ROLES);
        }

        $role = strtoupper(trim((string) $rawRole));
        if (! in_array($role, self::ALLOWED_ROLES, true)) {
            $this->error('Peran tidak valid. Pilih salah satu: '.implode(', ', self::ALLOWED_ROLES).'.');

            return null;
        }

        return $role;
    }

    /**
     * Menentukan NPSN dan nama sekolah/instansi sesuai peran pengguna.
     *
     * @return array{school_npsn: ?string, school_name: string}|null
     */
    private function resolveSchoolScope(string $role): ?array
    {
        $explicitSchoolName = trim((string) ($this->option('school-name') ?? ''));

        if (in_array($role, ['COUNSELOR', 'PRINCIPAL'], true)) {
            $schoolNpsn = trim((string) ($this->option('school') ?? ''));
            if ($schoolNpsn === '') {
                $schoolNpsn = trim((string) $this->ask('NPSN sekolah (wajib untuk Guru BK / Kepala Sekolah)'));
            }

            if ($schoolNpsn === '') {
                $this->error("NPSN sekolah (--school) wajib diisi untuk peran {$role}.");

                return null;
            }

            $schoolsMap = (new AConnect)->getSekolahMap();
            $resolvedName = trim((string) ($schoolsMap[$schoolNpsn] ?? $explicitSchoolName));

            if ($resolvedName === '') {
                $this->error("Sekolah dengan NPSN {$schoolNpsn} tidak ditemukan di AConnect. Periksa NPSN atau tentukan --school-name.");

                return null;
            }

            return [
                'school_npsn' => $schoolNpsn,
                'school_name' => $resolvedName,
            ];
        }

        if ($role === 'CITY_ADMIN') {
            return [
                'school_npsn' => null,
                'school_name' => $explicitSchoolName !== '' ? $explicitSchoolName : 'Dinas Pendidikan Kota Bukittinggi',
            ];
        }

        return [
            'school_npsn' => null,
            'school_name' => $explicitSchoolName !== '' ? $explicitSchoolName : 'Administrator Sistem',
        ];
    }
}
