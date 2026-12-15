import { useEffect, useState } from "react";
import { Download, FileText, FilePen, Scale, Shield, Coins, FolderOpen, Users, type LucideIcon } from "lucide-react";
import { useLanguage } from "../i18n/LanguageContext";
import PageHero from "../components/PageHero";
import { LoadingStatus } from "../components/Loading";
import { portalApi } from "../lib/api";

interface DownloadsPageProps {
  onNavigate: (page: string) => void;
}

interface DownloadFile {
  name: string;
  format?: string | null;
  size?: string | null;
  desc?: string | null;
  url?: string | null;
}

interface DownloadCategory {
  key?: string;
  title: string;
  icon: LucideIcon;
  color: string;
  bg: string;
  files: DownloadFile[];
}

/** How each portal category looks on the page, in display order. */
const CATEGORY_STYLES: Record<string, Omit<DownloadCategory, "files" | "key">> = {
  registration_accreditation_forms: { title: "Registration & Accreditation Forms", icon: FilePen, color: "var(--primary)", bg: "var(--primary-lighter)" },
  foia_forms: { title: "Freedom of Information Act Forms", icon: Scale, color: "var(--red)", bg: "var(--red-light)" },
  organizational_documents: { title: "Organizational Documents", icon: Users, color: "var(--blue)", bg: "var(--blue-light)" },
  policies_guidelines: { title: "Policies & Guidelines", icon: FileText, color: "var(--primary)", bg: "var(--primary-lighter)" },
  legislation: { title: "Legislation", icon: Shield, color: "var(--accent-dark)", bg: "var(--accent-soft)" },
  statutory_instruments: { title: "Statutory Instruments", icon: Coins, color: "var(--orange)", bg: "var(--orange-light)" },
};
const OTHER_STYLE = { icon: FolderOpen, color: "var(--primary)", bg: "var(--primary-lighter)" };

/** Group the portal's documents by category, keeping the portal's order inside each group. */
const groupDocuments = (documents: any[]): DownloadCategory[] => {
  const groups = new Map<string, DownloadCategory>();
  for (const doc of documents) {
    const key = String(doc.category || "other");
    let group = groups.get(key);
    if (!group) {
      const style = CATEGORY_STYLES[key];
      group = style
        ? { key, ...style, files: [] }
        : { key, title: doc.category_label || "Other Documents", ...OTHER_STYLE, files: [] };
      groups.set(key, group);
    }
    group.files.push({
      name: doc.title,
      format: doc.format,
      size: doc.size_label,
      desc: doc.description,
      url: doc.file_url,
    });
  }
  const order = Object.keys(CATEGORY_STYLES);
  return Array.from(groups.values()).sort((a, b) => {
    const ai = order.indexOf(a.key ?? "");
    const bi = order.indexOf(b.key ?? "");
    return (ai === -1 ? order.length : ai) - (bi === -1 ? order.length : bi);
  });
};

/**
 * Shown only if the portal can't be reached. Normally the page lists what the PR officer
 * manages in the portal (these documents were imported there, so they can be edited or removed).
 */
