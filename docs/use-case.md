# Spesifikasi Use Case — Aplikasi Pendataan dan Monitoring Penyaluran Pupuk Subsidi

> **Lingkup:** UD. Rahma Tani  
> **Acuan:** [PRD.md](../PRD.md) (F01–F18) & [implementation.md](../implementation.md)

Dokumen ini menjabarkan aktor, diagram use case, matriks keterlacakan ke PRD, serta skenario rinci setiap use case berdasarkan implementasi sistem saat ini.

---

## 1. Aktor

| Aktor | Role / Identitas | Deskripsi & Batasan Akses |
|---|---|---|
| **Tamu (Calon Petani)** | Belum login | Mengakses halaman pendaftaran `/petani/register` untuk mendaftarkan akun berbasis NIK. |
| **Pengguna (Umum)** | Semua akun aktif | Abstraksi untuk akun terautentikasi (`Admin Kios`, `Petani`, `Ketua Kelompok`) yang dapat login, logout, dan membaca notifikasi. |
| **Admin Kios** | `admin_kios` | Mengelola data master, akun, RDKK, alokasi resmi, penebusan, verifikasi akhir pengajuan, log perubahan, dan laporan seluruh desa di panel `/admin`. |
| **Petani** | `petani` | Melihat alokasi dan sisa pupuk sendiri, melihat riwayat tebus, mengonfirmasi atau menyanggah penebusan, serta mengajukan masuk kelompok/kuota di panel `/petani`. |
| **Ketua Kelompok** | `ketua_kelompok` | Melihat rekap anggota kelompok yang diketuai dan memverifikasi tahap pertama pengajuan petani pada kelompoknya di panel `/petani`. Satu akun dapat memiliki role `petani` sekaligus `ketua_kelompok`. |

> **Catatan:** Penyuluh Pertanian Lapangan (PPL) bukan aktor langsung di sistem. Jika ada hasil pemeriksaan PPL, Admin Kios mencatatnya pada kolom catatan saat verifikasi pengajuan.

---

## 2. Diagram Use Case

### 2.1 Ikhtisar Aktor dan Use Case

![Use Case Diagram](./use-case-diagram.png)

<details>
<summary>Versi teks / Mermaid</summary>

```mermaid
flowchart LR
    Tamu["Tamu / Calon Petani"]
    Admin["Admin Kios (admin_kios)"]
    Petani["Petani (petani)"]
    Ketua["Ketua Kelompok (ketua_kelompok)"]

    subgraph Sistem["Aplikasi Pupuk Subsidi"]
        UC01["UC-01: Login & Logout"]
        UC02["UC-02: Melihat Notifikasi"]
        UC03["UC-03: Daftar Akun Petani"]
        UC04["UC-04: Kelola Akun, Role & Aktivasi"]
        UC05["UC-05: Kelola Data Master"]
        UC06["UC-06: Input RDKK Manual"]
        UC07["UC-07: Import RDKK Excel"]
        UC08["UC-08: Isi Alokasi Resmi"]
        UC09["UC-09: Catat Penebusan"]
        UC10["UC-10: Batalkan / Tanggapi Sanggahan"]
        UC11["UC-11: Lihat Alokasi & Sisa Pupuk"]
        UC12["UC-12: Riwayat & Konfirmasi/Sanggah"]
        UC13["UC-13: Ajukan Kelompok / Kuota"]
        UC14["UC-14: Lihat Anggota & Rekap Kelompok"]
        UC15["UC-15: Verifikasi Pengajuan (Ketua & Admin)"]
        UC16["UC-16: Laporan & Ekspor Excel"]
    end

    Tamu --> UC03

    Admin --> UC01
    Admin --> UC02
    Admin --> UC04
    Admin --> UC05
    Admin --> UC06
    Admin --> UC07
    Admin --> UC08
    Admin --> UC09
    Admin --> UC10
    Admin --> UC15
    Admin --> UC16

    Petani --> UC01
    Petani --> UC02
    Petani --> UC11
    Petani --> UC12
    Petani --> UC13

    Ketua --> UC01
    Ketua --> UC02
    Ketua --> UC14
    Ketua --> UC15
```

</details>

### 2.2 Alur Status Utama

![Alur Perubahan Status](./alur-status-diagram.png)

<details>
<summary>Versi teks / Mermaid</summary>

```mermaid
stateDiagram-v2
    direction LR
    [*] --> tercatat: "Admin catat penebusan (UC-09)"
    tercatat --> dikonfirmasi: "Petani pilih Sesuai (UC-12)"
    tercatat --> disanggah: "Petani pilih Tidak sesuai + alasan (UC-12)"
    disanggah --> tercatat: "Admin beri penjelasan (UC-10)"
    tercatat --> dibatalkan: "Admin batalkan + alasan (UC-10)"
    disanggah --> dibatalkan: "Admin batalkan + alasan (UC-10)"
    dikonfirmasi --> dibatalkan: "Admin batalkan + alasan (UC-10)"
```

