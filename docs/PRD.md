# PRD — Pengingat Servis Berikutnya

**Produk:** Buku Servis · **Fitur:** Pengingat servis · **Versi:** 1.0 (P11b)

## Masalah

Pemilik motor sudah mencatat setiap servis di Buku Servis, tetapi catatan itu
hanya melihat ke belakang. Setelah servis, pengguna harus mengingat sendiri
kapan servis berikutnya jatuh tempo. Akibatnya servis terlewat, dan pengguna
baru sadar ketika motor sudah bermasalah.

## Pengguna

Pemilik motor yang sudah punya akun dan minimal satu catatan servis. Satu
pengguna bisa memiliki beberapa motor, sehingga pengingat harus terikat pada
catatan servis tertentu, bukan pada pengguna secara umum.

## Ruang lingkup

- Membuat pengingat untuk satu catatan servis milik sendiri.
- Melihat daftar pengingat aktif, diurutkan dari jatuh tempo terdekat.
- Menandai pengingat selesai ketika servis berikutnya sudah dilakukan.
- Aturan bisnis:
  1. Jatuh tempo pengingat **paling cepat 90 hari** setelah tanggal servis
     yang dijadikan acuan. Servis motor tidak perlu dilakukan lebih rapat
     dari itu untuk pemakaian normal.
  2. Satu pengguna maksimal punya **3 pengingat aktif** pada satu waktu.
  3. **Satu catatan servis hanya boleh punya satu pengingat** (dijaga juga
     oleh batasan UNIQUE di basis data).

## Di luar ruang lingkup (out of scope)

- Notifikasi email, push, atau WhatsApp.
- Pengingat berulang otomatis setiap 90 hari.
- Kalender, integrasi jam tangan, atau pengingat berbasis kilometer.
- Mengubah atau menghapus pengingat yang sudah selesai.

## Kriteria penerimaan

| # | Kriteria | Cara membuktikan |
|---|----------|------------------|
| AC1 | Pengingat dengan jatuh tempo kurang dari 90 hari setelah tanggal servis ditolak `422` dan pesannya menyebut batas 90 hari. | Tes `test_jatuh_tempo_kurang_dari_90_hari_ditolak` |
| AC2 | Pengguna yang sudah punya 3 pengingat aktif tidak bisa menambah pengingat ke-4; permintaan dibalas `409`. | Tes `test_maksimal_tiga_pengingat_aktif` |
| AC3 | Satu catatan servis hanya bisa punya satu pengingat; percobaan kedua dibalas `409`. | Tes `test_satu_catatan_servis_satu_pengingat` |
| AC4 | Menandai pengingat selesai membebaskan satu slot, sehingga pengguna bisa membuat pengingat baru. | Tes `test_menyelesaikan_pengingat_membebaskan_slot` |
| AC5 | Pengguna tidak bisa melihat atau menyelesaikan pengingat milik pengguna lain; dibalas `404`. | Tes `test_tidak_bisa_menyentuh_pengingat_orang_lain` |

AC1 adalah aturan bisnis yang tidak langsung terlihat dari data: tanggal
pengingat tetap tanggal yang valid secara umum, tetapi ditolak karena jaraknya
terlalu dekat dengan servis terakhir.
