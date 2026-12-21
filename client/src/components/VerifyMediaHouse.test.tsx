import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { beforeEach, describe, expect, it, vi } from "vitest";
import VerifyMediaHouse from "./VerifyMediaHouse";
import { portalApi } from "../lib/api";

vi.mock("../lib/api", () => ({
  portalApi: { verifyRegistration: vi.fn() },
}));

const verifyRegistration = portalApi.verifyRegistration as unknown as ReturnType<typeof vi.fn>;

describe("VerifyMediaHouse", () => {
  beforeEach(() => {
    verifyRegistration.mockReset();
    window.history.replaceState({}, "", "/verify-media-house");
  });

  it("verifies a registration number and shows the media house", async () => {
    const user = userEvent.setup();
    verifyRegistration.mockResolvedValue({
      status: "success",
      valid: true,
      data: {
        registration_no: "1812MN628326",
        organisation_name: "Test Media House",
        category: "Community Media",
        province: "Harare",
        expires_at: "2027-12-31",
      },
    });

    render(<VerifyMediaHouse />);
    await user.type(screen.getByTestId("input-verify-media-house"), "1812MN628326");
    await user.click(screen.getByTestId("button-verify-media-house"));

    await waitFor(() => expect(verifyRegistration).toHaveBeenCalledWith("1812MN628326"));
    expect(await screen.findByText("Test Media House")).toBeInTheDocument();
    expect(screen.getByText("Valid & Active Registration")).toBeInTheDocument();
    expect(screen.getByText("1812MN628326")).toBeInTheDocument();
  });

  it("shows the not-found state", async () => {
    const user = userEvent.setup();
    verifyRegistration.mockResolvedValue({
      status: "not_found",
      valid: false,
      message: "No registration record found for the provided number.",
    });

    render(<VerifyMediaHouse />);
    await user.type(screen.getByTestId("input-verify-media-house"), "0000XX000000");
    await user.click(screen.getByTestId("button-verify-media-house"));

    expect(await screen.findByText(/No matching record found/i)).toBeInTheDocument();
  });

  it("shows the inactive state", async () => {
    const user = userEvent.setup();
    verifyRegistration.mockResolvedValue({
      status: "invalid",
      valid: false,
      message: "This registration number exists but is no longer active.",
    });

    render(<VerifyMediaHouse />);
    await user.type(screen.getByTestId("input-verify-media-house"), "1812MN000026");
    await user.click(screen.getByTestId("button-verify-media-house"));

    expect(await screen.findByText(/record is not active/i)).toBeInTheDocument();
  });
});
