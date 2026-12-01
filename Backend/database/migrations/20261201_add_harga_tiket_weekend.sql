-- Jalankan satu kali pada database Explore MajaKu sebelum memakai input harga weekend.
ALTER TABLE wisata ADD COLUMN harga_tiket_weekend DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER harga_tiket;
UPDATE wisata SET harga_tiket_weekend = harga_tiket WHERE harga_tiket_weekend = 0;
