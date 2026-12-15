import { describe, it, expect, vi, beforeEach } from "vitest";
import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { Router, Route } from "wouter";
import { memoryLocation } from "wouter/memory-location";
import PressReleasesPage from "./PressReleasesPage";
import { renderWithProviders } from "../test/render";
import { LanguageProvider } from "../i18n/LanguageContext";

vi.mock("../lib/api", () => ({
  portalApi: {
    getNews: vi.fn(),
    getNotices: vi.fn(),
    getSingleRecord: vi.fn(),
  },
  portalAssetUrl: (path: string | null | undefined) => (path ? `https://portal.test/${path}` : ""),
}));

import { portalApi } from "../lib/api";

const getNews = portalApi.getNews as unknown as ReturnType<typeof vi.fn>;
const getNotices = portalApi.getNotices as unknown as ReturnType<typeof vi.fn>;
const getSingleRecord = portalApi.getSingleRecord as unknown as ReturnType<typeof vi.fn>;

function renderDetail(path: string) {
  const location = memoryLocation({ path, record: true });
  return render(
    <LanguageProvider>
      <Router hook={location.hook}>
        <Route path="/press-releases/:id" component={() => <PressReleasesPage onNavigate={vi.fn()} />} />
      </Router>
    </LanguageProvider>,
  );
}

