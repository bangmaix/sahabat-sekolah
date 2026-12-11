# Panduan Deployment Produksi — Sahabat Sekolah

Dokumen ini menjadi daftar periksa berurutan untuk penerapan aplikasi backend dan mobile **Sahabat Sekolah** di lingkungan produksi. Seluruh nilai spesifik instansi/server ditandai dengan **`<ISI>`** dan wajib diisi sebelum dijalankan.

---

## 1. Daftar Periksa Berurutan (Checklist)

1. [ ] Siapkan server Linux (PHP 8.3, Composer, Node.js, Nginx, PostgreSQL, Supervisor, Cron) dan sertifikat TLS/HTTPS valid untuk domain `<ISI>`.
2. [ ] Tarik kode rilis, pasang dependensi produksi (`composer install --no-dev --optimize-autoloader`), dan kompilasi aset web (`npm ci && npm run build`).
3. [ ] Siapkan `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `TRUSTED_PROXIES=<ISI>`, `PUBLIC_REPORT_RATE_LIMIT=10`, `QUEUE_CONNECTION=database`, storage S3 privat).
4. [ ] Siapkan basis data baru yang kosong, jalankan `php artisan key:generate` (bila belum ada), lalu `php artisan migrate --force` (tanpa seeder demo; skrip pembersihan data uji tidak dipakai di produksi).
5. [ ] Seed data master kategori saja (jangan jalankan seeder akun demo), lalu buat akun Admin/Dinas/Guru BK/Kepala Sekolah dengan sandi baru yang kuat (`<ISI>`).
6. [ ] Konfigurasikan Nginx (HTTPS, `client_max_body_size`, header `X-Forwarded-*`), aktifkan cron `schedule:run`, dan jalankan Supervisor untuk `queue:work`.
7. [ ] Aktifkan pencadangan otomatis PostgreSQL (`pg_dump`) dan bucket S3 privat.
8. [ ] Buat keystore rilis dan bangun APK/AAB produksi (`applicationId`: `<ISI>`, `API_BASE_URL=https://<ISI>/api/v1`).
9. [ ] Jalankan seluruh verifikasi pasca-deploy (IP asli di balik proxy, uji kirim + hapus laporan uji, status scheduler & queue).

---

## 2. Konfigurasi Nginx (HTTPS, Unggahan 5 × 10 MB, Proxy Header)

Aplikasi mengizinkan unggahan hingga **5 berkas × 10 MB** per laporan (`50 MB` payload + *overhead* multipart), sehingga `client_max_body_size` disarankan minimal **`60M`**.

```nginx
server {
    listen 80;
    server_name <ISI>;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name <ISI>;

    root <ISI_PATH_APLIKASI>/public;
    index index.php index.html;

    ssl_certificate     <ISI_PATH_CERT_FULLCHAIN>;
    ssl_certificate_key <ISI_PATH_PRIVKEY>;
    ssl_protocols       TLSv1.2 TLSv1.3;

    # Mendukung hingga 5 lampiran x 10 MB + overhead multipart
    client_max_body_size 60M;

    # Keamanan dasar
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 120s;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Jika di depan Nginx terdapat **reverse proxy / Cloudflare / load balancer tambahan**, teruskan header berikut pada blok `proxy_pass` upstream:

```nginx
proxy_set_header Host              $host;
proxy_set_header X-Real-IP         $remote_addr;
proxy_set_header X-Forwarded-For   $proxy_add_x_forwarded_for;
proxy_set_header X-Forwarded-Proto $scheme;
```

---

## 3. Contoh `.env` Produksi

```dotenv
APP_NAME="Sahabat Sekolah"
APP_ENV=production
APP_KEY=<ISI>
APP_DEBUG=false
APP_URL=https://<ISI>

APP_LOCALE=id
APP_FALLBACK_LOCALE=id

LOG_CHANNEL=stack
LOG_STACK=single
LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=<ISI>
DB_PORT=5432
DB_DATABASE=<ISI>
DB_USERNAME=<ISI>
DB_PASSWORD=<ISI>

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true

CACHE_STORE=database
QUEUE_CONNECTION=database

# Keamanan Proxy & Rate Limiter Publik
# Isi daftar IP/CIDR proxy tepercaya dipisah koma (mis. 127.0.0.1,::1 atau CIDR proxy/Cloudflare).
# Jangan gunakan * bila origin port masih dapat diakses langsung tanpa firewall proxy.
TRUSTED_PROXIES=<ISI>
PUBLIC_REPORT_RATE_LIMIT=10

