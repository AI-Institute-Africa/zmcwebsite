import fs from "fs";
import path from "path";
import MiniSearch from "minisearch";
import type {
  ChatChunk,
  ChatIndexFile,
  ChatLinkResult,
  ChatList,
  ChatRecordType,
  ChatSearchResponse,
  ChatStatus,
} from "@shared/chatIndex";

const STOP_WORDS = new Set(
  (
    "a an and are as at be by can could do does for from has have how i if in is it its me my of on or our " +
    "please should so tell that the their there this to us was we what when where which who why will with would you your about " +
    "need want know get give show find much many any did"
  ).split(" "),
);

/** Extra search terms added when the question mentions an everyday phrase. */
const SYNONYMS: [RegExp, string][] = [
  [/press card|journalist card|accreditat|reporter/i, "accreditation"],
  [/media house|media organi[sz]ation|newspaper|radio station|tv station|register/i, "registration"],
  [/how much|cost|price|pay|payment|charge|fee/i, "fees fee"],
  [/job|career|hiring|recruit|work for/i, "vacancies vacancy"],
  [/tender|procure|bid|quotation/i, "tenders tender"],
  [/course|learn|workshop|skills|capacity|e-?learning/i, "training"],
  [/complain|grievance|report a|defam/i, "complaints complaint"],
  [/appeal|access to information/i, "appeals appeal information"],
  [/commissioner|board member/i, "commissioners commission"],
  [/staff|secretariat|director|manager/i, "secretariat"],
  [/form|download|document|pdf|act\b|regulation|statutory|\bsi\b/i, "downloads document"],
  [/news|press release|announcement|notice/i, "press releases notices"],
  [/event|conference|summit|meeting/i, "events"],
  [/phone|call|email|address|location|office/i, "contact"],
  [/\bfoia\b/i, "freedom information"],
  [/\bzmc\b/i, "zimbabwe media commission"],
];

export function foldTerm(term: string): string {
  return term.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
}

function processTerm(term: string): string | null {
  const t = foldTerm(term);
  if (t.length < 2 || STOP_WORDS.has(t)) return null;
  return t;
}

export function expandQuery(query: string): string {
  const extras = SYNONYMS.filter(([re]) => re.test(query)).map(([, add]) => add);
  return [query, ...extras].join(" ");
}

/** "register" ~ "registration": same word start, or one is a prefix of the other. */
function sameStem(a: string, b: string): boolean {
  if (a === b) return true;
  if (a.startsWith(b) || b.startsWith(a)) return Math.min(a.length, b.length) >= 3;
  let i = 0;
  while (i < a.length && i < b.length && a[i] === b[i]) i++;
  return i >= 5;
}

function tokens(query: string): string[] {
  return Array.from(new Set(query.split(/[^\p{L}\p{N}]+/u).map(processTerm).filter((t): t is string => !!t)));
}

/** Pick the most relevant 1–3 sentences of a chunk for the chat bubble. */
export function bestSnippet(text: string, queryTokens: string[], maxLen = 420): string {
  const sentences = text
    .replace(/\s+/g, " ")
    .split(/(?<=[.!?])\s+|\s+[•·]\s+/)
    .map((s) => s.trim())
    .filter(Boolean);
  if (sentences.length === 0) return "";
  let bestIdx = 0;
  let bestScore = -1;
  sentences.forEach((s, i) => {
    const folded = foldTerm(s);
    const score = queryTokens.reduce((n, t) => n + (folded.includes(t) ? 1 : 0), 0);
    if (score > bestScore) {
      bestScore = score;
      bestIdx = i;
    }
  });
  let out = sentences[bestIdx];
  for (let j = bestIdx + 1; j < sentences.length && out.length < maxLen * 0.6; j++) {
    out += " " + sentences[j];
  }
  return out.length > maxLen ? out.slice(0, maxLen - 1).trimEnd() + "…" : out;
}

// ---------------------------------------------------------------------------
// Intent: which kind of record is the visitor asking about, and do they want a list?
// ---------------------------------------------------------------------------
export interface TypeRule {
  key: ChatList["type"];
  types: ChatRecordType[];
  re: RegExp;
  label: string;
  listUrl: string;
}

