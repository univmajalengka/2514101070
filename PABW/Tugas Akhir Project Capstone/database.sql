-- Tabel: pesanan

DROP TABLE IF EXISTS pesanan;

CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  hp VARCHAR(30) NOT NULL,
  tanggal_pesan DATE NOT NULL,
  waktu INT NOT NULL,
  peserta INT NOT NULL,
  layanan_penginapan TINYINT(1) NOT NULL DEFAULT 0,
  layanan_transportasi TINYINT(1) NOT NULL DEFAULT 0,
  layanan_makanan TINYINT(1) NOT NULL DEFAULT 0,
  harga_paket INT NOT NULL,
  jumlah_tagihan INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;