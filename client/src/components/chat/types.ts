export interface ChatAction {
  label: string;
  value: string;
  icon?: "fees" | "link" | "menu";
}

export interface ChatLink {
  label: string;
  url: string;
  primary?: boolean;
}

/** A record found by search (press release, tender…), shown as a tappable card. */
export interface ChatCard {
  title: string;
  /** e.g. "Tender · Closes 15 Jan 2027 · Open" */
  meta: string;
  summary?: string;
  url: string;
  /** Button-style hint at the bottom of the card, e.g. "Read full release". */
  cta?: string;
}

export type FeedbackOutcome = "answer" | "list" | "related" | "none";

/** Lets the visitor rate a search-based answer; `given` is set once they have. */
export interface MessageFeedback {
  query: string;
  outcome: FeedbackOutcome;
  url?: string;
  given?: "up" | "down";
}

export interface Message {
  type: "user" | "bot";
  content: string;
  actions?: ChatAction[];
  /** An internal page of this website (or "media-hub" for the Training Hub). */
  link?: { label: string; page: string };
  /** Links found by searching the website / Training Hub index, or document links. */
  links?: ChatLink[];
  /** Records to browse, e.g. the latest press releases. */
  cards?: ChatCard[];
  feedback?: MessageFeedback;
  /** Human hand-off: email / WhatsApp / phone buttons. */
  contactOptions?: ContactOption[];
  /** Why/for which question the hand-off was offered (for the anonymous click count). */
  handoff?: { reason: HandoffReason; query: string };
}

/** A way to reach a person, with the visitor's question pre-filled where the channel allows it. */
export interface ContactOption {
  kind: "email" | "whatsapp" | "phone";
  label: string;
  href: string;
}

export type HandoffReason = "no_answer" | "thumbs_down" | "requested";

export type CategoryKey = "accreditation" | "registration" | "complaints" | "appeals" | "training";
export type FeeKind = "accreditation" | "registration";
