# Dokumentasi API Sahabat Sekolah (v1)

Dokumentasi lengkap seluruh endpoint REST API platform **Sahabat Sekolah** yang didefinisikan pada file `routes/api.php`. Seluruh endpoint menggunakan prefix base URL `/api/v1`.

---

## Informasi Umum & Standar Header

### Base URL
```http
https://<domain-aplikasi>/api/v1
```

### Format Header
* **Akses Publik**:
  ```http
  Accept: application/json
  Content-Type: application/json
  ```
  *(Gunakan `Content-Type: multipart/form-data` jika request menyertakan unggahan file).*

* **Akses Terproteksi (Guru BK / Kepala Sekolah)**:
  ```http
  Accept: application/json
  Content-Type: application/json
  Authorization: Bearer <TOKEN_ANDA>
  ```

---

## Daftar Isi
1. [Public Endpoints (Tanpa Token)](#1-public-endpoints-tanpa-token)
   - [GET /api/v1/public/schools](#11-get-apiv1publicschools)
   - [GET /api/v1/public/categories](#12-get-apiv1publiccategories)
   - [POST /api/v1/public/reports](#13-post-apiv1publicreports)
   - [POST /api/v1/public/reports/track](#14-post-apiv1publicreportstrack)
   - [GET /api/v1/public/anonymous/{token}/messages](#15-get-apiv1publicanonymoustokenmessages)
   - [POST /api/v1/public/anonymous/{token}/messages](#16-post-apiv1publicanonymoustokenmessages)
2. [Authentication Endpoints](#2-authentication-endpoints)
   - [POST /api/v1/auth/login](#21-post-apiv1authlogin)
   - [POST /api/v1/auth/logout](#22-post-apiv1authlogout)
   - [POST /api/v1/auth/logout-all](#23-post-apiv1authlogout-all)
   - [POST /api/v1/auth/change-password](#24-post-apiv1authchange-password)
   - [POST /api/v1/auth/forgot-password](#25-post-apiv1authforgot-password)
   - [POST /api/v1/auth/reset-password](#26-post-apiv1authreset-password)
3. [User Profile](#3-user-profile)
   - [GET /api/v1/me](#31-get-apiv1me)
4. [Dashboard & Analytics](#4-dashboard--analytics)
   - [GET /api/v1/dashboard](#41-get-apiv1dashboard)
   - [GET /api/v1/dashboard/principal](#42-get-apiv1dashboardprincipal)
   - [GET /api/v1/statistics](#43-get-apiv1statistics)
5. [Case Management (Manajemen Kasus)](#5-case-management-manajemen-kasus)
   - [GET /api/v1/cases](#51-get-apiv1cases)
   - [GET /api/v1/cases/{caseNumber}](#52-get-apiv1casescasenumber)
   - [POST /api/v1/cases/{caseNumber}/actions](#53-post-apiv1casescasenumberactions)
   - [POST /api/v1/cases/{caseNumber}/notes](#54-post-apiv1casescasenumbernotes)
   - [POST /api/v1/cases/{caseNumber}/risk](#55-post-apiv1casescasenumberrisk)
   - [POST /api/v1/cases/{caseNumber}/escalate](#56-post-apiv1casescasenumberescalate)
   - [POST /api/v1/cases/{caseNumber}/reassign](#57-post-apiv1casescasenumberreassign)
   - [POST /api/v1/cases/{caseNumber}/parent-involvement](#58-post-apiv1casescasenumberparent-involvement)
   - [POST /api/v1/cases/{caseNumber}/participants](#59-post-apiv1casescasenumberparticipants)
   - [POST /api/v1/cases/{caseNumber}/anonymous-reply](#510-post-apiv1casescasenumberanonymous-reply)
   - [GET /api/v1/cases/{caseNumber}/documents/{documentType}/{id}](#511-get-apiv1casescasenumberdocumentsdocumenttypeid)
6. [Notifications (Notifikasi)](#6-notifications-notifikasi)
   - [GET /api/v1/notifications](#61-get-apiv1notifications)
   - [POST /api/v1/notifications/{id}/read](#62-post-apiv1notificationsidread)
   - [POST /api/v1/notifications/read-selected](#63-post-apiv1notificationsread-selected)
   - [POST /api/v1/notifications/read-all](#64-post-apiv1notificationsread-all)
7. [Student Achievements & Search (Prestasi & Siswa)](#7-student-achievements--search-prestasi--siswa)
   - [GET /api/v1/achievements/categories](#71-get-apiv1achievementscategories)
   - [GET /api/v1/achievements/student/{nisn}](#72-get-apiv1achievementsstudentnisn)
   - [GET /api/v1/achievements](#73-get-apiv1achievements)
   - [POST /api/v1/achievements](#74-post-apiv1achievements)
   - [GET /api/v1/achievements/{id}](#75-get-apiv1achievementsid)
   - [PUT|PATCH|POST /api/v1/achievements/{id}](#76-putpatchpost-apiv1achievementsid)
   - [GET /api/v1/achievements/{id}/certificate](#77-get-apiv1achievementsidcertificate)
   - [GET /api/v1/students/search](#78-get-apiv1studentssearch)

---

## 1. Public Endpoints (Tanpa Token)

### 1.1. `GET /api/v1/public/schools`
Mengambil daftar sekolah untuk opsi dropdown pemilihan sekolah pada formulir pengaduan.

* **Controller**: `PublicReportController@schools`
* **Autentikasi**: Tidak (Publik)
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": [
        {
            "npsn": "10307412",
            "nama_sekolah": "SMP NEGERI 1 BUKITTINGGI",
            "jenjang": "SMP",
            "alamat_jalan": "Jl. Jenderal Sudirman No. 1",
            "status_sekolah": "NEGERI"
        },
        {
            "npsn": "10307413",
            "nama_sekolah": "SMP NEGERI 2 BUKITTINGGI",
            "jenjang": "SMP",
            "alamat_jalan": "Jl. Sudirman No. 10",
            "status_sekolah": "NEGERI"
        }
    ]
}
```

---

### 1.2. `GET /api/v1/public/categories`
Mengambil taksonomi kategori perundungan beserta daftar subkategori aktif.

* **Controller**: `PublicReportController@categories`
* **Autentikasi**: Tidak (Publik)
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "code": "CYBER",
            "name": "Cyberbullying",
            "description": "Perundungan melalui media digital",
            "status": true,
            "subcategories": [
                {
                    "id": 1,
                    "category_id": 1,
                    "code": "DIGITAL_THREAT",
                    "name": "Ancaman digital",
                    "default_risk_level": "HIGH",
                    "risk_score": 60,
                    "status": true
                }
            ]
        }
    ]
}
```

---

### 1.3. `POST /api/v1/public/reports`
Mengirimkan pengaduan perundungan baru dari masyarakat/siswa (bisa Anonim, Rahasia, atau Terbuka).

* **Controller**: `PublicReportController@createReport`
* **Autentikasi**: Tidak (Publik)
* **Content-Type**: `multipart/form-data` atau `application/json`
* **Request Body**:
  * `school_npsn` (string, required): NPSN sekolah tempat kejadian.
  * `reporter_role` (string, required): `VICTIM` | `WITNESS` | `PARENT` | `TEACHER` | `STUDENT` | `OTHER`.
  * `identity_mode` (string, required): `ANONYMOUS` | `CONFIDENTIAL` | `IDENTIFIED`.
  * `reporter_name` (string, required_unless identity_mode ANONYMOUS): Nama pelapor.
  * `reporter_contact` (string, optional): No HP/WhatsApp pelapor.
  * `category` (string, required): Kategori kejadian perundungan.
  * `subcategory` (string, required): Subkategori / bentuk spesifik perundungan.
  * `description` (string, required, min:10, max:5000): Cerita kronologi kejadian.
  * `evidences[]` (file[], optional, max:5 file, max:10MB per file: jpg, jpeg, png, webp, pdf, doc, docx, mp4, mov).
* **Response `201 Created`**:
```json
{
    "success": true,
    "message": "Laporan berhasil dibuat. Terima kasih telah berani bersuara!",
    "data": {
        "case_number": "SS-2026-000108",
        "report_number": "SS-2026-000108",
        "identity_mode": "ANONYMOUS",
        "category": "Cyberbullying",
        "risk_level": "HIGH",
        "status": "PENDING_RESPONSE",
        "anonymous_token": "A1B2C3D4E5F6",
        "submitted_at": "2026-11-27T10:00:00.000000Z",
        "target_response_hours": 24,
        "evidences_count": 1
    }
}
```
*(Catatan: `anonymous_token` hanya dikembalikan jika `identity_mode` adalah `ANONYMOUS`).*

---

### 1.4. `POST /api/v1/public/reports/track`
Melacak progres penanganan laporan menggunakan kode tiket laporan (`case_number`) atau token anonim (`anonymous_token`).

* **Controller**: `PublicReportController@trackReport`
* **Autentikasi**: Tidak (Publik)
* **Request Body**:
  ```json
  {
      "tracking_code": "A1B2C3D4E5F6"
  }
  ```
* **Response `200 OK` (Pencarian via Token Anonim)**:
```json
{
    "success": true,
    "data": {
        "case_number": "SS-2026-000108",
        "category": "Cyberbullying",
        "status": "UNDER_VERIFICATION",
        "status_label": "Dalam Verifikasi",
        "submitted_at": "2026-11-27 10:00:00",
        "is_anonymous": true,
        "has_active_channel": true
    }
}
```
* **Response `200 OK` (Pencarian via Nomor Kasus)**:
```json
{
    "success": true,
    "data": {
        "case_number": "SS-2026-000108",
        "category": "Cyberbullying",
        "status": "PENDING_RESPONSE",
        "status_label": "Menunggu Respons Awal",
        "submitted_at": "2026-11-27 10:00:00",
        "is_anonymous": false
    }
}
```

---

### 1.5. `GET /api/v1/public/anonymous/{token}/messages`
Mengambil riwayat percakapan dua arah antara pelapor anonim dan Guru BK.

* **Controller**: `PublicReportController@anonymousMessages`
* **Autentikasi**: Tidak (Validasi via Token pada URL)
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": {
        "case_number": "SS-2026-000108",
        "messages": [
            {
                "id": 1,
                "sender_type": "REPORTER",
                "message": "Halo Bu Guru BK, saya sangat takut pergi ke sekolah.",
                "created_at": "2026-11-27 10:05:00"
            },
            {
                "id": 2,
                "sender_type": "COUNSELOR",
                "message": "Tenang ya Nak, identitas kamu aman bersama kami.",
                "created_at": "2026-11-27 10:15:00"
            }
        ]
    }
}
```

---

### 1.6. `POST /api/v1/public/anonymous/{token}/messages`
Mengirimkan pesan balasan atau informasi tambahan dari pelapor anonim ke Guru BK.

* **Controller**: `PublicReportController@sendAnonymousMessage`
* **Autentikasi**: Tidak (Validasi via Token pada URL)
* **Request Body**:
  ```json
  {
      "message": "Ini bukti tangkapan layar akun media sosialnya bu."
  }
  ```
* **Response `201 Created`**:
```json
{
    "success": true,
    "message": "Pesan berhasil dikirim.",
    "data": {
        "id": 3,
        "sender_type": "REPORTER",
        "message": "Ini bukti tangkapan layar akun media sosialnya bu.",
        "created_at": "2026-11-27T10:20:00.000000Z"
    }
}
```

---

## 2. Authentication Endpoints

### 2.1. `POST /api/v1/auth/login`
Autentikasi akun Guru BK atau Kepala Sekolah dan menerbitkan Bearer Token (berlaku 30 hari).

* **Controller**: `AuthController@login`
* **Middleware**: `throttle:5,1`
* **Request Body**:
  ```json
  {
      "email": "guru.bk@school.test",
      "password": "password123"
  }
  ```
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Login berhasil.",
    "data": {
        "token": "4f89d31a5b8824e4d5885fbe7c8702abcdef1234567890abcdef12345678901234",
        "token_type": "Bearer",
        "expires_at": "2026-12-27T10:00:00.000000Z",
        "user": {
            "id": 5,
            "name": "Ratna Sari, S.Pd",
            "email": "guru.bk@school.test",
            "role": "COUNSELOR",
            "school_npsn": "10307412",
            "school_name": "SMP Negeri 1 Bukittinggi"
        }
    }
}
```

---

### 2.2. `POST /api/v1/auth/logout`
Mencabut (*revoke*) token Bearer yang sedang digunakan pada perangkat saat ini.

* **Controller**: `AuthController@logout`
* **Middleware**: `api.token`
* **Header**: `Authorization: Bearer <TOKEN>`
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Berhasil logout."
}
```

---

### 2.3. `POST /api/v1/auth/logout-all`
Mencabut seluruh sesi dan Bearer token yang aktif di semua perangkat milik pengguna tersebut.

* **Controller**: `AuthController@logoutAll`
* **Middleware**: `api.token`
* **Header**: `Authorization: Bearer <TOKEN>`
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Berhasil logout dari semua perangkat."
}
```

---

### 2.4. `POST /api/v1/auth/change-password`
Memperbarui kata sandi akun pengguna yang sedang login.

* **Controller**: `AuthController@changePassword`
* **Middleware**: `api.token`, `throttle:5,1`
* **Header**: `Authorization: Bearer <TOKEN>`
* **Request Body**:
  ```json
  {
      "current_password": "password123",
      "new_password": "newpassword123#",
      "new_password_confirmation": "newpassword123#"
  }
  ```
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Kata sandi berhasil diperbarui."
}
```

---

### 2.5. `POST /api/v1/auth/forgot-password`
Mengirimkan tautan reset kata sandi ke alamat email pengguna terdaftar.

* **Controller**: `AuthController@forgotPassword`
* **Middleware**: `throttle:5,1`
* **Request Body**:
  ```json
  {
      "email": "guru.bk@school.test"
  }
  ```
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Jika alamat email terdaftar, tautan reset password telah dikirimkan ke email Anda."
}
```

---

### 2.6. `POST /api/v1/auth/reset-password`
Mereset kata sandi menggunakan token verifikasi yang dikirimkan ke email (berlaku 60 menit).

* **Controller**: `AuthController@resetPassword`
* **Middleware**: `throttle:5,1`
* **Request Body**:
  ```json
  {
      "token": "64_karakter_token_dari_email",
      "email": "guru.bk@school.test",
      "password": "PasswordBaru123#",
      "password_confirmation": "PasswordBaru123#"
  }
  ```
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Kata sandi berhasil diperbarui. Silakan login kembali dengan kata sandi baru Anda."
}
```

---

## 3. User Profile

### 3.1. `GET /api/v1/me`
Mengambil informasi detail akun dan sekolah dari pengguna yang sedang terautentikasi.

* **Controller**: `AuthController@me`
* **Middleware**: `api.token`
* **Header**: `Authorization: Bearer <TOKEN>`
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": {
        "id": 5,
        "name": "Ratna Sari, S.Pd",
        "email": "guru.bk@school.test",
        "role": "COUNSELOR",
        "school_npsn": "10307412",
        "school_name": "SMP Negeri 1 Bukittinggi"
    }
}
```

---

## 4. Dashboard & Analytics

### 4.1. `GET /api/v1/dashboard`
Ringkasan metrik statistik kasus, peringatan SLA, distribusi kategori, dan 5 kasus terkini untuk Guru BK / Pihak Sekolah.

* **Controller**: `DashboardController@overview`
* **Middleware**: `api.token`
* **Header**: `Authorization: Bearer <TOKEN>`
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": {
        "counts": {
            "total": 24,
            "pending_response": 2,
            "under_verification": 4,
            "in_handling": 5,
            "resolved": 11,
            "closed": 2,
            "active_cases": 11
        },
        "sla": {
            "overdue": 1,
            "warning": 2
        },
        "categories": [
            {
                "category": "Cyberbullying",
                "count": 10
            },
            {
                "category": "Perundungan Fisik",
                "count": 8
            },
            {
                "category": "Perundungan Verbal",
                "count": 6
            }
        ],
        "recent_cases": [
            {
                "id": 14,
                "case_number": "SS-2026-000108",
                "category": "Cyberbullying",
                "risk_level": "HIGH",
                "status": "UNDER_VERIFICATION",
                "created_at": "2026-11-27 08:30:00",
                "sla_status": "ON_TIME",
                "response_deadline": "2026-11-28 08:30:00"
            }
        ]
    }
}
```

---

### 4.2. `GET /api/v1/dashboard/principal`
Dasbor monitoring khusus Kepala Sekolah untuk memantau performa Guru BK, kasus eskalasi, dan alert SLA.

* **Controller**: `DashboardController@principalMonitoring`
* **Middleware**: `api.token`
* **Header**: `Authorization: Bearer <TOKEN>`
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": {
        "overview": {
            "total_cases": 24,
            "active_cases": 11,
            "resolved_cases": 13,
            "high_risk_cases": 6,
            "escalated_cases": 3,
            "sla_overdue_cases": 1,
            "sla_warning_cases": 2
        },
        "counselor_workload": [
            {
                "counselor_name": "Ratna Sari, S.Pd",
                "active_cases": 6
            },
            {
                "counselor_name": "Ahmad Fauzi, S.Pd",
                "active_cases": 5
            }
        ],
        "recent_escalations": [
            {
                "case_number": "SS-2026-000108",
                "category": "Cyberbullying",
                "risk_level": "CRITICAL",
                "status": "IN_HANDLING",
                "escalation_type": "MANUAL",
                "reason": "Ancaman menyangkut keselamatan fisik korban",
                "escalated_by": "Ratna Sari, S.Pd",
                "created_at": "2026-11-27 09:00:00"
            }
        ],
        "sla_alerts": [
            {
                "case_number": "SS-2026-000107",
                "category": "Perundungan Fisik",
                "risk_level": "HIGH",
                "status": "PENDING_RESPONSE",
                "assigned_to": "Ratna Sari, S.Pd",
                "sla_status": "WARNING",
                "response_deadline": "2026-11-27 14:00:00"
            }
        ]
    }
}
```

---

### 4.3. `GET /api/v1/statistics`
Data analitik mendalam untuk visualisasi grafik (distribusi risiko, status kasus, tren bulanan, dan rasio kepatuhan SLA).

* **Controller**: `DashboardController@statistics`
* **Middleware**: `api.token`
* **Header**: `Authorization: Bearer <TOKEN>`
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": {
        "risk_distribution": {
            "LOW": 4,
            "MEDIUM": 12,
            "HIGH": 7,
            "CRITICAL": 1
        },
        "status_distribution": {
            "PENDING_RESPONSE": 2,
            "UNDER_VERIFICATION": 4,
            "IN_HANDLING": 5,
            "RESOLVED": 11,
            "CLOSED": 2
        },
        "monthly_trend": [
            {
                "month": "2026-09",
                "count": 7
            },
            {
                "month": "2026-10",
                "count": 11
            },
            {
                "month": "2026-11",
                "count": 6
            }
        ],
        "sla_compliance_rate": 92.5
    }
}
```

---

## 5. Case Management (Manajemen Kasus)

### 5.1. `GET /api/v1/cases`
Mengambil daftar kasus perundungan di sekolah terdaftar dengan filter dan paginasi.

* **Controller**: `CaseController@index`
* **Middleware**: `api.token`
* **Query Parameters**:
  * `status` (string, optional): `PENDING_RESPONSE` | `UNDER_VERIFICATION` | `IN_HANDLING` | `RESOLVED` | `CLOSED`.
  * `risk_level` (string, optional): `LOW` | `MEDIUM` | `HIGH` | `CRITICAL`.
  * `search` (string, optional): Pencarian berdasarkan nomor kasus, deskripsi, atau kategori.
  * `per_page` (integer, optional, default: 15, max: 100).
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": [
        {
            "id": 14,
            "case_number": "SS-2026-000108",
            "category": "Cyberbullying",
            "risk_level": "HIGH",
            "status": "UNDER_VERIFICATION",
            "assigned_to": "Ratna Sari, S.Pd",
            "opened_at": "2026-11-27 08:30:00",
            "created_at": "2026-11-27 08:30:00",
            "updated_at": "2026-11-27 09:15:00",
            "reporter_role": "VICTIM",
            "identity_mode": "CONFIDENTIAL",
            "description": "Kronologi kejadian perundungan di media sosial...",
            "sla_status": "ON_TIME",
            "response_deadline": "2026-11-28 08:30:00",
            "initial_response_at": "2026-11-27 09:00:00",
            "resolution_status": "ON_TIME",
            "resolution_deadline": "2026-12-11 09:00:00"
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 15,
        "total": 1
    }
}
```

---

### 5.2. `GET /api/v1/cases/{caseNumber}`
Detail lengkap kasus mencakup data pelapor, SLA, riwayat status, tindakan, catatan internal, berkas bukti, dokumen resolusi, pelibatan orang tua, pihak yang terlibat, dan pesan anonim.

* **Controller**: `CaseController@show`
* **Middleware**: `api.token`
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": {
        "case": {
            "id": 14,
            "case_number": "SS-2026-000108",
            "school_npsn": "10307412",
            "category": "Cyberbullying",
            "risk_level": "HIGH",
            "status": "UNDER_VERIFICATION",
            "assigned_to": "Ratna Sari, S.Pd",
            "opened_at": "2026-11-27 08:30:00",
            "resolved_at": null,
            "closed_at": null,
            "created_at": "2026-11-27 08:30:00",
            "updated_at": "2026-11-27 09:15:00",
            "reporter_role": "VICTIM",
            "identity_mode": "CONFIDENTIAL",
            "description": "Kronologi kejadian perundungan...",
            "submitted_at": "2026-11-27 08:30:00",
            "reporter_name": "Budi Siswa",
            "reporter_contact": "081234567890",
            "reporter_access_level": "CASE_RESTRICTED",
            "sla_status": "ON_TIME",
            "response_deadline": "2026-11-28 08:30:00",
            "initial_response_at": "2026-11-27 09:00:00",
            "resolution_status": "ON_TIME",
            "resolution_deadline": "2026-12-11 09:00:00"
        },
        "status_history": [
            {
                "id": 1,
                "case_id": 14,
                "old_status": "PENDING_RESPONSE",
                "new_status": "UNDER_VERIFICATION",
                "reason": "Verifikasi bukti tangkapan layar",
                "changed_by": "Ratna Sari, S.Pd",
                "created_at": "2026-11-27 09:00:00"
            }
        ],
        "actions": [
            {
                "id": 1,
                "case_id": 14,
                "action_type" : "VERIFICATION",
                "description": "Status kasus diperbarui menjadi UNDER VERIFICATION",
                "performed_by": "Ratna Sari, S.Pd",
                "created_at": "2026-11-27 09:00:00"
            }
        ],
        "notes": [
            {
                "id": 1,
                "case_id": 14,
                "note_type": "INTERNAL",
                "content": "Telah dilakukan pengecekan bukti tangkapan layar.",
                "visibility": "PRIVATE_BK",
                "created_by": "Ratna Sari, S.Pd",
                "created_at": "2026-11-27 09:05:00"
            }
        ],
        "evidences": [
            {
                "id": 1,
                "case_id": 14,
                "file_name": "screenshot.png",
                "file_path": "evidences/xxx.png",
                "mime_type": "image/png",
                "file_size": 102400,
                "uploaded_by": "Pelapor",
                "created_at": "2026-11-27 08:30:00"
            }
        ],
        "resolution_documents": [],
        "parent_involvements": [],
        "participants": [],
        "escalations": [],
        "anonymous_messages": []
    }
}
```

---

### 5.3. `POST /api/v1/cases/{caseNumber}/actions`
Memproses aksi penanganan kasus terpadu: pembaruan status, rekalkulasi target SLA resolusi, penambahan catatan, dan pengunggahan berkas bukti/dokumen penyelesaian.

* **Controller**: `CaseController@processAction`
* **Middleware**: `api.token`
* **Content-Type**: `multipart/form-data` atau `application/json`
* **Request Body**:
  * `status` (string, optional): `UNDER_VERIFICATION` | `IN_HANDLING` | `RESOLVED` | `CLOSED`.
  * `note_type` (string, optional): `INTERNAL` | `PARENT_COMMUNICATION` | `MEDIATION` | `COUNSELING` | `OTHER`.
  * `note_content` (string, optional, max:2000): Isi catatan penanganan.
  * `reason` (string, optional, max:500): Alasan perubahan status.
  * `document_type` (string, optional): `EVIDENCE` | `RESOLUTION`.
  * `document_file` (file, optional, max:10MB: jpg, jpeg, png, webp, pdf, doc, docx, mp4, mov).
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Aksi penanganan kasus berhasil diproses.",
    "data": {
        "case_number": "SS-2026-000108",
        "status": "UNDER_VERIFICATION",
        "updated_at": "2026-11-27 09:00:00"
    }
}
```

---

### 5.4. `POST /api/v1/cases/{caseNumber}/notes`
Menambahkan catatan kasus atau catatan konseling langsung tanpa mengubah status kasus.

* **Controller**: `CaseController@addNote`
* **Middleware**: `api.token`
* **Request Body**:
  ```json
  {
      "note_type": "COUNSELING",
      "content": "Siswa korban telah diberikan sesi konseling awal selama 45 menit."
  }
  ```
  *(Pilihan `note_type`: `INTERNAL` | `PARENT_COMMUNICATION` | `MEDIATION` | `COUNSELING` | `OTHER`).*
* **Response `201 Created`**:
```json
{
    "success": true,
    "message": "Catatan kasus berhasil disimpan.",
    "data": {
        "id": 2,
        "note_type": "COUNSELING",
        "content": "Siswa korban telah diberikan sesi konseling awal selama 45 menit.",
        "created_at": "2026-11-27T09:20:00.000000Z"
    }
}
```

---

### 5.5. `POST /api/v1/cases/{caseNumber}/risk`
Menilai matriks risiko kasus menggunakan 4 komponen penilaian (masing-masing skor 0–25). Sistem otomatis mengkalkulasi skor total dan memperbarui level risiko kasus serta batas waktu SLA.

* **Controller**: `CaseController@assessRisk`
* **Middleware**: `api.token`
* **Request Body**:
  ```json
  {
      "category_score": 20,
      "safety_score": 20,
      "repetition_score": 20,
      "impact_score": 20,
      "reason": "Ancaman menyangkut keselamatan fisik korban"
  }
  ```
  *(Skor: 0–25 `LOW`, 26–50 `MEDIUM`, 51–75 `HIGH`, 76–100 `CRITICAL`).*
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Penilaian risiko berhasil disimpan.",
    "data": {
        "case_number": "SS-2026-000108",
        "final_score": 80,
        "risk_level": "CRITICAL",
        "assessed_at": "2026-11-27T09:25:00.000000Z"
    }
}
```

---

### 5.6. `POST /api/v1/cases/{caseNumber}/escalate`
Eskalasi kasus penanganan ke pihak terkait (Kepala Sekolah, UPTD PPA, Dinas Pendidikan, Satgas PPKSP, atau Admin Kota).

* **Controller**: `CaseController@escalate`
* **Middleware**: `api.token`
* **Request Body**:
  ```json
  {
      "escalate_to": "CITY_PPA",
      "reason": "Kasus butuh pendampingan hukum dan psikologis UPTD PPA."
  }
  ```
  *(Pilihan `escalate_to`: `PRINCIPAL` (default) | `CITY_PPA` | `CITY_DISDIK` | `CITY_ADMIN` | `CITY_SATGAS`).*
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Kasus berhasil dieskalasikan kepada UPTD PPA Kota Bukittinggi.",
    "data": {
        "case_number": "SS-2026-000108",
        "escalated_to": "CITY_PPA",
        "notified_to": "UPTD PPA Kota Bukittinggi",
        "escalated_at": "2026-11-27T09:30:00.000000Z"
    }
}
```

---

### 5.7. `POST /api/v1/cases/{caseNumber}/reassign`
Mengalihkan penanggung jawab kasus (`assigned_to`) kepada Guru BK atau Kepala Sekolah lain di sekolah yang sama.

* **Controller**: `CaseController@reassign`
* **Middleware**: `api.token`
* **Request Body**:
  ```json
  {
      "counselor_id": 6,
      "reason": "Beban penanganan dialihkan karena kasus membutuhkan mediasi khusus."
  }
  ```
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Penanganan kasus dialihkan ke Ahmad Fauzi, S.Pd.",
    "data": {
        "case_number": "SS-2026-000108",
        "assigned_to": "Ahmad Fauzi, S.Pd"
    }
}
```

---

### 5.8. `POST /api/v1/cases/{caseNumber}/parent-involvement`
Mencatat atau memperbarui status pelibatan orang tua dalam proses penanganan kasus perundungan.

* **Controller**: `CaseController@updateParentInvolvement`
* **Middleware**: `api.token`
* **Request Body**:
  ```json
  {
      "parent_name": "Bapak Hendra",
      "parent_contact": "081234567890",
      "status": "CONTACTED",
      "reason": "Orang tua bersedia hadir untuk mediasi di sekolah besok pagi."
  }
  ```
  *(Pilihan `status`: `NOT_REQUIRED` | `PENDING` | `APPROVED` | `CONTACTED` | `COMPLETED`).*
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Pelibatan orang tua berhasil diperbarui."
}
```

---

### 5.9. `POST /api/v1/cases/{caseNumber}/participants`
Menambahkan pihak yang terlibat dalam kasus (korban, terduga pelaku, saksi) dengan lookup otomatis NISN siswa jika ada.

* **Controller**: `CaseController@addParticipant`
* **Middleware**: `api.token`
* **Request Body**:
  ```json
  {
      "participant_type": "ALLEGED_PERPETRATOR",
      "display_name": "Deni Pratama",
      "student_nisn": "0081234567",
      "identity_visibility": "CASE_RESTRICTED"
  }
  ```
  *(Pilihan `participant_type`: `REPORTER` | `VICTIM` | `ALLEGED_PERPETRATOR` | `WITNESS` | `OTHER`).*
* **Response `201 Created`**:
```json
{
    "success": true,
    "message": "Pihak terlibat berhasil ditambahkan.",
    "data": {
        "id": 1,
        "display_name": "Deni Pratama",
        "participant_type": "ALLEGED_PERPETRATOR"
    }
}
```

---

### 5.10. `POST /api/v1/cases/{caseNumber}/anonymous-reply`
Mengirimkan pesan balasan dari Guru BK kepada pelapor anonim pada saluran obrolan anonim kasus terkait.

* **Controller**: `CaseController@replyAnonymous`
* **Middleware**: `api.token`
* **Request Body**:
  ```json
  {
      "message": "Halo Nak, terima kasih atas informasinya. Besok pagi silakan datang ke ruang BK pada jam istirahat pertama."
  }
  ```
* **Response `201 Created`**:
```json
{
    "success": true,
    "message": "Pesan tanggapan berhasil dikirim ke pelapor anonim.",
    "data": {
        "id": 4,
        "sender_type": "COUNSELOR",
        "message": "Halo Nak, terima kasih atas informasinya. Besok pagi silakan datang ke ruang BK pada jam istirahat pertama.",
        "created_at": "2026-11-27T09:40:00.000000Z"
    }
}
```

---

### 5.11. `GET /api/v1/cases/{caseNumber}/documents/{documentType}/{id}`
Mengunduh atau menampilkan berkas bukti (`evidence`) atau berkas dokumen penyelesaian (`resolution`) kasus secara aman.

* **Controller**: `CaseController@downloadDocument`
* **Middleware**: `api.token`
* **Path Parameters**:
  * `documentType`: `evidence` atau `resolution`.
  * `id`: ID dari dokumen pada tabel `case_evidences` atau `case_resolution_documents`.
* **Response**: Stream berkas biner (File download / inline stream).
* **Response `404 Not Found` (jika tidak ditemukan)**:
```json
{
    "success": false,
    "message": "Dokumen tidak ditemukan."
}
```

---

## 6. Notifications (Notifikasi)

### 6.1. `GET /api/v1/notifications`
Mengambil daftar seluruh notifikasi sekolah untuk pengguna terautentikasi (diurutkan dari waktu terbaru) beserta total belum dibaca (`unread_count`).

* **Controller**: `NotificationController@index`
* **Middleware**: `api.token`
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "recipient_name": "Ratna Sari, S.Pd",
            "type": "NEW_REPORT",
            "title": "Laporan baru masuk",
            "message": "SS-2026-000108 menunggu respons awal dalam 1 × 24 jam.",
            "priority": "HIGH",
            "case_number": "SS-2026-000108",
            "read_at": null,
            "created_at": "2026-11-27 08:30:00",
            "updated_at": "2026-11-27 08:30:00"
        }
    ],
    "meta": {
        "unread_count": 1,
        "total_count": 1
    }
}
```

---

### 6.2. `POST /api/v1/notifications/{id}/read`
Menandai 1 baris notifikasi spesifik sebagai sudah dibaca.

* **Controller**: `NotificationController@read`
* **Middleware**: `api.token`
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Notifikasi berhasil ditandai sebagai dibaca.",
    "data": {
        "id": 1,
        "read_at": "2026-11-27T09:45:00.000000Z"
    }
}
```

---

### 6.3. `POST /api/v1/notifications/read-selected`
Menandai beberapa notifikasi terpilih sekaligus sebagai sudah dibaca.

* **Controller**: `NotificationController@readSelected`
* **Middleware**: `api.token`
* **Request Body**:
  ```json
  {
      "notification_ids": [1, 2, 3]
  }
  ```
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "3 notifikasi berhasil ditandai sebagai dibaca.",
    "data": {
        "marked_count": 3
    }
}
```

---

### 6.4. `POST /api/v1/notifications/read-all`
Menandai seluruh notifikasi sekolah yang belum dibaca menjadi sudah dibaca.

* **Controller**: `NotificationController@readAll`
* **Middleware**: `api.token`
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Semua notifikasi berhasil ditandai sebagai dibaca.",
    "data": {
        "marked_count": 5
    }
}
```

---

## 7. Student Achievements & Search (Prestasi & Siswa)

### 7.1. `GET /api/v1/achievements/categories`
Mengambil daftar kategori prestasi aktif untuk opsi dropdown pada form pencatatan prestasi siswa.

* **Controller**: `AchievementController@categories`
* **Middleware**: `api.token`
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "Sains & Robotik",
            "description": "Kompetisi sains, teknologi, dan robotik"
        },
        {
            "id": 2,
            "name": "Seni & Budaya",
            "description": "Festival seni, tari, dan musik"
        },
        {
            "id": 3,
            "name": "Olahraga",
            "description": "Kompetisi atletik dan cabang olahraga"
        }
    ]
}
```

---

### 7.2. `GET /api/v1/achievements/student/{nisn}`
Mengambil portofolio rekam jejak lengkap seluruh prestasi yang pernah diraih oleh satu siswa berdasarkan NISN.

* **Controller**: `AchievementController@studentProfile`
* **Middleware**: `api.token`
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": {
        "nisn": "0098765432",
        "student_name": "Ahmad Rabbani",
        "class_name": "8A",
        "total_achievements": 2,
        "total_points": 40,
        "highest_level": "KOTA",
        "highest_ranking": "Juara 1",
        "achievements": [
            {
                "id": 1,
                "school_npsn": "10307412",
                "created_by": 5,
                "category_id": 1,
                "semester_id": "20242",
                "nisn": "0098765432",
                "student_name": "Ahmad Rabbani",
                "class_name": "8A",
                "achievement_name": "Juara 1 Olimpiade Fisika",
                "achievement_level": "KOTA",
                "ranking": "Juara 1",
                "organizer": "Dinas Pendidikan Kota Bukittinggi",
                "achievement_date": "2026-05-10",
                "points": 20,
                "certificate_path": "achievements/certificates/cert_1.pdf",
                "photo_path": null,
                "created_at": "2026-11-27 10:00:00",
                "updated_at": "2026-11-27 10:00:00",
                "category": {
                    "id": 1,
                    "name": "Sains & Robotik"
                }
            }
        ]
    }
}
```

---

### 7.3. `GET /api/v1/achievements`
Mengambil daftar catatan prestasi siswa di sekolah dengan filter dan paginasi.

* **Controller**: `AchievementController@index`
* **Middleware**: `api.token`
* **Query Parameters**:
  * `category_id` (integer, optional): Filter ID kategori prestasi.
  * `achievement_level` (string, optional): `SEKOLAH` | `KECAMATAN` | `KOTA` | `PROVINSI` | `NASIONAL` | `INTERNASIONAL`.
  * `search` (string, optional): Pencarian berdasarkan nama siswa, NISN, atau nama prestasi.
  * `per_page` (integer, optional, default: 15, max: 100).
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "school_npsn": "10307412",
            "created_by": 5,
            "category_id": 1,
            "semester_id": "20242",
            "nisn": "0098765432",
            "student_name": "Ahmad Rabbani",
            "class_name": "8A",
            "achievement_name": "Juara 1 Olimpiade Fisika",
            "achievement_level": "KOTA",
            "ranking": "Juara 1",
            "organizer": "Dinas Pendidikan Kota Bukittinggi",
            "achievement_date": "2026-05-10",
            "points": 20,
            "certificate_path": "achievements/certificates/cert_1.pdf",
            "photo_path": null,
            "created_at": "2026-11-27 10:00:00",
            "updated_at": "2026-11-27 10:00:00",
            "category": {
                "id": 1,
                "name": "Sains & Robotik"
            }
        }
    ],
    "meta": {
        "current_page": 1,
        "last_page": 1,
        "per_page": 15,
        "total": 1
    }
}
```

---

### 7.4. `POST /api/v1/achievements`
Mencatat prestasi siswa baru beserta dokumen sertifikat dan foto dokumentasi.

* **Controller**: `AchievementController@store`
* **Middleware**: `api.token`
* **Content-Type**: `multipart/form-data` atau `application/json`
* **Request Body**:
  * `nisn` (string, required, max:20): NISN siswa.
  * `student_name` (string, required, max:255): Nama siswa.
  * `class_name` (string, optional, max:50): Nama kelas.
  * `semester_id` (string, optional, max:10): ID semester (contoh: `20242`).
  * `category_id` (integer, required): ID kategori prestasi.
  * `achievement_name` (string, required, max:255): Nama prestasi / kompetisi.
  * `achievement_level` (string, required): `SEKOLAH` | `KECAMATAN` | `KOTA` | `PROVINSI` | `NASIONAL` | `INTERNASIONAL`.
  * `ranking` (string, required, max:100): Peringkat (contoh: `Juara 1`, `Medali Perak`).
  * `organizer` (string, optional, max:255): Lembaga penyelenggara perlombaan.
  * `achievement_date` (date, required): Tanggal pencapaian prestasi (`YYYY-MM-DD`).
  * `points` (integer, optional): Poin prestasi (otomatis terhitung jika dikosongkan).
  * `certificate_file` (file, optional, max:5MB: pdf, jpg, jpeg, png).
  * `photo_file` (file, optional, max:5MB: jpg, jpeg, png).
* **Response `201 Created`**:
```json
{
    "success": true,
    "message": "Prestasi siswa berhasil ditambahkan.",
    "data": {
        "id": 1,
        "school_npsn": "10307412",
        "created_by": 5,
        "category_id": 1,
        "semester_id": "20242",
        "nisn": "0098765432",
        "student_name": "Ahmad Rabbani",
        "class_name": "8A",
        "achievement_name": "Juara 1 Olimpiade Fisika",
        "achievement_level": "KOTA",
        "ranking": "Juara 1",
        "organizer": "Dinas Pendidikan Kota Bukittinggi",
        "achievement_date": "2026-05-10",
        "points": 20,
        "certificate_path": "achievements/certificates/cert_1.pdf",
        "photo_path": null,
        "created_at": "2026-11-27T10:00:00.000000Z",
        "updated_at": "2026-11-27T10:00:00.000000Z"
    }
}
```

---

### 7.5. `GET /api/v1/achievements/{id}`
Mengambil detail satu data pencatatan prestasi siswa.

* **Controller**: `AchievementController@show`
* **Middleware**: `api.token`
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": {
        "id": 1,
        "school_npsn": "10307412",
        "created_by": 5,
        "category_id": 1,
        "semester_id": "20242",
        "nisn": "0098765432",
        "student_name": "Ahmad Rabbani",
        "class_name": "8A",
        "achievement_name": "Juara 1 Olimpiade Fisika",
        "achievement_level": "KOTA",
        "ranking": "Juara 1",
        "organizer": "Dinas Pendidikan Kota Bukittinggi",
        "achievement_date": "2026-05-10",
        "points": 20,
        "certificate_path": "achievements/certificates/cert_1.pdf",
        "photo_path": null,
        "created_at": "2026-11-27 10:00:00",
        "updated_at": "2026-11-27 10:00:00",
        "category": {
            "id": 1,
            "name": "Sains & Robotik"
        }
    }
}
```

---

### 7.6. `PUT|PATCH|POST /api/v1/achievements/{id}`
Memperbarui data pencatatan prestasi siswa yang sudah ada.

* **Controller**: `AchievementController@update`
* **Middleware**: `api.token`
* **Content-Type**: `multipart/form-data` atau `application/json`
* **Request Body**:
  * `category_id` (integer, required): ID kategori prestasi.
  * `achievement_name` (string, required, max:255): Nama prestasi.
  * `achievement_level` (string, required): Tingkat kompetisi.
  * `ranking` (string, required, max:100): Peringkat.
  * `organizer` (string, optional, max:255): Penyelenggara.
  * `achievement_date` (date, required): Tanggal prestasi.
  * `points` (integer, optional): Nilai poin.
  * `class_name` (string, optional): Kelas.
  * `semester_id` (string, optional): Semester.
  * `certificate_file` (file, optional, max:5MB: pdf, jpg, jpeg, png).
  * `photo_file` (file, optional, max:5MB: jpg, jpeg, png).
* **Response `200 OK`**:
```json
{
    "success": true,
    "message": "Prestasi siswa berhasil diperbarui.",
    "data": {
        "id": 1,
        "school_npsn": "10307412",
        "created_by": 5,
        "category_id": 1,
        "semester_id": "20242",
        "nisn": "0098765432",
        "student_name": "Ahmad Rabbani",
        "class_name": "8A",
        "achievement_name": "Juara 1 Olimpiade Fisika Tingkat Kota",
        "achievement_level": "KOTA",
        "ranking": "Juara 1 Emas",
        "organizer": "Dinas Pendidikan Kota Bukittinggi",
        "achievement_date": "2026-05-10",
        "points": 20,
        "certificate_path": "achievements/certificates/cert_1.pdf",
        "photo_path": null,
        "created_at": "2026-11-27 10:00:00",
        "updated_at": "2026-11-27 10:30:00",
        "category": {
            "id": 1,
            "name": "Sains & Robotik"
        }
    }
}
```

---

### 7.7. `GET /api/v1/achievements/{id}/certificate`
Mengunduh atau menampilkan berkas sertifikat prestasi siswa secara aman.

* **Controller**: `AchievementController@downloadCertificate`
* **Middleware**: `api.token`
* **Response**: Stream berkas biner (PDF/Image stream).
* **Response `404 Not Found` (jika tidak ditemukan)**:
```json
{
    "success": false,
    "message": "Berkas sertifikat tidak ditemukan."
}
```

---

### 7.8. `GET /api/v1/students/search`
Mencari data siswa (nama / NISN) yang terdaftar di sekolah melalui integrasi AConnect Dapodik (dengan fallback riwayat lokal).

* **Controller**: `AchievementController@searchStudents`
* **Middleware**: `api.token`
* **Query Parameter**:
  * `query` (string, required, min: 2 karakter): Nama siswa atau NISN yang dicari.
* **Response `200 OK`**:
```json
{
    "success": true,
    "data": [
        {
            "nisn": "0098765432",
            "name": "Ahmad Rabbani",
            "class_name": "8A",
            "gender": "L"
        },
        {
            "nisn": "0098765433",
            "name": "Ahmad Fauzi",
            "class_name": "8B",
            "gender": "L"
        }
    ]
}
```
