import { useCallback, useEffect, useRef, useState } from "react";
import { TRAINING_HUB_URL } from "../../lib/api";
import { ChatSearchError, searchChat, sendFeedback, sendHandoff, urlToTarget } from "../../lib/chatLinks";
import type { WebsiteSettings } from "../../lib/websiteSettings";
import { categoryContent, type Category } from "./content";
import { feesMessage, loadFees } from "./fees";
import { handoffMessage } from "./handoff";
import { MAIN_MENU, feeChoice, getLocalIntent, isFeeRequest } from "./intents";
import { answerMessage, listMessage, relatedMessage } from "./records";
import { parseSuggestions } from "./suggestions";
import type { CategoryKey, FeeKind, FeedbackOutcome, HandoffReason, Message } from "./types";

const STORAGE_KEY = "zmc-chat-v1";
const REPLY_DELAY_MS = 400;
const MENU_DELAY_MS = 300;

function loadSavedMessages(): Message[] | null {
  try {
    const raw = sessionStorage.getItem(STORAGE_KEY);
    const parsed = raw ? JSON.parse(raw) : null;
    return Array.isArray(parsed) && parsed.length > 0 ? parsed : null;
  } catch {
    return null;
  }
}

const sleep = (ms: number) => new Promise((r) => window.setTimeout(r, ms));

interface Options {
  /** Changes when the UI language changes: the conversation restarts. */
  lang: unknown;
  settings: WebsiteSettings;
  categoryLabels: Record<CategoryKey, string>;
  onNavigate: (page: string) => void;
}

