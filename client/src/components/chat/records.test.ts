import { describe, it, expect } from "vitest";
import { answerMessage, listMessage, metaLine, openLabel } from "./records";

describe("record formatting", () => {
  it("describes press releases, tenders and events", () => {
    const base = { title: "X", url: "https://zmc.org.zw/x", source: "website" as const };
    expect(metaLine({ ...base, type: "press_release", date: "2026-12-12T08:00:00Z" })).toBe("Press release · 12 Dec 2026");
    expect(metaLine({ ...base, type: "tender", closes: "2027-01-15T00:00:00Z", status: "open" })).toBe("Tender · Closes 15 Jan 2027 · Open");
    expect(metaLine({ ...base, type: "vacancy", closes: "2026-01-02T00:00:00Z", status: "closed" })).toBe("Vacancy · Closed 2 Jan 2026");
    expect(metaLine({ ...base, type: "event", date: "2027-02-01T00:00:00Z", status: "upcoming" })).toBe("Event · 1 Feb 2027");
    expect(metaLine(base)).toBe("");
    expect(openLabel({ ...base, type: "press_release" })).toBe("Read full release");
  });

  it("answers with a card: meta line, title, text and a type-specific button label", () => {
    const m = answerMessage(
      { title: "Levy guidelines", url: "https://zmc.org.zw/press-releases/2", source: "website", type: "press_release", date: "2026-12-10T08:00:00Z", text: "Guidelines are published." },
      [{ title: "Other", url: "https://zmc.org.zw/about", source: "website" }],
    );
    expect(m.cards).toEqual([
      { title: "Levy guidelines", meta: "Press release · 10 Dec 2026", summary: "Guidelines are published.", url: "https://zmc.org.zw/press-releases/2", cta: "Read full release" },
    ]);
    expect(m.links).toHaveLength(1);
  });

  it("builds list cards, or an honest 'none open' message", () => {
    const item = { title: "Legal Officer", url: "https://zmc.org.zw/vacancies/1", source: "website" as const, type: "vacancy" as const, closes: "2099-01-31T00:00:00Z", status: "open" as const };
    const list = listMessage({ type: "vacancy", label: "vacancies", listUrl: "https://zmc.org.zw/vacancies", items: [item] });
    expect(list.content).toBe("Here are the open vacancies:");
    expect(list.cards?.[0].meta).toContain("Closes 31 Jan 2099");
    const none = listMessage({ type: "tender", label: "tenders", listUrl: "https://zmc.org.zw/tenders", items: [], none: true });
    expect(none.content).toContain("no open tenders");
    expect(none.cards).toBeUndefined();
  });

  it("does not claim there are no open records when dates are unverified", () => {
    const unknown = listMessage({
      type: "tender",
      label: "tenders",
      listUrl: "https://zmc.org.zw/tenders",
      items: [],
      none: true,
      unverifiedCount: 2,
    });
    expect(unknown.content).toMatch(/couldn't confirm/i);
    expect(unknown.content).toMatch(/no closing date/i);
    expect(unknown.content).not.toMatch(/there are no open tenders/i);
  });
});
