// @vitest-environment node
import { describe, it, expect, beforeAll, afterAll } from "vitest";
import fs from "fs";
import os from "os";
import path from "path";
import { createSearchService, expandQuery, bestSnippet, buildList, detectIntent, recordStatus } from "./search";
import type { ChatChunk, ChatIndexFile } from "@shared/chatIndex";

const chunks: ChatChunk[] = [
  { id: "1", url: "https://zmc.org.zw/registration", title: "Mass Media Registration", section: "Fees", source: "website", lang: "en",
    text: "Registration of a mass media service costs US$2 000. The application fee is US$300. Renewal is US$1 000." },
  { id: "2", url: "https://zmc.org.zw/accreditation", title: "Accreditation", section: "Requirements", source: "website", lang: "en",
    text: "Local journalists must submit a certified copy of their National ID and one passport-sized photograph." },
  { id: "3", url: "https://traininghub.zmc.org.zw/courses", title: "Courses", section: "Digital skills", source: "hub", lang: "en",
    text: "Online training courses on digital skills, media ethics and journalist safety for media practitioners." },
  { id: "4", url: "https://zmc.org.zw/documents/foia-request-form.pdf", title: "Freedom of Information Request Form", section: "", source: "document", lang: "en",
    text: "Use this form to request information held by a public entity under the Freedom of Information Act." },
  { id: "p1", url: "https://zmc.org.zw/press-releases/1", title: "ZMC statement on journalist safety", section: "", source: "website", lang: "en",
    type: "press_release", date: "2026-11-01T08:00:00Z", summary: "The Commission condemns attacks on journalists.",
    text: "ZMC statement on journalist safety\nThe Commission condemns attacks on journalists. Safety of reporters is a priority." },
  { id: "p2", url: "https://zmc.org.zw/press-releases/2", title: "New registration levy guidelines", section: "", source: "website", lang: "en",
    type: "press_release", date: "2026-12-10T08:00:00Z", summary: "Guidelines on the annual levy for registered media services are published.",
    text: "New registration levy guidelines\nGuidelines on the annual levy for registered media services are published. Media houses must pay by March." },
  { id: "p3", url: "https://zmc.org.zw/press-releases/3", title: "Annual report launched", section: "", source: "website", lang: "en",
    type: "press_release", date: "2026-09-01T08:00:00Z", summary: "The annual report was launched in Harare.",
    text: "Annual report launched\nThe annual report was launched in Harare." },
  { id: "p4", url: "https://zmc.org.zw/press-releases/4", title: "Mid-year review", section: "", source: "website", lang: "en",
    type: "press_release", date: "2026-06-01T08:00:00Z", summary: "A review of the first half of the year.", text: "Mid-year review\nA review of the first half of the year." },
  { id: "v1", url: "https://zmc.org.zw/vacancies/1", title: "Legal Officer", section: "", source: "website", lang: "en",
    type: "vacancy", date: "2026-12-01T00:00:00Z", closes: "2099-01-31T00:00:00Z", text: "Legal Officer\nApplications are invited for a legal officer position." },
  { id: "v2", url: "https://zmc.org.zw/vacancies/2", title: "Driver", section: "", source: "website", lang: "en",
    type: "vacancy", date: "2020-01-01T00:00:00Z", closes: "2020-02-01T00:00:00Z", text: "Driver\nApplications are invited for a driver position." },
  { id: "t1", url: "https://zmc.org.zw/tenders/1", title: "Supply of laptops", section: "", source: "website", lang: "en",
    type: "tender", date: "2020-01-01T00:00:00Z", closes: "2020-02-01T00:00:00Z", text: "Supply of laptops\nTender for the supply of laptops." },
];

let dir: string;
let file: string;

beforeAll(() => {
  dir = fs.mkdtempSync(path.join(os.tmpdir(), "zmc-chat-"));
  file = path.join(dir, "chat-index.json");
  const index: ChatIndexFile = { version: 1, builtAt: "2026-12-21T00:00:00Z", pages: 10, chunks };
  fs.writeFileSync(file, JSON.stringify(index));
});
afterAll(() => fs.rmSync(dir, { recursive: true, force: true }));

