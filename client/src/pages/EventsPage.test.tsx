import { describe, it, expect, vi, beforeEach } from "vitest";
import { screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import EventsPage from "./EventsPage";
import { SubscribeProvider } from "../components/SubscribeDialog";
import { renderWithProviders } from "../test/render";

vi.mock("../lib/api", () => ({
  portalApi: { getEvents: vi.fn() },
  portalAssetUrl: (p?: string | null) => (p ? `https://portal.test/storage/${p}` : null),
}));

import { portalApi } from "../lib/api";

const getEvents = portalApi.getEvents as unknown as ReturnType<typeof vi.fn>;

function renderEvents(onNavigate = vi.fn()) {
  return renderWithProviders(
    <SubscribeProvider>
      <EventsPage onNavigate={onNavigate} />
    </SubscribeProvider>,
  );
}

describe("EventsPage", () => {
  beforeEach(() => {
    getEvents.mockReset().mockResolvedValue({ data: [] });
  });

  it("renders event cards from the portal", async () => {
    getEvents.mockResolvedValue({
      data: [{ id: 5, title: "Media Symposium 2026", event_category: "Symposium", location: "Harare", image_path: "content/events/photo.jpg" }],
    });

    renderEvents();

    expect(await screen.findByTestId("event-card-5")).toHaveTextContent("Media Symposium 2026");
    expect(screen.getByAltText("Media Symposium 2026")).toHaveAttribute("src", "https://portal.test/storage/content/events/photo.jpg");
    expect(screen.getByText("Upcoming Events")).toBeInTheDocument();
  });

  it("shows a readable preview for HTML event descriptions", async () => {
    getEvents.mockResolvedValue({
      data: [
        {
          id: 7,
          title: "Media Innovation Hackathon",
          description:
            '<div style="text-align:justify"><span style="font-size:11px">&quot;<b>INNOVATING FOR MEDIA FREEDOM</b>&quot; <br> The Zimbabwe Media Commission&#039;s three-day hackathon.</span></div>',
        },
      ],
    });

    renderEvents();

    const card = await screen.findByTestId("event-card-7");
    expect(card).toHaveTextContent("INNOVATING FOR MEDIA FREEDOM");
    expect(card).toHaveTextContent("The Zimbabwe Media Commission's three-day hackathon.");
    expect(card).not.toHaveTextContent("<div");
  });

  it("navigates to the event detail when a card is clicked", async () => {
    getEvents.mockResolvedValue({ data: [{ id: 5, title: "Media Symposium 2026" }] });
    const onNavigate = vi.fn();
    const user = userEvent.setup();
    renderEvents(onNavigate);

    await user.click(await screen.findByTestId("event-card-5"));

    expect(onNavigate).toHaveBeenCalledWith("events/5");
  });

  it("shows the empty state when there are no events", async () => {
    renderEvents();
    expect(await screen.findByText("No upcoming events scheduled at this time.")).toBeInTheDocument();
  });
});
