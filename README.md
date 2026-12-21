# Zimbabwe Media Commission — Website

Public website for the **Zimbabwe Media Commission (ZMC)**, plus a separate
**portal** app. The site is a React single-page app served by a small Express
server; dynamic content (news, notices, events, vacancies, tenders, accreditation,
media houses, fees…) is read from the portal's public API.

## What this is

- **Public site** (`client/` + `server/`, this package — `name: "rest-express"`):
  - `client/` — React 18 + TypeScript, Vite, Tailwind, `wouter` routing, TanStack
    Query, `lucide-react`, Radix/shadcn `components/ui`, `jspdf`. i18n `en` / `sn`
    / `nd`. Pages in `client/src/pages`, shared chrome in `client/src/components`
    (`Header`, `Footer`, `PageHero`, `Chatbot`, `SubscribeDialog`, `SocialSidebar`,
    global `BackButton`, in-content `BackLink`, …), `@shared` alias to `shared/`.
  - `server/` — Express + TypeScript API (`server/routes.ts`) and SPA static
    serving (`server/static.ts`, `server/vite.ts`). In-memory `MemStorage`
    (`server/storage.ts`); Drizzle schema in `shared/schema.ts`. `POST
    /api/complaints` email uses SendPulse. PM2 `ecosystem.config.cjs`,
    `zmc_nginx.conf`.
  - `shared/` — shared types + Zod/Drizzle schema.
  - `script/build.ts` — production build → `dist/index.cjs` + `dist/public/`.
- **Portal** (`portal/`, a separate **Laravel/PHP** app — *not* part of this npm
  package, has its own `composer.json` + `package.json`, Blade views, `#zmcBackBtn`
  + `window.zmcBackButton()`, deployed separately; see `portal/README.md` and
  `DEPLOYMENT.md`). The website only **reads** its API:
  `PORTAL_BASE_URL = https://portal.zmc.org.zw`, `BASE_URL = …/api/v1`
  (`client/src/lib/api.ts`). Login/signup links point at `portal.zmc.org.zw`.
- **Deploy** `DEPLOYMENT.md` (env templates: `.env.example`,
  `portal/.env.example`). (`zmc_nginx.conf`, `components.json`,
  `drizzle.config.ts`, `vitest.config.ts`, `tsconfig.json`.)

## Prerequisites

- Node.js 20+ and npm (`@types/node` 20; TypeScript 5.6). 
- `npm install`.
- **PHP + Composer** only if working on `portal/` (separate app).
- A reachable `https://portal.zmc.org.zw` (or adjust `PORTAL_BASE_URL` in
  `client/src/lib/api.ts`) for live content.

## Getting started

```bash
npm install
npm run dev        # tsx server/index.ts ; Express API + Vite client on one port
```

- `npm run dev` serves **API + client** on `PORT` (default `5000`;
  `server/index.ts`; production deploy uses `PORT=3000` per `DEPLOYMENT.md`),
  host `0.0.0.0`. Visit `http://localhost:5000`.
- `NODE_ENV=development` (Vite middleware) vs `production` (`serveStatic`).

## Chatbot search

The chat assistant answers from a crawled index of zmc.org.zw + traininghub.zmc.org.zw (and the documents they serve). `npm run crawl` builds `data/chat-index.json` (Playwright; needs `npx playwright install chromium`), `GET /api/chat/search?q=` serves it (`server/search.ts`), `npm run crawl:check` tests the real chat UI. Details: `DEPLOYMENT.md` §3.

## Scripts (`package.json`)

| command | does |
|---|---|
| `npm run dev` | dev server (`tsx server/index.ts`) |
| `npm run check` | `tsc` type-check (`npx tsc --noEmit`) |
| `npm test` | `vitest run` (all: `client/`, `server/`, `shared/`, `portal` UX test if `portal/` present) |
| `npm run test:watch` | `vitest` watch |
| `npm run test:coverage` | `vitest run --coverage` |
| `npm run crawl` / `crawl:check` | build the chatbot index / end-to-end test the chat UI |
| `npm run chat:golden` | check the 50 golden questions against the current index |
| `npm run chat:report` | what visitors asked the chatbot, unanswered questions, 👎 answers |
| `npm run build` | production build (`tsx script/build.ts`) → `dist/` |
| `npm start` | `node dist/index.cjs` (`NODE_ENV=production`) |
| `npm run db:push` | `drizzle-kit push` (needs `DATABASE_URL`; schema `shared/schema.ts`, out `./migrations`, PostgreSQL) |

