import { describe, it, expect, vi, beforeEach } from "vitest";
import { screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import PhotosPage from "./PhotosPage";
import { portalApi } from "../lib/api";
import { renderWithProviders } from "../test/render";

vi.mock("../lib/api", () => ({
  portalApi: {
    getMedia: vi.fn().mockResolvedValue({ data: [] }),
  },
}));

const getMediaMock = portalApi.getMedia as unknown as ReturnType<typeof vi.fn>;

describe("PhotosPage", () => {
  beforeEach(() => {
    getMediaMock.mockReset().mockResolvedValue({ data: [] });
  });

  it("renders the empty gallery state when there is no media", async () => {
    renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

    expect(await screen.findByText("No media available yet")).toBeInTheDocument();
    expect(screen.getByRole("heading", { name: "Gallery" })).toBeInTheDocument();
  });

  it("groups published images into albums by category", async () => {
    getMediaMock.mockResolvedValue({
      data: [
        { id: 1, type: "image", title: "Workshop", description: "A workshop", category: "Events", file_url: "/storage/1.jpg", thumbnail_url: null, published_at: "2024-01-01" },
        { id: 2, type: "image", title: "Event", description: "An event", category: "Events", file_url: "/storage/2.jpg", thumbnail_url: null, published_at: "2024-01-02" },
        { id: 3, type: "video", title: "Clip", file_url: "/storage/clip.mp4", thumbnail_url: "/storage/thumb.jpg", published_at: "2024-01-03" },
      ],
    });

    renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

    expect(await screen.findByTestId("album-card-Events")).toBeInTheDocument();
    expect(await screen.findByTestId("video-card-3")).toBeInTheDocument();
  });

  describe("loading and dates", () => {
    const img = (id: number, category: string, published_at = "2026-12-01T08:00:00Z") => ({
      id, type: "image", title: `P${id}`, category, file_url: `/storage/${id}.jpg`, published_at,
    });

    it("asks for big pages and keeps going until the last page, so nothing is cut at 15", async () => {
      getMediaMock
        .mockResolvedValueOnce({ data: [img(1, "Awards"), img(2, "Awards")], current_page: 1, last_page: 3 })
        .mockResolvedValueOnce({ data: [img(3, "Awards"), img(4, "Summit")], current_page: 2, last_page: 3 })
        .mockResolvedValueOnce({ data: [img(5, "Workshop")], current_page: 3, last_page: 3 });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      expect(await screen.findByTestId("album-card-Awards")).toHaveTextContent("3 photos");
      expect(screen.getByTestId("album-card-Summit")).toBeInTheDocument();
      expect(screen.getByTestId("album-card-Workshop")).toBeInTheDocument();
      expect(getMediaMock).toHaveBeenCalledTimes(3);
      expect(getMediaMock).toHaveBeenNthCalledWith(1, { limit: 100, page: 1 });
      expect(getMediaMock).toHaveBeenNthCalledWith(3, { limit: 100, page: 3 });
    });

    it("makes a single request when everything fits on one page", async () => {
      getMediaMock.mockResolvedValue({ data: [img(1, "Awards")], current_page: 1, last_page: 1 });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      expect(await screen.findByTestId("album-card-Awards")).toBeInTheDocument();
      expect(getMediaMock).toHaveBeenCalledTimes(1);
    });

    it("writes the album date in words, not as a raw timestamp", async () => {
      getMediaMock.mockResolvedValue({ data: [img(1, "Awards", "2026-12-15T08:00:00Z")] });
      const user = userEvent.setup();
      window.scrollTo = vi.fn() as unknown as typeof window.scrollTo;
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      const card = await screen.findByTestId("album-card-Awards");
      expect(card).toHaveTextContent("December 15, 2026");
      expect(card).not.toHaveTextContent("2026-12-15T");
      await user.click(card);
      expect(await screen.findByTestId("text-album-title")).toBeInTheDocument();
      expect(document.body).toHaveTextContent("December 15, 2026");
      expect(document.body).not.toHaveTextContent("T08:00:00");
    });
  });

  describe("album cards", () => {
    const img = (id: number, extra: Record<string, unknown> = {}) => ({
      id, type: "image", title: "2026 Media Awards", file_url: `/storage/${id}.jpg`, published_at: "2026-12-15T08:00:00Z", ...extra,
    });

    it("names an album after the upload title when no album name was typed", async () => {
      getMediaMock.mockResolvedValue({ data: [img(1), img(2)] });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      const card = await screen.findByTestId("album-card-2026 Media Awards");
      expect(card).toHaveTextContent("2026 Media Awards");
      expect(card).toHaveTextContent("2 photos");
      expect(screen.queryByTestId("album-card-General")).toBeNull();
    });

    it("prefers the album name over the title", async () => {
      getMediaMock.mockResolvedValue({ data: [img(1, { category: "Awards Night" })] });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      expect(await screen.findByTestId("album-card-Awards Night")).toHaveTextContent("1 photo");
      expect(screen.getByTestId("album-count-Awards Night")).not.toHaveTextContent("photos");
    });

    it("shows the description on the card and only the details that were entered", async () => {
      getMediaMock.mockResolvedValue({ data: [img(1, { description: "Winners and guests", location: "Harare" })] });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      await screen.findByTestId("album-card-2026 Media Awards");
      expect(screen.getByTestId("album-description-2026 Media Awards")).toHaveTextContent("Winners and guests");
      expect(screen.getByTestId("album-date-2026 Media Awards")).toHaveTextContent("December 15, 2026");
      expect(screen.getByTestId("album-location-2026 Media Awards")).toHaveTextContent("Harare");
    });

    it("leaves out the description and details rows when there is nothing to show", async () => {
      getMediaMock.mockResolvedValue({ data: [img(1, { published_at: null })] });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      await screen.findByTestId("album-card-2026 Media Awards");
      expect(screen.queryByTestId("album-description-2026 Media Awards")).toBeNull();
      expect(screen.queryByTestId("album-date-2026 Media Awards")).toBeNull();
      expect(screen.queryByTestId("album-location-2026 Media Awards")).toBeNull();
    });

    it("shows a three-picture collage when the album has enough pictures", async () => {
      getMediaMock.mockResolvedValue({ data: [img(1), img(2), img(3), img(4)] });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      const card = await screen.findByTestId("album-card-2026 Media Awards");
      expect(card.querySelectorAll("img")).toHaveLength(3);
      expect(card).toHaveTextContent("4 photos");
    });
  });

  describe("viewer, captions and cover", () => {
    beforeEach(() => {
      window.scrollTo = vi.fn() as unknown as typeof window.scrollTo;
    });
    const pic = (id: number, extra: Record<string, unknown> = {}) => ({
      id, type: "image", title: "Conference", category: "Kadoma", file_url: `/storage/${id}.jpg`, published_at: "2026-12-01T08:00:00Z", ...extra,
    });
    const openAlbum = async (items: any[]) => {
      getMediaMock.mockResolvedValue({ data: items });
      const user = userEvent.setup();
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await user.click(await screen.findByTestId("album-card-Kadoma"));
      await screen.findByTestId("inline-photo-viewer");
      return user;
    };

    it("shows each picture's own caption, not the album description", async () => {
      await openAlbum([
        pic(1, { description: "Album story", caption: "Opening remarks" }),
        pic(2, { description: "Album story", caption: "Panel discussion" }),
      ]);
      expect(screen.getByTestId("photo-caption")).toHaveTextContent("Opening remarks");
      expect(screen.getByTestId("text-album-description")).toHaveTextContent("Album story");
      expect(screen.getByTestId("photo-caption")).not.toHaveTextContent("Album story");
    });

    it("has no caption bar when no picture has a caption", async () => {
      await openAlbum([pic(1, { description: "Album story" }), pic(2)]);
      expect(screen.queryByTestId("photo-caption")).toBeNull();
    });

    it("keeps the caption bar (empty) for pictures without a caption once any picture has one", async () => {
      const user = await openAlbum([pic(1, { caption: "First" }), pic(2)]);
      await user.click(screen.getByTestId("button-lightbox-next"));
      expect(screen.getByTestId("photo-caption")).toBeInTheDocument();
      expect(screen.getByTestId("photo-caption")).toHaveTextContent("");
      expect(screen.getByTestId("photo-counter")).toHaveTextContent("2 / 2");
    });

    it("moves with the arrow buttons and the keyboard arrows, wrapping around", async () => {
      const user = await openAlbum([pic(1), pic(2), pic(3)]);
      const shown = () => screen.getByTestId("photo-main").getAttribute("src");
      expect(shown()).toBe("/storage/1.jpg");
      await user.click(screen.getByTestId("button-lightbox-prev"));
      expect(shown()).toBe("/storage/3.jpg");
      await user.keyboard("{ArrowRight}");
      expect(shown()).toBe("/storage/1.jpg");
      await user.keyboard("{ArrowLeft}");
      expect(shown()).toBe("/storage/3.jpg");
    });

    it("hides the arrows and counter when the album has a single picture", async () => {
      await openAlbum([pic(1)]);
      expect(screen.queryByTestId("button-lightbox-next")).toBeNull();
      expect(screen.queryByTestId("button-lightbox-prev")).toBeNull();
      expect(screen.queryByTestId("photo-counter")).toBeNull();
    });

    it("uses the chosen cover as the album cover, and the first picture when none was chosen", async () => {
      getMediaMock.mockResolvedValue({
        data: [
          pic(1), pic(2, { is_cover: true }), pic(3), pic(4),
          pic(5, { category: "Other" }), pic(6, { category: "Other" }),
        ],
      });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      const chosen = await screen.findByTestId("album-card-Kadoma");
      const imgs = Array.from(chosen.querySelectorAll("img")).map((i) => i.getAttribute("src"));
      expect(imgs[0]).toBe("/storage/2.jpg"); // large picture = the cover
      expect(imgs).not.toContain(undefined);
      expect(imgs.slice(1)).toEqual(["/storage/1.jpg", "/storage/3.jpg"]); // the other pictures, cover not repeated

      const other = screen.getByTestId("album-card-Other");
      expect(other.querySelector("img")).toHaveAttribute("src", "/storage/5.jpg");
    });
  });

  describe("thumbnails, event date and full screen", () => {
    beforeEach(() => {
      window.scrollTo = vi.fn() as unknown as typeof window.scrollTo;
    });
    const pic = (id: number, extra: Record<string, unknown> = {}) => ({
      id, type: "image", title: "Conference", category: "Kadoma", file_url: `/storage/${id}.jpg`, thumbnail_url: `/storage/thumbs/${id}.jpg`, published_at: "2026-12-15T08:00:00Z", ...extra,
    });

    it("uses the small copies on the album card and the full pictures in the viewer", async () => {
      getMediaMock.mockResolvedValue({ data: [pic(1), pic(2), pic(3), pic(4)] });
      const user = userEvent.setup();
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      const card = await screen.findByTestId("album-card-Kadoma");
      const cardSrcs = Array.from(card.querySelectorAll("img")).map((i) => i.getAttribute("src"));
      expect(cardSrcs.every((s) => s!.includes("/thumbs/"))).toBe(true);

      await user.click(card);
      const viewer = await screen.findByTestId("inline-photo-viewer");
      expect(screen.getByTestId("photo-main")).toHaveAttribute("src", "/storage/1.jpg"); // the full picture
      expect(screen.getByTestId("photo-2").querySelector("img")).toHaveAttribute("src", "/storage/thumbs/2.jpg"); // grid uses the small copy
    });

    it("shows the small copy under the full picture so the viewer is never blank while the full picture loads", async () => {
      getMediaMock.mockResolvedValue({ data: [pic(1), pic(2)] });
      const user = userEvent.setup();
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await user.click(await screen.findByTestId("album-card-Kadoma"));

      expect(await screen.findByTestId("photo-placeholder")).toHaveAttribute("src", "/storage/thumbs/1.jpg");
      expect(screen.getByTestId("photo-main")).toHaveAttribute("src", "/storage/1.jpg");
      await user.click(screen.getByTestId("button-lightbox-next"));
      expect(screen.getByTestId("photo-placeholder")).toHaveAttribute("src", "/storage/thumbs/2.jpg");
      expect(screen.getByTestId("photo-main")).toHaveAttribute("src", "/storage/2.jpg");
    });

    it("has no placeholder layer when a picture has no small copy", async () => {
      getMediaMock.mockResolvedValue({ data: [pic(1, { thumbnail_url: null })] });
      const user = userEvent.setup();
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await user.click(await screen.findByTestId("album-card-Kadoma"));
      expect(await screen.findByTestId("photo-main")).toBeInTheDocument();
      expect(screen.queryByTestId("photo-placeholder")).toBeNull();
    });

    it("falls back to the full picture when there is no small copy", async () => {
      getMediaMock.mockResolvedValue({ data: [pic(1, { thumbnail_url: null })] });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      expect((await screen.findByTestId("album-card-Kadoma")).querySelector("img")).toHaveAttribute("src", "/storage/1.jpg");
    });

    it("shows the date the pictures were taken instead of the upload date", async () => {
      getMediaMock.mockResolvedValue({ data: [pic(1, { event_date: "2026-11-30" })] });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      const date = await screen.findByTestId("album-date-Kadoma");
      expect(date).toHaveTextContent("November 30, 2026");
      expect(date).not.toHaveTextContent("December");
    });

    it("opens the picture full screen with its caption, moves, and closes with Escape", async () => {
      getMediaMock.mockResolvedValue({ data: [pic(1, { caption: "Opening remarks" }), pic(2, { caption: "Panel" })] });
      const user = userEvent.setup();
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await user.click(await screen.findByTestId("album-card-Kadoma"));

      await user.click(await screen.findByTestId("button-fullscreen"));
      const box = await screen.findByTestId("picture-lightbox");
      expect(box.querySelector("img")).toHaveAttribute("src", "/storage/1.jpg");
      expect(screen.getByTestId("lightbox-caption")).toHaveTextContent("Opening remarks");

      await user.keyboard("{ArrowRight}");
      expect(screen.getByTestId("picture-lightbox").querySelector("img")).toHaveAttribute("src", "/storage/2.jpg");
      expect(screen.getByTestId("lightbox-caption")).toHaveTextContent("Panel");
      // the page's own viewer followed along, and moved exactly one picture
      expect(screen.getByTestId("photo-counter")).toHaveTextContent("2 / 2");

      await user.keyboard("{Escape}");
      expect(screen.queryByTestId("picture-lightbox")).toBeNull();
    });

    it("also opens full screen by clicking the picture", async () => {
      getMediaMock.mockResolvedValue({ data: [pic(1), pic(2)] });
      const user = userEvent.setup();
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await user.click(await screen.findByTestId("album-card-Kadoma"));
      await user.click((await screen.findByTestId("photo-main")));
      expect(await screen.findByTestId("picture-lightbox")).toBeInTheDocument();
    });
  });

  describe("static viewer controls", () => {
    beforeEach(() => {
      window.scrollTo = vi.fn() as unknown as typeof window.scrollTo;
    });

    it("gives the arrows and full-screen button no transform centring and no animation, so a press cannot move them", async () => {
      getMediaMock.mockResolvedValue({
        data: [1, 2].map((id) => ({ id, type: "image", title: "Kadoma", category: "Kadoma", file_url: `/storage/${id}.jpg`, published_at: "2026-12-01T08:00:00Z" })),
      });
      const user = userEvent.setup();
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await user.click(await screen.findByTestId("album-card-Kadoma"));

      for (const id of ["button-lightbox-prev", "button-lightbox-next", "button-fullscreen"]) {
        const button = await screen.findByTestId(id);
        expect(button.className, id).toContain("btn-static");
        expect(button.className, id).not.toMatch(/translate|transition|animate/);
      }

      await user.click(screen.getByTestId("button-fullscreen"));
      for (const id of ["lightbox-prev", "lightbox-next", "lightbox-close"]) {
        const button = await screen.findByTestId(id);
        expect(button.className, id).toContain("btn-static");
        expect(button.className, id).not.toMatch(/translate|transition|animate/);
      }
    });
  });

  describe("album order", () => {
    const pic = (id: number, category: string, extra: Record<string, unknown> = {}) => ({
      id, type: "image", title: category, category, file_url: `/storage/${id}.jpg`, published_at: "2026-12-15T08:00:00Z", display_order: 0, ...extra,
    });
    const order = () => screen.getAllByTestId(/^album-card-/).map((card) => card.getAttribute("data-testid")!.replace("album-card-", ""));

    it("lists albums newest first by the date taken, so an album rolled back to its event date moves down", async () => {
      getMediaMock.mockResolvedValue({
        data: [
          pic(1, "Uploaded today, held in March", { event_date: "2026-03-10" }),
          pic(2, "Held last week", { event_date: "2026-12-08" }),
          pic(3, "No date taken"), // uses the upload date, 15 Dec
        ],
      });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await screen.findByTestId("album-card-Held last week");
      expect(order()).toEqual(["No date taken", "Held last week", "Uploaded today, held in March"]);
    });

    it("sorts only by the event date, whatever the display order or upload order", async () => {
      getMediaMock.mockResolvedValue({
        data: [
          pic(1, "Oldest event", { event_date: "2025-01-01", display_order: 1, published_at: "2026-12-15T08:00:00Z" }),
          pic(2, "Newest event", { event_date: "2026-12-01", display_order: 2, published_at: "2026-01-02T08:00:00Z" }),
          pic(3, "Middle event", { event_date: "2026-06-15", display_order: 0, published_at: "2026-12-10T08:00:00Z" }),
        ],
      });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await screen.findByTestId("album-card-Newest event");
      expect(order()).toEqual(["Newest event", "Middle event", "Oldest event"]);
    });

    it("sorts videos by their event date too and shows it", async () => {
      getMediaMock.mockResolvedValue({
        data: [
          { id: 10, type: "video", title: "Posted last, held long ago", file_url: "/storage/a.mp4", event_date: "2025-03-05", published_at: "2026-12-14T08:00:00Z" },
          { id: 11, type: "video", title: "Posted first, held recently", file_url: "/storage/b.mp4", event_date: "2026-11-20", published_at: "2026-02-01T08:00:00Z" },
          { id: 12, type: "video", title: "No event date", file_url: "/storage/c.mp4", published_at: "2026-06-01T08:00:00Z" },
        ],
      });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await screen.findByTestId("video-card-10");
      const ids = screen.getAllByTestId(/^video-card-/).map((card) => card.getAttribute("data-testid"));
      expect(ids).toEqual(["video-card-11", "video-card-12", "video-card-10"]);
      expect(screen.getByTestId("video-card-10")).toHaveTextContent("March 5, 2025");
      expect(screen.getByTestId("video-card-12")).toHaveTextContent("June 1, 2026");
    });
  });

  describe("location", () => {
    beforeEach(() => {
      window.scrollTo = vi.fn() as unknown as typeof window.scrollTo;
    });

    it("shows an album's location on the card and inside the album, using the first picture that has one", async () => {
      getMediaMock.mockResolvedValue({
        data: [
          { id: 1, type: "image", title: "A", category: "Awards", file_url: "/storage/1.jpg", published_at: "2026-12-01T08:00:00Z" },
          { id: 2, type: "image", title: "B", category: "Awards", location: "  Harare, Rainbow Towers ", file_url: "/storage/2.jpg", published_at: "2026-12-01T08:00:00Z" },
        ],
      });
      const user = userEvent.setup();
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      const card = await screen.findByTestId("album-card-Awards");
      expect(screen.getByTestId("album-location-Awards")).toHaveTextContent("Harare, Rainbow Towers");
      await user.click(card);
      expect(await screen.findByTestId("text-album-location")).toHaveTextContent("Harare, Rainbow Towers");
    });

    it("leaves out the map pin when no location was entered", async () => {
      getMediaMock.mockResolvedValue({
        data: [{ id: 1, type: "image", title: "A", category: "Events", file_url: "/storage/1.jpg", published_at: "2026-12-01T08:00:00Z" }],
      });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      expect(await screen.findByTestId("album-card-Events")).toBeInTheDocument();
      expect(screen.queryByTestId("album-location-Events")).toBeNull();
    });

    it("shows a video's location on its card", async () => {
      getMediaMock.mockResolvedValue({
        data: [{ id: 9, type: "video", title: "Clip", location: "Bulawayo", file_url: "/storage/clip.mp4", published_at: "2026-12-01T08:00:00Z" }],
      });
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);

      expect(await screen.findByTestId("video-location-9")).toHaveTextContent("Bulawayo");
    });
  });

  describe("videos", () => {
    beforeEach(() => {
      window.scrollTo = vi.fn() as unknown as typeof window.scrollTo; // jsdom does not implement it
    });

    const open = async (items: any[], id: number) => {
      getMediaMock.mockResolvedValue({ data: items });
      const user = userEvent.setup();
      renderWithProviders(<PhotosPage onNavigate={vi.fn()} />);
      await user.click(await screen.findByTestId(`video-card-${id}`));
      return screen.findByTestId("inline-video-player");
    };

    it("plays a YouTube link in an embedded player and uses its thumbnail", async () => {
      const player = await open(
        [{ id: 5, type: "video", title: "Awards", file_url: null, external_url: "https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10", thumbnail_url: null, published_at: "2026-12-01T08:00:00Z" }],
        5,
      );
      const frame = player.querySelector("iframe");
      expect(frame).not.toBeNull();
      expect(frame).toHaveAttribute("src", "https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0");
      expect(player.querySelector("video")).toBeNull();
      expect(screen.getByTestId("video-card-5").querySelector("img")).toHaveAttribute("src", "https://img.youtube.com/vi/dQw4w9WgXcQ/hqdefault.jpg");
    });

    it("plays a youtu.be short link and a Vimeo link in embedded players", async () => {
      const short = await open([{ id: 6, type: "video", title: "Short", external_url: "https://youtu.be/abcdefghijk" }], 6);
      expect(short.querySelector("iframe")).toHaveAttribute("src", expect.stringContaining("/embed/abcdefghijk"));
    });

    it("embeds a Vimeo link", async () => {
      const player = await open([{ id: 7, type: "video", title: "Vimeo", external_url: "https://vimeo.com/123456789" }], 7);
      expect(player.querySelector("iframe")).toHaveAttribute("src", "https://player.vimeo.com/video/123456789");
    });

    it("embeds a Facebook video link", async () => {
      const player = await open(
        [{ id: 9, type: "video", title: "Facebook", external_url: "https://www.facebook.com/zimbabwemediacommission/videos/1502059288438754" }],
        9,
      );
      const frame = player.querySelector("iframe");
      expect(frame).not.toBeNull();
      expect(frame?.getAttribute("src")).toContain("facebook.com/plugins/video.php");
      expect(frame?.getAttribute("src")).toContain("1502059288438754");
      expect(player.querySelector("video")).toBeNull();
    });

    it("plays an uploaded video file and shows its first frame when there is no thumbnail", async () => {
      const player = await open(
        [{ id: 8, type: "video", title: "Upload", file_url: "https://portal.test/storage/website/media/a.mp4", thumbnail_url: null, published_at: "2026-12-01T08:00:00Z" }],
        8,
      );
      expect(player.querySelector("video")).toHaveAttribute("src", "https://portal.test/storage/website/media/a.mp4");
      expect(player.querySelector("iframe")).toBeNull();
      const card = screen.getByTestId("video-card-8");
      expect(card.querySelector("img")).toBeNull();
      expect(card.querySelector("video")).toHaveAttribute("src", "https://portal.test/storage/website/media/a.mp4#t=0.5");
    });

    it("plays a bare link to a video file with the normal player", async () => {
      const player = await open([{ id: 9, type: "video", title: "Hosted", file_url: null, external_url: "https://cdn.example.com/clip.mp4" }], 9);
      expect(player.querySelector("video")).toHaveAttribute("src", "https://cdn.example.com/clip.mp4");
    });

    it("formats the date and never shows the word undefined", async () => {
      const player = await open(
        [{ id: 10, type: "video", title: "Dated", file_url: "/storage/c.mp4", thumbnail_url: "/storage/t.jpg", published_at: "2026-12-01T08:00:00Z" }],
        10,
      );
      expect(player).toHaveTextContent("December 1, 2026");
      expect(player).not.toHaveTextContent("undefined");
      expect(screen.getByTestId("video-card-10")).not.toHaveTextContent("undefined");
    });
  });
});