# Penyimpanan Objek Privat (S3 / MinIO)
# Saat APP_ENV=production dan FILESYSTEM_DISK=s3, default_private memakai disk s3-private (prefix 'private', visibility private).
FILESYSTEM_DISK=s3
FILESYSTEM_PRIVATE_DISK=s3-private
FILESYSTEM_PUBLIC_DISK=s3-public
AWS_ACCESS_KEY_ID=<ISI>
AWS_SECRET_ACCESS_KEY=<ISI>
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=<ISI>
AWS_ENDPOINT=<ISI>
AWS_URL=<ISI>
AWS_USE_PATH_STYLE_ENDPOINT=true

# Email SMTP (notifikasi & eskalasi)
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=<ISI>
MAIL_PORT=465
MAIL_USERNAME=<ISI>
MAIL_PASSWORD=<ISI>
MAIL_FROM_ADDRESS="<ISI>"
MAIL_FROM_NAME="Sahabat Sekolah"
MAIL_TIMEOUT=15
```

> **Pengaturan `php.ini` Wajib (Selaras dengan Nginx `client_max_body_size 60M`)**:
> Aplikasi menerima hingga **5 berkas × 10 MB** per laporan, sehingga PHP wajib disetel:
> - `upload_max_filesize = 12M` *(harus `>= 10M` per berkas)*
> - `post_max_size = 64M` *(harus `>= 60M` total agar tidak ditolak PHP sebelum mencapai Laravel)*
> - `max_file_uploads = 20`

---

## 4. Migrasi & Akun Awal (Basis Data Baru Tanpa Seeder Demo)

Produksi **wajib dimulai dari basis data baru (kosong)** melalui `migrate`, **tanpa** menjalankan seeder demo dan **skrip pembersihan data uji (`database/scripts/purge_pilot_test_data.sql`) tidak dipakai di produksi**.

```bash
cd <ISI_PATH_APLIKASI>
composer install --no-dev --optimize-autoloader
npm ci && npm run build

php artisan migrate --force
php artisan db:seed --class=BullyingCategorySeeder --force
php artisan storage:link   # Bila menggunakan penyimpanan disk lokal 'public'; opsional bila penuh memakai s3-public
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

**Peringatan Keamanan Akun Awal & Data Master:**
- **Jangan** menjalankan `DatabaseSeeder` atau `SchoolAccountsSeeder` langsung di produksi apa adanya karena berisi data kasus demo dan sandi uji standar (`GuruBK#2026!`, `Kepsek#2026!`, dll.).
- Data master SLA (`sla_configurations`), kategori prestasi (`achievement_categories`), tahun ajaran (`academic_periods`), dan RBAC (`roles`/`permissions`) otomatis terisi oleh migrasi, sedangkan daftar sekolah (`/api/v1/public/schools` dan pencarian siswa) bergantung pada API **AConnect** (`ACONNECT_BASE_URL`, `ACONNECT_API_KEY`) karena tabel lokal `schools` sudah dihapus. Pastikan koneksi ke AConnect aktif dari server produksi.
- **Akun bawaan dari migrasi dilewati di `production`:** migrasi `000021`, `1027091500`, dan `1027101000` hanya menyisipkan akun demo `@sahabat.test` di non-`production` (melewati penyisipan bila `app()->environment('production')`). Tetap jalankan `php artisan sahabat:check-default-accounts` setelah deploy untuk memastikan tidak ada akun `.test` maupun sandi demo bawaan.
- Pastikan akun `ADMIN`, `CITY_ADMIN`, `COUNSELOR` (Guru BK), dan `PRINCIPAL` (Kepala Sekolah) dibuat atau diperbarui menggunakan perintah `sahabat:create-user` (kata sandi **diminta lewat prompt tersembunyi** minimal 12 karakter sehingga tidak tercatat di riwayat shell):

```bash
# Admin sistem
php artisan sahabat:create-user --role=ADMIN --name="<ISI_NAMA_ADMIN>" --email="<ISI_EMAIL_ADMIN>"

# Satgas / Instansi Kota (Dinas Pendidikan / UPTD PPA)
php artisan sahabat:create-user --role=CITY_ADMIN --name="<ISI_NAMA_PETUGAS_KOTA>" --email="<ISI_EMAIL_KOTA>" --school-name="<ISI_NAMA_INSTANSI>"

# Guru BK (COUNSELOR) dan Kepala Sekolah (PRINCIPAL) — wajib --school=<NPSN>
php artisan sahabat:create-user --role=COUNSELOR --name="<ISI_NAMA_GURU_BK>" --email="<ISI_EMAIL_GURU_BK>" --school="<ISI_NPSN>"
php artisan sahabat:create-user --role=PRINCIPAL --name="<ISI_NAMA_KEPSEK>" --email="<ISI_EMAIL_KEPSEK>" --school="<ISI_NPSN>"

# Tambahkan --update bila ingin memperbarui akun/sandi yang sudah terdaftar (mis. menimpa akun bawaan migrasi)
```

