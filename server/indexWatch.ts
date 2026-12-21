import type { SearchService } from "./search";

export type IndexHealth = { state: "ok" } | { state: "stale"; ageHours: number } | { state: "missing" };

export function indexAgeHours(builtAt: string, now = Date.now()): number | null {
  const t = Date.parse(builtAt);
  return Number.isNaN(t) ? null : Math.max(0, (now - t) / 3_600_000);
}

export function checkIndexHealth(search: Pick<SearchService, "status">, maxAgeHours: number, now = Date.now()): IndexHealth {
  const status = search.status();
  if (!status) return { state: "missing" };
  const age = indexAgeHours(status.builtAt, now);
  return age !== null && age > maxAgeHours ? { state: "stale", ageHours: Math.round(age) } : { state: "ok" };
}

interface WatchOptions {
  search: Pick<SearchService, "status">;
  send: (subject: string, text: string) => Promise<unknown>;
  /** The nightly crawl runs at 02:00; two missed nights is worth an email. */
  maxAgeHours?: number;
  /** While unhealthy, email at most this often. */
  repeatHours?: number;
}

/** Emails when the chat index is missing or too old; stays quiet while healthy. */
export function createIndexWatcher({ search, send, maxAgeHours = 48, repeatHours = 24 }: WatchOptions) {
  let lastAlert = 0;
  return {
    async tick(now = Date.now()): Promise<IndexHealth> {
      const health = checkIndexHealth(search, maxAgeHours, now);
      if (health.state === "ok") {
        lastAlert = 0;
        return health;
      }
      if (now - lastAlert >= repeatHours * 3_600_000) {
        lastAlert = now;
        await send(
          health.state === "missing" ? "Search index is missing" : `Search index is ${health.ageHours} hours old`,
          health.state === "missing"
            ? "The chatbot has no search index, so it can only give its built-in answers.\n\nRun the crawler (npm run crawl) or check the zmc-crawler PM2 job and crawl-report.json."
            : `The chatbot's search index was last built ${health.ageHours} hours ago (limit ${maxAgeHours}). Answers about news, tenders and vacancies may be out of date.\n\nCheck the zmc-crawler PM2 job (pm2 logs zmc-crawler) and crawl-report.json.`,
        );
      }
      return health;
    },
  };
}

/** Check once shortly after start-up, then every few hours. */
export function startIndexWatch(options: WatchOptions & { intervalHours?: number; startDelayMinutes?: number }): () => void {
  const watcher = createIndexWatcher(options);
  const run = () => void watcher.tick().catch((e) => console.error("[index-watch]", e));
  const first = setTimeout(run, (options.startDelayMinutes ?? 10) * 60_000);
  const timer = setInterval(run, (options.intervalHours ?? 6) * 3_600_000);
  first.unref?.();
  timer.unref?.();
  return () => {
    clearTimeout(first);
    clearInterval(timer);
  };
}
