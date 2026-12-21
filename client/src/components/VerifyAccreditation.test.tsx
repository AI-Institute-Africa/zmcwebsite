import { describe, it, expect, vi, beforeEach } from "vitest";
import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import VerifyAccreditation from "./VerifyAccreditation";
import { renderWithProviders } from "../test/render";

vi.mock("../lib/api", () => ({
  portalApi: {
    verifyAccreditation: vi.fn(),
  },
}));

import { portalApi } from "../lib/api";

const verifyAccreditation = portalApi.verifyAccreditation as unknown as ReturnType<typeof vi.fn>;

async function submitNumber(number: string) {
  renderWithProviders(<VerifyAccreditation />);
  const user = userEvent.setup();
  const input = screen.getByTestId("input-verify-accreditation");
  await user.type(input, number);
  await user.click(screen.getByTestId("button-verify-accreditation"));
  return user;
}

describe("VerifyAccreditation", () => {
  beforeEach(() => {
    verifyAccreditation.mockReset();
  });

  it("renders the search form with the button disabled until a number is entered", async () => {
    renderWithProviders(<VerifyAccreditation />);

    expect(screen.getByRole("heading", { name: "Verify an Accreditation Number" })).toBeInTheDocument();
    const button = screen.getByTestId("button-verify-accreditation");
    expect(button).toBeDisabled();

    const user = userEvent.setup();
    await user.type(screen.getByTestId("input-verify-accreditation"), "ZMC/ACC/2026/0001");
    expect(button).toBeEnabled();
  });

  it("shows a valid and active accreditation with holder details", async () => {
    verifyAccreditation.mockResolvedValue({
      status: "success",
      valid: true,
      data: {
        accreditation_number: "ZMC/ACC/2026/0001",
        first_name: "Tendai",
        surname: "Moyo",
        category: "Journalist",
        region: "local",
        expires_at: "2027-06-30T00:00:00Z",
      },
    });

    await submitNumber("ZMC/ACC/2026/0001");

    expect(await screen.findByText("Valid & Active Accreditation")).toBeInTheDocument();
    expect(screen.getByText("Tendai Moyo")).toBeInTheDocument();
    expect(screen.getByText("Journalist")).toBeInTheDocument();
    expect(screen.getByText("Category")).toBeInTheDocument();
    expect(screen.getByText("Valid Until")).toBeInTheDocument();
    expect(screen.getByText("Region")).toBeInTheDocument();
    expect(screen.getByText("Local")).toBeInTheDocument();
    expect(screen.queryByText("Designation")).not.toBeInTheDocument();
    expect(screen.queryByText("Senior Reporter")).not.toBeInTheDocument();
    // Sensitive details are not shown publicly.
    expect(screen.queryByText("Zimbabwean")).not.toBeInTheDocument();
    expect(verifyAccreditation).toHaveBeenCalledWith("ZMC/ACC/2026/0001");
  });

  it("shows the category without employment details", async () => {
    verifyAccreditation.mockResolvedValue({
      status: "success",
      valid: true,
      data: { full_name: "Rudo Chikafu", category: "JF" },
    });

    await submitNumber("ZMC/ACC/2026/0002");

    expect(await screen.findByText("Freelance journalist")).toBeInTheDocument();
    expect(screen.getByText("Rudo Chikafu")).toBeInTheDocument();
    expect(screen.getByText("Local")).toBeInTheDocument();
  });

  it.each(["Local", "foreign"])("shows Media Practitioner for the %s scope", async (category) => {
    verifyAccreditation.mockResolvedValue({
      status: "success",
      valid: true,
      data: { full_name: "Rudo Chikafu", category },
    });

    await submitNumber("ZMC/ACC/2026/0005");

    expect(await screen.findByText("Media Practitioner")).toBeInTheDocument();
    expect(screen.getByText("Category")).toBeInTheDocument();
    expect(screen.getByText("Region")).toBeInTheDocument();
    expect(screen.getByText(category.toLowerCase() === "local" ? "Local" : "Foreign")).toBeInTheDocument();
    expect(screen.getByText("Category").parentElement).toHaveTextContent("Media Practitioner");
  });

  it("shows a readable category and region for foreign category codes", async () => {
    verifyAccreditation.mockResolvedValue({
      status: "success",
      valid: true,
      data: { full_name: "Rudo Chikafu", category: "JT" },
    });

    await submitNumber("ZMC/ACC/2026/0006");

    expect(await screen.findByText("Foreign journalist on a temporary permit")).toBeInTheDocument();
    expect(screen.getByText("Foreign")).toBeInTheDocument();
  });

  it("shows the not-found state when there is no matching record", async () => {
    verifyAccreditation.mockResolvedValue({
      status: "not_found",
      message: "No record for that number.",
    });

    await submitNumber("ZMC/ACC/0000/0000");

    expect(await screen.findByText("No matching record found")).toBeInTheDocument();
    expect(screen.getByText("No record for that number.")).toBeInTheDocument();
  });

  it("shows the inactive state for an existing but inactive record", async () => {
    verifyAccreditation.mockResolvedValue({ status: "invalid" });

    await submitNumber("ZMC/ACC/2024/0009");

    expect(await screen.findByText(/Not valid/)).toBeInTheDocument();
  });

  it("shows an error alert when verification throws", async () => {
    verifyAccreditation.mockRejectedValue(new Error("Network down"));

    await submitNumber("ZMC/ACC/2026/0003");

    const alert = await screen.findByRole("alert");
    expect(alert).toHaveTextContent("Verification unavailable");
    expect(alert).toHaveTextContent("Network down");
  });

  it("resets back to the form when verifying another number", async () => {
    verifyAccreditation.mockResolvedValue({
      status: "success",
      valid: true,
      data: { full_name: "Reset Person", accreditation_number: "ZMC/ACC/2026/0004" },
    });

    const user = await submitNumber("ZMC/ACC/2026/0004");
    await user.click(await screen.findByRole("button", { name: "Verify another number" }));

    await waitFor(() => expect(screen.queryByText("Valid & Active Accreditation")).not.toBeInTheDocument());
    expect(screen.getByTestId("input-verify-accreditation")).toHaveValue("");
  });
});
