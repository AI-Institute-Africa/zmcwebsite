/**
 * Builds the chatbot's knowledge index.
 *
 *   npm run crawl
 *
 * Reads ONLY zmc.org.zw, www.zmc.org.zw and traininghub.zmc.org.zw (pages
 * rendered with Playwright) plus the ZMC portal's public JSON API and the
 * documents those sites serve. Output: chat-index.json (+ crawl-report.json).
 * The web app reloads the index automatically when the file changes.
 */
import fs from "fs";
import path from "path";
import { chromium, type Browser, type Page } from "playwright";
import { STATIC_PAGES, isSpaRoute } from "../shared/routes";
import {
  checkIndexHealth,
  chunkSections,
  extractRecords,
  fileKind,
  normalizeAllowedDocumentUrl,
  normalizeAllowedUrl,
  recordMeta,
  recordToText,
  recordUrl,
  shouldSkipHubPath,
  type Section,
} from "../shared/crawlLib";
import type { ChatChunk, ChatIndexFile, ChatSource } from "../shared/chatIndex";
import { sendAlertEmail } from "../server/alerts";
import { evaluateGolden, goldenRegression, loadGoldenCases, summarizeGolden } from "../server/golden";
import { createSearchService } from "../server/search";

const SITE = "https://zmc.org.zw";
const HUB = "https://traininghub.zmc.org.zw";
const PORTAL = "https://portal.zmc.org.zw";
const API = `${PORTAL}/api/v1`;
const MAX_HUB_PAGES = 200;
const HUB_DEPTH = 3;
const DELAY_MS = 500;
const MAX_DOCUMENT_BYTES = 20 * 1024 * 1024;
const DOCUMENT_TIMEOUT_MS = 30_000;
const MAX_DOCUMENT_REDIRECTS = 5;

const outFile =
  process.env.CHAT_INDEX_PATH ||
  (process.env.NODE_ENV === "production" ? "/home/zmc/app/data/chat-index.json" : path.resolve("data", "chat-index.json"));
const reportFile = path.join(path.dirname(outFile), "crawl-report.json");

interface PageReport {
  url: string;
  status: "ok" | "empty" | "failed";
  words?: number;
  error?: string;
}
const report = {
  startedAt: new Date().toISOString(),
  finishedAt: "",
  pages: [] as PageReport[],
  apiFeeds: {} as Record<string, number | string>,
  documents: [] as PageReport[],
  external: [] as string[],
  aborted: null as string | null,
  warnings: [] as string[],
  golden: null as null | { passed: number; total: number; rate: number; failures: { q: string; reason: string }[] },
};

const chunks: ChatChunk[] = [];
const indexedUrls = new Set<string>();
const sleep = (ms: number) => new Promise((r) => setTimeout(r, ms));
const log = (msg: string) => console.log(`[crawl] ${msg}`);

function hostOf(url: string) {
  return new URL(url).hostname;
}

function removeChunksFor(url: string) {
  for (let i = chunks.length - 1; i >= 0; i--) if (chunks[i].url === url) chunks.splice(i, 1);
}

function addChunks(list: ChatChunk[]) {
  chunks.push(...list);
}

// ---------------------------------------------------------------------------
// Rendered pages (Playwright)
// ---------------------------------------------------------------------------
interface Extracted {
  title: string;
  sections: Section[];
  links: string[];
  finalUrl: string;
}

