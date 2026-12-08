-- Team chat: channels, project channels, direct messages.
-- Messages are ordinary rows (not encrypted) so they can be searched. Nobody, including the
-- Super Admin, can open a direct message or private channel they are not a member of.

CREATE TABLE chat_channels (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(10) NOT NULL DEFAULT 'channel',
  name VARCHAR(80) NULL,
  topic VARCHAR(250) NULL,
  is_private TINYINT(1) NOT NULL DEFAULT 0,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  project_id INT UNSIGNED NULL,
  dm_key VARCHAR(30) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  archived_at DATETIME NULL,
  last_message_at DATETIME NULL,
  UNIQUE KEY uq_chat_channels_name (name),
  UNIQUE KEY uq_chat_channels_project (project_id),
  UNIQUE KEY uq_chat_channels_dm (dm_key),
  CONSTRAINT fk_chat_channels_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_chat_channels_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE chat_members (
  channel_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  last_read_id INT UNSIGNED NOT NULL DEFAULT 0,
  muted TINYINT(1) NOT NULL DEFAULT 0,
  joined_at DATETIME NOT NULL,
  PRIMARY KEY (channel_id, user_id),
  KEY idx_chat_members_user (user_id),
  CONSTRAINT fk_chat_members_channel FOREIGN KEY (channel_id) REFERENCES chat_channels(id) ON DELETE CASCADE,
  CONSTRAINT fk_chat_members_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE chat_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  channel_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  edited_at DATETIME NULL,
  deleted_at DATETIME NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_chat_messages_channel (channel_id, id),
  KEY idx_chat_messages_updated (channel_id, updated_at),
  CONSTRAINT fk_chat_messages_channel FOREIGN KEY (channel_id) REFERENCES chat_channels(id) ON DELETE CASCADE,
  CONSTRAINT fk_chat_messages_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE chat_mentions (
  message_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (message_id, user_id),
  KEY idx_chat_mentions_user (user_id),
  CONSTRAINT fk_chat_mentions_message FOREIGN KEY (message_id) REFERENCES chat_messages(id) ON DELETE CASCADE,
  CONSTRAINT fk_chat_mentions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Everyone who can chat is always in #general.
INSERT INTO chat_channels (type, name, is_private, is_default, created_at) VALUES ('channel', 'general', 0, 1, NOW());

-- Default permissions (editable under Roles & Permissions; the Super Admin always has them).
INSERT IGNORE INTO role_permissions (role_id, perm)
SELECT id, 'chat.use' FROM roles WHERE slug IN ('senior_mgmt', 'dept_head', 'manager', 'member');
INSERT IGNORE INTO role_permissions (role_id, perm)
SELECT id, 'chat.create_channel' FROM roles WHERE slug IN ('senior_mgmt', 'dept_head', 'manager');

-- The last "What's new" announcement each person has closed (the chat announcement is shown once after this update).
ALTER TABLE users ADD COLUMN news_seen VARCHAR(40) NULL AFTER tour_seen_at;
