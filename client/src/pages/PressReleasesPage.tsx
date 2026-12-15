import { useState, useEffect } from "react";
import { Newspaper, Calendar, BellRing, ArrowRight } from "lucide-react";
import { useLocation, useParams } from "wouter";
import PageHero from "../components/PageHero";
import BackLink from "../components/BackLink";
import { portalApi, portalAssetUrl } from "../lib/api";
import PictureSlider, { PictureLightbox } from "../components/PictureSlider";
import { DetailSkeleton, EventCardSkeleton, LoadingStatus } from "../components/Loading";

interface PressReleasesPageProps {
  onNavigate: (page: string) => void;
}

const imageUrl = (item: any) => portalAssetUrl(item.image_path);

const MAX_CARD_THUMBS = 4;

// Every attached picture of a press release (first = main picture), de-duplicated.
const attachedPictures = (item: any): string[] => {
  const paths: string[] = Array.isArray(item?.image_paths) ? item.image_paths : [];
  const all = paths.length ? paths : item?.image_path ? [item.image_path] : [];
  return Array.from(new Set<string>(all))
    .map((path) => portalAssetUrl(path))
    .filter((url): url is string => Boolean(url));
};

// The excerpt field is capped at 160 characters, so a long one can stop mid-word ("…the Central Int").
// Trim back to the last whole word and add an ellipsis so cards never end on a broken word.
const tidyExcerpt = (text: string) => {
  const clean = text.replace(/\s+/g, " ").trim();
  if (clean.length >= 150 && !/[.!?…"”')\]]$/.test(clean)) {
    const cut = clean.lastIndexOf(" ");
    return (cut > 100 ? clean.slice(0, cut) : clean).replace(/[,;:\-–]$/, "") + "…";
  }
  return clean;
};

const excerptOf = (item: any) => {
  const raw = item.excerpt || "";
  if (raw) return tidyExcerpt(raw);
  const fromBody = (item.body || "").replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim();
  return fromBody.length > 180 ? fromBody.slice(0, 180) + "…" : fromBody;
};

interface NoticeRow {
  id: string;
  title: string;
  category?: string;
  summary?: string;
  date?: string;
}

const fromNotice = (n: any): NoticeRow => ({
  id: String(n.id),
  title: n.title,
  category: n.notice_category || n.category,
  summary: excerptOf(n),
  date: n.published_at || n.created_at || n.date,
});

const formatDate = (value: string) =>
  new Date(value).toLocaleDateString("en-US", { month: "long", day: "numeric", year: "numeric" });

function PressReleaseDetail({ id }: { id: string }) {
  const [release, setRelease] = useState<any | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [, setLocation] = useLocation();
  // Pictures placed inside the article text open in the same full-size viewer as the slider.
  const [inlineViewer, setInlineViewer] = useState<{ pictures: string[]; index: number } | null>(null);

  const openInlinePicture = (event: React.MouseEvent<HTMLDivElement>) => {
    const target = event.target as HTMLElement;
    if (target.tagName !== "IMG" || target.closest("a")) return;
    const pictures = Array.from(event.currentTarget.querySelectorAll("img"));
    const index = pictures.indexOf(target as HTMLImageElement);
    if (index < 0) return;
    setInlineViewer({ pictures: pictures.map((picture) => picture.currentSrc || picture.src), index });
  };

  useEffect(() => {
    async function fetchDetail() {
      try {
        setIsLoading(true);
        const data = await portalApi.getSingleRecord("news", id);
        setRelease(data);
      } catch (err: any) {
        console.error("Error fetching press release:", err);
        setError(err.message || "Failed to load press release");
      } finally {
        setIsLoading(false);
      }
    }
    fetchDetail();
  }, [id]);

  const containsHtml = /<[a-zA-Z][\s\S]*>/.test(release?.body || "");
  const img = release ? imageUrl(release) : "";
  // All attached pictures (10 in total, counting those inside the text) go in one slider at the top; the first is the main picture.
  const pictures: string[] = release ? attachedPictures(release) : [];
  const sliderPictures = pictures.length ? pictures : img ? [img] : [];

  return (
    <div className="py-12 md:py-16 px-4 md:px-8">
      <div className="max-w-[860px] mx-auto">
        <BackLink
          label="Back to Releases"
          onClick={() => setLocation("/press-releases")}
          testId="button-back-releases"
          className="mb-6"
        />

        {isLoading ? (
          <div aria-busy="true">
            <LoadingStatus label="Loading release..." />
            <DetailSkeleton />
          </div>
        ) : error || !release ? (
          <div className="text-center py-20 bg-white rounded-3xl border border-neutral-100 shadow-sm max-w-[700px] mx-auto">
            <p className="text-neutral-600 mb-6">{error || "Press release not found."}</p>
          </div>
        ) : (
          <article
            className="bg-white rounded-3xl overflow-hidden"
            style={{ boxShadow: "var(--shadow-lg)", border: "1px solid var(--neutral-100)" }}
          >
            {sliderPictures.length > 0 && (
              <PictureSlider pictures={sliderPictures} alt={release.image_alt_text || release.title} />
            )}
            <div className="p-6 md:p-10">
              <span
                className="inline-block py-1 px-3 rounded text-[0.7rem] font-semibold mb-4 uppercase tracking-wide text-white"
                style={{ background: "var(--primary)" }}
              >
                {release.notice_category || release.category || "Press Release"}
              </span>
              <h1 className="text-2xl md:text-3xl mb-3 leading-tight" style={{ color: "var(--primary-dark)" }}>
                {release.title}
              </h1>
              <div className="flex items-center gap-1.5 text-sm mb-6" style={{ color: "var(--neutral-500)" }}>
                <Calendar className="w-4 h-4" />
                {release.published_at ? formatDate(release.published_at) : formatDate(release.created_at)}
                {release.author_name && <span> • {release.author_name}</span>}
              </div>

              <div
                className={`article-body${containsHtml ? "" : " whitespace-pre-line"}`}
                onClick={openInlinePicture}
                dangerouslySetInnerHTML={containsHtml ? { __html: release.body } : undefined}
              >
                {containsHtml ? undefined : release.body}
              </div>
            </div>
            {inlineViewer && (
              <PictureLightbox
                pictures={inlineViewer.pictures}
                index={inlineViewer.index}
                alt={release.title}
                onIndexChange={(index) => setInlineViewer((viewer) => (viewer ? { ...viewer, index } : viewer))}
                onClose={() => setInlineViewer(null)}
              />
            )}
          </article>
        )}
      </div>
    </div>
  );
}

function PressReleaseList({ onNavigate }: PressReleasesPageProps) {
  const [, setLocation] = useLocation();
  const [releases, setReleases] = useState<any[]>([]);
  const [notices, setNotices] = useState<NoticeRow[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    async function fetchReleases() {
      try {
        setIsLoading(true);
        const [response, noticesResponse] = await Promise.all([
          portalApi.getNews(1, 50).catch(() => null),
          portalApi.getNotices(1, 50).catch(() => null),
        ]);
        const items = response
          ? Array.isArray(response.data)
            ? response.data
            : Array.isArray(response)
              ? response
              : []
          : [];
        setReleases(items);

        const noticeList: any[] = noticesResponse
          ? Array.isArray(noticesResponse.data)
            ? noticesResponse.data
            : Array.isArray(noticesResponse)
              ? noticesResponse
              : []
          : [];
        const merged = noticeList.map(fromNotice);
        merged.sort((a, b) => new Date(b.date || 0).getTime() - new Date(a.date || 0).getTime());
        setNotices(merged);
      } catch (err: any) {
        console.error("Error fetching releases:", err);
        setError(err.message || "Failed to load press releases");
      } finally {
        setIsLoading(false);
      }
    }
    fetchReleases();
  }, []);

  return (
    <div className="py-12 md:py-16 px-4 md:px-8">
      <div className="max-w-[1000px] mx-auto">
        {isLoading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6" aria-busy="true">
            <LoadingStatus label="Loading releases..." />
            {[0, 1, 2, 3].map((item) => (
              <EventCardSkeleton key={item} />
            ))}
          </div>
        ) : error ? (
          <div className="text-center py-20 bg-white rounded-3xl border border-neutral-100 shadow-sm">
            <p className="text-neutral-600 mb-6">{error}</p>
            <button
              onClick={() => window.location.reload()}
              className="py-2 px-6 rounded-xl font-semibold text-white"
              style={{ background: "var(--primary)" }}
            >
              Retry
            </button>
          </div>
        ) : releases.length === 0 ? (
          <div className="bg-white rounded-2xl p-8 md:p-12 text-center" style={{ boxShadow: "var(--shadow-lg)", border: "1px solid var(--neutral-100)" }}>
            <div className="w-20 h-20 md:w-24 md:h-24 rounded-full mx-auto mb-6 flex items-center justify-center" style={{ background: "var(--primary-lighter)" }}>
              <Newspaper className="w-10 h-10 md:w-12 md:h-12" style={{ color: "var(--primary)" }} />
            </div>
            <h2 className="text-xl md:text-2xl mb-4" style={{ color: "var(--primary-dark)" }}>
              No Press Releases Yet
            </h2>
            <p className="text-sm md:text-base" style={{ color: "var(--neutral-600)" }}>
              Press releases will be uploaded shortly. Please check back soon for the latest updates from the Zimbabwe Media Commission.
            </p>
          </div>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            {releases.map((item) => {
              const img = imageUrl(item);
              const morePictures = attachedPictures(item).slice(1);
              const openRelease = () => setLocation(`/press-releases/${item.id}`);
              const published = item.published_at || item.created_at;
              return (
                <article
                  key={item.id}
                  role="link"
                  tabIndex={0}
                  aria-label={`Read press release: ${item.title}`}
                  className="group flex flex-col bg-white rounded-2xl overflow-hidden cursor-pointer transition-all duration-300 hover:-translate-y-1 hover:shadow-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2"
                  style={{ boxShadow: "var(--shadow-sm)", border: "1px solid var(--neutral-100)", outlineColor: "var(--primary)" }}
                  onClick={openRelease}
                  onKeyDown={(event) => {
                    if (event.key === "Enter" || event.key === " ") {
                      event.preventDefault();
                      openRelease();
                    }
                  }}
                  data-testid={`release-card-${item.id}`}
                >
                  <div
                    className="relative aspect-[16/9] w-full overflow-hidden"
                    style={{ background: img ? "var(--neutral-100)" : "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
                  >
                    {img ? (
                      <img
                        src={img}
                        alt={item.image_alt_text || item.title}
                        loading="lazy"
                        className="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                        style={{ objectPosition: "center 30%" }}
                      />
                    ) : (
                      <div className="w-full h-full flex items-center justify-center">
                        <Newspaper className="w-12 h-12 text-white/80" aria-hidden="true" />
                      </div>
                    )}
                    <span
                      className="absolute top-3 left-3 py-1 px-3 rounded-full text-[0.68rem] font-semibold uppercase tracking-wide text-white"
                      style={{ background: "var(--primary)", boxShadow: "0 2px 8px rgba(0,0,0,0.25)" }}
                    >
                      {item.notice_category || item.category || "Press Release"}
                    </span>
                  </div>

                  {morePictures.length > 0 && (
                    <div className="grid grid-cols-4 gap-2 px-4 pt-3" data-testid={`release-pictures-${item.id}`}>
                      {morePictures.slice(0, MAX_CARD_THUMBS).map((src, index) => {
                        const hidden = morePictures.length - MAX_CARD_THUMBS;
                        const showCount = index === MAX_CARD_THUMBS - 1 && hidden > 0;
                        return (
                          <div key={src} className="relative h-14 overflow-hidden rounded-lg" style={{ background: "var(--neutral-100)" }}>
                            <img src={src} alt="" loading="lazy" className="w-full h-full object-cover" />
                            {showCount && (
                              <span className="absolute inset-0 flex items-center justify-center bg-black/60 text-white text-sm font-semibold">
                                +{hidden + 1}
                              </span>
                            )}
                          </div>
                        );
                      })}
                    </div>
                  )}

                  <div className="flex flex-col flex-1 p-5 md:p-6">
                    <h3
                      className="text-lg md:text-xl font-bold mb-2 leading-snug line-clamp-3 transition-colors group-hover:text-[var(--primary)]"
                      style={{ color: "var(--primary-dark)" }}
                    >
                      {item.title}
                    </h3>
                    <p className="text-[0.92rem] leading-relaxed line-clamp-3 mb-5" style={{ color: "var(--neutral-600)" }}>
                      {excerptOf(item)}
                    </p>
                    <div className="mt-auto pt-4 flex items-center justify-between" style={{ borderTop: "1px solid var(--neutral-100)" }}>
                      <span className="flex items-center gap-1.5 text-xs" style={{ color: "var(--neutral-500)" }}>
                        <Calendar className="w-3.5 h-3.5" aria-hidden="true" />
                        {published ? formatDate(published) : ""}
                      </span>
                      <span
                        className="flex items-center gap-1 text-sm font-semibold transition-all group-hover:gap-2"
                        style={{ color: "var(--primary)" }}
                      >
                        Read more
                        <ArrowRight className="w-4 h-4" aria-hidden="true" />
                      </span>
                    </div>
                  </div>
                </article>
              );
            })}
          </div>
        )}

        {notices.length > 0 && (
          <section className="mt-14" data-testid="notices-section">
            <div className="flex items-center gap-3 mb-6">
              <div className="w-11 h-11 rounded-xl flex items-center justify-center" style={{ background: "var(--primary-lighter)" }}>
                <BellRing className="w-6 h-6" style={{ color: "var(--primary)" }} />
              </div>
              <div>
                <h2 className="text-xl md:text-2xl font-bold m-0" style={{ color: "var(--primary-dark)" }}>Notices &amp; Statements</h2>
                <p className="text-sm m-0" style={{ color: "var(--neutral-500)" }}>Official public notices issued by the Commission</p>
              </div>
            </div>

            <div className="space-y-3">
              {notices.map((notice) => (
                <div
                  key={notice.id}
                  className="bg-white rounded-2xl p-5 flex items-start justify-between gap-4 flex-wrap transition-all hover:-translate-y-0.5 cursor-pointer"
                  style={{ boxShadow: "var(--shadow-sm)", border: "1px solid var(--neutral-100)" }}
                  onClick={() => setLocation(`/notices/${notice.id}`)}
                  data-testid={`notice-card-${notice.id}`}
                >
                  <div className="flex-1 min-w-[240px]">
                    <div className="flex items-center gap-2 flex-wrap mb-2">
                      <span className="py-0.5 px-2.5 rounded-full text-[0.7rem] font-bold uppercase text-white" style={{ background: "var(--accent)" }}>
                        Notice
                      </span>
                      {notice.category && (
                        <span className="py-0.5 px-2.5 rounded-full text-[0.7rem] font-bold uppercase" style={{ background: "var(--primary-lighter)", color: "var(--primary)" }}>
                          {notice.category}
                        </span>
                      )}
                    </div>
                    <h3 className="font-bold mb-1.5" style={{ color: "var(--primary-dark)" }}>{notice.title}</h3>
                    {notice.summary && (
                      <p className="text-sm line-clamp-2 mb-2" style={{ color: "var(--neutral-600)" }}>{notice.summary}</p>
                    )}
                    {notice.date && (
                      <span className="flex items-center gap-1.5 text-xs" style={{ color: "var(--neutral-400)" }}>
                        <Calendar className="w-3.5 h-3.5" /> {formatDate(notice.date)}
                      </span>
                    )}
                  </div>
                  <button
                    className="shrink-0 py-2.5 px-5 rounded-xl font-semibold text-sm text-white border-none cursor-pointer flex items-center gap-2"
                    style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
                    onClick={(e) => {
                      e.stopPropagation();
                      setLocation(`/notices/${notice.id}`);
                    }}
                  >
                    View Notice <ArrowRight className="w-4 h-4" />
                  </button>
                </div>
              ))}
            </div>
          </section>
        )}
      </div>
    </div>
  );
}

export default function PressReleasesPage({ onNavigate }: PressReleasesPageProps) {
  const params = useParams();
  const itemId = params?.id;

  return (
    <div className="animate-fadeIn pt-[var(--header-h,140px)] md:pt-[var(--header-h,180px)]">
      {itemId ? (
        <>
          <PageHero
            title="Press Release"
            subtitle="Full press release from the Zimbabwe Media Commission"
            breadcrumbs={[{ label: "Home", onClick: () => onNavigate("home") }, { label: "Media Centre", onClick: () => onNavigate("media-hub") }, { label: "Press Releases", onClick: () => onNavigate("press-releases") }, { label: "View Release" }]}
          />
          <PressReleaseDetail id={itemId} />
        </>
      ) : (
        <>
          <PageHero
            title="Press Releases"
            subtitle="Official press releases from the Zimbabwe Media Commission"
            breadcrumbs={[{ label: "Home", onClick: () => onNavigate("home") }, { label: "Media Centre", onClick: () => onNavigate("media-hub") }, { label: "Press Releases" }]}
          />
          <PressReleaseList onNavigate={onNavigate} />
        </>
      )}
    </div>
  );
}