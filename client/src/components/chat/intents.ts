import type { WebsiteSettings } from "../../lib/websiteSettings";
import { CATEGORIES, categoryContent } from "./content";
import { handoffMessage } from "./handoff";
import type { ChatAction, FeeKind, Message } from "./types";

export const MAIN_MENU: ChatAction = { label: "Main Menu", value: "menu", icon: "menu" };

/** A question about fees; the answer needs live data so it is resolved asynchronously. */
export interface FeeRequest {
  fees: FeeKind | "ask";
}

export type LocalIntent = Message | FeeRequest;

export const isFeeRequest = (x: LocalIntent): x is FeeRequest => "fees" in x;

/** Whole-word / phrase match, so "hi" does not fire on "which" or "this". */
export function hasWord(text: string, ...words: string[]): boolean {
  return words.some((w) => new RegExp(`(^|[^a-z0-9])${w}([^a-z0-9]|$)`, "i").test(text));
}

const askWhichFees: Message = {
  type: "bot",
  content: "Fees are prescribed by SI 65 of 2022. Which would you like to see?",
  actions: [
    { label: "Accreditation Fees", value: "fees:accreditation", icon: "fees" },
    { label: "Registration Fees", value: "fees:registration", icon: "fees" },
  ],
};

export const feeChoice = (): Message => askWhichFees;

function contactMessage(s: WebsiteSettings): Message {
  return {
    type: "bot",
    content: `📞 Contact Information:
Phone: ${s.contact_switchboard}
WhatsApp: ${s.contact_hotline}
Email: ${s.contact_email}
Address: ${s.contact_address}

Office Hours: ${s.contact_hours}`,
    actions: [MAIN_MENU],
    link: { label: "Contact Page", page: "contact" },
  };
}

/**
 * Instant answers that don't need the search index: curated categories, fees,
 * contact details, greetings. Returns null when the question should be searched.
 */
export function getLocalIntent(message: string, settings: WebsiteSettings): LocalIntent | null {
  const m = message.toLowerCase();

  if (hasWord(m, "fee", "fees", "cost", "price", "how much")) {
    if (m.includes("accredit")) return { fees: "accreditation" };
    if (m.includes("regist")) return { fees: "registration" };
    return { fees: "ask" };
  }

  // "Verify an accreditation number", "registration form", "list of …": a specific page or file
  // is a better answer than the general category text, so let the search find it.
  const wantsSpecific = hasWord(m, "verify", "verification", "check", "form", "forms", "download", "pdf", "list of");

  const matched = wantsSpecific ? undefined : CATEGORIES.find((c) => {
    switch (c.key) {
      case "accreditation":
        return m.includes("accredit") || m.includes("press card") || m.includes("journalist card");
      case "registration":
        return m.includes("regist") || m.includes("media house");
      case "complaints":
        return m.includes("complain");
      case "appeals":
        return m.includes("appeal") || hasWord(m, "foia") || m.includes("freedom of information");
      case "training":
        return hasWord(m, "training", "trainings", "media hub", "hub", "course", "courses", "capacity");
    }
  });
  if (matched) return categoryContent(matched.key, settings);

  if (hasWord(m, "contact", "contacts", "phone", "telephone", "email", "address", "whatsapp", "office hours", "where are you", "location")) {
    return contactMessage(settings);
  }

  if (
    /(talk|speak|chat|connect|get in touch|reach)\b.*\b(person|human|someone|somebody|agent|staff|officer|representative|team)\b/.test(m) ||
    hasWord(m, "human", "real person", "customer service", "help desk", "helpdesk", "call me", "callback")
  ) {
    return handoffMessage("", settings, "Of course — here is how to reach the team directly.", "requested");
  }

  if (hasWord(m, "hello", "hi", "hey", "good morning", "good afternoon", "good evening")) {
    return { type: "bot", content: "Hello! How can I help you today? Tap the Main Menu button to browse categories, or just type your question.", actions: [MAIN_MENU] };
  }

  if (hasWord(m, "thanks", "thank you", "thank")) {
    return { type: "bot", content: "You're welcome! Is there anything else I can help you with?", actions: [MAIN_MENU] };
  }

  return null;
}
