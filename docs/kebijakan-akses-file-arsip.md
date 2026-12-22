# Kebijakan Akses File dan Metadata Arsip SIMARSIP

Status: disetujui pemilik proyek, 22-12-2026. Berlaku untuk lingkungan production.

Dokumen ini menjadi acuan pengujian keamanan (OWASP TC.Cld.001.004, TC.Akc.001.002,
TC.Akc.001.004). Setiap perubahan perilaku akses file harus memperbarui dokumen ini.

## 1. Penyimpanan

1. File arsip, file pengajuan peminjaman, dan lampiran balasan disimpan di Cloudinary
   sebagai aset privat (`resource_type=raw`, `type=authenticated`) di folder `simarsip/`.
2. Nama tersimpan berupa 40 karakter acak dan ekstensi file. Nama tidak memuat nama
   orang, nomor surat, atau nama Pokja.
3. Aplikasi tidak pernah mengirim URL Cloudinary (ditandatangani atau tidak) ke browser.
   URL Cloudinary tanpa tanda tangan harus ditolak (401/404).
4. Kredensial Cloudinary hanya disimpan sebagai variabel environment platform, tidak di
   repository.

## 2. Cara file diberikan

1. File hanya dapat diunduh atau dilihat melalui route aplikasi yang mewajibkan login.
   Permintaan tanpa sesi dialihkan ke `/login` (atau 401 untuk permintaan JSON).
2. Respons file memakai header `Cache-Control: private, no-store` dan
   `X-Content-Type-Options: nosniff`, ditampilkan `inline`.
3. Tidak ada tautan berbagi publik dan tidak ada signed URL dengan masa berlaku.
   Pembatasan waktu diterapkan oleh aplikasi pada setiap permintaan (lihat bagian 3, ketentuan tambahan nomor 3).
4. File yang tidak berhak diakses dijawab 404 (atau 403 untuk role yang salah),
   tanpa menyebut keberadaan file atau informasi Cloudinary.

## 3. Hak akses file per role

| Jenis file | Admin Pokja | Ketua Pokja | Admin TU | Superadmin |
|---|---|---|---|---|
| File arsip | Hanya arsip Pokja sendiri, bukan yang berstatus dihapus | Hanya arsip Pokja sendiri, bukan yang berstatus dihapus | Semua arsip yang tidak berstatus dihapus (laporan arsip) | Semua arsip yang tidak berstatus dihapus |
| File pengajuan peminjaman | Pengajuan yang dibuat anggota Pokja sendiri | Pengajuan yang dibuat anggota Pokja sendiri | Semua pengajuan | Semua pengajuan |
| Lampiran balasan peminjaman | Hanya peminjaman Pokja sendiri, balasan dari Superadmin atau Admin Pokja Pokja yang sama, dan hanya sampai `tanggal_selesai` peminjaman | Tidak ada akses (403) | Tidak ada akses (403) | Semua lampiran milik peminjaman yang sesuai |

Ketentuan tambahan:

1. ID file atau ID peminjaman yang tidak cocok dengan pasangan balasannya dijawab 404.
2. Arsip berstatus `dihapus` tidak dapat diunduh oleh role mana pun.
3. Akses lampiran balasan bagi Admin Pokja berakhir setelah tanggal `tanggal_selesai`
   peminjaman (`Peminjaman::hasAvailableReplyAttachment()`).

## 4. Metadata arsip

1. Menu "Seluruh Arsip" sengaja menampilkan metadata arsip semua Pokja (nama surat,
   nomor dokumen, jenis, kategori, Pokja, pengaju, tanggal, masa retensi) kepada Admin
   Pokja dan Ketua Pokja. Tujuannya agar Pokja dapat mengetahui arsip yang ada dan
   mengajukan peminjaman.
2. Isi file arsip Pokja lain tetap tidak dapat dibuka langsung; aksesnya hanya melalui
   alur peminjaman yang disetujui.
3. Validasi upload dan validasi peminjaman tetap terisolasi per Pokja.

## 5. Pengujian

Kebijakan ini dianggap terpenuhi bila:

1. URL Cloudinary tidak muncul di HTML/JSON dan URL tanpa tanda tangan ditolak.
2. Setiap baris pada tabel bagian 3 menghasilkan 200 untuk pihak berhak dan 403/404
   untuk pihak lain.
3. Lampiran balasan ditolak (404) setelah `tanggal_selesai` lewat. Karena tidak dapat
   diamati dalam satu sesi uji, perilaku ini diverifikasi lewat tes otomatis
   `PeminjamanWorkflowTest` (lampiran 200 sampai `tanggal_selesai`, 404 sesudahnya).
