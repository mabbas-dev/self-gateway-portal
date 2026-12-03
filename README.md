# self-gateway-portal

## Production (GitHub + Hostinger)

```
README.md
api.pridebazar.com/      → API public_html
portal.pridebazar.com/   → portal public_html
```

Clone this repo → upload those two folders. Add `config/production.env.php` on the server (not in git).

## Local machine (same layout + dev source)

```
README.md
api.pridebazar.com/      ← build output / upload
portal.pridebazar.com/   ← build output / upload
development/             ← all PHP source (not on GitHub)
```

| Path | Role |
|------|------|
| `development/app/`, `views/`, `user-login/`, … | Edit code |
| `development/deploy/build-bundles.sh` | Refresh `api.*` and `portal.*` folders |
| `development/docs/` | Internal setup notes |

**Cron (production API host):**

```bash
php .../public_html/cron/merchant-callback-retry.php
```

**APIs:** `POST …/api/v1/payments`, `POST …/api/v1/payments/status`

See `development/README.md` for local XAMPP steps.