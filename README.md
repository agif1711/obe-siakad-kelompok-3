# OBE SIAKAD — Kelompok 3

Aplikasi manajemen akademik berbasis **Outcome-Based Education (OBE)** menggunakan **PHP (MySQLi)**, **MySQL/MariaDB**, dan **AdminLTE v3.2**.

---

## Cara Menjalankan di Lokal (XAMPP)

1. **Clone repository** ke dalam folder `htdocs`:
   ```bash
   cd C:\xampp\htdocs
   git clone [https://github.com/agif1711/obe-siakad-kelompok-3.git](https://github.com/agif1711/obe-siakad-kelompok-3.git)
   ```
2. **Nyalakan Apache & MySQL** di XAMPP Control Panel.
3. **Import database:**
   - Buka `http://localhost/phpmyadmin`
   - Import file `database/obe_siakad.sql` (otomatis membuat database `obe_siakad`, 13 tabel, dan data dummy awal).
4. **Atur koneksi database lokal:**
   - Salin file `config/database.example.php` lalu rename menjadi `config/database.php`.
   - Sesuaikan `$host`, `$user`, `$pass`, dan `$db` jika pengaturan MySQL di laptop berbeda.
   - _(File `config/database.php` sudah masuk `.gitignore` agar tidak bentrok antar anggota.)_
5. **Buka aplikasi:**
   - `http://localhost/obe-siakad-kelompok-3/`

### Akun Login Default

| Username | Password   | Role    |
| :------- | :--------- | :------ |
| `admin`  | `password` | `ADMIN` |

---

## Pembagian Tugas Kelompok (4 Orang)

Setiap modul dikerjakan di folder dan branch terpisah agar minim _merge conflict_, dengan fitur **Tambah, Edit, Preview/Detail, dan Delete**.

| Anggota             | Branch Git              | Folder Modul                | Tabel Database                                                     | Status           |
| :------------------ | :---------------------- | :-------------------------- | :----------------------------------------------------------------- | :--------------- |
| **Agif** (Orang 1)  | `feat/auth-rbac`        | `layouts/`, `modules/auth/` | `app_users`, `roles`, `user_roles`                                 | Selesai          |
| **Rafi** (Orang 2)  | `feat/master-dosen-mhs` | `modules/master/`           | `lecturers`, `students`                                            | Dalam pengerjaan |
| **Yusuf** (Orang 3) | `feat/obe-cpmk`         | `modules/obe/`              | `cpmk`, `sub_cpmk`, `sub_cpmk_indicators`, `sub_cpmk_cpl_mappings` | Dalam pengerjaan |
| **Zack** (Orang 4)  | `feat/rps-workflow`     | `modules/rps/`              | `rps_documents`                                                    | Dalam pengerjaan |

> **Wajib di setiap file halaman modul:**
> Tambahkan dua baris berikut di bagian paling atas file PHP agar halaman otomatis terlindungi login dan terhubung ke database:
>
> ```php
> <?php
> require_once __DIR__ . '/../auth/auth_check.php';
> require_once __DIR__ . '/../../config/database.php';
> ```

---

## Alur Kerja GitHub

1. **Tarik update terbaru dari `main` sebelum mulai:**
   ```bash
   git checkout main
   git pull
   ```
2. **Buat atau pindah ke branch modul sendiri** (jangan koding langsung di `main`):
   ```bash
   git checkout -b nama-branch-kamu
   ```
3. **Commit & Push hasil kerja:**
   ```bash
   git add .
   git commit -m "feat: deskripsi singkat perubahan"
   git push -u origin nama-branch-kamu
   ```
4. **Pull Request (PR):** Buka GitHub → **Compare & pull request** → review bersama sebelum di-_merge_ ke `main`.
