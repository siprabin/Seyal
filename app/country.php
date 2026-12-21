<?php
/**
 * Country and money: the company's country and currency (Settings → HR & Payroll), money formatting and
 * amounts in words, and which country pack works out pay. India has a full pack (app/countries/in.php: PF,
 * ESI, professional tax, income tax); every other country uses the generic pack (app/countries/generic.php),
 * which pays salaries with no statutory deductions until rules for that country are added.
 */
declare(strict_types=1);

/** ISO 3166 code => country name (names are proper nouns, not translated). */
function countries(): array
{
    static $list = null;
    if ($list === null) {
        $list = [];
        foreach (explode('|', 'AF:Afghanistan|AL:Albania|DZ:Algeria|AD:Andorra|AO:Angola|AG:Antigua and Barbuda|AR:Argentina|AM:Armenia|'
            . 'AU:Australia|AT:Austria|AZ:Azerbaijan|BS:Bahamas|BH:Bahrain|BD:Bangladesh|BB:Barbados|BY:Belarus|BE:Belgium|BZ:Belize|'
            . 'BJ:Benin|BT:Bhutan|BO:Bolivia|BA:Bosnia and Herzegovina|BW:Botswana|BR:Brazil|BN:Brunei|BG:Bulgaria|BF:Burkina Faso|'
            . 'BI:Burundi|KH:Cambodia|CM:Cameroon|CA:Canada|CV:Cape Verde|CF:Central African Republic|TD:Chad|CL:Chile|CN:China|'
            . 'CO:Colombia|KM:Comoros|CG:Congo|CD:Congo (DRC)|CR:Costa Rica|CI:Côte d\'Ivoire|HR:Croatia|CU:Cuba|CY:Cyprus|'
            . 'CZ:Czechia|DK:Denmark|DJ:Djibouti|DM:Dominica|DO:Dominican Republic|EC:Ecuador|EG:Egypt|SV:El Salvador|'
            . 'GQ:Equatorial Guinea|ER:Eritrea|EE:Estonia|SZ:Eswatini|ET:Ethiopia|FJ:Fiji|FI:Finland|FR:France|GA:Gabon|GM:Gambia|'
            . 'GE:Georgia|DE:Germany|GH:Ghana|GR:Greece|GD:Grenada|GT:Guatemala|GN:Guinea|GW:Guinea-Bissau|GY:Guyana|HT:Haiti|'
            . 'HN:Honduras|HK:Hong Kong|HU:Hungary|IS:Iceland|IN:India|ID:Indonesia|IR:Iran|IQ:Iraq|IE:Ireland|IL:Israel|IT:Italy|'
            . 'JM:Jamaica|JP:Japan|JO:Jordan|KZ:Kazakhstan|KE:Kenya|KI:Kiribati|XK:Kosovo|KW:Kuwait|KG:Kyrgyzstan|LA:Laos|LV:Latvia|'
            . 'LB:Lebanon|LS:Lesotho|LR:Liberia|LY:Libya|LI:Liechtenstein|LT:Lithuania|LU:Luxembourg|MO:Macao|MG:Madagascar|'
            . 'MW:Malawi|MY:Malaysia|MV:Maldives|ML:Mali|MT:Malta|MH:Marshall Islands|MR:Mauritania|MU:Mauritius|MX:Mexico|'
            . 'FM:Micronesia|MD:Moldova|MC:Monaco|MN:Mongolia|ME:Montenegro|MA:Morocco|MZ:Mozambique|MM:Myanmar|NA:Namibia|NR:Nauru|'
            . 'NP:Nepal|NL:Netherlands|NZ:New Zealand|NI:Nicaragua|NE:Niger|NG:Nigeria|KP:North Korea|MK:North Macedonia|NO:Norway|'
            . 'OM:Oman|PK:Pakistan|PW:Palau|PS:Palestine|PA:Panama|PG:Papua New Guinea|PY:Paraguay|PE:Peru|PH:Philippines|PL:Poland|'
            . 'PT:Portugal|PR:Puerto Rico|QA:Qatar|RO:Romania|RU:Russia|RW:Rwanda|KN:Saint Kitts and Nevis|LC:Saint Lucia|'
            . 'VC:Saint Vincent and the Grenadines|WS:Samoa|SM:San Marino|ST:São Tomé and Príncipe|SA:Saudi Arabia|SN:Senegal|'
            . 'RS:Serbia|SC:Seychelles|SL:Sierra Leone|SG:Singapore|SK:Slovakia|SI:Slovenia|SB:Solomon Islands|SO:Somalia|'
            . 'ZA:South Africa|KR:South Korea|SS:South Sudan|ES:Spain|LK:Sri Lanka|SD:Sudan|SR:Suriname|SE:Sweden|CH:Switzerland|'
            . 'SY:Syria|TW:Taiwan|TJ:Tajikistan|TZ:Tanzania|TH:Thailand|TL:Timor-Leste|TG:Togo|TO:Tonga|TT:Trinidad and Tobago|'
            . 'TN:Tunisia|TR:Türkiye|TM:Turkmenistan|TV:Tuvalu|UG:Uganda|UA:Ukraine|AE:United Arab Emirates|GB:United Kingdom|'
            . 'US:United States|UY:Uruguay|UZ:Uzbekistan|VU:Vanuatu|VA:Vatican City|VE:Venezuela|VN:Vietnam|YE:Yemen|ZM:Zambia|'
            . 'ZW:Zimbabwe') as $pair) {
            [$code, $name] = explode(':', $pair, 2);
            $list[$code] = $name;
        }
        asort($list);
    }
    return $list;
}

