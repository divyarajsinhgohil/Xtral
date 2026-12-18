<?php
/**
 * Catalogue PDFs for the front side
 * GET /xadmin/api/webapi/catalogues.php
 *
 * Reads from the `whatsapp_catalogues` table — managed in xadmin under
 * Catalogue → Website Catalogues (modules/settings/whatsapp_catalogues.php).
 * Only active rows are returned, in the admin's chosen display order.
 */
require_once __DIR__ . '/config.php';
require_once dirname(__DIR__, 2) . '/includes/catalogue_assets.php';
require_once dirname(__DIR__, 2) . '/includes/catalogue_links.php';

// Do not let a cached response replace the freshly server-rendered cover.
header('Cache-Control: no-store, max-age=0');
header('Expires: 0');

requireMethod('GET');

try {
    $pdfDir = UPLOAD_PATH . 'catalogue/pdfs/';
    $rows = fetchAll("
        SELECT id, name, pdf_filename, thumb_filename
        FROM whatsapp_catalogues
        WHERE is_active = 1
        ORDER BY display_order ASC, id ASC
    ");

    $result = array_map(function ($row) use ($pdfDir) {
        $path = $pdfDir . $row['pdf_filename'];
        return [
            'id' => (int) $row['id'],
            'category' => $row['name'],
            'title' => $row['name'],
            // Short public links on the front: catalogue/<slug> and catalogue/<slug>.pdf
            'slug' => xtral_catalogue_slug((int) $row['id']),
            'url' => uploadUrl($row['pdf_filename'], 'catalogue/pdfs'),
            'thumb_url' => catalogueImageUrl(
                uploadUrl($row['thumb_filename'], 'catalogue/pdfs/Thumb'),
                $pdfDir . 'Thumb/' . ($row['thumb_filename'] ?? '')
            ),
            'size_mb' => file_exists($path) ? round(filesize($path) / 1048576, 1) : null,
        ];
    }, $rows);

    jsonResponse(true, $result, 'Catalogues loaded');
} catch (Exception $e) {
    logError('webapi/catalogues: ' . $e->getMessage());
    http_response_code(500);
    jsonResponse(false, null, 'Server error');
}
