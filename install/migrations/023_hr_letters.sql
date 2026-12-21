-- HR letters: appointment, confirmation, promotion, salary revision, transfer, experience, relieving, employment
-- certificate, warning and HR's own templates. Offer letters stay in offer_letters (they have their own accept flow).
-- letter_templates: the text of a built-in letter changed by HR (same code), or a letter HR added (code c_...).
-- hr_letters: each letter issued, as an encrypted snapshot, so later changes to the template, salary or employee
-- record never change a letter already issued.
CREATE TABLE letter_templates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(120) NOT NULL,
  body TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  updated_by INT UNSIGNED NULL,
  UNIQUE KEY uq_ltpl_code (code),
  CONSTRAINT fk_ltpl_editor FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hr_letters (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(40) NOT NULL,
  title VARCHAR(150) NOT NULL,
  ref_no VARCHAR(60) NOT NULL,
  issued_on DATE NOT NULL,
  effective_date DATE NULL,
  data MEDIUMTEXT NOT NULL,
  has_salary TINYINT(1) NOT NULL DEFAULT 0,
  shared TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('issued','withdrawn') NOT NULL DEFAULT 'issued',
  withdrawn_at DATETIME NULL,
  withdrawn_by INT UNSIGNED NULL,
  withdraw_reason VARCHAR(255) NULL,
  issued_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_hl_ref (ref_no),
  KEY idx_hl_user (user_id, status),
  KEY idx_hl_type (type, issued_on),
  CONSTRAINT fk_hl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_hl_issuer FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_hl_withdrawer FOREIGN KEY (withdrawn_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
