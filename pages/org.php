<?php
/**
 * Company details shared with signed-in staff.
 *   org&a=logo    the company logo from Settings → HR & Payroll (used on payslips)
 */
declare(strict_types=1);

switch ($action) {
    case 'logo':
        $path = org_logo_path() ?? abort(404);
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'][pathinfo($path, PATHINFO_EXTENSION)] ?? abort(404);
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('Cache-Control: private, max-age=86400');
        readfile($path);
        exit;

    default:
        abort(404);
}
