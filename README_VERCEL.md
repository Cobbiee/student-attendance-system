# Vercel Deployment Instructions

To ensure your application runs correctly on Vercel, please follow these steps:

## 1. Environment Variables
Go to your Vercel Project Settings > Environment Variables and add the following:

| Variable | Value (Example) | Description |
|----------|----------------|-------------|
| `APP_ENV` | `production` | Application environment |
| `APP_DEBUG` | `false` | Disable debug mode |
| `APP_KEY` | `base64:...` | (Optional) Secure key |
| `APP_URL` | `https://your-project.vercel.app` | **Critical** for asset loading |
| `DB_HOST` | `ep-weathered...neon.tech` | Database Host |
| `DB_PORT` | `5432` | Database Port |
| `DB_DATABASE` | `neondb` | Database Name |
| `DB_USERNAME` | `neondb_owner` | Database User |
| `DB_PASSWORD` | `npg_...` | Database Password |

**Note:** If you do not set `DB_*` variables, the application will fallback to the hardcoded credentials in `config/database.php` (not recommended for production).

## 2. Deployment
The repository now includes a `vercel.json` file configured for the PHP runtime.
- **Runtime**: `vercel-php@0.6.0` (Community runtime)
- **Routing**: Traffic is routed to `public/index.php` or `public/api/v1/router.php` as appropriate.
- **Assets**: Static assets in `public/assets` are served directly.

## 3. Troubleshooting
If you see a "404 Not Found" or raw PHP code:
- Ensure `vercel.json` is present in the root.
- Check Vercel logs for "Runtime not found" errors (Vercel automatically installs the PHP runtime defined in `vercel.json`).

If assets (CSS/JS) are missing:
- Verify `APP_URL` is set correctly (no trailing slash).
- Check the Network tab in your browser dev tools.