// Order matters: the first rule that matches wins.
const TYPE_RULES: TypeRule[] = [
  { key: "tender", types: ["tender"], re: /\b(tenders?|procurement|bids?|rfqs?|eoi)\b/gi, label: "tenders", listUrl: "https://zmc.org.zw/tenders" },
  { key: "vacancy", types: ["vacancy"], re: /\b(vacanc(?:y|ies)|jobs?|careers?|hiring|recruitment|positions?)\b/gi, label: "vacancies", listUrl: "https://zmc.org.zw/vacancies" },
  { key: "event", types: ["event"], re: /\b(events?|conferences?|workshops?|summits?|webinars?)\b/gi, label: "events", listUrl: "https://zmc.org.zw/events" },
  { key: "notice", types: ["notice"], re: /\b(notices?)\b/gi, label: "notices", listUrl: "https://zmc.org.zw/press-releases" },
  {
    key: "press",
    types: ["press_release", "notice"],
    re: /\b(press releases?|media releases?|news|announcements?|statements?)\b/gi,
    label: "press releases",
    listUrl: "https://zmc.org.zw/press-releases",
  },
];

/** The visitor is after a file: a form, an Act, a regulation, a statutory instrument. */
const DOCUMENT_INTENT = /\b(form|pdf|act|regulations?|statutory|si\s*\d+|s\.i\.|charter|organogram)\b/i;

/** The organisation's full name is on every page, so it says nothing about which page is wanted. */
const BRAND_PHRASE = /zimbabwe media commission|\bcommission\b/gi;

/** First path segment of a URL ("https://zmc.org.zw/secretariat" -> "secretariat"). */
function pageSegment(url: string): string {
  return url.replace(/^https?:\/\/[^/]+/, "").split("/")[1]?.toLowerCase() ?? "";
}

const LIST_WORDS = /\b(latest|recent|newest|new|last|current|currently|upcoming|open|available|any|all|list|show|most recent)\b/gi;

/** Words that don't make a question about a specific subject ("any jobs at the commission?"). */
const FILLER = new Set(["zmc", "commission", "zimbabwe", "media", "here", "now", "today", "currently", "available"]);

export interface Intent {
  rule: TypeRule | null;
  /** The question without the record-type and "latest/open…" words. */
  contentQuery: string;
  /** Asked for a list: "latest press releases", "any jobs?" (needs a type and no other subject). */
  wantsList: boolean;
}

export function detectIntent(query: string): Intent {
  const rule = TYPE_RULES.find((r) => new RegExp(r.re.source, "i").test(query)) ?? null;
  if (!rule) return { rule: null, contentQuery: query, wantsList: false };
  const contentQuery = query.replace(new RegExp(rule.re.source, "gi"), " ").replace(LIST_WORDS, " ");
  const subject = tokens(contentQuery).filter((t) => !FILLER.has(t));
  return { rule, contentQuery, wantsList: subject.length === 0 };
}

export function recordStatus(chunk: Pick<ChatChunk, "type" | "date" | "closes">, now = new Date()): ChatStatus | undefined {
  const time = (iso?: string) => (iso ? Date.parse(iso) : NaN);
  const startOfToday = new Date(now.getFullYear(), now.getMonth(), now.getDate()).getTime();
  if (chunk.type === "tender" || chunk.type === "vacancy") {
    const closes = time(chunk.closes);
    if (Number.isNaN(closes)) return undefined;
    return closes < startOfToday ? "closed" : "open";
  }
  if (chunk.type === "event") {
    const d = time(chunk.date);
    if (Number.isNaN(d)) return undefined;
    return d < startOfToday ? "past" : "upcoming";
  }
  return undefined;
}

