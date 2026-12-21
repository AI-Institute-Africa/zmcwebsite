/** "Try asking" chips: one question per line, edited by PR staff in the portal (max 6). */
export function parseSuggestions(text: string, max = 6): string[] {
  const seen = new Set<string>();
  const out: string[] = [];
  for (const line of text.split(/\r?\n/)) {
    const q = line.replace(/\s+/g, " ").trim().slice(0, 80);
    if (q && !seen.has(q.toLowerCase())) {
      seen.add(q.toLowerCase());
      out.push(q);
    }
    if (out.length >= max) break;
  }
  return out;
}
