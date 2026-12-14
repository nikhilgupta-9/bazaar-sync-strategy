# BazaarSync — Standalone PHP Shared-Hosting Package

This folder (`bazaar-sync-php/`) is completely self-contained and isolated from the main Node/React repository so you can upload and host it directly on any PHP 7.4+ / 8.x Shared Hosting (cPanel, Hostinger, GoDaddy, XAMPP Apache).

## Included Pages
- **PDH** (`index.php?page=pdh` or `/pdh`)
- **PDL** (`index.php?page=pdl` or `/pdl`)
- **Profit Sectors** (`index.php?page=profit-sectors` or `/profit-sectors`)
- **Profit Hunter** (`index.php?page=profit-hunter` or `/profit-hunter`)
- **Candle Scanner** (`index.php?page=candle-scanner` or `/candle-scanner`)
- **EPM (Expected Move)** (`index.php?page=epm` or `/epm`)
- **AI Chart** (`index.php?page=ai-chart` or `/ai-chart`)

## Deployment Steps
1. Upload the **contents** of `bazaar-sync-php/` into your shared hosting `public_html/` directory (or a subfolder).
2. Ensure `cache/` is writable (`chmod 755` or `775`).
3. Edit `config.php`:
   - Set `API_BASE_URL` to your deployed BazaarSync backend API URL (default locally: `http://127.0.0.1:5001/api`).
   - Optionally set `WS_URL` (`wss://...`) for WebSocket push ticks; if left empty, the app automatically uses **PHP SSE (`api/stream.php`) + jQuery AJAX (`api/proxy.php`)** for real-time updates.
   - If `API_BASE_URL` is unreachable, `api/nseFallback.php` automatically falls back to direct NSE India data via PHP cURL.
