-- Ask Seyal: people type a question and an AI model answers it from Seyal's data.
-- The model never sees the database; it can only call fixed lookups that run as the person asking (app/ai_tools.php).

-- Every question, kept for the person's own history and the daily limit.
-- Only the person who asked can read the question and answer; admins see counts only.
CREATE TABLE IF NOT EXISTS ask_queries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  question TEXT NOT NULL,
  answer_format VARCHAR(10) NOT NULL DEFAULT 'auto',
  answer MEDIUMTEXT NULL,
  tools_used TEXT NULL,
  key_source VARCHAR(10) NOT NULL DEFAULT 'company',
  provider VARCHAR(20) NOT NULL,
  model VARCHAR(80) NOT NULL,
  input_tokens INT UNSIGNED NOT NULL DEFAULT 0,
  output_tokens INT UNSIGNED NOT NULL DEFAULT 0,
  ms INT UNSIGNED NOT NULL DEFAULT 0,
  error VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_ask_queries_user (user_id, created_at),
  KEY idx_ask_queries_created (created_at),
  CONSTRAINT fk_ask_queries_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A person's own AI key (when the administrator allows personal keys). Used only for that person's questions.
CREATE TABLE IF NOT EXISTS ask_user_keys (
  user_id INT UNSIGNED NOT NULL PRIMARY KEY,
  provider VARCHAR(20) NOT NULL,
  model VARCHAR(80) NOT NULL,
  api_key TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  updated_at DATETIME NOT NULL,
  CONSTRAINT fk_ask_user_keys_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Everyone except client logins may ask by default (editable under Roles & Permissions).
INSERT IGNORE INTO role_permissions (role_id, perm)
SELECT id, 'ask.use' FROM roles WHERE slug <> 'client';

-- Clean up after an early test version of this feature (table ai_queries, migration 013_ask_ai.sql).
-- Nothing reads them; this does nothing on installs that never had them.
DROP TABLE IF EXISTS ai_queries;
DELETE FROM migrations WHERE id = '013_ask_ai.sql';
