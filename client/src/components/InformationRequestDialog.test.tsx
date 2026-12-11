import { describe, it, expect, vi, beforeEach } from "vitest";
import { fireEvent, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import InformationRequestDialog from "./InformationRequestDialog";
import { renderWithProviders } from "../test/render";
import { ACCESS_METHODS } from "../lib/foiRequestForm";

vi.mock("../lib/api", () => ({
  portalApi: { submitFoiRequest: vi.fn() },
  CONTACT_EMAIL: "info@zmc.org.zw",
}));

vi.mock("../lib/foiRequestPdf", () => ({
  downloadRequestFormPdf: vi.fn().mockResolvedValue("FOI-request.pdf"),
  printRequestFormPdf: vi.fn().mockResolvedValue(undefined),
}));

import { portalApi } from "../lib/api";
import { downloadRequestFormPdf, printRequestFormPdf } from "../lib/foiRequestPdf";

const submitFoiRequest = portalApi.submitFoiRequest as unknown as ReturnType<typeof vi.fn>;
const downloadPdf = downloadRequestFormPdf as unknown as ReturnType<typeof vi.fn>;
const printPdf = printRequestFormPdf as unknown as ReturnType<typeof vi.fn>;

function setup(target: "zmc" | "other" | null = "zmc", onClose = vi.fn()) {
  renderWithProviders(<InformationRequestDialog target={target} onClose={onClose} />);
  return onClose;
}

const set = (testId: string, value: string) => fireEvent.change(screen.getByTestId(testId), { target: { value } });

async function startFilling(user: ReturnType<typeof userEvent.setup>) {
  await user.click(screen.getByTestId("button-start-foi-request"));
}

async function fillRequired(user: ReturnType<typeof userEvent.setup>, target: "zmc" | "other" = "zmc") {
  if (target === "other") set("input-foi-entity", "Ministry of Health and Child Care");
  set("input-foi-surname", "Moyo");
  set("input-foi-forenames", "Tendai");
  set("input-foi-id", "63-123456A78");
  set("input-foi-address", "P.O. Box 1, Harare");
  set("input-foi-email", "tendai@example.com");
  set("input-foi-details", "Minutes of the Commission's 2025 board meetings.");
  await user.click(screen.getByLabelText("Receive electronic copies of the documents"));
  set("input-foi-signed-at", "Harare");
  if (target === "zmc") await user.click(screen.getByTestId("input-foi-signed"));
}

const preview = () => fireEvent.click(screen.getByTestId("button-preview-foi-request"));

describe("InformationRequestDialog", () => {
  beforeEach(() => {
    submitFoiRequest.mockReset().mockResolvedValue({ status: "success", reference: "FOI-2026-000123" });
    downloadPdf.mockClear();
    printPdf.mockClear();
  });

  it("renders nothing when closed", () => {
    setup(null);
    expect(screen.queryByTestId("foi-request-dialog")).not.toBeInTheDocument();
  });

  it("opens on a read step showing the blank gazette form", () => {
    setup("zmc");
    expect(screen.getByTestId("foi-step-read")).toBeInTheDocument();
    expect(screen.getByTestId("foi-sheet-blank")).toHaveTextContent("REQUEST FOR ACCESS TO INFORMATION");
    expect(screen.getByTestId("foi-sheet-blank")).toHaveTextContent("FOR OFFICE USE");
    expect(screen.queryByTestId("input-foi-surname")).not.toBeInTheDocument();
  });

  it("offers every method of access from the First Schedule", async () => {
    const user = userEvent.setup();
    setup("zmc");
    await startFilling(user);
    for (const opt of ACCESS_METHODS.flatMap((g) => g.options)) {
      expect(screen.getByLabelText(opt)).toBeInTheDocument();
    }
  });

  it("locks the entity to ZMC for ZMC requests, and asks for it otherwise", async () => {
    const user = userEvent.setup();
    setup("zmc");
    await startFilling(user);
    expect(screen.queryByTestId("input-foi-entity")).not.toBeInTheDocument();
    expect(screen.getByTestId("sheet-foi-entity")).toHaveTextContent("Zimbabwe Media Commission");
  });

  it("stays on the form and shows what is missing", async () => {
    const user = userEvent.setup();
    setup("zmc");
    await startFilling(user);
    preview();
    expect(screen.getByTestId("text-foi-form-error")).toHaveTextContent("Please complete all required fields.");
    expect(screen.getByTestId("foi-step-fill")).toBeInTheDocument();
  });

  it("ZMC: preview shows the answers, Edit keeps them, Submit sends once and shows the reference", async () => {
    const user = userEvent.setup();
    setup("zmc");
    await startFilling(user);
    await fillRequired(user);
    preview();

    expect(await screen.findByTestId("foi-step-preview")).toBeInTheDocument();
    expect(screen.getByTestId("sheet-foi-surname")).toHaveTextContent("Moyo");
    expect(screen.getByTestId("sheet-foi-details")).toHaveTextContent("Minutes of the Commission's 2025 board meetings.");
    expect(screen.getByTestId("sheet-foi-access-chosen")).toBeInTheDocument();
    expect(screen.getByTestId("sheet-foi-signature")).toHaveTextContent("Signed electronically by Tendai Moyo");
    expect(submitFoiRequest).not.toHaveBeenCalled();

    await user.click(screen.getByTestId("button-edit-foi-request"));
    expect(screen.getByTestId("input-foi-surname")).toHaveValue("Moyo");
    preview();

    await user.click(await screen.findByTestId("button-submit-foi-request"));
    await waitFor(() => expect(submitFoiRequest).toHaveBeenCalledOnce());
    const payload = submitFoiRequest.mock.calls[0][0] as FormData;
    expect(payload.get("full_name")).toBe("Tendai Moyo");
    expect(payload.get("email")).toBe("tendai@example.com");
    const message = String(payload.get("message"));
    expect(message).toContain("First Schedule");
    expect(message).toContain("Zimbabwe Media Commission");
    expect(message).toContain("Receive electronic copies of the documents");

    expect(await screen.findByTestId("text-foi-request-reference")).toHaveTextContent("FOI-2026-000123");
    expect(downloadPdf).not.toHaveBeenCalled();

    await user.click(screen.getByTestId("button-done-download-pdf"));
    await waitFor(() => expect(downloadPdf).toHaveBeenCalledWith(expect.objectContaining({ entityTarget: "zmc", surname: "Moyo" }), { reference: "FOI-2026-000123" }));
  });

  it("ZMC: shows the server error and stays on the preview", async () => {
    submitFoiRequest.mockRejectedValue(new Error("Too many requests"));
    const user = userEvent.setup();
    setup("zmc");
    await startFilling(user);
    await fillRequired(user);
    preview();
    await user.click(await screen.findByTestId("button-submit-foi-request"));
    expect(await screen.findByText("Too many requests")).toBeInTheDocument();
    expect(screen.getByTestId("foi-step-preview")).toBeInTheDocument();
  });

  it("other entity: produces the filled PDF and never contacts ZMC", async () => {
    const user = userEvent.setup();
    setup("other");
    await startFilling(user);
    expect(screen.queryByTestId("input-foi-signed")).not.toBeInTheDocument();
    expect(screen.queryByTestId("input-foi-file")).not.toBeInTheDocument();
    await fillRequired(user, "other");
    preview();

    expect(await screen.findByTestId("sheet-foi-entity")).toHaveTextContent("Ministry of Health and Child Care");
    expect(screen.queryByTestId("button-submit-foi-request")).not.toBeInTheDocument();

    await user.click(screen.getByTestId("button-print-foi-request"));
    await waitFor(() => expect(printPdf).toHaveBeenCalledOnce());

    await screen.findByTestId("button-done-download-pdf");
    await user.click(screen.getByTestId("button-done-download-pdf"));
    await waitFor(() => expect(downloadPdf).toHaveBeenCalledWith(expect.objectContaining({ entityTarget: "other", entityName: "Ministry of Health and Child Care" }), { reference: undefined }));
    expect(screen.getByTestId("text-foi-next-steps")).toHaveTextContent("Information Officer of Ministry of Health and Child Care");
    expect(submitFoiRequest).not.toHaveBeenCalled();
  });

  it("other entity: Download PDF from the preview completes the flow", async () => {
    const user = userEvent.setup();
    setup("other");
    await startFilling(user);
    await fillRequired(user, "other");
    preview();
    await user.click(await screen.findByTestId("button-download-foi-pdf"));
    await waitFor(() => expect(downloadPdf).toHaveBeenCalledOnce());
    expect(await screen.findByTestId("foi-step-done")).toBeInTheDocument();
  });

  it("other entity: requires the entity name", async () => {
    const user = userEvent.setup();
    setup("other");
    await startFilling(user);
    await fillRequired(user, "other");
    set("input-foi-entity", "");
    preview();
    expect(screen.getByTestId("text-foi-form-error")).toHaveTextContent("Please complete all required fields.");
  });

  it("rejects attachments larger than 10MB", async () => {
    const user = userEvent.setup();
    setup("zmc");
    await startFilling(user);
    const big = new File([new ArrayBuffer(11 * 1024 * 1024)], "big.pdf", { type: "application/pdf" });
    await user.upload(screen.getByTestId("input-foi-file"), big);
    expect(screen.getByTestId("text-foi-file-error")).toHaveTextContent(/exceeds the 10MB size limit/i);
  });
});