/**
 * Currency code => [name, symbol, decimals, major unit (plural), minor unit (plural) or ''] (English: used for amounts in words).
 * A symbol of three capital letters is written before the amount with a space (AED 1,250.00).
 */
function currencies(): array
{
    return [
        'INR' => ['Indian Rupee', '₹', 0, 'Rupees', 'Paise'],
        'AED' => ['UAE Dirham', 'AED', 2, 'Dirhams', 'Fils'],
        'SAR' => ['Saudi Riyal', 'SAR', 2, 'Riyals', 'Halalas'],
        'QAR' => ['Qatari Riyal', 'QAR', 2, 'Riyals', 'Dirhams'],
        'KWD' => ['Kuwaiti Dinar', 'KWD', 3, 'Dinars', 'Fils'],
        'BHD' => ['Bahraini Dinar', 'BHD', 3, 'Dinars', 'Fils'],
        'OMR' => ['Omani Rial', 'OMR', 3, 'Rials', 'Baisa'],
        'JOD' => ['Jordanian Dinar', 'JOD', 3, 'Dinars', 'Fils'],
        'EGP' => ['Egyptian Pound', 'EGP', 2, 'Pounds', 'Piastres'],
        'USD' => ['US Dollar', '$', 2, 'Dollars', 'Cents'],
        'EUR' => ['Euro', '€', 2, 'Euros', 'Cents'],
        'GBP' => ['Pound Sterling', '£', 2, 'Pounds', 'Pence'],
        'CHF' => ['Swiss Franc', 'CHF', 2, 'Francs', 'Centimes'],
        'SEK' => ['Swedish Krona', 'SEK', 2, 'Kronor', 'Öre'],
        'NOK' => ['Norwegian Krone', 'NOK', 2, 'Kroner', 'Øre'],
        'DKK' => ['Danish Krone', 'DKK', 2, 'Kroner', 'Øre'],
        'PLN' => ['Polish Złoty', 'PLN', 2, 'Złoty', 'Groszy'],
        'CZK' => ['Czech Koruna', 'CZK', 2, 'Koruny', 'Haléřů'],
        'HUF' => ['Hungarian Forint', 'HUF', 0, 'Forints', ''],
        'RON' => ['Romanian Leu', 'RON', 2, 'Lei', 'Bani'],
        'TRY' => ['Turkish Lira', 'TRY', 2, 'Lira', 'Kuruş'],
        'CAD' => ['Canadian Dollar', 'CA$', 2, 'Dollars', 'Cents'],
        'AUD' => ['Australian Dollar', 'A$', 2, 'Dollars', 'Cents'],
        'NZD' => ['New Zealand Dollar', 'NZ$', 2, 'Dollars', 'Cents'],
        'SGD' => ['Singapore Dollar', 'S$', 2, 'Dollars', 'Cents'],
        'MYR' => ['Malaysian Ringgit', 'RM', 2, 'Ringgit', 'Sen'],
        'IDR' => ['Indonesian Rupiah', 'Rp', 0, 'Rupiah', ''],
        'PHP' => ['Philippine Peso', '₱', 2, 'Pesos', 'Centavos'],
        'THB' => ['Thai Baht', '฿', 2, 'Baht', 'Satang'],
        'VND' => ['Vietnamese Dong', '₫', 0, 'Dong', ''],
        'JPY' => ['Japanese Yen', '¥', 0, 'Yen', ''],
        'CNY' => ['Chinese Yuan', 'CN¥', 2, 'Yuan', 'Fen'],
        'HKD' => ['Hong Kong Dollar', 'HK$', 2, 'Dollars', 'Cents'],
        'KRW' => ['South Korean Won', '₩', 0, 'Won', ''],
        'LKR' => ['Sri Lankan Rupee', 'LKR', 2, 'Rupees', 'Cents'],
        'NPR' => ['Nepalese Rupee', 'NPR', 2, 'Rupees', 'Paisa'],
        'BDT' => ['Bangladeshi Taka', '৳', 2, 'Taka', 'Poisha'],
        'PKR' => ['Pakistani Rupee', 'PKR', 2, 'Rupees', 'Paisa'],
        'ZAR' => ['South African Rand', 'R', 2, 'Rand', 'Cents'],
        'NGN' => ['Nigerian Naira', '₦', 2, 'Naira', 'Kobo'],
        'KES' => ['Kenyan Shilling', 'KSh', 2, 'Shillings', 'Cents'],
        'BRL' => ['Brazilian Real', 'R$', 2, 'Reais', 'Centavos'],
        'MXN' => ['Mexican Peso', 'MX$', 2, 'Pesos', 'Centavos'],
    ];
}

