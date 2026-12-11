<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CheckDefaultAccountsCommand extends Command
{
    /**
     * Daftar sandi demo yang pernah dipakai pada seeder atau migrasi awal.
     *
     * @var list<string>
     */
    private const KNOWN_DEMO_PASSWORDS = [
        'password',
        'GuruBK#2026!',
        'Kepsek#2026!',
        'Admin#Sahabat2026!Secure',
        'Dinas#Bkt2026!Secure',
        'Ppa#Bkt2026!Secure',
    ];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sahabat:check-default-accounts';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Periksa keberadaan akun bawaan (@sahabat.test) atau pengguna dengan sandi demo yang diketahui';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $violations = [];

        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'password'])
            ->orderBy('id')
            ->get();

        foreach ($users as $user) {
            $reasons = [];
            $email = strtolower(trim((string) $user->email));

            if (str_ends_with($email, '@sahabat.test')) {
                $reasons[] = 'email berakhiran @sahabat.test';
            }

            if ($this->matchesKnownDemoPassword((string) $user->password)) {
                $reasons[] = 'sandi cocok dengan sandi demo bawaan';
            }

            if ($reasons !== []) {
                $violations[] = [
                    (string) $user->id,
                    (string) $user->email,
                    (string) $user->role,
                    implode('; ', $reasons),
                ];
            }
        }

        if ($violations !== []) {
            $this->error('Ditemukan akun bawaan atau akun dengan sandi demo:');
            $this->table(['ID', 'Email', 'Peran', 'Alasan'], $violations);

            return self::FAILURE;
        }

        $this->info('Pemeriksaan bersih: tidak ditemukan akun @sahabat.test maupun sandi demo bawaan.');

        return self::SUCCESS;
    }

    /**
     * Periksa apakah hash sandi pengguna cocok dengan daftar sandi demo bawaan.
     */
    private function matchesKnownDemoPassword(string $hashedPassword): bool
    {
        if ($hashedPassword === '') {
            return false;
        }

        foreach (self::KNOWN_DEMO_PASSWORDS as $demoPassword) {
            if (Hash::check($demoPassword, $hashedPassword)) {
                return true;
            }
        }

        return false;
    }
}