describe("PressReleasesPage", () => {
  beforeEach(() => {
    getNews.mockReset().mockResolvedValue({ data: [] });
    getNotices.mockReset().mockResolvedValue({ data: [] });
    getSingleRecord.mockReset();
  });

  it("renders the list of releases with category badges and no legacy copy", async () => {
    getNews.mockResolvedValue({
      data: [
        {
          id: 1,
          title: "ZMC Statement on Media Freedom",
          category: "Statement",
          excerpt: "A short summary of the statement.",
          created_at: "2024-01-02T00:00:00Z",
          image_path: "uploads/banner.jpg",
        },
      ],
    });

    renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);

    expect(await screen.findByText("ZMC Statement on Media Freedom")).toBeInTheDocument();
    expect(screen.getByTestId("release-card-1")).toBeInTheDocument();
    expect(screen.getByText("Statement")).toBeInTheDocument();
    const img = screen.getByAltText("ZMC Statement on Media Freedom");
    expect(img).toHaveAttribute("src", "https://portal.test/uploads/banner.jpg");
    expect(screen.queryByText(/Read Full Release/i)).not.toBeInTheDocument();
  });

  it("shows a thumbnail strip on a card when the release has several pictures", async () => {
    getNews.mockResolvedValue({
      data: [
        {
          id: 3,
          title: "Many Pictures",
          image_path: "p/1.jpg",
          image_paths: ["p/1.jpg", "p/2.jpg", "p/3.jpg"],
        },
      ],
    });
    renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);
    const strip = await screen.findByTestId("release-pictures-3");
    const thumbs = strip.querySelectorAll("img");
    expect(thumbs).toHaveLength(2);
    expect(thumbs[0]).toHaveAttribute("src", "https://portal.test/p/2.jpg");
    expect(screen.queryByText(/^\+\d+$/)).not.toBeInTheDocument();
  });

  it("shows a +N count on the last thumbnail when a card has more pictures than fit", async () => {
    const paths = Array.from({ length: 10 }, (_, i) => `p/${i + 1}.jpg`);
    getNews.mockResolvedValue({ data: [{ id: 4, title: "Ten Pictures", image_path: paths[0], image_paths: paths }] });
    renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);
    const strip = await screen.findByTestId("release-pictures-4");
    expect(strip.querySelectorAll("img")).toHaveLength(4);
    // 9 extra pictures, 3 shown plainly, so the 4th thumbnail stands for the remaining 6.
    expect(screen.getByText("+6")).toBeInTheDocument();
  });

  it("shows no thumbnail strip for a release with a single picture", async () => {
    getNews.mockResolvedValue({ data: [{ id: 9, title: "One Picture", image_path: "p/1.jpg", image_paths: ["p/1.jpg"] }] });
    renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);
    expect(await screen.findByTestId("release-card-9")).toBeInTheDocument();
    expect(screen.queryByTestId("release-pictures-9")).not.toBeInTheDocument();
  });

  it("derives an excerpt from the body when none is provided", async () => {
    getNews.mockResolvedValue({
      data: [{ id: 2, title: "Body Only", body: "Hello <b>world</b> from ZMC" }],
    });
    renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);
    expect(await screen.findByText("Hello world from ZMC")).toBeInTheDocument();
  });

  it("trims a cut-off excerpt back to a whole word with an ellipsis", async () => {
    // The excerpt field stops at 160 characters, so it can end mid-word ("Central Int").
    const cutOff =
      "The Zimbabwe Media Commission is strengthening its institutional capacity through an Enterprise Risk Management training workshop facilitated by the Central Int";
    expect(cutOff.length).toBeGreaterThanOrEqual(150);
    getNews.mockResolvedValue({ data: [{ id: 12, title: "Cut Off", excerpt: cutOff }] });
    renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);
    const card = await screen.findByTestId("release-card-12");
    expect(card).toHaveTextContent("facilitated by the Central…");
    expect(card).not.toHaveTextContent("Central Int");
  });

  it("leaves a complete excerpt untouched", async () => {
    getNews.mockResolvedValue({ data: [{ id: 13, title: "Complete", excerpt: "A full sentence that ends properly." }] });
    renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);
    expect(await screen.findByText("A full sentence that ends properly.")).toBeInTheDocument();
  });

  it("opens a release from the keyboard (Enter) and exposes the card as a link", async () => {
    getNews.mockResolvedValue({ data: [{ id: 14, title: "Keyboard Release" }] });
    const user = userEvent.setup();
    const { history } = renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);
    const card = await screen.findByRole("link", { name: /Read press release: Keyboard Release/ });
    card.focus();
    await user.keyboard("{Enter}");
    expect(history.at(-1)).toBe("/press-releases/14");
  });

  it("renders the notices section from the notices feed, newest first", async () => {
    getNotices.mockResolvedValue({
      data: [
        { id: 10, title: "Older Notice", published_at: "2024-01-01T00:00:00Z" },
        { id: 11, title: "Newer Notice", notice_category: "Award", published_at: "2024-05-01T00:00:00Z" },
      ],
    });
    renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);

    expect(await screen.findByTestId("notices-section")).toBeInTheDocument();
    expect(screen.getByTestId("notice-card-11")).toBeInTheDocument();
    expect(screen.getByTestId("notice-card-10")).toBeInTheDocument();
    const cards = screen.getAllByTestId(/notice-card-/);
    expect(cards[0]).toHaveTextContent("Newer Notice");
  });

  it("navigates to a release detail when a card is clicked", async () => {
    getNews.mockResolvedValue({ data: [{ id: 7, title: "Clickable" }] });
    const user = userEvent.setup();
    const { history } = renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);
    await user.click(await screen.findByTestId("release-card-7"));
    expect(history.at(-1)).toBe("/press-releases/7");
  });

  it("shows the empty state when there are no releases", async () => {
    renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);
    expect(await screen.findByText("No Press Releases Yet")).toBeInTheDocument();
  });

  it("falls back to the empty state when the news feed fails", async () => {
    getNews.mockRejectedValue(new Error("offline"));
    renderWithProviders(<PressReleasesPage onNavigate={vi.fn()} />);
    expect(await screen.findByText("No Press Releases Yet")).toBeInTheDocument();
  });

  it("renders a full press release detail view", async () => {
    getSingleRecord.mockResolvedValue({
      id: 5,
      title: "Full Release Title",
      category: "Press Release",
      body: "Paragraph one.\n\nParagraph two.",
      created_at: "2024-02-03T00:00:00Z",
      author_name: "ZMC",
    });

    renderDetail("/press-releases/5");

    expect(await screen.findByText("Full Release Title")).toBeInTheDocument();
    expect(getSingleRecord).toHaveBeenCalledWith("news", "5");
    expect(screen.getByText(/Paragraph one\./)).toBeInTheDocument();
    expect(screen.getByText(/Paragraph two\./)).toBeInTheDocument();
    expect(screen.getByText("Back to Releases")).toBeInTheDocument();
    expect(screen.queryByText(/Read Full Release/i)).not.toBeInTheDocument();
  });

  it("puts every attached picture in one slider at the top, with arrows and a counter", async () => {
    getSingleRecord.mockResolvedValue({
      id: 6,
      title: "Multi-picture Release",
      body: "<p>Text</p>",
      created_at: "2024-02-03T00:00:00Z",
      image_path: "content/news/hero.jpg",
      image_paths: ["content/news/hero.jpg", "content/news/two.jpg", "content/news/three.jpg"],
    });

    renderDetail("/press-releases/6");

    const slider = await screen.findByTestId("press-release-pictures");
    const pictures = slider.querySelectorAll("img");
    expect(pictures).toHaveLength(3);
    expect(pictures[0]).toHaveAttribute("src", "https://portal.test/content/news/hero.jpg");
    expect(pictures[2]).toHaveAttribute("src", "https://portal.test/content/news/three.jpg");
    expect(screen.getByTestId("slider-counter")).toHaveTextContent("1 / 3");
    expect(screen.getByTestId("slider-prev")).toBeDisabled();

    const user = userEvent.setup();
    await user.click(screen.getByTestId("slider-next"));
    expect(screen.getByTestId("slider-counter")).toHaveTextContent("2 / 3");
    expect(screen.getByTestId("slider-prev")).toBeEnabled();
    await user.click(screen.getByTestId("slider-next"));
    expect(screen.getByTestId("slider-next")).toBeDisabled();
  });

  it("opens a full-size viewer when a slider picture is clicked and closes it with Escape", async () => {
    getSingleRecord.mockResolvedValue({
      id: 7,
      title: "Lightbox Release",
      body: "<p>Text</p>",
      created_at: "2024-02-03T00:00:00Z",
      image_path: "content/news/hero.jpg",
      image_paths: ["content/news/hero.jpg", "content/news/two.jpg"],
    });
    renderDetail("/press-releases/7");
    const user = userEvent.setup();

    await user.click(await screen.findByTestId("press-release-pictures-slide-0"));
    const viewer = screen.getByTestId("picture-lightbox");
    expect(viewer.querySelector("img")).toHaveAttribute("src", "https://portal.test/content/news/hero.jpg");

    await user.click(screen.getByTestId("lightbox-next"));
    expect(viewer.querySelector("img")).toHaveAttribute("src", "https://portal.test/content/news/two.jpg");

    await user.keyboard("{Escape}");
    expect(screen.queryByTestId("picture-lightbox")).not.toBeInTheDocument();
  });

  it("shows a single picture without arrows or counter", async () => {
    getSingleRecord.mockResolvedValue({
      id: 8,
      title: "Single Picture",
      body: "<p>Text</p>",
      created_at: "2024-02-03T00:00:00Z",
      image_path: "content/news/hero.jpg",
      image_paths: ["content/news/hero.jpg"],
    });
    renderDetail("/press-releases/8");
    expect(await screen.findByText("Single Picture")).toBeInTheDocument();
    expect(screen.getByTestId("press-release-pictures").querySelectorAll("img")).toHaveLength(1);
    expect(screen.queryByTestId("slider-next")).not.toBeInTheDocument();
    expect(screen.queryByTestId("slider-counter")).not.toBeInTheDocument();
  });

  it("keeps pictures placed inside the article text separate from the top slider", async () => {
    getSingleRecord.mockResolvedValue({
      id: 16,
      title: "Inline And Slider",
      body: '<p>Before.</p><p><img src="https://portal.test/storage/inline.png" alt="Inline photo" class="zmc-img-center zmc-img-l"></p><p>After.</p>',
      created_at: "2024-02-03T00:00:00Z",
      image_path: "content/news/hero.jpg",
      image_paths: ["content/news/hero.jpg", "content/news/two.jpg"],
    });
    renderDetail("/press-releases/16");

    const slider = await screen.findByTestId("press-release-pictures");
    expect(slider.querySelectorAll("img")).toHaveLength(2);
    const inline = screen.getByAltText("Inline photo");
    expect(slider.contains(inline)).toBe(false);
    expect(inline.closest(".article-body")).not.toBeNull();
    expect(screen.getByTestId("slider-counter")).toHaveTextContent("1 / 2");
  });

  it("opens pictures from the article text in the full-size viewer", async () => {
    getSingleRecord.mockResolvedValue({
      id: 17,
      title: "Inline Viewer",
      body: '<p><img src="https://portal.test/storage/a.png" alt="First inline"></p><p>Text</p><p><img src="https://portal.test/storage/b.png" alt="Second inline"></p>',
      created_at: "2024-02-03T00:00:00Z",
    });
    renderDetail("/press-releases/17");
    const user = userEvent.setup();

    await user.click(await screen.findByAltText("First inline"));
    const viewer = screen.getByTestId("picture-lightbox");
    expect(viewer.querySelector("img")).toHaveAttribute("src", "https://portal.test/storage/a.png");

    await user.click(screen.getByTestId("lightbox-next"));
    expect(viewer.querySelector("img")).toHaveAttribute("src", "https://portal.test/storage/b.png");

    await user.click(screen.getByTestId("lightbox-close"));
    expect(screen.queryByTestId("picture-lightbox")).not.toBeInTheDocument();
  });

  it("keeps the position/size classes of pictures placed inside the text", async () => {
    getSingleRecord.mockResolvedValue({
      id: 15,
      title: "Positioned Pictures",
      body: '<p>Intro <img src="https://portal.test/storage/a.png" alt="Team" class="zmc-img-left zmc-img-m"> text.</p>',
      created_at: "2024-02-03T00:00:00Z",
    });
    renderDetail("/press-releases/15");
    const picture = await screen.findByAltText("Team");
    expect(picture).toHaveClass("zmc-img-left");
    expect(picture).toHaveClass("zmc-img-m");
  });

  it("shows a not-found message when a release cannot be loaded", async () => {
    getSingleRecord.mockRejectedValue(new Error("Failed to load press release"));
    renderDetail("/press-releases/999");
    await waitFor(() => expect(screen.getByText("Failed to load press release")).toBeInTheDocument());
    // Back is always present, in every render state, and returns to the list — not "Back to Home".
    expect(screen.getByText("Back to Releases")).toBeInTheDocument();
    expect(screen.getByTestId("button-back-releases")).toBeInTheDocument();
    expect(screen.queryByText("Back to Home")).not.toBeInTheDocument();
  });

  it("shows a back link to releases while loading", () => {
    getSingleRecord.mockReturnValue(new Promise(() => {})); // never resolves -> stays loading
    renderDetail("/press-releases/5");
    expect(screen.getByText("Back to Releases")).toBeInTheDocument();
    expect(screen.getByText("Loading release...")).toBeInTheDocument();
  });

  it("back to releases navigates to the press releases list", async () => {
    getSingleRecord.mockRejectedValue(new Error("Failed to load press release"));
    const location = memoryLocation({ path: "/press-releases/999", record: true });
    render(
      <LanguageProvider>
        <Router hook={location.hook}>
          <Route path="/press-releases/:id" component={() => <PressReleasesPage onNavigate={vi.fn()} />} />
        </Router>
      </LanguageProvider>,
    );
    await waitFor(() => expect(screen.getByText("Failed to load press release")).toBeInTheDocument());
    const user = userEvent.setup();
    await user.click(screen.getByTestId("button-back-releases"));
    expect(location.history.at(-1)).toBe("/press-releases");
  });
});