async function extractPage(page: Page, url: string): Promise<Extracted> {
  await page.goto(url, { waitUntil: "networkidle", timeout: 45_000 });
  // SPAs: wait until the app has painted something real.
  await page
    .waitForFunction(() => (document.querySelector("#root")?.textContent || "").trim().length > 80, null, { timeout: 15_000 })
    .catch(() => undefined);
  await page.waitForTimeout(500);

  return page.evaluate(() => {
    const root = (document.querySelector("main") || document.querySelector("#root") || document.body).cloneNode(true) as HTMLElement;
    root
      .querySelectorAll("nav, header, footer, script, style, noscript, svg, [aria-hidden='true'], [data-chat-ignore], button, input, select, textarea")
      .forEach((el) => el.remove());

    const sections: { heading: string; text: string }[] = [];
    let current = { heading: "", text: "" };
    const flush = () => {
      if (current.text.trim() || current.heading) sections.push(current);
    };
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_ELEMENT);
    const seenText = new Set<string>();
    let node = walker.nextNode() as HTMLElement | null;
    while (node) {
      const tag = node.tagName;
      if (/^H[1-4]$/.test(tag)) {
        flush();
        current = { heading: (node.textContent || "").trim(), text: "" };
      } else if (/^(P|LI|TD|TH|DT|DD|BLOCKQUOTE|FIGCAPTION)$/.test(tag)) {
        const t = (node.textContent || "").replace(/\s+/g, " ").trim();
        if (t && !seenText.has(t)) {
          seenText.add(t);
          current.text += t + "\n";
        }
      }
      node = walker.nextNode() as HTMLElement | null;
    }
    flush();
    // Pages that use <div>/<span> only: fall back to the plain visible text.
    if (sections.every((s) => s.text.trim().length < 40)) {
      sections.length = 0;
      sections.push({ heading: "", text: (root.innerText || root.textContent || "").replace(/\n{2,}/g, "\n") });
    }

    const links = Array.from(document.querySelectorAll("a[href]")).map((a) => (a as HTMLAnchorElement).href);
    const h1 = document.querySelector("h1")?.textContent?.trim();
    return {
      title: (h1 || document.title || "").replace(/\s*[|–-]\s*Zimbabwe Media Commission.*$/i, "").trim(),
      sections,
      links,
      finalUrl: location.href,
    };
  });
}

async function crawlPages(browser: Browser) {
  const context = await browser.newContext({ userAgent: "ZMC-ChatIndexer/1.0 (+https://zmc.org.zw)" });
  // tsx/esbuild wraps functions with a __name() helper that does not exist inside the browser page.
  await context.addInitScript("window.__name = (fn) => fn;");
  const page = await context.newPage();

  const queue: { url: string; depth: number; source: ChatSource }[] = [
    ...STATIC_PAGES.map((p) => ({ url: p === "/" ? SITE : `${SITE}${p}`, depth: 0, source: "website" as ChatSource })),
    { url: HUB, depth: 0, source: "hub" },
  ];
  const queued = new Set(queue.map((q) => q.url));
  const fileLinks = new Set<string>();
  let hubCount = 0;

  while (queue.length) {
    const item = queue.shift()!;
    if (item.source === "hub" && hubCount >= MAX_HUB_PAGES) continue;
    if (item.source === "hub") hubCount++;

    let result: Extracted | null = null;
    let lastError = "";
    for (let attempt = 0; attempt < 2 && !result; attempt++) {
      try {
        result = await extractPage(page, item.url);
      } catch (err) {
        lastError = (err as Error).message.split("\n")[0];
        await sleep(1500);
      }
    }
    if (!result) {
      report.pages.push({ url: item.url, status: "failed", error: lastError });
      log(`FAILED ${item.url} — ${lastError}`);
      continue;
    }

    const finalUrl = normalizeAllowedUrl(result.finalUrl, item.url);
    if (!finalUrl) {
      report.external.push(result.finalUrl);
      continue;
    }
    if (item.source === "hub" && shouldSkipHubPath(finalUrl)) continue; // redirected to login etc.
    if (indexedUrls.has(finalUrl)) continue;

    const text = result.sections.map((s) => s.text).join(" ");
    const words = text.split(/\s+/).filter(Boolean).length;
    if (words < 15) {
      report.pages.push({ url: finalUrl, status: "empty", words });
      log(`EMPTY  ${finalUrl}`);
    } else {
      indexedUrls.add(finalUrl);
      const title = result.title || (item.source === "hub" ? "ZMC Media Hub" : "Zimbabwe Media Commission");
      addChunks(
        chunkSections({ url: finalUrl, title, source: item.source, idPrefix: finalUrl }, result.sections),
      );
      report.pages.push({ url: finalUrl, status: "ok", words });
      log(`ok     ${finalUrl} (${words} words)`);
    }

    // Discover more pages / files on allowed hosts only.
    for (const href of result.links) {
      const kind = fileKind(href);
      if (kind) {
        const abs = normalizeAllowedDocumentUrl(href, item.url);
        if (abs) fileLinks.add(abs);
        continue;
      }
      const next = normalizeAllowedUrl(href, item.url);
      if (!next) {
        try {
          if (/^https?:/i.test(href) && !report.external.includes(href)) report.external.push(href);
        } catch {
          /* ignore */
        }
        continue;
      }
      if (queued.has(next)) continue;
      const nextHost = hostOf(next);
      const isHub = nextHost === "traininghub.zmc.org.zw";
      if (isHub) {
        if (item.depth + 1 > HUB_DEPTH || shouldSkipHubPath(next)) continue;
        queued.add(next);
        queue.push({ url: next, depth: item.depth + 1, source: "hub" });
      } else if (item.depth < 1 && isSpaRoute(new URL(next).pathname)) {
        queued.add(next);
        queue.push({ url: next, depth: item.depth + 1, source: "website" });
      }
    }
    await sleep(DELAY_MS);
  }
  await context.close();
  return fileLinks;
}

