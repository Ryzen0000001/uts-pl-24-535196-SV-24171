# Rencana Kerja — Pengingat Servis (P11b)

Fitur dikerjakan dalam lima langkah. **Setiap langkah adalah satu commit**,
dan urutannya sengaja menaruh tes sebelum kode (merah → hijau). Kolom status
diisi setelah langkah benar-benar dikerjakan, dan pesan commit di bawah sama
persis dengan riwayat `git log`.

| # | Commit | Isi | Status |
|---|--------|-----|--------|
| 1 | `docs(p11b): PRD, ERD, dan rencana kerja pengingat servis` | `docs/PRD.md`, `docs/erd.md`, `docs/plan.md` | [x] |
| 2 | `test(p11b): tes pengingat servis (merah)` | `backend/tests/Feature/ServiceReminderTest.php` + bukti tes gagal | [ ] |
| 3 | `feat(p11b): migrasi, model, dan API pengingat servis` | migrasi, model, factory, request, controller, route, `docs/openapi.yaml` + bukti tes lulus | [ ] |
| 4 | `feat(p11b): panel pengingat di antarmuka` | `ReminderPanel.vue`, integrasi `LogsView.vue`, tangkapan layar | [ ] |
| 5 | `docs(p11b): bukti merah-hijau dan tangkapan layar` | `laporan/p11b/bukti/git-log.txt`, catatan hasil | [ ] |

## Rincian tiap langkah

### 1. Dokumen

Menulis masalah, pengguna, ruang lingkup, dan kriteria penerimaan di
`docs/PRD.md`; menggambarkan tabel dan batasan di `docs/erd.md`; menulis
rencana ini. Belum ada kode.

### 2. Tes lebih dulu (merah)

Menulis `ServiceReminderTest` yang menguji perilaku lewat HTTP, lalu
menjalankannya **sebelum** fitur ada. Semua tes harus gagal; keluarannya
disimpan di `laporan/p11b/bukti/merah.txt`. Tes tidak boleh dilonggarkan
setelah kode ditulis.

### 3. Kode backend (hijau)

Menambah migrasi `service_reminders` (foreign key cascade, `UNIQUE
(service_log_id)`, `ENUM` status, indeks), model `ServiceReminder`, factory,
`ServiceReminderRequest`, `ServiceReminderController`, dan tiga route. Kontrak
API ditulis di `docs/openapi.yaml`. Tes yang sama dijalankan ulang dan harus
lulus; keluarannya disimpan di `laporan/p11b/bukti/hijau.txt`.

### 4. Antarmuka

Menambah `ReminderPanel.vue`: memilih catatan servis, memilih tanggal jatuh
tempo (minimal 90 hari setelah servis), menyimpan, dan menandai pengingat
selesai. Panel dipasang di `LogsView.vue`. Aplikasi dijalankan lewat
`docker compose` dan tangkapan layarnya disimpan.

### 5. Bukti

Menyimpan riwayat commit dan ringkasan hasil ke `laporan/p11b/bukti/`.
