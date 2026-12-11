import { describe, it, expect, vi, beforeEach } from "vitest";
import { fireEvent, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import InformationRequestDialog, { buildRequestMessage, ACCESS_METHODS } from "./InformationRequestDialog";
import { renderWithProviders } from "../test/render";

vi.mock("../lib/api", () => ({
  portalApi: { submitFoiRequest: vi.fn() },
  CONTACT_EMAIL: "info@zmc.org.zw",
}));

import { portalApi } from "../lib/api";

const submitFoiRequest = portalApi.submitFoiRequest as unknown as ReturnType<typeof vi.fn>;

function setup(onClose = vi.fn()) {
  renderWithProviders(<InformationRequestDialog open onClose={onClose} />);
  return onClose;
}

const set = (testId: string, value: string) => fireEvent.change(screen.getByTestId(testId), { target: { value } });

async function fillRequired(user: ReturnType<typeof userEvent.setup>) {
  set("input-foi-surname", "Moyo");
  set("input-foi-forenames", "Tendai");
  set("input-foi-id", "63-123456A78");
  set("input-foi-address", "P.O. Box 1, Harare");
  set("input-foi-email", "tendai@example.com");
  set("input-foi-details", "Minutes of the Commission's 2025 board meetings.");
  await user.click(screen.getByLabelText("Receive electronic copies of the documents"));
  set("input-foi-signed-at", "Harare");
  await user.click(screen.getByTestId("input-foi-signed"));
}

const review = () => fireEvent.click(screen.getByTestId("button-review-foi-request"));

describe("InformationRequestDialog", () => {
  beforeEach(() => {
    submitFoiRequest.mockReset().mockResolvedValue({ status: "success", reference: "FOI-2026-000123" });
  });

  it("renders nothing when closed", () => {
    renderWithProviders(<InformationRequestDialog open={false} onClose={vi.fn()} />);
    expect(screen.queryByTestId("foi-request-dialog")).not.toBeInTheDocument();
  });

  it("offers every method of access from the First Schedule", () => {
    setup();
    for (const opt of ACCESS_METHODS.flatMap((g) => g.options)) {
      expect(screen.getByLabelText(opt)).toBeInTheDocument();
    }
  });

  it("requires the mandatory fields", () => {
    setup();
    review();
    expect(screen.getByTestId("text-foi-form-error")).toHaveTextContent("Please complete all required fields.");
    expect(submitFoiRequest).not.toHaveBeenCalled();
  });

  it("requires a method of access and a signature", async () => {
    const user = userEvent.setup();
    setup();
    set("input-foi-surname", "Moyo");
    set("input-foi-forenames", "Tendai");
    set("input-foi-id", "63-123456A78");
    set("input-foi-address", "P.O. Box 1, Harare");
    set("input-foi-email", "tendai@example.com");
    set("input-foi-details", "Board minutes");
    set("input-foi-signed-at", "Harare");
    review();
    expect(screen.getByTestId("text-foi-form-error")).toHaveTextContent("Please choose one method of access.");
    await user.click(screen.getByLabelText("View the images"));
    review();
    expect(screen.getByTestId("text-foi-form-error")).toHaveTextContent("Please tick the box to sign the request.");
  });

  it("requires the other person's particulars when requesting on someone's behalf", async () => {
    const user = userEvent.setup();
    setup();
    await fillRequired(user);
    await user.click(screen.getByTestId("input-foi-on-behalf"));
    review();
    expect(screen.getByTestId("text-foi-form-error")).toHaveTextContent("Please complete all required fields.");
  });

  it("reviews, then submits the request to the ZMC Information Officer and shows the reference", async () => {
    const user = userEvent.setup();
    setup();
    await fillRequired(user);
    review();

    expect(await screen.findByTestId("foi-request-review")).toBeInTheDocument();
    expect(screen.getByTestId("review-foi-name")).toHaveTextContent("Tendai Moyo");
    expect(screen.getByTestId("review-foi-access")).toHaveTextContent("Receive electronic copies of the documents");
    expect(submitFoiRequest).not.toHaveBeenCalled();

    await user.click(screen.getByTestId("button-confirm-foi-request"));
    await waitFor(() => expect(submitFoiRequest).toHaveBeenCalledOnce());
    const payload = submitFoiRequest.mock.calls[0][0] as FormData;
    expect(payload.get("full_name")).toBe("Tendai Moyo");
    expect(payload.get("email")).toBe("tendai@example.com");
    expect(String(payload.get("subject"))).toMatch(/^FOI Request for Access to Information/);
    const message = String(payload.get("message"));
    expect(message).toContain("First Schedule");
    expect(message).toContain("I.D. No.: 63-123456A78");
    expect(message).toContain("Minutes of the Commission's 2025 board meetings.");
    expect(message).toContain("Signed electronically at Harare");
    expect(payload.get("attachment")).toBeNull();

    expect(await screen.findByTestId("text-foi-request-reference")).toHaveTextContent("FOI-2026-000123");
  });

  it("Edit on the review screen returns to the filled-in form", async () => {
    const user = userEvent.setup();
    setup();
    await fillRequired(user);
    review();
    await user.click(await screen.findByTestId("button-edit-foi-request"));
    expect(screen.getByTestId("input-foi-surname")).toHaveValue("Moyo");
  });

  it("shows the server error and stays on the review screen when submission fails", async () => {
    submitFoiRequest.mockRejectedValue(new Error("Too many requests"));
    const user = userEvent.setup();
    setup();
    await fillRequired(user);
    review();
    await user.click(await screen.findByTestId("button-confirm-foi-request"));
    expect(await screen.findByText("Too many requests")).toBeInTheDocument();
    expect(screen.getByTestId("foi-request-review")).toBeInTheDocument();
  });

  it("rejects attachments larger than 10MB", async () => {
    const user = userEvent.setup();
    setup();
    const big = new File([new ArrayBuffer(11 * 1024 * 1024)], "big.pdf", { type: "application/pdf" });
    await user.upload(screen.getByTestId("input-foi-file"), big);
    expect(screen.getByTestId("text-foi-file-error")).toHaveTextContent(/exceeds the 10MB size limit/i);
  });

  it("builds the on-behalf particulars into the message", () => {
    const msg = buildRequestMessage(
      {
        surname: "Moyo", forenames: "Tendai", title: "Ms", idNumber: "1", postalAddress: "Harare", phone: "", fax: "", email: "a@b.c",
        onBehalf: true, capacity: "Legal practitioner", otherSurname: "Ncube", otherForenames: "Sipho", otherIdNumber: "2",
        details: "x", disability: "", disabilityForm: "", accessMethod: "View the images", language: "", feeExemption: "",
        notifyManner: "", signedAt: "Bulawayo", signed: true,
      },
      new Date(2026, 11, 3),
    );
    expect(msg).toContain("Capacity in which request is made on behalf of another person: Legal practitioner");
    expect(msg).toContain("Ncube, Sipho (I.D. No. 2)");
    expect(msg).toContain("Signed electronically at Bulawayo this 3rd day of December 2026");
  });
});