```mermaid
stateDiagram-v2
    direction LR
    [*] --> diajukan: "Petani kirim pengajuan (UC-13)"
    diajukan --> disetujui_ketua: "Ketua setujui (UC-15)"
    disetujui_ketua --> disetujui: "Admin setujui (UC-15)"
    diajukan --> disetujui: "Admin setujui jika kelompok tanpa ketua (UC-15)"
    diajukan --> ditolak: "Ketua/Admin tolak + alasan (UC-15)"
    disetujui_ketua --> ditolak: "Admin tolak + alasan (UC-15)"
```

</details>

---

## 3. Matriks Keterlacakan ke PRD

| Kode PRD | Kebutuhan | Prioritas | Use Case Terkait |
|---|---|---|---|
| F01 | Login, logout, ganti password | P1 | UC-01 *(lihat catatan status implementasi)* |
| F02 | Melihat notifikasi | P2 | UC-02 |
| F03 | Mengelola akun dan role | P1 | UC-04 |
| F04 | Mengelola desa, kelompok, petani, jenis pupuk | P1 | UC-05 |
| F05 | Input RDKK manual atau import Excel | P1 | UC-06, UC-07 |
| F06 | Mencatat penebusan dan unggah foto nota | P1 | UC-09 |
| F07 | Membatalkan atau mengoreksi transaksi dengan alasan | P1 | UC-10 |
| F08 | Laporan per desa, kelompok, petani, tahun, dan ekspor | P2 | UC-16 |
| F09 | Daftar akun dengan NIK, diverifikasi admin | P1 | UC-03, UC-04 |
| F10 | Melihat alokasi, terpakai, sisa per pupuk dan MT | P1 | UC-11 |
| F11 | Melihat riwayat tebus dan tahun sebelumnya | P1 | UC-12 |
| F12 | Konfirmasi atau sanggah catatan penebusan | P1 | UC-10, UC-12 |
| F13 | Mengajukan masuk kelompok tani | P2 | UC-13 |
| F14 | Mengajukan kuota dan memantau status | P2 | UC-13 |
| F15 | Melihat anggota dan rekap kelompok | P2 | UC-14 |
| F16 | Menyetujui atau menolak pengajuan (Ketua) | P2 | UC-15 |
| F17 | Verifikasi akhir pengajuan (Admin) | P2 | UC-15 |
| F18 | Mengisi alokasi resmi per petani | P1 | UC-08 |

---

## 4. Spesifikasi Use Case Rinci

### UC-01: Login & Logout

- **Aktor:** Pengguna (Admin Kios, Petani, Ketua Kelompok)
- **Referensi PRD:** F01 (P1)
- **Halaman:** `/admin/login`, `/petani/login`
- **Prakondisi:** Pengguna memiliki akun dengan `is_active = true` dan role yang sesuai panel tujuan.
- **Alur Utama (Login):**
  1. Pengguna membuka halaman login panel (`/admin/login` atau `/petani/login`).
  2. Pengguna memasukkan `username` (NIK 16 digit untuk petani) dan `password`.
  3. Sistem memvalidasi kredensial dan memanggil `User::canAccessPanel()`.
  4. Jika valid dan aktif, sistem membuat sesi login dan mengarahkan pengguna ke dashboard panel terkait (`/admin` atau `/petani`).
- **Alur Utama (Logout):**
  1. Pengguna menekan menu akun di pojok kanan atas dan memilih keluar (logout).
  2. Sistem menghapus sesi autentikasi dan mengarahkan kembali ke halaman login.
- **Alur Alternatif / Pengecualian:**
  - **Kredensial salah:** Sistem menolak login dan menampilkan pesan error. Percobaan berlebih dibatasi oleh rate limiter bawaan Filament.
  - **Akun nonaktif (`is_active = false`) atau role tidak cocok dengan panel:** Sistem menolak akses (`403 Forbidden` / gagal login panel).
- **Catatan Implementasi:** Fitur ganti password mandiri oleh pengguna (`->profile()` pada Filament panel) belum diaktifkan di panel provider; saat ini penggantian password dilakukan oleh Admin Kios melalui UC-04 (`/admin/users`).

---

### UC-02: Melihat Notifikasi

