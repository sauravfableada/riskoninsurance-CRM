# WhatsApp Personal Bridge: Live Deployment

Keep the Node bridge on the same machine as Laravel. It binds to `127.0.0.1`; do not expose port `3004` publicly. Keep `auth_sessions/` persistent because it contains the linked WhatsApp session.

## Linux VPS or shared hosting

Run these commands from the deployed Laravel project directory. Replace the example path with the real server path:

```bash
cd /home/ACCOUNT/domains/DOMAIN/public_html/riskoninsurance-CRM
node -v
npm -v
```

Create the bridge environment file and generate a strong secret:

```bash
cp whatsapp-session-server/.env.example whatsapp-session-server/.env
node -p "require('crypto').randomBytes(32).toString('hex')"
```

Copy the generated value into `WHATSAPP_SESSION_SECRET` in both files:

- `whatsapp-session-server/.env`
- Laravel `.env`

In the bridge `.env`, keep `NODE_ENV=production`, `WHATSAPP_SESSION_PORT=3004`, and `WHATSAPP_SESSION_SOCKET=/tmp/main_crm_wa_session.sock`. In Laravel `.env`, set:

```dotenv
APP_ENV=production
APP_DEBUG=false
WHATSAPP_SESSION_URL=http://127.0.0.1:3004
WHATSAPP_SESSION_SECRET=PASTE_THE_SAME_GENERATED_SECRET_HERE
WHATSAPP_SESSION_SOCKET=/tmp/main_crm_wa_session.sock
```

For a domain whose document root is Laravel's `public/` directory, leave `PUBLIC_PATH` empty or remove it from Laravel `.env`. `public` is a server directory name, not a URL prefix; setting `PUBLIC_PATH=public` makes asset links point at `/public/css/...` and `/public/js/...`.

Protect the files and install/start the bridge:

```bash
chmod 600 .env whatsapp-session-server/.env
bash whatsapp-session-server/install-node-project.sh
php artisan migrate --force
php artisan config:clear
php artisan config:cache
curl -fsS http://127.0.0.1:3004/health
```

Add this cron entry only if you want Laravel's other scheduled tasks (such as the existing marketing automation) to run. WhatsApp birthday, anniversary, and 10-to-1-day policy expiry checks are triggered after the first successful staff/admin login each India day, so they do not need a scheduler cron. Use your hosting provider's PHP path if `php` is not on `PATH`:

```cron
*/2 * * * * /bin/bash /home/ACCOUNT/domains/DOMAIN/public_html/riskoninsurance-CRM/whatsapp-session-server/keep-alive.sh
```

For Laravel's other scheduled tasks, also add `* * * * * cd /home/ACCOUNT/domains/DOMAIN/public_html/riskoninsurance-CRM && php artisan schedule:run >> storage/logs/scheduler.log 2>&1`. The keep-alive entry restarts the bridge if it stops. For a VPS with systemd, a systemd service with `Restart=always` can replace the bridge keep-alive cron.

## Windows VPS with XAMPP

Use PowerShell:

```powershell
Set-Location -LiteralPath 'D:\xampp\htdocs\riskon&main crm\riskoninsurance-CRM\whatsapp-session-server'
node -v
npm -v
Copy-Item .env.example .env
notepad .env
```

Generate a secret with `node -p "require('crypto').randomBytes(32).toString('hex')"`. Put the same value in the bridge `.env` and Laravel `.env`. Keep port `3004`; remove or leave out `WHATSAPP_SESSION_SOCKET` on Windows.

Then install and start Node:

```powershell
npm ci
npm start
```

Keep that Node process running. In another PowerShell window, from the Laravel project root, set these Laravel `.env` values and run:

```dotenv
WHATSAPP_SESSION_URL=http://127.0.0.1:3004
WHATSAPP_SESSION_SECRET=PASTE_THE_SAME_GENERATED_SECRET_HERE
```

```powershell
Set-Location -LiteralPath 'D:\xampp\htdocs\riskon&main crm\riskoninsurance-CRM'
php artisan migrate --force
php artisan config:clear
php artisan config:cache
Invoke-RestMethod http://127.0.0.1:3004/health
php artisan schedule:work
```

For a Windows production VPS, configure Task Scheduler to start `npm start` in the bridge directory at system startup. WhatsApp event checks run after the first successful staff/admin login, so `php artisan schedule:work` is not needed for those messages. Do not open port `3004` in the public firewall; Laravel uses localhost.

## Verify and troubleshoot

- Health check: `curl -fsS http://127.0.0.1:3004/health` (Windows: `Invoke-RestMethod http://127.0.0.1:3004/health`).
- Bridge log: `whatsapp-session-server/server.log`.
- Laravel log: `storage/logs/laravel.log`.
- Scan the QR from **Settings → Personal WhatsApp** and confirm the connected number appears.
- Turn on the event and Personal WhatsApp channel switches in **Settings → Personal WhatsApp → Notification templates**.
- After changing Laravel `.env`, run `php artisan config:clear` and `php artisan config:cache`, then restart the Node bridge if its `.env` changed.
