-- Buka phpMyAdmin (http://localhost/phpmyadmin)
-- Klik menu "SQL" di bagian atas, lalu copy-paste semua kode di bawah ini dan tekan "Go" (Kirim)


-- Tabel untuk Aplikasi Smart Plate
CREATE TABLE IF NOT EXISTS tb_makanan (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nama_makanan    VARCHAR(100) UNIQUE,
    spesies         VARCHAR(150),
    icon            VARCHAR(10),
    karbohidrat     INT DEFAULT 0,
    protein         INT DEFAULT 0,
    lemak           INT DEFAULT 0,
    serat           INT DEFAULT 0,
    skor_lokal      INT DEFAULT 50,
    jejak_karbon    VARCHAR(50) DEFAULT 'Unknown',
    genetic_diversity INT DEFAULT 0,
    ecosystem_link  INT DEFAULT 0,
    ecosystem_tags  TEXT,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Jika tabel sudah ada, tambah kolom baru (jalankan ini jika dapat error kolom tidak ada)
ALTER TABLE tb_makanan ADD COLUMN IF NOT EXISTS genetic_diversity INT DEFAULT 0;
ALTER TABLE tb_makanan ADD COLUMN IF NOT EXISTS ecosystem_link    INT DEFAULT 0;
ALTER TABLE tb_makanan ADD COLUMN IF NOT EXISTS ecosystem_tags    TEXT;

-- Data awal Smart Plate
INSERT INTO tb_makanan (nama_makanan, spesies, icon, karbohidrat, protein, lemak, serat, skor_lokal, jejak_karbon, genetic_diversity, ecosystem_link, ecosystem_tags)
VALUES
('Nasi',       'Oryza sativa',           '🍚', 40,  3, 0,  1, 90, 'Low',      70, 2, 'Sawah Irigasi,Ekosistem Rawa'),
('Tempe',      'Glycine max',            '🫘', 10, 19, 11, 6, 85, 'Low',      75, 2, 'Ladang Kedelai,Kebun Rakyat'),
('Ikan Nila',  'Oreochromis niloticus',  '🐟',  0, 26, 3,  0, 80, 'Low',      60, 3, 'Kolam Budidaya,Sungai,Danau'),
('Kangkung',   'Ipomoea aquatica',       '🌿',  3,  3, 0,  2, 95, 'Very Low', 85, 2, 'Rawa,Kebun Sayur'),
('Wortel',     'Daucus carota',          '🥕', 10,  1, 0,  3, 70, 'Low',      50, 1, 'Lahan Pertanian')
ON DUPLICATE KEY UPDATE spesies=VALUES(spesies);

-- Tabel untuk Aplikasi Micro Spring
CREATE TABLE IF NOT EXISTS tb_microspring (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_mata_air VARCHAR(20),
    nama VARCHAR(150),
    lokasi VARCHAR(150),
    debit FLOAT,
    mshi FLOAT,
    status VARCHAR(50),
    lat DECIMAL(10, 6),
    lng DECIMAL(10, 6),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Memasukkan data awal Micro Spring
INSERT INTO tb_microspring (kode_mata_air, nama, lokasi, debit, mshi, status, lat, lng) VALUES
('MS-001', 'Cibogo', 'Bogor', 1.82, 91, 'healthy', -6.610000, 106.800000),
('MS-002', 'Cilember', 'Bogor', 1.14, 84, 'healthy', -6.670000, 106.820000),
('MS-003', 'Cisarua', 'Bogor', 0.71, 68, 'warning', -6.700000, 106.880000),
('MS-004', 'Cisadon', 'Bogor', 0.48, 54, 'warning', -6.640000, 106.910000),
('MS-005', 'Ciapus', 'Bogor', 0.21, 37, 'danger', -6.740000, 106.760000),
('MS-006', 'Gunung Bunder', 'Bogor', 1.36, 88, 'healthy', -6.560000, 106.720000);

-- Tabel untuk Aplikasi 1Village1Park
CREATE TABLE IF NOT EXISTS tb_onevillage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    village_name VARCHAR(150),
    park_name VARCHAR(150),
    rei_score FLOAT,
    lat DECIMAL(10, 6),
    lng DECIMAL(10, 6),
    geom POINT, -- Fitur Spasial Bawaan MySQL
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
