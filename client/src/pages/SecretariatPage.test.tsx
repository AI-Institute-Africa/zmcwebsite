import { describe, it, expect, vi } from "vitest";
import { screen, waitFor } from "@testing-library/react";
import SecretariatPage from "./SecretariatPage";
import { renderWithProviders } from "../test/render";
import { portalApi } from "../lib/api";

describe("SecretariatPage", () => {
  it("renders profiles managed by the Portal and the organogram download", async () => {
    vi.spyOn(portalApi, "getWebsitePeople").mockResolvedValue({
      data: [
        { id: 1, name: "Rudo Moyo", position: "Executive Secretary", image_url: "/storage/website/people/executive.jpg" },
        { id: 2, name: "Tendai Ncube", position: "Principal Director" },
        { id: 3, name: "Nyasha Dube", position: "Director", department: "Media Development" },
        { id: 4, name: "Kudakwashe Banda", position: "Manager", department: "Communications and PR" },
      ],
    });

    renderWithProviders(<SecretariatPage onNavigate={vi.fn()} />);

    await waitFor(() => expect(screen.getByText("Rudo Moyo")).toBeInTheDocument());
    expect(screen.getByText("Tendai Ncube")).toBeInTheDocument();
    expect(screen.getByText("Nyasha Dube")).toBeInTheDocument();
    expect(screen.getByText("Kudakwashe Banda")).toBeInTheDocument();
    expect(screen.getByTestId("button-download-organogram")).toHaveAttribute(
      "href",
      "/documents/zmc-organogram.pdf",
    );
  });

  it("does not show the built-in placeholder cards alongside Portal-managed profiles", async () => {
    vi.spyOn(portalApi, "getWebsitePeople").mockResolvedValue({
      data: [
        { id: 3, name: "Nyasha Dube", position: "Director", department: "Media Development", tier: 3 },
        { id: 4, name: "Kudakwashe Banda", position: "Manager", department: "Communications and PR", tier: 4 },
      ],
    });

    renderWithProviders(<SecretariatPage onNavigate={vi.fn()} />);

    await waitFor(() => expect(screen.getByText("Nyasha Dube")).toBeInTheDocument());
    // Built-in defaults for the same roles must be gone, not duplicated.
    expect(screen.queryByText("Legal and Corporate Affairs")).not.toBeInTheDocument();
    expect(screen.queryByText("Public Information Compliance and Promotion")).not.toBeInTheDocument();
    expect(screen.queryByText("Procurement")).not.toBeInTheDocument();
    expect(screen.getAllByText("Kudakwashe Banda")).toHaveLength(1);
  });

  it("shows personal photos when the Portal provides them, otherwise the ZMC logo", async () => {
    vi.spyOn(portalApi, "getWebsitePeople").mockResolvedValue({
      data: [
        { id: 1, name: "Rudo Moyo", position: "Executive Secretary", image_url: "/storage/website/people/executive.jpg" },
        { id: 3, name: "Nyasha Dube", position: "Director", tier: 3 },
      ],
    });

    renderWithProviders(<SecretariatPage onNavigate={vi.fn()} />);

    await waitFor(() => expect(screen.getByText("Nyasha Dube")).toBeInTheDocument());
    expect(screen.getByAltText("Rudo Moyo")).toHaveAttribute(
      "src",
      "https://portal.zmc.org.zw/storage/website/people/executive.jpg",
    );
    // Nyasha has no photo, so the card falls back to the Commission logo.
    expect(screen.getByAltText("Zimbabwe Media Commission logo")).toBeInTheDocument();
  });

  it("falls back to the built-in cards when the Portal has no profiles", async () => {
    const spy = vi.spyOn(portalApi, "getWebsitePeople").mockResolvedValue({ data: [] });

    renderWithProviders(<SecretariatPage onNavigate={vi.fn()} />);

    // Wait for the fetch to settle (cards remount on state change), then assert on the final render.
    await waitFor(() => expect(spy).toHaveBeenCalled());
    await waitFor(() => {
      expect(screen.getByText("Legal and Corporate Affairs")).toBeInTheDocument();
      expect(screen.getByText("Procurement")).toBeInTheDocument();
    });
  });
});
