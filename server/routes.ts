import type { Express } from "express";
import { createServer, type Server } from "http";
import { storage } from "./storage";
import { insertSubscriberSchema, complaintSchema, type ComplaintInput } from "@shared/schema";
import { fromZodError } from "zod-validation-error";
import { createSearchService, type SearchService } from "./search";
import { indexAgeHours } from "./indexWatch";
import { HANDOFF_KINDS, HANDOFF_REASONS, createChatLogger, type ChatLogger, type ChatOutcome } from "./chatLog";

const SENDPULSE_URL = "https://api.sendpulse.com/smtp/emails";

// ---------------------------------------------------------------------------
// Email
// ---------------------------------------------------------------------------
async function sendComplaintEmail(complaint: ComplaintInput): Promise<void> {
  const apiKey = process.env.SENDPULSE_API_KEY;
  const fromEmail = process.env.MAIL_FROM;
  const recipient = process.env.COMPLAINT_RECIPIENT;

  if (!apiKey || !fromEmail || !recipient) {
    throw new Error("Mail service is not configured on the server.");
  }

  const attachmentNames = complaint.attachments?.length
    ? `\nSupporting Documents (${complaint.attachments.length}):\n${complaint.attachments
        .map((a) => `  - ${a.filename}`)
        .join("\n")}`
    : "";

  const text = [
    `A new media complaint has been submitted on the ZMC website.`,
    ``,
    `Submitted: ${new Date().toLocaleString()}`,
    `Complainant Name: ${complaint.name}`,
    `Complainant Email: ${complaint.email}`,
    `Evidence Link: ${complaint.evidenceLink || "None provided"}`,
    attachmentNames,
    ``,
    `Complaint Description:`,
    complaint.description,
  ].join("\n");

  const res = await fetch(SENDPULSE_URL, {
    method: "POST",
    headers: {
      Authorization: `Bearer ${apiKey}`,
      "Content-Type": "application/json",
    },
    body: JSON.stringify({
      email: {
        subject: `Media Complaint from ${complaint.name}`,
        text,
        from: { email: fromEmail },
        to: [{ email: recipient }],
        attachments_binary: Object.fromEntries(
          (complaint.attachments || []).map((a) => [a.filename, a.content]),
        ),
      },
    }),
  });

  if (!res.ok) {
    const detail = (await res.text().catch(() => "")) || res.statusText;
    console.error(`SendPulse error ${res.status}: ${detail}`);
    throw new Error("The email provider rejected the request.");
  }
}

// ---------------------------------------------------------------------------
// Routes
// ---------------------------------------------------------------------------
const CHAT_MAX_QUERY = 200;
const CHAT_RATE_LIMIT = 30; // requests per minute per IP

/** Tiny in-memory per-IP limiter (single PM2 process, so no shared store needed). */
function createRateLimiter(limit: number, windowMs = 60_000) {
  const hits = new Map<string, { count: number; reset: number }>();
  return (ip: string): boolean => {
    const now = Date.now();
    if (hits.size > 5000) hits.forEach((v, k) => v.reset < now && hits.delete(k));
    const entry = hits.get(ip);
    if (!entry || entry.reset < now) {
      hits.set(ip, { count: 1, reset: now + windowMs });
      return true;
    }
    entry.count += 1;
    return entry.count <= limit;
  };
}

export async function registerRoutes(
  httpServer: Server,
  app: Express,
  chatSearch: SearchService = createSearchService(),
  chatLog: ChatLogger = createChatLogger(),
): Promise<Server> {
  // ---- Chatbot search (index built by script/crawl.ts) ----------------------
  const allowChat = createRateLimiter(CHAT_RATE_LIMIT);

  app.get("/api/chat/search", (req, res) => {
    if (!allowChat(req.ip || "unknown")) {
      return res.status(429).json({ message: "Too many questions. Please wait a moment." });
    }
    const q = typeof req.query.q === "string" ? req.query.q.trim().slice(0, CHAT_MAX_QUERY) : "";
    if (!q) return res.status(400).json({ message: "Missing question." });
    const result = chatSearch.search(q);
    if (!result) return res.status(503).json({ message: "Search index is not available yet." });
    const outcome: ChatOutcome = result.list
      ? result.list.none
        ? "none"
        : "list"
      : result.confident && result.answer
        ? "answer"
        : result.related.length
          ? "related"
          : "none";
    chatLog.logQuery(q, outcome, result.answer?.url);
    res.set("Cache-Control", "no-store");
    return res.json(result);
  });

  app.post("/api/chat/feedback", (req, res) => {
    if (!allowChat(req.ip || "unknown")) return res.status(429).json({ message: "Too many requests." });
    const { query, rating, outcome, url } = req.body ?? {};
    const outcomes = ["answer", "list", "related", "none", "fallback"];
    if (typeof query !== "string" || !query.trim() || (rating !== "up" && rating !== "down") || !outcomes.includes(outcome)) {
      return res.status(400).json({ message: "Invalid feedback." });
    }
    chatLog.logFeedback({ query, rating, outcome, url: typeof url === "string" ? url : undefined });
    return res.status(204).end();
  });

  app.post("/api/chat/handoff", (req, res) => {
    if (!allowChat(req.ip || "unknown")) return res.status(429).json({ message: "Too many requests." });
    const { kind, reason, query } = req.body ?? {};
    if (!HANDOFF_KINDS.includes(kind) || !HANDOFF_REASONS.includes(reason)) {
      return res.status(400).json({ message: "Invalid hand-off." });
    }
    chatLog.logHandoff({ kind, reason, query: typeof query === "string" ? query : undefined });
    return res.status(204).end();
  });

  app.get("/api/chat/status", (_req, res) => {
    const status = chatSearch.status();
    if (!status) return res.status(503).json({ message: "Search index is not available yet." });
    const ageHours = indexAgeHours(status.builtAt);
    return res.json({ ...status, ageHours: ageHours === null ? null : Math.round(ageHours * 10) / 10, stale: ageHours !== null && ageHours > 48 });
  });

  // ---- Newsletter ---------------------------------------------------------
  app.post("/api/subscribe", async (req, res) => {
    const parsed = insertSubscriberSchema.safeParse(req.body);
    if (!parsed.success) {
      return res.status(400).json({ message: fromZodError(parsed.error).toString() });
    }
    const existing = await storage.getSubscriberByEmail(parsed.data.email);
    if (existing) {
      return res.status(200).json({ alreadySubscribed: true, subscriber: existing });
    }
    const subscriber = await storage.createSubscriber(parsed.data);
    return res.status(201).json({ alreadySubscribed: false, subscriber });
  });

  // ---- Complaints ---------------------------------------------------------
  app.post("/api/complaints", async (req, res) => {
    const parsed = complaintSchema.safeParse(req.body);
    if (!parsed.success) {
      return res.status(400).json({ message: fromZodError(parsed.error).toString() });
    }
    try {
      await sendComplaintEmail(parsed.data);
      return res.status(200).json({ success: true });
    } catch (err: any) {
      console.error("Failed to send complaint email:", err);
      return res.status(500).json({ message: err.message || "Failed to send complaint email." });
    }
  });

  return httpServer;
}