/** The usual currency of a country (USD when the list does not know it). */
function country_currency(string $country): string
{
    $euro = ['AD', 'AT', 'BE', 'HR', 'CY', 'EE', 'FI', 'FR', 'DE', 'GR', 'IE', 'IT', 'XK', 'LV', 'LT', 'LU', 'MT', 'MC', 'ME', 'NL',
        'PT', 'SM', 'SK', 'SI', 'ES', 'VA'];
    if (in_array($country, $euro, true)) {
        return 'EUR';
    }
    $map = ['IN' => 'INR', 'AE' => 'AED', 'SA' => 'SAR', 'QA' => 'QAR', 'KW' => 'KWD', 'BH' => 'BHD', 'OM' => 'OMR', 'JO' => 'JOD',
        'EG' => 'EGP', 'GB' => 'GBP', 'CH' => 'CHF', 'LI' => 'CHF', 'SE' => 'SEK', 'NO' => 'NOK', 'DK' => 'DKK', 'PL' => 'PLN',
        'CZ' => 'CZK', 'HU' => 'HUF', 'RO' => 'RON', 'TR' => 'TRY', 'CA' => 'CAD', 'AU' => 'AUD', 'NZ' => 'NZD', 'SG' => 'SGD',
        'MY' => 'MYR', 'ID' => 'IDR', 'PH' => 'PHP', 'TH' => 'THB', 'VN' => 'VND', 'JP' => 'JPY', 'CN' => 'CNY', 'HK' => 'HKD',
        'KR' => 'KRW', 'LK' => 'LKR', 'NP' => 'NPR', 'BD' => 'BDT', 'PK' => 'PKR', 'ZA' => 'ZAR', 'NG' => 'NGN', 'KE' => 'KES',
        'BR' => 'BRL', 'MX' => 'MXN'];
    return $map[$country] ?? 'USD';
}

