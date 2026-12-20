-- Pembaruan v4: like, komentar, favorit, tag, album kolaborasi, feed aktivitas.
-- Jalankan di phpMyAdmin > database classgallery > tab SQL (setelah update_v2 dan update_v3). Data lama aman.
USE classgallery;
ALTER TABLE photos ADD COLUMN IF NOT EXISTS uploader_id INT UNSIGNED NULL;

-- ===== Fitur v4: reaksi, komentar, tag, kolaborasi, aktivitas =====
CREATE TABLE IF NOT EXISTS photo_likes (
  user_id INT UNSIGNED NOT NULL,
  photo_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, photo_id),
  INDEX idx_like_foto (photo_id),
  CONSTRAINT fk_like_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_like_photo FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photo_favorites (
  user_id INT UNSIGNED NOT NULL,
  photo_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, photo_id),
  INDEX idx_fav_foto (photo_id),
  CONSTRAINT fk_fav_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_fav_photo FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photo_comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  photo_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  isi VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_komen_foto (photo_id),
  CONSTRAINT fk_komen_photo FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE,
  CONSTRAINT fk_komen_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS photo_tags (
  photo_id INT UNSIGNED NOT NULL,
  tagged_user_id INT UNSIGNED NOT NULL,
  tagged_by INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (photo_id, tagged_user_id),
  INDEX idx_tag_user (tagged_user_id),
  CONSTRAINT fk_tag_photo  FOREIGN KEY (photo_id)       REFERENCES photos(id) ON DELETE CASCADE,
  CONSTRAINT fk_tag_user   FOREIGN KEY (tagged_user_id) REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS album_collaborators (
  album_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (album_id, user_id),
  INDEX idx_kolab_user (user_id),
  CONSTRAINT fk_kolab_album FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE,
  CONSTRAINT fk_kolab_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  jenis VARCHAR(30) NOT NULL,              -- album_baru, upload, komentar, like, tag, kolaborator
  album_id INT UNSIGNED NULL,
  photo_id INT UNSIGNED NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_akt_waktu (created_at),
  CONSTRAINT fk_akt_user  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
  CONSTRAINT fk_akt_album FOREIGN KEY (album_id) REFERENCES albums(id) ON DELETE CASCADE,
  CONSTRAINT fk_akt_photo FOREIGN KEY (photo_id) REFERENCES photos(id) ON DELETE CASCADE
) ENGINE=InnoDB;
