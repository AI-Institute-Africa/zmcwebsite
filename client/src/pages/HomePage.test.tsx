import { describe, it, expect, vi, beforeEach } from "vitest";
import { screen, waitFor } from "@testing-library/react";
import HomePage from "./HomePage";
import { renderWithProviders } from "../test/render";

vi.mock("../lib/api", () => ({
  portalApi: {
    getNews: vi.fn().mockResolvedValue({ data: [] }),
    getFees: vi.fn(),
    getHomeStats: vi.fn().mockResolvedValue({
      data: { accredited_journalists: 1234, registered_media_houses: 56, complaints_resolved: 789 },
    }),
  },
  portalAssetUrl: (path: string | null | undefined) => (path ? `https://portal.test/${path}` : ""),
  PORTAL_LOGIN_URL: "https://portal.test/login",
  PORTAL_BASE_URL: "https://portal.test",
  TRAINING_HUB_URL: "https://traininghub.test",
  PRAZ_EGP_URL: "https://egp.test/",
  CONTACT_EMAIL: "info@zmc.org.zw",
}));

import { portalApi } from "../lib/api";

const feesResponse = {
  data: {
    currency: "USD",
    accreditation: { local_new: 20, local_renewal: 20, foreign_new: 20, foreign_renewal: 20 },
    media_house: {
      application_fee: 30,
      renewal_fee: 100,
      replacement_fee: 50,
      levy_rate_percent: 0.5,
      types: [{ code: "MC", label: "Community Media", registration_fee: 100, annual_levy: 50 }],
    },
    foia_appeal_fee: 10,
  },
};


const getNews = portalApi.getNews as unknown as ReturnType<typeof vi.fn>;
const getFees = portalApi.getFees as unknown as ReturnType<typeof vi.fn>;
const getHomeStats = portalApi.getHomeStats as unknown as ReturnType<typeof vi.fn>;

describe("HomePage", () => {
  beforeEach(() => {
    getNews.mockReset().mockResolvedValue({ data: [] });
    getFees.mockReset().mockResolvedValue(feesResponse);
    getHomeStats.mockReset().mockResolvedValue({
      data: { accredited_journalists: 1234, registered_media_houses: 56, complaints_resolved: 789 },
    });
  });

  it("composes the hero, news slider and services sections", async () => {
    getNews.mockResolvedValue({
      data: [{ id: 1, title: "Homepage Feature Story", category: "Statement" }],
    });

    renderWithProviders(<HomePage onNavigate={vi.fn()} />);

    expect(screen.getByTestId("stat-box-0")).toBeInTheDocument();
    await waitFor(() => expect(screen.getByTestId("stat-box-0")).toHaveTextContent("1,234"));
    expect(await screen.findByText("Homepage Feature Story")).toBeInTheDocument();
    expect(screen.getByTestId("slide-click-0")).toBeInTheDocument();
    expect(screen.getByTestId("service-card-accreditation")).toBeInTheDocument();
  });

  it("shows the public fee schedule", async () => {
    renderWithProviders(<HomePage onNavigate={vi.fn()} />);
    expect(await screen.findByTestId("fee-schedule")).toBeInTheDocument();
    expect(screen.getByText("Local practitioner – new application")).toBeInTheDocument();
    expect(screen.getByText("Community Media")).toBeInTheDocument();
  });

  it("loads the latest news feed on mount", async () => {
    getNews.mockReturnValue(new Promise(() => {}));
    renderWithProviders(<HomePage onNavigate={vi.fn()} />);
    expect(getNews).toHaveBeenCalledWith(1, 8);
  });
});