## Environment

No secrets belong in the repo. Set in `.env`/shell/PM2 (see `DEPLOYMENT.md`;
`drizzle.config.ts` throws if `DATABASE_URL` is missing for `db:push`):

- `NODE_ENV` (`development` / `production`)
- `PORT` (default `5000`)
- `DATABASE_URL` (PostgreSQL; **optional** for the app — it uses in-memory `MemStorage`, no `express-session`/`passport` wired; used by Drizzle `db:push`, and **required by `drizzle.config.ts`**)
- `SENDPULSE_API_KEY`, `MAIL_FROM`, `COMPLAINT_RECIPIENT` — `POST /api/complaints` **refuses to send** unless all three are set. (`POST /api/subscribe` newsletter just stores the subscriber in `MemStorage`; it does not call SendPulse.)
- `VITE_*` at build time if you need frontend env (frontend `PORTAL_BASE_URL` is currently hardcoded)

## Project layout

```
client/
  index.html
  public/                # static assets, /documents/*
  src/
    App.tsx              # wouter <Switch> routes; global <BackButton/> + <Header/>/<Footer/>/<Chatbot/>/<SocialSidebar/>
    pages/               # one component per route + *.test.tsx
    components/          # chrome; ui/ (shadcn/Radix); BackButton.tsx; BackLink.tsx; PageHero.tsx …
    i18n/                # LanguageContext; en.ts / sn.ts / nd.ts (Translations)
    lib/                 # api.ts (portalApi/PORTAL_BASE_URL), pdfExport.ts, …
    test/                # renderWithProviders, setup
    index.css
server/
  index.ts routes.ts static.ts storage.ts vite.ts   # + *.test.ts
shared/                  # schema.ts (drizzle-zod), … + *.test.ts
portal/                  # separate Laravel app (own docs/deploy; sparse-checked-out here)
script/ ecosystem.config.cjs zmc_nginx.conf …
```

### Back navigation (public site)

- Global floating `BackButton` (`client/src/components/BackButton.tsx`, `<App/>`):
  every inner route except `NO_BACK` (`/`, `/events/:id`, `/notices/:id`,
  `/vacancies/:id`, `/tenders/:id`, `/press-releases/:id` — pages that render
  their own back); `history.back()` when in-app navigation happened + `popstate`
  verify, else `setLocation("/")` + scroll-top; `aria-label="Go back"`,
  `print:hidden`, safe-area. `shouldShowBack`.
- In-content `BackLink` (`client/src/components/BackLink.tsx`): `ArrowLeft`,
  `type="button"`, label/target, `data-testid`, used on press-release/tender/
  vacancy/event/notice + `PhotosPage` `Back to Albums` + FOIA-appeal payment
  step. (`PhotosPage` `albums` is currently unpopulated, so `Back to Albums`
  renders only when an album is active.)
- `PageHero` clickable breadcrumbs (`Home` + routed crumbs); 404 `not-found`
  relies on global back. 

## Testing

Vitest + jsdom + Testing Library + `user-event`; `vitest.config.ts`
(`client/src/**`, `server/**`, `shared/**`; aliases `@`, `@shared`, `@assets`).
`npm test`. **`client/src/lib/zmc-ux.test.ts`** reads
`portal/public/js/zmc-ux.js` — `portal/` must be checked out
(`git sparse-checkout add portal`). 

## Conventions

- TypeScript; `tsc` clean (`npm run check`); existing `any`s in untyped portal payloads are unchanged.
- Tailwind; CSS vars (`--primary`, `--neutral-*`, `--accent`, …); `print:hidden`;
  `data-testid="button-back*"` / `link-*` / `button-*` conventions.
- i18n strings in `client/src/i18n/{en,sn,nd}.ts`.
- No credentials committed. 

See `DEPLOYMENT.md` for two-deployment runbook (portal first; website
`dist/index.cjs` + `dist/public`, PM2 `zmc-website`, nginx) and known
limitations (SPA-fallback 404 status, TLS).