describe("search service", () => {
  it("returns null when no index exists", () => {
    const svc = createSearchService(() => path.join(dir, "missing.json"));
    expect(svc.search("anything")).toBeNull();
    expect(svc.status()).toBeNull();
  });

  it("finds the right page and snippet", () => {
    const svc = createSearchService(() => file);
    const r = svc.search("how much does it cost to register a media house")!;
    expect(r.confident).toBe(true);
    expect(r.answer?.url).toBe("https://zmc.org.zw/registration");
    expect(r.answer?.text).toContain("US$");
    expect(svc.status()).toMatchObject({ pages: 10, chunks: 11 });
  });

  it("points to Training Hub and document results with their own URLs", () => {
    const svc = createSearchService(() => file);
    expect(svc.search("online training courses")!.answer?.url).toBe("https://traininghub.zmc.org.zw/courses");
    const form = svc.search("freedom of information request form")!;
    expect(form.answer?.source).toBe("document");
  });

  it("is not confident about unrelated questions", () => {
    const svc = createSearchService(() => file);
    const r = svc.search("best pizza recipe in town")!;
    expect(r.confident).toBe(false);
    expect(r.answer).toBeNull();
  });

  it("reloads when the file changes", () => {
    const tmp = path.join(dir, "reload.json");
    fs.writeFileSync(tmp, JSON.stringify({ version: 1, builtAt: "a", pages: 1, chunks: [chunks[0]] }));
    const svc = createSearchService(() => tmp);
    expect(svc.status()?.chunks).toBe(1);
    fs.writeFileSync(tmp, JSON.stringify({ version: 1, builtAt: "b", pages: 2, chunks: [chunks[0], chunks[1]] }));
    fs.utimesSync(tmp, new Date(), new Date(Date.now() + 5000));
    expect(svc.status()?.chunks).toBe(2);
  });
});

describe("helpers", () => {
  it("expands everyday phrases", () => {
    expect(expandQuery("press card")).toContain("accreditation");
    expect(expandQuery("any jobs?")).toContain("vacancies");
  });
  it("picks the sentence that matches the question", () => {
    const text = "Intro sentence about nothing. The application fee is US$300. Closing remarks here.";
    expect(bestSnippet(text, ["application", "fee"])).toContain("US$300");
  });
});

describe("record-aware answers", () => {
  const svc = () => createSearchService(() => file);

  it("lists the newest press releases first, max three", () => {
    const r = svc().search("latest press releases")!;
    expect(r.list?.label).toBe("press releases");
    expect(r.list?.items.map((i) => i.url)).toEqual([
      "https://zmc.org.zw/press-releases/2",
      "https://zmc.org.zw/press-releases/1",
      "https://zmc.org.zw/press-releases/3",
    ]);
    expect(r.list?.items[0]).toMatchObject({ type: "press_release", summary: expect.any(String) });
  });

  it("lists only open vacancies for 'any jobs at the commission?'", () => {
    const r = svc().search("any jobs at the commission?")!;
    expect(r.list?.items.map((i) => i.title)).toEqual(["Legal Officer"]);
    expect(r.list?.items[0].status).toBe("open");
  });

  it("says nothing is open when every tender has closed", () => {
    const r = svc().search("open tenders")!;
    expect(r.list?.items).toEqual([]);
    expect(r.list?.none).toBe(true);
    expect(r.list?.listUrl).toBe("https://zmc.org.zw/tenders");
  });

  it("does not call records with missing closing dates open", () => {
    const rule = detectIntent("open tenders").rule!;
    const list = buildList(rule, [
      { id: "open", url: "https://zmc.org.zw/tenders/open", title: "Confirmed open", section: "", source: "website", lang: "en", text: "Open tender", type: "tender", closes: "2099-01-31T00:00:00Z" },
      { id: "unknown", url: "https://zmc.org.zw/tenders/unknown", title: "Unknown status", section: "", source: "website", lang: "en", text: "Tender with no deadline", type: "tender" },
    ]);
    expect(list?.items.map((item) => item.title)).toEqual(["Confirmed open"]);
    expect(list?.unverifiedCount).toBe(1);
  });

  it("looks inside press releases when a subject is given and answers with the summary", () => {
    const r = svc().search("press release about the registration levy")!;
    expect(r.confident).toBe(true);
    expect(r.answer?.url).toBe("https://zmc.org.zw/press-releases/2");
    expect(r.answer?.type).toBe("press_release");
    expect(r.answer?.text).toContain("annual levy");
  });

  it("does not turn ordinary questions into lists", () => {
    expect(svc().search("how much does it cost to register a media house")!.list).toBeUndefined();
  });
});

describe("intent + status", () => {
  it("detects the record type and whether a list is wanted", () => {
    expect(detectIntent("latest news").wantsList).toBe(true);
    expect(detectIntent("any tenders?").rule?.key).toBe("tender");
    expect(detectIntent("press release about levy").wantsList).toBe(false);
    expect(detectIntent("how do I register").rule).toBeNull();
  });
  it("computes open/closed and upcoming/past", () => {
    const now = new Date("2026-12-21T10:00:00");
    expect(recordStatus({ type: "tender", closes: "2026-12-21T00:00:00" }, now)).toBe("open");
    expect(recordStatus({ type: "vacancy", closes: "2026-12-01T00:00:00" }, now)).toBe("closed");
    expect(recordStatus({ type: "event", date: "2027-01-05T00:00:00" }, now)).toBe("upcoming");
    expect(recordStatus({ type: "event", date: "2026-11-05T00:00:00" }, now)).toBe("past");
    expect(recordStatus({ type: "press_release", date: "2026-11-05T00:00:00" }, now)).toBeUndefined();
  });
});
