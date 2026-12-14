import { describe, it, expect, vi, beforeEach } from "vitest";
import { render, screen } from "@testing-library/react";
import { Router, Route } from "wouter";
import { memoryLocation } from "wouter/memory-location";
import EventDetailPage from "./EventDetailPage";
import { LanguageProvider } from "../i18n/LanguageContext";

vi.mock("../lib/api", () => ({
  portalApi: { getSingleRecord: vi.fn() },
  portalAssetUrl: (p?: string | null) => (p ? `https://portal.test/storage/${p}` : null),
}));

import { portalApi } from "../lib/api";

const getSingleRecord = portalApi.getSingleRecord as unknown as ReturnType<typeof vi.fn>;

function renderDetail(path: string) {
  const location = memoryLocation({ path, record: true });
  return render(
    <LanguageProvider>
      <Router hook={location.hook}>
        <Route path="/events/:id" component={() => <EventDetailPage onNavigate={vi.fn()} />} />
      </Router>
    </LanguageProvider>,
  );
}

describe("EventDetailPage", () => {
  beforeEach(() => {
    getSingleRecord.mockReset();
  });

  it("renders the full event details for a matching id", async () => {
    getSingleRecord.mockResolvedValue({
      status: "success",
      data: {
        id: 5,
        title: "Media Symposium 2026",
        event_category: "Symposium",
        location: "Harare",
        description: "A gathering of media practitioners.",
      },
    });

    renderDetail("/events/5");

    expect(await screen.findByText("Media Symposium 2026")).toBeInTheDocument();
    expect(screen.getByText("Harare")).toBeInTheDocument();
    expect(screen.getByText("A gathering of media practitioners.")).toBeInTheDocument();
    expect(getSingleRecord).toHaveBeenCalledWith("events", "5");
  });

  it("shows not-found when the event cannot be loaded", async () => {
    getSingleRecord.mockRejectedValue({ status: 404, message: "Not found" });
    renderDetail("/events/999");
    expect(await screen.findByText("Event not found")).toBeInTheDocument();
  });
});
