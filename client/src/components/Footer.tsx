import { Link } from "wouter";
import { MapPin, Phone, Mail, Clock, ChevronRight, Facebook, Twitter, Instagram, Youtube } from "lucide-react";
import { useLanguage } from "../i18n/LanguageContext";
import { SOCIAL_LINKS, CONTACT_EMAIL } from "../lib/api";

interface FooterProps {
  onNavigate: (page: string) => void;
}

const HEAD_OFFICE = {
  address: "Zimbabwe Media Commission House, 108 Swan Drive, Alexandra Park, Harare",
  switchboard: "+263 242 253509/10",
  hotline: "0719 299 150",
  email: CONTACT_EMAIL,
};

export default function Footer({ onNavigate }: FooterProps) {
  const { t } = useLanguage();

  const address = HEAD_OFFICE.address;
  const switchboard = HEAD_OFFICE.switchboard;
  const hotline = HEAD_OFFICE.hotline;
  const email = HEAD_OFFICE.email;
  const hours = t.footer.officeHours;

  const quickLinks = [
    { label: t.footer.aboutZmc, path: "/about" },
    { label: t.nav.accreditation, path: "/accreditation" },
    { label: t.nav.registration, path: "/registration" },
    { label: t.nav.downloads, path: "/downloads" },
    { label: t.footer.contactUs, path: "/contact" },
  ];

  const services = [
    { label: t.footer.mediaAccreditation, path: "/accreditation" },
    { label: t.footer.mediaRegistration, path: "/registration" },
    { label: t.footer.mediaComplaints, path: "/complaints" },
    { label: t.footer.foiaAppeals, path: "/appeals" },
    { label: t.footer.trainingPrograms, path: "/events" },
  ];

  return (
    <footer
      className="pt-16 pb-8 px-8"
      style={{
        background: "linear-gradient(135deg, var(--neutral-800) 0%, var(--neutral-900) 100%)",
        color: "var(--neutral-300)",
      }}
    >
      <div className="max-w-[1200px] mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12">
        {/* About Section */}
        <div>
          <h4
            className="text-white mb-5 text-[1.35rem]"
          >
            {t.footer.zmcName}
          </h4>
          <p className="text-[0.95rem] leading-relaxed" style={{ color: "var(--neutral-400)" }}>
            {t.footer.mission}
          </p>
          <div className="flex gap-4 mt-6">
            {[
              { icon: Facebook, href: SOCIAL_LINKS.facebook, label: "Facebook" },
              { icon: Twitter, href: SOCIAL_LINKS.x, label: "X (Twitter)" },
              { icon: Instagram, href: SOCIAL_LINKS.instagram, label: "Instagram" },
              { icon: Youtube, href: SOCIAL_LINKS.youtube, label: "YouTube" },
            ].map((social, index) => (
              <a
                key={index}
                href={social.href}
                aria-label={`${social.label} (opens in a new tab)`}
                target="_blank"
                rel="noopener noreferrer"
                className="w-10 h-10 rounded-xl flex items-center justify-center transition-all hover:-translate-y-1"
                style={{
                  background: "var(--primary-lighter)",
                  color: "var(--primary)",
                }}
                data-testid={`social-link-${index}`}
              >
                <social.icon className="w-5 h-5" />
              </a>
            ))}
          </div>
        </div>

        {/* Quick Links */}
        <div>
          <h4
            className="text-white mb-5 text-[1.35rem]"
          >
            {t.footer.quickLinks}
          </h4>
          <ul className="list-none">
            {quickLinks.map((link, index) => (
              <li key={index} className="mb-3">
                <Link
                  href={link.path}
                  className="flex items-center gap-2 text-[0.95rem] transition-all hover:pl-2 no-underline"
                  style={{ color: "var(--neutral-400)" }}
                  data-testid={`footer-link-${link.path.slice(1)}`}
                >
                  <ChevronRight className="w-4 h-4" />
                  {link.label}
                </Link>
              </li>
            ))}
          </ul>
        </div>

        {/* Services */}
        <div>
          <h4
            className="text-white mb-5 text-[1.35rem]"
          >
            {t.footer.ourServices}
          </h4>
          <ul className="list-none">
            {services.map((service, index) => (
              <li key={index} className="mb-3">
                <Link
                  href={service.path}
                  className="flex items-center gap-2 text-[0.95rem] transition-all hover:pl-2 no-underline"
                  style={{ color: "var(--neutral-400)" }}
                  data-testid={`footer-service-${service.path.slice(1)}`}
                >
                  <ChevronRight className="w-4 h-4" />
                  {service.label}
                </Link>
              </li>
            ))}
          </ul>
        </div>

        {/* Contact Info */}
        <div>
          <h4
            className="text-white mb-5 text-[1.35rem]"
          >
            {t.footer.contactUs}
          </h4>
          <div className="space-y-4">
            <div className="flex items-start gap-3">
              <Phone className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--accent)" }} />
              <p className="text-[0.95rem] m-0" style={{ color: "var(--neutral-400)" }}>
                <span className="block text-[0.7rem] font-semibold uppercase tracking-wider mb-0.5" style={{ color: "var(--neutral-500)" }}>Hotline</span>
                <a
                  href="tel:+263719299150"
                  className="font-bold no-underline hover:underline"
                  style={{ color: "var(--accent)" }}
                  data-testid="footer-hotline"
                >
                  {hotline}
                </a>
              </p>
            </div>
            <div className="flex items-start gap-3">
              <Phone className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--accent)" }} />
              <p className="text-[0.95rem] m-0" style={{ color: "var(--neutral-400)" }}>
                <span className="block text-[0.7rem] font-semibold uppercase tracking-wider mb-0.5" style={{ color: "var(--neutral-500)" }}>Switchboard</span>
                <span className="whitespace-nowrap">{switchboard}</span>
              </p>
            </div>
            <div className="flex items-start gap-3">
              <MapPin className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--accent)" }} />
              <p className="text-[0.95rem] m-0" style={{ color: "var(--neutral-400)" }}>
                <span className="block text-[0.7rem] font-semibold uppercase tracking-wider mb-0.5" style={{ color: "var(--neutral-500)" }}>Head Office Address</span>
                <span>{address}</span>
              </p>
            </div>
            <div className="flex items-start gap-3">
              <Mail className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--accent)" }} />
              <p className="text-[0.95rem] m-0" style={{ color: "var(--neutral-400)" }}>
                <span className="block text-[0.7rem] font-semibold uppercase tracking-wider mb-0.5" style={{ color: "var(--neutral-500)" }}>Email</span>
                <a
                  href={`mailto:${email}`}
                  className="hover:underline"
                  style={{ color: "var(--neutral-400)" }}
                >
                  {email}
                </a>
              </p>
            </div>
            <div className="flex items-start gap-3">
              <Clock className="w-5 h-5 mt-1 flex-shrink-0" style={{ color: "var(--accent)" }} />
              <p className="text-[0.95rem] m-0" style={{ color: "var(--neutral-400)" }}>
                <span className="block text-[0.7rem] font-semibold uppercase tracking-wider mb-0.5" style={{ color: "var(--neutral-500)" }}>Office Hours</span>
                <span className="whitespace-nowrap">{hours}</span>
              </p>
            </div>
          </div>
        </div>
      </div>

      {/* Bottom Bar */}
      <div
        className="mt-12 pt-8 text-center text-[0.9rem]"
        style={{
          borderTop: "1px solid var(--neutral-700)",
          color: "var(--neutral-500)",
        }}
      >
        <nav aria-label="Legal" className="flex flex-wrap justify-center gap-x-6 gap-y-2 mb-4">
          {[
            { label: "Fees & Charges", path: "/fees" },
            { label: "Data Protection Policy", path: "/data-protection" },
            { label: "Cybersecurity Policy", path: "/cybersecurity" },
          ].map((l) => (
            <Link key={l.path} href={l.path} className="underline" style={{ color: "var(--neutral-400)" }}>
              {l.label}
            </Link>
          ))}
        </nav>
        <p className="m-0">
          © {new Date().getFullYear()} {t.footer.copyright}
        </p>
      </div>
    </footer>
  );
}
