-- Per-person HR access, on top of role permissions: 0 = only what the role allows, 1 = view HR records, 2 = view and manage.
-- Set by a Super Admin on the user's edit form, so an HR person can have any role.
ALTER TABLE users ADD COLUMN hr_access TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER is_active;
