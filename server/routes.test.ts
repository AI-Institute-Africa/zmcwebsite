// @vitest-environment node
import { describe, it, expect, beforeEach, afterEach, vi } from "vitest";
import express from "express";
import { createServer, type Server } from "http";
import type { AddressInfo } from "net";
import { registerRoutes } from "./routes";
import { sanitizeQuery } from "./chatLog";

let httpServer: Server;
let baseUrl: string;

const realFetch = globalThis.fetch;

/** Mock only outgoing SendPulse calls, delegating local test requests to real fetch. */
function mockSendPulse(response: Response) {
  const spy = vi.spyOn(globalThis, "fetch").mockImplementation((input: any, init?: any) => {
    const url = typeof input === "string" ? input : input?.url ?? String(input);
    if (url.includes("sendpulse.com")) return Promise.resolve(response);
    return realFetch(input, init);
  });
  return spy;
}

async function startServer() {
  const app = express();
  app.use(express.json());
  httpServer = createServer(app);
  await registerRoutes(httpServer, app);
  await new Promise<void>((resolve) => httpServer.listen(0, "127.0.0.1", resolve));
  const { port } = httpServer.address() as AddressInfo;
  baseUrl = `http://127.0.0.1:${port}`;
}

beforeEach(async () => {
  await startServer();
});

afterEach(async () => {
  await new Promise<void>((resolve) => httpServer.close(() => resolve()));
});

describe("POST /api/subscribe", () => {
  it("creates a new subscriber and returns 201", async () => {
    const res = await fetch(`${baseUrl}/api/subscribe`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ fullName: "New Person", email: "new-person@example.com" }),
    });
    expect(res.status).toBe(201);
    const body = await res.json();
    expect(body.alreadySubscribed).toBe(false);
    expect(body.subscriber.email).toBe("new-person@example.com");
  });

  it("returns 200 and alreadySubscribed for a duplicate email", async () => {
    const payload = { fullName: "Dup", email: "duplicate@example.com" };
    await fetch(`${baseUrl}/api/subscribe`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });
    const res = await fetch(`${baseUrl}/api/subscribe`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });
    expect(res.status).toBe(200);
    expect((await res.json()).alreadySubscribed).toBe(true);
  });

  it("rejects an invalid payload with 400", async () => {
    const res = await fetch(`${baseUrl}/api/subscribe`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ fullName: "X", email: "bad" }),
    });
    expect(res.status).toBe(400);
    expect(typeof (await res.json()).message).toBe("string");
  });
});

describe("POST /api/complaints", () => {
  const validComplaint = {
    name: "Jane Doe",
    email: "jane@example.com",
    description: "A sufficiently detailed complaint about media conduct.",
  };

  it("rejects an invalid payload with 400", async () => {
    const res = await fetch(`${baseUrl}/api/complaints`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ name: "J" }),
    });
    expect(res.status).toBe(400);
    expect(typeof (await res.json()).message).toBe("string");
  });

  it("returns 500 when the mail service is not configured", async () => {
    vi.stubEnv("SENDPULSE_API_KEY", "");
    vi.stubEnv("MAIL_FROM", "");
    vi.stubEnv("COMPLAINT_RECIPIENT", "");
    const res = await fetch(`${baseUrl}/api/complaints`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(validComplaint),
    });
    expect(res.status).toBe(500);
    expect((await res.json()).message).toMatch(/not configured/i);
    vi.unstubAllEnvs();
  });

  it("sends the complaint email and returns success when configured", async () => {
    vi.stubEnv("SENDPULSE_API_KEY", "test-key");
    vi.stubEnv("MAIL_FROM", "from@example.com");
    vi.stubEnv("COMPLAINT_RECIPIENT", "to@example.com");

    const fetchSpy = mockSendPulse({
      ok: true,
      status: 200,
      text: async () => "",
    } as Response);

    const res = await fetch(`${baseUrl}/api/complaints`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        ...validComplaint,
        evidenceLink: "https://example.com/evidence",
        attachments: [{ filename: "evidence.pdf", content: "base64data" }],
      }),
    });

    expect(res.status).toBe(200);
    expect(await res.json()).toEqual({ success: true });
    const sendpulseCalls = fetchSpy.mock.calls.filter(([u]: any[]) =>
      String(u).includes("sendpulse.com"),
    );
    expect(sendpulseCalls).toHaveLength(1);
    const [url, options] = sendpulseCalls[0] as [string, any];
    expect(url).toBe("https://api.sendpulse.com/smtp/emails");
    expect(options.headers.Authorization).toBe("Bearer test-key");
    const sent = JSON.parse(options.body);
    expect(sent.email.to[0].email).toBe("to@example.com");
    expect(sent.email.from.email).toBe("from@example.com");
    expect(sent.email.attachments_binary).toEqual({ "evidence.pdf": "base64data" });
    expect(sent.email.text).toContain("jane@example.com");
    vi.unstubAllEnvs();
  });

  it("returns 500 when the email provider rejects the request", async () => {
    vi.stubEnv("SENDPULSE_API_KEY", "test-key");
    vi.stubEnv("MAIL_FROM", "from@example.com");
    vi.stubEnv("COMPLAINT_RECIPIENT", "to@example.com");

    vi.spyOn(globalThis, "fetch").mockImplementation((input: any, init?: any) => {
      const url = typeof input === "string" ? input : input?.url ?? String(input);
      if (url.includes("sendpulse.com")) {
        return Promise.resolve({
          ok: false,
          status: 502,
          statusText: "Bad Gateway",
          text: async () => "upstream error",
        } as Response);
      }
      return realFetch(input, init);
    });

    const res = await fetch(`${baseUrl}/api/complaints`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(validComplaint),
    });
    expect(res.status).toBe(500);
    expect((await res.json()).message).toMatch(/email provider rejected/i);
    vi.unstubAllEnvs();
  });
});

