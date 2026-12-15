import { useState, useEffect } from "react";
import { Calendar, MapPin, Clock, ArrowRight, CalendarDays, Trophy, GraduationCap, Users, Megaphone, Bell } from "lucide-react";
import { useLanguage } from "../i18n/LanguageContext";
import PageHero from "../components/PageHero";
import { useSubscribe } from "../components/SubscribeDialog";
import { portalApi, portalAssetUrl } from "../lib/api";
import { EventCardSkeleton, LoadingStatus, WatermarkImage } from "../components/Loading";

interface EventsPageProps {
  onNavigate: (page: string) => void;
}

const iconFor = (type?: string) => {
  const map: Record<string, typeof Calendar> = {
    Awards: Trophy,
    Training: GraduationCap,
    Forum: Users,
    Symposium: Megaphone,
  };
  return (type && map[type]) || CalendarDays;
};

const fmtDate = (iso?: string) => (iso ? new Date(iso).toLocaleDateString(undefined, { year: "numeric", month: "short", day: "numeric" }) : null);
const fmtTime = (iso?: string) => (iso ? new Date(iso).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" }) : null);

// Event descriptions come from the portal as HTML; the card preview shows readable text.
const htmlToText = (html?: string) =>
  html
    ? html
        .replace(/<style[\s\S]*?<\/style>/gi, " ")
        .replace(/<script[\s\S]*?<\/script>/gi, " ")
        .replace(/<[^>]+>/g, " ")
        .replace(/&nbsp;/gi, " ")
        .replace(/&amp;/gi, "&")
        .replace(/&quot;/gi, '"')
        .replace(/&#0?39;|&apos;/gi, "'")
        .replace(/&lt;/gi, "<")
        .replace(/&gt;/gi, ">")
        .replace(/\s+/g, " ")
        .trim()
    : "";

interface EventItem {
  id: string;
  title: string;
  type?: string;
  image?: string;
  startsAt?: string;
  location?: string;
  description?: string;
}

export default function EventsPage({ onNavigate }: EventsPageProps) {
  const { t } = useLanguage();
  const subscribe = useSubscribe();
  const [events, setEvents] = useState<EventItem[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    async function fetchData() {
      try {
        setIsLoading(true);
        const portalResponse = await portalApi.getEvents(1, 20).catch(() => null);

        let portalEvents: EventItem[] = [];
        if (portalResponse) {
          const list: any[] = Array.isArray(portalResponse) ? portalResponse : portalResponse.data || portalResponse.content || [];
          portalEvents = list.map((e) => ({
            id: String(e.id),
            title: e.title,
            type: e.event_category || e.type,
            image: e.cover_image_url || e.image_url || e.image || portalAssetUrl(e.image_path) || undefined,
            startsAt: e.starts_at || e.date,
            location: e.location,
            description: e.description || e.body,
          }));
        }

        setEvents(portalEvents);
      } catch (err: any) {
        console.error("Error fetching events:", err);
        setError(err.message || "Failed to load events");
      } finally {
        setIsLoading(false);
      }
    }
    fetchData();
  }, []);

  const goToEvent = (id: string) => onNavigate(`events/${id}`);

  return (
    <div className="animate-fadeIn pt-[var(--header-h,140px)] md:pt-[var(--header-h,180px)]">
      <PageHero
        title={t.pages.events.title}
        subtitle="Upcoming events, workshops and activities"
        breadcrumbs={[{ label: "Home", onClick: () => onNavigate("home") }, { label: "Events" }]}
      />

      <div className="py-12 md:py-16 px-4 md:px-8">
        <div className="max-w-[1100px] mx-auto">
          <div className="mb-12">
            <div className="flex items-end justify-between gap-4 flex-wrap mb-8">
              <div>
                <h2 className="flex items-center gap-3 m-0 font-bold tracking-tight" style={{ color: "var(--primary-dark)", fontSize: "1.75rem" }}>
                  <CalendarDays className="w-7 h-7" />
                  Upcoming Events
                </h2>
                <p className="text-sm mt-2 mb-0" style={{ color: "var(--neutral-500)" }}>Workshops, forums and activities from the Commission.</p>
              </div>
              {!isLoading && !error && events.length > 0 && (
                <span className="py-1.5 px-3 rounded-full text-xs font-semibold" style={{ background: "var(--primary-lighter)", color: "var(--primary-dark)" }}>
                  {events.length} event{events.length === 1 ? "" : "s"}
                </span>
              )}
            </div>

            {isLoading ? (
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-8" aria-busy="true">
                <LoadingStatus label="Loading events" />
                {[0, 1, 2, 3].map((item) => (
                  <EventCardSkeleton key={item} />
                ))}
              </div>
            ) : error ? (
              <div className="text-center py-20 bg-white rounded-3xl border" style={{ borderColor: "var(--neutral-100)" }}>
                <p className="mb-4" style={{ color: "var(--neutral-600)" }}>{error}</p>
                <button
                  onClick={() => window.location.reload()}
                  className="py-2 px-6 rounded-xl font-semibold text-white border-none cursor-pointer"
                  style={{ background: "var(--primary)" }}
                >
                  Retry
                </button>
              </div>
            ) : events.length === 0 ? (
              <div className="text-center py-12 rounded-2xl border border-dashed" style={{ borderColor: "var(--neutral-300)", background: "var(--neutral-50)" }}>
                <Calendar className="w-12 h-12 mx-auto mb-3" style={{ color: "var(--neutral-300)" }} />
                <p style={{ color: "var(--neutral-500)" }}>No upcoming events scheduled at this time.</p>
              </div>
            ) : (
              <div className="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-8">
                {events.map((event) => {
                  const Icon = iconFor(event.type);
                  const summary = htmlToText(event.description);
                  return (
                    <article
                      key={event.id}
                      className="group bg-white rounded-[22px] overflow-hidden transition-all duration-300 hover:-translate-y-1.5 hover:shadow-xl cursor-pointer flex flex-col"
                      style={{ boxShadow: "var(--shadow-sm)", border: "1px solid var(--neutral-100)" }}
                      onClick={() => goToEvent(event.id)}
                      data-testid={`event-card-${event.id}`}
                    >
                      <div className="relative aspect-[16/10] overflow-hidden" style={{ background: "var(--primary-lighter)" }}>
                        {event.image ? (
                          <WatermarkImage
                            src={event.image}
                            alt={event.title}
                            className="w-full h-full"
                            imgClassName="object-cover transition-transform duration-500 group-hover:scale-105"
                          />
                        ) : (
                          <div className="w-full h-full flex items-center justify-center">
                            <Icon className="w-16 h-16" style={{ color: "var(--primary)" }} />
                          </div>
                        )}
                        <div className="absolute inset-0 pointer-events-none" style={{ background: "linear-gradient(180deg, rgba(0,0,0,0) 45%, rgba(0,0,0,0.55) 100%)" }} />
                        <span className="absolute top-4 left-4 py-1.5 px-3 rounded-full text-[11px] font-bold uppercase tracking-wide text-white" style={{ background: "var(--primary)" }}>
                          {event.type || "Event"}
                        </span>
                        {fmtDate(event.startsAt) && (
                          <span className="absolute bottom-4 left-4 flex items-center gap-2 text-white text-sm font-semibold">
                            <CalendarDays className="w-4 h-4" /> {fmtDate(event.startsAt)}
                          </span>
                        )}
                      </div>
                      <div className="p-6 flex-1 flex flex-col">
                        <h3 className="text-lg md:text-xl font-bold leading-snug mb-2 line-clamp-2" style={{ color: "var(--neutral-800)" }}>{event.title}</h3>
                        {summary && (
                          <p className="text-sm leading-relaxed mb-4 line-clamp-3" style={{ color: "var(--neutral-600)" }}>{summary}</p>
                        )}
                        <div className="flex flex-wrap gap-2 text-xs mt-auto mb-5">
                          {fmtTime(event.startsAt) && (
                            <span className="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full" style={{ background: "var(--neutral-100)", color: "var(--neutral-600)" }}>
                              <Clock className="w-3.5 h-3.5" style={{ color: "var(--primary)" }} />
                              {fmtTime(event.startsAt)}
                            </span>
                          )}
                          <span className="inline-flex items-center gap-1.5 py-1.5 px-3 rounded-full" style={{ background: "var(--neutral-100)", color: "var(--neutral-600)" }}>
                            <MapPin className="w-3.5 h-3.5" style={{ color: "var(--primary)" }} />
                            {event.location || "TBA"}
                          </span>
                        </div>
                        <button
                          className="w-full py-3 px-5 rounded-xl font-semibold text-sm border-none cursor-pointer text-white flex items-center justify-center gap-2 transition-transform group-hover:gap-3"
                          style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
                          onClick={(e) => {
                            e.stopPropagation();
                            goToEvent(event.id);
                          }}
                        >
                          View Details
                          <ArrowRight className="w-4 h-4" />
                        </button>
                      </div>
                    </article>
                  );
                })}
              </div>
            )}
          </div>

          <div
            className="rounded-[20px] p-10 text-center"
            style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
          >
            <h3 className="text-white mb-3">Never Miss an Update</h3>
            <p className="text-white/85 mb-6 max-w-[500px] mx-auto">
              Subscribe to our newsletter to receive updates about upcoming events.
            </p>
            <div className="flex justify-center">
              <button
                onClick={() => subscribe.open()}
                className="flex items-center gap-2 py-3 px-7 rounded-xl font-bold border-none cursor-pointer"
                style={{ background: "linear-gradient(135deg, var(--accent) 0%, var(--accent-dark) 100%)", color: "var(--zim-black)" }}
              >
                <Bell className="w-5 h-5" />
                Subscribe for Free
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
