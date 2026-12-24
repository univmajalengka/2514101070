<?php
require_once __DIR__ . '/koneksi.php';

function rupiah($angka)
{
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}

function bersihkan($nilai)
{
    return trim((string)$nilai);
}

$harga_layanan = [
    'penginapan' => 1000000,
    'transportasi' => 1200000,
    'makanan' => 500000,
];

$errors = [];
$edit_data = null;
$flash = [
    'type' => bersihkan($_GET['status'] ?? ''),
    'message' => bersihkan($_GET['msg'] ?? ''),
];

$form = [
    'nama' => '',
    'hp' => '',
    'tanggal_pesan' => '',
    'waktu' => '',
    'peserta' => '',
    'layanan_penginapan' => 0,
    'layanan_transportasi' => 0,
    'layanan_makanan' => 0,
    'harga_paket' => 0,
    'jumlah_tagihan' => 0,
];

$action = bersihkan($_GET['action'] ?? '');
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($action === 'hapus' && $id > 0) {
    $stmt = mysqli_prepare($koneksi, "DELETE FROM pesanan WHERE id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if ($ok) {
            header('Location: index.php?status=success&msg=' . urlencode('Data pesanan berhasil dihapus.'));
            exit;
        }
    }
    header('Location: index.php?status=error&msg=' . urlencode('Gagal menghapus data pesanan.'));
    exit;
}

