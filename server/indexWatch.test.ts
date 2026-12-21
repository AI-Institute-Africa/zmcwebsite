// @vitest-environment node
import { describe, it, expect, vi } from "vitest";
import { checkIndexHealth, createIndexWatcher, indexAgeHours } from "./indexWatch";
import { sendAlertEmail } from "./alerts";

const HOUR = 3_600_000;
const now = Date.parse("2026-12-21T12:00:00Z");
const searchBuiltHoursAgo = (h: number | null) => ({
  status: () => (h === null ? null : { pages: 5, chunks: 9, builtAt: new Date(now - h * HOUR).toISOString() }),
});

describe("index health", () => {
  it("is ok when fresh, stale after the limit, missing without an index", () => {
    expect(checkIndexHealth(searchBuiltHoursAgo(5), 48, now)).toEqual({ state: "ok" });
    expect(checkIndexHealth(searchBuiltHoursAgo(60), 48, now)).toEqual({ state: "stale", ageHours: 60 });
    expect(checkIndexHealth(searchBuiltHoursAgo(null), 48, now)).toEqual({ state: "missing" });
    expect(indexAgeHours("not a date", now)).toBeNull();
  });
});

describe("index watcher", () => {
  it("stays quiet while healthy and emails once a day while unhealthy", async () => {
    const send = vi.fn().mockResolvedValue(true);
    const search = searchBuiltHoursAgo(60);
    const w = createIndexWatcher({ search, send });
    await w.tick(now);
    await w.tick(now + 6 * HOUR);
    expect(send).toHaveBeenCalledTimes(1);
    expect(send.mock.calls[0][0]).toContain("60 hours old");
    await w.tick(now + 25 * HOUR);
    expect(send).toHaveBeenCalledTimes(2);
  });

  it("does not email for a fresh index and re-arms after recovery", async () => {
    const send = vi.fn().mockResolvedValue(true);
    const w = createIndexWatcher({ search: searchBuiltHoursAgo(1), send });
    await w.tick(now);
    expect(send).not.toHaveBeenCalled();
    const missing = createIndexWatcher({ search: searchBuiltHoursAgo(null), send });
    await missing.tick(now);
    expect(send.mock.calls[0][0]).toBe("Search index is missing");
  });
});

describe("sendAlertEmail", () => {
  const env = { SENDPULSE_API_KEY: "k", MAIL_FROM: "bot@zmc.org.zw", COMPLAINT_RECIPIENT: "ops@zmc.org.zw" };

  it("does nothing (and does not throw) when mail is not configured", async () => {
    const f = vi.fn();
    expect(await sendAlertEmail("x", "y", {}, f as any)).toBe(false);
    expect(f).not.toHaveBeenCalled();
  });

  it("sends through SendPulse to the alert recipient", async () => {
    const f = vi.fn().mockResolvedValue({ ok: true });
    expect(await sendAlertEmail("Crawl aborted", "details", { ...env, CHAT_ALERT_RECIPIENT: "chat@zmc.org.zw" }, f as any)).toBe(true);
    const body = JSON.parse(f.mock.calls[0][1].body);
    expect(body.email.subject).toBe("[ZMC chatbot] Crawl aborted");
    expect(body.email.to).toEqual([{ email: "chat@zmc.org.zw" }]);
  });

  it("swallows provider failures", async () => {
    expect(await sendAlertEmail("x", "y", env, vi.fn().mockResolvedValue({ ok: false, status: 500 }) as any)).toBe(false);
    expect(await sendAlertEmail("x", "y", env, vi.fn().mockRejectedValue(new Error("down")) as any)).toBe(false);
  });
});
