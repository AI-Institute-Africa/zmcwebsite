/**
 * Runs the golden questions (script/golden-questions.json) against the current index.
 *
 *   npm run chat:golden
 *   GOLDEN_MIN=0.9 npm run chat:golden     # exit code 1 when fewer than 90% pass (default 80%)
 *
 * The nightly crawl runs the same check on the new index before publishing it.
 */
import { evaluateGolden, loadGoldenCases, summarizeGolden } from "../server/golden";
import { createSearchService } from "../server/search";

const svc = createSearchService();
if (!svc.status()) {
  console.error("No search index found. Run `npm run crawl` first (or set CHAT_INDEX_PATH).");
  process.exit(1);
}

const results = evaluateGolden(svc, loadGoldenCases());
for (const r of results) console.log(`${r.pass ? "PASS" : "FAIL"}  ${r.q}${r.reason ? `\n        ${r.reason}` : ""}`);

const { passed, total, rate } = summarizeGolden(results);
const min = Number(process.env.GOLDEN_MIN ?? 0.8);
console.log(`\n${passed}/${total} passed (${(rate * 100).toFixed(0)}%), required ${(min * 100).toFixed(0)}%`);
process.exit(rate >= min ? 0 : 1);
