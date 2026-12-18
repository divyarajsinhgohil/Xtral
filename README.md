# X-Tral Website

Website and admin panel for **X-Tral**, a maker of premium faucets, showers, sanitary ware and bath products. It runs live at [x-tral.com](https://x-tral.com).

- **Front site** (repo root): home, products, collections, catalogue with a 3D flipbook viewer, product QR pages, about and contact.
- **Admin panel** (`xadmin/`): products, categories, series, colours, banners, QR codes, catalogue PDFs, users and site settings.

The front site reads its data from the admin panel's JSON API (`xadmin/api/webapi/`).

Built with plain PHP, MySQL, vanilla JavaScript and Apache `.htaccess` rewrites. There is no build step.

## Folder layout

```
/                      Front site pages (index.php, products.php, catalogue.php, ...)
├── .htaccess          Clean URLs, compression, caching
├── config.js          Admin API address for local and live (front side)
├── catalogue-view.php 3D flipbook catalogue viewer
├── catalogue-pdf.php  Serves catalogue PDFs under their short links
├── includes/          Shared header, footer, banner
├── assets/            CSS, JS (main.js, flipbook.js, data.js), images, fonts, vendor libs
└── xadmin/            Admin panel
    ├── config/db.php  Database, SMTP and app settings (switches local/live by itself)
    ├── api/webapi/    JSON API used by the front site
    ├── modules/       Admin screens (catalogue, settings, users, dashboard, auth)
    ├── includes/      Shared admin helpers
    └── uploads/       Uploaded product images, banners, catalogue PDFs
```

## Run it locally (XAMPP)

1. Clone the repo into `C:\xampp\htdocs\Xtral`. `config.js` expects the local folder to be named `Xtral`.
2. In Apache, turn on `mod_rewrite` and allow `.htaccess` overrides (`AllowOverride All`).
3. Create a MySQL database called `xtral` and import `xtral_live_ready.sql`.
4. Start Apache and MySQL, then open:
   - Site: http://localhost/Xtral/
   - Admin: http://localhost/Xtral/xadmin/

`xadmin/config/db.php` uses the local database (`root`, no password) when the site is opened on `localhost` or `127.0.0.1`, and the live credentials everywhere else.

You need PHP 7.4 or newer (local development uses PHP 8.2) and MySQL or MariaDB.

## Deploying

1. Upload the files to the web root (on Hostinger: `public_html/`). Keep `.htaccess`, since it is a hidden file.
2. Check `LIVE_API` in `config.js` points to `https://<your-domain>/xadmin/api/webapi`.
3. Check the live database settings in `xadmin/config/db.php`.

CSS and JS files are cache-busted by file modification time, so visitors get new versions automatically.

## Clean URLs

`.htaccess` maps these public addresses:

| Public URL | Served by |
|---|---|
| `/about`, `/products`, ... | `about.php`, `products.php`, ... (`.php` is removed from the address) |
| `/products/<CODE>` or `/product/<CODE>` | `pd.php?id=<CODE>` |
| `/qr/<CODE>` or `/q/<CODE>` | `qr.php?c=<CODE>` |
| `/catalogue/<slug>` | `catalogue-view.php?c=<slug>`: 3D flipbook |
| `/catalogue/<slug>.pdf` | `catalogue-pdf.php?c=<slug>`: the PDF file |

The old forms (`pd.php?id=`, `qr.php?c=`, `catalogue-view?pdf=...&title=...`) redirect to the short ones, so links that were already shared keep working.

## Catalogues

Catalogue PDFs are managed in the admin under **Catalogue → Website Catalogues**, which uses the `whatsapp_catalogues` table. Each active catalogue appears on `/catalogue` with an **Open 3D Lookbook** button and a **PDF** download button.

Short links are built from the catalogue name (`xadmin/includes/catalogue_links.php`), so the admin upload folder never appears in a link:

- Name `X-Tral Catalogue` → `/catalogue/x-tral-catalogue` and `/catalogue/x-tral-catalogue.pdf`
- If two catalogues produce the same short name, the newer one gets `-<id>` added.
- **Renaming a catalogue changes its link.** Links shared under the old name then show "Catalogue Not Found".

`catalogue-pdf.php` opens the PDF in the browser by default; add `?download=1` to force a download. It supports resumable downloads (byte ranges) and browser caching (ETag).

## Notes

- `output/` holds packaged fix bundles and before/after copies from past updates. The site does not use it.
- Keep real passwords and API keys out of public commits. Load them from a file that is not tracked, or from environment variables, instead of `xadmin/config/db.php`.
