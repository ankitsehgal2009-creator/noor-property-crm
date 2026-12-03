# NOOR Property CRM

Broker CRM, public property website and marketing platform for a property broker in New Chandigarh, Punjab. Laravel 12, runs on shared hosting, no build step. Works on phone, tablet, laptop and Mac (Safari, Chrome, Edge), and can be installed as an app (PWA).

Designed & Developed By Er. Ankit Sehgal.

## Modules

- **Dashboard (Today)**: follow-ups due, new leads by source, site visits, pipeline, to-do, plot price calculator.
- **Leads**: Kanban board (drag to change stage) and list, hot/warm/cold, source tracking, duplicate check by phone, CSV import/export, paste a WhatsApp enquiry to fill the form (AI), call/WhatsApp logging, AI follow-up messages in Hindi/English/Hinglish.
- **Lead ↔ property matching**: by type, budget (±10%), sector and size, both ways. Private client links (`/for/{token}`) with view tracking and "client opened your link" alerts.
- **Follow-ups & to-do**, reminders, **site visits** with calendar.
- **Inventory**: rate × area pricing with PLC and extras, all local area units (marla, kanal, gaj, bigha…), automatic watermark on every photo (originals kept private), price history, matching buyers, AI descriptions (English + Hindi, owner approval).
- **Owners & brokers** directory with commission split; owner phones hidden from staff unless allowed.
- **Clients & payments (deals)**: deal stages token → handover, payment schedule with reminders, commission, staff and partner share, document checklist with upload, versions and owner approval.
- **Channel partners**: partner logins see only their leads and available stock; commission payable and payouts.
- **WhatsApp**: click-to-chat link mode (free) or WhatsApp Cloud API / Sehgal Engage API with shared inbox, templates (submit to Meta), opt-in tracking, STOP handling, campaigns to segments, daily caps.
- **Meta ads**: Lead Ads, Click-to-WhatsApp and traffic campaigns from a property (Housing category), owner approval, budget caps, auto-pause when sold, insights and cost per lead, lead-ads webhook.
- **Marketing studio**: branded posters (1:1 post and 9:16 story, English/Hindi) from a listing; Instagram/Facebook posting with approval queue and scheduling.
- **Automations**: "when X, then Y" rules (new lead, not contacted for N days, visit booked/upcoming, price drop, payment due, sold, deal stage) with tasks, round-robin assignment, WhatsApp templates and notifications. No AI calling.
- **AI assistant** on live CRM data; **AI usage log** with tokens and cost per feature/user, monthly limit with 80% alert and hard stop, provider fallback (Claude, ChatGPT, Gemini).
- **MCP server** at `/mcp` so Claude, ChatGPT or Gemini can read and update the CRM with scoped, revocable tokens.
- **Property Capture (Chrome extension)**: the NOOR Property Capture extension (source in `resources/extension`) saves listings from 99acres, MagicBricks, Housing.com, NoBroker, Square Yards, OLX and others into **Captured properties**. Repeat captures update the listing and record price drops. One click adds a listing to inventory as a private draft, saves the dealer as a contact, or tracks the rate in the competitor tracker. Download from Captured properties → Chrome extension (the zip comes with the CRM address written in). Sign-in uses the CRM email and password, the website, or a `pcx_` key. Owner sets a monthly limit, the pause between pages and the most pages per run. API: `/api/v1/ext/*`.
- **Calculators**: price, stamp duty and registration from an editable rate table (circle rate vs deed value), land-area converter, quick spreadsheet.
- **Reports**, **Owner's view** (revenue, pipeline, conversion, rate trends by sector, competitor tracker, daily digest preview), **owner's 8 am digest** by email/WhatsApp.
- **Public website**: home, search, area pages, property pages with price breakdown and schema.org data, enquiry form → lead, sitemap, robots, Hindi/English.
- **Admin portal (super admin)**: integrations, feature switches, themes (12 themes, 10 accents, 11 phone menu styles, permissions), AI limits, MCP tokens, signed app updates with backup and rollback, nightly backups, audit log, system health.
- **Roles**: super admin, owner, staff, telecaller, partner. Hindi and English throughout.

## Local development

```
composer install
cp .env.example .env   # set DB_CONNECTION=sqlite for a quick start
php artisan key:generate
php artisan migrate --seed   # demo logins: owner@noor.test / password, admin@noor.test / password
php artisan serve
php vendor/bin/phpunit
```

See [INSTALL.md](INSTALL.md) for the hosting guide.
