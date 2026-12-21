/**
 * End-to-end check of the chatbot with a real browser (Playwright).
 *
 *   npm run dev            # in one terminal (after `npm run crawl`)
 *   npm run crawl:check    # in another;  BASE_URL=https://zmc.org.zw to test production
 *
 * Opens the site, asks real questions through the chat UI and checks that the
 * answer contains the expected text and the "Open page" / result button leads
 * to the expected place.
 */
import { chromium } from "playwright";

const BASE = process.env.BASE_URL || "http://localhost:5000";

interface Case {
  q: string;
  /** Text the bot's answer must contain (regex). */
  answer?: RegExp;
  /** URL path (or full URL) the first result button must lead to. */
  goes?: string;
  /** Expect record cards (a list answer) or a clear 'none right now' message. */
  cards?: boolean;
  /** Expect the "I couldn't find / fallback" path. */
  fallback?: boolean;
}

const CASES: Case[] = [
  { q: "how much is the registration fee for community media", answer: /1\s?000|Community/i },
  { q: "what do I need for a press card", answer: /National ID|accreditation/i },
  { q: "where can I download the AP3 form", goes: "/documents/" },
  { q: "are there any jobs", goes: "/vacancies" },
  { q: "open tenders", goes: "/tenders" },
  { q: "who are the commissioners", goes: "/commissioners" },
  { q: "training hub courses", goes: "traininghub.zmc.org.zw" },
  { q: "freedom of information act", answer: /information/i },
  { q: "latest press releases", cards: true, goes: "/press-releases" },
  { q: "any open tenders", cards: true, goes: "/tenders" },
  { q: "zxqv blorptastic", fallback: true },
];

async function main() {
  const browser = await chromium.launch();
  let failures = 0;

  for (const c of CASES) {
    // A fresh page per question, so one answer can never affect the next.
    const page = await browser.newPage();
    // New tabs (files, Training Hub) are recorded instead of opened: deterministic and offline-safe.
    await page.addInitScript("window.__opened = ''; window.open = function (u) { window.__opened = String(u); return null; };");
    await page.goto(BASE, { waitUntil: "networkidle" });
    await page.getByTestId("button-chatbot-toggle").click();
    await page.getByTestId("input-chat-message").fill(c.q);
    const before = (await page.locator('[role="log"]').innerText()).length;
    await page.getByTestId("button-send-message").click();
    // Wait for the bot's reply: the log grows and the typing indicator is gone.
    await page
      .waitForFunction(
        (len) => {
          const log = document.querySelector('[role="log"]') as HTMLElement | null;
          return !!log && log.innerText.length > len + 30 && !document.querySelector('[data-testid="chat-typing"]');
        },
        before,
        { timeout: 15_000 },
      )
      .catch(() => undefined);
    await page.waitForTimeout(400);

    const log = await page.locator('[role="log"]').innerText();
    const lastBot = log.split("\n").slice(-12).join("\n");
    let ok = true;
    let note = "";

    if (c.fallback) {
      ok = /I can help with|couldn't find/i.test(lastBot);
    }
    if (ok && c.answer) {
      ok = c.answer.test(log);
      note = ok ? "" : `answer did not match ${c.answer}`;
    }
    if (ok && c.cards) {
      ok = (await page.getByTestId("chat-card").count()) > 0 || /no open|There are no/i.test(log);
      note = ok ? "" : "no cards and no 'none right now' message";
    }
    if (ok && c.goes) {
      const cards = page.getByTestId("chat-card");
      // Only buttons inside the chat window (the site header has its own link-* test ids).
      const links = page.locator('[role="log"] [data-testid^="link-"]');
      const btn = (await cards.count()) > 0 ? cards.first() : links.first();
      if ((await btn.count()) === 0) {
        ok = false;
        note = "no result button";
      } else {
        await btn.click();
        await page.waitForTimeout(800);
        const opened = (await page.evaluate("window.__opened")) as string;
        const finalUrl = opened || page.url();
        ok = finalUrl.includes(c.goes);
        note = ok ? "" : `went to ${finalUrl}`;
      }
    }
    if (!ok) failures++;
    console.log(`${ok ? "PASS" : "FAIL"}  ${c.q}${note ? `  — ${note}` : ""}`);
    await page.close();
  }

  await browser.close();
  if (failures) {
    console.error(`${failures} of ${CASES.length} checks failed`);
    process.exit(1);
  }
  console.log(`All ${CASES.length} checks passed`);
}

main().catch((e) => {
  console.error(e);
  process.exit(1);
});
