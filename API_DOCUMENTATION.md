# Dokumentasi API — Kanban KPI (`task_references` & `clients`)

Dokumentasi akses REST API untuk modul autentikasi, **Task References** (`task_references`), dan **Clients** (`clients`) menggunakan **Laravel Sanctum (Bearer Token)**.

---

## Informasi Umum

- **Base URL**: `https://<domain-anda>/api` (contoh lokal: `http://kanban-kpi.test/api` atau `http://127.0.0.1:8000/api`)
- **Format Data**: JSON
- **Header Wajib**:
  - Semua request: `Accept: application/json`
  - Request dengan body JSON (`POST`, `PUT`, `PATCH`): `Content-Type: application/json`
  - Endpoint terproteksi: `Authorization: Bearer <token>`

### Ringkasan HTTP Status Code

| Status | Arti |
| --- | --- |
| `200 OK` | Request berhasil (`GET`, `PUT`, `PATCH`, `DELETE`, `POST /login`, `POST /logout`, `POST /restore`) |
| `201 Created` | Resource baru berhasil dibuat (`POST /task-references`, `POST /clients`) |
| `401 Unauthorized` | Token tidak dikirim, tidak valid, atau kredensial login salah |
| `403 Forbidden` | Akun user berstatus nonaktif (`is_active = false`) |
| `404 Not Found` | Data tidak ditemukan (atau client sudah di-soft-delete) |
| `422 Unprocessable Entity` | Validasi input gagal |

---

## 1. Autentikasi (Laravel Sanctum)

Semua endpoint CRUD `task-references` dan `clients` membutuhkan header `Authorization: Bearer <token>` yang didapat dari endpoint login. Selama user memiliki token yang valid dan berstatus aktif, semua endpoint dapat diakses oleh role apa pun.

### 1.1 Login (Mendapatkan Bearer Token)

`POST /api/login` *(tidak memerlukan token)*

**Request Body:**

| Field | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `email` | string | Ya | Email user terdaftar |
| `password` | string | Ya | Password user |
| `device_name` | string | Tidak | Nama perangkat/integrasi (maks 255 karakter, default: `api-token`) |

**Contoh Request (`curl`):**

```bash
curl -X POST http://kanban-kpi.test/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "manager@kpi.test",
    "password": "password",
    "device_name": "external-importer"
  }'
```

**Response `200 OK`:**

```json
{
  "token": "1|aBcDeFgHiJkLmNoPqRsTuVwXyZ1234567890",
  "token_type": "Bearer",
  "user": {
    "id": 2,
    "name": "Manager Tax",
    "email": "manager@kpi.test",
    "position_name": null,
    "is_active": true,
    "division_id": 1,
    "division": {
      "id": 1,
      "name": "Tax"
    },
    "roles": ["manager"]
  }
}
```

**Response Error:**
- `401 Unauthorized`: `{ "message": "The provided credentials are incorrect." }`
- `403 Forbidden`: `{ "message": "Your account is inactive." }`

---

### 1.2 Profil User Aktif

`GET /api/me` *(alias: `GET /api/user`)* — **Auth Required**

```bash
curl -X GET http://kanban-kpi.test/api/me \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Response `200 OK`:**

```json
{
  "data": {
    "id": 2,
    "name": "Manager Tax",
    "email": "manager@kpi.test",
    "position_name": null,
    "is_active": true,
    "division_id": 1,
    "division": {
      "id": 1,
      "name": "Tax"
    },
    "roles": ["manager"]
  }
}
```

---

### 1.3 Logout (Revoke Token Aktif)

`POST /api/logout` — **Auth Required**

```bash
curl -X POST http://kanban-kpi.test/api/logout \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Response `200 OK`:**

```json
{
  "message": "Logged out successfully."
}
```

---

## 2. Modul `task_references`

Mengelola data master SOP / referensi tugas pada tabel `task_references`. Semua endpoint membutuhkan `Authorization: Bearer <token>`.

### Struktur Object `TaskReference`

| Field | Tipe | Keterangan |
| --- | --- | --- |
| `id` | integer | ID task reference |
| `division_id` | integer \| null | ID divisi terkait (opsional) |
| `division` | object \| null | Objek `{ "id": int, "name": string }` |
| `title` | string | Judul task reference (maks 255 karakter) |
| `description` | string \| null | Deskripsi SOP/tugas |
| `task_type` | string | Tipe tugas: `Client` atau `Internal` |
| `default_difficulty_points` | integer | Poin kesulitan default (`>= 0`) |
| `tasks_count` | integer | Jumlah task yang memakai referensi ini |
| `created_at` | string (ISO 8601) | Waktu dibuat |
| `updated_at` | string (ISO 8601) | Waktu diperbarui |

