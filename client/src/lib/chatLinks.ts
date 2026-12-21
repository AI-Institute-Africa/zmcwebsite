import { isSpaRoute } from "@shared/routes";
import type { ChatSearchResponse, ChatSource } from "@shared/chatIndex";

export type LinkTarget = { kind: "internal"; page: string } | { kind: "external"; url: string };

const SITE_HOSTS = ["zmc.org.zw", "www.zmc.org.zw"];

/**
 * Decide how a link from the index should open: inside the SPA when it is a
 * known page of this website, otherwise in a new tab (Training Hub, files).
 */
export function urlToTarget(url: string): LinkTarget {
  try {
    const u = new URL(url);
    if (SITE_HOSTS.includes(u.hostname) && isSpaRoute(u.pathname)) {
      const page = u.pathname.replace(/^\/+|\/+$/g, "");
      return { kind: "internal", page: page || "home" };
    }
  } catch {
    /* fall through to external */
  }
  return { kind: "external", url };
}

export function sourceLabel(source: ChatSource): string {
  if (source === "hub") return "Training Hub";
  if (source === "document") return "Document";
  return "Page";
}

export function linkLabel(title: string, source: ChatSource, max = 38): string {
  const clean = title.replace(/\s+/g, " ").trim();
  const short = clean.length > max ? `${clean.slice(0, max - 1).trimEnd()}…` : clean;
  return source === "website" ? short : `${short} · ${sourceLabel(source)}`;
}

export class ChatSearchError extends Error {
  constructor(public status: number) {
    super(`chat search failed (${status})`);
  }
}

export async function searchChat(query: string, signal?: AbortSignal): Promise<ChatSearchResponse> {
  const res = await fetch(`/api/chat/search?q=${encodeURIComponent(query)}`, { signal });
  if (!res.ok) throw new ChatSearchError(res.status);
  return res.json();
}

/** Fire-and-forget: a failed rating must never disturb the conversation. */
export function sendFeedback(payload: { query: string; rating: "up" | "down"; outcome: string; url?: string }): void {
  try {
    void fetch("/api/chat/feedback", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
      keepalive: true,
    }).catch(() => undefined);
  } catch {
    /* ignore */
  }
}

/** Count a tap on Email / WhatsApp / Call (anonymous; never blocks the link). */
export function sendHandoff(payload: { kind: "email" | "whatsapp" | "phone"; reason: string; query?: string }): void {
  try {
    void fetch("/api/chat/handoff", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
      keepalive: true,
    }).catch(() => undefined);
  } catch {
    /* ignore */
  }
}