- **Aktor:** Pengguna (Admin Kios, Petani, Ketua Kelompok)
- **Referensi PRD:** F02 (P2)
- **Komponen:** Panel database notifications (`databaseNotifications()`) pada `/admin` dan `/petani`
- **Prakondisi:** Pengguna sudah login.
- **Alur Utama:**
  1. Pengguna menerima notifikasi database dari kejadian sistem:
     - **Petani:** penebusan baru dicatat, sanggahan ditanggapi admin, pengajuan disetujui/ditolak.
     - **Ketua Kelompok:** pengajuan baru dari petani pada kelompoknya.
     - **Admin Kios:** penebusan disanggah oleh petani.
  2. Pengguna menekan ikon lonceng notifikasi di header panel.
  3. Sistem menampilkan daftar notifikasi beserta status terbaca/belum terbaca.
  4. Pengguna dapat menandai notifikasi sebagai telah dibaca.
- **Alur Alternatif:** Jika akun petani belum terhubung (`petani.user` null), notifikasi ke petani dilewati oleh sistem tanpa mengganggu transaksi utama.

---

### UC-03: Daftar Akun Petani

- **Aktor:** Tamu (Calon Petani)
- **Referensi PRD:** F09 (P1)
- **Halaman:** `/petani/register` (`RegisterPetani`)
- **Prakondisi:** Calon petani memiliki NIK 16 digit yang belum terdaftar pada `users.username`.
- **Alur Utama:**
  1. Calon petani membuka `/petani/register`.
  2. Calon petani mengisi nama lengkap, NIK (16 digit), nomor HP (opsional), password, dan konfirmasi password.
  3. Sistem memvalidasi NIK harus tepat 16 digit angka (`digits:16`) dan unik di `users.username`.
  4. Sistem mencari data `Petani` dengan `nik` yang sama. Jika ditemukan dan belum terhubung ke akun lain, `petani_id` langsung dikaitkan.
  5. Sistem membuat `User` dengan role `petani` dan `is_active = false`, lalu segera melakukan logout agar belum bisa masuk panel.
  6. Sistem menampilkan pesan sukses bahwa akun menunggu verifikasi admin kios dan mengarahkan ke `/petani/login`.
- **Alur Alternatif / Pengecualian:**
  - **NIK tidak 16 digit atau sudah terdaftar:** Form menolak pendaftaran dengan pesan validasi.
  - **Percobaan berulang:** Dibatasi oleh rate limiter pendaftaran bawaan Filament.
- **Pascakondisi:** Akun tersimpan dengan status nonaktif dan baru bisa login setelah diaktifkan Admin Kios pada UC-04.

---

### UC-04: Mengelola Akun, Role, & Aktivasi Pendaftaran

- **Aktor:** Admin Kios
- **Referensi PRD:** F03 (P1), F09 (P1)
- **Halaman:** `/admin/users` (`UserResource`)
- **Prakondisi:** Admin Kios login di `/admin`.
- **Alur Utama — Aktivasi Pendaftar Baru:**
  1. Admin Kios membuka menu **Pengaturan → Akun** dan dapat menyaring status `Menunggu verifikasi` (`is_active = false`).
  2. Admin memeriksa kecocokan NIK pendaftar dengan data `Petani` di tabel `petani` (jika belum tertaut, admin menghubungkannya melalui form Edit pada field `petani_id`).
  3. Admin menekan aksi **Aktifkan** dan mengonfirmasi dialog.
  4. Sistem mengubah `is_active = true` dan menampilkan notifikasi berhasil.
- **Alur Utama — Buat / Ubah Akun & Role:**
  1. Admin membuat akun baru atau mengedit akun yang ada untuk mengatur `name`, `username`, `email` (opsional), `password` (minimal 8 karakter), `petani_id`, `roles` (`admin_kios`, `ketua_kelompok`, `petani`), dan status `is_active`.
  2. Sistem menyimpan perubahan (password di-hash otomatis).
- **Alur Alternatif / Pengecualian:**
  - **Aksi Aktifkan ditekan saat `petani_id` masih kosong:** Sistem menolak aktivasi dan menampilkan pesan *"Hubungkan akun dengan data petani terlebih dahulu"*.
- **Pascakondisi:** Petani atau ketua kelompok yang diaktifkan dapat login ke `/petani`.

---

### UC-05: Mengelola Data Master (Desa, Kelompok Tani, Petani, Jenis Pupuk)

