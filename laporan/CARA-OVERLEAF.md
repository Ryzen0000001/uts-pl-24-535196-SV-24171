# Cara memakai laporan di Overleaf

Setiap tugas punya satu folder mandiri:

| Tugas | Folder | Berkas utama |
|-------|--------|--------------|
| P10 | `laporan/p10/` | `P10_24_535196_SV_24171_Rizendy_Affarin.tex` |
| P11 | `laporan/p11/` | `P11_24_535196_SV_24171_Rizendy_Affarin.tex` |
| P11b | `laporan/p11b/` | `P11b_24_535196_SV_24171_Rizendy_Affarin.tex` |

Langkah di Overleaf:

1. Kompres isi salah satu folder (bukan foldernya, tetapi berkas di dalamnya)
   menjadi `.zip`.
2. Di Overleaf pilih **New Project → Upload Project**, lalu unggah zip tersebut.
3. Pastikan **Main document** menunjuk ke berkas `.tex` yang sesuai.
4. Pilih compiler **pdfLaTeX** (menu Menu → Compiler).
5. Bibliografi memakai BibTeX; Overleaf menjalankannya otomatis. Jika perlu,
   klik **Recompile** dua kali.

Setiap folder sudah memuat `referensi.bib` dan gambar di `img/`, jadi tidak ada
berkas dari luar folder yang dibutuhkan. PDF hasil kompilasi juga disertakan
sebagai pembanding.
