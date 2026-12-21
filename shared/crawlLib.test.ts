import { describe, it, expect } from "vitest";
import { checkIndexHealth, chunkSections, firstSentences, recordMeta, extractRecords, normalizeAllowedDocumentUrl, normalizeAllowedUrl, recordToText, shouldSkipHubPath } from "./crawlLib";

describe("normalizeAllowedUrl", () => {
  it("keeps only zmc.org.zw and the Training Hub", () => {
    expect(normalizeAllowedUrl("/about?x=1#top", "https://zmc.org.zw/")).toBe("https://zmc.org.zw/about");
    expect(normalizeAllowedUrl("https://www.zmc.org.zw/contact/", "https://zmc.org.zw")).toBe("https://zmc.org.zw/contact");
    expect(normalizeAllowedUrl("https://traininghub.zmc.org.zw/courses", "https://zmc.org.zw")).toBe(
      "https://traininghub.zmc.org.zw/courses",
    );
    expect(normalizeAllowedUrl("https://facebook.com/zimbabwemediacommission", "https://zmc.org.zw")).toBeNull();
    expect(normalizeAllowedUrl("https://zmc.org.zw.evil.com/", "https://zmc.org.zw")).toBeNull();
    expect(normalizeAllowedUrl("mailto:info@zmc.org.zw", "https://zmc.org.zw")).toBeNull();
  });
});

describe("normalizeAllowedDocumentUrl", () => {
  it("allows supported documents only on approved hosts", () => {
    expect(normalizeAllowedDocumentUrl("/documents/act.pdf?download=1", "https://zmc.org.zw")).toBe(
      "https://zmc.org.zw/documents/act.pdf",
    );
    expect(normalizeAllowedDocumentUrl("/storage/form.docx", "https://portal.zmc.org.zw")).toBe(
      "https://portal.zmc.org.zw/storage/form.docx",
    );
    expect(normalizeAllowedDocumentUrl("https://evil.example/portal.zmc.org.zw/file.pdf", "https://zmc.org.zw")).toBeNull();
    expect(normalizeAllowedDocumentUrl("https://zmc.org.zw:8443/file.pdf", "https://zmc.org.zw")).toBeNull();
    expect(normalizeAllowedDocumentUrl("https://zmc.org.zw/page", "https://zmc.org.zw")).toBeNull();
    expect(normalizeAllowedDocumentUrl("javascript:alert(1)", "https://zmc.org.zw")).toBeNull();
  });
});

describe("chunkSections", () => {
  const base = { url: "https://zmc.org.zw/x", title: "X", source: "website" as const, idPrefix: "x" };
  it("splits long sections and keeps the heading on every chunk", () => {
    const text = Array.from({ length: 500 }, (_, i) => `w${i}`).join(" ");
    const chunks = chunkSections(base, [{ heading: "Fees", text }]);
    expect(chunks.length).toBeGreaterThan(1);
    expect(chunks.every((c) => c.section === "Fees")).toBe(true);
    expect(chunks.map((c) => c.text).join(" ").split(" ").length).toBe(500);
  });
  it("drops empty and tiny headless sections, and respects the cap", () => {
    expect(chunkSections(base, [{ heading: "", text: "too short" }, { heading: "", text: "" }])).toEqual([]);
    const text = Array.from({ length: 5000 }, (_, i) => `w${i}`).join(" ");
    expect(chunkSections(base, [{ heading: "H", text }], 3)).toHaveLength(3);
  });
});

describe("records", () => {
  it("extracts lists from paged and plain payloads", () => {
    expect(extractRecords({ data: [{ id: 1 }, { id: 2 }], last_page: 1 })).toHaveLength(2);
    expect(extractRecords([{ id: 1 }])).toHaveLength(1);
  });
  it("turns a record into readable text, skipping ids and urls", () => {
    const text = recordToText({ id: 4, title: "Tender A", closing_date: "2026-01-02", image_url: "x", body: "<p>Hello <b>world</b></p>" });
    expect(text).toContain("Tender A");
    expect(text).toContain("closing date: 2026-01-02");
    expect(text).toContain("body: Hello world");
    expect(text).not.toContain("image");
  });
});

describe("hub + health", () => {
  it("skips login-style hub paths", () => {
    expect(shouldSkipHubPath("https://traininghub.zmc.org.zw/login")).toBe(true);
    expect(shouldSkipHubPath("https://traininghub.zmc.org.zw/courses")).toBe(false);
  });
  it("refuses to replace a good index with a broken crawl", () => {
    const prev = { pages: 100, hosts: { "zmc.org.zw": 80, "traininghub.zmc.org.zw": 20 } };
    expect(checkIndexHealth(prev, { pages: 0, hosts: {} })).toMatch(/0 pages/);
    expect(checkIndexHealth(prev, { pages: 30, hosts: { "zmc.org.zw": 20, "traininghub.zmc.org.zw": 10 } })).toMatch(/fell/);
    expect(checkIndexHealth(prev, { pages: 80, hosts: { "zmc.org.zw": 80 } })).toMatch(/traininghub/);
    expect(checkIndexHealth(prev, { pages: 95, hosts: { "zmc.org.zw": 75, "traininghub.zmc.org.zw": 20 } })).toBeNull();
    expect(checkIndexHealth(null, { pages: 5, hosts: { "zmc.org.zw": 5 } })).toBeNull();
  });
});

describe("recordMeta", () => {
  it("captures type, dates and a short summary for a press release", () => {
    const m = recordMeta("news", {
      id: 7,
      title: "T",
      published_at: "2026-12-15T10:02:45.000000Z",
      content: "<p>The Commission met today. It resolved to act. A third sentence follows.</p>",
    });
    expect(m).toMatchObject({ type: "press_release", date: "2026-12-15T10:02:45.000Z" });
    expect(m.summary).toBe("The Commission met today. It resolved to act.");
    expect(m.closes).toBeUndefined();
  });
  it("captures the closing date only for tenders and vacancies", () => {
    expect(recordMeta("tenders", { closing_date: "2027-01-15", description: "Supply of office furniture to the secretariat." }).closes).toMatch(/^2027-01-15/);
    expect(recordMeta("events", { closing_date: "2027-01-15", start_date: "2027-02-01" }).closes).toBeUndefined();
    expect(recordMeta("offices", {})).toEqual({});
  });
  it("trims long summaries", () => {
    expect(firstSentences("A".repeat(500) + ".", 2, 100).length).toBeLessThanOrEqual(100);
  });
});