---

## 5. Cron Scheduler (`schedule:run`)

Tambahkan entri crontab pada user aplikasi web (`crontab -e -u www-data` atau user deploy `<ISI>`):

```cron
* * * * * cd <ISI_PATH_APLIKASI> && /usr/bin/php artisan schedule:run >> <ISI_PATH_APLIKASI>/storage/logs/scheduler.log 2>&1
```

Jadwal aktif di `routes/console.php`:
- `sahabat:sla-scan` (setiap menit)
- `sahabat:send-daily-digest` (`07:00`)
- `sahabat:backup` (`02:00` — untuk SQLite + lokal; produksi PostgreSQL lihat Bagian 7)

---

## 6. Supervisor untuk `queue:work`

Buat berkas `/etc/supervisor/conf.d/sahabat-sekolah-worker.conf`:

```ini
[program:sahabat-sekolah-worker]
process_name=%(program_name)s_%(process_num)02d
command=/usr/bin/php <ISI_PATH_APLIKASI>/artisan queue:work database --sleep=3 --tries=5 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=<ISI_USER_APP>
numprocs=1
redirect_stderr=true
stdout_logfile=<ISI_PATH_APLIKASI>/storage/logs/worker.log
stopwaitsecs=3600
```

Aktifkan:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start sahabat-sekolah-worker:*
```

---

## 7. Pencadangan Basis Data & Penyimpanan

Karena perintah `sahabat:backup` bawaan menyalin berkas `database.sqlite` dan `storage/app` lokal, lingkungan produksi PostgreSQL + S3 wajib memiliki pencadangan `pg_dump` terjadwal.

### Kredensial Otomatis Cron (`~/.pgpass` dengan `chmod 600`)

Agar `pg_dump` dan `pg_restore` di cron berjalan tanpa prompt interaktif dan **tanpa** menaruh sandi di baris perintah (`PGPASSWORD=...` terlihat pada `ps`), buat berkas `.pgpass` di direktori home user pelaksana cron (mis. `/home/<ISI_USER_APP>/.pgpass` atau `/root/.pgpass`):

```bash
# Format: hostname:port:database:username:password
cat <<'EOF' > ~/.pgpass
<ISI_DB_HOST>:<ISI_DB_PORT>:<ISI_DB_NAME>:<ISI_DB_USER>:<ISI_DB_PASSWORD>
EOF
chmod 600 ~/.pgpass
```

> PostgreSQL menolak membaca `.pgpass` apabila izin berkas lebih longgar dari `0600` (`chmod 600 ~/.pgpass` wajib).

```cron
0 2 * * * pg_dump -U <ISI_DB_USER> -h <ISI_DB_HOST> -p <ISI_DB_PORT> -Fc <ISI_DB_NAME> -f <ISI_DIR_BACKUP>/sahabat_sekolah_$(date +\%Y\%m\%d_\%H\%M).dump
```

- Simpan salinan backup di lokasi terpisah dari server utama dengan retensi minimal `<ISI_RETENSI_HARI>` hari dan enkripsi akses ketat (`chmod 700`).
- Aktifkan backup / versioning pada bucket object storage (`<ISI_BUCKET>`) untuk berkas bukti privat (`private/`) dan foto prestasi (`public/`).

### Prosedur Uji Pemulihan (Restore Verification)

Lakukan uji pemulihan secara berkala ke **basis data kosong baru** (jangan menimpa DB produksi aktif):

```bash
# 1. Buat basis data kosong untuk uji pemulihan
createdb -h <ISI_DB_HOST> -p <ISI_DB_PORT> -U <ISI_DB_USER> sahabat_restore_verify

# 2. Pulihkan dari berkas dump kustom (-Fc)
pg_restore -h <ISI_DB_HOST> -p <ISI_DB_PORT> -U <ISI_DB_USER> -d sahabat_restore_verify --no-owner --no-privileges <ISI_DIR_BACKUP>/sahabat_sekolah_TERBARU.dump

