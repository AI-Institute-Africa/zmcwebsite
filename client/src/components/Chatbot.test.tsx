import { describe, it, expect, vi, beforeEach } from "vitest";
import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import Chatbot from "./Chatbot";
import { TRAINING_HUB_URL } from "../lib/api";
import { resetFeesCache } from "./chat/fees";
import { renderWithProviders } from "../test/render";

const WAIT = { timeout: 4000 };

describe("Chatbot", () => {
  beforeEach(() => resetFeesCache());

  it("starts closed and shows the Media Hub banner", () => {
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    expect(screen.getByTestId("button-chatbot-toggle")).toHaveAttribute("aria-label", "Open chat assistant");
    const banner = screen.getByTestId("banner-media-hub");
    expect(banner).toHaveAttribute("href", TRAINING_HUB_URL);
  });

  it("opens the chat panel when the toggle is clicked", async () => {
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    expect(screen.getByTestId("button-chatbot-toggle")).toHaveAttribute("aria-label", "Close chat assistant");
    expect(screen.getByText("ZMC Assistant")).toBeInTheDocument();
  });

  it("shows the category menu shortly after opening", async () => {
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await waitFor(() => expect(screen.getByTestId("category-accreditation")).toBeInTheDocument(), WAIT);
  });

  it("responds to a category selection", async () => {
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await waitFor(() => expect(screen.getByTestId("category-accreditation")).toBeInTheDocument(), WAIT);

    await user.click(screen.getByTestId("category-accreditation"));
    await waitFor(() => expect(screen.getByText(/Accreditation of journalists/)).toBeInTheDocument(), WAIT);
  });

  it("responds to a typed message", async () => {
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));

    await user.type(screen.getByTestId("input-chat-message"), "hello");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(
      () => expect(screen.getByText(/Hello! How can I help you today\?/)).toBeInTheDocument(),
      WAIT,
    );
  });

  it("gives a fallback answer for unrecognised input", async () => {
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "zzzzz");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(
      () => expect(screen.getByText(/I can help with Accreditation/)).toBeInTheDocument(),
      WAIT,
    );
  });

  it("clears the chat back to the greeting", async () => {
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "hello");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getByText(/Hello! How can I help you today\?/)).toBeInTheDocument(), WAIT);

    await user.click(screen.getByTestId("button-chatbot-clear"));
    expect(screen.queryByText(/Hello! How can I help you today\?/)).not.toBeInTheDocument();
  });

  it("answers from the search index and opens the result inside the SPA", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValue(
      new Response(
        JSON.stringify({
          confident: true,
          answer: { title: "Vacancies", url: "https://zmc.org.zw/vacancies", source: "website", text: "Current vacancies at the ZMC are listed here." },
          related: [{ title: "Tender notices", url: "https://zmc.org.zw/tenders", source: "website" }],
        }),
        { status: 200 },
      ),
    );
    const onNavigate = vi.fn();
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={onNavigate} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "any jobs at the commission");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getByText(/Current vacancies at the ZMC/)).toBeInTheDocument(), WAIT);

    await user.click(screen.getByText("Open page"));
    expect(onNavigate).toHaveBeenCalledWith("vacancies");

    // The chat is minimised, not lost: a pill brings it back with the conversation intact.
    expect(screen.getByTestId("button-back-to-chat")).toBeInTheDocument();
    await user.click(screen.getByTestId("button-back-to-chat"));
    expect(screen.queryByTestId("button-back-to-chat")).not.toBeInTheDocument();
    expect(screen.getByText(/Current vacancies at the ZMC/)).toBeInTheDocument();
  });

  it("opens Training Hub / document results in a new tab", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValue(
      new Response(
        JSON.stringify({
          confident: true,
          answer: { title: "Courses", url: "https://traininghub.zmc.org.zw/courses", source: "hub", text: "Browse our courses." },
          related: [],
        }),
        { status: 200 },
      ),
    );
    const open = vi.spyOn(window, "open").mockReturnValue(null);
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "online lessons");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getByText("Browse our courses.")).toBeInTheDocument(), WAIT);
    await user.click(screen.getByText("Open in Training Hub"));
    expect(open).toHaveBeenCalledWith("https://traininghub.zmc.org.zw/courses", "_blank", "noopener,noreferrer");
  });

  it("does not treat words like 'which' as a greeting", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValue(
      new Response(JSON.stringify({ confident: false, answer: null, related: [] }), { status: 200 }),
    );
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "which board");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getByText(/I can help with Accreditation/)).toBeInTheDocument(), WAIT);
    expect(screen.queryByText(/Hello! How can I help you today\?/)).not.toBeInTheDocument();
  });

  it("closes with Escape and keeps Send disabled while empty", async () => {
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    expect(screen.getByTestId("button-send-message")).toBeDisabled();
    await user.type(screen.getByTestId("input-chat-message"), "{Escape}");
    expect(screen.getByTestId("button-chatbot-toggle")).toHaveAttribute("aria-label", "Open chat assistant");
  });

  it("answers fee questions from the portal fee schedule", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValue(
      new Response(
        JSON.stringify({ data: { accreditation: { local_new: 25, local_renewal: 25, foreign_new: 99, foreign_renewal: 99 } } }),
        { status: 200 },
      ),
    );
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "accreditation fee");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getByText(/Local journalist: US\$25/)).toBeInTheDocument(), WAIT);
  });

  it("points to the pages instead of guessing when fees cannot be loaded", async () => {
    vi.spyOn(globalThis, "fetch").mockRejectedValue(new TypeError("offline"));
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "registration fee");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getByText(/couldn't load the current fees/)).toBeInTheDocument(), WAIT);
    expect(screen.getByText("Registration page")).toBeInTheDocument();
  });

  it("shows the latest press releases as cards that open the release", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValue(
      new Response(
        JSON.stringify({
          confident: true,
          answer: null,
          related: [],
          list: {
            type: "press",
            label: "press releases",
            listUrl: "https://zmc.org.zw/press-releases",
            items: [
              { title: "Levy guidelines", url: "https://zmc.org.zw/press-releases/2", source: "website", type: "press_release", date: "2026-12-10T08:00:00Z", summary: "Guidelines published." },
              { title: "Journalist safety", url: "https://zmc.org.zw/press-releases/1", source: "website", type: "press_release", date: "2026-11-01T08:00:00Z" },
            ],
          },
        }),
        { status: 200 },
      ),
    );
    const onNavigate = vi.fn();
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={onNavigate} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "latest press releases");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getAllByTestId("chat-card")).toHaveLength(2), WAIT);
    expect(screen.getByText("Press release · 10 Dec 2026")).toBeInTheDocument();
    await user.click(screen.getByText("Levy guidelines"));
    expect(onNavigate).toHaveBeenCalledWith("press-releases/2");
  });

  it("keeps the chat open when a result opens in a new tab", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValue(
      new Response(
        JSON.stringify({ confident: true, answer: { title: "Act", url: "https://zmc.org.zw/documents/zmc-act-chapter-10-35.pdf", source: "document", text: "The ZMC Act." }, related: [] }),
        { status: 200 },
      ),
    );
    vi.spyOn(window, "open").mockReturnValue(null);
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "zmc act");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getByText("The ZMC Act.")).toBeInTheDocument(), WAIT);
    await user.click(screen.getByText("Open document"));
    expect(screen.getByTestId("button-chatbot-toggle")).toHaveAttribute("aria-label", "Close chat assistant");
    expect(screen.queryByTestId("button-back-to-chat")).not.toBeInTheDocument();
  });

  it("logs a 👍 anonymously and offers a human contact after a 👎", async () => {
    const calls: { url: string; body?: string }[] = [];
    vi.spyOn(globalThis, "fetch").mockImplementation((input: any, init?: any) => {
      const url = typeof input === "string" ? input : input.url;
      calls.push({ url, body: init?.body });
      if (url.startsWith("/api/chat/search")) {
        return Promise.resolve(
          new Response(JSON.stringify({ confident: true, answer: { title: "Tenders", url: "https://zmc.org.zw/tenders", source: "website", text: "See current tenders." }, related: [] }), { status: 200 }),
        );
      }
      return Promise.resolve(new Response(null, { status: 204 }));
    });
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "tender information");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getByText("See current tenders.")).toBeInTheDocument(), WAIT);

    await user.click(screen.getByLabelText("Not helpful"));
    const fb = calls.find((c) => c.url === "/api/chat/feedback")!;
    expect(JSON.parse(fb.body!)).toEqual({ query: "tender information", rating: "down", outcome: "answer", url: "https://zmc.org.zw/tenders" });
    expect(screen.getByText("Thanks for the feedback")).toBeInTheDocument();
    await waitFor(() => expect(screen.getByText(/reach the team directly/)).toBeInTheDocument(), WAIT);
    expect(screen.queryByLabelText("Helpful")).not.toBeInTheDocument();
  });

  it("offers 'try asking' chips that ask the question", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValue(
      new Response(
        JSON.stringify({
          confident: true,
          answer: null,
          related: [],
          list: { type: "tender", label: "tenders", listUrl: "https://zmc.org.zw/tenders", items: [], none: true },
        }),
        { status: 200 },
      ),
    );
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await waitFor(() => expect(screen.getByTestId("chat-suggestions")).toBeInTheDocument(), WAIT);
    await user.click(screen.getByText("Open tenders"));
    await waitFor(() => expect(screen.getByText(/no open tenders/)).toBeInTheDocument(), WAIT);
    expect(screen.queryByTestId("chat-suggestions")).not.toBeInTheDocument();
  });

  it("hands over to a person, with the question pre-filled, when nothing is found", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValue(
      new Response(JSON.stringify({ confident: false, answer: null, related: [] }), { status: 200 }),
    );
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "renew my licence quickly");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getByTestId("handoff-email")).toBeInTheDocument(), WAIT);
    expect(decodeURIComponent(screen.getByTestId("handoff-email").getAttribute("href")!)).toContain("renew my licence quickly");
    expect(screen.getByTestId("handoff-whatsapp").getAttribute("href")).toContain("https://wa.me/263719299150");

    // Tapping a channel is counted anonymously (reason + question), and the link itself still works.
    const fetchMock = globalThis.fetch as unknown as ReturnType<typeof vi.fn>;
    fetchMock.mockClear();
    screen.getByTestId("handoff-phone").addEventListener("click", (e) => e.preventDefault());
    await user.click(screen.getByTestId("handoff-phone"));
    const call = fetchMock.mock.calls.find((c: any[]) => String(c[0]).includes("/api/chat/handoff"))!;
    expect(JSON.parse(call[1].body)).toEqual({ kind: "phone", reason: "no_answer", query: "renew my licence quickly" });
  });

  it("shows the team's contact options when the visitor asks for a person", async () => {
    const user = userEvent.setup();
    renderWithProviders(<Chatbot onNavigate={vi.fn()} />);
    await user.click(screen.getByTestId("button-chatbot-toggle"));
    await user.type(screen.getByTestId("input-chat-message"), "can I talk to a person");
    await user.click(screen.getByTestId("button-send-message"));
    await waitFor(() => expect(screen.getByTestId("handoff-phone")).toBeInTheDocument(), WAIT);
  });
});
