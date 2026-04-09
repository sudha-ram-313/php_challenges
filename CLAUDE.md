# Salt & Fuessel — Company Dashboard

## Project Overview

A company-wide internal dashboard for **Salt & Fuessel**, a digital marketing agency based in Melbourne, Australia. The dashboard centralises campaign performance, client accounts, team productivity, and revenue data across all integrated platforms.

**Tech stack:** PHP (backend), MySQL (database), Chart.js (charts), vanilla CSS/JS (frontend)
**Timezone:** Australia/Melbourne
**Live site:** saltandfuessel.com.au

---

## Brand

| Token        | Hex       | Usage                              |
|--------------|-----------|------------------------------------|
| Primary Red  | `#E82C1E` | CTAs, active nav, accents          |
| Navy         | `#1B2B4A` | Headings, sidebar                  |
| Deep Navy    | `#0D1D38` | Sidebar background                 |
| White        | `#FFFFFF` | Page backgrounds                   |
| Body text    | `#4A4A4A` | Paragraph text                     |

Font: **Inter** (Google Fonts)

---

## Access Control — 3 Tiers

| Role        | ID | Access                                          |
|-------------|----|-------------------------------------------------|
| **Admin**   | 1  | Full access — all data, users, integrations     |
| **Manager** | 2  | Their department and assigned client portfolio  |
| **Staff**   | 3  | Their own tasks and assigned clients only       |

---

## Integrations

| Platform          | Purpose                            | Auth        |
|-------------------|------------------------------------|-------------|
| Zoho CRM          | Clients, deals, pipeline           | OAuth 2.0   |
| Zoho Projects     | Projects, tasks, time logs         | OAuth 2.0   |
| Google Ads        | Campaign spend, clicks, ROAS       | OAuth 2.0   |
| Google Analytics  | Web traffic, goal completions      | OAuth 2.0   |
| Meta Ads          | Facebook & Instagram ad data       | OAuth 2.0   |

All credentials are stored as environment variables. See `dashboard/.env.example`.

---

## File Structure

```
dashboard/
├── sql/schema.sql              — MySQL schema (7 tables)
├── config/
│   ├── config.php              — App constants, env vars, OAuth URLs
│   └── database.php            — PDO singleton
├── auth/
│   ├── login.php               — Login form + handler (CSRF protected)
│   └── logout.php              — Logout + audit log
├── includes/
│   ├── auth_check.php          — Session, role enforcement, CSRF, audit helpers
│   ├── header.php              — Sidebar nav + topbar
│   └── footer.php              — Chart.js loader
├── pages/
│   ├── dashboard.php           — Overview: stats, revenue chart, client table
│   ├── clients.php             — Client list with health scores and renewals
│   ├── campaigns.php           — Campaign performance (Google + Meta)
│   ├── projects.php            — Project progress + open tasks
│   ├── revenue.php             — MRR, billing table, 12-month chart
│   ├── users.php               — User management (Admin only)
│   ├── integrations.php        — Connect/disconnect integrations (Admin only)
│   └── 403.php                 — Access denied page
├── assets/
│   ├── css/style.css           — Brand-matched stylesheet
│   └── js/dashboard.js         — Chart.js initialisation
├── .env.example                — Required environment variables
└── .htaccess                   — Apache security rules
```

---

## Build Phases

### Phase 1 — Foundation ✅ COMPLETE
- MySQL schema: `users`, `roles`, `departments`, `clients`, `client_staff`, `revenue_records`, `campaigns`, `projects`, `tasks`, `integrations`, `audit_log`
- 3-tier role-based auth with CSRF protection, secure sessions, and audit logging
- Brand-matched UI: sidebar layout, stat cards, tables, badges, charts
- All dashboard pages with role-scoped data queries
- Integration stubs with OAuth URL generation (activates when env vars are set)

---

### Phase 2 — Zoho Integration
Connect Zoho CRM and Zoho Projects via their REST APIs to pull live data.

**Tasks:**
- [ ] OAuth 2.0 callback handler (`api/oauth_callback.php`) — exchange code for tokens, store encrypted in DB
- [ ] Token refresh middleware (auto-refresh on expiry)
- [ ] Zoho CRM sync: pull Accounts → `clients` table
- [ ] Zoho CRM sync: pull Deals → `revenue_records` table
- [ ] Zoho Projects sync: pull Projects → `projects` table
- [ ] Zoho Projects sync: pull Tasks → `tasks` table
- [ ] Manual "Sync now" trigger on integrations page
- [ ] Scheduled sync (cron job or webhook-based)

---

### Phase 3 — Google Ads & Analytics Integration
Pull live campaign data from Google Ads and Analytics.

**Tasks:**
- [ ] Google OAuth callback + token storage
- [ ] Google Ads API: fetch campaigns, spend, clicks, impressions, conversions, ROAS → `campaigns` table
- [ ] Google Analytics API: fetch sessions, goal completions per client
- [ ] Client-to-ad-account mapping (link `clients` to Google Ads customer IDs)
- [ ] Campaign performance charts on the Campaigns page

---

### Phase 4 — Meta Ads Integration
Pull Facebook and Instagram ad data.

**Tasks:**
- [ ] Meta OAuth callback + token storage
- [ ] Meta Marketing API: fetch ad accounts, campaigns, spend, reach, conversions
- [ ] Map Meta ad accounts to `clients`
- [ ] Merge Meta + Google data in the Campaigns view

---

### Phase 5 — Reporting & Alerts
Automated insights and notifications.

**Tasks:**
- [ ] Weekly email report (per client, per manager)
- [ ] Alerts: client health score drops below threshold
- [ ] Alerts: campaign ROAS drops below target
- [ ] Alerts: overdue tasks
- [ ] Exportable reports (PDF/CSV) per client
- [ ] Client-facing portal view (read-only, per-client login)

---

### Phase 6 — Polish & Production Readiness
- [ ] Mobile-responsive sidebar (hamburger toggle)
- [ ] Dark mode option
- [ ] Password reset flow (email link)
- [ ] Two-factor authentication (TOTP)
- [ ] Rate limiting on login
- [ ] Full test suite
- [ ] Docker / deployment setup

---

## Database Setup

```bash
mysql -u root -p < dashboard/sql/schema.sql
```

Default admin login:
- **Email:** `admin@saltandfuessel.com.au`
- **Password:** `password` ← change immediately after first login

---

## Environment Variables

Copy `dashboard/.env.example` to `dashboard/.env` and fill in:

```
DB_HOST, DB_NAME, DB_USER, DB_PASS
ZOHO_CLIENT_ID, ZOHO_CLIENT_SECRET, ZOHO_REDIRECT_URI
GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI, GOOGLE_DEVELOPER_TOKEN
META_APP_ID, META_APP_SECRET
```
