import fs from "fs";
import path from "path";

export type ChatOutcome = "answer" | "list" | "related" | "none" | "fallback";

export interface ChatLogger {
  /** One line per question the search handled (what was found, never who asked). */
  logQuery(query: string, outcome: ChatOutcome, url?: string): void;
  /** 👍 / 👎 from the chat window. */
  logFeedback(entry: { query: string; rating: "up" | "down"; outcome: ChatOutcome; url?: string }): void;
  /** The visitor tapped Email / WhatsApp / Call to reach a person. */
  logHandoff(entry: { kind: HandoffKind; reason: HandoffReason; query?: string }): void;
}

export type HandoffKind = "email" | "whatsapp" | "phone";
/** Why a person was offered: no answer found, a 👎, or the visitor asked for one. */
export type HandoffReason = "no_answer" | "thumbs_down" | "requested";
export const HANDOFF_KINDS: HandoffKind[] = ["email", "whatsapp", "phone"];
export const HANDOFF_REASONS: HandoffReason[] = ["no_answer", "thumbs_down", "requested"];

const MAX_LOG_BYTES = 5 * 1024 * 1024;

/** Questions can contain personal details people type by mistake: strip the obvious ones. */
export function sanitizeQuery(q: string): string {
  return q
    .replace(/[^\s@]+@[^\s@]+\.[^\s@]+/g, "[email]")
    .replace(/\+?\d[\d\s().-]{6,}\d/g, "[number]")
    .replace(/\s+/g, " ")
    .trim()
    .slice(0, 200);
}

export function logDir(): string {
  if (process.env.CHAT_LOG_DIR) return process.env.CHAT_LOG_DIR;
  return process.env.CHAT_INDEX_PATH
    ? path.dirname(process.env.CHAT_INDEX_PATH)
    : process.env.NODE_ENV === "production"
      ? "/home/zmc/app/data"
      : path.resolve(process.cwd(), "data");
}

/**
 * Appends JSON lines to chat-queries.jsonl / chat-feedback.jsonl. No IP address,
 * user agent or session id is stored. Files rotate at 5 MB (one old copy kept).
 */
export function createChatLogger(dir: () => string = logDir): ChatLogger {
  function append(file: string, record: Record<string, unknown>) {
    try {
      const folder = dir();
      fs.mkdirSync(folder, { recursive: true });
      const target = path.join(folder, file);
      try {
        if (fs.statSync(target).size > MAX_LOG_BYTES) fs.renameSync(target, `${target}.1`);
      } catch {
        /* file does not exist yet */
      }
      fs.appendFile(target, JSON.stringify({ ts: new Date().toISOString(), ...record }) + "\n", () => undefined);
    } catch {
      /* logging must never break the chat */
    }
  }
  return {
    logQuery(query, outcome, url) {
      append("chat-queries.jsonl", { q: sanitizeQuery(query), outcome, ...(url ? { url } : {}) });
    },
    logFeedback(e) {
      append("chat-feedback.jsonl", { q: sanitizeQuery(e.query), rating: e.rating, outcome: e.outcome, ...(e.url ? { url: e.url.slice(0, 300) } : {}) });
    },
    logHandoff(e) {
      append("chat-handoffs.jsonl", { kind: e.kind, reason: e.reason, ...(e.query ? { q: sanitizeQuery(e.query) } : {}) });
    },
  };
}

export const noopChatLogger: ChatLogger = { logQuery() {}, logFeedback() {}, logHandoff() {} };
