import { useState, useEffect, useRef } from "react";
import { MapPin, Phone, Mail, Clock, Send, CheckCircle, Building2, MessageCircle, Bell } from "lucide-react";
import { useLanguage } from "../i18n/LanguageContext";
import PageHero from "../components/PageHero";
import { useSubscribe } from "../components/SubscribeDialog";
import { CONTACT_EMAIL, portalApi } from "../lib/api";
import { useWebsiteSettings } from "../lib/websiteSettings";

interface ContactPageProps {
  onNavigate: (page: string) => void;
}

interface RegionalOffice {
  id: string;
  name: string;
  city?: string;
  address?: string;
  postalAddress?: string;
  switchboard?: string | string[];
  directLines?: string | string[];
  hotline?: string;
  whatsapp?: string;
  email?: string;
  hours?: string;
  phone?: string;
  mapsEmbed?: string;
  mapsUrl?: string;
  isHeadOffice?: boolean;
}

const asArray = (value: unknown): string[] => {
  if (Array.isArray(value)) return value.filter(Boolean).map(String);
  if (typeof value === "string" && value.trim()) {
    return value
      .split(/\n|,/)
      .map((s) => s.trim())
      .filter(Boolean);
  }
  return [];
};

const OFFICES: RegionalOffice[] = [
  {
    id: "head-harare",
    isHeadOffice: true,
    name: "Head Office - Harare",
    address: "Zimbabwe Media Commission House, 108 Swan Drive, Alexandra Park, Harare",
    postalAddress: "P.O Box BE 33, Harare",
    switchboard: ["+263 242 253509/10", "+263 242 253572/5/6"],
    directLines: ["+263 242 253463", "0242 745296", "0242 783133"],
    hotline: "0719 299 150",
    whatsapp: "0719 299 150",
    email: CONTACT_EMAIL,
    hours: "Mon - Fri: 8:00 AM - 4:30 PM",
    mapsEmbed: "https://maps.google.com/maps?q=-17.795610,31.062229&z=15&output=embed",
  },
  {
    id: "bulawayo",
    name: "Regional Office – Bulawayo",
    city: "Bulawayo",
    address:
      "Zimbabwe Media Commission, 17 Rylanders Court, Windsor Park Complex, 16th Avenue, Famona, Bulawayo",
    phone: "+263 713 879 044",
    hours: "Mon - Fri: 8:00 AM - 4:30 PM",
  },
];

