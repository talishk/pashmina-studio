# The Pashmina Studio

Drupal 11 + Commerce 3 storefront and Exchange Program.
Architecture decisions live in [`docs/adr/`](docs/adr/).

## Local setup (DDEV)

```bash
ddev start
ddev composer install
ddev drush site:install minimal --existing-config -y
ddev drush deploy:hook -y    # store + collection tiers (content, not config)
ddev drush uli            # one-time admin login link
```

Site: https://pashmina.ddev.site · Mail: https://pashmina.ddev.site:8026

## Quality checks

```bash
ddev exec vendor/bin/phpunit                         # Kernel tests (custom modules)
ddev exec vendor/bin/phpcs                           # Drupal + DrupalPractice
ddev exec vendor/bin/phpstan analyse --memory-limit=1G
```

## Config workflow

Exported config in `config/sync` is the source of truth.

```bash
ddev drush cst            # what differs from the repo
ddev drush cex -y         # export after any config change
ddev drush cim -y         # import after pulling
```

Dev-only config goes in the `local` split (`config/splits/local`), which is
active only inside DDEV (see `web/sites/default/settings.php`).

## Layout

| Path | What |
|---|---|
| `config/sync` | Exported Drupal config |
| `config/splits/local` | DDEV-only config split |
| `web/modules/custom/pashmina_site` | Home page route; deploy hooks (store, tiers) |
| `web/modules/custom/pashmina_catalog` | Pieces, provenance pages (`/p/{code}`), QR codes, sale lifecycle |
| `web/themes/custom` | Custom theme (ported from the prototype) |
| `design/prototype` | Phase 1 static design, reference for the theme port |
| `docs/adr` | Architecture Decision Records |