describe("chat search routes", () => {
  it("validates input, serves results and reports a missing index", async () => {
    const stub = {
      search: (q: string) => (q === "none" ? null : { confident: true, answer: { title: "T", url: "https://zmc.org.zw/contact", source: "website" as const, text: "x" }, related: [] }),
      status: () => ({ pages: 1, chunks: 2, builtAt: "now" }),
    };
    await new Promise<void>((resolve) => httpServer.close(() => resolve()));
    const app = express();
    app.use(express.json());
    httpServer = createServer(app);
    const logged: any[] = [];
    const log = { logQuery: (...a: any[]) => logged.push(['q', ...a]), logFeedback: (e: any) => logged.push(['f', e]), logHandoff: (e: any) => logged.push(['h', e]) };
    await registerRoutes(httpServer, app, stub, log);
    await new Promise<void>((resolve) => httpServer.listen(0, "127.0.0.1", resolve));
    const base = `http://127.0.0.1:${(httpServer.address() as AddressInfo).port}`;

    expect((await fetch(`${base}/api/chat/search`)).status).toBe(400);
    expect((await fetch(`${base}/api/chat/search?q=none`)).status).toBe(503);
    const ok = await fetch(`${base}/api/chat/search?q=contact`);
    expect(ok.status).toBe(200);
    expect((await ok.json()).answer.url).toBe("https://zmc.org.zw/contact");
    expect(await (await fetch(`${base}/api/chat/status`)).json()).toMatchObject({ pages: 1, chunks: 2 });
    expect(logged[0]).toEqual(['q', 'contact', 'answer', 'https://zmc.org.zw/contact']);

    const post = (body: unknown) =>
      fetch(`${base}/api/chat/feedback`, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body) });
    expect((await post({ query: "jobs", rating: "up", outcome: "list" })).status).toBe(204);
    expect((await post({ query: "jobs", rating: "meh", outcome: "list" })).status).toBe(400);
    expect((await post({ rating: "up", outcome: "list" })).status).toBe(400);
    expect(logged.at(-1)).toEqual(['f', { query: "jobs", rating: "up", outcome: "list", url: undefined }]);

    const handoff = (body: unknown) =>
      fetch(`${base}/api/chat/handoff`, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body) });
    expect((await handoff({ kind: "whatsapp", reason: "no_answer", query: "renew licence" })).status).toBe(204);
    expect(logged.at(-1)).toEqual(['h', { kind: "whatsapp", reason: "no_answer", query: "renew licence" }]);
    expect((await handoff({ kind: "fax", reason: "no_answer" })).status).toBe(400);
    expect((await handoff({ kind: "email", reason: "because" })).status).toBe(400);
  });

  it("uses live press releases when search has no index or press records", async () => {
    await new Promise<void>((resolve) => httpServer.close(() => resolve()));
    const app = express();
    app.use(express.json());
    httpServer = createServer(app);
    const noPressRecords = {
      search: () => ({ confident: false, answer: null, related: [], list: { type: "press" as const, label: "press releases", listUrl: "https://zmc.org.zw/press-releases", items: [], none: true } }),
      status: () => null,
    };
    await registerRoutes(httpServer, app, noPressRecords);
    await new Promise<void>((resolve) => httpServer.listen(0, "127.0.0.1", resolve));
    const base = `http://127.0.0.1:${(httpServer.address() as AddressInfo).port}`;

    const fetchSpy = vi.spyOn(globalThis, "fetch").mockImplementation((input: any, init?: any) => {
      const url = typeof input === "string" ? input : input?.url ?? String(input);
      if (url === "https://portal.zmc.org.zw/api/v1/news?limit=3") {
        return Promise.resolve(new Response(JSON.stringify({ data: [{
          id: 14,
          title: "A New Digital Chapter",
          body: "<p>Latest <strong>news</strong>.</p><script>bad()</script>",
          published_at: "2026-12-18T10:00:00Z",
        }] }), { status: 200, headers: { "Content-Type": "application/json" } }));
      }
      return realFetch(input, init);
    });

    const res = await fetch(`${base}/api/chat/search?q=Latest%20press%20releases`);
    expect(res.status).toBe(200);
    const result = await res.json();
    expect(result.list.items[0]).toMatchObject({
      title: "A New Digital Chapter",
      url: "https://zmc.org.zw/press-releases/14",
      summary: "Latest news.",
    });
    expect(fetchSpy).toHaveBeenCalledWith("https://portal.zmc.org.zw/api/v1/news?limit=3", expect.anything());
    fetchSpy.mockRestore();
  });
});

describe("chat log privacy", () => {
  it("strips emails and phone numbers and caps length", () => {
    expect(sanitizeQuery("email me at jane@example.com or call +263 77 123 4567")).toBe("email me at [email] or call [number]");
    expect(sanitizeQuery("x".repeat(500))).toHaveLength(200);
  });
});
