import type { ChatLinkResult, ChatList, ChatRecordType, ChatSearchResponse } from "@shared/chatIndex";
import { linkLabel } from "../../lib/chatLinks";
import { MAIN_MENU } from "./intents";
import type { ChatCard, ChatLink, Message } from "./types";

const TYPE_LABEL: Record<ChatRecordType, string> = {
  press_release: "Press release",
  notice: "Notice",
  event: "Event",
  vacancy: "Vacancy",
  tender: "Tender",
};

const OPEN_LABEL: Record<ChatRecordType, string> = {
  press_release: "Read full release",
  notice: "Read notice",
  event: "View event",
  vacancy: "View vacancy",
  tender: "View tender",
};

export function formatDate(iso?: string): string {
  if (!iso) return "";
  const t = Date.parse(iso);
  if (Number.isNaN(t)) return "";
  return new Date(t).toLocaleDateString("en-GB", { day: "numeric", month: "short", year: "numeric", timeZone: "UTC" });
}

/** "Tender · Closes 15 Jan 2027 · Open" / "Press release · 12 Dec 2026". Empty for ordinary pages. */
export function metaLine(r: ChatLinkResult): string {
  if (!r.type) return "";
  const parts: string[] = [TYPE_LABEL[r.type]];
  if (r.type === "tender" || r.type === "vacancy") {
    if (r.closes) parts.push(r.status === "closed" ? `Closed ${formatDate(r.closes)}` : `Closes ${formatDate(r.closes)}`);
    if (r.status === "open") parts.push("Open");
  } else {
    if (r.date) parts.push(formatDate(r.date));
    if (r.status === "past") parts.push("Past");
  }
  return parts.join(" · ");
}

export function openLabel(r: ChatLinkResult): string {
  if (r.type) return OPEN_LABEL[r.type];
  if (r.source === "hub") return "Open in Training Hub";
  if (r.source === "document") return "Open document";
  return "Open page";
}

function relatedLinks(related: ChatLinkResult[], max: number): ChatLink[] {
  return related.slice(0, max).map((r) => ({ label: linkLabel(r.title, r.source), url: r.url }));
}

/** One confident answer, shown as a card: what/when line, title, the text, and a button label that fits the record type. */
export function answerMessage(answer: NonNullable<ChatSearchResponse["answer"]>, related: ChatLinkResult[]): Message {
  return {
    type: "bot",
    content: "Here's what I found:",
    cards: [{ title: answer.title, meta: metaLine(answer), summary: answer.text, url: answer.url, cta: openLabel(answer) }],
    links: relatedLinks(related, 2),
    actions: [MAIN_MENU],
  };
}

function toCard(r: ChatLinkResult): ChatCard {
  return { title: r.title, meta: metaLine(r), summary: r.summary, url: r.url };
}

/** "Latest press releases", "open tenders": the newest records as cards plus a "view all" button. */
export function listMessage(list: ChatList): Message {
  const viewAll: ChatLink = { label: `View all ${list.label}`, url: list.listUrl, primary: list.items.length === 0 };
  if (list.items.length === 0) {
    const what = list.type === "tender" || list.type === "vacancy" ? `open ${list.label}` : list.label;
    const content = list.unverifiedCount
      ? `I couldn't confirm whether there are ${what} because some listings have no closing date. Please check the page for current status.`
      : `There are no ${what} right now. You can check the page for updates.`;
    return { type: "bot", content, links: [viewAll], actions: [MAIN_MENU] };
  }
  const upcoming = list.type === "event" && list.items[0].status === "upcoming";
  const heading =
    list.type === "tender" || list.type === "vacancy"
      ? `Here are the open ${list.label}:`
      : upcoming
        ? "Here are the upcoming events:"
        : `Here are the latest ${list.label}:`;
  const content = list.unverifiedCount
    ? `${heading}\n\nSome listings have no closing date, so I couldn't confirm whether they're open.`
    : heading;
  return { type: "bot", content, cards: list.items.slice(0, 3).map(toCard), links: [viewAll], actions: [MAIN_MENU] };
}

/** Related pages when there is no exact answer. */
export function relatedMessage(related: ChatLinkResult[]): Message {
  return {
    type: "bot",
    content: "I couldn't find an exact answer, but these may help:",
    cards: related.slice(0, 3).map(toCard),
    actions: [MAIN_MENU],
  };
}
