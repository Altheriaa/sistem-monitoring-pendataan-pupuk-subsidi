# Dokumentasi Sementara — Aplikasi Pupuk Subsidi (UD. Rahma Tani)

> Status: **sementara** (31 Desember 2026). Seluruh kode Fase 0–6 dari `implementation.md` sudah diimplementasikan dan lulus 38 tes otomatis. Pemeriksaan manual di browser belum dilakukan.
> Acuan: `PRD.md` (F01–F18) dan `implementation.md`.

## 1. Stack & Versi

| Komponen | Versi |
|---|---|
| PHP | 8.3.12 |
| Laravel | `laravel/framework` 13.50.0 |
| Filament | `filament/filament` 5.12.7 |
| Permission | `spatie/laravel-permission` 8.6.7 |
| Activity Log | `spatie/laravel-activitylog` 4.12.3 |
| Excel | `maatwebsite/excel` 4.0.8 |
| Testing | `phpunit/phpunit` 12.5.52 |
| Database | MySQL (`sistem_pendataan_monitoring_pupuk_subsidi`, tes: `sistem_pupuk_test`) |

## 2. Cara Menjalankan

```bash
# 1. Migrasi & seed data master + akun admin
php artisan migrate --seed

# 2. (Opsional) Seed data demo samaran (Desa, Kelompok, 5 petani, 1 akun petani)
php artisan db:seed --class=DemoSeeder

# 3. Jalankan server lokal
php artisan serve
```

> **Catatan:** Jangan memasukkan data asli petani ke seeder atau repository. `DemoSeeder` hanya memakai nama dan NIK samaran.

## 3. Autentikasi & Akun Default

Kedua panel memakai **username** (bukan email) lewat halaman kustom `App\Filament\Auth\LoginUsername`.

| Panel | URL Login | URL Daftar | Role yang Diizinkan |
|---|---|---|---|
| Admin | `/admin/login` | — | `admin_kios` |
| Petani | `/petani/login` | `/petani/register` | `petani`, `ketua_kelompok` |

**Akun default:**
- **Admin Kios:** username `admin`, password `password` (bisa diubah lewat `ADMIN_PASSWORD` di `.env` sebelum seeding).
- **Petani Demo** (setelah menjalankan `DemoSeeder`): username `3300000000000001`, password `password`.

**Pendaftaran petani baru (`/petani/register`):**
- Memakai NIK (16 digit) sebagai username.
- Akun dibuat dengan `is_active = false` dan langsung di-logout.
- Admin mencocokkan NIK dan mengaktifkan akun lewat menu **Pengaturan → Akun**.
- Akun nonaktif ditolak oleh `User::canAccessPanel()`.

## 4. Peta Fitur & Rute

### Panel Admin (`/admin`)

| Menu / Halaman | Rute | Kode PRD | Fungsi |
|---|---|---|---|
| Desa | `/admin/desas` | F04 | CRUD desa |
| Jenis pupuk | `/admin/jenis-pupuks` | F04 | CRUD jenis pupuk (default: Urea, NPK, NPK Formula, Organik, ZA) |
| Kelompok tani | `/admin/kelompok-tanis` | F04 | CRUD kelompok tani & penunjukan ketua |
| Petani | `/admin/petanis` | F04 | CRUD petani (NIK disamarkan di tabel) |
| Akun | `/admin/users` | F03, F09 | Kelola akun, role, relasi petani, aktivasi pendaftaran |
| Input RDKK | `/admin/input-rdkk` | F05 | Input manual per kelompok (Repeater) + unggah foto RDKK |
| Import RDKK Excel | `/admin/import-rdkk` | F05 | Impor `.xlsx`/`.xls`/`.csv` dengan pratinjau & validasi |
| Alokasi resmi | `/admin/alokasis` | F18 | Edit `alokasi_kg` per petani + aksi **Salin dari kebutuhan** |
| Penebusan | `/admin/penebusans` | F06, F07, F12 | Catat tebus, unggah foto nota, tanggapi sanggahan, batalkan |
| Log perubahan | `/admin/log-perubahan` | F07 | Audit log (`spatie/laravel-activitylog`) |
| Pengajuan | `/admin/pengajuans` | F17 | Verifikasi akhir pengajuan masuk kelompok / kuota |
| Laporan | `/admin/laporan` | F08 | Filter per tahun/desa/kelompok + ekspor Excel |

