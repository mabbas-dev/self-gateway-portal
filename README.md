# self-gateway-portal

Production-only repository for **Pride Bazar Gateway**.

## Contents

```
README.md
api.pridebazar.com/      → upload to API public_html
portal.pridebazar.com/   → upload to portal public_html
```

No other folders are published here. Full source (`app/`, `views/`, `deploy/`, etc.) stays on your **local machine only**.

---

## Upload (Hostinger)

| Local folder | Remote path |
|--------------|-------------|
| `api.pridebazar.com/*` | `domains/api.pridebazar.com/public_html/` |
| `portal.pridebazar.com/*` | `domains/portal.pridebazar.com/public_html/` |

On each host, create **`config/production.env.php`** (secrets — not in git).

**Cron** (API, every 5 min):

```bash
php .../public_html/cron/merchant-callback-retry.php
```

---

## APIs

- `POST https://api.pridebazar.com/api/v1/payments`
- `POST https://api.pridebazar.com/api/v1/payments/status`
- Merchant docs: `https://portal.pridebazar.com/developer`

---

## Update workflow (your PC)

1. Edit code in your **local full project** (not in this GitHub repo).
2. Run `deploy/build-bundles.sh` locally.
3. Copy refreshed `api.pridebazar.com/` + `portal.pridebazar.com/` here and `git push`.

```bash
git clone https://github.com/mabbas-dev/self-gateway-portal.git
```