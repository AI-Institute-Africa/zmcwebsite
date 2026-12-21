import { describe, it, expect } from "vitest";
import { contactOptions, handoffMessage, isOfficeOpen, parseOfficeHours, telHref, whatsappNumber } from "./handoff";
import { parseSuggestions } from "./suggestions";
import { getLocalIntent } from "./intents";
import { DEFAULT_WEBSITE_SETTINGS as S } from "../../lib/websiteSettings";

describe("office hours", () => {
  const hours = parseOfficeHours("Mon - Fri: 8:00 AM - 4:30 PM")!;

  it("parses the portal's format", () => {
    expect(hours).toEqual({ days: [1, 2, 3, 4, 5], open: 480, close: 990 });
    expect(parseOfficeHours("by appointment")).toBeNull();
  });

  it("checks Harare time (UTC+2)", () => {
    expect(isOfficeOpen(hours, new Date("2026-12-21T08:00:00Z"))).toBe(true); // Mon 10:00
    expect(isOfficeOpen(hours, new Date("2026-12-21T05:00:00Z"))).toBe(false); // Mon 07:00
    expect(isOfficeOpen(hours, new Date("2026-12-21T15:00:00Z"))).toBe(false); // Mon 17:00
    expect(isOfficeOpen(hours, new Date("2026-12-26T08:00:00Z"))).toBe(false); // Saturday
  });
});

describe("contact channels", () => {
  it("builds WhatsApp and phone links from the portal's contact settings", () => {
    expect(whatsappNumber("0719 299 150")).toBe("263719299150");
    expect(whatsappNumber("+263 719 299 150")).toBe("263719299150");
    expect(whatsappNumber("n/a")).toBeNull();
    expect(telHref("+263 242 253509/10, +263 242 253572/5/6")).toBe("tel:+263242253509");
  });

  it("pre-fills the visitor's question in email and WhatsApp", () => {
    const [email, wa, phone] = contactOptions("how do I renew a licence?", S);
    expect(email.href.startsWith("mailto:info@zmc.org.zw?subject=")).toBe(true);
    expect(decodeURIComponent(email.href)).toContain("how do I renew a licence?");
    expect(wa.href.startsWith("https://wa.me/263719299150?text=")).toBe(true);
    expect(decodeURIComponent(wa.href)).toContain("how do I renew a licence?");
    expect(phone.kind).toBe("phone");
  });

  it("says whether the office is open", () => {
    const open = handoffMessage("q", S, "Lead.", "no_answer", new Date("2026-12-21T08:00:00Z"));
    expect(open.content).toContain("open now");
    const closed = handoffMessage("q", S, "Lead.", "no_answer", new Date("2026-12-26T08:00:00Z"));
    expect(closed.content).toContain("closed right now");
    expect(closed.contactOptions).toHaveLength(3);
    expect(closed.handoff).toEqual({ reason: "no_answer", query: "q" });
  });
});

describe("requests for a person and suggestions", () => {
  it("recognises 'talk to a person'", () => {
    for (const q of ["can I talk to a person", "I want to speak to someone", "connect me with a human", "customer service please"]) {
      const m = getLocalIntent(q, S) as { contactOptions?: unknown[] };
      expect(m.contactOptions, q).toBeTruthy();
    }
    expect(getLocalIntent("who is on the board", S)).toBeNull();
    // specific requests go to search, not to the general category text
    expect(getLocalIntent("verify an accreditation number", S)).toBeNull();
    expect(getLocalIntent("registration form", S)).toBeNull();
  });

  it("cleans and limits the suggestion list", () => {
    expect(parseSuggestions("  A?  \n\nA?\nB\r\nC\nD\nE\nF\nG")).toEqual(["A?", "B", "C", "D", "E", "F"]);
    expect(parseSuggestions("")).toEqual([]);
  });
});