if ($action === 'edit' && $id > 0) {
    $stmt = mysqli_prepare($koneksi, "SELECT id, nama, hp, tanggal_pesan, waktu, peserta, layanan_penginapan, layanan_transportasi, layanan_makanan, harga_paket, jumlah_tagihan FROM pesanan WHERE id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $edit_data = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        if ($edit_data) {
            $form = [
                'nama' => $edit_data['nama'],
                'hp' => $edit_data['hp'],
                'tanggal_pesan' => $edit_data['tanggal_pesan'],
                'waktu' => (string)$edit_data['waktu'],
                'peserta' => (string)$edit_data['peserta'],
                'layanan_penginapan' => (int)$edit_data['layanan_penginapan'],
                'layanan_transportasi' => (int)$edit_data['layanan_transportasi'],
                'layanan_makanan' => (int)$edit_data['layanan_makanan'],
                'harga_paket' => (int)$edit_data['harga_paket'],
                'jumlah_tagihan' => (int)$edit_data['jumlah_tagihan'],
            ];
        } else {
            $flash = ['type' => 'error', 'message' => 'Data pesanan tidak ditemukan.'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_post = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $nama = bersihkan($_POST['nama'] ?? '');
    $hp = bersihkan($_POST['hp'] ?? '');
    $tanggal_pesan = bersihkan($_POST['tanggal_pesan'] ?? '');
    $waktu_raw = bersihkan($_POST['waktu'] ?? '');
    $peserta_raw = bersihkan($_POST['peserta'] ?? '');
    $layanan_penginapan = isset($_POST['layanan_penginapan']) ? 1 : 0;
    $layanan_transportasi = isset($_POST['layanan_transportasi']) ? 1 : 0;
    $layanan_makanan = isset($_POST['layanan_makanan']) ? 1 : 0;

    $form['nama'] = $nama;
    $form['hp'] = $hp;
    $form['tanggal_pesan'] = $tanggal_pesan;
    $form['waktu'] = $waktu_raw;
    $form['peserta'] = $peserta_raw;
    $form['layanan_penginapan'] = $layanan_penginapan;
    $form['layanan_transportasi'] = $layanan_transportasi;
    $form['layanan_makanan'] = $layanan_makanan;

    if ($nama === '') {
        $errors[] = 'Nama pemesan wajib diisi.';
    }
    if ($hp === '') {
        $errors[] = 'Nomor HP wajib diisi.';
    } elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $hp)) {
        $errors[] = 'Nomor HP tidak valid.';
    }

    if ($tanggal_pesan === '') {
        $errors[] = 'Tanggal pesan wajib diisi.';
    } else {
        $dt = DateTime::createFromFormat('Y-m-d', $tanggal_pesan);
        $dt_errors = DateTime::getLastErrors();
        $is_valid_date = $dt && $dt->format('Y-m-d') === $tanggal_pesan;
        if (!$is_valid_date || ($dt_errors !== false && (($dt_errors['warning_count'] ?? 0) > 0 || ($dt_errors['error_count'] ?? 0) > 0))) {
            $errors[] = 'Format tanggal pesan tidak valid.';
        }
    }

    if ($waktu_raw === '' || !ctype_digit($waktu_raw) || (int)$waktu_raw < 1) {
        $errors[] = 'Waktu perjalanan harus berupa angka dan minimal 1 hari.';
    }
    if ($peserta_raw === '' || !ctype_digit($peserta_raw) || (int)$peserta_raw < 1) {
        $errors[] = 'Jumlah peserta harus berupa angka dan minimal 1 orang.';
    }

    if ($layanan_penginapan === 0 && $layanan_transportasi === 0 && $layanan_makanan === 0) {
        $errors[] = 'Pilih minimal satu layanan paket wisata.';
    }

    $waktu = (int)$waktu_raw;
    $peserta = (int)$peserta_raw;

    // Hitung ulang di server (aman, tidak bergantung input client)
    $harga_paket = 0;
    if ($layanan_penginapan === 1) {
        $harga_paket += $harga_layanan['penginapan'];
    }
    if ($layanan_transportasi === 1) {
        $harga_paket += $harga_layanan['transportasi'];
    }
    if ($layanan_makanan === 1) {
        $harga_paket += $harga_layanan['makanan'];
    }
    $jumlah_tagihan = $waktu * $peserta * $harga_paket;

    $form['harga_paket'] = $harga_paket;
    $form['jumlah_tagihan'] = $jumlah_tagihan;

    if (empty($errors)) {
        if ($id_post > 0) {
            $stmt = mysqli_prepare($koneksi, "UPDATE pesanan SET nama = ?, hp = ?, tanggal_pesan = ?, waktu = ?, peserta = ?, layanan_penginapan = ?, layanan_transportasi = ?, layanan_makanan = ?, harga_paket = ?, jumlah_tagihan = ? WHERE id = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'sssiiiiiiii', $nama, $hp, $tanggal_pesan, $waktu, $peserta, $layanan_penginapan, $layanan_transportasi, $layanan_makanan, $harga_paket, $jumlah_tagihan, $id_post);
                $ok = mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                if ($ok) {
                    header('Location: index.php?status=success&msg=' . urlencode('Data pesanan berhasil diperbarui.'));
                    exit;
                }
            }
            $errors[] = 'Gagal memperbarui data pesanan.';
        } else {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO pesanan (nama, hp, tanggal_pesan, waktu, peserta, layanan_penginapan, layanan_transportasi, layanan_makanan, harga_paket, jumlah_tagihan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'sssiiiiiii', $nama, $hp, $tanggal_pesan, $waktu, $peserta, $layanan_penginapan, $layanan_transportasi, $layanan_makanan, $harga_paket, $jumlah_tagihan);
                $ok = mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                if ($ok) {
                    header('Location: index.php?status=success&msg=' . urlencode('Data pesanan berhasil disimpan.'));
                    exit;
                }
            }
            $errors[] = 'Gagal menyimpan data pesanan.';
        }
    }

    if (!empty($errors)) {
        $flash = ['type' => 'error', 'message' => implode(' ', $errors)];
        if ($id_post > 0) {
            $edit_data = ['id' => $id_post];
        }
    }
}

$daftar_pesanan = [];
$result = mysqli_query($koneksi, "SELECT id, nama, hp, tanggal_pesan, waktu, peserta, layanan_penginapan, layanan_transportasi, layanan_makanan, harga_paket, jumlah_tagihan FROM pesanan ORDER BY id DESC");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $daftar_pesanan[] = $row;
    }
    mysqli_free_result($result);
}

