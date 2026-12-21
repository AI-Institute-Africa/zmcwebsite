import fs from "fs";
import path from "path";
import type { ChatRecordType, ChatSearchResponse } from "@shared/chatIndex";

/**
 * "Golden" questions: real visitor questions with the page/file/list the bot must
 * point to. Run after every crawl so a content or ranking change that breaks an
 * answer is noticed the same day. Keep them in script/golden-questions.json.
 */
type ListKind = "press" | "tender" | "vacancy" | "event" | "notice";

export interface GoldenExpect {
  /** Pass if the answer (or a listed item) has a URL containing any of these. */
  urls?: string[];
  /** Also accept the "related pages" list for `urls`. */
  related?: boolean;
  /** Pass if the bot answers with a list of this kind (latest press releases, open tenders…). */
  list?: ListKind | ListKind[];
  /** Pass if the confident answer is this kind of record. */
  type?: ChatRecordType;
  /** Pass only if the bot admits it doesn't know (off-topic questions). */
  fallback?: boolean;
}

export interface GoldenCase {
  q: string;
  expect: GoldenExpect;
}

export interface GoldenResult {
  q: string;
  pass: boolean;
  reason: string;
}

export function evaluateGolden(search: { search(q: string): ChatSearchResponse | null }, cases: GoldenCase[]): GoldenResult[] {
  return cases.map(({ q, expect }) => {
    const r = search.search(q);
    if (!r) return { q, pass: false, reason: "search index unavailable" };

    if (expect.fallback) {
      const pass = !r.list && !r.confident;
      return { q, pass, reason: pass ? "" : `expected 'I don't know' but got ${r.list ? "a list" : r.answer?.url}` };
    }
    if (expect.list) {
      const wanted = Array.isArray(expect.list) ? expect.list : [expect.list];
      const pass = !!r.list && wanted.includes(r.list.type as ListKind);
      return { q, pass, reason: pass ? "" : `expected a ${wanted.join(" or ")} list, got ${r.list ? r.list.type + " list" : r.answer?.url ?? "no answer"}` };
    }
    if (expect.type) {
      const pass = !!r.confident && r.answer?.type === expect.type;
      return { q, pass, reason: pass ? "" : `expected a ${expect.type}, got ${r.answer?.type ?? r.answer?.url ?? "no answer"}` };
    }
    const urls = [
      ...(r.confident && r.answer ? [r.answer.url] : []),
      ...(r.list?.items.map((i) => i.url) ?? []),
      ...(expect.related ? r.related.map((i) => i.url) : []),
    ];
    const wanted = expect.urls ?? [];
    const pass = urls.some((u) => wanted.some((w) => u.toLowerCase().includes(w.toLowerCase())));
    return { q, pass, reason: pass ? "" : `wanted ${wanted.join(" | ")}; got ${urls[0] ?? "no confident answer"}` };
  });
}

export function summarizeGolden(results: GoldenResult[]) {
  const passed = results.filter((r) => r.pass).length;
  return { passed, total: results.length, rate: results.length ? passed / results.length : 0 };
}

/** A crawl must not make answers noticeably worse than the best result so far. */
export function goldenRegression(baselineRate: number | null, rate: number, tolerance = 0.1): string | null {
  if (baselineRate === null) return null;
  return rate < baselineRate - tolerance
    ? `golden questions dropped from ${(baselineRate * 100).toFixed(0)}% to ${(rate * 100).toFixed(0)}%`
    : null;
}

export function loadGoldenCases(file = path.resolve(process.cwd(), "script", "golden-questions.json")): GoldenCase[] {
  return JSON.parse(fs.readFileSync(file, "utf-8")) as GoldenCase[];
}
