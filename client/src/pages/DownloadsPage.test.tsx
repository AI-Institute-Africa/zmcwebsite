import { describe, it, expect, vi, beforeEach } from "vitest";
import { screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import DownloadsPage from "./DownloadsPage";
import { renderWithProviders } from "../test/render";

vi.mock("../lib/api", () => ({
  portalApi: { getDownloads: vi.fn() },
}));

import { portalApi } from "../lib/api";

const getDownloads = portalApi.getDownloads as unknown as ReturnType<typeof vi.fn>;

const doc = (over: Record<string, unknown>) => ({
  id: 1,
  title: "A Document",
  description: "About it",
  category: "legislation",
  category_label: "Legislation",
  file_url: "/documents/a.pdf",
  format: "PDF",
  size_label: "1.3 MB",
  ...over,
});

describe("DownloadsPage", () => {
  beforeEach(() => {
    getDownloads.mockReset().mockResolvedValue({ data: [] });
  });

  it("lists the documents the portal returns, grouped by category in display order", async () => {
    getDownloads.mockResolvedValue({
      data: [
        doc({ id: 1, title: "ZMC Act", category: "legislation" }),
        doc({ id: 2, title: "Form AP1", category: "registration_accreditation_forms", category_label: "Registration & Accreditation Forms", file_url: "/documents/ap1.doc", format: "DOC", size_label: "38 KB" }),
        doc({ id: 3, title: "Uploaded Report", category: "legislation", file_url: "https://portal.test/storage/content/downloads/r.pdf" }),
      ],
    });
    renderWithProviders(<DownloadsPage onNavigate={vi.fn()} />);

    await screen.findByTestId("download-item-0-0"); // wait for the documents, not just the page shell
    const titles = screen.getAllByRole("heading", { level: 3 }).map((h) => h.textContent);
    expect(titles.indexOf("Registration & Accreditation Forms")).toBeLessThan(titles.indexOf("Legislation"));

    // forms group is first (index 0), legislation second
    expect(screen.getByTestId("download-item-0-0")).toHaveTextContent("Form AP1");
    expect(screen.getByTestId("download-item-0-0")).toHaveTextContent("DOC | 38 KB");
    expect(screen.getByTestId("download-item-1-0")).toHaveTextContent("ZMC Act");
    expect(screen.getByTestId("download-item-1-1")).toHaveAttribute("href", "https://portal.test/storage/content/downloads/r.pdf");
  });

  it("shows what the portal has, so a document removed in the portal disappears from the page", async () => {
    getDownloads.mockResolvedValue({ data: [doc({ id: 5, title: "Only Document" })] });
    renderWithProviders(<DownloadsPage onNavigate={vi.fn()} />);

    expect(await screen.findByText("Only Document")).toBeInTheDocument();
    expect(screen.queryByText("Registration of a Mass Media Service - Form AP1")).not.toBeInTheDocument();
    expect(screen.queryByRole("heading", { name: "Registration & Accreditation Forms" })).not.toBeInTheDocument();
  });

  it("shows an empty message when every document has been removed or hidden", async () => {
    renderWithProviders(<DownloadsPage onNavigate={vi.fn()} />);
    expect(await screen.findByTestId("downloads-empty")).toHaveTextContent("No documents available yet");
    expect(screen.queryByText("Registration of a Mass Media Service - Form AP1")).not.toBeInTheDocument();
  });

  it("shows a loading state first", () => {
    getDownloads.mockReturnValue(new Promise(() => {}));
    renderWithProviders(<DownloadsPage onNavigate={vi.fn()} />);
    expect(screen.getByTestId("downloads-loading")).toBeInTheDocument();
  });

  it("falls back to the built-in document list only if the portal cannot be reached", async () => {
    getDownloads.mockRejectedValue(new Error("offline"));
    renderWithProviders(<DownloadsPage onNavigate={vi.fn()} />);

    expect(await screen.findByRole("heading", { name: "Registration & Accreditation Forms" })).toBeInTheDocument();
    expect(screen.getByRole("heading", { name: "Legislation" })).toBeInTheDocument();
    expect(screen.getByTestId("download-item-0-0")).toHaveTextContent("Registration of a Mass Media Service");
  });

  it("handles a document with no file yet and with missing size/format", async () => {
    getDownloads.mockResolvedValue({ data: [doc({ id: 7, title: "Coming Soon Doc", file_url: null, format: null, size_label: null, description: "" })] });
    renderWithProviders(<DownloadsPage onNavigate={vi.fn()} />);
    const row = await screen.findByTestId("download-item-0-0");
    expect(row.tagName).toBe("BUTTON");
    expect(row).not.toHaveTextContent("undefined");
    expect(row).not.toHaveTextContent("null");
  });

  it("navigates to contact from the help CTA", async () => {
    const onNavigate = vi.fn();
    const user = userEvent.setup();
    renderWithProviders(<DownloadsPage onNavigate={onNavigate} />);

    await user.click(await screen.findByTestId("button-contact-downloads"));

    expect(onNavigate).toHaveBeenCalledWith("contact");
  });
});
