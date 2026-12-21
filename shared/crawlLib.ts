// Pure helpers for script/crawl.ts (kept separate so they can be unit-tested
// without Playwright or network access).
import { ALLOWED_HOSTS, isAllowedHost } from "./routes";
import type { ChatChunk, ChatRecordType, ChatSource } from "./chatIndex";

export interface Section {
  heading: string;
  text: string;
}

const MAX_WORDS = 220;
const MIN_WORDS = 8;

/** Split headed sections into ~150–220 word chunks, keeping the heading on each. */
export function chunkSections(
  base: { url: string; title: string; source: ChatSource; lang?: string; idPrefix: string; meta?: RecordMeta },
  sections: Section[],
  maxChunks = 400,
): ChatChunk[] {
  const out: ChatChunk[] = [];
  for (const section of sections) {
    const words = section.text.replace(/\s+/g, " ").trim().split(" ").filter(Boolean);
    if (words.length < MIN_WORDS && !section.heading) continue;
    if (words.length === 0) continue;
    for (let i = 0; i < words.length; i += MAX_WORDS) {
      const slice = words.slice(i, i + MAX_WORDS);
      // Don't leave a tiny orphan tail: merge it into the previous chunk.
      if (slice.length < MIN_WORDS && out.length && i > 0) {
        out[out.length - 1].text += " " + slice.join(" ");
        continue;
      }
      out.push({
        id: `${base.idPrefix}#${out.length}`,
        url: base.url,
        title: base.title,
        section: section.heading,
        source: base.source,
        lang: base.lang ?? "en",
        text: slice.join(" "),
        ...(base.meta ?? {}),
      });
      if (out.length >= maxChunks) return out;
    }
  }
  return out;
}

