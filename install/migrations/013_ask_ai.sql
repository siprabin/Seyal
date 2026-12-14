-- Ask AI: managers type a question and an AI model answers it from Seyal's data.
-- The model never sees the database; it can only call fixed, permission-checked lookups (app/ai_tools.php).
-- Every question is logged here so admins can see usage and cost.

CREATE TABLE ai_queries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  question TEXT NOT NULL,
  answer MEDIUMTEXT NULL,
  tools_used TEXT NULL,
  provider VARCHAR(20) NOT NULL,
  model VARCHAR(80) NOT NULL,
  input_tokens INT UNSIGNED NOT NULL DEFAULT 0,
  output_tokens INT UNSIGNED NOT NULL DEFAULT 0,
  ms INT UNSIGNED NOT NULL DEFAULT 0,
  error VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  KEY idx_ai_queries_user (user_id, created_at),
  KEY idx_ai_queries_created (created_at),
  CONSTRAINT fk_ai_queries_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default permission (editable under Roles & Permissions; the Super Admin always has it).
INSERT IGNORE INTO role_permissions (role_id, perm)
SELECT id, 'ai.ask' FROM roles WHERE slug IN ('senior_mgmt', 'dept_head', 'manager');