- **Aktor:** Admin Kios
- **Referensi PRD:** F04 (P1)
- **Halaman:** `/admin/desas`, `/admin/kelompok-tanis`, `/admin/petanis`, `/admin/jenis-pupuks`
- **Prakondisi:** Admin Kios login di `/admin`.
- **Alur Utama:**
  1. Admin membuka salah satu resource di grup **Data Master**:
     - **Desa:** mengelola `kode` (unik), `nama`, dan `kecamatan`.
     - **Jenis pupuk:** mengelola `kode` (unik, digunakan sebagai prefiks kolom Excel RDKK) dan `nama`.
     - **Kelompok tani:** mengelola `desa_id`, `kode` (unik), `nama`, dan penunjukan `ketua_id` dari data petani.
     - **Petani:** mengelola `nik` (16 digit angka, unik), `nama`, `desa_id`, `no_hp` (opsional), dan `status` (`aktif` / `nonaktif`).
  2. Pada tabel **Petani**, sistem menyamarkan NIK dengan format `1234********5678` untuk menjaga privasi.
  3. Admin menyimpan data baru atau pembaruan data.
- **Alur Alternatif / Pengecualian:**
  - **Kode duplikat atau NIK bukan 16 digit/dobel:** Sistem menolak penyimpanan dengan pesan validasi.

---

### UC-06: Input RDKK Manual

- **Aktor:** Admin Kios
- **Referensi PRD:** F05 (P1)
- **Halaman:** `/admin/input-rdkk` (`InputRdkk`)
- **Prakondisi:** Data desa, kelompok tani, dan jenis pupuk sudah tersedia.
- **Alur Utama:**
  1. Admin membuka **RDKK dan Alokasi → Input RDKK**.
  2. Admin memilih `tahun`, `desa`, `kelompok_tani`, dan `komoditas` (default: `Padi`).
  3. Admin opsional mengisi total kebutuhan per pupuk sesuai lembar kertas (`total_kertas`) dan mengunggah `file_foto` lembar RDKK (disimpan di disk privat `local/rdkk`).
  4. Pada daftar petani (Repeater), admin memasukkan `nik` (16 digit), `nama`, `luas_ha`, dan kebutuhan pupuk per jenis & MT (`urea_mt1` … `za_mt3`).
  5. Admin menekan **Simpan RDKK**.
  6. `ImportRdkkService` menormalisasi data, memvalidasi setiap baris (NIK 16 digit, tidak duplikat dalam dokumen, nama tidak kosong, luas > 0), lalu menyimpan dalam satu transaksi database:
     - Membuat/memutakhirkan `DokumenRdkk` (unik per kelompok, tahun, komoditas).
     - Membuat/memperoleh data `Petani`, `Keanggotaan` (per tahun), dan `Rdkk` (per komoditas).
     - Membuat/memutakhirkan `Alokasi` (`kebutuhan_kg`) untuk setiap pupuk dan MT bernilai > 0.
  7. Sistem memeriksa kesesuaian total hitungan per pupuk terhadap `total_kertas` yang diisi.
- **Alur Alternatif / Pengecualian:**
  - **Ada baris tidak valid (NIK bukan 16 digit, NIK dobel, nama kosong, luas ≤ 0):** Penyimpanan dibatalkan dan sistem menampilkan daftar error.
  - **Total berbeda dengan `total_kertas`:** Dokumen tetap tersimpan dengan status `draf` dan sistem menampilkan peringatan rincian selisih.
  - **Total cocok atau `total_kertas` dikosongkan:** Dokumen tersimpan dengan status `final`.
- **Pascakondisi:** Baris `Alokasi` tersedia dengan `kebutuhan_kg` terisi dan `alokasi_kg` masih kosong (`null`) hingga diisi pada UC-08. Input ulang tidak menimpa `alokasi_kg` yang sudah ditetapkan.

---

### UC-07: Import RDKK dari Excel dengan Pratinjau

- **Aktor:** Admin Kios
- **Referensi PRD:** F05 (P1)
- **Halaman:** `/admin/import-rdkk` (`ImportRdkk`)
- **Prakondisi:** Admin memiliki file Excel (`.xlsx`, `.xls`, atau `.csv`) berkolom `nik, nama, luas_ha, urea_mt1, urea_mt2, urea_mt3, ..., za_mt3` (opsional `subsektor`) dengan NIK berformat teks.
- **Alur Utama:**
  1. Admin membuka **RDKK dan Alokasi → Import RDKK Excel**.
  2. Admin memilih `tahun`, `desa`, `kelompok_tani`, `komoditas`, serta opsional mengisi `total_kertas` dan `file_foto`.
  3. Admin mengunggah file Excel (disimpan di disk privat `local/import-rdkk`) lalu menekan **Pratinjau**.
  4. `ImportRdkkService` membaca semua sel sebagai teks, mengonversi format angka Indonesia (`1,000` pada luas menjadi `1.0` ha; `1.000` pada pupuk menjadi `1000` kg), dan memvalidasi setiap baris.
  5. Sistem menampilkan pratinjau: jumlah petani, total per jenis pupuk (kg), daftar kesalahan validasi (jika ada), selisih dengan `total_kertas` (jika ada), dan tabel petani dengan NIK tersamar.
  6. Jika tidak ada kesalahan validasi (`siapSimpan = true`), tombol **Simpan** muncul. Admin menekan **Simpan** untuk menyimpan dokumen beserta data petani, keanggotaan, RDKK, dan alokasi.