# 3. Bandingkan jumlah baris tabel utama antara DB sumber dan DB hasil restore
for db in "<ISI_DB_NAME>" "sahabat_restore_verify"; do
  echo "=== $db ==="
  psql -h <ISI_DB_HOST> -p <ISI_DB_PORT> -U <ISI_DB_USER> -d "$db" -c "
    SELECT 'users' AS tbl, count(*) FROM users UNION ALL
    SELECT 'cases', count(*) FROM cases UNION ALL
    SELECT 'reports', count(*) FROM reports UNION ALL
    SELECT 'case_notes', count(*) FROM case_notes UNION ALL
    SELECT 'notifications', count(*) FROM notifications UNION ALL
    SELECT 'bullying_categories', count(*) FROM bullying_categories UNION ALL
    SELECT 'sla_configurations', count(*) FROM sla_configurations UNION ALL
    SELECT 'achievement_categories', count(*) FROM achievement_categories UNION ALL
    SELECT 'student_achievements', count(*) FROM student_achievements;
  "
done

# 4. Bersihkan basis data sementara setelah hasil cocok 100%
dropdb -h <ISI_DB_HOST> -p <ISI_DB_PORT> -U <ISI_DB_USER> sahabat_restore_verify
```

---

## 8. Konfigurasi Build Mobile Produksi

- Tetapkan `applicationId` final: **`<ISI>`** *(nilai proyek saat ini: `id.go.bukittinggikota.sahabatsekolah.mobile`)*.
- Buat keystore rilis memakai `mobile\tools\make_release_keystore.ps1` lalu bangun APK rilis:

```powershell
powershell -ExecutionPolicy Bypass -File mobile\tools\build_release.ps1 -ApiBaseUrl "https://<ISI>/api/v1"
```

---

## 9. Verifikasi Pasca-Deploy

1. **Verifikasi Keamanan Akun Bawaan (Langkah Wajib Pertama)**:
   - Jalankan di server produksi:
     ```bash
     php artisan sahabat:check-default-accounts
     ```
   - Perintah harus keluar dengan kode `0` (gagal jika masih ada email berakhiran `@sahabat.test` atau sandi yang cocok dengan sandi demo bawaan).
2. **Panaskan Cache Daftar Sekolah AConnect (Wajib Sebelum Pilot)**:
   - Daftar sekolah (`/api/v1/public/schools`, form laporan publik `/reports/create`, dan validasi NPSN saat mengirim laporan) bergantung pada API **AConnect**. Aplikasi menyimpan cache utama (1 jam) sekaligus salinan cadangan jangka panjang (`stale-while-error`) agar laporan tetap berjalan bila AConnect sempat lambat atau putus; bila kedua cache kosong saat AConnect mati, endpoint mengembalikan HTTP `503` dengan header `Retry-After`.
   - Segera panaskan cache setelah deploy (pilih salah satu):
     ```bash
     php artisan sahabat:warm-schools-cache
     # atau via permintaan HTTP publik pertama:
     curl -sf https://<ISI>/api/v1/public/schools | head -c 200
     ```
3. **Verifikasi IP Asli di Balik Proxy**:
   - Dari dua perangkat dengan jaringan/IP publik berbeda (Client A dan Client B), kirim permintaan ke `POST https://<ISI>/api/v1/public/reports/track`:
     - Kirim 11 permintaan beruntun dari Client A → permintaan ke-11 harus mengembalikan HTTP `429` dengan header `Retry-After`.
     - Segera kirim 1 permintaan dari Client B pada menit yang sama → **tidak** boleh terkena `429` (membuktikan `TRUSTED_PROXIES` memisahkan per IP asli, bukan IP proxy).
     - Kirim 1 permintaan `POST https://<ISI>/api/v1/public/reports` dari Client A → **tidak** langsung terkena `429` dari kuota `/track` (membuktikan bucket report dan track terpisah).
4. **Uji Alur & Penanganan Laporan Uji Pasca-Deploy**:
   - Kirim 1 laporan uji terisolasi melalui `https://<ISI>` / APK rilis, verifikasi status pelacakan dan notifikasi Guru BK muncul, lalu hapus satu baris kasus/laporan uji tersebut secara spesifik *(jangan memakai `purge_pilot_test_data.sql` di produksi — skrip tersebut khusus lingkungan lokal/dev)*.
5. **Cek Scheduler & Queue Hidup**:
   - `php artisan schedule:list` dan pastikan `storage/logs/scheduler.log` mencatat eksekusi tiap menit (serta `Cache::get('sahabat_sla_last_scan_at')` terisi).
   - `sudo supervisorctl status` menunjukkan `sahabat-sekolah-worker:sahabat-sekolah-worker_00 RUNNING`.
   - Periksa tabel `jobs` tidak menumpuk dan `failed_jobs` kosong (`0` baris).