// ---------------------------------------------------------------------------
// Portal JSON API (news, notices, events, vacancies, tenders, …)
// ---------------------------------------------------------------------------
async function getJson(url: string): Promise<any> {
  const res = await fetch(url, { headers: { Accept: "application/json" } });
  if (!res.ok) throw new Error(`${res.status} ${res.statusText}`);
  return res.json();
}

async function crawlApi(): Promise<{ title: string; url: string }[]> {
  const downloads: { title: string; url: string }[] = [];
  const feeds: { kind: string; endpoint: string; paged: boolean; urlOverride?: string }[] = [
    { kind: "news", endpoint: "news", paged: true },
    { kind: "notices", endpoint: "notices", paged: true },
    { kind: "events", endpoint: "events", paged: true },
    { kind: "vacancies", endpoint: "vacancies", paged: true },
    { kind: "tenders", endpoint: "tenders", paged: true },
    { kind: "magazine", endpoint: "magazine", paged: false },
    { kind: "offices", endpoint: "offices", paged: false },
    { kind: "commissioners", endpoint: "website-pages/commissioners", paged: false },
    { kind: "secretariat", endpoint: "website-pages/secretariat", paged: false },
    { kind: "fees", endpoint: "fees", paged: false },
    { kind: "services", endpoint: "services", paged: false },
    { kind: "downloads", endpoint: "downloads", paged: false },
  ];

  for (const feed of feeds) {
    try {
      const records: Record<string, unknown>[] = [];
      if (feed.paged) {
        for (let p = 1; p <= 25; p++) {
          const payload = await getJson(`${API}/${feed.endpoint}?page=${p}&per_page=50`);
          records.push(...extractRecords(payload));
          const last = Number(payload?.last_page ?? payload?.meta?.last_page ?? p);
          if (p >= last) break;
        }
      } else {
        const sep = feed.endpoint === "downloads" ? "?limit=100" : "";
        records.push(...extractRecords(await getJson(`${API}/${feed.endpoint}${sep}`)));
      }
      report.apiFeeds[feed.kind] = records.length;

      for (const rec of records) {
        const id = rec.id as string | number | undefined;
        const title = String(rec.title ?? rec.name ?? rec.label ?? feed.kind).trim();
        let downloadUrl: string | null = null;

        if (feed.kind === "downloads" && typeof rec.file_url === "string" && rec.file_url.trim()) {
          // The portal lists files like "/documents/x.pdf" that the public website serves; uploads live under /storage on the portal.
          const fileBase = rec.file_url.startsWith("/documents/") ? `${SITE}/` : `${PORTAL}/`;
          downloadUrl = normalizeAllowedDocumentUrl(rec.file_url, fileBase);
          if (!downloadUrl) {
            report.warnings.push(`skipped portal download "${title}" with an unsupported or unapproved URL`);
            continue;
          }
          downloads.push({ title, url: downloadUrl });
        }

        let url =
          feed.kind === "fees"
            ? JSON.stringify(rec).toLowerCase().includes("accredit")
              ? `${SITE}/accreditation`
              : `${SITE}/registration`
            : feed.kind === "downloads"
              ? downloadUrl ?? `${SITE}/downloads`
              : feed.kind === "services"
                ? SITE
                : recordUrl(feed.kind, id);

        const body = recordToText(rec);
        if (body.split(/\s+/).length < 4) continue;
        const meta = recordMeta(feed.kind, rec);
        // The portal record carries dates/summary that a rendered detail page lacks:
        // it replaces any rendered copy of the same URL.
        if (meta.type) {
          // Surface field-name mismatches with the portal API in crawl-report.json.
          if (!meta.date) report.apiFeeds[`${feed.kind}_missing_date`] = Number(report.apiFeeds[`${feed.kind}_missing_date`] ?? 0) + 1;
          if (!meta.summary) report.apiFeeds[`${feed.kind}_missing_summary`] = Number(report.apiFeeds[`${feed.kind}_missing_summary`] ?? 0) + 1;
          removeChunksFor(url);
        }
        else if (indexedUrls.has(url) && !["fees", "commissioners", "secretariat", "offices", "services"].includes(feed.kind)) continue;
        addChunks(
          chunkSections(
            { url, title, source: "website", idPrefix: `${feed.kind}:${id ?? title}`, meta },
            [{ heading: title, text: body }],
          ),
        );
      }
      log(`api ${feed.kind}: ${records.length} records`);
    } catch (err) {
      report.apiFeeds[feed.kind] = `failed: ${(err as Error).message}`;
      log(`api ${feed.kind} FAILED: ${(err as Error).message}`);
    }
  }
  return downloads;
}