export function toResult(c: Pick<ChatChunk, "title" | "url" | "source" | "type" | "date" | "closes" | "summary">): ChatLinkResult {
  const out: ChatLinkResult = { title: String(c.title), url: String(c.url), source: c.source };
  if (c.type) {
    out.type = c.type;
    if (c.date) out.date = c.date;
    if (c.closes) out.closes = c.closes;
    if (c.summary) out.summary = c.summary;
    const status = recordStatus(c);
    if (status) out.status = status;
  }
  return out;
}

/** Newest records of the asked-for type; open ones only for tenders/vacancies, upcoming first for events. */
export function buildList(rule: TypeRule, records: ChatChunk[], max = 3, now = new Date()): ChatList | null {
  let ofType = records.filter((r) => rule.types.includes(r.type as ChatRecordType));
  if (ofType.length === 0 && rule.key === "notice") {
    // The website lists notices with the press releases; with no notices yet, show those.
    const press = TYPE_RULES.find((r) => r.key === "press")!;
    return buildList(press, records, max, now);
  }
  if (ofType.length === 0) {
    // A record-aware index with none of this type means there really are none right now
    // ("no open tenders"); an index without record data cannot tell, so use normal search.
    return records.length > 0 ? { type: rule.key, label: rule.label, listUrl: rule.listUrl, items: [], none: true } : null;
  }
  const t = (iso?: string) => (iso ? Date.parse(iso) || 0 : 0);
  let pool = ofType;
  let unverifiedCount = 0;
  if (rule.key === "tender" || rule.key === "vacancy") {
    pool = ofType.filter((r) => recordStatus(r, now) === "open");
    unverifiedCount = ofType.filter((r) => recordStatus(r, now) === undefined).length;
    pool.sort((a, b) => t(b.date) - t(a.date));
  } else if (rule.key === "event") {
    const upcoming = ofType.filter((r) => recordStatus(r, now) !== "past").sort((a, b) => t(a.date) - t(b.date));
    pool = upcoming.length ? upcoming : [...ofType].sort((a, b) => t(b.date) - t(a.date));
  } else {
    pool = [...ofType].sort((a, b) => t(b.date) - t(a.date));
  }
  return {
    type: rule.key,
    label: rule.label,
    listUrl: rule.listUrl,
    items: pool.slice(0, max).map(toResult),
    ...(pool.length === 0 ? { none: true } : {}),
    ...(unverifiedCount > 0 ? { unverifiedCount } : {}),
  };
}

export interface SearchService {
  search(query: string): ChatSearchResponse | null;
  status(): { pages: number; chunks: number; builtAt: string } | null;
}

export function defaultIndexPath(): string {
  if (process.env.CHAT_INDEX_PATH) return process.env.CHAT_INDEX_PATH;
  return process.env.NODE_ENV === "production"
    ? "/home/zmc/app/data/chat-index.json"
    : path.resolve(process.cwd(), "data", "chat-index.json");
}

/**
 * Loads the crawler's index lazily and reloads it whenever the file changes,
 * so a nightly crawl goes live without restarting the web app.
 * `search()` / `status()` return null when no index exists yet.
 */
