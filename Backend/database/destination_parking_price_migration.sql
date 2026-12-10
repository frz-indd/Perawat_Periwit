-- Tambahan kolom harga tiket parkir untuk form tambah/edit wisata.
ALTER TABLE wisata ADD COLUMN harga_parkir DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0.00 AFTER harga_tiket;
