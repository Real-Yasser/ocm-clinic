<?php
// QR code helpers and a tiny dependency-free PDF writer (text + rectangles).

require_once __DIR__ . '/qrcode.php';

function qr_matrix(string $text): array {
    $qr = QRCode::getMinimumQRCode($text, QR_ERROR_CORRECT_LEVEL_M);
    $n = $qr->getModuleCount(); $m = [];
    for ($r = 0; $r < $n; $r++) for ($c = 0; $c < $n; $c++) $m[$r][$c] = (bool)$qr->isDark($r, $c);
    return $m;
}

function qr_svg(string $text): string {
    $m = qr_matrix($text); $n = count($m); $q = 2; $size = $n + 2 * $q;
    $o = '<svg viewBox="0 0 ' . $size . ' ' . $size . '" shape-rendering="crispEdges" role="img" aria-label="QR code"><rect width="' . $size . '" height="' . $size . '" fill="#fff"/><path fill="#000" d="';
    for ($r = 0; $r < $n; $r++) {
        $c = 0;
        while ($c < $n) {
            if ($m[$r][$c]) { $s = $c; while ($c < $n && $m[$r][$c]) $c++; $o .= 'M' . ($s + $q) . ' ' . ($r + $q) . 'h' . ($c - $s) . 'v1h-' . ($c - $s) . 'z'; }
            else $c++;
        }
    }
    return $o . '"/></svg>';
}

function pdf_text(string $s): string {
    $s = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
    if ($s === false) $s = '';
    $s = preg_replace('/[^\x20-\x7E\xA0-\xFF]/', '?', $s);
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
}

function booking_pdf(array $a, string $verifyUrl): string {
    $W = 595; $H = 842; $c = '';
    $txt = function (float $x, float $y, string $s, int $size = 11, bool $bold = false) use (&$c) {
        $c .= sprintf("BT /%s %d Tf %.1f %.1f Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $y, pdf_text($s));
    };
    $rect = function (float $x, float $y, float $w, float $h, array $rgb) use (&$c) {
        $c .= sprintf("%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f\n", $rgb[0], $rgb[1], $rgb[2], $x, $y, $w, $h);
    };
    $teal = [0.051, 0.580, 0.533];
    $rect(0, $H - 110, $W, 110, $teal);
    $c .= "1 1 1 rg\n";
    $txt(50, $H - 55, 'OCM Clinic', 26, true);
    $c .= "1 1 1 rg\n";
    $txt(50, $H - 80, 'Appointment confirmation', 14);
    $c .= "0.06 0.12 0.18 rg\n";
    $txt(50, $H - 160, 'Booking reference', 11);
    $c .= "0.051 0.580 0.533 rg\n";
    $txt(50, $H - 190, $a['ref'], 28, true);
    $c .= "0.06 0.12 0.18 rg\n";
    $rows = [
        ['Patient', $a['pfirst'] . ' ' . $a['plast']],
        ['Doctor', 'Dr. ' . $a['dfirst'] . ' ' . $a['dlast']],
        ['Department', (string)($a['department'] ?? 'General')],
        ['Date', date('l, j F Y', strtotime($a['date']))],
        ['Time', $a['start_time'] . ' - ' . $a['end_time']],
        ['Reason', (string)($a['reason'] ?: '-')],
        ['Status', ucfirst($a['status'])],
    ];
    $y = $H - 250;
    foreach ($rows as [$k, $v]) {
        $c .= "0.40 0.45 0.52 rg\n"; $txt(50, $y, $k, 10);
        $c .= "0.06 0.12 0.18 rg\n"; $txt(170, $y, mb_strimwidth($v, 0, 60, '...'), 13, true);
        $c .= "0.89 0.92 0.95 rg\n"; $rect(50, $y - 10, 495, 0.8, [0.89, 0.92, 0.95]);
        $c .= "0.06 0.12 0.18 rg\n";
        $y -= 34;
    }
    // QR code
    $m = qr_matrix($verifyUrl); $n = count($m); $quiet = 3; $cell = 4.0; $size = ($n + 2 * $quiet) * $cell;
    $qx = 50; $qy = $y - $size - 20;
    $rect($qx, $qy, $size, $size, [1, 1, 1]);
    $c .= "0 0 0 rg\n";
    for ($r = 0; $r < $n; $r++) for ($k = 0; $k < $n; $k++) if ($m[$r][$k])
        $c .= sprintf("%.2f %.2f %.2f %.2f re f\n", $qx + ($k + $quiet) * $cell, $qy + $size - ($r + $quiet + 1) * $cell, $cell, $cell);
    $c .= "0.06 0.12 0.18 rg\n";
    $txt($qx + $size + 25, $qy + $size - 30, 'Scan to verify this booking', 13, true);
    $txt($qx + $size + 25, $qy + $size - 50, 'Show this code at the clinic reception.', 10);
    $txt($qx + $size + 25, $qy + $size - 66, 'Please arrive 10 minutes early.', 10);
    $c .= "0.40 0.45 0.52 rg\n";
    $txt(50, 60, 'Demo project with fictional data. Not a real medical document.', 9);
    $txt(50, 46, 'OCM - Online Clinic Management Platform, Gaza, Palestine', 9);

    $objs = [];
    $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objs[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
    $objs[3] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $W $H] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>";
    $objs[4] = "<< /Length " . strlen($c) . " >>\nstream\n" . $c . "endstream";
    $objs[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objs[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
    $out = "%PDF-1.4\n"; $off = [];
    foreach ($objs as $i => $body) { $off[$i] = strlen($out); $out .= "$i 0 obj\n$body\nendobj\n"; }
    $xref = strlen($out);
    $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    foreach ($off as $o) $out .= sprintf("%010d 00000 n \n", $o);
    $out .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    return $out;
}

function site_origin(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

function verify_url(string $ref): string { return site_origin() . url('/verify/' . $ref); }
