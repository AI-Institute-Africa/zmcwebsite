import { describe, it, expect, vi, beforeEach } from "vitest";
import { screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import PhotosPage from "./PhotosPage";
import { portalApi } from "../lib/api";
import { renderWithProviders } from "../test/render";

vi.mock("../lib/api", () => ({
  portalApi: {
    getMedia: vi.fn().mockResolvedValue({ data: [] }),
  },
}));

const getMediaMock = portalApi.getMedia as unknown as ReturnType<typeof vi.fn>;

describe("PhotosPage", () => {
  beforeEach(() => {
    getMediaMock.mockReset().mockResolvedValue({ data: [] });
  });

  it("renders the empty gallery state when there is no media", async () => {
    renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

    expect(await screen.findByText("No media available yet")).toBeInTheDocument();
    expect(screen.getByRole("heading", { name: "Gallery" })).toBeInTheDocument();
  });

  it("groups published images into albums by category", async () => {
    getMediaMock.mockResolvedValue({
      data: [
        { id: 1, type: "image", title: "Workshop", description: "A workshop", category: "Events", file_url: "/storage/1.jpg", thumbnail_url: null, published_at: "2024-01-01" },
        { id: 2, type: "image", title: "Event", description: "An event", category: "Events", file_url: "/storage/2.jpg", thumbnail_url: null, published_at: "2024-01-02" },
        { id: 3, type: "video", title: "Clip", file_url: "/storage/clip.mp4", thumbnail_url: "/storage/thumb.jpg", published_at: "2024-01-03" },
      ],
    });

    renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

    expect(await screen.findByTestId("album-card-Events")).toBeInTheDocument();
    expect(await screen.findByTestId("video-card-3")).toBeInTheDocument();
  });

  describe("videos", () => {
    beforeEach(() => {
      window.scrollTo = vi.fn() as unknown as typeof window.scrollTo; // jsdom does not implement it
    });

    const open = async (items: any[], id: number) => {
      getMediaMock.mockResolvedValue({ data: items });
      const user = userEvent.setup();
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await user.click(await screen.findByTestId(`video-card-${id}`));
      return screen.findByTestId("inline-video-player");
    };

    it("plays a YouTube link in an embedded player and uses its thumbnail", async () => {
      const player = await open(
        [{ id: 5, type: "video", title: "Awards", file_url: null, external_url: "https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10", thumbnail_url: null, published_at: "2026-12-01T08:00:00Z" }],
        5,
      );
      const frame = player.querySelector("iframe");
      expect(frame).not.toBeNull();
      expect(frame).toHaveAttribute("src", "https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0");
      expect(player.querySelector("video")).toBeNull();
      expect(screen.getByTestId("video-card-5").querySelector("img")).toHaveAttribute("src", "https://img.youtube.com/vi/dQw4w9WgXcQ/hqdefault.jpg");
    });

    it("plays a youtu.be short link and a Vimeo link in embedded players", async () => {
      const short = await open([{ id: 6, type: "video", title: "Short", external_url: "https://youtu.be/abcdefghijk" }], 6);
      expect(short.querySelector("iframe")).toHaveAttribute("src", expect.stringContaining("/embed/abcdefghijk"));
    });

    it("embeds a Vimeo link", async () => {
      const player = await open([{ id: 7, type: "video", title: "Vimeo", external_url: "https://vimeo.com/123456789" }], 7);
      expect(player.querySelector("iframe")).toHaveAttribute("src", "https://player.vimeo.com/video/123456789");
    });

    it("plays an uploaded video file and shows its first frame when there is no thumbnail", async () => {
      const player = await open(
        [{ id: 8, type: "video", title: "Upload", file_url: "https://portal.test/storage/website/media/a.mp4", thumbnail_url: null, published_at: "2026-12-01T08:00:00Z" }],
        8,
      );
      expect(player.querySelector("video")).toHaveAttribute("src", "https://portal.test/storage/website/media/a.mp4");
      expect(player.querySelector("iframe")).toBeNull();
      const card = screen.getByTestId("video-card-8");
      expect(card.querySelector("img")).toBeNull();
      expect(card.querySelector("video")).toHaveAttribute("src", "https://portal.test/storage/website/media/a.mp4#t=0.5");
    });

    it("plays a bare link to a video file with the normal player", async () => {
      const player = await open([{ id: 9, type: "video", title: "Hosted", file_url: null, external_url: "https://cdn.example.com/clip.mp4" }], 9);
      expect(player.querySelector("video")).toHaveAttribute("src", "https://cdn.example.com/clip.mp4");
    });

    it("formats the date and never shows the word undefined", async () => {
      const player = await open(
        [{ id: 10, type: "video", title: "Dated", file_url: "/storage/c.mp4", thumbnail_url: "/storage/t.jpg", published_at: "2026-12-01T08:00:00Z" }],
        10,
      );
      expect(player).toHaveTextContent("December 1, 2026");
      expect(player).not.toHaveTextContent("undefined");
      expect(screen.getByTestId("video-card-10")).not.toHaveTextContent("undefined");
    });
  });
});