// ---------------------------------------------------------------------------
// Documents (PDF / DOC / DOCX)
// ---------------------------------------------------------------------------
async function extractDocText(kind: "pdf" | "doc" | "docx", buf: Buffer): Promise<string> {
  if (kind === "pdf") {
    // Import the inner module: the package index runs a debug routine on require.
    const pdfParse = (await import("pdf-parse/lib/pdf-parse.js" as string)).default as (b: Buffer) => Promise<{ text: string }>;
    return (await pdfParse(buf)).text;
  }
  if (kind === "docx") {
    const mammoth = await import("mammoth");
    return (await (mammoth as any).extractRawText({ buffer: buf })).value as string;
  }
  const WordExtractor = (await import("word-extractor")).default;
  const doc = await new WordExtractor().extract(buf);
  return doc.getBody();
}

async function readDocumentBody(response: Response): Promise<Buffer> {
  const contentLength = Number(response.headers.get("content-length"));
  if (Number.isFinite(contentLength) && contentLength > MAX_DOCUMENT_BYTES) {
    await response.body?.cancel();
    throw new Error(`document exceeds ${MAX_DOCUMENT_BYTES} bytes`);
  }

  const reader = response.body?.getReader();
  if (!reader) throw new Error("document response has no body");
  const parts: Buffer[] = [];
  let size = 0;
  try {
    while (true) {
      const { done, value } = await reader.read();
      if (done) break;
      size += value.byteLength;
      if (size > MAX_DOCUMENT_BYTES) {
        await reader.cancel();
        throw new Error(`document exceeds ${MAX_DOCUMENT_BYTES} bytes`);
      }
      parts.push(Buffer.from(value));
    }
  } finally {
    reader.releaseLock();
  }
  return Buffer.concat(parts, size);
}

async function fetchDocument(url: string): Promise<Response> {
  const signal = AbortSignal.timeout(DOCUMENT_TIMEOUT_MS);
  let currentUrl = url;
  for (let redirects = 0; redirects <= MAX_DOCUMENT_REDIRECTS; redirects++) {
    const response = await fetch(currentUrl, { redirect: "manual", signal });
    if (response.status < 300 || response.status >= 400) return response;

    const location = response.headers.get("location");
    if (!location) return response;
    await response.body?.cancel();
    if (redirects === MAX_DOCUMENT_REDIRECTS) throw new Error("document exceeded the redirect limit");

    const nextUrl = normalizeAllowedDocumentUrl(location, currentUrl);
    if (!nextUrl) throw new Error("document redirect targets an unapproved or unsupported URL");
    currentUrl = nextUrl;
  }
  throw new Error("document exceeded the redirect limit");
}

function prettyName(url: string) {
  const base = decodeURIComponent(path.basename(new URL(url).pathname)).replace(/\.[a-z]+$/i, "");
  return base.replace(/[-_]+/g, " ").replace(/\b(si|ap\d|zmc|foia)\b/gi, (m) => m.toUpperCase()).trim();
}

