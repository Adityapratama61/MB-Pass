-- Tambahan tabel untuk notifications
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    message TEXT NOT NULL,
    icon VARCHAR(50) DEFAULT 'info-circle',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id_user) ON DELETE CASCADE
);

-- Insert sample notifications
INSERT INTO notifications (message, icon, is_read) VALUES
('Pendaftaran baru dari John Doe menunggu approval', 'file-text', 0),
('Kuota jalur Wekas hampir penuh', 'exclamation-triangle', 0),
('3 pendaftaran berhasil disetujui hari ini', 'check-circle', 1);

-- Tambahan kolom untuk jalur_pendaki jika belum ada
ALTER TABLE jalur_pendaki 
ADD COLUMN IF NOT EXISTS durasi VARCHAR(50) DEFAULT '6-8 jam',
ADD COLUMN IF NOT EXISTS gambar VARCHAR(255) DEFAULT 'default.jpg';

-- Update data jalur dengan informasi lengkap
UPDATE jalur_pendaki SET 
    durasi = '6-8 jam',
    gambar = 'wekas.jpg'
WHERE nama_jalur = 'wekas';

UPDATE jalur_pendaki SET 
    durasi = '7-9 jam',
    gambar = 'selo.jpg'
WHERE nama_jalur = 'selo';

UPDATE jalur_pendaki SET 
    durasi = '5-7 jam',
    gambar = 'cunthel.jpg'
WHERE nama_jalur = 'cunthel';
