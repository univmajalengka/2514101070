**Nama:** Helmy Afriza Taufiqurohman

**NPM:** 2514101070

## 1. Identifikasi Error, Pesan Error, Penjelasan, dan Cara Perbaikan

Berikut adalah rincian analisis kesalahan (*bug* & *error*) yang ditemukan pada masing-masing file beserta perkiraan pesan error saat dijalankan dan solusi perbaikannya:

### A. File `Form-daftar.php`

* **Letak Kesalahan:**

  * Penulisan deklarasi dokumen tidak lengkap (`<DOCTYPE>` seharusnya `<!DOCTYPE html>`).

  * Tag `<title>` diletakkan di dalam `<body>` bukan di dalam `<head>`.

  * Tag penutup `</fieldset>` berada di luar tag penutup `</form>`.

  * Terdapat tag `<p></p>` kosong sebelum `<label for="agama">`.

* **Pesan / Dampak Error:**

  * Browser tetap merender halaman (*quirks mode*), namun judul halaman di tab browser tidak terbaca optimal dari `<head>`, struktur DOM tidak valid (*malformed HTML*), serta jarak spasi paragraf menjadi berantakan.

* **Cara Perbaikan:**

  * Ubah `<DOCTYPE>` menjadi `<!DOCTYPE html>`.

  * Pindahkan tag `<title>` ke dalam bagian `<head>`.

  * Tempatkan tag `</fieldset>` sebelum `</form>` dan hapus tag `<p></p>` yang kosong.

### B. File `proses-pendaftaran-2.php`

#### 1) Variabel `$sekolah` Tidak Menggunakan Tanda Dollar (`$`)

* **Letak Kesalahan:**

  * Pada baris `sekolah = $_POST['sekolah_asal'];`, penulisan variabel tidak diawali tanda `$`.

* **Pesan Error:**

  * `Parse error: syntax error, unexpected token "="` (atau `unexpected '='`).

* **Cara Perbaikan:**

  * Tambahkan tanda `$` di depan nama variabel menjadi `$sekolah = $_POST['sekolah_asal'];`.

#### 2) Akses Indeks `$_POST` Tanpa Pengecekan & Kata Kunci SQL `VALUE`

* **Letak Kesalahan:**

  * Input radio `jenis_kelamin` diambil langsung (`$_POST['jenis_kelamin']`) tanpa pengecekan `isset()` atau *null coalescing operator* (`??`), sehingga jika pengguna tidak memilih jenis kelamin akan muncul peringatan.

  * Query `INSERT` menggunakan kata kunci `VALUE (...)` alih-alih bentuk standar `VALUES (...)`.

* **Pesan Error:**

  * `Warning: Undefined array key "jenis_kelamin"` (pada PHP 8+).

* **Cara Perbaikan:**

  * Gunakan pengecekan aman seperti `$_POST['jenis_kelamin'] ?? ''` serta gunakan `VALUES (...)` atau *prepared statement* (`mysqli_prepare`).

#### 3) Logika Percabangan `if ($query)` dan Fungsi `header()` Salah Letak

* **Letak Kesalahan:**

  * Blok `if ($query) { } else { }` dibiarkan kosong.

  * Dua perintah `header('Location: index.php?status=sukses');` dan `header('Location: index.php?status=gagal');` ditulis berurutan di luar percabangan.

  * Perintah `die("Akses dilarang...");` berada di luar blok `if (isset($_POST['daftar']))`, sehingga selalu dieksekusi meskipun tombol daftar telah ditekan.

* **Pesan Error / Perilaku:**

  * Eksekusi skrip langsung berhenti dengan tampilan teks `Akses dilarang...` atau mengalami *redirect* yang salah, serta memicu `Warning: Cannot modify header information - headers already sent` apabila ada output sebelumnya.

* **Cara Perbaikan:**

  * Masukkan `header('Location: index.php?status=sukses');` ke dalam blok `if ($query)` dan `header('Location: index.php?status=gagal');` ke dalam blok `else`.

  * Pindahkan `die("Akses dilarang...");` ke dalam blok `else` milik `if (isset($_POST['daftar']))`.

### C. File `koneksi.php`

* **Letak Kesalahan:**

  * Terdapat tag penutup PHP `?>` di baris pertama sebelum tag pembuka `<?php`.

  * Blok kondisi `if (!$db) { }` dibiarkan kosong, sementara `die("Gagal terhubung dengan database: " . mysqli_connect_error());` diletakkan di luar blok `if`, sehingga fungsi `die()` selalu berjalan walaupun koneksi berhasil.

  * Nilai `$password = "12345";` berpotensi tidak cocok dengan pengaturan server lokal bawaan (seperti XAMPP/Laragon yang menggunakan password kosong `""`).

* **Pesan Error / Perilaku:**

  * Karakter `?>` tampil sebagai teks biasa di halaman web, dan aplikasi selalu berhenti dengan pesan `Gagal terhubung dengan database: ...`.

* **Cara Perbaikan:**

  * Hapus `?>` pada baris pertama.

  * Masukkan perintah `die(...)` ke dalam blok `if (!$db) { ... }`.

  * Sesuaikan nilai `$password` dengan konfigurasi MySQL lokal Anda.

### D. Skrip SQL Tabel `calon_siswa`

* **Letak Kesalahan:**

  * Nama tabel ditulis menggunakan spasi (`calon siswa`), seharusnya memakai garis bawah (`calon_siswa`).

  * Penulisan `AUTO INCREMENT` tidak menggunakan garis bawah (`AUTO_INCREMENT`).

  * Tanda *backtick* tidak lengkap pada kolom `nama` (tertulis `` nama`  `` tanpa pembuka).

  * Nama kolom `sekolah asal` menggunakan spasi, seharusnya `sekolah_asal`.

  * Penulisan *collation* salah ketik (`COLLATE='latinl swedish_ci'`, seharusnya `COLLATE='latin1_swedish_ci'`).

  * Penulisan `ENGINE InnoDB` tidak memakai tanda sama dengan (`ENGINE=InnoDB`).

  * Penulisan `AUTO INCREMENT $=13` memiliki spasi dan karakter `$` yang tidak valid.

* **Pesan Error:**

  * `ERROR 1064 (42000): You have an error in your SQL syntax; check the manual that corresponds to your MariaDB/MySQL server version for the right syntax to use...`

* **Cara Perbaikan:**

  * Perbaiki seluruh penamaan tabel, kolom, atribut `AUTO_INCREMENT`, `ENGINE=InnoDB`, dan `COLLATE=latin1_swedish_ci` sesuai standar sintaks SQL MySQL/MariaDB.