const BUILT_IN_CATEGORIES: DownloadCategory[] = [
    {
      title: "Registration & Accreditation Forms",
      icon: FilePen,
      color: "var(--primary)",
      bg: "var(--primary-lighter)",
      files: [
        { name: "Registration of a Mass Media Service - Form AP1", format: "DOC", size: "38 KB", desc: "For registering newspapers, radio, TV and online media houses", url: "/documents/registration-mass-media-service-AP1.doc" },
        { name: "Registration of a News Agency - Form AP2", format: "DOC", size: "37 KB", desc: "For registering a news agency", url: "/documents/registration-news-agency-AP2.doc" },
        { name: "Foreign Representative Office Permission - Form AP4", format: "DOC", size: "35 KB", desc: "For permission to operate a representative office of a foreign mass media service", url: "/documents/registration-foreign-representative-office-AP4.doc" },
        { name: "Accreditation of a Journalist (Local) - Form AP3", format: "DOC", size: "63 KB", desc: "For accreditation of local journalists and media practitioners", url: "/documents/accreditation-journalist-local-AP3.doc" },
        { name: "Accreditation of a Journalist (Foreign) - Form AP3", format: "DOC", size: "48 KB", desc: "For accreditation of foreign and temporary journalists", url: "/documents/accreditation-journalist-foreign-AP3.doc" },
        { name: "Renewal of Registration / Accreditation - Form AP5", format: "DOC", size: "35 KB", desc: "For renewing existing registration, accreditation or permission", url: "/documents/renewal-registration-accreditation-AP5.doc" },
        { name: "Mass Media Levy - Form AP6", format: "DOC", size: "35 KB", desc: "Levy return form for registered mass media owners", url: "/documents/mass-media-levy-AP6.doc" },
      ],
    },
    {
      title: "Freedom of Information Act Forms",
      icon: Scale,
      color: "var(--red)",
      bg: "var(--red-light)",
      files: [
        { name: "Freedom of Information Request Form", format: "PDF", size: "89 KB", desc: "Request for access to information (First Schedule, page 1479 of SI 229 of 2021)", url: "/documents/foia-request-form.pdf" },
        { name: "Form of Acknowledgement by Information Officer", format: "PDF", size: "538 KB", desc: "Acknowledgement of a request by an information officer (Second Schedule, page 1483 of SI 229 of 2021)", url: "/documents/si-229-of-2021-foia-regulations.pdf#page=19" },
        { name: "FOIA Appeal Form", format: "PDF", size: "84 KB", desc: "Appeal against a decision of an information officer (Fourth Schedule, page 1483 of SI 229 of 2021)", url: "/documents/foia-appeal-form.pdf" },
        { name: "Form of Subpoena", format: "PDF", size: "538 KB", desc: "Subpoena issued by the Commission (Fifth Schedule, page 1484 of SI 229 of 2021)", url: "/documents/si-229-of-2021-foia-regulations.pdf#page=20" },
      ],
    },
    {
      title: "Organizational Documents",
      icon: Users,
      color: "var(--blue)",
      bg: "var(--blue-light)",
      files: [
        { name: "ZMC Service Charter", format: "PDF", size: "4.8 MB", desc: "Service standards, turnaround times, and commitments to stakeholders", url: "/documents/zmc-service-charter.pdf" },
        { name: "ZMC Organogram", format: "PDF", size: "1.9 MB", desc: "Organizational structure chart of the Zimbabwe Media Commission", url: "/documents/zmc-organogram.pdf" },
      ],
    },
    {
      title: "Legislation",
      icon: Shield,
      color: "var(--accent-dark)",
      bg: "var(--accent-soft)",
      files: [
        { name: "Zimbabwe Media Commission Act [Chapter 10:35]", format: "PDF", size: "623 KB", desc: "The enabling Act establishing the Zimbabwe Media Commission", url: "/documents/zmc-act-chapter-10-35.pdf" },
        { name: "Freedom of Information Act [Chapter 10:33]", format: "PDF", size: "1.7 MB", desc: "Act governing public access to information held by public bodies", url: "/documents/freedom-of-information-act-2020.pdf" },
        { name: "Constitution of Zimbabwe (2023)", format: "PDF", size: "1.3 MB", desc: "The Constitution of Zimbabwe, as amended up to 20 June 2023", url: "/documents/constitution-of-zimbabwe-2023.pdf" },
      ],
    },
    {
      title: "Statutory Instruments",
      icon: Coins,
      color: "var(--orange)",
      bg: "var(--orange-light)",
      files: [
        { name: "SI 229 of 2021 - Freedom of Information (General) Regulations", format: "PDF", size: "538 KB", desc: "Regulations governing access-to-information requests and appeals", url: "/documents/si-229-of-2021-foia-regulations.pdf" },
        { name: "SI 169C of 2002 - AIPPA Regulations", format: "PDF", size: "8.9 MB", desc: "Registration, Accreditation and Levy Regulations", url: "/documents/si-169c-of-2002.pdf" },
        { name: "SI 10 of 2004 - AIPPA Amendment Regulations", format: "PDF", size: "1.9 MB", desc: "Amendment to the Registration, Accreditation and Levy Regulations", url: "/documents/si-10-of-2004.pdf" },
      ],
    },
];