- **Alur Alternatif / Pengecualian:**
  - **Ada kesalahan validasi (mis. NIK < 16 digit atau NIK dobel):** Daftar kesalahan ditampilkan di pratinjau dan tombol **Simpan** tidak ditampilkan hingga file diperbaiki.
  - **Selisih dengan `total_kertas`:** Peringatan ditampilkan di pratinjau; jika disimpan, dokumen berstatus `draf`.

---

### UC-08: Mengisi Alokasi Resmi

- **Aktor:** Admin Kios
- **Referensi PRD:** F18 (P1)
- **Halaman:** `/admin/alokasis` (`AlokasiResource`, `ListAlokasi`)
- **Prakondisi:** Data RDKK dan kebutuhan (`kebutuhan_kg`) telah diinput/diimpor. Admin sudah mencocokkan angka resmi di i-Pubers.
- **Alur Utama — Edit Satuan:**
  1. Admin membuka **RDKK dan Alokasi → Alokasi resmi** dan dapat menyaring berdasarkan `tahun` serta `kelompok_tani`.
  2. Admin mengisi atau mengubah nilai kolom **Alokasi resmi (kg)** langsung pada baris petani/pupuk/MT.
  3. Sistem memvalidasi nilai `alokasi_kg` (boleh dikosongkan jika belum ditebus, harus bilangan bulat ≥ 0, dan ≥ total yang sudah ditebus).
  4. Perubahan `alokasi_kg` otomatis tercatat di log aktivitas (`activity_log`).
- **Alur Utama — Salin Masal dari Kebutuhan:**
  1. Admin memilih **Kelompok tani** pada filter periode.
  2. Admin menekan tombol header **Salin dari kebutuhan** dan mengonfirmasi dialog peringatan untuk pencocokan dengan i-Pubers.
  3. Sistem menyalin `kebutuhan_kg` ke `alokasi_kg` hanya untuk baris pada hasil filter yang `alokasi_kg`-nya masih kosong (`null`).
- **Alur Alternatif / Pengecualian:**
  - **`alokasi_kg` diisi lebih kecil dari jumlah yang sudah ditebus (`terpakaiKg()`):** Sistem menolak input dan menampilkan error validasi.
  - **Klik "Salin dari kebutuhan" tanpa memilih kelompok pada filter:** Sistem menolak aksi dan meminta admin memilih kelompok tani terlebih dahulu.

---

### UC-09: Mencatat Penebusan Pupuk

- **Aktor:** Admin Kios
- **Referensi PRD:** F06 (P1)
- **Halaman:** `/admin/penebusans/create` (`PenebusanResource`, `CreatePenebusan`)
- **Prakondisi:** Petani memiliki baris `Alokasi` dengan `alokasi_kg` sudah ditetapkan dan masih memiliki sisa > 0. Transaksi riil telah terjadi di kios/i-Pubers.
- **Alur Utama:**
  1. Admin membuka **Penebusan → Catat penebusan**.
  2. Admin mencari dan memilih **Petani** (berdasarkan nama atau NIK).
  3. Sistem memuat daftar alokasi milik petani tersebut yang sudah memiliki `alokasi_kg`, lengkap dengan informasi tahun, jenis pupuk, MT, dan sisa terkini.
  4. Admin memilih alokasi, mengisi `tanggal_tebus`, `jumlah_kg`, `no_bukti` i-Pubers (opsional), dan mengunggah `foto_nota` (opsional, disimpan di disk privat `local/nota`).
  5. Admin menyimpan form; `PenebusanService::catat()` menjalankan transaksi database dengan `lockForUpdate()` pada baris `alokasi`:
     - Memastikan `alokasi_kg` tidak kosong.
     - Menghitung `sisa = alokasi_kg - sum(jumlah_kg where status != dibatalkan)`.
     - Memvalidasi `jumlah_kg >= 1` dan `jumlah_kg <= sisa`.
     - Memvalidasi `no_bukti` (jika diisi) tidak duplikat pada alokasi yang sama untuk penebusan yang tidak dibatalkan.
     - Menyimpan catatan dengan status `tercatat` dan mengirim notifikasi database ke akun petani (jika ada).