---

### 2.1 List Task References

`GET /api/task-references`

**Query Parameters (opsional):**

| Parameter | Tipe | Keterangan |
| --- | --- | --- |
| `search` | string | Pencarian pada `title` atau `description` |
| `task_type` | string | Filter tipe: `Client` atau `Internal` |
| `division_id` | integer \| `null` | Filter divisi berdasarkan ID, atau `null` untuk yang tanpa divisi |
| `sort_by` | string | Kolom urut: `id`, `title`, `task_type`, `default_difficulty_points`, `created_at` *(default)*, `updated_at` |
| `sort_dir` | string | Arah urut: `asc` atau `desc` *(default)* |
| `per_page` | integer | Jumlah data per halaman (`1`–`100`, default: `15`) |
| `page` | integer | Nomor halaman |

**Contoh Request:**

```bash
curl -X GET "http://kanban-kpi.test/api/task-references?task_type=Client&search=PPN&per_page=10" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Response `200 OK`:**

```json
{
  "data": [
    {
      "id": 1,
      "division_id": 1,
      "division": {
        "id": 1,
        "name": "Tax"
      },
      "title": "SPT Masa PPN",
      "description": "Persiapan dan pelaporan SPT Masa PPN.",
      "task_type": "Client",
      "default_difficulty_points": 30,
      "tasks_count": 4,
      "created_at": "2026-12-03T08:40:00+00:00",
      "updated_at": "2026-12-03T08:40:00+00:00"
    }
  ],
  "links": {
    "first": "http://kanban-kpi.test/api/task-references?page=1",
    "last": "http://kanban-kpi.test/api/task-references?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 10,
    "to": 1,
    "total": 1
  }
}
```

---

### 2.2 Detail Task Reference

`GET /api/task-references/{id}`

```bash
curl -X GET http://kanban-kpi.test/api/task-references/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Response `200 OK`:**

```json
{
  "data": {
    "id": 1,
    "division_id": 1,
    "division": {
      "id": 1,
      "name": "Tax"
    },
    "title": "SPT Masa PPN",
    "description": "Persiapan dan pelaporan SPT Masa PPN.",
    "task_type": "Client",
    "default_difficulty_points": 30,
    "tasks_count": 4,
    "created_at": "2026-12-03T08:40:00+00:00",
    "updated_at": "2026-12-03T08:40:00+00:00"
  }
}
```

---

### 2.3 Tambah Task Reference

`POST /api/task-references`

**Request Body:**

| Field | Tipe | Wajib | Validasi |
| --- | --- | --- | --- |
| `title` | string | Ya | Maksimal 255 karakter |
| `description` | string \| null | Tidak | Teks deskripsi |
| `task_type` | string | Ya | Harus `Client` atau `Internal` |
| `division_id` | integer \| null | Tidak | Harus ada di tabel `divisions.id` |
| `default_difficulty_points` | integer | Tidak | Bilangan bulat `>= 0` (default DB: `0`) |

**Contoh Request:**

```bash
curl -X POST http://kanban-kpi.test/api/task-references \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{
    "division_id": 1,
    "title": "SPT Tahunan Badan",
    "description": "Penyusunan SPT Tahunan Badan beserta lampiran.",
    "task_type": "Client",
    "default_difficulty_points": 150
  }'
```

**Response `201 Created`:** Mengembalikan objek `{ "data": { ... } }`.

---

### 2.4 Update Task Reference

`PUT /api/task-references/{id}` atau `PATCH /api/task-references/{id}`

Semua field bersifat opsional pada update parsial (`sometimes`), namun jika dikirim harus memenuhi aturan validasi yang sama dengan create.

```bash
curl -X PATCH http://kanban-kpi.test/api/task-references/1 \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{
    "default_difficulty_points": 45
  }'
```

**Response `200 OK`:** Mengembalikan objek `{ "data": { ... } }` terbaru.

---

### 2.5 Hapus Task Reference

`DELETE /api/task-references/{id}`

