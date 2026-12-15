import { useEffect, useState } from "react";
import { BookOpen, Calendar, Download, ExternalLink, FileText } from "lucide-react";
import PageHero from "../components/PageHero";
import { LoadingStatus } from "../components/Loading";
import { portalApi } from "../lib/api";

interface MagazinePageProps {
  onNavigate: (page: string) => void;
}

interface MagazineIssue {
  id: number | string;
  title: string;
  issue_label?: string | null;
  description?: string | null;
  cover_url?: string | null;
  file_url?: string | null;
  external_url?: string | null;
  size_label?: string | null;
  published_at?: string | null;
}

const formatDate = (value?: string | null) => {
  if (!value) return "";
  const date = new Date(value);
  return Number.isNaN(date.getTime())
    ? ""
    : date.toLocaleDateString("en-US", { month: "long", day: "numeric", year: "numeric" });
};

export default function MagazinePage({ onNavigate }: MagazinePageProps) {
  // null = still loading; [] = nothing published (shows the "coming soon" card)
  const [issues, setIssues] = useState<MagazineIssue[] | null>(null);

  useEffect(() => {
    let active = true;
    portalApi
      .getMagazine()
      .then((response: any) => {
        if (!active) return;
        setIssues(Array.isArray(response?.data) ? response.data : Array.isArray(response) ? response : []);
      })
      .catch(() => {
        if (active) setIssues([]);
      });
    return () => {
      active = false;
    };
  }, []);

  return (
    <div className="animate-fadeIn pt-[var(--header-h,140px)] md:pt-[var(--header-h,180px)]">
      <PageHero
        title="ZMC Magazine"
        subtitle="The official magazine of the Zimbabwe Media Commission"
        breadcrumbs={[{ label: "Home", onClick: () => onNavigate("home") }, { label: "Media Centre", onClick: () => onNavigate("media-hub") }, { label: "Magazine" }]}
      />

      <div className="py-12 md:py-16 px-4 md:px-8">
        <div className={issues && issues.length > 0 ? "max-w-[1200px] mx-auto" : "max-w-[800px] mx-auto"}>
          {issues === null ? (
            <div aria-busy="true" data-testid="magazine-loading">
              <LoadingStatus label="Loading magazine editions" />
              <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                {[0, 1, 2].map((item) => (
                  <div key={item} className="h-96 rounded-2xl animate-pulse" style={{ background: "var(--neutral-100)" }} />
                ))}
              </div>
            </div>
          ) : issues.length > 0 ? (
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 md:gap-8" data-testid="magazine-issues">
              {issues.map((issue) => {
                const readUrl = issue.file_url || issue.external_url || "";
                const date = formatDate(issue.published_at);
                return (
                  <article
                    key={issue.id}
                    className="flex flex-col bg-white rounded-2xl overflow-hidden transition-all duration-300 hover:-translate-y-1 hover:shadow-xl"
                    style={{ boxShadow: "var(--shadow-sm)", border: "1px solid var(--neutral-100)" }}
                    data-testid={`magazine-issue-${issue.id}`}
                  >
                    <div
                      className="relative aspect-[3/4] w-full overflow-hidden flex items-center justify-center"
                      style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
                    >
                      {issue.cover_url ? (
                        <img
                          src={issue.cover_url}
                          alt={`Cover of ${issue.title}${issue.issue_label ? `, ${issue.issue_label}` : ""}`}
                          loading="lazy"
                          className="w-full h-full object-cover"
                        />
                      ) : (
                        <BookOpen className="w-16 h-16 text-white/80" aria-hidden="true" />
                      )}
                      {issue.issue_label && (
                        <span
                          className="absolute top-3 left-3 py-1 px-3 rounded-full text-[0.68rem] font-semibold uppercase tracking-wide text-white"
                          style={{ background: "var(--primary)", boxShadow: "0 2px 8px rgba(0,0,0,0.25)" }}
                        >
                          {issue.issue_label}
                        </span>
                      )}
                    </div>

                    <div className="flex flex-col flex-1 p-5 md:p-6">
                      <h2 className="text-lg md:text-xl font-bold mb-2 leading-snug" style={{ color: "var(--primary-dark)" }}>
                        {issue.title}
                      </h2>
                      {issue.description && (
                        <p className="text-[0.92rem] leading-relaxed line-clamp-3 mb-4" style={{ color: "var(--neutral-600)" }}>
                          {issue.description}
                        </p>
                      )}
                      {date && (
                        <span className="flex items-center gap-1.5 text-xs mb-4" style={{ color: "var(--neutral-500)" }}>
                          <Calendar className="w-3.5 h-3.5" aria-hidden="true" />
                          {date}
                        </span>
                      )}

                      <div className="mt-auto pt-4 flex flex-wrap gap-2" style={{ borderTop: "1px solid var(--neutral-100)" }}>
                        {readUrl && (
                          <a
                            href={readUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-2 py-2.5 px-4 rounded-xl text-sm font-semibold no-underline text-white transition-all hover:-translate-y-0.5"
                            style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
                            data-testid={`magazine-read-${issue.id}`}
                          >
                            {issue.file_url ? <FileText className="w-4 h-4" aria-hidden="true" /> : <ExternalLink className="w-4 h-4" aria-hidden="true" />}
                            {issue.file_url ? "Read magazine" : "Read online"}
                          </a>
                        )}
                        {issue.file_url && (
                          <a
                            href={issue.file_url}
                            download
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-2 py-2.5 px-4 rounded-xl text-sm font-semibold no-underline transition-all hover:-translate-y-0.5"
                            style={{ color: "var(--primary)", border: "1px solid var(--primary)" }}
                            data-testid={`magazine-download-${issue.id}`}
                          >
                            <Download className="w-4 h-4" aria-hidden="true" />
                            Download PDF{issue.size_label ? ` (${issue.size_label})` : ""}
                          </a>
                        )}
                      </div>
                    </div>
                  </article>
                );
              })}
            </div>
          ) : (
            <div
              className="bg-white rounded-2xl p-8 md:p-12 text-center"
              style={{ boxShadow: "var(--shadow-lg)", border: "1px solid var(--neutral-100)" }}
            >
              <div
                className="w-20 h-20 md:w-24 md:h-24 rounded-full mx-auto mb-6 flex items-center justify-center"
                style={{ background: "var(--primary-lighter)" }}
              >
                <BookOpen className="w-10 h-10 md:w-12 md:h-12" style={{ color: "var(--primary)" }} />
              </div>

              <h2 className="text-xl md:text-2xl mb-4" style={{ color: "var(--primary-dark)" }} data-testid="text-magazine-title">
                ZMC Magazine Coming Soon
              </h2>

              <p className="text-sm md:text-base mb-6" style={{ color: "var(--neutral-600)", maxWidth: "500px", margin: "0 auto 1.5rem" }} data-testid="text-magazine-message">
                ZMC Magazine editions will be uploaded shortly. Please check back soon.
              </p>

              <button
                onClick={() => onNavigate("contact")}
                className="inline-flex items-center gap-3 py-4 px-8 rounded-xl font-semibold text-base border-none cursor-pointer text-white transition-all hover:-translate-y-0.5"
                style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
                data-testid="button-contact-magazine"
              >
                Contact Us
              </button>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
