# Put NOOR Property CRM on your hosting (Serverbyt / StackCP)

## Easiest: no SSH needed

1. Download `NOOR-Property-CRM-upload-vX.zip` (it already contains the `vendor` folder).
2. StackCP → **File Manager** → open `public_html/propertycrm` → **Upload** the zip → right-click → **Extract**. You get a `noor-crm` folder.
3. StackCP → **Domains** → set the domain's folder to `public_html/propertycrm/noor-crm/public` → Update. Choose **PHP 8.3** for the domain.
4. Open `https://your-domain/` — the **installer** opens. Fill database, admin and broker details → **Install now**.
5. Add the cron job it shows (StackCP → Cron jobs, every minute) and turn on free SSL.

The installer switches itself off afterwards. To update later, upload the new zip over the old folder (keep `.env` and `storage`).

## With SSH (git)

This takes about 20 minutes. You need the hosting panel, SSH access and a MySQL database.

**Needs:** PHP 8.2 or newer (8.3 is ideal) with the GD, mbstring, zip, fileinfo and openssl extensions, one MySQL database, and a subdomain such as `crm.noorproperty.in`.

## 1. Make a subdomain

In StackCP open **Domains → Subdomains** and add one, for example `crm.noorproperty.in`. Set its document root to:

```
noor-crm/public
```

If you can't choose the folder, use the folder the panel makes and follow **Option B** in step 3. The included `.htaccess` then sends every request into `public/` and blocks the private files.

## 2. Make the database

**MySQL Databases** → create a database, a user with a strong password, and give the user **All privileges**. Note the name, user and password. Host is usually `localhost`.

## 3. Get the code

SSH in (StackCP terminal or Termius on your phone):

```
cd ~
git clone https://github.com/YOUR-USER/noor-property-crm.git noor-crm
cd noor-crm
composer install --no-dev --optimize-autoloader
```

**Option B** (subdomain folder fixed by the panel): clone into that folder instead, so `artisan` sits directly in the subdomain folder.

If `composer` is not found, ask Serverbyt support for the composer path, or run `php composer.phar install --no-dev` after downloading composer.phar.

## 4. Run the installer

```
php -v
php artisan noor:install
```

`php -v` must show 8.2 or higher. If not, use the full PHP 8.3 path Serverbyt gives you (for example `/opt/alt/php83/usr/bin/php`) in every command.

The installer asks for the website address and database details, creates the tables, the developer (super admin) login and the broker owner login, and loads the default message templates and starter automation rules. Add `--demo` only for a demo copy with sample data.

## 5. Turn on HTTPS

StackCP → **SSL / Let's Encrypt** → issue a free certificate for the subdomain. HTTPS is required for the phone app (PWA) and for Meta / WhatsApp webhooks.

## 6. Add the cron job (one line)

StackCP → **Cron jobs** → every minute:

```
cd /home/YOUR-PATH/noor-crm && php artisan schedule:run >> /dev/null 2>&1
```

This runs follow-up reminders, automations, scheduled posts, ad statistics, the 8 am owner digest and the nightly backup. Admin → Overview shows when the scheduler last ran.

## 7. First login

- Developer: the super admin email you entered. Opens **Admin portal** (integrations, AI keys and limits, themes, features, MCP tokens, updates, audit log).
- Broker owner: the email shown at the end of the installer. Ask them to change the password in **My profile**.

Then in **Settings**: business name, logo, phone and WhatsApp number, watermark, staff logins, circle rates and stamp duty.

## Updating later

Two ways:

1. **Git** (simplest for you): `cd ~/noor-crm && git pull && composer install --no-dev && php artisan migrate --force && php artisan optimize:clear`
2. **Update button** in Admin → Updates & backups. Build a signed release on your computer with
   `php artisan noor:release 1.1.0 --url=https://admin.akmedtechsolutions.online/updates/noor-property-crm --changelog="What changed"`,
   upload the zip and `manifest.json` from `storage/app/releases/` to that folder, and commit `update-public.pem` (never commit `update-private.pem`). The app checks the signature, takes a backup, installs, migrates, and restores the backup if anything fails. The update package does not include the `vendor` folder, so if a release adds new Composer packages, use the Git method for that release.

## Connecting the outside services (Admin → Integrations)

| Service | What you need | Notes |
|---|---|---|
| Claude / ChatGPT / Gemini | An API key from each provider | Stored encrypted. Monthly token limit and per-feature provider in Admin → AI usage & limits. |
| WhatsApp | Link mode works with no setup. For the API: Phone number ID, WhatsApp Business Account ID, access token, app secret. Or the Sehgal Engage URL and API key. | Webhook URL and verify token are shown on the same page. Templates must be approved by Meta. |
| Meta ads and posts | A Meta app with ads_management, pages and Instagram permissions (needs Business Verification and App Review), ad account ID, Page ID, Instagram business ID, tokens | Until approved, ads are saved as drafts. Real estate ads are sent as the Housing special ad category. |
| MCP (Claude / ChatGPT / Gemini apps) | Create a token in Admin → MCP connections | Server URL: `https://YOUR-DOMAIN/mcp`, Bearer token. Read-only by default; phone numbers masked unless allowed. |
| Property Capture extension | Nothing | In the CRM open Captured properties → Chrome extension → Download. Unzip, open `chrome://extensions`, turn on Developer mode, Load unpacked, pick the `noor-property-capture` folder. Staff sign in with their CRM login. Switch it off in Admin → Features. |

## Running it for many brokers

1. **Platform settings** (Platform → Platform settings): platform name and logo, support phone and email, developer credit, GST %, grace days, invoice details, UPI / bank details, sign-up on or off, email (SMTP).
2. **Razorpay**: paste the key id and secret in Platform settings → Billing & Razorpay. In the Razorpay dashboard add a webhook to `https://YOUR-DOMAIN/billing/razorpay/webhook` for `payment.captured` and `order.paid`, and paste its secret.
3. **Plans**: Starter, Pro and Agency are created on install; change prices, limits and modules in Platform → Plans.
4. **Main domain**: shows the pricing / sign-up page, or one broker's website (Platform settings → General → "Main domain shows this broker's website").
5. **Broker domains** (optional): add a sub-domain or the broker's own domain in StackCP pointing to the same `public` folder, then type it in the broker's page (Brokers → broker → Custom domain). Their built-in website and CRM then open on it.
6. **Webhooks per broker**: WhatsApp / Meta webhooks can use `https://YOUR-DOMAIN/webhooks/whatsapp/{broker-id}`; without the id the broker is found from the phone number id / page id.

## Broker website on WordPress + Divi

1. In the CRM: Website (WordPress) → **Download plugin** (address and key are written in).
2. WordPress → Plugins → Add New → Upload → activate. "Properties" and "Property" pages are created.
3. NOOR Property → Connection → **Test connection**.
4. Design the pages in Divi with the NOOR modules (Properties grid, Property search, Property details, Enquiry form, Areas) or shortcodes. Property links look like `/property/250-sq-yd-corner-plot-abc12/`.

## Troubleshooting

- **Blank page / 500 error**: check `storage/logs/laravel-*.log`. Usually folder permissions: `chmod -R 775 storage bootstrap/cache`.
- **Photos don't show**: run `php artisan storage:link`.
- **Changed a setting but nothing happened**: `php artisan optimize:clear`.
- **Watermark/poster text missing**: GD needs FreeType; the fonts are bundled in `resources/fonts`.