/** The usual working week of a country (1 = Monday … 7 = Sunday), for the installer: Sunday to Thursday in most of the Gulf, Monday to Friday in the UAE. */
function country_working_days(string $country): string
{
    return match ($country) {
        'SA', 'KW', 'QA', 'BH', 'OM' => '7,1,2,3,4',
        'AE' => '1,2,3,4,5',
        default => '1,2,3,4,5,6',
    };
}

/** The company's country (Settings → HR & Payroll); India until set. */
function company_country(): string
{
    $c = strtoupper((string)setting('company_country', 'IN'));
    return isset(countries()[$c]) ? $c : 'IN';
}

/** The currency salaries are paid in: the setting, or the country's usual currency. */
function currency_code(): string
{
    $c = strtoupper((string)setting('currency', ''));
    return isset(currencies()[$c]) ? $c : country_currency(company_country());
}

function currency_info(): array
{
    return currencies()[currency_code()] ?? currencies()['INR'];
}

function currency_symbol(): string
{
    return currency_info()[1];
}

/** Decimal places amounts are kept to (Indian Rupees: whole rupees, as payroll has always worked). */
function money_decimals(): int
{
    return (int)currency_info()[2];
}

/** Round an amount to the currency's smallest unit used in payroll. */
function money_round(float $amount): float
{
    return round($amount, money_decimals());
}

/** An amount for a form field: plain digits, the currency's decimals without trailing zeros (5000, 12.5). */
function money_input_value($v): string
{
    if ($v === '' || $v === null) {
        return '';
    }
    $s = number_format((float)$v, money_decimals(), '.', '');
    return money_decimals() > 0 ? rtrim(rtrim($s, '0'), '.') : $s;
}

/** HTML input step for amounts (1, 0.01 or 0.001). */
function money_step(): string
{
    $d = money_decimals();
    return $d === 0 ? '1' : '0.' . str_repeat('0', $d - 1) . '1';
}

/** Remove grouping and the currency symbol from a typed amount ("₹1,25,000" → "125000"); the rest is checked by the caller. */
function amount_clean(string $v): string
{
    return str_replace([',', ' ', "\u{00A0}", '₹', currency_symbol(), currency_code()], '', trim($v));
}

/** An amount as text: Indian grouping (1,25,000) for Rupees, thousands (125,000.00) for the rest. */
function fmt_money(float $amount, bool $symbol = true): string
{
    $dec = money_decimals();
    $neg = $amount < 0;
    $abs = round(abs($amount), $dec);
    if (currency_code() === 'INR') {
        $n = (string)(int)floor($abs);
        if (strlen($n) > 3) {
            $n = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($n, 0, -3)) . ',' . substr($n, -3);
        }
        if ($dec > 0) {
            $n .= '.' . substr(number_format($abs, $dec, '.', ''), -$dec);
        }
    } else {
        $n = number_format($abs, $dec, '.', ',');
    }
    if ($neg && (float)str_replace(',', '', $n) == 0.0) {
        $neg = false;
    }
    $sym = '';
    if ($symbol) {
        $s = currency_symbol();
        $sym = preg_match('/^[A-Z]{3}$/', $s) ? $s . ' ' : $s;
    }
    return ($neg ? '−' : '') . $sym . $n;
}

/** Whole number in words, Indian style: 1,23,456 → "One Lakh Twenty-Three Thousand Four Hundred Fifty-Six". */
function amount_in_words(float $amount): string
{
    return number_in_words((int)round(abs($amount)), true, $amount < 0);
}

