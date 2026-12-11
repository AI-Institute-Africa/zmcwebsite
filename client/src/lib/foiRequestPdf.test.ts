import { describe, it, expect, vi, beforeEach } from "vitest";

const state = {
  text: [] as string[],
  tables: [] as Array<{ body: unknown[][] }>,
  save: vi.fn(),
  autoPrint: vi.fn(),
  pages: 1,
};

vi.mock("jspdf", () => {
  class MockJsPDF {
    internal = { pageSize: { getWidth: () => 595, getHeight: () => 842 } };
    lastAutoTable = { finalY: 100 };
    setFont = vi.fn();
    setFontSize = vi.fn();
    setTextColor = vi.fn();
    setPage = vi.fn();
    addPage = () => {
      state.pages += 1;
    };
    getNumberOfPages = () => state.pages;
    splitTextToSize = (s: string) => [s];
    text = (t: string | string[]) => {
      state.text.push(Array.isArray(t) ? t.join("\n") : t);
    };
    save = state.save;
    autoPrint = state.autoPrint;
    output = () => "blob:pdf";
  }
  return { jsPDF: MockJsPDF };
});

vi.mock("jspdf-autotable", () => ({
  autoTable: (_doc: unknown, opts: { body: unknown[][] }) => {
    state.tables.push(opts);
  },
}));

import { downloadRequestFormPdf, generateRequestFormPdf, printRequestFormPdf, requestFormFilename } from "./foiRequestPdf";
import { formForTarget, type FormState } from "./foiRequestForm";

const form = (target: "zmc" | "other", patch: Partial<FormState> = {}): FormState => ({
  ...formForTarget(target),
  ...(target === "other" ? { entityName: "Ministry of Health and Child Care" } : {}),
  surname: "Moyo",
  forenames: "Tendai",
  title: "Ms",
  idNumber: "63-123456A78",
  postalAddress: "P.O. Box 1, Harare",
  email: "tendai@example.com",
  details: "Minutes of the 2025 board meetings.",
  accessMethod: "Copy the images",
  signedAt: "Harare",
  signed: target === "zmc",
  ...patch,
});

const cellText = (c: unknown) => (typeof c === "string" ? c : (c as { content: string }).content);
const allCells = () => state.tables.flatMap((t) => t.body.flat().map(cellText));

describe("foiRequestPdf", () => {
  beforeEach(() => {
    state.text = [];
    state.tables = [];
    state.pages = 1;
    state.save.mockReset();
    state.autoPrint.mockReset();
  });

  it("lays out the gazette heading and the applicant's particulars", async () => {
    await generateRequestFormPdf(form("other"), { today: new Date(2026, 11, 3) });
    expect(state.text).toEqual(expect.arrayContaining(["FIRST SCHEDULE (Section 8)", "REQUEST FORM", "ZIMBABWE MEDIA COMMISSION", "REQUEST FOR ACCESS TO INFORMATION"]));
    const cells = allCells();
    expect(cells).toEqual(expect.arrayContaining(["Moyo", "Tendai", "Ms", "63-123456A78", "tendai@example.com"]));
    expect(cells).toContain("To: The Information Officer\nFor: Ministry of Health and Child Care");
    expect(cells).toContain("Minutes of the 2025 board meetings.");
  });

  it("marks only the chosen method of access with an X next to it", async () => {
    await generateRequestFormPdf(form("other"));
    const imagesRow = state.tables.find((t) => t.body[1]?.some((c) => cellText(c) === "Copy the images"))!;
    expect(imagesRow.body[1].map(cellText)).toEqual(["View the images", "", "Copy the images", "X", "Transcription of the images", ""]);
    expect(allCells().filter((c) => c === "X")).toHaveLength(1);
  });

  it("leaves the signature blank for other entities and shows the e-signature for ZMC", async () => {
    await generateRequestFormPdf(form("other"), { today: new Date(2026, 11, 3) });
    expect(state.text).toContain("Signed at Harare this 3rd day of December 2026");
    expect(state.text.some((t) => t.startsWith("Signed electronically"))).toBe(false);
    expect(state.text.some((t) => t.includes("Sign this form and send it to the Information Officer"))).toBe(true);

    state.text = [];
    await generateRequestFormPdf(form("zmc"), { reference: "FOI-2026-000123" });
    expect(state.text).toContain("Signed electronically by Tendai Moyo");
    expect(allCells()).toContain("Reference number: FOI-2026-000123");
    expect(state.text.some((t) => t.includes("Reference FOI-2026-000123"))).toBe(true);
  });

  it("names the file after the entity and date, and saves it", async () => {
    const today = new Date(2026, 11, 3);
    expect(requestFormFilename(form("other"), today)).toBe("FOI-request-ministry-of-health-and-child-care-2026-12-03.pdf");
    const name = await downloadRequestFormPdf(form("other"), { today });
    expect(state.save).toHaveBeenCalledWith(name);
  });

  it("prints through the browser's PDF viewer", async () => {
    const open = vi.spyOn(window, "open").mockReturnValue(null);
    await printRequestFormPdf(form("other"));
    expect(state.autoPrint).toHaveBeenCalled();
    expect(open).toHaveBeenCalledWith("blob:pdf", "_blank", "noopener");
    open.mockRestore();
  });
});
