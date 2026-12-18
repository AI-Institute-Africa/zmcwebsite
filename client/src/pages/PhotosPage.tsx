import { useState, useEffect, useRef } from "react";
import { createPortal } from "react-dom";
import { Camera, ChevronLeft, ChevronRight, ZoomIn, Calendar, MapPin, Video, Play, X, Images, Maximize2 } from "lucide-react";
import PageHero from "../components/PageHero";
import BackLink from "../components/BackLink";
import { AlbumSkeleton, LoadingStatus } from "../components/Loading";
import { portalApi } from "../lib/api";
import { PictureLightbox } from "../components/PictureSlider";

interface PhotosPageProps {
  onNavigate: (page: string) => void;
}

interface GalleryPhoto {
  id: string;
  url: string;
  /** A small copy for cards and grids; the full picture is only loaded in the viewer. */
  thumb?: string;
  /** What PR wrote for this one picture (not the album description). */
  caption?: string;
  isCover?: boolean;
}

interface GalleryAlbum {
  id: string;
  title: string;
  date?: string;
  location?: string;
  description?: string;
  cover?: string;
  coverId?: string;
  photos: GalleryPhoto[];
}

interface VideoRecord {
  id: string;
  title: string;
  /** Direct video file (an upload, or a link to a .mp4/.webm file). */
  url: string;
  /** Set for YouTube / Vimeo links, which play in an embedded player instead. */
  embedUrl?: string;
  thumbnail?: string;
  date?: string;
  location?: string;
  duration?: string;
}

