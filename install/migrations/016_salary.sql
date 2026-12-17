-- Salary structures: a master list of salary components, and each employee's salary as dated revisions.
-- Amounts are never stored in plain text: each revision's CTC, component amounts and tax details are one
-- encrypted JSON value (hr_encrypt), so the database alone does not reveal anyone's pay.

-- kind: earning (paid), deduction (a fixed monthly amount taken from pay), or benefit (paid by the
-- employer for the employee, e.g. medical insurance: part of the CTC but not paid out as salary).
-- calc: how "Fill" sets the amount.
--   pct_gross rate % of the monthly gross pay (e.g. Basic 50)
--   pct_ctc   rate % of the monthly CTC
--   pct_basic rate % of Basic (e.g. HRA 40)
--   fixed     rate is a default monthly amount (0 = enter it per person)
--   balance   whatever is left of the gross pay (one earning only, e.g. Special allowance)
-- in_pf_wage / in_esi_wage: counted in the wage that PF and ESI are worked out on.
-- prorate: reduced for unpaid days in payroll. taxable: counted in taxable income (earnings only).
CREATE TABLE salary_components (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(12) NOT NULL,
  name VARCHAR(60) NOT NULL,
  kind ENUM('earning','deduction','benefit') NOT NULL DEFAULT 'earning',
  calc ENUM('pct_gross','pct_ctc','pct_basic','fixed','balance') NOT NULL DEFAULT 'fixed',
  rate DECIMAL(12,2) NOT NULL DEFAULT 0,
  taxable TINYINT(1) NOT NULL DEFAULT 1,
  in_pf_wage TINYINT(1) NOT NULL DEFAULT 0,
  in_esi_wage TINYINT(1) NOT NULL DEFAULT 1,
  prorate TINYINT(1) NOT NULL DEFAULT 1,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_salary_component_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO salary_components (code, name, kind, calc, rate, taxable, in_pf_wage, in_esi_wage, prorate, sort_order, created_at) VALUES
 ('BASIC', 'Basic', 'earning', 'pct_gross', 50, 1, 1, 1, 1, 1, NOW()),
 ('HRA', 'House rent allowance', 'earning', 'pct_basic', 40, 1, 0, 1, 1, 2, NOW()),
 ('CONV', 'Conveyance allowance', 'earning', 'fixed', 0, 1, 0, 1, 1, 3, NOW()),
 ('SPECIAL', 'Special allowance', 'earning', 'balance', 0, 1, 0, 1, 1, 4, NOW()),
 ('MEDINS', 'Medical insurance', 'benefit', 'fixed', 0, 0, 0, 0, 0, 5, NOW());

-- One row per salary revision; the latest effective_from on or before a date is the salary on that date.
-- data (encrypted JSON): ctc_annual, amounts {component id: monthly amount}, tax_regime (new/old),
-- other_income (yearly), deductions (yearly, old regime: 80C, 80D, HRA exemption...),
-- fill_mode (ctc / take_home_month / take_home_year) and fill_amount: what the amounts were filled from.
CREATE TABLE salary_structures (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  effective_from DATE NOT NULL,
  data TEXT NOT NULL,
  reason VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_salary_user_date (user_id, effective_from),
  CONSTRAINT fk_salary_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_salary_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Offer letters sent to new joiners. The joiner opens the letter from an emailed link (token, stored
-- only as a SHA-256 hash) and accepts or declines it. data (encrypted JSON) is a snapshot taken when
-- the letter was sent: the letter text, designation, joining date and the salary annexure, so later
-- salary changes do not alter a letter already sent.
CREATE TABLE offer_letters (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  data MEDIUMTEXT NOT NULL,
  status ENUM('sent','accepted','declined','withdrawn') NOT NULL DEFAULT 'sent',
  sent_to VARCHAR(190) NOT NULL,
  valid_until DATE NOT NULL,
  responded_at DATETIME NULL,
  response_note TEXT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_offer_token (token_hash),
  KEY idx_offer_user (user_id, created_at),
  CONSTRAINT fk_offer_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_offer_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
