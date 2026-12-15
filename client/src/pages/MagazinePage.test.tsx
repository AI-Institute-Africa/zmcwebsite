import { describe, it, expect, vi, beforeEach } from "vitest";
import { screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import MagazinePage from "./MagazinePage";
import { renderWithProviders } from "../test/render";

vi.mock("../lib/api", () => ({
  portalApi: { getMagazine: vi.fn() },
}));

import { portalApi } from "../lib/api";

const getMagazine = portalApi.getMagazine as unknown as ReturnType<typeof vi.fn>;

describe("MagazinePage", () => {
  beforeEach(() => {
    getMagazine.mockReset().mockResolvedValue({ data: [] });
  });

  it("renders the coming-soon message and contact CTA when no edition is published", async () => {
    const onNavigate = vi.fn();
    const user = userEvent.setup();
    renderWithProviders(<MagazinePage onNavigate={onNavigate} />);

    expect(await screen.findByTestId("text-magazine-title")).toHaveTextContent("ZMC Magazine Coming Soon");
    expect(screen.getByTestId("text-magazine-message")).toBeInTheDocument();

    await user.click(screen.getByTestId("button-contact-magazine"));
    expect(onNavigate).toHaveBeenCalledWith("contact");
  });

  it("shows a loading state before the editions arrive", () => {
    getMagazine.mockReturnValue(new Promise(() => {}));
    renderWithProviders(<MagazinePage onNavigate={vi.fn()} />);
    expect(screen.getByTestId("magazine-loading")).toBeInTheDocument();
    expect(screen.queryByTestId("text-magazine-title")).not.toBeInTheDocument();
  });

  it("lists published editions with cover, date, read and download links", async () => {
    getMagazine.mockResolvedValue({
      data: [
        {
          id: 4,
          title: "ZMC Magazine",
          issue_label: "Issue 3 - December 2026",
          description: "Highlights of the year.",
          cover_url: "https://portal.test/storage/c.jpg",
          file_url: "https://portal.test/storage/m.pdf",
          size_label: "4.2 MB",
          published_at: "2026-12-01T08:00:00Z",
        },
      ],
    });
    renderWithProviders(<MagazinePage onNavigate={vi.fn()} />);

    const card = await screen.findByTestId("magazine-issue-4");
    expect(card).toHaveTextContent("ZMC Magazine");
    expect(card).toHaveTextContent("Issue 3 - December 2026");
    expect(card).toHaveTextContent("December 1, 2026");
    expect(screen.getByAltText("Cover of ZMC Magazine, Issue 3 - December 2026")).toHaveAttribute("src", "https://portal.test/storage/c.jpg");
    expect(screen.getByTestId("magazine-read-4")).toHaveAttribute("href", "https://portal.test/storage/m.pdf");
    expect(screen.getByTestId("magazine-download-4")).toHaveTextContent("Download PDF (4.2 MB)");
    expect(screen.queryByTestId("text-magazine-title")).not.toBeInTheDocument();
  });

  it("offers a read-online link, and no PDF download, for an edition that only has a link", async () => {
    getMagazine.mockResolvedValue({
      data: [{ id: 9, title: "Online Edition", external_url: "https://issuu.com/zmc/docs/x", cover_url: null, file_url: null }],
    });
    renderWithProviders(<MagazinePage onNavigate={vi.fn()} />);

    const read = await screen.findByTestId("magazine-read-9");
    expect(read).toHaveAttribute("href", "https://issuu.com/zmc/docs/x");
    expect(read).toHaveTextContent("Read online");
    expect(screen.queryByTestId("magazine-download-9")).not.toBeInTheDocument();
  });

  it("falls back to the coming-soon card if the editions cannot be loaded", async () => {
    getMagazine.mockRejectedValue(new Error("offline"));
    renderWithProviders(<MagazinePage onNavigate={vi.fn()} />);
    expect(await screen.findByTestId("text-magazine-title")).toBeInTheDocument();
  });
});