/** Strip HTML tags/entities from CMS fields. */
export function stripHtml(html: string): string {
  return html
    .replace(/<(script|style)[\s\S]*?<\/\1>/gi, " ")
    .replace(/<\/(p|div|li|h\d|tr|br)>|<br\s*\/?>/gi, "\n")
    .replace(/<[^>]+>/g, " ")
    .replace(/&nbsp;/g, " ")
    .replace(/&amp;/g, "&")
    .replace(/&lt;/g, "<")
    .replace(/&gt;/g, ">")
    .replace(/&quot;/g, '"')
    .replace(/&#0?39;/g, "'")
    .replace(/[ \t]+/g, " ")
    .replace(/\n\s*\n+/g, "\n")
    .trim();
}

/**
 * Resolve a link found on a page. Returns an absolute URL (no hash/query) only
 * when it stays on an allowed host; null for anything else.
 */
export function normalizeAllowedUrl(href: string, base: string): string | null {
  let u: URL;
  try {
    u = new URL(href, base);
  } catch {
    return null;
  }
  if (u.protocol !== "https:" && u.protocol !== "http:") return null;
  if (!isAllowedHost(u.hostname)) return null;
  u.hash = "";
  u.search = "";
  u.protocol = "https:";
  if (u.hostname === "www.zmc.org.zw") u.hostname = "zmc.org.zw";
  const path = u.pathname.length > 1 ? u.pathname.replace(/\/+$/, "") : u.pathname;
  return `${u.origin}${path}`;
}

const ALLOWED_DOCUMENT_HOSTS = [...ALLOWED_HOSTS, "portal.zmc.org.zw"];

/** Resolve a document URL only when it is a supported file on an approved site. */
export function normalizeAllowedDocumentUrl(href: string, base: string): string | null {
  let u: URL;
  try {
    u = new URL(href, base);
  } catch {
    return null;
  }
  if (
    (u.protocol !== "https:" && u.protocol !== "http:") ||
    u.username ||
    u.password ||
    u.port ||
    !(ALLOWED_DOCUMENT_HOSTS as readonly string[]).includes(u.hostname) ||
    !fileKind(u.pathname)
  ) {
    return null;
  }
  u.protocol = "https:";
  u.search = "";
  u.hash = "";
  if (u.hostname === "www.zmc.org.zw") u.hostname = "zmc.org.zw";
  return u.href;
}

export function fileKind(url: string): "pdf" | "doc" | "docx" | null {
  const m = /\.(pdf|docx?)(?:$|\?)/i.exec(url);
  return m ? (m[1].toLowerCase() as "pdf" | "doc" | "docx") : null;
}

const SKIP_HUB_PATHS = /\/(login|logout|signin|sign-in|signup|sign-up|register|forgot|reset|admin|api)(\/|$)/i;
export function shouldSkipHubPath(url: string): boolean {
  try {
    return SKIP_HUB_PATHS.test(new URL(url).pathname);
  } catch {
    return true;
  }
}

/** Website URL a portal API record should open. */
export function recordUrl(kind: string, id: string | number | undefined): string {
  const origin = "https://zmc.org.zw";
  switch (kind) {
    case "news":
      return id != null ? `${origin}/press-releases/${id}` : `${origin}/press-releases`;
    case "notices":
      return id != null ? `${origin}/notices/${id}` : `${origin}/press-releases`;
    case "events":
      return id != null ? `${origin}/events/${id}` : `${origin}/events`;
    case "vacancies":
      return id != null ? `${origin}/vacancies/${id}` : `${origin}/vacancies`;
    case "tenders":
      return id != null ? `${origin}/tenders/${id}` : `${origin}/tenders`;
    case "magazine":
      return `${origin}/magazine`;
    case "offices":
      return `${origin}/contact`;
    case "commissioners":
      return `${origin}/commissioners`;
    case "secretariat":
      return `${origin}/secretariat`;
    default:
      return origin;
  }
}

const SKIP_KEYS = /(^id$|_id$|image|photo|thumb|url|path|slug|token|password|_at$|^created|^updated|^featured$|display_order|^size|^format$)/i;

/** Flatten an API record into readable "label: value" text. */
export function recordToText(rec: Record<string, unknown>): string {
  const lines: string[] = [];
  for (const [k, v] of Object.entries(rec)) {
    if (SKIP_KEYS.test(k)) continue;
    if (typeof v === "string" && v.trim()) {
      const text = /<[a-z][\s\S]*>/i.test(v) ? stripHtml(v) : v.trim();
      if (text) lines.push(k === "title" || k === "name" ? text : `${k.replace(/_/g, " ")}: ${text}`);
    } else if (typeof v === "number" && Number.isFinite(v)) {
      lines.push(`${k.replace(/_/g, " ")}: ${v}`);
    }
  }
  return lines.join("\n");
}

/** Pull the list of records out of the various portal response shapes. */
export function extractRecords(payload: any): Record<string, unknown>[] {
  if (Array.isArray(payload)) return payload.filter((x) => x && typeof x === "object");
  if (payload && Array.isArray(payload.data)) return extractRecords(payload.data);
  if (payload && typeof payload === "object") {
    const arrays = Object.values(payload).filter(Array.isArray) as unknown[][];
    if (arrays.length) return arrays.flatMap((a) => extractRecords(a));
    return [payload];
  }
  return [];
}

export interface IndexSummary {
  pages: number;
  hosts: Record<string, number>;
}

/** Refuse to replace a good index with a clearly broken crawl. */
export function checkIndexHealth(prev: IndexSummary | null, next: IndexSummary): string | null {
  if (next.pages === 0) return "crawl produced 0 pages";
  if (!prev) return null;
  if (next.pages < prev.pages * 0.5) return `page count fell from ${prev.pages} to ${next.pages} (>50%)`;
  for (const [host, count] of Object.entries(prev.hosts)) {
    if (count > 0 && !next.hosts[host]) return `no pages indexed from ${host} (previously ${count})`;
  }
  return null;
}

// ---------------------------------------------------------------------------
// Portal records: type, dates and a short summary for record-aware answers
// ---------------------------------------------------------------------------
export interface RecordMeta {
  type?: ChatRecordType;
  date?: string;
  closes?: string;
  summary?: string;
}

const RECORD_TYPES: Record<string, ChatRecordType> = {
  news: "press_release",
  notices: "notice",
  events: "event",
  vacancies: "vacancy",
  tenders: "tender",
};

const DATE_KEYS = ["published_at", "publish_date", "published", "date", "posted_at", "start_date", "event_date", "starts_at", "created_at"];
const CLOSE_KEYS = ["closing_date", "closes_at", "closing", "deadline", "application_deadline", "expiry_date", "expires_at", "end_date"];
const BODY_KEYS = ["excerpt", "summary", "description", "content", "body", "details"];

function toIso(v: unknown): string | undefined {
  if (typeof v !== "string" || !v.trim()) return undefined;
  const t = Date.parse(v);
  return Number.isNaN(t) ? undefined : new Date(t).toISOString();
}

/** First `n` sentences of `text`, at most `max` characters. */
export function firstSentences(text: string, n = 2, max = 320): string {
  const flat = text.replace(/\s+/g, " ").trim();
  if (!flat) return "";
  const sentences = flat.split(/(?<=[.!?])\s+/).slice(0, n).join(" ");
  return sentences.length > max ? `${sentences.slice(0, max - 1).trimEnd()}…` : sentences;
}

/** Details the chatbot needs to answer about a portal record. Unknown fields are simply omitted. */
export function recordMeta(kind: string, rec: Record<string, unknown>): RecordMeta {
  const type = RECORD_TYPES[kind];
  if (!type) return {};
  const meta: RecordMeta = { type };
  for (const k of DATE_KEYS) {
    const d = toIso(rec[k]);
    if (d) {
      meta.date = d;
      break;
    }
  }
  if (type === "tender" || type === "vacancy") {
    for (const k of CLOSE_KEYS) {
      const d = toIso(rec[k]);
      if (d) {
        meta.closes = d;
        break;
      }
    }
  }
  for (const k of BODY_KEYS) {
    const v = rec[k];
    if (typeof v === "string" && v.trim()) {
      const plain = /<[a-z][\s\S]*>/i.test(v) ? stripHtml(v) : v;
      const summary = firstSentences(plain);
      if (summary.length >= 20) {
        meta.summary = summary;
        break;
      }
    }
  }
  return meta;
}