### Panel Petani (`/petani`)

| Menu / Halaman | Rute | Kode PRD | Role | Fungsi |
|---|---|---|---|---|
| Beranda | `/petani` | F10 | Semua | Ringkasan alokasi, terpakai, sisa per tahun & MT |
| Riwayat penebusan | `/petani/riwayat` | F11, F12 | Semua | Riwayat tebus + aksi **Sesuai** / **Tidak sesuai** |
| Pengajuan saya | `/petani/pengajuan` | F13, F14 | Semua | Buat & pantau pengajuan masuk kelompok / kuota |
| Persetujuan kelompok | `/petani/persetujuan` | F16 | `ketua_kelompok` | Setujui / tolak pengajuan kelompok yang diketuai |
| Kelompok saya | `/petani/kelompok-saya` | F15 | `ketua_kelompok` | Daftar anggota & rekap luas/kebutuhan kelompok |

Halaman `/` masih menampilkan `welcome` bawaan Laravel (`routes/web.php`).

## 5. Struktur Kode Utama

```text
app/
├── Enums/
│   ├── JenisStatusPenebusan.php   # tercatat, dikonfirmasi, disanggah, dibatalkan
│   └── StatusPengajuan.php        # diajukan, disetujui_ketua, disetujui, ditolak
├── Exports/
│   └── LaporanExport.php          # ekspor Excel laporan
├── Filament/
│   ├── Auth/                      # LoginUsername, RegisterPetani
│   ├── Admin/                     # Pages (InputRdkk, ImportRdkk, Laporan) & Resources
│   └── Petani/                    # Pages (Beranda, KelompokSaya) & Resources
├── Models/                        # 1 model per tabel (User, Desa, KelompokTani, Petani,
│                                  # JenisPupuk, Pengaturan, DokumenRdkk, Keanggotaan,
│                                  # Rdkk, Alokasi, Penebusan, Pengajuan, Verifikasi)
├── Policies/                      # AlokasiPolicy, PenebusanPolicy, PengajuanPolicy, PetaniPolicy
├── Providers/Filament/            # AdminPanelProvider, PetaniPanelProvider
└── Services/
    ├── ImportRdkkService.php      # baca Excel, normalisasi angka ID, validasi, simpan
    ├── LaporanService.php         # agregasi per petani & jenis pupuk
    ├── PenebusanService.php       # catat (lockForUpdate), batal, konfirmasi, sanggah
    └── PengajuanService.php       # alur pengajuan petani → ketua → admin
```

## 6. Database & Aturan Bisnis Inti

### Ringkasan Tabel

- **Master:** `pengaturan`, `desa`, `jenis_pupuk`, `petani`, `kelompok_tani`, `users` (`username` & `petani_id` unik, `email` nullable, `is_active`).
- **RDKK & Alokasi:** `dokumen_rdkk` → `rdkk` ← `keanggotaan` → `alokasi` (`kebutuhan_kg`, `alokasi_kg` nullable).
- **Transaksi:** `penebusan` (menyimpan `alasan` batal, `alasan_sanggah`, dan `penjelasan` admin).
- **Pengajuan:** `pengajuan` (`detail` JSON) → `verifikasi` (`tahap`: ketua/admin).
- **Sistem:** `permissions`/`roles` (Spatie), `activity_log` (Spatie), `notifications`, `sessions`, `cache`, `jobs`.

### Logika Penting

1. **Sisa pupuk:** `alokasi_kg - sum(penebusan.jumlah_kg where status != 'dibatalkan')`. Jika `alokasi_kg` null, status tampil "Belum ditetapkan" dan tidak bisa ditebus.
2. **Penebusan (`PenebusanService`):**
   - Berjalan dalam `DB::transaction` dengan `lockForUpdate()` pada baris `alokasi`.
   - Menolak jumlah `< 1`, melebihi sisa, atau `no_bukti` duplikat pada alokasi yang sama (penebusan berstatus `dibatalkan` diabaikan).
   - Alur status: `tercatat` → `dikonfirmasi` | `disanggah`. Admin dapat menanggapi `disanggah` → `tercatat` (dengan `penjelasan`) atau membatalkan (`dibatalkan` dengan `alasan`).
   - Penebusan `disanggah` tetap mengurangi sisa sampai diselesaikan admin.
   - Tidak ada hapus fisik transaksi; koreksi dilakukan dengan batalkan lalu input ulang.