- **Alur Alternatif / Pengecualian:**
  - **Jumlah < 1 atau melebihi sisa:** Transaksi dibatalkan (`ValidationException`) dan pesan sisa tersedia ditampilkan.
  - **Nomor bukti dobel pada alokasi yang sama (non-batal):** Transaksi ditolak. *(Nomor bukti dari transaksi yang sudah dibatalkan boleh dipakai ulang.)*
  - **Input bersamaan (konkurensi):** `lockForUpdate()` mengantrekan transaksi kedua sehingga penghitungan sisa membaca data terbaru dan total tebus tidak melampaui alokasi.
- **Pascakondisi:** Sisa pupuk petani berkurang sejumlah `jumlah_kg` dan status penebusan adalah `tercatat`.

---

### UC-10: Membatalkan Penebusan & Menanggapi Sanggahan

- **Aktor:** Admin Kios
- **Referensi PRD:** F07 (P1), F12 (P1)
- **Halaman:** `/admin/penebusans`, `/admin/log-perubahan` (`PenebusanResource`, `AktivitasResource`)
- **Prakondisi:** Terdapat catatan penebusan pada sistem.
- **Alur Utama A — Membatalkan Penebusan (untuk koreksi atau pembatalan):**
  1. Admin membuka **Penebusan**, mencari transaksi terkait (tidak berstatus `dibatalkan`), dan menekan aksi **Batalkan**.
  2. Admin mengisi `alasan` pembatalan (wajib) dan mengonfirmasi.
  3. `PenebusanService::batalkan()` mengunci baris `Alokasi` dan `Penebusan`, lalu mengubah `status` menjadi `dibatalkan` serta menyimpan `alasan`.
  4. Jika tujuannya koreksi jumlah/data, admin kemudian membuat catatan baru melalui UC-09.
- **Alur Utama B — Menanggapi Sanggahan Petani:**
  1. Admin menyaring atau melihat transaksi berstatus `disanggah` beserta `alasan_sanggah` dari petani.
  2. Jika catatan memang keliru, admin menggunakan Alur A untuk membatalkan lalu menginput ulang.
  3. Jika catatan sudah benar atau perlu klarifikasi, admin menekan **Tanggapi sanggahan**, mengisi `penjelasan` (wajib), dan menyimpan.
  4. `PenebusanService::selesaikanSanggahan()` mengubah status kembali ke `tercatat`, menyimpan `penjelasan`, dan mengirim notifikasi ke petani.
- **Alur Alternatif / Pengecualian:**
  - **Alasan pembatalan atau penjelasan kosong:** Sistem menolak aksi.
  - **Penebusan sudah dibatalkan:** Aksi batalkan tidak tersedia / ditolak.
- **Pascakondisi:**
  - Pembatalan mengembalikan sisa alokasi petani secara otomatis; data transaksi tidak pernah dihapus fisik.
  - Setiap perubahan tercatat di **Log perubahan** (`/admin/log-perubahan`).

---

### UC-11: Melihat Alokasi & Sisa Pupuk

- **Aktor:** Petani
- **Referensi PRD:** F10 (P1)
- **Halaman:** `/petani` (`Beranda`)
- **Prakondisi:** Petani login menggunakan akun aktif yang terhubung ke `petani_id`.
- **Alur Utama:**
  1. Petani membuka panel `/petani` dan diarahkan ke halaman **Beranda (Sisa Pupuk Subsidi)**.
  2. Sistem memfilter keanggotaan berdasarkan `auth()->user()->petani_id` dan memilih tahun terbaru sebagai default.
  3. Petani dapat mengganti pilihan `tahun` untuk melihat periode berjalan atau tahun sebelumnya.
  4. Sistem menampilkan per jenis pupuk dan MT:
     - Jika `alokasi_kg` sudah diisi: **Alokasi (kg)**, **Terpakai (kg)**, dan **Sisa (kg)** (`alokasi_kg - terpakai`).
     - Jika `alokasi_kg` masih `null`: keterangan **"Belum ditetapkan"**.
  5. Tampilan otomatis menyesuaikan perangkat: kartu ringkas pada layar HP (`sm:hidden`) dan tabel pada layar lebih lebar.
- **Alur Alternatif / Pengecualian:**
  - **Belum memiliki data keanggotaan/alokasi:** Menampilkan informasi bahwa data alokasi belum tersedia.
  - **Mencoba mengakses data petani lain:** Query selalu terikat ke `petani_id` pengguna yang login dan dibatasi oleh `AlokasiPolicy` serta `PetaniPolicy`.

---

### UC-12: Melihat Riwayat & Konfirmasi / Sanggah Penebusan