export default function DownloadsPage({ onNavigate }: DownloadsPageProps) {
  const { t } = useLanguage();
  const [categories, setCategories] = useState<DownloadCategory[] | null>(null);

  useEffect(() => {
    let active = true;
    portalApi
      .getDownloads()
      .then((response: any) => {
        if (!active) return;
        const documents = Array.isArray(response?.data) ? response.data : Array.isArray(response) ? response : [];
        setCategories(groupDocuments(documents));
      })
      .catch(() => {
        if (active) setCategories(BUILT_IN_CATEGORIES);
      });
    return () => {
      active = false;
    };
  }, []);

  const handleDownload = (fileName: string) => {
    alert(`This document is coming soon: ${fileName}`);
  };

  return (
    <div className="animate-fadeIn pt-[var(--header-h,140px)] md:pt-[var(--header-h,180px)]">
      <PageHero
        title={t.pages.downloads.title}
        subtitle={t.pages.downloads.subtitle}
        breadcrumbs={[{ label: "Home", onClick: () => onNavigate("home") }, { label: "Resources" }]}
      />

      <div className="py-12 md:py-16 px-4 md:px-8">
        <div className="max-w-[1200px] mx-auto">
          {categories === null ? (
            <div aria-busy="true" data-testid="downloads-loading">
              <LoadingStatus label="Loading documents" />
              <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
                {[0, 1].map((item) => (
                  <div key={item} className="h-64 rounded-[20px] animate-pulse" style={{ background: "var(--neutral-100)" }} />
                ))}
              </div>
            </div>
          ) : categories.length === 0 ? (
            <div
              className="text-center rounded-[20px] p-10"
              style={{ background: "white", boxShadow: "var(--shadow-sm)", border: "1px solid var(--neutral-100)" }}
              data-testid="downloads-empty"
            >
              <FolderOpen className="w-12 h-12 mx-auto mb-4" style={{ color: "var(--primary)" }} />
              <h3 className="mb-2" style={{ color: "var(--primary-dark)" }}>No documents available yet</h3>
              <p style={{ color: "var(--neutral-600)" }}>Documents will appear here once they are published.</p>
            </div>
          ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-8">
            {categories.map((category, index) => (
              <div
                key={index}
                className="bg-white rounded-[20px] overflow-hidden transition-all"
                style={{ boxShadow: "var(--shadow-sm)", border: "1px solid var(--neutral-100)" }}
              >
                <div
                  className="p-6 flex items-center gap-4"
                  style={{ background: category.bg, borderBottom: `3px solid ${category.color}` }}
                >
                  <div
                    className="w-12 h-12 rounded-xl flex items-center justify-center"
                    style={{ background: category.color, color: "white" }}
                  >
                    <category.icon className="w-6 h-6" />
                  </div>
                  <h3 className="m-0" style={{ color: "var(--neutral-800)" }}>{category.title}</h3>
                </div>
                <div className="p-4">
                  {category.files.map((file, fileIndex) => {
                    const fileUrl = file.url;
                    const isPageAnchor = !!fileUrl && fileUrl.includes("#");
                    const rowClass = "flex items-center justify-between p-4 rounded-xl mb-2 cursor-pointer transition-all group hover:bg-[var(--neutral-50)] no-underline";
                    const rowStyle = { border: "1px solid var(--neutral-100)" };
                    const inner = (
                      <>
                        <div className="flex items-center gap-3 min-w-0">
                          <FileText className="w-5 h-5 flex-shrink-0" style={{ color: category.color }} />
                          <div className="min-w-0">
                            <p className="text-[0.95rem] font-medium m-0 truncate" style={{ color: "var(--neutral-700)" }}>{file.name}</p>
                            {file.desc && (
                              <p className="text-xs m-0 mt-0.5 line-clamp-1" style={{ color: "var(--neutral-500)" }}>{file.desc}</p>
                            )}
                            {(file.format || file.size) && (
                              <span className="text-xs whitespace-nowrap" style={{ color: "var(--neutral-400)" }}>
                                {[file.format, file.size].filter(Boolean).join(" | ")}
                              </span>
                            )}
                          </div>
                        </div>
                        <span
                          className="w-10 h-10 rounded-full flex items-center justify-center transition-all group-hover:scale-110 flex-shrink-0"
                          style={{ background: category.bg, color: category.color }}
                        >
                          <Download className="w-5 h-5" />
                        </span>
                      </>
                    );
                    return fileUrl ? (
                      <a
                        key={fileIndex}
                        href={fileUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        {...(isPageAnchor ? {} : { download: true })}
                        className={rowClass}
                        style={rowStyle}
                        data-testid={`download-item-${index}-${fileIndex}`}
                      >
                        {inner}
                      </a>
                    ) : (
                      <button
                        key={fileIndex}
                        type="button"
                        className={`${rowClass} w-full text-left bg-transparent`}
                        style={rowStyle}
                        onClick={() => handleDownload(file.name)}
                        data-testid={`download-item-${index}-${fileIndex}`}
                      >
                        {inner}
                      </button>
                    );
                  })}
                </div>
              </div>
            ))}
          </div>
          )}

          <div
            className="mt-12 rounded-[20px] p-10 text-center"
            style={{ background: "var(--primary-soft)", border: "1px solid var(--primary-lighter)" }}
          >
            <FolderOpen className="w-12 h-12 mx-auto mb-4" style={{ color: "var(--primary)" }} />
            <h3 className="mb-3" style={{ color: "var(--primary-dark)" }}>Need Help Finding a Document?</h3>
            <p style={{ color: "var(--neutral-600)", maxWidth: "500px", margin: "0 auto 1.5rem" }}>
              If you can't find what you're looking for, please contact our office and we'll be happy to assist you.
            </p>
            <button
              onClick={() => onNavigate("contact")}
              className="py-3 px-8 rounded-xl font-semibold border-none cursor-pointer text-white"
              style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
              data-testid="button-contact-downloads"
            >
              Contact Us
            </button>
          </div>
        </div>
      </div>
    </div>
  );
}
