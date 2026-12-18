<?php
/**
 * Country pack: generic, for every country without its own pack. Salaries are paid from the components
 * (earnings, fixed deductions, employer benefits) with no statutory deductions and no income tax worked out:
 * add them as fixed deductions or as monthly adjustments in payroll. Rules per country come in later updates.
 * Functions named generic_* are called through pack_call() (app/country.php).
 */
declare(strict_types=1);

function generic_features(): array
{
    return [];
}

/** The financial year starts in January unless Settings says otherwise. */
function generic_fy_start(): int
{
    return 1;
}

function generic_rules(?string $date = null): array
{
    return ['ctc' => []];
}

function generic_person(array $emp): array
{
    return [];
}

/** Gross pay, fixed deductions and employer benefits; nothing statutory. */
function generic_compute(array $lines, array $who, array $rules): array
{
    $gross = $otherDed = $benefits = $taxable = 0.0;
    foreach ($lines as $l) {
        $amt = (float)$l['amount'];
        if ($l['kind'] === 'deduction') {
            $otherDed += $amt;
        } elseif ($l['kind'] === 'benefit') {
            $benefits += $amt;
        } else {
            $gross += $amt;
            $taxable += !empty($l['taxable']) ? $amt : 0;
        }
    }
    return [
        'gross' => $gross, 'benefits' => $benefits, 'other_deductions' => $otherDed, 'tds' => 0.0,
        'total_deductions' => $otherDed, 'net' => $gross - $otherDed, 'employer_cost' => $gross + $benefits,
        'taxable_year' => 0.0, 'tax_year' => 0.0, 'regime' => '',
    ];
}

function generic_payroll_who(array $who, array $rateAmounts, array $components, string $month): array
{
    return $who;
}

/** No income tax is worked out. */
function generic_payroll_tax(array $in, array $calc, float $taxableMonth): array
{
    return [$calc, ['tds_auto' => 0.0, 'tds_override' => null]];
}

function generic_pay_lines(array $c, ?array $rules = null, array $who = [], bool $estimate = false): array
{
    return ['employee' => [], 'employer' => []];
}

function generic_warnings(array $calc, array $hr, array $who, array $rules): array
{
    if ($calc['net'] > 0 && trim($hr['bank_account'] ?? '') === '' && trim($hr['bank_iban'] ?? '') === '') {
        return [t('No bank account or IBAN in their employee record.')];
    }
    return [];
}

function generic_payslip_ids(array $hr, array $calc): array
{
    return [
        [t('Tax number'), trim($hr['tax_id'] ?? '')],
        [t('National ID'), trim($hr['national_id'] ?? '')],
    ];
}

/** The account shown (masked) on a payslip: the IBAN, or else the account number. */
function generic_payslip_account(array $hr): string
{
    $iban = (string)($hr['bank_iban'] ?? '');
    return mask_account($iban !== '' ? $iban : (string)($hr['bank_account'] ?? ''));
}

function generic_bank_columns(array $hr): array
{
    return [
        [t('IBAN'), strtoupper(preg_replace('/\s+/', '', (string)($hr['bank_iban'] ?? '')))],
        [t('Account number'), trim($hr['bank_account'] ?? '')],
        [t('SWIFT / BIC'), strtoupper(trim($hr['bank_swift'] ?? ''))],
    ];
}

function generic_exports(): array
{
    return [];
}

function generic_year_tax(array $items, array $rules): ?array
{
    return null;
}