- **Aktor:** Petani
- **Referensi PRD:** F11 (P1), F12 (P1)
- **Halaman:** `/petani/riwayat` (`RiwayatPenebusanResource`)
- **Prakondisi:** Petani login dengan akun aktif yang terhubung ke `petani_id`.
- **Alur Utama — Melihat Riwayat:**
  1. Petani membuka menu **Riwayat penebusan**.
  2. Sistem menampilkan daftar penebusan milik petani tersebut saja (semua tahun, diurutkan terbaru) beserta tanggal, tahun, pupuk, MT, jumlah, nomor bukti, status, dan tanggapan admin.
- **Alur Utama — Konfirmasi ("Sesuai"):**
  1. Pada penebusan berstatus `tercatat`, petani menekan tombol **Sesuai** dan mengonfirmasi dialog.
  2. Sistem memverifikasi otorisasi (`Gate::authorize('respond', $record)` lewat `PenebusanPolicy`) dan memanggil `PenebusanService::konfirmasi()`.
  3. Status berubah menjadi `dikonfirmasi`.
- **Alur Utama — Sanggahan ("Tidak sesuai"):**
  1. Pada penebusan berstatus `tercatat`, petani menekan tombol **Tidak sesuai**.
  2. Petani mengisi form `alasan` (wajib) lalu mengirim.
  3. Sistem memverifikasi otorisasi, memanggil `PenebusanService::sanggah()`, mengubah status menjadi `disanggah`, menyimpan `alasan_sanggah`, dan mengirim notifikasi ke seluruh user `admin_kios`.
- **Alur Alternatif / Pengecualian:**
  - **Alasan sanggahan kosong:** Form menolak pengajuan sanggahan.
  - **Status bukan `tercatat`:** Aksi **Sesuai** dan **Tidak sesuai** disembunyikan/ditolak.
  - **Mencoba merespons atau mengakses data penebusan petani lain:** Ditolak oleh `PenebusanPolicy` (`403 Forbidden`).
- **Pascakondisi:** Selama berstatus `disanggah`, penebusan tetap mengurangi sisa alokasi sampai diselesaikan atau dibatalkan oleh Admin Kios.

---

### UC-13: Mengajukan Masuk Kelompok Tani atau Kuota Pupuk

- **Aktor:** Petani
- **Referensi PRD:** F13 (P2), F14 (P2)
- **Halaman:** `/petani/pengajuan`, `/petani/pengajuan/create` (`PengajuanSayaResource`)
- **Prakondisi:** Petani login dengan akun aktif yang terhubung ke `petani_id`.
- **Alur Utama:**
  1. Petani membuka **Pengajuan saya** untuk memantau daftar pengajuan miliknya, status (`Diajukan`, `Disetujui ketua`, `Disetujui`, `Ditolak`), dan catatan verifikasi terakhir.
  2. Petani menekan **Buat pengajuan** dan memilih jenis:
     - **Masuk kelompok tani (`kelompok`):** memilih `tahun` dan `kelompok_tani_id`.
     - **Pengajuan kuota pupuk (`kuota`):** mengisi `tahun`, `kelompok_tani_id` (opsional), `komoditas`, `luas_ha`, daftar `kebutuhan` pupuk (jenis pupuk + jumlah kg), dan `catatan` (opsional).
  3. Sistem memanggil `PengajuanService::ajukanMasukKelompok()` atau `ajukanKuota()`.
  4. Pengajuan tersimpan dengan status `diajukan`. Jika kelompok tani terpilih memiliki ketua yang mempunyai akun user, sistem mengirim notifikasi ke ketua kelompok.
- **Alur Alternatif / Pengecualian:**
  - **Sudah menjadi anggota kelompok tersebut di tahun yang sama atau masih ada pengajuan kelompok yang berjalan:** `PengajuanService` menolak dengan pesan validasi.
  - **Luas lahan kuota ≤ 0:** Sistem menolak pengajuan.
- **Catatan Batasan:** Pengajuan kuota hanya bersifat usulan untuk diteruskan ke e-RDKK di luar aplikasi dan tidak otomatis mengubah `alokasi_kg`.

---

### UC-14: Melihat Anggota & Rekap Kelompok

- **Aktor:** Ketua Kelompok
- **Referensi PRD:** F15 (P2)
- **Halaman:** `/petani/kelompok-saya` (`KelompokSaya`)
- **Prakondisi:** Pengguna memiliki role `ketua_kelompok` dan `petani_id`-nya tercantum sebagai `ketua_id` pada satu atau lebih `KelompokTani`.
- **Alur Utama:**
  1. Ketua kelompok membuka menu **Kelompok saya**.
  2. Sistem memfilter kelompok hanya yang `ketua_id = auth()->user()->petani_id`.
  3. Ketua memilih `tahun` (default: tahun berjalan).
  4. Sistem menampilkan ringkasan per kelompok: jumlah anggota, total luas lahan (ha), serta tabel anggota beserta luas dan total kebutuhan pupuk per jenis pupuk (kg).
