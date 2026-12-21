/**
 * Summarises what visitors asked the chatbot, so staff can see the gaps.
 *
 *   npm run chat:report            (reads chat-queries.jsonl / chat-feedback.jsonl next to the index)
 *   CHAT_LOG_DIR=/home/zmc/app/data npm run chat:report
 */
import fs from "fs";
import path from "path";

const dir =
  process.env.CHAT_LOG_DIR ||
  (process.env.CHAT_INDEX_PATH ? path.dirname(process.env.CHAT_INDEX_PATH) : process.env.NODE_ENV === "production" ? "/home/zmc/app/data" : path.resolve("data"));

function read(file: string): any[] {
  try {
    return fs
      .readFileSync(path.join(dir, file), "utf-8")
      .split("\n")
      .filter(Boolean)
      .map((l) => JSON.parse(l));
  } catch {
    return [];
  }
}

const top = (items: string[], n = 15) => {
  const counts = new Map<string, number>();
  for (const i of items) counts.set(i.toLowerCase(), (counts.get(i.toLowerCase()) ?? 0) + 1);
  return [...counts.entries()].sort((a, b) => b[1] - a[1]).slice(0, n);
};

const queries = read("chat-queries.jsonl");
const feedback = read("chat-feedback.jsonl");
const handoffs = read("chat-handoffs.jsonl");
const by = (o: string) => queries.filter((q) => q.outcome === o).length;

console.log(`Questions: ${queries.length}  (answered ${by("answer") + by("list")}, related only ${by("related")}, not found ${by("none")})`);
console.log(`Feedback:  ${feedback.filter((f) => f.rating === "up").length} 👍  ${feedback.filter((f) => f.rating === "down").length} 👎\n`);

const count = (items: any[], key: string) =>
  Object.entries(items.reduce((m: Record<string, number>, i) => ((m[i[key]] = (m[i[key]] ?? 0) + 1), m), {}))
    .sort((a, b) => b[1] - a[1])
    .map(([k, n]) => `${k} ${n}`)
    .join(", ") || "none";
const pct = queries.length ? ((handoffs.length / queries.length) * 100).toFixed(1) : "0";
console.log(`Hand-offs: ${handoffs.length} taps on Email/WhatsApp/Call (${pct}% of questions)`);
console.log(`  by channel: ${count(handoffs, "kind")}`);
console.log(`  by reason:  ${count(handoffs, "reason")}   (no_answer = bot found nothing, thumbs_down = rated unhelpful, requested = asked for a person)`);
console.log();

console.log("Most common questions with NO answer (add a synonym, a curated answer or content):");
for (const [q, n] of top(queries.filter((q) => q.outcome === "none").map((q) => q.q))) console.log(`  ${n}×  ${q}`);

console.log("\nQuestions only partly answered (related pages shown):");
for (const [q, n] of top(queries.filter((q) => q.outcome === "related").map((q) => q.q), 10)) console.log(`  ${n}×  ${q}`);

console.log("\nQuestions people took to a person (hand-offs) — the clearest content gaps:");
for (const [q, n] of top(handoffs.filter((h) => h.q).map((h) => h.q), 15)) console.log(`  ${n}×  ${q}`);

console.log("\nMarked unhelpful 👎:");
for (const [q, n] of top(feedback.filter((f) => f.rating === "down").map((f) => `${f.q}${f.url ? `  →  ${f.url}` : ""}`), 15)) console.log(`  ${n}×  ${q}`);

console.log("\nGood candidates for the portal's \"Suggested questions\" (asked more than once and answered):");
const answered = queries.filter((q) => (q.outcome === "answer" || q.outcome === "list") && !/\[(email|number)\]/.test(q.q));
const goodOnes = top(answered.map((q) => q.q), 20).filter(([, n]) => n > 1).slice(0, 10);
if (goodOnes.length === 0) console.log("  (not enough data yet)");
for (const [q, n] of goodOnes) console.log(`  ${n}×  ${q}`);
