<?php
/**
 * X-Tral Front — serves a catalogue PDF under its short public link:
 *
 *   /catalogue/<slug>.pdf   (rewritten here by .htaccess as catalogue-pdf.php?c=<slug>)
 *
 * so a copied "PDF ↓" link never shows the admin upload folder. Opens in the
 * browser by default; add ?download=1 to force a download. Supports HEAD,
 * byte ranges (resumable downloads) and ETag / Last-Modified revalidation.
 */

require_once __DIR__ . '/xadmin/config/db.php';
require_once __DIR__ . '/xadmin/includes/catalogue_links.php';

function xtral_pdf_not_found(): void
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo 'Catalogue not found.';
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'GET' && $method !== 'HEAD') {
    http_response_code(405);
    header('Allow: GET, HEAD');
    exit;
}

$slug = strtolower(trim((string) ($_GET['c'] ?? '')));
if ($slug === '' || !preg_match('/^[a-z0-9-]+$/', $slug)) {
    xtral_pdf_not_found();
}

try {
    $catalogue = xtral_catalogue_find_by_slug($slug);
} catch (Throwable $e) {
    $catalogue = null;
}
if (!$catalogue) {
    xtral_pdf_not_found();
}

$file = xtral_catalogue_pdf_path($catalogue);
if (!is_file($file) || !is_readable($file)) {
    xtral_pdf_not_found();
}

// Raw bytes only: no gzip and no buffered output in front of the file.
@ini_set('zlib.output_compression', 'Off');
if (function_exists('apache_setenv')) {
    @apache_setenv('no-gzip', '1');
}
while (ob_get_level() > 0) {
    ob_end_clean();
}

$size     = filesize($file);
$mtime    = filemtime($file);
$etag     = '"' . dechex($mtime) . '-' . dechex($size) . '"';
$lastMod  = gmdate('D, d M Y H:i:s', $mtime) . ' GMT';
$fileName = $catalogue['slug'] . '.pdf';
$asciiName = preg_replace('/[^A-Za-z0-9._ -]/', '', (string) $catalogue['pdf_filename']) ?: $fileName;
$disposition = !empty($_GET['download']) ? 'attachment' : 'inline';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . $asciiName . '"; filename*=UTF-8\'\'' . rawurlencode((string) $catalogue['pdf_filename']));
header('Accept-Ranges: bytes');
header('ETag: ' . $etag);
header('Last-Modified: ' . $lastMod);
header('Cache-Control: public, max-age=0, must-revalidate');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Expose-Headers: Accept-Ranges, Content-Length, Content-Range');

// Browser already has this exact file -> 304, no body.
$ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
$ifModSince  = (string) ($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '');
if (($ifNoneMatch !== '' && ($ifNoneMatch === '*' || strpos($ifNoneMatch, $etag) !== false))
    || ($ifNoneMatch === '' && $ifModSince !== '' && strtotime($ifModSince) >= $mtime)) {
    http_response_code(304);
    exit;
}

// Single byte range ("bytes=start-end", "bytes=start-" or "bytes=-suffix").
$start = 0;
$end   = $size - 1;
$range = (string) ($_SERVER['HTTP_RANGE'] ?? '');
$ifRange = trim((string) ($_SERVER['HTTP_IF_RANGE'] ?? ''));
$rangeAllowed = ($ifRange === '' || $ifRange === $etag || $ifRange === $lastMod);

if ($range !== '' && $rangeAllowed && preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $m) && ($m[1] !== '' || $m[2] !== '')) {
    if ($m[1] === '') {
        $start = max(0, $size - (int) $m[2]);
    } else {
        $start = (int) $m[1];
        if ($m[2] !== '') {
            $end = min((int) $m[2], $size - 1);
        }
    }
    if ($size === 0 || $start > $end || $start >= $size) {
        http_response_code(416);
        header('Content-Range: bytes */' . $size);
        exit;
    }
    http_response_code(206);
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
}

$length = $end - $start + 1;
header('Content-Length: ' . $length);

if ($method === 'HEAD') {
    exit;
}

@set_time_limit(0);
$fp = fopen($file, 'rb');
if ($fp === false) {
    exit;
}
fseek($fp, $start);
$remaining = $length;
while ($remaining > 0 && !feof($fp) && !connection_aborted()) {
    $chunk = fread($fp, (int) min(1048576, $remaining));
    if ($chunk === false || $chunk === '') {
        break;
    }
    echo $chunk;
    flush();
    $remaining -= strlen($chunk);
}
fclose($fp);
exit;