- **Alur Alternatif / Pengecualian:**
  - **Pengguna tanpa role `ketua_kelompok`:** Menu disembunyikan dan akses langsung ke `/petani/kelompok-saya` ditolak (`403 Forbidden`).

---

### UC-15: Verifikasi Pengajuan (Ketua & Admin)

- **Aktor:** Ketua Kelompok, Admin Kios
- **Referensi PRD:** F16 (P2), F17 (P2)
- **Halaman:** `/petani/persetujuan` (`PersetujuanKetuaResource`), `/admin/pengajuans` (`PengajuanResource`)
- **Prakondisi:** Terdapat pengajuan berstatus `diajukan` atau `disetujui_ketua`.
- **Alur Utama — Tahap 1 (Ketua Kelompok):**
  1. Ketua kelompok membuka **Persetujuan kelompok** (`/petani/persetujuan`); daftar otomatis terfilter hanya untuk kelompok yang ia ketuai.
  2. Pada pengajuan berstatus `diajukan`, ketua memilih:
     - **Setujui:** konfirmasi dialog → `Gate::authorize('verifikasiKetua', $record)` → `PengajuanService::setujuiKetua()` mencatat `Verifikasi` (`tahap = ketua`, `keputusan = setuju`) dan mengubah status menjadi `disetujui_ketua`.
     - **Tolak:** mengisi `catatan` alasan (wajib) → `PengajuanService::tolakPengajuan()` mencatat `Verifikasi` (`keputusan = tolak`), mengubah status menjadi `ditolak`, dan mengirim notifikasi ke petani.
- **Alur Utama — Tahap 2 / Verifikasi Akhir (Admin Kios):**
  1. Admin Kios membuka **Pengajuan** (`/admin/pengajuans`).
  2. Pada pengajuan berstatus `disetujui_ketua` (atau `diajukan` jika kelompok tidak memiliki `ketua_id`), admin memilih:
     - **Setujui:** opsional mengisi `catatan` (mis. hasil pemeriksaan PPL) → `PengajuanService::setujuiAdmin()` mencatat `Verifikasi` (`tahap = admin`, `keputusan = setuju`), mengubah status menjadi `disetujui`, dan mengirim notifikasi ke petani. Jika jenisnya `kelompok`, sistem otomatis membuat baris `Keanggotaan` untuk tahun pengajuan.
     - **Tolak:** mengisi `catatan` alasan (wajib) → status menjadi `ditolak` dan notifikasi dikirim ke petani.
- **Alur Alternatif / Pengecualian:**
  - **Ketua kelompok lain mencoba memverifikasi:** Ditolak oleh `PengajuanPolicy` dan `PengajuanService::pastikanKetuaKelompok()`.
  - **Admin mencoba menyetujui pengajuan kelompok berketua sebelum tahap ketua selesai:** Ditolak oleh `PengajuanService::setujuiAdmin()`.
  - **Alasan penolakan kosong:** Ditolak oleh validasi.

---

### UC-16: Melihat Laporan & Ekspor Excel

- **Aktor:** Admin Kios
- **Referensi PRD:** F08 (P2)
- **Halaman:** `/admin/laporan` (`Laporan`)
- **Prakondisi:** Admin Kios login di `/admin`.
- **Alur Utama:**
  1. Admin membuka **Penebusan → Laporan**.
  2. Admin mengatur filter `tahun` (default: tahun berjalan), `desa`, dan `kelompok` sesuai kebutuhan.
  3. `LaporanService::baris()` mengagregasi data per kombinasi `(tahun, petani, jenis_pupuk)` di seluruh musim tanam:
     - `kebutuhan_kg`
     - `alokasi_kg` (atau `"belum ditetapkan"` jika belum ada yang ditetapkan)
     - `terpakai_kg` (mengecualikan penebusan berstatus `dibatalkan`)
     - `sisa_kg`
     - NIK ditampilkan tersamar (`1234********5678`).
  4. Untuk mengunduh laporan, admin menekan aksi **Ekspor Excel** pada header halaman.
  5. Sistem menghasilkan dan mengunduh file `laporan-pupuk.xlsx` melalui `LaporanExport` sesuai filter aktif.
- **Alur Alternatif:** Jika tidak ada data yang cocok dengan filter, tabel menampilkan pesan *"Tidak ada data."* dan ekspor menghasilkan file Excel dengan baris header saja.
