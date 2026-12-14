import { describe, it, expect, vi, beforeEach } from "vitest";
import { screen } from "@testing-library/react";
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
});