export function createSearchService(indexPath: () => string = defaultIndexPath): SearchService {
  let loadedMtime = 0;
  let loadedPath = "";
  let engine: MiniSearch<ChatChunk> | null = null;
  let meta: { pages: number; chunks: number; builtAt: string } | null = null;
  let records: ChatChunk[] = [];

  function ensureLoaded(): boolean {
    const file = indexPath();
    let mtime: number;
    try {
      mtime = fs.statSync(file).mtimeMs;
    } catch {
      return engine !== null && file === loadedPath; // keep serving the last good index
    }
    if (engine && mtime === loadedMtime && file === loadedPath) return true;
    try {
      const parsed = JSON.parse(fs.readFileSync(file, "utf-8")) as ChatIndexFile;
      if (!Array.isArray(parsed.chunks)) throw new Error("bad index");
      const mini = new MiniSearch<ChatChunk>({
        fields: ["title", "section", "text"],
        storeFields: ["url", "title", "section", "source", "text", "type", "date", "closes", "summary"],
        processTerm,
        searchOptions: { processTerm },
      });
      mini.addAll(parsed.chunks);
      const byUrl = new Map<string, ChatChunk>();
      for (const c of parsed.chunks) if (c.type && !byUrl.has(c.url)) byUrl.set(c.url, c);
      records = Array.from(byUrl.values());
      engine = mini;
      loadedMtime = mtime;
      loadedPath = file;
      meta = { pages: parsed.pages, chunks: parsed.chunks.length, builtAt: parsed.builtAt };
      return true;
    } catch (err) {
      console.error("[chat] could not load index:", (err as Error).message);
      return engine !== null;
    }
  }

  return {
    status() {
      return ensureLoaded() ? meta : null;
    },
    search(query) {
      if (!ensureLoaded() || !engine) return null;
      const mini = engine;
      const intent = detectIntent(query);

      // "Latest press releases", "open tenders", "any jobs?" → newest matching records.
      if (intent.rule && intent.wantsList) {
        const list = buildList(intent.rule, records);
        if (list) return { confident: true, answer: null, related: [], list };
      }

      const run = (text: string, qTokens: string[], types?: ChatRecordType[]): ChatSearchResponse | null => {
        if (qTokens.length === 0) return null;
        const hits = mini.search(expandQuery(text), {
          boost: { title: 3, section: 2 },
          prefix: (term) => term.length >= 4,
          fuzzy: (term) => (term.length >= 6 ? 0.2 : false),
          combineWith: "OR",
          filter: types ? (r) => types.includes(r.type as ChatRecordType) : undefined,
          // "foia request form", "zmc act", "SI 229": the file itself beats a page that merely mentions it.
          boostDocument: (_id, _term, stored) => {
            let factor = 1;
            if (DOCUMENT_INTENT.test(text) && stored?.source === "document") factor *= 2;
            // "secretariat staff" -> the /secretariat page (but "about" is too common a word to count)
            const seg = pageSegment(String(stored?.url ?? ""));
            if (seg && qTokens.some((w) => w.length >= 4 && w !== "about" && (seg === w || seg === `${w}s` || `${seg}s` === w))) factor *= 1.8;
            return factor;
          },
        });

        // One result per URL (best chunk wins).
        const seen = new Set<string>();
        const unique = hits.filter((h) => (seen.has(h.url) ? false : (seen.add(h.url), true)));
        const top = unique[0];
        if (!top) return { confident: false, answer: null, related: [] };

        // Confident only when most of the user's own words were found in the winner.
        const matched = new Set(Object.keys(top.match).map(foldTerm));
        const covered = qTokens.filter((t) => Array.from(matched).some((m) => sameStem(t, m))).length;
        // A title that contains every word asked ("SI 10 of 2004") is a confident match whatever the score.
        const titleWords = tokens(String(top.title));
        const titleHasAll = qTokens.length >= 2 && qTokens.every((t) => titleWords.some((w) => sameStem(t, w)));
        const confident = (covered / qTokens.length >= 0.5 && top.score > 1) || titleHasAll;

        const toLink = (h: (typeof unique)[number]): ChatLinkResult => toResult(h as unknown as ChatChunk);
        const answerText = (h: (typeof unique)[number]) =>
          h.type && h.summary && h.type !== "tender" && h.type !== "vacancy" ? String(h.summary) : bestSnippet(String(h.text), qTokens);
        return {
          confident,
          answer: confident ? { ...toLink(top), text: answerText(top) } : null,
          related: unique.slice(confident ? 1 : 0, 3).map(toLink),
        };
      };

      // A record type was named with a subject ("press release about accreditation"):
      // look inside that type first.
      if (intent.rule) {
        const typed = run(intent.contentQuery, tokens(intent.contentQuery), intent.rule.types);
        if (typed?.confident) return typed;
      }

      // Score without the organisation's own name when something more specific is left.
      const stripped = query.replace(BRAND_PHRASE, " ");
      const subject = tokens(stripped);
      const useText = subject.length > 0 ? stripped : query;
      const all = subject.length > 0 ? subject : tokens(query);
      if (all.length === 0) return { confident: false, answer: null, related: [] };
      return run(useText, all);
    },
  };
}
