-- Employee HR details (self-service, verified by HR). Every value is stored encrypted
-- with the app_key from config.php, so keep a safe copy of that file.

CREATE TABLE hr_profiles (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  locked TINYINT(1) NOT NULL DEFAULT 0,
  hr_note VARCHAR(500) NULL,
  submitted_at DATETIME NULL,
  verified_at DATETIME NULL,
  verified_by INT UNSIGNED NULL,
  updated_at DATETIME NULL,
  KEY idx_hr_profiles_status (status),
  CONSTRAINT fk_hr_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_hr_profiles_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hr_details (
  user_id INT UNSIGNED NOT NULL,
  field VARCHAR(40) NOT NULL,
  value TEXT NOT NULL,
  updated_at DATETIME NOT NULL,
  updated_by INT UNSIGNED NULL,
  PRIMARY KEY (user_id, field),
  CONSTRAINT fk_hr_details_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_hr_details_editor FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hr_documents (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  doc_type VARCHAR(30) NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(80) NOT NULL,
  mime VARCHAR(100) NULL,
  size_bytes INT UNSIGNED NOT NULL DEFAULT 0,
  uploaded_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  KEY idx_hr_documents_user (user_id),
  CONSTRAINT fk_hr_documents_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_hr_documents_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
