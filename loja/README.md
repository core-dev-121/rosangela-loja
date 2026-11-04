# Rosangela Óptica e Relojoaria — WooCommerce store

WordPress 7.1 + WooCommerce 11.2, custom theme `rosangela`, pt_BR, BRL.

## Folders

| Path | What it is |
| --- | --- |
| `theme/rosangela/` | The theme (templates, CSS, JS, logos). |
| `setup/setup.php` | Idempotent setup: settings, pages, policies, categories, attributes, 12 example products, menus, shipping, test payment. Uses `setup/images/` and `setup/content/`. |
| `deploy/rosangela-tema.zip` | Theme ready to upload (Aparência > Temas > Adicionar novo > Enviar tema). |
| `deploy/rosangela-setup.zip` | `setup/` folder to upload to the server for `wp eval-file`. |
| `site/` | Local WordPress install (SQLite). Local only, never deploy. |
| `mu/rosangela-dev.php` | Local helper: `/?rosangela_setup=1` runs the setup. Local only, never deploy. |
| `telas/` | Screenshots (desktop + phone) to send to the client. |

## Run locally

```sh
./serve.sh          # http://127.0.0.1:9480 (WordPress Playground, no PHP/MySQL install needed)
```

Re-run the setup after changing it: open `http://127.0.0.1:9480/?rosangela_setup=1` while logged in (the server auto-logs in).

## Deploy to Hostinger

1. Install WordPress from hPanel, language Português (Brasil).
2. Plugins: install and activate **WooCommerce** and **Brazilian Market on WooCommerce** (`woocommerce-extra-checkout-fields-for-brazil`).
3. Upload `deploy/rosangela-tema.zip` and activate it.
4. Upload `rosangela-setup.zip` to the server, unzip, and run over SSH: `wp eval-file setup/setup.php`.
5. Keep WooCommerce "em breve" (coming soon) mode on until launch (WooCommerce > Configurações > Visibilidade do site). The setup turns it off; turn it back on in production.

## Import the store's products

1. The store fills in `catalogo/Planilha-de-Produtos-Rosangela.xlsx` (or sends an ERP export with similar headers) and sends photos named `CODIGO-1.jpg`, `CODIGO-2.jpg`...
2. Check and convert:
   `python catalogo/importar.py Planilha.xlsx --fotos PASTA_DAS_FOTOS --saida importacao`
   Read `importacao/relatorio.txt`: rows with problems are listed by spreadsheet line and are **not** imported. Send that list back to the store.
3. Import (matches by SKU, so re-running updates prices/stock instead of duplicating):
   - Production: upload the `importacao/` folder, then `wp eval-file setup/import.php /path/to/importacao`
   - Local: copy `importacao/` to `loja/setup/import/` and open `/?rosangela_dev=importar`
4. Rows sharing a "Código do modelo" become one product with variations (options = the columns that differ: cor, mostrador, tamanho, material, lente/pedra). Stock is managed per variation.
5. Before launch, delete the example products (tag `exemplo`).

`loja/setup/import/` and `importacao/` are gitignored: they hold the client's catalog.

### Hostinger site

- URL: https://rosangelaotica.com.br (was the temporary peachpuff-scorpion-378522.hostingersite.com; `noindex` until launch)
- DNS: kept at Registro.br (zone edited there): `A @ 45.152.46.167`, `CNAME www rosangelaotica.com.br`. Switching nameservers to Hostinger failed because Hostinger's dns-parking never created the zone, so Registro.br rejected it. E-mail records (MX/SPF/DKIM) must also be added at Registro.br.
- SSH: `ssh rosangela` (host 45.152.46.167, port 65002, user u782665705, key `~/.ssh/rosangela_hostinger_ed25519`, added in hPanel → Advanced → SSH Access as `rosangela-deploy`)
- WordPress root: `~/domains/rosangelaotica.com.br/public_html`; setup files in `~/rosangela-setup/setup/` (outside the web root)
- Update the theme: `scp deploy/rosangela-tema.zip rosangela:~/` then unzip into `wp-content/themes/`
- Re-run setup: `wp --user=1 eval-file ~/rosangela-setup/setup/setup.php`
- Hostinger runs a LiteSpeed **object cache**: after any change made outside wp-admin run `wp cache flush && wp litespeed-purge all`, otherwise old settings keep being served (the setup script now flushes at the end).

### Before importing the real catalog

Remove the example products once: `wp --user=1 eval-file ~/rosangela-setup/setup/remove-examples.php`. It deletes the 12 examples and their images (category tiles keep theirs until replaced) and sets `rosangela_examples_removed`, so later setup runs don't recreate them.

### Also handled by setup / theme

- Order e-mails: logo, black/gold colours and store footer (WooCommerce → Settings → Emails can still adjust them).
- Images: plugin *Modern Image Formats* creates WebP copies with JPEG fallbacks (`<picture>`); link previews and e-mails use the JPEG.
- SEO (`inc/seo.php`): meta description, canonical, Open Graph/Twitter tags, JewelryStore JSON-LD on the home page; default share image `assets/img/og-default.jpg`. Disables itself if Yoast/Rank Math/AIOSEO is installed.

### Connect the store e-mails to the mailbox

After `atendimento@rosangelaotica.com.br` exists in hPanel and its DNS records are in Registro.br:
`bash loja/tools/conectar-email.sh [test-recipient]` — asks for the mailbox password locally (hidden), sends it over SSH stdin, writes `ROSANGELA_SMTP_*` to wp-config, sets the mailbox as sender for WooCommerce and cart-recovery e-mails, and sends a test e-mail.

### Security (server)

- `server/mu-plugins/rosangela-hardening.php` → `wp-content/mu-plugins/`: XML-RPC off, no username leaks (REST users, `?author=`, user sitemap, oEmbed), generic login errors, no WP version.
- `server/htaccess-security.txt` prepended to `.htaccess`: security headers (HSTS, nosniff, frame, referrer, permissions), blocks xmlrpc/readme/license/backup files, no directory listing.
- `DISALLOW_FILE_EDIT` in wp-config (no theme/plugin code editor in wp-admin).
- Backups of `.htaccess`/`wp-config.php` live in the home folder, never in `public_html`.

### Lighthouse (2026-10-23, live, before real products)

Mobile: home perf 80, product 88, shop 96; accessibility and best practices 100 everywhere; SEO 69 only because of the pre-launch `noindex`. CLS on product page 0.001 (gallery viewport clipped to a square while FlexSlider starts).

## Store details the client can edit

Aparência > Personalizar > **Dados da loja**: announcement bar, WhatsApp, e-mail, Instagram, address, hours, legal name, CNPJ, max interest-free installments, minimum installment value, Pix discount %.

## Before launch

See [LANCAMENTO.md](LANCAMENTO.md): open items, launch-day steps (`bash loja/tools/lancar.sh`) and the shipping options.