$form_action = 'index.php';
$is_edit = ($action === 'edit' && $edit_data && isset($edit_data['id'])) || (isset($edit_data['id']) && (int)$edit_data['id'] > 0);
$edit_id = $is_edit ? (int)$edit_data['id'] : 0;
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="description" content="Pesan paket wisata Gunung Ciremai dengan mudah. Pilih layanan penginapan, transportasi, dan makanan, lalu hitung total tagihan secara otomatis." />
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%2300b4d8'/%3E%3Cpath d='M10 46 L26 18 L36 32 L42 24 L54 46 Z' fill='%23ffffff'/%3E%3Ccircle cx='46' cy='18' r='5' fill='%23ffe066'/%3E%3C/svg%3E" />
    <title>Wisata Gunung Ciremai - Pemesanan Paket Wisata</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="asset/css/style.css" />
  </head>
  <body>
    <nav class="navbar navbar-expand-lg navbar-ciremai sticky-top" id="mainNavbar">
      <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="#beranda">
          <i class="fa-solid fa-mountain-sun fa-lg"></i>
          <div class="lh-1">
            <span class="fw-bold d-block">Wisata Gunung Ciremai</span>
            <small style="font-size: 0.7rem; opacity: 0.9">Pesona Alam &amp; Petualangan</small>
          </div>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navCiremai" aria-controls="navCiremai" aria-expanded="false" aria-label="Toggle navigation">
          <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navCiremai">
          <ul class="navbar-nav ms-auto mb-2 mb-lg-0 gap-lg-1">
            <li class="nav-item"><a class="nav-link active" href="#beranda"><i class="fa-solid fa-house me-1"></i>Beranda</a></li>
            <li class="nav-item"><a class="nav-link" href="#paket"><i class="fa-solid fa-suitcase-rolling me-1"></i>Paket Wisata</a></li>
            <li class="nav-item"><a class="nav-link" href="#pemesanan"><i class="fa-solid fa-pen-to-square me-1"></i>Pemesanan</a></li>
            <li class="nav-item"><a class="nav-link" href="#daftar-pesanan"><i class="fa-solid fa-table-list me-1"></i>Daftar Pesanan</a></li>
          </ul>
        </div>
      </div>
    </nav>

    <header id="beranda" class="hero-section">
      <div class="container px-4 py-5" style="max-width: 860px" data-aos="fade-up">
        <span class="badge hero-badge rounded-pill px-3 py-2 mb-3 text-uppercase">
          <i class="fa-solid fa-location-dot me-1"></i> Jawa Barat, Indonesia
        </span>
        <h1 class="display-4 fw-bold mb-3">Wisata Gunung Ciremai</h1>
        <p class="lead mb-4" style="text-shadow: 0 1px 6px rgba(0, 0, 0, 0.6)">
          Jelajahi keindahan Gunung Ciremai, gunung tertinggi di Jawa Barat dengan puncak setinggi 3.078 mdpl.
          Nikmati udara sejuk pegunungan, hamparan hutan tropis, savana yang menawan, serta pengalaman pendakian,
          camping, dan outbound yang tak terlupakan.
        </p>
        <div class="d-flex flex-wrap justify-content-center gap-3">
          <a href="#paket" class="btn btn-ciremai btn-lg px-4"><i class="fa-solid fa-suitcase-rolling me-1"></i> Lihat Paket Wisata</a>
          <a href="#pemesanan" class="btn btn-outline-light btn-lg px-4 fw-semibold"><i class="fa-solid fa-calendar-check me-1"></i> Pesan Sekarang</a>
        </div>
      </div>
    </header>

    <section id="paket" class="py-5">
      <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
          <h2 class="fw-bold section-title">Paket Wisata Gunung Ciremai</h2>
          <p class="text-muted mt-3">Pilihan paket terbaik untuk menjelajahi keindahan Gunung Ciremai bersama keluarga maupun rombongan.</p>
        </div>

        <div class="row g-4">
          <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="0">
            <div class="card card-paket shadow-sm h-100">
              <img src="asset/foto/paket-1.jpg" class="card-img-top" alt="Paket Pendakian Jalur Palutungan" />
              <div class="card-body d-flex flex-column">
                <span class="badge bg-ciremai-light text-ciremai mb-2 align-self-start">Favorit Pendaki</span>
                <h5 class="card-title fw-bold">Paket Pendakian Jalur Palutungan</h5>
                <p class="card-text text-muted small flex-grow-1">Pendakian menuju Puncak Gunung Ciremai melalui jalur Palutungan, Kuningan. Dilengkapi pemandu berpengalaman, tenda, dan logistik selama perjalanan.</p>
                <div class="d-flex justify-content-between align-items-center">
                  <span class="fw-bold text-ciremai">Mulai pilih layanan</span>
                  <a href="#pemesanan" class="btn btn-ciremai btn-sm">Pesan</a>
                </div>
              </div>
            </div>
          </div>

          <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
            <div class="card card-paket shadow-sm h-100">
              <img src="asset/foto/paket-2.jpg" class="card-img-top" alt="Paket Camping & Outbound" />
              <div class="card-body d-flex flex-column">
                <span class="badge bg-ciremai-light text-ciremai mb-2 align-self-start">Keluarga &amp; Rombongan</span>
                <h5 class="card-title fw-bold">Paket Camping &amp; Outbound</h5>
                <p class="card-text text-muted small flex-grow-1">Bermalam di savana Ciremai dengan aktivitas api unggun, outbound, dan permainan tim yang seru di tengah sejuknya pegunungan.</p>
                <div class="d-flex justify-content-between align-items-center">
                  <span class="fw-bold text-ciremai">Mulai pilih layanan</span>
                  <a href="#pemesanan" class="btn btn-ciremai btn-sm">Pesan</a>
                </div>
              </div>
            </div>
          </div>

          <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
            <div class="card card-paket shadow-sm h-100">
              <img src="asset/foto/paket-3.jpg" class="card-img-top" alt="Paket Wisata Alam & Edukasi" />
              <div class="card-body d-flex flex-column">
                <span class="badge bg-ciremai-light text-ciremai mb-2 align-self-start">Edukasi Alam</span>
                <h5 class="card-title fw-bold">Paket Wisata Alam &amp; Edukasi</h5>
                <p class="card-text text-muted small flex-grow-1">Eksplorasi air terjun, kebun teh, dan keanekaragaman hayati lereng Ciremai bersama pemandu lokal, cocok untuk kegiatan study tour.</p>
                <div class="d-flex justify-content-between align-items-center">
                  <span class="fw-bold text-ciremai">Mulai pilih layanan</span>
                  <a href="#pemesanan" class="btn btn-ciremai btn-sm">Pesan</a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="mt-5">
          <div class="text-center mb-4" data-aos="fade-up">
            <h3 class="fw-bold text-ciremai"><i class="fa-solid fa-video text-ciremai me-1"></i> Video Promosi Wisata Gunung Ciremai</h3>
          </div>
          <div class="row g-4">
            <div class="col-md-6 col-lg-4" data-aos="zoom-in" data-aos-delay="0">
              <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                <div class="ratio ratio-16x9">
                  <video controls preload="metadata">
                    <source src="asset/video/video-1.mp4" type="video/mp4" />
                    Browser Anda tidak mendukung tag video.
                  </video>
                </div>
              </div>
            </div>
            <div class="col-md-6 col-lg-4" data-aos="zoom-in" data-aos-delay="100">
              <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                <div class="ratio ratio-16x9">
                  <video controls preload="metadata">
                    <source src="asset/video/video-2.mp4" type="video/mp4" />
                    Browser Anda tidak mendukung tag video.
                  </video>
                </div>
              </div>
            </div>
            <div class="col-md-6 col-lg-4" data-aos="zoom-in" data-aos-delay="200">
              <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                <div class="ratio ratio-16x9">
                  <video controls preload="metadata">
                    <source src="asset/video/video-3.mp4" type="video/mp4" />
                    Browser Anda tidak mendukung tag video.
                  </video>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="pemesanan" class="py-5 bg-ciremai-light">
      <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
          <h2 class="fw-bold section-title">Form Pemesanan Paket</h2>
          <p class="text-muted mt-3">Isi data perjalanan Anda. Harga paket dan total tagihan dihitung otomatis dan transparan.</p>
        </div>

        <div class="row g-4">
          <div class="col-lg-7" data-aos="fade-right">
            <div class="card border-0 shadow-sm rounded-4">
              <div class="card-body p-4 p-md-5">
                <?php if ($is_edit): ?>
                  <div class="alert alert-info py-2 mb-4">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Mode edit: Anda sedang mengubah data pesanan.
                  </div>
                <?php endif; ?>

                <form id="orderForm" method="post" action="<?php echo htmlspecialchars($form_action); ?>" novalidate>
                  <input type="hidden" name="id" id="editId" value="<?php echo (int)$edit_id; ?>" />

                  <p class="form-section-title mb-3"><i class="fa-solid fa-user me-1"></i> Data Pemesan</p>
                  <div class="row g-3 mb-4">
                    <div class="col-md-6">
                      <label for="nama" class="form-label fw-semibold">Nama Pemesan <span class="text-danger">*</span></label>
                      <input type="text" class="form-control" id="nama" name="nama" placeholder="Masukkan nama lengkap" value="<?php echo htmlspecialchars($form['nama']); ?>" required />
                    </div>
                    <div class="col-md-6">
                      <label for="hp" class="form-label fw-semibold">Nomor HP <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <span class="input-group-text">+62</span>
                        <input type="tel" class="form-control" id="hp" name="hp" placeholder="8123456789" value="<?php echo htmlspecialchars($form['hp']); ?>" required />
                      </div>
                    </div>
                    <div class="col-md-6">
                      <label for="tanggal" class="form-label fw-semibold">Tanggal Pesan <span class="text-danger">*</span></label>
                      <input type="date" class="form-control" id="tanggal" name="tanggal_pesan" value="<?php echo htmlspecialchars($form['tanggal_pesan']); ?>" required />
                    </div>
                  </div>

                  <p class="form-section-title mb-3"><i class="fa-solid fa-route me-1"></i> Detail Perjalanan</p>
                  <div class="row g-3 mb-4">
                    <div class="col-md-6">
                      <label for="waktu" class="form-label fw-semibold">Waktu Perjalanan (Hari) <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input type="number" class="form-control" id="waktu" name="waktu" min="1" value="<?php echo htmlspecialchars($form['waktu'] !== '' ? $form['waktu'] : '1'); ?>" required />
                        <span class="input-group-text">Hari</span>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <label for="peserta" class="form-label fw-semibold">Jumlah Peserta <span class="text-danger">*</span></label>
                      <div class="input-group">
                        <input type="number" class="form-control" id="peserta" name="peserta" min="1" value="<?php echo htmlspecialchars($form['peserta'] !== '' ? $form['peserta'] : '1'); ?>" required />
                        <span class="input-group-text">Orang</span>
                      </div>
                    </div>
                  </div>

                  <p class="form-section-title mb-3">
                    <i class="fa-solid fa-concierge-bell me-1"></i> Layanan Paket
                    <span class="text-danger">*</span>
                    <span class="text-muted fw-normal text-lowercase">(pilih minimal satu)</span>
                  </p>
                  <div class="row g-3 mb-4">
                    <div class="col-md-4">
                      <label class="layanan-card d-block mb-0" for="penginapan">
                        <div class="form-check mb-0">
                          <input class="form-check-input" type="checkbox" id="penginapan" name="layanan_penginapan" value="1" <?php echo ((int)$form['layanan_penginapan'] === 1) ? 'checked' : ''; ?> />
                          <span class="form-check-label fw-semibold">Penginapan</span>
                        </div>
                        <small class="text-muted d-block mt-1">Rp 1.000.000</small>
                      </label>
                    </div>
                    <div class="col-md-4">
                      <label class="layanan-card d-block mb-0" for="transportasi">
                        <div class="form-check mb-0">
                          <input class="form-check-input" type="checkbox" id="transportasi" name="layanan_transportasi" value="1" <?php echo ((int)$form['layanan_transportasi'] === 1) ? 'checked' : ''; ?> />
                          <span class="form-check-label fw-semibold">Transportasi</span>
                        </div>
                        <small class="text-muted d-block mt-1">Rp 1.200.000</small>
                      </label>
                    </div>
                    <div class="col-md-4">
                      <label class="layanan-card d-block mb-0" for="makanan">
                        <div class="form-check mb-0">
                          <input class="form-check-input" type="checkbox" id="makanan" name="layanan_makanan" value="1" <?php echo ((int)$form['layanan_makanan'] === 1) ? 'checked' : ''; ?> />
                          <span class="form-check-label fw-semibold">Service / Makanan</span>
                        </div>
                        <small class="text-muted d-block mt-1">Rp 500.000</small>
                      </label>
                    </div>
                  </div>

                  <div class="d-flex flex-wrap gap-2 pt-2">
                    <button type="submit" class="btn btn-ciremai px-4" id="btnSimpan">
                      <i class="fa-solid fa-floppy-disk me-1"></i> Simpan
                    </button>
                    <button type="button" class="btn btn-outline-primary" id="btnHitung"><i class="fa-solid fa-calculator me-1"></i> Hitung</button>
                    <button type="button" class="btn btn-outline-secondary" id="btnReset"><i class="fa-solid fa-rotate-left me-1"></i> Reset</button>
                    <?php if ($is_edit): ?>
                      <a href="index.php#pemesanan" class="btn btn-outline-danger"><i class="fa-solid fa-xmark me-1"></i> Batal Edit</a>
                    <?php endif; ?>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <div class="col-lg-5" data-aos="fade-left">
            <div class="card border-0 shadow-sm rounded-4 summary-card">
              <div class="card-header text-white fw-semibold" style="background-color: var(--sky-blue)">
                <i class="fa-solid fa-calculator me-1"></i> Rincian Biaya
              </div>
              <div class="card-body">
                <ul id="rincian" class="list-unstyled mb-0"></ul>
                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                  <span class="fw-semibold">Harga Paket</span>
                  <span id="hargaPaketText" class="fw-semibold"><?php echo rupiah((int)$form['harga_paket']); ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                  <span class="fw-bold fs-5">Total Tagihan</span>
                  <span id="totalTagihanText" class="fw-bold fs-5 text-ciremai"><?php echo rupiah((int)$form['jumlah_tagihan']); ?></span>
                </div>
                <div class="alert alert-light border mt-3 mb-0 small text-muted">
                  <i class="fa-solid fa-circle-info me-1 text-ciremai"></i>
                  Harga Paket Perjalanan = jumlah layanan yang dipilih. Total Tagihan = Waktu Perjalanan (Hari) &times; Jumlah Peserta &times; Harga Paket Perjalanan.
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
    <section id="daftar-pesanan" class="py-5">
      <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3" data-aos="fade-up">
          <div>
            <h2 class="fw-bold mb-1">Daftar Pesanan</h2>
            <p class="text-muted mb-0 small">Riwayat pemesanan paket wisata Gunung Ciremai.</p>
          </div>
          <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-2">
            <div class="input-group search-wrap">
              <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
              <input type="text" class="form-control" id="searchInput" placeholder="Cari nama pemesan..." aria-label="Cari nama pemesan" />
            </div>
            <span class="badge bg-ciremai-light text-ciremai fs-6 align-self-start align-self-sm-center">Total: <span id="totalPesanan"><?php echo count($daftar_pesanan); ?></span> pesanan</span>
          </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4" data-aos="fade-up">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead style="background-color: var(--sky-blue); color: #fff">
                <tr>
                  <th scope="col">No</th>
                  <th scope="col">Nama</th>
                  <th scope="col">Phone</th>
                  <th scope="col">Tanggal Pesan</th>
                  <th scope="col">Jumlah Peserta</th>
                  <th scope="col">Jumlah Hari</th>
                  <th scope="col">Akomodasi</th>
                  <th scope="col">Transportasi</th>
                  <th scope="col">Service/Makanan</th>
                  <th scope="col">Harga Paket</th>
                  <th scope="col">Total Tagihan</th>
                  <th scope="col" class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody id="tabelBody">
                <?php if (count($daftar_pesanan) === 0): ?>
                  <tr class="empty-row">
                    <td colspan="12" class="text-center text-muted py-4">Belum ada data pesanan.</td>
                  </tr>
                <?php else: ?>
                  <?php $no = 1; foreach ($daftar_pesanan as $row): ?>
                    <tr data-row="pesanan" data-nama="<?php echo htmlspecialchars(strtolower($row['nama']), ENT_QUOTES, 'UTF-8'); ?>">
                      <td><?php echo $no++; ?></td>
                      <td class="fw-semibold"><?php echo htmlspecialchars($row['nama']); ?></td>
                      <td><?php echo htmlspecialchars($row['hp']); ?></td>
                      <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($row['tanggal_pesan']))); ?></td>
                      <td><?php echo (int)$row['peserta']; ?></td>
                      <td><?php echo (int)$row['waktu']; ?></td>
                      <td class="text-center"><?php echo ((int)$row['layanan_penginapan'] === 1) ? 'Y' : 'N'; ?></td>
                      <td class="text-center"><?php echo ((int)$row['layanan_transportasi'] === 1) ? 'Y' : 'N'; ?></td>
                      <td class="text-center"><?php echo ((int)$row['layanan_makanan'] === 1) ? 'Y' : 'N'; ?></td>
                      <td><?php echo rupiah((int)$row['harga_paket']); ?></td>
                      <td class="fw-bold text-ciremai"><?php echo rupiah((int)$row['jumlah_tagihan']); ?></td>
                      <td class="text-nowrap text-center">
                        <a class="btn btn-sm btn-warning me-1" href="index.php?action=edit&id=<?php echo (int)$row['id']; ?>#pemesanan" title="Edit">
                          <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                        <a class="btn btn-sm btn-danger btn-hapus" href="index.php?action=hapus&id=<?php echo (int)$row['id']; ?>" data-nama="<?php echo htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8'); ?>" title="Hapus">
                          <i class="fa-solid fa-trash-can"></i>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
        <div id="noSearchResult" class="text-center text-muted py-3 d-none">Data pesanan tidak ditemukan.</div>
      </div>
    </section>

    <footer class="footer-ciremai py-4 mt-3">
      <div class="container text-center">
        <div class="mb-2">
          <i class="fa-solid fa-mountain-sun fa-lg me-1"></i>
          <span class="fw-semibold text-white">Wisata Gunung Ciremai</span>
        </div>
        <p class="mb-0 small">&copy; 2026 Wisata Gunung Ciremai</p>
      </div>
    </footer>

    <button type="button" id="backToTop" class="back-to-top" aria-label="Kembali ke atas">
      <i class="fa-solid fa-arrow-up"></i>
    </button>

    <script>
      window.APP_FLASH = <?php echo json_encode($flash, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <script src="asset/js/script.js"></script>
  </body>
</html>
