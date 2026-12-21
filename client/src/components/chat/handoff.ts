import type { WebsiteSettings } from "../../lib/websiteSettings";
import { MAIN_MENU } from "./intents";
import type { ContactOption, HandoffReason, Message } from "./types";

const DAYS = ["sun", "mon", "tue", "wed", "thu", "fri", "sat"];

export interface OfficeHours {
  /** Days of the week (0 = Sunday) the office is open. */
  days: number[];
  /** Minutes after midnight. */
  open: number;
  close: number;
}

function to24h(h: string, m: string | undefined, ap: string | undefined): number {
  let hour = Number(h) % 12;
  if (/pm/i.test(ap ?? "") || (!ap && Number(h) < 8)) hour += 12;
  if (!ap && Number(h) >= 8) hour = Number(h);
  return hour * 60 + Number(m ?? 0);
}

/** Understands "Mon - Fri: 8:00 AM - 4:30 PM" (the format used in the portal's Contact settings). */
export function parseOfficeHours(text: string): OfficeHours | null {
  const m = /\b(mon|tue|wed|thu|fri|sat|sun)\w*\s*(?:-|–|to)\s*(mon|tue|wed|thu|fri|sat|sun)\w*\W+(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\s*(?:-|–|to)\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)?/i.exec(text);
  if (!m) return null;
  const from = DAYS.indexOf(m[1].toLowerCase());
  const to = DAYS.indexOf(m[2].toLowerCase());
  const days: number[] = [];
  for (let d = from; ; d = (d + 1) % 7) {
    days.push(d);
    if (d === to || days.length > 7) break;
  }
  const open = to24h(m[3], m[4], m[5]);
  const close = to24h(m[6], m[7], m[8] ?? "pm");
  return close > open ? { days, open, close } : null;
}

/** Is the office open right now in Harare (UTC+2, no daylight saving)? Public holidays are not known. */
export function isOfficeOpen(hours: OfficeHours, now: Date = new Date()): boolean {
  const parts = new Intl.DateTimeFormat("en-GB", { timeZone: "Africa/Harare", weekday: "short", hour: "2-digit", minute: "2-digit", hour12: false }).formatToParts(now);
  const get = (t: string) => parts.find((p) => p.type === t)?.value ?? "";
  const day = DAYS.indexOf(get("weekday").toLowerCase().slice(0, 3));
  const minutes = (Number(get("hour")) % 24) * 60 + Number(get("minute"));
  return hours.days.includes(day) && minutes >= hours.open && minutes < hours.close;
}

/** "0719 299 150" → "263719299150" (WhatsApp wants the international number without + or 0). */
export function whatsappNumber(hotline: string): string | null {
  const digits = hotline.replace(/\D/g, "");
  if (/^0\d{9}$/.test(digits)) return `263${digits.slice(1)}`;
  if (/^263\d{9}$/.test(digits)) return digits;
  return null;
}

/** First number of "+263 242 253509/10, +263 242 253572/5/6" as a tel: link. */
export function telHref(switchboard: string): string | null {
  const first = /\+?\d[\d\s()-]{7,}\d/.exec(switchboard)?.[0].replace(/[^\d+]/g, "");
  return first ? `tel:${first}` : null;
}

export function contactOptions(question: string, s: WebsiteSettings): ContactOption[] {
  const q = question.trim();
  const intro = q ? `Hello ZMC, I asked the website assistant: "${q}"\nIt couldn't answer.` : "Hello ZMC, I'd like to speak to someone.";
  const options: ContactOption[] = [
    {
      kind: "email",
      label: "Email the team",
      href: `mailto:${s.contact_email}?subject=${encodeURIComponent("Question from the website chat")}&body=${encodeURIComponent(`${intro}\n\nMy name:\nMy phone/email:`)}`,
    },
  ];
  const wa = whatsappNumber(s.contact_hotline);
  if (wa) options.push({ kind: "whatsapp", label: "WhatsApp us", href: `https://wa.me/${wa}?text=${encodeURIComponent(intro)}` });
  const tel = telHref(s.contact_switchboard);
  if (tel) options.push({ kind: "phone", label: "Call", href: tel });
  return options;
}

/** A reply that offers real people: email, WhatsApp and phone, with the question already filled in. */
export function handoffMessage(question: string, s: WebsiteSettings, lead: string, reason: HandoffReason, now: Date = new Date()): Message {
  const hours = parseOfficeHours(s.contact_hours);
  let status = `Office hours: ${s.contact_hours}.`;
  if (hours) {
    status = isOfficeOpen(hours, now)
      ? `Our office is open now (${s.contact_hours}).`
      : `Our office is closed right now (${s.contact_hours}). Email or WhatsApp and the team will reply when they're back.`;
  }
  return {
    type: "bot",
    content: `${lead}\n\n${status}`,
    contactOptions: contactOptions(question, s),
    handoff: { reason, query: question },
    actions: [MAIN_MENU],
  };
}
