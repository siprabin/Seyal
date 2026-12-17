-- Phase 1 of HR & Payroll: onboarding and exit checklists, and invite links for new joiners.

-- A checklist template (HR edits these under Onboarding → Checklist templates).
CREATE TABLE onboarding_templates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  kind ENUM('onboarding','offboarding') NOT NULL DEFAULT 'onboarding',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  KEY idx_ot_kind (kind)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One step of a template. due_days counts from the joining date (onboarding) or last working day (exit); it may be negative.
-- type: manual (ticked by its owner), details (done when the employee sends their details to HR),
--       verify (done when HR verifies them), document (done when a file of doc_type is uploaded),
--       acknowledge (the employee reads the description and accepts it).
CREATE TABLE onboarding_template_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  template_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  description TEXT NULL,
  owner ENUM('employee','manager','hr','it') NOT NULL DEFAULT 'hr',
  type ENUM('manual','details','verify','document','acknowledge') NOT NULL DEFAULT 'manual',
  doc_type VARCHAR(20) NULL,
  due_days SMALLINT NOT NULL DEFAULT 0,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  KEY idx_oti_template (template_id, sort_order),
  CONSTRAINT fk_oti_template FOREIGN KEY (template_id) REFERENCES onboarding_templates(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A person's checklist: copied from a template, then independent of it.
CREATE TABLE onboarding_cases (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('onboarding','offboarding') NOT NULL DEFAULT 'onboarding',
  template_name VARCHAR(120) NULL,
  start_date DATE NOT NULL,
  status ENUM('open','done','cancelled') NOT NULL DEFAULT 'open',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  completed_at DATETIME NULL,
  KEY idx_oc_user (user_id, kind, status),
  KEY idx_oc_status (status, start_date),
  CONSTRAINT fk_oc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_oc_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE onboarding_tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  case_id INT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  description TEXT NULL,
  owner ENUM('employee','manager','hr','it') NOT NULL DEFAULT 'hr',
  type ENUM('manual','details','verify','document','acknowledge') NOT NULL DEFAULT 'manual',
  doc_type VARCHAR(20) NULL,
  due_date DATE NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  done_at DATETIME NULL,
  done_by INT UNSIGNED NULL,
  KEY idx_ot_case (case_id, sort_order),
  CONSTRAINT fk_otask_case FOREIGN KEY (case_id) REFERENCES onboarding_cases(id) ON DELETE CASCADE,
  CONSTRAINT fk_otask_doneby FOREIGN KEY (done_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Invite links ("Set your password") share the password reset table; they last 72 hours instead of 1.
ALTER TABLE password_resets
  ADD COLUMN kind ENUM('reset','invite') NOT NULL DEFAULT 'reset' AFTER user_id;

-- Default templates. HR can rename, change or add steps.
INSERT INTO onboarding_templates (id, name, kind, is_default, created_at) VALUES
  (1, 'New joiner', 'onboarding', 1, NOW()),
  (2, 'Exit', 'offboarding', 1, NOW());

INSERT INTO onboarding_template_items (template_id, title, description, owner, type, doc_type, due_days, sort_order) VALUES
  (1, 'Prepare laptop, email and system access', 'Set up the laptop, work email and the accounts this person needs, before their first day.', 'it', 'manual', NULL, -2, 10),
  (1, 'Share the offer and appointment letters', 'Upload the signed appointment letter to the employee record.', 'hr', 'document', 'appointment', 0, 20),
  (1, 'Fill in your employee details and send them to HR', 'Open My employee details, fill in every section and press Send to HR.', 'employee', 'details', NULL, 3, 30),
  (1, 'Upload your PAN card', NULL, 'employee', 'document', 'pan', 3, 40),
  (1, 'Upload your Aadhaar card', NULL, 'employee', 'document', 'aadhaar', 3, 50),
  (1, 'Upload a cancelled cheque or bank passbook', 'Needed to pay your salary into this account.', 'employee', 'document', 'bank', 3, 60),
  (1, 'Read and accept the company policies', 'I have read the company policies on working hours, leave, conduct, information security and use of company equipment, and I agree to follow them.', 'employee', 'acknowledge', NULL, 2, 70),
  (1, 'Introduce them to the team and assign a buddy', NULL, 'manager', 'manual', NULL, 1, 80),
  (1, 'Agree goals for the first month', NULL, 'manager', 'manual', NULL, 5, 90),
  (1, 'Verify the employee details', 'Check the details and documents, then press Mark as verified on the employee record.', 'hr', 'verify', NULL, 7, 100),
  (2, 'Hold the exit interview', NULL, 'hr', 'manual', NULL, -3, 10),
  (2, 'Hand over work, files and passwords', 'List open work, where files are kept and who takes each item over.', 'employee', 'manual', NULL, -1, 20),
  (2, 'Confirm the handover is complete', NULL, 'manager', 'manual', NULL, 0, 30),
  (2, 'Collect laptop, ID card and other company items', NULL, 'it', 'manual', NULL, 0, 40),
  (2, 'Remove email and system access', 'Also turn off their Seyal account (Users → Edit → Active).', 'it', 'manual', NULL, 0, 50),
  (2, 'Issue the relieving and experience letter', 'Upload the letter to the employee record.', 'hr', 'document', 'experience', 7, 60),
  (2, 'Process the final settlement', 'Pay for the last month, leave encashment and any recoveries.', 'hr', 'manual', NULL, 30, 70);
