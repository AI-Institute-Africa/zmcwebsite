// Shape of data/chat-index.json — written by script/crawl.ts, read by
// server/search.ts. Keep it free of runtime imports (used by both sides).
export type ChatSource = "website" | "hub" | "document";

/** Kind of portal record a chunk came from (absent for ordinary pages/documents). */
export type ChatRecordType = "press_release" | "notice" | "event" | "vacancy" | "tender";

export interface ChatChunk {
  id: string;
  /** Where the user should be sent: page URL, or the file URL for documents. */
  url: string;
  title: string;
  section: string;
  source: ChatSource;
  lang: string;
  text: string;
  /** Record details (portal API items only). Dates are ISO strings. */
  type?: ChatRecordType;
  date?: string;
  closes?: string;
  summary?: string;
}

export interface ChatIndexFile {
  version: 1;
  builtAt: string;
  pages: number;
  chunks: ChatChunk[];
}

/** open/closed for tenders and vacancies, upcoming/past for events. */
export type ChatStatus = "open" | "closed" | "upcoming" | "past";

export interface ChatLinkResult {
  title: string;
  url: string;
  source: ChatSource;
  type?: ChatRecordType;
  date?: string;
  closes?: string;
  status?: ChatStatus;
  summary?: string;
}

/** "Latest press releases", "open tenders"… answered from the newest records. */
export interface ChatList {
  type: ChatRecordType | "press";
  /** Plural, lower-case name for sentences: "press releases". */
  label: string;
  items: ChatLinkResult[];
  /** The website page that lists them all. */
  listUrl: string;
  /** True when nothing currently qualifies (e.g. no open tenders). */
  none?: boolean;
  /** Records omitted because their open/closed status could not be verified. */
  unverifiedCount?: number;
}

export interface ChatSearchResponse {
  confident: boolean;
  answer: (ChatLinkResult & { text: string }) | null;
  related: ChatLinkResult[];
  list?: ChatList;
}
