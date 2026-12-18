<?php
/**
 * Short public links for Website Catalogues (`whatsapp_catalogues` table).
 *
 *   /catalogue/<slug>      -> 3D flipbook viewer   (catalogue-view.php?c=<slug>)
 *   /catalogue/<slug>.pdf  -> the PDF file itself  (catalogue-pdf.php?c=<slug>)
 *
 * Both rewrites live in the front .htaccess. The slug comes from the
 * catalogue name set in admin, so the admin upload folder never shows in a
 * public link and no extra DB column is needed.
 *
 * Requires xadmin/config/db.php to be loaded first.
 */

/** "X-Tral Catalogue 2026" -> "x-tral-catalogue-2026" */
function xtral_catalogue_slug_base(string $name): string
{
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim((string) $slug, '-');
}

/**
 * Slug of every catalogue row, keyed by id. Two rows whose names give the
 * same slug: the older row (lower id) keeps it, the newer one gets "-<id>".
 */
function xtral_catalogue_slug_map(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }

    $rows = getDBConnection()
        ->query("SELECT id, name FROM whatsapp_catalogues ORDER BY id ASC")
        ->fetchAll(PDO::FETCH_ASSOC);

    $map  = [];
    $used = [];
    foreach ($rows as $row) {
        $id   = (int) $row['id'];
        $slug = xtral_catalogue_slug_base((string) $row['name']);
        if ($slug === '') {
            $slug = 'catalogue';
        }
        while (isset($used[$slug])) {
            $slug .= '-' . $id;
        }
        $used[$slug] = true;
        $map[$id] = $slug;
    }
    return $map;
}

/** Slug for one catalogue id ('' if the id is unknown). */
function xtral_catalogue_slug(int $id): string
{
    return xtral_catalogue_slug_map()[$id] ?? '';
}

/** Active catalogue row for a slug, with 'slug' added, or null. */
function xtral_catalogue_find_by_slug(string $slug): ?array
{
    $id = array_search(strtolower(trim($slug)), xtral_catalogue_slug_map(), true);
    if ($id === false) {
        return null;
    }
    $stmt = getDBConnection()->prepare(
        "SELECT id, name, pdf_filename, thumb_filename
         FROM whatsapp_catalogues
         WHERE id = ? AND is_active = 1
         LIMIT 1"
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $row['slug'] = xtral_catalogue_slug((int) $row['id']);
    return $row;
}

/** Active catalogue row for a stored PDF filename (old long links), or null. */
function xtral_catalogue_find_by_filename(string $filename): ?array
{
    if ($filename === '') {
        return null;
    }
    $stmt = getDBConnection()->prepare(
        "SELECT id, name, pdf_filename, thumb_filename
         FROM whatsapp_catalogues
         WHERE pdf_filename = ? AND is_active = 1
         ORDER BY id ASC
         LIMIT 1"
    );
    $stmt->execute([$filename]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return null;
    }
    $row['slug'] = xtral_catalogue_slug((int) $row['id']);
    return $row;
}

/** Absolute path of a catalogue row's PDF on disk. */
function xtral_catalogue_pdf_path(array $row): string
{
    return dirname(__DIR__) . '/uploads/catalogue/pdfs/' . basename((string) $row['pdf_filename']);
}
