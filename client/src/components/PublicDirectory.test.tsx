import { describe, it, expect, vi, beforeEach, afterEach } from "vitest";
import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import PublicDirectory from "./PublicDirectory";
import { renderWithProviders } from "../test/render";

vi.mock("../lib/api", () => ({
  portalApi: {
    getAccreditedPractitioners: vi.fn(),
    getRegisteredMediaHouses: vi.fn(),
  },
}));

vi.mock("../lib/pdfExport", () => ({
  exportTableToPdf: vi.fn().mockResolvedValue(undefined),
}));

import { portalApi } from "../lib/api";
import { exportTableToPdf } from "../lib/pdfExport";

const getPractitioners = portalApi.getAccreditedPractitioners as unknown as ReturnType<typeof vi.fn>;
const getMediaHouses = portalApi.getRegisteredMediaHouses as unknown as ReturnType<typeof vi.fn>;
const exportPdf = exportTableToPdf as unknown as ReturnType<typeof vi.fn>;

describe("PublicDirectory", () => {
  beforeEach(() => {
    getPractitioners.mockReset().mockResolvedValue({ data: [], meta: { last_page: 1, total: 0 } });
    getMediaHouses.mockReset().mockResolvedValue({ data: [], meta: { last_page: 1, total: 0 } });
    exportPdf.mockReset().mockResolvedValue(undefined);
  });

  afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
  });

  it("renders the practitioners variant heading with no legacy list button", async () => {
    renderWithProviders(<PublicDirectory variant="practitioners" />);

    expect(screen.getByRole("heading", { name: "Accredited Media Practitioners" })).toBeInTheDocument();
    expect(screen.queryByTestId("button-download-legacy-list")).not.toBeInTheDocument();
    expect(screen.getByTestId("button-export-pdf-practitioners")).toBeInTheDocument();
    await screen.findByText("No records to display yet");
  });

  it("renders the media houses variant with CSV and PDF export buttons", async () => {
    renderWithProviders(<PublicDirectory variant="mediahouses" />);

    expect(screen.getByRole("heading", { name: "Registered Media Houses" })).toBeInTheDocument();
    expect(screen.getByTestId("button-export-csv-mediahouses")).toBeInTheDocument();
    expect(screen.queryByTestId("button-download-legacy-list")).not.toBeInTheDocument();
    expect(screen.getByTestId("button-export-pdf-mediahouses")).toBeInTheDocument();
    await screen.findByText("No records to display yet");
  });

  it("downloads an Excel-compatible CSV of all matching media houses", async () => {
    const NativeURL = globalThis.URL;
    const createObjectURL = vi.fn((_blob: Blob) => "blob:registered-media-houses");
    const revokeObjectURL = vi.fn();
    vi.stubGlobal("URL", Object.assign(class extends NativeURL {}, { createObjectURL, revokeObjectURL }));
    const click = vi.spyOn(HTMLAnchorElement.prototype, "click").mockImplementation(() => undefined);
    getMediaHouses.mockResolvedValue({
      data: [{ organisation_name: "ZMC News", province: "Harare", website: "zmc.org.zw" }],
      meta: { last_page: 1, total: 1 },
    });

    const user = userEvent.setup();
    renderWithProviders(<PublicDirectory variant="mediahouses" />);
    await screen.findByTestId("directory-table-mediahouses");

    await user.click(screen.getByTestId("button-export-csv-mediahouses"));

    await waitFor(() => expect(createObjectURL).toHaveBeenCalledTimes(1));
    expect(createObjectURL.mock.calls[0][0]).toBeInstanceOf(Blob);
    expect((createObjectURL.mock.calls[0][0] as Blob).type).toBe("text/csv;charset=utf-8");
    expect(click).toHaveBeenCalledTimes(1);
  });

  it("shows only the requested media house columns and links website or social details", async () => {
    getMediaHouses.mockResolvedValue({
      data: [
        {
          organisation_name: "ZMC News",
          registration_no: "ZMC-MH-001",
          province: "Harare",
          website: "zmcnews.co.zw",
          issued_at: "2024-02-03",
          expires_at: "2027-02-03",
        },
        {
          organisation_name: "Bulawayo Media",
          province: "Bulawayo",
          social_media: "https://instagram.com/byomedia",
        },
      ],
      meta: { last_page: 1, total: 2 },
    });

    renderWithProviders(<PublicDirectory variant="mediahouses" />);

    const table = await screen.findByTestId("directory-table-mediahouses");
    expect(Array.from(table.querySelectorAll("thead th")).map((th) => th.textContent)).toEqual([
      "Media House",
      "Registration Number",
      "Province",
      "Website/Social Media",
      "Expires On",
    ]);
    expect(screen.getByTestId("directory-row-0")).toHaveTextContent("03 Feb 2027");
    expect(screen.getByTestId("directory-row-0")).toHaveTextContent("ZMC-MH-001");
    expect(screen.getByRole("link", { name: "zmcnews.co.zw" })).toHaveAttribute(
      "href",
      "https://zmcnews.co.zw/",
    );
    expect(screen.getByRole("link", { name: "https://instagram.com/byomedia" })).toBeInTheDocument();
    const user = userEvent.setup();
    await user.click(screen.getByTestId("button-export-pdf-mediahouses"));
    await waitFor(() => expect(exportPdf).toHaveBeenCalledTimes(1));
    expect(exportPdf).toHaveBeenCalledWith(
      expect.objectContaining({
        columns: [
          { header: "Media House", key: "mediaHouse" },
          { header: "Registration Number", key: "registrationNumber" },
          { header: "Province", key: "province" },
          { header: "Website/Social Media", key: "website" },
          { header: "Expires On", key: "expiresOn" },
        ],
      }),
    );
  });

  it("renders practitioner rows with the requested public fields", async () => {
    getPractitioners.mockResolvedValue({
      data: [
        {
          full_name: "Tendai Moyo",
          category: "Journalist",
          region: "Local",
          country: "Zimbabwean",
          expires_at: "2027-06-30",
        },
      ],
      meta: { last_page: 1, total: 1 },
    });

    renderWithProviders(<PublicDirectory variant="practitioners" />);

    const table = await screen.findByTestId("directory-table-practitioners");
    expect(Array.from(table.querySelectorAll("thead th")).map((th) => th.textContent)).toEqual([
      "Name", "Category", "Region", "Country", "Valid Until",
    ]);
    expect(screen.getByTestId("directory-row-0")).toHaveTextContent("Tendai Moyo");
    expect(screen.getByTestId("directory-row-0")).toHaveTextContent("Journalist");
    expect(screen.getByTestId("directory-row-0")).toHaveTextContent("Local");
    expect(screen.getByTestId("directory-row-0")).toHaveTextContent("Zimbabwean");
    expect(screen.getByTestId("directory-row-0")).toHaveTextContent("30 Jun 2027");
    expect(screen.getByTestId("button-export-csv-practitioners")).toBeInTheDocument();
    expect(screen.queryByText("Accreditation Number")).not.toBeInTheDocument();
    expect(screen.queryByText("Job Title")).not.toBeInTheDocument();
    expect(screen.getByText("1 record")).toBeInTheDocument();
  });

  it("shows an error state when the directory fails to load", async () => {
    getPractitioners.mockRejectedValue(new Error("Service unavailable"));

    renderWithProviders(<PublicDirectory variant="practitioners" />);

    const alert = await screen.findByRole("alert");
    expect(alert).toHaveTextContent("Directory unavailable");
    expect(alert).toHaveTextContent("Service unavailable");
  });

  it("shows the empty search state when no records match", async () => {
    const user = userEvent.setup();
    renderWithProviders(<PublicDirectory variant="practitioners" />);
    await screen.findByText("No records to display yet");

    await user.type(screen.getByTestId("input-directory-search-practitioners"), "Nobody");

    await waitFor(() =>
      expect(getPractitioners).toHaveBeenLastCalledWith(
        expect.objectContaining({ search: "Nobody", page: 1 }),
      ),
    );
  });

  it("paginates to the next page of records", async () => {
    getPractitioners.mockResolvedValue({
      data: [{ full_name: "Page One Person" }],
      meta: { last_page: 2, total: 30 },
    });

    const user = userEvent.setup();
    renderWithProviders(<PublicDirectory variant="practitioners" />);
    await screen.findByTestId("directory-table-practitioners");
    await new Promise((resolve) => setTimeout(resolve, 450));

    await user.click(screen.getByRole("button", { name: "Next" }));

    expect(await screen.findByText("Page 2 of 2")).toBeInTheDocument();
    expect(getPractitioners).toHaveBeenLastCalledWith(expect.objectContaining({ page: 2 }));
  });

  it("reports an export error when there are no records", async () => {
    const user = userEvent.setup();
    renderWithProviders(<PublicDirectory variant="practitioners" />);
    await screen.findByText("No records to display yet");

    await user.click(screen.getByTestId("button-export-pdf-practitioners"));

    expect(await screen.findByTestId("text-export-error")).toHaveTextContent("There are no records to export.");
    expect(exportPdf).not.toHaveBeenCalled();
  });

  it("exports the current records to PDF", async () => {
    getPractitioners.mockResolvedValue({
      data: [{ full_name: "Exportable Person", expires_at: "2099-01-01T00:00:00Z" }],
      meta: { last_page: 1, total: 1 },
    });

    const user = userEvent.setup();
    renderWithProviders(<PublicDirectory variant="practitioners" />);
    await screen.findByTestId("directory-table-practitioners");

    await user.click(screen.getByTestId("button-export-pdf-practitioners"));

    await waitFor(() => expect(exportPdf).toHaveBeenCalledTimes(1));
    expect(exportPdf).toHaveBeenCalledWith(
      expect.objectContaining({ filename: "accredited-media-practitioners.pdf" }),
    );
  });
});
