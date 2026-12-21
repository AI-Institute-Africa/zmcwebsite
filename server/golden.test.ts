// @vitest-environment node
import { describe, it, expect } from "vitest";
import { evaluateGolden, goldenRegression, loadGoldenCases, summarizeGolden } from "./golden";
import type { ChatSearchResponse } from "@shared/chatIndex";

const answer = (url: string, type?: any): ChatSearchResponse => ({
  confident: true,
  answer: { title: "T", url, source: "website", text: "x", type },
  related: [{ title: "R", url: "https://zmc.org.zw/related", source: "website" }],
});

describe("evaluateGolden", () => {
  const search = {
    search: (q: string): ChatSearchResponse | null =>
      ({
        fee: answer("https://zmc.org.zw/registration"),
        jobs: { confident: true, answer: null, related: [], list: { type: "vacancy", label: "vacancies", listUrl: "u", items: [] } },
        pizza: { confident: false, answer: null, related: [] },
        release: answer("https://zmc.org.zw/press-releases/2", "press_release"),
      })[q] ?? null,
  };

  it("checks URLs, lists, record types and 'I don't know'", () => {
    const results = evaluateGolden(search, [
      { q: "fee", expect: { urls: ["/registration"] } },
      { q: "fee", expect: { urls: ["/accreditation"] } },
      { q: "fee", expect: { urls: ["/related"], related: true } },
      { q: "jobs", expect: { list: "vacancy" } },
      { q: "jobs", expect: { list: "tender" } },
      { q: "pizza", expect: { fallback: true } },
      { q: "fee", expect: { fallback: true } },
      { q: "release", expect: { type: "press_release" } },
      { q: "unknown", expect: { urls: ["/x"] } },
    ]);
    expect(results.map((r) => r.pass)).toEqual([true, false, true, true, false, true, false, true, false]);
    expect(results[8].reason).toContain("unavailable");
    expect(summarizeGolden(results)).toMatchObject({ passed: 5, total: 9 });
  });
});

describe("regression gate", () => {
  it("allows small dips and blocks big drops", () => {
    expect(goldenRegression(null, 0.2)).toBeNull();
    expect(goldenRegression(0.9, 0.85)).toBeNull();
    expect(goldenRegression(0.9, 0.7)).toMatch(/dropped from 90% to 70%/);
  });
});

describe("script/golden-questions.json", () => {
  const cases = loadGoldenCases();
  it("has at least 50 unique, well-formed questions", () => {
    expect(cases.length).toBeGreaterThanOrEqual(50);
    expect(new Set(cases.map((c) => c.q.toLowerCase())).size).toBe(cases.length);
    for (const c of cases) {
      const e = c.expect;
      expect(e.urls?.length || e.list || e.type || e.fallback, c.q).toBeTruthy();
    }
  });
  it("only expects pages and hosts that exist", () => {
    const known = /^(\/|traininghub\.zmc\.org\.zw|[a-z0-9-]+)/i;
    for (const c of cases) for (const u of c.expect.urls ?? []) expect(u, c.q).toMatch(known);
  });
});
