# ZMC deployment runbook

Two independent deployments. Do the portal first (the website only reads its API).
**No credentials belong in this repo.** Use the access details ZCHPC emailed you, and change the temporary passwords after first login.

| | Website (zmc.org.zw) | Portal (portal.zmc.org.zw) |
|---|---|---|
| Stack | React + Express bundle (`dist/index.cjs`, `dist/public/`) | Laravel (PHP), Blade views |
| Server path | `/home/zmc/app` (`index.cjs` + `public/`) | `/var/www/portal.zmc.org.zw` |
| Process | PM2 app `zmc-website`, port 3000, nginx proxy (`zmc_nginx.conf`) | php-fpm + nginx |
| Deploy tool | manual copy + `pm2 reload` | `portal/tools/deploy.sh` + manifest |

## 0. Pre-flight (on your machine)

```bash
git pull && git status          # clean, on main
npx tsc --noEmit                # 0 errors
npx vitest run                  # all pass
npm run build                   # -> dist/index.cjs, dist/public/
```

## 1. Portal

**Use `portal/tools/deploy-manifest-full.txt` (414 files)** — the only portal deploy manifest. (Partial manifests were removed: they omitted `layouts/portal.blade.php`, `public/css/zmc-dark.css` and the favicons, so pages loaded without matching assets.)

1. Copy the `portal/` folder to the server (e.g. `~/portal-src`), plus nothing else.
2. On the server:
   ```bash
   sudo sh ~/portal-src/tools/deploy.sh ~/portal-src ~/portal-src/tools/deploy-manifest-full.txt
   ```
   The script lints non-Blade PHP, backs up every overwritten file to `/home/zmc/backups/ux-<timestamp>`, copies the files, fixes ownership, runs `php artisan view:clear`, and prints the rollback command.
3. If the website-page migrations were never applied on the server, run them now:
   ```bash
   cd /var/www/portal.zmc.org.zw && php artisan migrate --force
   ```
   (The manifest includes migrations, so `deploy.sh` prints this reminder too.)