```bash
curl -X DELETE http://kanban-kpi.test/api/task-references/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Response `200 OK`:**

```json
{
  "message": "Task reference deleted successfully."
}
```

---

## 3. Modul `clients`

Mengelola data master client pada tabel `clients` (mendukung `SoftDeletes`). Semua endpoint membutuhkan `Authorization: Bearer <token>`.

### Struktur Object `Client`

| Field | Tipe | Keterangan |
| --- | --- | --- |
| `id` | integer | ID client |
| `name` | string | Nama client (maks 255 karakter) |
| `code` | string | Kode unik client (maks 50 karakter) |
| `grade` | string | Grade client (`A`, `B`, `C`, `D`, `E`, `F`, mengacu ke tabel `grade_multipliers`) |
| `tasks_count` | integer | Jumlah task yang terkait dengan client ini |
| `created_at` | string (ISO 8601) | Waktu dibuat |
| `updated_at` | string (ISO 8601) | Waktu diperbarui |
| `deleted_at` | string (ISO 8601) \| null | Waktu soft delete (`null` jika aktif) |

---

### 3.1 List Clients

`GET /api/clients`

**Query Parameters (opsional):**

| Parameter | Tipe | Keterangan |
| --- | --- | --- |
| `search` | string | Pencarian pada `name` atau `code` |
| `grade` | string | Filter grade (misal: `A`, `B`, `C`) |
| `trashed` | string | `with` (sertakan data terhapus) atau `only` (hanya data terhapus) |
| `sort_by` | string | Kolom urut: `id`, `name`, `code`, `grade`, `created_at` *(default)*, `updated_at` |
| `sort_dir` | string | Arah urut: `asc` atau `desc` *(default)* |
| `per_page` | integer | Jumlah data per halaman (`1`–`100`, default: `15`) |
| `page` | integer | Nomor halaman |

**Contoh Request:**

```bash
curl -X GET "http://kanban-kpi.test/api/clients?grade=A&search=Megah" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Response `200 OK`:**

```json
{
  "data": [
    {
      "id": 1,
      "name": "PT Megah Sejahtera",
      "code": "CL-001",
      "grade": "A",
      "tasks_count": 3,
      "created_at": "2026-12-03T08:40:00+00:00",
      "updated_at": "2026-12-03T08:40:00+00:00",
      "deleted_at": null
    }
  ],
  "links": {
    "first": "http://kanban-kpi.test/api/clients?page=1",
    "last": "http://kanban-kpi.test/api/clients?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 15,
    "to": 1,
    "total": 1
  }
}
```

---

### 3.2 Detail Client

`GET /api/clients/{id}`

```bash
curl -X GET http://kanban-kpi.test/api/clients/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Response `200 OK`:** Mengembalikan objek `{ "data": { ... } }`.

---

### 3.3 Tambah Client

`POST /api/clients`

**Request Body:**

| Field | Tipe | Wajib | Validasi |
| --- | --- | --- | --- |
| `name` | string | Ya | Maksimal 255 karakter |
| `code` | string | Ya | Maksimal 50 karakter, unik di tabel `clients.code` |
| `grade` | string | Ya | Harus salah satu grade yang terdaftar di `grade_multipliers` (fallback `A`–`F` jika tabel multiplier kosong) |

**Contoh Request:**

```bash
curl -X POST http://kanban-kpi.test/api/clients \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{
    "name": "PT Nusantara Jaya",
    "code": "CL-010",
    "grade": "A"
  }'
```

**Response `201 Created`:** Mengembalikan objek `{ "data": { ... } }`.

---

### 3.4 Update Client

`PUT /api/clients/{id}` atau `PATCH /api/clients/{id}`

Mendukung update parsial (`sometimes`). Validasi `code` unik akan otomatis mengabaikan record client yang sedang diupdate.

```bash
curl -X PUT http://kanban-kpi.test/api/clients/1 \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{
    "name": "PT Nusantara Jaya Tbk",
    "code": "CL-010",
    "grade": "B"
  }'
```

**Response `200 OK`:** Mengembalikan objek `{ "data": { ... } }`.

---

### 3.5 Hapus Client (Soft Delete)

`DELETE /api/clients/{id}`

```bash
curl -X DELETE http://kanban-kpi.test/api/clients/1 \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Response `200 OK`:**

```json
{
  "message": "Client deleted successfully."
}
```

---

### 3.6 Restore Client yang Terhapus

`POST /api/clients/{id}/restore`

```bash
curl -X POST http://kanban-kpi.test/api/clients/1/restore \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <token>"
```

**Response `200 OK`:** Mengembalikan objek `{ "data": { ... } }` dengan `deleted_at: null`.

---

## 4. Contoh Response Error Validasi (`422`)

Jika input tidak valid (misalnya `code` duplikat atau `grade` tidak sesuai), API akan mengembalikan status `422 Unprocessable Entity`:

```json
{
  "message": "The code has already been taken. (and 1 more error)",
  "errors": {
    "code": [
      "The code has already been taken."
    ],
    "grade": [
      "The selected grade is invalid."
    ]
  }
}
```
