# Ringkasan Pengerjaan — Pengingat Servis (P11b)

## Urutan merah → hijau

| Tahap | Commit | Hasil |
|-------|--------|-------|
| Tes ditulis lebih dulu | `684bd8d` | 9 tes gagal (`laporan/p11b/bukti/merah.txt`) |
| Fitur backend | `eaccd1e` | 9 tes lulus, 42 assertion (`laporan/p11b/bukti/hijau.txt`) |
| Seluruh suite | — | 25 tes lulus, 80 assertion |
| Antarmuka | `5030f7b` | Panel pengingat tampil (`laporan/p11b/img/frontend.png`) |

Berkas tes tidak diubah setelah fitur dikerjakan; `git log -p
backend/tests/Feature/ServiceReminderTest.php` hanya menampilkan satu commit,
yaitu commit tes itu sendiri.

## Keputusan desain: saran AI yang ditolak

**Saran awal:** menegakkan aturan "jatuh tempo minimal 90 hari" memakai
`CHECK` constraint di MySQL, misalnya
`CHECK (due_date >= serviced_at + INTERVAL 90 DAY)`.

**Mengapa ditolak:** `CHECK` di MySQL hanya boleh membaca kolom pada baris
yang sama. `serviced_at` berada di tabel `service_logs`, sedangkan `due_date`
berada di `service_reminders`, jadi aturan itu tidak bisa ditulis sebagai
`CHECK`. Memaksakannya lewat trigger akan menyembunyikan aturan dari kode dan
sulit diuji.

**Keputusan:** aturan 90 hari divalidasi di `ServiceReminderController` dan
dikunci dengan tes HTTP. Batasan yang memang bisa dijaga basis data tetap
ditaruh di sana: foreign key `ON DELETE CASCADE`, `UNIQUE (service_log_id)`,
`ENUM('aktif','selesai')`, `NOT NULL`, dan indeks `(user_id, status, due_date)`.

## Keputusan desain: saran yang diubah

**Saran awal:** `due_date` selalu dihitung otomatis sebagai `serviced_at + 90
hari`, pengguna tidak memilih tanggal.

**Diubah menjadi:** pengguna tetap memilih tanggal, tetapi formulir memberi
`min` dan server menolak tanggal yang terlalu dekat. Alasannya, servis
berikutnya tidak selalu tepat 90 hari (misalnya servis besar tahunan), sehingga
mengunci satu tanggal akan membuat fitur tidak berguna. Aturan 90 hari tetap
berlaku sebagai batas bawah.

## Bukti

- `merah.txt` — keluaran tes sebelum fitur ada.
- `hijau.txt` — keluaran tes setelah fitur ada.
- `api.txt` — 201, 422 (90 hari), 409 (duplikat), 409 (sudah selesai).
- `img/frontend.png` — panel pengingat berjalan lewat `docker compose`.
- `git-log.txt` — riwayat commit yang sama dengan `docs/plan.md`.