4. Optional Blade compile check before deploying: `php portal/tools/blade_check.php <files>` (needs the server's `vendor/`).
5. Smoke test in a browser (both light and dark theme): staff login, one dashboard per role, open a modal and press Esc, accreditation form -> payment modal, a table with sort/filter, phone width.
6. Rollback: `cp -a <backup>/. /var/www/portal.zmc.org.zw/ && cd /var/www/portal.zmc.org.zw && php artisan view:clear`. Files that were new have no backup; delete them by hand.

## 2. Website

1. Upload to the server: `dist/index.cjs` -> `/home/zmc/app/index.cjs`, `dist/public/*` -> `/home/zmc/app/public/`, and `ecosystem.config.cjs` if it changed. Keep the previous `public/` and `index.cjs` as `*.prev` for rollback.
   The server serves **only** `/home/zmc/app/public` (hard-coded in `server/static.ts`), so `public/` must sit next to `index.cjs`.
2. Environment on the server (PM2 env or shell, never committed): `NODE_ENV=production`, `PORT=3000`, `SENDPULSE_API_KEY`, `MAIL_FROM`, `COMPLAINT_RECIPIENT`, optional `DATABASE_URL`. The complaint email endpoint needs `SENDPULSE_API_KEY`, `MAIL_FROM` and `COMPLAINT_RECIPIENT` all set, otherwise it refuses to send.
3. `pm2 reload ecosystem.config.cjs --update-env && pm2 save`
4. Smoke test: `/`, `/contact` (labels, skip link via Tab), `/complaints`, an unknown URL (should show the 404 page), mobile menu, social links. Check `pm2 logs zmc-website` for errors.
5. Rollback: restore the `*.prev` files and `pm2 reload`.

## 3. Chatbot knowledge index (optional but recommended)

The chatbot answers from `data/chat-index.json`, built by a crawler that reads **only** zmc.org.zw, www.zmc.org.zw and traininghub.zmc.org.zw (rendered with Playwright), the portal's public JSON API and the PDF/DOC files those sites serve.

1. One-time, on a machine with the repo (the server, as `/home/zmc/crawler`, or any dev PC): `npm install && npx playwright install --with-deps chromium`.
2. Build the index: `npm run crawl`. Check `crawl-report.json` next to it: every page should be `ok`; `failed`/`empty` entries are listed with the reason. A crawl that would shrink the index by >50% (or lose a whole site) is **aborted** and the old index stays live.
3. Put the file at `/home/zmc/app/data/chat-index.json` (or set `CHAT_INDEX_PATH`). The web app reloads it automatically when it changes — no restart.
4. Nightly refresh: `pm2 start ecosystem.config.cjs --only zmc-crawler` (cron 02:00). If the host cannot run Chromium, run `npm run crawl` on a PC and upload the file.
5. Verify: `curl localhost:3000/api/chat/status` (page/chunk counts, build time) and `npm run crawl:check` (drives the real chat UI; `BASE_URL=https://zmc.org.zw` for production).

Without an index the chat still works with its built-in answers and shows its normal fallback for other questions.

### Suggested questions and human hand-off

- **Try asking** buttons on a fresh chat come from the portal (Website Text → Chatbot → Suggested questions, one per line, max 6; leave empty to hide). They are staff-chosen on purpose — visitors' own questions are never shown to other visitors. `npm run chat:report` lists good candidates.
- **Hand-off**: when the bot can't answer (or a visitor gives 👎, or asks for "a person"), it offers Email / WhatsApp / Call with the question pre-filled and says whether the office is open (parsed from the portal's *Office hours*, e.g. `Mon - Fri: 8:00 AM - 4:30 PM`, Harare time; public holidays aren't known). WhatsApp uses the portal's *Hotline* number, phone uses the first *Switchboard* number, email the *Contact email*. Only the *tap* is counted (anonymously: channel, reason, sanitised question) in `chat-handoffs.jsonl` and shown by `npm run chat:report`; the email/WhatsApp text itself goes straight from the visitor's device to ZMC.

### Alerts and the golden questions

- **Alerts** (email to `CHAT_ALERT_RECIPIENT`, else `COMPLAINT_RECIPIENT`; needs the SendPulse settings): the nightly crawl emails when it **aborts** (index would have shrunk, or the golden questions got worse — the old index stays live), **crashes**, or **finishes with warnings** (many pages/documents unreadable, a portal API feed failing, records with no recognisable date). The web app also emails when the index is **missing or older than 48 h** (checked every 6 h, at most one email a day). `GET /api/chat/status` returns `ageHours` and `stale` for an external uptime monitor.
- **Golden questions** (`script/golden-questions.json`, 50 real questions → the page/file/list the bot must point to): `npm run chat:golden` checks the current index (exit 1 under 80%, `GOLDEN_MIN` to change). The crawl runs it on the *new* index first and refuses to publish it if the pass rate falls more than 10 points below the best so far (`chat-golden-baseline.json`). Add a case whenever `chat:report` shows a question that should have worked.

### Chat logs and feedback

The web app appends two anonymous JSON-lines files next to the index (`CHAT_LOG_DIR`, default the index folder): `chat-queries.jsonl` (question text, outcome, link — emails/phone numbers stripped, no IP or user agent) and `chat-feedback.jsonl` (👍/👎). Each rotates at 5 MB. Read them with `npm run chat:report` (most common unanswered questions, 👎 answers). Mention this in the site's privacy notice.

## Known limitations

- Unknown website URLs render the SPA 404 page with an HTTP 404 status (`server/static.ts` keeps a route allow-list of the client routes; missing asset paths return a plain 404). Add new client routes to that list when you add pages.
- `zmc_nginx.conf` listens on port 80 only. TLS is assumed to be handled by CloudPanel/the host; confirm HTTPS and HSTS after deploy.
- The portal UX test harness (`portal/tools/uxtest`) renders Blade views with sample data in headless Chrome. It cannot test controllers, permissions, form posts or the real layout, so a manual smoke test on the server is still required.