async function crawlDocuments(files: Map<string, string>) {
  for (const [url, title] of files) {
    const safeUrl = normalizeAllowedDocumentUrl(url, SITE);
    if (!safeUrl) {
      let label = "[invalid URL]";
      try {
        const parsed = new URL(url);
        label = `${parsed.origin}${parsed.pathname}`;
      } catch {
        // Keep the invalid-URL label without exposing query parameters.
      }
      report.documents.push({ url: label, status: "failed", error: "URL is not an approved document URL" });
      log(`doc FAILED ${label} — URL is not an approved document URL`);
      continue;
    }
    const kind = fileKind(safeUrl);
    if (!kind) continue;
    try {
      const res = await fetchDocument(safeUrl);
      if (!res.ok) throw new Error(`${res.status} ${res.statusText}`);
      const text = await extractDocText(kind, await readDocumentBody(res));
      const paragraphs = text
        .split(/\n{2,}/)
        .map((p) => p.replace(/\s+/g, " ").trim())
        .filter(Boolean);
      // Group paragraphs under the nearest short, capitalised "heading-like" line.
      const sections: Section[] = [];
      let cur: Section = { heading: "", text: "" };
      for (const p of paragraphs) {
        if (p.length < 70 && /^(?:[A-Z0-9][A-Za-z0-9 ,&'()\-–./]*)$/.test(p) && cur.text.length > 200) {
          sections.push(cur);
          cur = { heading: p, text: "" };
        } else {
          cur.text += p + "\n";
        }
      }
      sections.push(cur);

      const made = chunkSections({ url: safeUrl, title, source: "document", idPrefix: safeUrl }, sections);
      if (made.length === 0) {
        report.documents.push({ url: safeUrl, status: "empty" });
        log(`doc EMPTY ${safeUrl} (scanned image PDF?)`);
        continue;
      }
      addChunks(made);
      indexedUrls.add(safeUrl);
      report.documents.push({ url: safeUrl, status: "ok", words: text.split(/\s+/).length });
      log(`doc ok ${safeUrl} → ${made.length} chunks`);
    } catch (err) {
      report.documents.push({ url: safeUrl, status: "failed", error: (err as Error).message });
      log(`doc FAILED ${safeUrl} — ${(err as Error).message}`);
    }
  }
}

// ---------------------------------------------------------------------------
async function main() {
  const prev = readPrev();
  const browser = await chromium.launch();
  let discoveredFiles = new Set<string>();
  try {
    discoveredFiles = await crawlPages(browser);
  } finally {
    await browser.close();
  }

  const apiDownloads = await crawlApi();

  // Merge every document we know of; API titles win over file names.
  const files = new Map<string, string>();
  const localDir = path.resolve("client", "public", "documents");
  if (fs.existsSync(localDir)) {
    for (const name of fs.readdirSync(localDir)) {
      const url = `${SITE}/documents/${name}`;
      if (fileKind(url)) files.set(url, prettyName(url));
    }
  }
  for (const url of discoveredFiles) if (!files.has(url)) files.set(url, prettyName(url));
  for (const d of apiDownloads) if (fileKind(d.url)) files.set(d.url, d.title || prettyName(d.url));
  await crawlDocuments(files);

  // Health check before replacing the live index.
  const hosts: Record<string, number> = {};
  const urls = new Set(chunks.map((c) => c.url));
  urls.forEach((u) => {
    const h = hostOf(u);
    hosts[h] = (hosts[h] ?? 0) + 1;
  });
  const problem = checkIndexHealth(prev, { pages: urls.size, hosts });
  report.finishedAt = new Date().toISOString();

  fs.mkdirSync(path.dirname(outFile), { recursive: true });
  if (problem) return abort(problem);

  const index: ChatIndexFile = { version: 1, builtAt: report.finishedAt, pages: urls.size, chunks };
  const tmpFile = `${outFile}.tmp`;
  fs.writeFileSync(tmpFile, JSON.stringify(index));

  // Golden questions: the new index must still answer them about as well as the best one so far.
  const baselineFile = path.join(path.dirname(outFile), "chat-golden-baseline.json");
  let baseline: number | null = null;
  try {
    baseline = JSON.parse(fs.readFileSync(baselineFile, "utf-8")).rate as number;
  } catch {
    /* first run */
  }
  try {
    const results = evaluateGolden(createSearchService(() => tmpFile), loadGoldenCases());
    const sum = summarizeGolden(results);
    report.golden = { ...sum, failures: results.filter((r) => !r.pass).map((r) => ({ q: r.q, reason: r.reason })) };
    log(`golden questions: ${sum.passed}/${sum.total} (${(sum.rate * 100).toFixed(0)}%)`);
    const regression = goldenRegression(baseline, sum.rate);
    if (regression) {
      fs.rmSync(tmpFile, { force: true });
      return abort(`${regression}. Failing: ${report.golden.failures.slice(0, 8).map((f) => f.q).join("; ")}`);
    }
    fs.writeFileSync(baselineFile, JSON.stringify({ rate: Math.max(baseline ?? 0, sum.rate), total: sum.total, at: report.finishedAt }));
  } catch (err) {
    report.warnings.push(`golden questions could not run: ${(err as Error).message}`);
  }

  collectWarnings(urls.size);
  fs.renameSync(tmpFile, outFile);
  fs.writeFileSync(reportFile, JSON.stringify(report, null, 2));

  const failed = report.pages.filter((p) => p.status !== "ok").length + report.documents.filter((p) => p.status !== "ok").length;
  log(`done: ${urls.size} URLs, ${chunks.length} chunks, ${failed} failed/empty → ${outFile}`);
  log(`report: ${reportFile}`);

  if (report.warnings.length > 0) {
    console.warn(`[crawl] ${report.warnings.length} warning(s):\n - ${report.warnings.join("\n - ")}`);
    await sendAlertEmail(
      "Crawl finished with warnings",
      `The index was updated (${urls.size} URLs, ${chunks.length} chunks) but needs attention:\n\n - ${report.warnings.join("\n - ")}\n\nFull details: ${reportFile}`,
    );
  }
}

/** Keep the old index, record why, and tell a human. */
async function abort(reason: string): Promise<never> {
  report.aborted = reason;
  report.finishedAt = report.finishedAt || new Date().toISOString();
  fs.mkdirSync(path.dirname(outFile), { recursive: true });
  fs.writeFileSync(reportFile, JSON.stringify(report, null, 2));
  console.error(`[crawl] ABORTED, existing index kept: ${reason}`);
  await sendAlertEmail("Nightly crawl aborted — old index kept", `${reason}\n\nThe chatbot keeps answering from the previous index. Details: ${reportFile}`);
  process.exit(2);
}

/** Things that did not stop the crawl but probably mean something changed on a site or the portal API. */
function collectWarnings(totalUrls: number) {
  const pageFails = report.pages.filter((p) => p.status === "failed").length;
  if (report.pages.length && pageFails / report.pages.length > 0.2) {
    report.warnings.push(`${pageFails} of ${report.pages.length} pages failed to load`);
  }
  for (const [feed, value] of Object.entries(report.apiFeeds)) {
    if (typeof value === "string") report.warnings.push(`portal API feed "${feed}" ${value}`);
    else if (feed.endsWith("_missing_date") && value > 0) report.warnings.push(`${value} ${feed.replace("_missing_date", "")} records have no recognisable date (check field names in shared/crawlLib.ts)`);
  }
  const docFails = report.documents.filter((d) => d.status !== "ok").length;
  if (report.documents.length && docFails / report.documents.length > 0.3) {
    report.warnings.push(`${docFails} of ${report.documents.length} documents could not be read (scanned PDFs?)`);
  }
  if (report.golden && report.golden.rate < 0.6) {
    report.warnings.push(`only ${report.golden.passed}/${report.golden.total} golden questions pass`);
  }
  if (totalUrls < 20) report.warnings.push(`only ${totalUrls} URLs indexed`);
}

function readPrev() {
  try {
    const prev = JSON.parse(fs.readFileSync(outFile, "utf-8")) as ChatIndexFile;
    const hosts: Record<string, number> = {};
    new Set(prev.chunks.map((c) => c.url)).forEach((u) => {
      const h = hostOf(u);
      hosts[h] = (hosts[h] ?? 0) + 1;
    });
    return { pages: prev.pages, hosts };
  } catch {
    return null;
  }
}

main().catch(async (err) => {
  console.error("[crawl] fatal:", err);
  await sendAlertEmail("Nightly crawl crashed", `${(err as Error)?.stack || err}\n\nThe previous index (if any) is still being served.`);
  process.exit(1);
});
