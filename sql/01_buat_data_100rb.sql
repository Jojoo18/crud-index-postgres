-- Jalankan sebagai user postgres: sudo -u postgres psql < 01_buat_data_100rb.sql
DROP DATABASE IF EXISTS latihan_index;
CREATE DATABASE latihan_index;
\c latihan_index

-- User untuk aplikasi web (ganti passwordnya)
DROP ROLE IF EXISTS webuser;
CREATE ROLE webuser LOGIN PASSWORD 'ganti_password';

CREATE TABLE pelanggan (
  id             SERIAL PRIMARY KEY,
  nama           VARCHAR(100) NOT NULL,
  email          VARCHAR(100) NOT NULL,
  kota           VARCHAR(50),
  tanggal_daftar DATE
);

-- Isi 100.000 baris sekaligus
INSERT INTO pelanggan (nama, email, kota, tanggal_daftar)
SELECT 'User ' || n,
       'user' || n || '@mail.com',
       'Kota ' || (n % 50),
       DATE '2020-01-01' + (n % 1500)
FROM generate_series(1, 100000) AS n;

-- webuser jadi pemilik tabel supaya boleh CREATE/DROP INDEX dari web
ALTER TABLE pelanggan OWNER TO webuser;
ANALYZE pelanggan;

SELECT COUNT(*) AS jumlah_baris FROM pelanggan;

-- ===== Uji manual (opsional) =====
-- Sebelum index:
-- EXPLAIN ANALYZE SELECT * FROM pelanggan WHERE email = 'user50000@mail.com';
-- CREATE INDEX idx_email ON pelanggan(email);
-- Sesudah index:
-- EXPLAIN ANALYZE SELECT * FROM pelanggan WHERE email = 'user50000@mail.com';