3. **Import RDKK (`ImportRdkkService`):**
   - Kolom Excel: `nik, nama, luas_ha, urea_mt1, urea_mt2, urea_mt3, npk_mt1, ..., za_mt3` (opsional: `subsektor`).
   - Sel dibaca sebagai teks; NIK wajib 16 digit dan tidak boleh dobel.
   - Format angka Indonesia: `1,000` pada luas = `1.0` ha; `1.000` pada pupuk = `1000` kg.
   - MT bernilai `0` tidak disimpan. Impor ulang tidak menimpa `alokasi_kg` yang sudah diisi.
   - **Penyimpangan sementara dari rencana:** jika `total_kertas` dikosongkan seluruhnya, dokumen langsung disimpan sebagai `final`. Jika diisi dan tidak cocok dengan hitungan, dokumen disimpan sebagai `draf`.
4. **Pengajuan (`PengajuanService`):**
   - Alur: `diajukan` → `disetujui_ketua` → `disetujui` (atau `ditolak` di tahap mana pun dengan alasan wajib).
   - Jika kelompok belum memiliki ketua (`ketua_id` null), admin boleh menyetujui langsung dari `diajukan`.
   - Pengajuan `kelompok` yang disetujui otomatis membuat baris `keanggotaan`.
5. **Keamanan & Privasi:**
   - File foto RDKK, impor Excel, dan foto nota disimpan di disk `local` (`visibility('private')`).
   - NIK disamarkan (`1234********5678`) di daftar petani, pratinjau impor, dan laporan.
   - Perubahan `Alokasi` dan `Penebusan` dicatat di `activity_log`.
   - Akses data dibatasi query per `petani_id` / `ketua_id` dan Laravel Policy.

## 7. Pengujian

```bash
php artisan test --compact
```

- Database tes memakai **MySQL** (`sistem_pupuk_test`) di `phpunit.xml` karena ekstensi SQLite tidak tersedia di PHP mesin ini.
- File tes (`tests/Feature/`):
  - `AksesTest.php` — batasan policy & akses panel
  - `ImportRdkkServiceTest.php` — contoh kelompok 1 & 2, draf/final, validasi NIK, format angka Indonesia, MT nol
  - `LaporanTest.php` — agregasi laporan, akses halaman laporan & ketua
  - `PendaftaranPetaniTest.php` — registrasi nonaktif & validasi NIK
  - `PanelFilamentTest.php` — render halaman admin, input RDKK manual, beranda & sanggahan petani
  - `PenebusanServiceTest.php` — batas sisa, input beruntun, alokasi kosong, no bukti dobel, pembatalan, sanggahan, log
  - `PengajuanServiceTest.php` — alur ketua → admin, pembatasan ketua kelompok lain, penolakan beralasan, duplikasi
- Hasil terakhir: **38 passed, 115 assertions**.

## 8. Hal yang Belum Selesai / Perlu Ditindaklanjuti

1. **Pemeriksaan manual di browser** — seluruh alur UI desktop & HP belum dicoba langsung.
2. **Uji concurrency** — baru diuji input beruntun, belum dua request paralel sungguhan pada alokasi yang sama.
3. **Black Box, UAT, dan SUS** — belum dilaksanakan.
4. **Pertanyaan terbuka di `PRD.md`** belum diputuskan:
   - Alokasi per MT atau per tahun? *(Saat ini: per MT.)*
   - Sisa MT 1 bisa ditebus di MT 2 atau tidak? *(Saat ini: terpisah per MT.)*
   - Perlakuan lahan > 2 ha.
   - Arti angka yang dicoret di lembar RDKK kertas.
   - Ketersediaan file Excel/PDF dari dinas/PPL.
5. **Keamanan produksi** — ganti password default `admin` lewat `ADMIN_PASSWORD` sebelum deploy.
6. **Halaman utama `/`** — masih memakai halaman `welcome` bawaan Laravel (belum diarahkan ke landing/login).