/** All chat behaviour (state, replies, search, persistence). The component only renders. */
export function useChat({ lang, settings, categoryLabels, onNavigate }: Options) {
  const [isOpen, setIsOpen] = useState(false);
  const [messages, setMessages] = useState<Message[]>(() => loadSavedMessages() ?? []);
  const [typing, setTyping] = useState(false);
  const [input, setInput] = useState("");
  const [showMenu, setShowMenu] = useState(false);
  /** The panel was minimised to follow a link: show a "Back to chat" pill. */
  const [resumable, setResumable] = useState(false);

  const messagesEndRef = useRef<HTMLDivElement>(null);
  const inputRef = useRef<HTMLInputElement>(null);
  const toggleRef = useRef<HTMLButtonElement>(null);
  const prevLangRef = useRef(lang);
  const pendingTimeouts = useRef<number[]>([]);
  const menuTimeoutRef = useRef<number | null>(null);
  const abortRef = useRef<AbortController | null>(null);
  const runIdRef = useRef(0);

  const greeting: Message = { type: "bot", content: settings.chatbot_welcome };

  const scheduleMenu = () => {
    if (menuTimeoutRef.current) clearTimeout(menuTimeoutRef.current);
    setShowMenu(false);
    menuTimeoutRef.current = window.setTimeout(() => setShowMenu(true), MENU_DELAY_MS);
  };

  /** Stop anything in flight (timers, requests, typing indicator). */
  const cancelPending = () => {
    pendingTimeouts.current.forEach((id) => clearTimeout(id));
    pendingTimeouts.current = [];
    runIdRef.current += 1;
    abortRef.current?.abort();
    setTyping(false);
  };

  // Replace the placeholder greeting when the PR-managed text arrives, but
  // never wipe a conversation the user has already started.
  useEffect(() => {
    setMessages((prev) => (prev.length <= 1 ? [greeting] : prev));
    scheduleMenu();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [settings.chatbot_welcome]);

  useEffect(() => {
    if (prevLangRef.current !== lang) {
      setMessages([greeting]);
      scheduleMenu();
      prevLangRef.current = lang;
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [lang]);

  useEffect(
    () => () => {
      pendingTimeouts.current.forEach((id) => clearTimeout(id));
      abortRef.current?.abort();
      if (menuTimeoutRef.current) clearTimeout(menuTimeoutRef.current);
    },
    [],
  );

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView?.({ behavior: "smooth" });
  }, [messages, typing]);

  useEffect(() => {
    try {
      sessionStorage.setItem(STORAGE_KEY, JSON.stringify(messages.slice(-40)));
    } catch {
      /* private mode / quota */
    }
  }, [messages]);

  useEffect(() => {
    if (isOpen) {
      setResumable(false);
      inputRef.current?.focus();
    }
  }, [isOpen]);

  const closeChat = () => {
    setIsOpen(false);
    setResumable(false);
    toggleRef.current?.focus();
  };

  const clearChat = () => {
    cancelPending();
    try {
      sessionStorage.removeItem(STORAGE_KEY);
    } catch {
      /* private mode */
    }
    setMessages([greeting]);
    setResumable(false);
    scheduleMenu();
    setInput("");
  };

  // ---- replies -------------------------------------------------------------

  /** Instant reply (after the short "typing" pause). */
  const pushBot = (msg: Message) => {
    const id = window.setTimeout(() => {
      setMessages((prev) => [...prev, msg]);
      pendingTimeouts.current = pendingTimeouts.current.filter((t) => t !== id);
    }, REPLY_DELAY_MS);
    pendingTimeouts.current.push(id);
  };

  /** Reply that needs a request: shows the typing indicator until it resolves. */
  const respondAsync = async (produce: (signal: AbortSignal) => Promise<Message>) => {
    cancelPending();
    const runId = runIdRef.current;
    const controller = new AbortController();
    abortRef.current = controller;
    setShowMenu(false);
    setTyping(true);
    try {
      const [reply] = await Promise.all([produce(controller.signal), sleep(REPLY_DELAY_MS)]);
      if (runId !== runIdRef.current) return;
      setMessages((prev) => [...prev, reply]);
    } catch {
      /* aborted: a newer question or Clear took over */
    } finally {
      if (runId === runIdRef.current) setTyping(false);
    }
  };

  const showFees = (kind: FeeKind) => respondAsync(async () => feesMessage(kind, await loadFees()));

  const searchReply = async (message: string, signal: AbortSignal): Promise<Message> => {
    const fallback: Message = {
      type: "bot",
      content: settings.chatbot_fallback,
      actions: [MAIN_MENU],
      link: { label: "Contact Us", page: "contact" },
    };
    // Nothing found: offer a person, with the question already filled in.
    const noAnswer = (): Message => ({
      ...handoffMessage(message, settings, settings.chatbot_fallback, "no_answer"),
      feedback: { query: message, outcome: "none" },
    });
    try {
      const result = await searchChat(message, signal);
      const withFeedback = (msg: Message, outcome: FeedbackOutcome, url?: string): Message => ({ ...msg, feedback: { query: message, outcome, url } });
      if (result.list) return withFeedback(listMessage(result.list), result.list.none ? "none" : "list", result.list.listUrl);
      if (result.confident && result.answer) return withFeedback(answerMessage(result.answer, result.related), "answer", result.answer.url);
      if (result.related.length > 0) return withFeedback(relatedMessage(result.related), "related", result.related[0].url);
      return noAnswer();
    } catch (err) {
      if ((err as Error).name === "AbortError") throw err;
      const tooFast = err instanceof ChatSearchError && err.status === 429;
      return {
        ...fallback,
        content: tooFast
          ? "You're asking quite quickly — please wait a moment and try again."
          : `${settings.chatbot_fallback}\n\n(I couldn't reach the search service just now.)`,
        actions: [{ label: "Try again", value: `retry:${message}`, icon: "link" }, MAIN_MENU],
      };
    }
  };

  const runSearch = (message: string) => respondAsync((signal) => searchReply(message, signal));

  // ---- user actions --------------------------------------------------------

  const selectCategory = (cat: Category) => {
    setShowMenu(false);
    setMessages((prev) => [...prev, { type: "user", content: categoryLabels[cat.key] }]);
    pushBot(categoryContent(cat.key, settings));
  };

  const handleAction = (value: string) => {
    if (value === "menu") {
      setShowMenu(true);
      pushBot({ type: "bot", content: "Here are the main categories — pick one to continue." });
    } else if (value.startsWith("fees:")) {
      setMessages((prev) => [...prev, { type: "user", content: "View Fees" }]);
      void showFees(value.split(":")[1] as FeeKind);
    } else if (value.startsWith("retry:")) {
      void runSearch(value.slice("retry:".length));
    } else if (value.startsWith("cat:")) {
      pushBot(categoryContent(value.split(":")[1] as CategoryKey, settings));
    }
  };

  /** Ask a question as if the visitor had typed it (also used by the "try asking" chips). */
  const ask = (raw: string) => {
    const text = raw.trim();
    if (!text) return;
    setMessages((prev) => [...prev, { type: "user", content: text }]);
    setShowMenu(false);

    const intent = getLocalIntent(text, settings);
    if (!intent) {
      void runSearch(text);
    } else if (isFeeRequest(intent)) {
      if (intent.fees === "ask") {
        cancelPending();
        pushBot(feeChoice());
      } else {
        void showFees(intent.fees);
      }
    } else {
      cancelPending();
      pushBot(intent);
    }
  };

  const sendMessage = () => {
    const text = input.trim();
    if (!text) return;
    setInput("");
    ask(text);
  };

  const handleKeyDown = (e: React.KeyboardEvent) => {
    if (e.key === "Enter" && !e.nativeEvent.isComposing) {
      e.preventDefault();
      sendMessage();
    }
  };

  /**
   * Open a search-result URL. Site pages open in the SPA, so the chat is minimised
   * (with a "Back to chat" pill); files and the Training Hub open in a new tab and
   * the conversation stays where it is.
   */
  const openLink = useCallback(
    (url: string) => {
      const target = urlToTarget(url);
      if (target.kind === "internal") {
        onNavigate(target.page);
        setIsOpen(false);
        setResumable(true);
      } else {
        window.open(target.url, "_blank", "noopener,noreferrer");
      }
    },
    [onNavigate],
  );

  /** Open a curated link ("media-hub" is the external Training Hub). */
  const openPage = (page: string) => {
    if (page === "media-hub") {
      window.open(TRAINING_HUB_URL, "_blank", "noopener,noreferrer");
      return;
    }
    onNavigate(page);
    setIsOpen(false);
    setResumable(true);
  };

  /** 👍 / 👎 on a search-based answer: logged anonymously; 👎 offers a human contact. */
  const rate = (index: number, rating: "up" | "down") => {
    const fb = messages[index]?.feedback;
    if (!fb || fb.given) return;
    setMessages((prev) => prev.map((m, i) => (i === index && m.feedback ? { ...m, feedback: { ...m.feedback, given: rating } } : m)));
    sendFeedback({ query: fb.query, rating, outcome: fb.outcome, url: fb.url });
    if (rating === "down") {
      pushBot(handoffMessage(fb.query, settings, "Thanks for letting me know — you can reach the team directly.", "thumbs_down"));
    }
  };

  return {
    isOpen,
    setIsOpen,
    messages,
    typing,
    input,
    setInput,
    showMenu,
    messagesEndRef,
    inputRef,
    toggleRef,
    clearChat,
    closeChat,
    selectCategory,
    handleAction,
    sendMessage,
    handleKeyDown,
    openLink,
    openPage,
    rate,
    resumable,
    resume: () => setIsOpen(true),
    ask,
    trackHandoff: (kind: "email" | "whatsapp" | "phone", handoff: { reason: HandoffReason; query: string }) =>
      sendHandoff({ kind, reason: handoff.reason, query: handoff.query || undefined }),
    suggestions: parseSuggestions(settings.chatbot_suggestions),
  };
}