const YOUTUBE_ID = /(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([\w-]{11})/i;
const VIMEO_ID = /vimeo\.com\/(?:video\/)?(\d+)/i;
const FACEBOOK_VIDEO = /facebook\.com\/.+\/videos\/(\d+)/i;

/** YouTube/Vimeo/Facebook links can't play in a <video> tag, so turn them into embed URLs. */
const videoEmbed = (link?: string | null): { embedUrl: string; thumbnail?: string } | null => {
  if (!link) return null;
  const youtube = link.match(YOUTUBE_ID);
  if (youtube) {
    return {
      embedUrl: `https://www.youtube-nocookie.com/embed/${youtube[1]}?rel=0`,
      thumbnail: `https://img.youtube.com/vi/${youtube[1]}/hqdefault.jpg`,
    };
  }
  const vimeo = link.match(VIMEO_ID);
  if (vimeo) return { embedUrl: `https://player.vimeo.com/video/${vimeo[1]}` };
  if (FACEBOOK_VIDEO.test(link)) {
    const url = link.split("?")[0];
    return { embedUrl: `https://www.facebook.com/plugins/video.php?show_text=false&href=${encodeURIComponent(url)}` };
  }
  return null;
};

const formatMediaDate = (value?: string | null) => {
  if (!value) return undefined;
  // A plain date (2026-11-30) is read as that calendar day, not as midnight UTC.
  const date = new Date(/^\d{4}-\d{2}-\d{2}$/.test(value) ? `${value}T12:00:00` : value);
  return Number.isNaN(date.getTime())
    ? undefined
    : date.toLocaleDateString("en-US", { month: "long", day: "numeric", year: "numeric" });
};

const MEDIA_PAGE_SIZE = 100; // the largest page the API serves
const MEDIA_MAX_PAGES = 10; // safety stop: up to 1,000 items

/** Every published item. The API pages its answer (15 by default), so ask for big pages and keep going until the last one. */
const loadAllMedia = async (): Promise<any[]> => {
  const all: any[] = [];
  for (let page = 1; page <= MEDIA_MAX_PAGES; page++) {
    const response: any = await portalApi.getMedia({ limit: MEDIA_PAGE_SIZE, page });
    const items = response?.data ?? response ?? [];
    all.push(...(Array.isArray(items) ? items : []));
    const lastPage = Number(response?.last_page ?? 1);
    if (!Array.isArray(items) || items.length === 0 || page >= lastPage) break;
  }
  return all;
};

export default function PhotosPage({ onNavigate }: PhotosPageProps) {
  const [albums, setAlbums] = useState<GalleryAlbum[]>([]);
  const [videos, setVideos] = useState<VideoRecord[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [selectedAlbum, setSelectedAlbum] = useState<string | null>(null);
  const [activePhoto, setActivePhoto] = useState(0);
  const [fullscreen, setFullscreen] = useState(false);
  const [playingVideo, setPlayingVideo] = useState<VideoRecord | null>(null);

  useEffect(() => {
    let active = true;

    loadAllMedia()
      .then((items: any[]) => {
        if (!active) return;

        const images = items.filter((item: any) => item.type === "image");
        const videoItems = items.filter((item: any) => item.type === "video");

        const grouped = new Map<string, { photos: GalleryPhoto[]; date?: string; eventDate?: string; location?: string; description?: string }>();
        for (const item of images) {
          // An album is named by the "Album name" PR typed; when that was left empty, by the upload's Title.
          const category = (item.category && String(item.category).trim()) || (item.title && String(item.title).trim()) || "General";
          const entry = grouped.get(category) || { photos: [], date: undefined, eventDate: undefined, location: undefined, description: undefined };
          entry.photos.push({
            id: String(item.id),
            url: item.file_url,
            thumb: item.thumbnail_url || undefined,
            caption: item.caption && String(item.caption).trim() ? String(item.caption).trim() : undefined,
            isCover: Boolean(item.is_cover),
          });
          if (!entry.date && item.published_at) entry.date = item.published_at;
          // The day the pictures were taken, when PR entered it; otherwise the upload date is shown.
          if (!entry.eventDate && item.event_date) entry.eventDate = item.event_date;
          // An album shows the first location its pictures were given.
          if (!entry.location && item.location && String(item.location).trim()) entry.location = String(item.location).trim();
          if (!entry.description && item.description && String(item.description).trim()) entry.description = String(item.description).trim();
          grouped.set(category, entry);
        }

        // Newest first by the event date PR entered (the upload date only when none was entered),
        // so rolling an album back to its real date moves it to where it belongs.
        const time = (value?: string) => {
          const parsed = value ? Date.parse(/^\d{4}-\d{2}-\d{2}$/.test(value) ? `${value}T12:00:00` : value) : NaN;
          return Number.isNaN(parsed) ? 0 : parsed;
        };
        setAlbums(
          Array.from(grouped.entries())
            .sort(([, a], [, b]) => time(b.eventDate ?? b.date) - time(a.eventDate ?? a.date))
            .map(([title, { photos, date, eventDate, location, description }]) => ({
              id: title,
              title,
              date: formatMediaDate(eventDate) ?? formatMediaDate(date),
              location,
              description,
              // The picture PR chose as the cover; otherwise the first one.
              cover: (photos.find((photo) => photo.isCover) ?? photos[0])?.thumb || (photos.find((photo) => photo.isCover) ?? photos[0])?.url,
              coverId: (photos.find((photo) => photo.isCover) ?? photos[0])?.id,
              photos,
            })),
        );

        setVideos(
          [...videoItems]
            .sort((a: any, b: any) => time(b.event_date ?? b.published_at) - time(a.event_date ?? a.published_at))
            .map((item: any) => {
            // An uploaded file wins; otherwise the pasted link (YouTube/Vimeo embed, or a direct video URL).
            const embed = item.file_url ? null : videoEmbed(item.external_url);
            return {
              id: String(item.id),
              title: item.title,
              url: item.file_url || (embed ? "" : item.external_url || ""),
              embedUrl: embed?.embedUrl,
              thumbnail: item.thumbnail_url || embed?.thumbnail,
              date: formatMediaDate(item.event_date) ?? formatMediaDate(item.published_at),
              location: item.location ? String(item.location).trim() || undefined : undefined,
            };
          }),
        );
      })
      .catch(() => {
        if (active) {
          setAlbums([]);
          setVideos([]);
        }
      })
      .finally(() => {
        if (active) setIsLoading(false);
      });

    return () => {
      active = false;
    };
  }, []);

  const activeAlbum = albums.find((a) => a.id === selectedAlbum);

  const navigatePhoto = (direction: number) => {
    if (!activeAlbum) return;
    setActivePhoto((prev) => (prev + direction + activeAlbum.photos.length) % activeAlbum.photos.length);
  };

  const currentPhoto = activeAlbum ? activeAlbum.photos[activePhoto] : null;
  const photoCount = activeAlbum?.photos.length ?? 0;

  // Arrow keys move through the open album (not while typing somewhere).
  useEffect(() => {
    if (!activeAlbum || photoCount < 2 || fullscreen) return; // the full-screen viewer has its own keys
    const onKey = (event: KeyboardEvent) => {
      const target = event.target as HTMLElement | null;
      if (target && (target.isContentEditable || ["INPUT", "TEXTAREA", "SELECT"].includes(target.tagName))) return;
      if (event.key === "ArrowLeft") navigatePhoto(-1);
      if (event.key === "ArrowRight") navigatePhoto(1);
    };
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  });

  // Load the neighbouring pictures ahead of time so moving to them does not show an empty frame.
  useEffect(() => {
    if (!activeAlbum || photoCount < 2) return;
    for (const offset of [1, -1]) {
      const neighbour = activeAlbum.photos[(activePhoto + offset + photoCount) % photoCount];
      if (neighbour?.url) new Image().src = neighbour.url;
    }
  }, [activeAlbum, activePhoto, photoCount]);

  // Swipe left/right on a phone.
  const swipeStart = useRef<{ x: number; y: number } | null>(null);
  const onSwipeStart = (event: React.TouchEvent) => {
    const touch = event.touches[0];
    swipeStart.current = touch ? { x: touch.clientX, y: touch.clientY } : null;
  };
  const onSwipeEnd = (event: React.TouchEvent) => {
    const start = swipeStart.current;
    swipeStart.current = null;
    const touch = event.changedTouches[0];
    if (!start || !touch) return;
    const dx = touch.clientX - start.x;
    const dy = touch.clientY - start.y;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) navigatePhoto(dx < 0 ? 1 : -1);
  };

  return (
    <div className="animate-fadeIn pt-[var(--header-h,140px)] md:pt-[var(--header-h,180px)]">
      <PageHero
        title="Gallery"
        subtitle="Browse photos and videos from ZMC events, workshops, and activities"
        breadcrumbs={[{ label: "Home", onClick: () => onNavigate("home") }, { label: "Media Centre", onClick: () => onNavigate("media-hub") }, { label: "Gallery" }]}
      />

      <div className="py-12 md:py-16 px-4 md:px-8">
        <div className="max-w-[1200px] mx-auto">
          {isLoading ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 md:gap-6" aria-busy="true">
              <LoadingStatus label="Loading gallery" />
              {[0, 1, 2, 3, 4, 5].map((item) => (
                <AlbumSkeleton key={item} />
              ))}
            </div>
          ) : albums.length === 0 && videos.length === 0 ? (
            <div className="text-center py-20 bg-white rounded-3xl border" style={{ borderColor: "var(--neutral-100)" }}>
              <Camera className="w-16 h-16 mx-auto mb-4" style={{ color: "var(--neutral-200)" }} />
              <h3 className="text-xl font-semibold mb-2" style={{ color: "var(--neutral-800)" }}>No media available yet</h3>
              <p style={{ color: "var(--neutral-500)" }}>Photos and videos will appear here once they are published.</p>
            </div>
          ) : !selectedAlbum ? (
            <>
              <div className="text-center mb-10 md:mb-12">
                <Camera className="w-10 h-10 md:w-12 md:h-12 mx-auto mb-4" style={{ color: "var(--primary)" }} />
                <h2 className="text-xl md:text-2xl mb-3" style={{ color: "var(--primary-dark)" }}>Photo Albums</h2>
                <p className="text-sm md:text-base max-w-[600px] mx-auto" style={{ color: "var(--neutral-600)" }}>
                  Explore our collection of photos from various ZMC events and activities across Zimbabwe.
                </p>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 md:gap-6 mb-16">
                {albums.map((album) => {
                  const side = album.photos.filter((photo) => photo.id !== album.coverId).slice(0, 2);
                  const collage = side.length === 2;
                  return (
                    <button
                      key={album.id}
                      onClick={() => {
                        setSelectedAlbum(album.id);
                        setActivePhoto(0);
                      }}
                      className="text-left rounded-2xl overflow-hidden transition-all duration-300 hover:-translate-y-1 hover:shadow-xl cursor-pointer p-0 bg-white group flex flex-col"
                      style={{ boxShadow: "var(--shadow-md)", border: "1px solid var(--neutral-100)" }}
                      data-testid={`album-card-${album.id}`}
                    >
                      <div className={`relative overflow-hidden bg-neutral-200 h-52 md:h-60 ${collage ? "grid grid-cols-3 grid-rows-2 gap-0.5" : ""}`}>
                        <img
                          src={album.cover || album.photos?.[0]?.thumb || album.photos?.[0]?.url}
                          alt={album.title}
                          loading="lazy"
                          className={`w-full h-full object-cover transition-transform duration-500 group-hover:scale-105 ${collage ? "col-span-2 row-span-2" : ""}`}
                        />
                        {collage &&
                          side.map((photo) => (
                            <img
                              key={photo.id}
                              src={photo.thumb || photo.url}
                              alt=""
                              loading="lazy"
                              className="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                            />
                          ))}
                        <div className="absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-black/60 to-transparent pointer-events-none" />
                        <div
                          className="absolute bottom-3 left-3 flex items-center gap-1.5 bg-white/95 text-xs font-semibold px-2.5 py-1 rounded-full"
                          style={{ color: "var(--primary-dark)" }}
                          data-testid={`album-count-${album.id}`}
                        >
                          <Images className="w-3.5 h-3.5" />
                          {album.photos.length} {album.photos.length === 1 ? "photo" : "photos"}
                        </div>
                        <div className="absolute inset-0 bg-black/0 group-hover:bg-black/15 transition-all flex items-center justify-center pointer-events-none">
                          <ZoomIn className="w-8 h-8 text-white opacity-0 group-hover:opacity-90 transition-opacity" />
                        </div>
                      </div>
                      <div className="p-4 md:p-5 flex flex-col flex-1">
                        <h3 className="text-base md:text-lg font-semibold mb-1.5 line-clamp-2" style={{ color: "var(--neutral-800)" }}>
                          {album.title}
                        </h3>
                        {album.description && (
                          <p className="text-sm mb-3 line-clamp-2" style={{ color: "var(--neutral-600)" }} data-testid={`album-description-${album.id}`}>
                            {album.description}
                          </p>
                        )}
                        {(album.date || album.location) && (
                          <div className="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1.5 pt-3 text-xs md:text-sm" style={{ color: "var(--neutral-500)", borderTop: "1px solid var(--neutral-100)" }}>
                            {album.date && (
                              <span className="flex items-center gap-1.5" data-testid={`album-date-${album.id}`}>
                                <Calendar className="w-3.5 h-3.5 shrink-0" />
                                {album.date}
                              </span>
                            )}
                            {album.location && (
                              <span className="flex items-center gap-1.5 min-w-0" data-testid={`album-location-${album.id}`}>
                                <MapPin className="w-3.5 h-3.5 shrink-0" />
                                <span className="truncate">{album.location}</span>
                              </span>
                            )}
                          </div>
                        )}
                      </div>
                    </button>
                  );
                })}

              </div>

              {/* Videos Section */}
              <div className="text-center mb-10 md:mb-12">
                <Video className="w-10 h-10 md:w-12 md:h-12 mx-auto mb-4" style={{ color: "var(--primary)" }} />
                <h2 className="text-xl md:text-2xl mb-3" style={{ color: "var(--primary-dark)" }}>Videos</h2>
                <p className="text-sm md:text-base max-w-[600px] mx-auto" style={{ color: "var(--neutral-600)" }}>
                  Watch highlights from ZMC events, training workshops, and stakeholder engagements.
                </p>
              </div>

              {playingVideo && (
                <div
                  className="mb-8 rounded-2xl overflow-hidden"
                  style={{ boxShadow: "var(--shadow-md)", border: "1px solid var(--neutral-100)" }}
                  data-testid="inline-video-player"
                >
                  <div className="aspect-video bg-black">
                    {playingVideo.embedUrl ? (
                      <iframe
                        key={playingVideo.id}
                        src={playingVideo.embedUrl}
                        title={playingVideo.title}
                        loading="lazy"
                        allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                        allowFullScreen
                        referrerPolicy="strict-origin-when-cross-origin"
                        className="w-full h-full border-0"
                      />
                    ) : (
                      <video
                        key={playingVideo.id}
                        src={playingVideo.url}
                        poster={playingVideo.thumbnail}
                        controls
                        preload="metadata"
                        playsInline
                        className="w-full h-full"
                      />
                    )}
                  </div>
                  <div className="p-4 md:p-5 bg-white flex items-start justify-between gap-4">
                    <div>
                      <h3 className="text-base md:text-lg font-semibold mb-1" style={{ color: "var(--neutral-800)" }}>
                        {playingVideo.title}
                      </h3>
                      <p className="text-sm m-0" style={{ color: "var(--neutral-500)" }}>
                        {[playingVideo.date, playingVideo.duration].filter(Boolean).join(" · ")}
                      </p>
                    </div>
                    <button
                      onClick={() => setPlayingVideo(null)}
                      className="flex items-center gap-1 text-sm font-semibold bg-transparent border-none cursor-pointer"
                      style={{ color: "var(--primary)" }}
                      data-testid="button-close-video"
                    >
                      <X className="w-4 h-4" /> Close
                    </button>
                  </div>
                </div>
              )}

              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 md:gap-6">
                {videos.map((video) => (
                  <button
                    key={video.id}
                    onClick={() => {
                      setPlayingVideo(video);
                      window.scrollTo({ top: document.getElementById("inline-video-player")?.offsetTop || 0, behavior: "smooth" });
                    }}
                    className="text-left rounded-2xl overflow-hidden transition-all hover:-translate-y-1 cursor-pointer border-none p-0 bg-white group"
                    style={{
                      boxShadow: "var(--shadow-md)",
                      border: playingVideo?.id === video.id ? "2px solid var(--primary)" : "1px solid var(--neutral-100)",
                    }}
                    data-testid={`video-card-${video.id}`}
                  >
                    <div className="h-48 md:h-56 relative overflow-hidden bg-neutral-200">
                      {video.thumbnail ? (
                        <img
                          src={video.thumbnail}
                          alt={video.title}
                          loading="lazy"
                          className="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                        />
                      ) : video.url ? (
                        // No thumbnail was uploaded: show the first frame of the video itself.
                        <video
                          src={`${video.url}#t=0.5`}
                          preload="metadata"
                          muted
                          playsInline
                          aria-hidden="true"
                          tabIndex={-1}
                          className="w-full h-full object-cover pointer-events-none"
                          style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
                        />
                      ) : (
                        <div className="w-full h-full" style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }} />
                      )}
                      <div className="absolute inset-0 flex items-center justify-center bg-black/20 group-hover:bg-black/35 transition-all">
                        <div className="w-16 h-16 rounded-full bg-white/25 backdrop-blur-sm flex items-center justify-center group-hover:bg-white/40 group-hover:scale-110 transition-all">
                          <Play className="w-8 h-8 text-white ml-1" fill="white" />
                        </div>
                      </div>
                      {video.duration && (
                        <div className="absolute bottom-3 right-3 bg-black/60 text-white text-xs px-2.5 py-1 rounded-full">
                          {video.duration}
                        </div>
                      )}
                    </div>
                    <div className="p-4 md:p-5">
                      <h3 className="text-base md:text-lg font-semibold mb-2" style={{ color: "var(--neutral-800)" }}>
                        {video.title}
                      </h3>
                      <div className="flex items-center gap-2 text-xs md:text-sm" style={{ color: "var(--neutral-500)" }}>
                        <Calendar className="w-3.5 h-3.5" />
                        {video.date}
                      </div>
                      {video.location && (
                        <div className="flex items-center gap-2 text-xs md:text-sm mt-1" style={{ color: "var(--neutral-500)" }} data-testid={`video-location-${video.id}`}>
                          <MapPin className="w-3.5 h-3.5" />
                          {video.location}
                        </div>
                      )}
                    </div>
                  </button>
                ))}
              </div>
            </>
          ) : activeAlbum ? (
            <>
              <div className="mb-8">
                <BackLink
                  label="Back to Albums"
                  onClick={() => setSelectedAlbum(null)}
                  testId="button-back-to-albums"
                  className="mb-6"
                />
                <h2 className="text-xl md:text-2xl mb-2" style={{ color: "var(--primary-dark)" }} data-testid="text-album-title">
                  {activeAlbum.title}
                </h2>
                {activeAlbum.description && (
                  <p className="text-sm md:text-base mb-3 max-w-[720px]" style={{ color: "var(--neutral-600)" }} data-testid="text-album-description">
                    {activeAlbum.description}
                  </p>
                )}
                <div className="flex items-center gap-4 flex-wrap text-sm" style={{ color: "var(--neutral-500)" }}>
                  {activeAlbum.date && (
                    <span className="flex items-center gap-1.5">
                      <Calendar className="w-4 h-4" />
                      {activeAlbum.date}
                    </span>
                  )}
                  {activeAlbum.location && (
                    <span className="flex items-center gap-1.5" data-testid="text-album-location">
                      <MapPin className="w-4 h-4" />
                      {activeAlbum.location}
                    </span>
                  )}
                  <span className="flex items-center gap-1.5">
                    <Camera className="w-4 h-4" />
                    {activeAlbum.photos.length} {activeAlbum.photos.length === 1 ? "photo" : "photos"}
                  </span>
                </div>
              </div>

              {currentPhoto && (
                <div
                  className="rounded-2xl overflow-hidden mb-6 bg-neutral-900"
                  style={{ boxShadow: "var(--shadow-md)" }}
                  data-testid="inline-photo-viewer"
                >
                  <div
                    className="relative aspect-[4/3] sm:aspect-[16/10] md:aspect-[16/9] flex items-center justify-center select-none"
                    onTouchStart={onSwipeStart}
                    onTouchEnd={onSwipeEnd}
                    style={{ touchAction: "pan-y" }}
                  >
                    {/* The small copy is already loaded (it is in the grid below), so something shows instantly while the full picture arrives. */}
                    {currentPhoto.thumb && (
                      <img
                        key={`placeholder-${currentPhoto.id}`}
                        src={currentPhoto.thumb}
                        alt=""
                        aria-hidden="true"
                        draggable={false}
                        className="absolute inset-0 w-full h-full object-contain pointer-events-none"
                        data-testid="photo-placeholder"
                      />
                    )}
                    <img
                      key={currentPhoto.id}
                      src={currentPhoto.url}
                      alt={currentPhoto.caption || activeAlbum.title}
                      draggable={false}
                      decoding="async"
                      fetchPriority="high"
                      className="relative w-full h-full object-contain cursor-zoom-in"
                      onClick={() => setFullscreen(true)}
                      data-testid="photo-main"
                    />
                    <button
                      type="button"
                      onClick={() => setFullscreen(true)}
                      className="btn-static absolute top-3 left-3 w-9 h-9 rounded-full flex items-center justify-center text-white bg-black/55 hover:bg-black/75 border-none cursor-pointer touch-manipulation"
                      aria-label="View picture full screen"
                      data-testid="button-fullscreen"
                    >
                      <Maximize2 className="w-4 h-4" />
                    </button>
                    {photoCount > 1 && (
                      <>
                        <div
                          className="absolute top-3 right-3 bg-black/55 text-white text-xs px-2.5 py-1 rounded-full pointer-events-none"
                          data-testid="photo-counter"
                        >
                          {activePhoto + 1} / {photoCount}
                        </div>
                        <button
                          type="button"
                          onClick={() => navigatePhoto(-1)}
                          className="btn-static absolute left-2 md:left-3 inset-y-0 my-auto w-11 h-11 rounded-full flex items-center justify-center text-white bg-black/60 hover:bg-black/75 ring-1 ring-white/50 border-none cursor-pointer touch-manipulation focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
                          aria-label="Previous photo"
                          data-testid="button-lightbox-prev"
                        >
                          <ChevronLeft className="w-6 h-6" />
                        </button>
                        <button
                          type="button"
                          onClick={() => navigatePhoto(1)}
                          className="btn-static absolute right-2 md:right-3 inset-y-0 my-auto w-11 h-11 rounded-full flex items-center justify-center text-white bg-black/60 hover:bg-black/75 ring-1 ring-white/50 border-none cursor-pointer touch-manipulation focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
                          aria-label="Next photo"
                          data-testid="button-lightbox-next"
                        >
                          <ChevronRight className="w-6 h-6" />
                        </button>
                      </>
                    )}
                  </div>
                  {/* Same height for every picture of the album, so the page below does not jump while moving between pictures. */}
                  {activeAlbum.photos.some((photo) => photo.caption) && (
                    <p
                      className="text-white/90 text-sm md:text-base m-0 px-4 py-3 md:px-6 min-h-[5.5rem] md:min-h-[4.5rem] line-clamp-3"
                      data-testid="photo-caption"
                    >
                      {currentPhoto.caption}
                    </p>
                  )}
                </div>
              )}

              <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 md:gap-4">
                {activeAlbum.photos.map((photo, index) => (
                  <button
                    key={photo.id}
                    onClick={() => setActivePhoto(index)}
                    className="aspect-square rounded-xl overflow-hidden cursor-pointer relative group border-none p-0 bg-neutral-200"
                    style={{ outline: index === activePhoto ? "3px solid var(--primary)" : "none" }}
                    data-testid={`photo-${photo.id}`}
                  >
                    <img src={photo.thumb || photo.url} alt={photo.caption || activeAlbum.title} loading="lazy" className="w-full h-full object-cover" />
                    <div className="absolute inset-0 bg-black/0 group-hover:bg-black/25 transition-all" />
                  </button>
                ))}
              </div>
            </>
          ) : null}
        </div>
      </div>
      {fullscreen &&
        activeAlbum &&
        currentPhoto &&
        // Straight into <body>, so the page's slide-in animation cannot trap the fixed overlay.
        createPortal(
          <PictureLightbox
            pictures={activeAlbum.photos.map((photo) => photo.url)}
            index={activePhoto}
            alt={activeAlbum.title}
            caption={currentPhoto.caption}
            onIndexChange={setActivePhoto}
            onClose={() => setFullscreen(false)}
          />,
          document.body,
        )}
    </div>
  );
}