/** Whole number in English words; $indian uses lakh and crore, otherwise thousand, million and billion. */
function number_in_words(int $n, bool $indian = false, bool $negative = false): string
{
    if ($n === 0) {
        return 'Zero';
    }
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen',
        'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    $two = fn(int $x): string => $x < 20 ? $ones[$x] : $tens[intdiv($x, 10)] . ($x % 10 ? '-' . $ones[$x % 10] : '');
    $three = function (int $x) use ($ones, $two): string {
        $h = intdiv($x, 100);
        $r = $x % 100;
        return trim(($h ? $ones[$h] . ' Hundred' : '') . ($r ? ' ' . $two($r) : ''));
    };
    $units = $indian ? [[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand']] : [[1000000000, 'Billion'], [1000000, 'Million'], [1000, 'Thousand']];
    $parts = [];
    foreach ($units as [$unit, $name]) {
        if ($n >= $unit) {
            $q = intdiv($n, $unit);
            // Lakh and crore take two digits (a bigger count is said in full); thousand, million and billion take three.
            $parts[] = ($indian ? ($q >= 100 ? number_in_words($q, true) : $two($q)) : ($q >= 1000 ? number_in_words($q) : $three($q))) . ' ' . $name;
            $n %= $unit;
        }
    }
    if ($n) {
        $parts[] = $three($n);
    }
    return ($negative ? 'Minus ' : '') . implode(' ', $parts);
}

/**
 * An amount in words for payslips, in English: "Rupees Forty Thousand Only", "Dirhams Twelve Thousand Five Hundred
 * and Fifty Fils Only".
 */
function money_in_words(float $amount): string
{
    [, , $dec, $major, $minor] = currency_info();
    $indian = currency_code() === 'INR';
    $abs = round(abs($amount), $dec);
    $whole = (int)floor($abs + 1e-9);
    $cents = $dec > 0 ? (int)round(($abs - $whole) * 10 ** $dec) : 0;
    $text = money_unit_name($major, $whole) . ' ' . number_in_words($whole, $indian, $amount < 0 && $abs > 0);
    if ($cents > 0 && $minor !== '') {
        $text .= ' and ' . number_in_words($cents) . ' ' . money_unit_name($minor, $cents);
    }
    return $text . ' Only';
}

/** "Dollars" for most amounts, "Dollar" for exactly one (Fils and Baisa stay as they are). */
function money_unit_name(string $plural, int $n): string
{
    if ($n !== 1) {
        return $plural;
    }
    $special = ['Paise' => 'Paisa', 'Pence' => 'Penny', 'Fils' => 'Fils', 'Lei' => 'Leu', 'Bani' => 'Ban', 'Reais' => 'Real'];
    if (isset($special[$plural])) {
        return $special[$plural];
    }
    return str_ends_with($plural, 's') ? substr($plural, 0, -1) : $plural;
}

/* ---------- Country packs ---------- */

/** The pack payroll uses: 'in' (India) or 'generic' (every other country, with the rules HR sets up). */
function payroll_pack(): string
{
    return company_country() === 'IN' ? 'in' : 'generic';
}

/** Call the current pack's version of a function: pack_call('compute', ...) runs in_compute() or generic_compute(). */
function pack_call(string $fn, mixed ...$args): mixed
{
    return (payroll_pack() . '_' . $fn)(...$args);
}

/**
 * What the current pack offers: 'tax' (income tax worked out and withheld), 'statutory_rules' (rule versions by date),
 * 'pf_esi' (Indian PF and ESI), 'pt' (professional tax), 'form16', 'custom_rules' (rules HR sets up, other countries).
 */
function pack_has(string $feature): bool
{
    return in_array($feature, pack_call('features'), true);
}

/** Has any payroll been run? Then the country and currency can no longer change. */
function payroll_started(): bool
{
    try {
        return (bool)val('SELECT 1 FROM payroll_runs LIMIT 1');
    } catch (PDOException $e) {
        return false;
    }
}

/** Check an IBAN (spaces allowed): country code, check digits and the mod-97 test. */
function iban_valid(string $iban): bool
{
    $iban = strtoupper(preg_replace('/\s+/', '', $iban));
    if (!preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/', $iban)) {
        return false;
    }
    $moved = substr($iban, 4) . substr($iban, 0, 4);
    $digits = '';
    foreach (str_split($moved) as $ch) {
        $digits .= ctype_alpha($ch) ? (string)(ord($ch) - 55) : $ch;
    }
    $rem = 0;
    foreach (str_split($digits, 7) as $chunk) {
        $rem = (int)(($rem . $chunk) % 97);
    }
    return $rem === 1;
}
