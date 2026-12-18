-- Phase 6: international foundation. Payroll runs and statutory rule versions belong to a country
-- (ISO 3166 code). Everything so far was Indian payroll.

ALTER TABLE payroll_runs
  ADD COLUMN country CHAR(2) NOT NULL DEFAULT 'IN' AFTER month,
  DROP INDEX uq_payroll_month,
  ADD UNIQUE KEY uq_payroll_country_month (country, month);

ALTER TABLE statutory_rules
  ADD COLUMN country CHAR(2) NOT NULL DEFAULT 'IN' AFTER id,
  DROP INDEX uq_statutory_from,
  ADD UNIQUE KEY uq_statutory_country_from (country, effective_from);
