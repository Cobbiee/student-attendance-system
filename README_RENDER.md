# Deploying to Render.com (Alternative to Vercel)

If you have hit Vercel's limits, **Render** is an excellent alternative that offers a generous free tier for Docker-based applications and is often more suitable for PHP apps.

## 1. Quick Start (Blueprint)

This repository includes a `render.yaml` file, which allows you to deploy the entire stack automatically.

1.  Create a [Render account](https://render.com).
2.  Go to the **Blueprints** page.
3.  Click **New Blueprint Instance**.
4.  Connect your GitHub repository.
5.  Render will read the `render.yaml` and ask you to fill in the missing Environment Variables (marked as `sync: false`).

## 2. Environment Variables

You will need to provide the same database credentials as before:

| Variable | Value |
|----------|-------|
| `APP_URL` | Your Render URL (e.g., `https://sams-app.onrender.com`) |
| `DB_HOST` | `ep-weathered-thunder-ahahf6pr-pooler.c-3.us-east-1.aws.neon.tech` |
| `DB_DATABASE` | `neondb` |
| `DB_USERNAME` | `neondb_owner` |
| `DB_PASSWORD` | `npg_D5tynQbPr4pB` |

## 3. Why Render?

*   **Native Docker Support**: Uses our `Dockerfile` directly, ensuring the environment is exactly as configured.
*   **Persistent Storage**: Easier to attach disks if needed (though we use cloud DB).
*   **Free Tier**: 
    *   Web Services: Free instance (spins down after 15m inactivity, spins up on request).
    *   PostgreSQL: Free tier available (90 days) or use your existing Neon DB.

## 4. Manual Deployment (If Blueprint fails)

1.  Click **New +** -> **Web Service**.
2.  Connect your repo.
3.  Runtime: **Docker**.
4.  Region: Choose one close to your users (e.g., Frankfurt or Ohio).
5.  Instance Type: **Free**.
6.  Add Environment Variables manually (see above).
7.  Click **Create Web Service**.