export default function ContactPage({ onNavigate }: ContactPageProps) {
  const { t } = useLanguage();
  const subscribe = useSubscribe();
  const websiteSettings = useWebsiteSettings();
  const [formSubmitted, setFormSubmitted] = useState(false);
  const [submitError, setSubmitError] = useState("");
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [regionals, setRegionals] = useState<RegionalOffice[]>(OFFICES.filter((o) => !o.isHeadOffice));

  const formRef = useRef<HTMLFormElement>(null);
  const nameRef = useRef<HTMLInputElement>(null);
  const lastnameRef = useRef<HTMLInputElement>(null);
  const emailRef = useRef<HTMLInputElement>(null);
  const phoneRef = useRef<HTMLInputElement>(null);
  const subjectRef = useRef<HTMLSelectElement>(null);
  const messageRef = useRef<HTMLTextAreaElement>(null);

  useEffect(() => {
    let active = true;

    portalApi
      .getOffices()
      .then((response: any) => {
        if (!active) return;
        const list = Array.isArray(response?.data)
          ? response.data
          : Array.isArray(response)
            ? response
            : [];
        const apiRegionals: RegionalOffice[] = list
          .filter((o: any) => {
            const code = String(o.code || "").trim().toLowerCase();
            const name = String(o.name || "").trim();
            return code !== "hq" && !/^(head office|headquarters)\b/i.test(name);
          })
          .map((o: any) => ({
            id: String(o.id ?? o.code ?? o.region ?? o.name),
            name: o.name,
            city: o.region,
            address: o.address,
            phone: o.phone,
            email: o.email,
            hours: o.schedule,
          }));

        const regionalDefaults = OFFICES.filter((office) => !office.isHeadOffice);
        const matchesDefault = (office: RegionalOffice, fallback: RegionalOffice) =>
          office.city?.trim().toLowerCase() === fallback.city?.trim().toLowerCase() ||
          office.id.trim().toLowerCase() === fallback.id.trim().toLowerCase() ||
          office.name.toLowerCase().includes(fallback.city?.toLowerCase() || "");

        const mergedDefaults = regionalDefaults.map((fallback) => {
          const live = apiRegionals.find((office) => matchesDefault(office, fallback));
          if (!live) return fallback;
          return {
            ...fallback,
            ...live,
            id: fallback.id,
            name: live.name || fallback.name,
            city: live.city || fallback.city,
            address: live.address || fallback.address,
            phone: live.phone || fallback.phone,
            email: live.email || fallback.email,
            hours: live.hours || fallback.hours,
          };
        });
        const additionalRegionals = apiRegionals.filter(
          (office) => !regionalDefaults.some((fallback) => matchesDefault(office, fallback)),
        );
        setRegionals([...mergedDefaults, ...additionalRegionals]);
      })
      .catch(() => undefined);

    return () => {
      active = false;
    };
  }, []);

  useEffect(() => {
    if (!formSubmitted) return;
    const timeout = window.setTimeout(() => setFormSubmitted(false), 5000);
    return () => window.clearTimeout(timeout);
  }, [formSubmitted]);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isSubmitting) return;
    setSubmitError("");

    const firstName = (nameRef.current?.value || "").trim();
    const lastName = (lastnameRef.current?.value || "").trim();
    const fullName = `${firstName} ${lastName}`.trim();
    const email = (emailRef.current?.value || "").trim();
    const phone = (phoneRef.current?.value || "").trim();
    const subject = subjectRef.current?.value || "";
    const message = (messageRef.current?.value || "").trim();

    if (!fullName || !email || !message) {
      setSubmitError("Please fill in your name, email and message.");
      return;
    }

    setIsSubmitting(true);
    try {
      await portalApi.submitContact({
        full_name: fullName,
        email,
        phone,
        subject,
        message,
      });
      formRef.current?.reset();
      setFormSubmitted(true);
    } catch (err: unknown) {
      setSubmitError(err instanceof Error ? err.message : "Failed to send your message. Please try again.");
    } finally {
      setIsSubmitting(false);
    }
  };

  // Head office text is editable from the PR Dashboard; fall back to the
  // built-in defaults when a field is blank.
  const baseHead = OFFICES.find((o) => o.isHeadOffice) || OFFICES[0];
  const head = {
    ...baseHead,
    address: websiteSettings.contact_address || baseHead.address,
    switchboard: websiteSettings.contact_switchboard || baseHead.switchboard,
    hotline: websiteSettings.contact_hotline || baseHead.hotline,
    whatsapp: websiteSettings.contact_hotline || baseHead.whatsapp,
    email: websiteSettings.contact_email || baseHead.email,
    hours: websiteSettings.contact_hours || baseHead.hours,
  };

  const headSwitchboard = asArray(head.switchboard);
  const headDirectLines = asArray(head.directLines);

  return (
    <div className="animate-fadeIn pt-[var(--header-h,140px)] md:pt-[var(--header-h,180px)]">
      <PageHero
        title={t.pages.contact.title}
        subtitle={t.pages.contact.subtitle}
        breadcrumbs={[{ label: "Home", onClick: () => onNavigate("home") }, { label: "Contact" }]}
      />

      {/* Content */}
      <div className="py-12 md:py-16 px-4 md:px-8">
        <div className="max-w-[1200px] mx-auto">
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12">
            {/* Contact Form */}
            <div>
              <div
                className="bg-white rounded-[20px] p-5 sm:p-8 lg:p-10"
                style={{ boxShadow: "var(--shadow-sm)", border: "1px solid var(--neutral-100)" }}
              >
                <h2 className="mb-6" style={{ color: "var(--primary)", borderBottom: "2px solid var(--primary-lighter)", paddingBottom: "0.75rem" }}>
                  {t.pages.contact.sendMessage}
                </h2>

                {formSubmitted ? (
                  <div className="text-center py-12" role="status">
                    <div
                      className="w-20 h-20 rounded-full mx-auto mb-6 flex items-center justify-center text-white"
                      style={{ background: "linear-gradient(135deg, #22c55e 0%, #16a34a 100%)" }}
                    >
                      <CheckCircle className="w-10 h-10" />
                    </div>
                    <h3 className="mb-3" style={{ color: "var(--primary)" }}>Message Sent!</h3>
                    <p style={{ color: "var(--neutral-600)" }}>Thank you for contacting us. We'll respond within 24-48 hours.</p>
                  </div>
                ) : (
                  <form ref={formRef} onSubmit={handleSubmit}>
                    <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                      <div>
                        <label htmlFor="contact-first" className="block mb-2 font-medium text-[0.9rem]" style={{ color: "var(--neutral-700)" }}>{t.pages.contact.fullName} *</label>
                        <input
                          type="text"
                          required
                          autoComplete="given-name"
                          className="w-full py-3 px-4 rounded-xl text-base transition-all focus:outline-none"
                          style={{ border: "2px solid var(--neutral-200)", background: "var(--neutral-50)" }}
                          id="contact-first"
                          ref={nameRef}
                        data-testid="input-contact-firstname"
                        />
                      </div>
                      <div>
                        <label htmlFor="contact-last" className="block mb-2 font-medium text-[0.9rem]" style={{ color: "var(--neutral-700)" }}>Last Name *</label>
                        <input
                          type="text"
                          required
                          autoComplete="family-name"
                          className="w-full py-3 px-4 rounded-xl text-base transition-all focus:outline-none"
                          style={{ border: "2px solid var(--neutral-200)", background: "var(--neutral-50)" }}
                          id="contact-last"
                          ref={lastnameRef}
                          data-testid="input-contact-lastname"
                        />
                      </div>
                    </div>
                    <div className="mb-4">
                      <label htmlFor="contact-email" className="block mb-2 font-medium text-[0.9rem]" style={{ color: "var(--neutral-700)" }}>{t.pages.contact.emailAddress} *</label>
                      <input
                        type="email"
                        required
                        autoComplete="email"
                        className="w-full py-3 px-4 rounded-xl text-base transition-all focus:outline-none"
                        style={{ border: "2px solid var(--neutral-200)", background: "var(--neutral-50)" }}
                          id="contact-email"
                          ref={emailRef}
                          data-testid="input-contact-email"
                      />
                    </div>
                    <div className="mb-4">
                      <label htmlFor="contact-phone" className="block mb-2 font-medium text-[0.9rem]" style={{ color: "var(--neutral-700)" }}>{t.pages.contact.phone}</label>
                      <input
                        type="tel"
                        autoComplete="tel"
                        className="w-full py-3 px-4 rounded-xl text-base transition-all focus:outline-none"
                        style={{ border: "2px solid var(--neutral-200)", background: "var(--neutral-50)" }}
                          id="contact-phone"
                          ref={phoneRef}
                          data-testid="input-contact-phone"
                      />
                    </div>
                    <div className="mb-4">
                      <label htmlFor="contact-subject" className="block mb-2 font-medium text-[0.9rem]" style={{ color: "var(--neutral-700)" }}>{t.pages.contact.subject} *</label>
                      <select
                        required
                        className="w-full py-3 px-4 rounded-xl text-base transition-all focus:outline-none"
                        style={{ border: "2px solid var(--neutral-200)", background: "var(--neutral-50)" }}
                          id="contact-subject"
                          ref={subjectRef}
                          data-testid="select-subject"
                      >
                        <option value="">Select subject...</option>
                        <option value="general">General Inquiry</option>
                        <option value="accreditation">Accreditation Query</option>
                        <option value="registration">Registration Query</option>
                        <option value="complaint">Complaint Status</option>
                        <option value="media">Media Inquiry</option>
                        <option value="other">Other</option>
                      </select>
                    </div>
                    <div className="mb-6">
                      <label htmlFor="contact-message" className="block mb-2 font-medium text-[0.9rem]" style={{ color: "var(--neutral-700)" }}>{t.pages.contact.message} *</label>
                      <textarea
                        required
                        rows={5}
                        className="w-full py-3 px-4 rounded-xl text-base transition-all focus:outline-none"
                        style={{ border: "2px solid var(--neutral-200)", background: "var(--neutral-50)" }}
                          id="contact-message"
                          ref={messageRef}
                          data-testid="textarea-message"
                      />
                    </div>
                    {submitError && (
                        <div role="alert" className="mt-3 p-3 rounded-xl text-sm" style={{ background: "#fef2f2", border: "1px solid #fecaca", color: "#b91c1c" }}>
                        {submitError}
                      </div>
                    )}
                    <button
                      type="submit"
                      disabled={isSubmitting}
                      className="w-full py-4 rounded-xl font-semibold text-base border-none cursor-pointer text-white flex items-center justify-center gap-2"
                      style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)", opacity: isSubmitting ? 0.75 : 1, cursor: isSubmitting ? "wait" : "pointer" }}
                      data-testid="button-send-message"
                    >
                      <Send className="w-5 h-5" />
                      {isSubmitting ? "Sending…" : t.pages.contact.send}
                    </button>

                    <div className="mt-4 pt-4" style={{ borderTop: "1px solid var(--neutral-100)" }}>
                      <p className="text-center text-[0.85rem] mb-3" style={{ color: "var(--neutral-500)" }}>
                        Want to stay informed about new vacancies and updates?
                      </p>
                      <button
                        type="button"
                        onClick={() => subscribe.open()}
                        className="w-full py-4 rounded-xl font-semibold text-base cursor-pointer flex items-center justify-center gap-2"
                        style={{ background: "var(--primary-soft)", color: "var(--primary-dark)", border: "2px solid var(--primary-lighter)" }}
                        data-testid="button-subscribe-contact"
                      >
                        <Bell className="w-5 h-5" />
                        Subscribe for Free Updates
                      </button>
                    </div>
                  </form>
                )}
              </div>
            </div>

            {/* Contact Info */}
            <div>
              <div
                className="bg-white rounded-[20px] p-8 mb-6"
                style={{ boxShadow: "var(--shadow-sm)", border: "1px solid var(--neutral-100)" }}
                data-testid="card-office-head"
              >
                <div className="flex items-center gap-3 mb-6">
                  <div
                    className="w-12 h-12 rounded-xl flex items-center justify-center"
                    style={{ background: "var(--primary-lighter)", color: "var(--primary)" }}
                  >
                    <Building2 className="w-6 h-6" />
                  </div>
                  <h3 className="m-0" style={{ color: "var(--primary-dark)" }} data-testid="text-office-name">{head.name}</h3>
                </div>
                <div className="space-y-4">
                  {head.address && (
                    <div className="flex items-start gap-4">
                      <MapPin className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                      <div>
                        <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Address</p>
                        <p className="text-[0.95rem]" style={{ color: "var(--neutral-600)" }} data-testid="text-office-address">{head.address}</p>
                      </div>
                    </div>
                  )}
                  {head.postalAddress && (
                    <div className="flex items-start gap-4" data-testid="section-postal-address">
                      <MapPin className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                      <div>
                        <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Postal Address</p>
                        <p className="text-[0.95rem]" style={{ color: "var(--neutral-600)" }} data-testid="text-postal-address">{head.postalAddress}</p>
                      </div>
                    </div>
                  )}
                  {headSwitchboard.length > 0 && (
                    <div className="flex items-start gap-4" data-testid="section-phone-numbers">
                      <Phone className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                      <div>
                        <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Switchboard</p>
                        {headSwitchboard.map((num, i) => (
                        <p key={i} className="text-[0.95rem] break-words" style={{ color: "var(--neutral-600)" }} data-testid={`text-switchboard-${i}`}>{num}</p>
                        ))}
                      </div>
                    </div>
                  )}
                  {headDirectLines.length > 0 && (
                    <div className="flex items-start gap-4" data-testid="section-direct-lines">
                      <Phone className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                      <div>
                        <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Direct Lines</p>
                        {headDirectLines.map((num, i) => (
                        <p key={i} className="text-[0.95rem] break-words" style={{ color: "var(--neutral-600)" }} data-testid={`text-directline-${i}`}>{num}</p>
                        ))}
                      </div>
                    </div>
                  )}
                  {head.hotline && (
                    <div className="flex items-start gap-4" data-testid="section-hotline">
                      <Phone className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                      <div>
                        <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Hotline</p>
                        <p className="text-[0.95rem] break-words" style={{ color: "var(--neutral-600)" }} data-testid="text-hotline"><a href={`tel:${head.hotline.replace(/[^\d+]/g, "")}`} className="no-underline hover:underline" style={{ color: "var(--primary)" }}>{head.hotline}</a></p>
                      </div>
                    </div>
                  )}
                  {head.whatsapp && (
                    <div className="flex items-start gap-4" data-testid="section-whatsapp">
                      <MessageCircle className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                      <div>
                        <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>WhatsApp</p>
                        <p className="text-[0.95rem] break-words" style={{ color: "var(--neutral-600)" }} data-testid="text-whatsapp"><a href={`https://wa.me/${head.whatsapp.replace(/\D/g, "").replace(/^0/, "263")}`} target="_blank" rel="noopener noreferrer" className="no-underline hover:underline" style={{ color: "var(--primary)" }}>{head.whatsapp}</a></p>
                      </div>
                    </div>
                  )}
                  {head.email && (
                    <div className="flex items-start gap-4">
                      <Mail className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                      <div>
                        <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Email</p>
                        <a href={`mailto:${head.email}`} className="text-[0.95rem]" style={{ color: "var(--primary)" }} data-testid="text-email">{head.email}</a>
                      </div>
                    </div>
                  )}
                  {head.hours && (
                    <div className="flex items-start gap-4">
                      <Clock className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                      <div>
                        <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Office Hours</p>
                        <p className="text-[0.95rem] break-words" style={{ color: "var(--neutral-600)" }} data-testid="text-hours">{head.hours}</p>
                      </div>
                    </div>
                  )}
                </div>
              </div>

              {/* Regional Offices */}
              {regionals.map((office) => (
                <div
                  key={office.id}
                  className="bg-white rounded-[20px] p-5 sm:p-8 mb-6"
                  style={{ boxShadow: "var(--shadow-sm)", border: "1px solid var(--neutral-100)" }}
                  data-testid={`card-office-${office.city?.toLowerCase() || office.id}`}
                >
                  <div className="flex items-center gap-3 mb-6">
                    <div
                      className="w-12 h-12 rounded-xl flex items-center justify-center"
                      style={{ background: "var(--primary-lighter)", color: "var(--primary)" }}
                    >
                      <Building2 className="w-6 h-6" />
                    </div>
                    <h3 className="m-0" style={{ color: "var(--primary-dark)" }}>{office.name}</h3>
                  </div>
                  <div className="space-y-4">
                    {!office.address && !office.phone && !office.email && !office.hours && (
                      <p className="m-0 rounded-lg px-4 py-3 text-sm" style={{ background: "var(--neutral-50)", color: "var(--neutral-600)" }}>
                        Contact details are currently unavailable. Please contact the Head Office for assistance.
                      </p>
                    )}
                    {office.address && (
                      <div className="flex items-start gap-4">
                        <MapPin className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                        <div>
                          <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Address</p>
                          <p className="text-[0.95rem]" style={{ color: "var(--neutral-600)" }}>{office.address}</p>
                        </div>
                      </div>
                    )}
                    {office.phone && (
                      <div className="flex items-start gap-4">
                        <Phone className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                        <div>
                          <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Contact Number</p>
                          <a href={`tel:${office.phone.replace(/[^\d+]/g, "")}`} className="text-[0.95rem] break-words no-underline hover:underline" style={{ color: "var(--primary)" }}>{office.phone}</a>
                        </div>
                      </div>
                    )}
                    {office.email && (
                      <div className="flex items-start gap-4">
                        <Mail className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                        <div>
                          <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Email</p>
                          <a href={`mailto:${office.email}`} className="text-[0.95rem]" style={{ color: "var(--primary)" }}>{office.email}</a>
                        </div>
                      </div>
                    )}
                    {office.hours && (
                      <div className="flex items-start gap-4">
                        <Clock className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--primary)" }} />
                        <div>
                          <p className="font-medium text-[0.9rem] mb-1" style={{ color: "var(--neutral-700)" }}>Office Hours</p>
                          <p className="text-[0.95rem] break-words" style={{ color: "var(--neutral-600)" }}>{office.hours}</p>
                        </div>
                      </div>
                    )}
                  </div>
                </div>
              ))}

              {/* Google Maps Embed */}
              <div
                className="rounded-[20px] overflow-hidden h-[220px] sm:h-[280px]"
                style={{ border: "1px solid var(--neutral-200)" }}
                data-testid="map-embed"
              >
                <iframe
                  src={head.mapsEmbed || head.mapsUrl || "https://maps.google.com/maps?q=-17.795610,31.062229&z=15&output=embed"}
                  width="100%"
                  height="100%"
                  style={{ border: 0 }}
                  allowFullScreen
                  loading="lazy"
                  referrerPolicy="no-referrer-when-downgrade"
                  title={`${head.name} Location`}
                  data-testid="iframe-google-map"
                />
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
