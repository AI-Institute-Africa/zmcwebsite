import PageHero from "../components/PageHero";
import { CONTACT_EMAIL } from "../lib/api";

interface PolicyPageProps {
  onNavigate: (page: string) => void;
  kind: "data-protection" | "cybersecurity";
}

interface Section {
  heading: string;
  body: string[];
}

const LAST_UPDATED = "1 December 2026";

const POLICIES: Record<PolicyPageProps["kind"], { title: string; subtitle: string; sections: Section[] }> = {
  "data-protection": {
    title: "Data Protection Policy",
    subtitle: "How the Zimbabwe Media Commission collects, uses, stores and protects personal information.",
    sections: [
      {
        heading: "1. Purpose and legal basis",
        body: [
          "The Zimbabwe Media Commission (ZMC) processes personal information to administer accreditation of media practitioners, registration of mass media services, complaints and appeals, as required by the Freedom of Information Act and the Statutory Instruments governing the Commission. We handle that information in line with the Cyber and Data Protection Act [Chapter 12:07].",
        ],
      },
      {
        heading: "2. What we collect",
        body: [
          "Identity and contact details (name, national registration or passport number, date of birth, address, phone, email), employment details and references, uploaded supporting documents (certificates, letters, work samples, photographs), payment records, and records of how you use the portal (sign-in history, audit logs).",
        ],
      },
      {
        heading: "3. How we use it",
        body: [
          "To assess and decide applications, issue and verify accreditation and registration, process payments, handle complaints and appeals, communicate with you, and meet legal and audit obligations. We do not sell personal information. When you register, and when you submit an application, we record that you accepted this policy and the date you did so.",
        ],
      },
      {
        heading: "4. What is public",
        body: [
          "The public directory of accredited practitioners shows only name, profession and job title (plus accreditation status for verification). Contact details, identity numbers, addresses, documents and payment information are never published.",
        ],
      },
      {
        heading: "5. Security of your information",
        body: [
          "Accounts are protected by one-time-code (OTP) verification at sign-in. Data is transmitted over encrypted connections, access is limited to authorised staff by role, uploaded files are validated, and significant actions are written to an audit trail. See our Cybersecurity Policy for details.",
        ],
      },
      {
        heading: "6. Retention",
        body: [
          "Records are kept for as long as needed to administer your accreditation or registration and to meet statutory record-keeping and audit requirements, then securely archived or deleted.",
        ],
      },
      {
        heading: "7. Your rights",
        body: [
          "You may ask to access, correct or request deletion of your personal information, and may object to processing where the law allows. Contact us using the details below. We will respond within the time required by law.",
        ],
      },
      {
        heading: "8. Sharing",
        body: [
          "We share information only with payment providers (e.g. Paynow) to process payments, with service providers who send notifications on our behalf, with an automated image-analysis provider that checks uploaded photographs and documents for tampering or artificial generation (a ZMC officer reviews any flag and no application is rejected automatically), and with public bodies where the law requires it.",
        ],
      },
      {
        heading: "9. Breach notification",
        body: [
          "If a personal data breach is likely to put your rights at risk, we will notify the supervisory authority and affected persons as required by law.",
        ],
      },
    ],
  },
  cybersecurity: {
    title: "Cybersecurity Policy",
    subtitle: "The security controls that protect the ZMC website and portal and the people who use them.",
    sections: [
      {
        heading: "1. Scope",
        body: ["This policy covers the ZMC public website, the applicant and staff portal, and the data they hold."],
      },
      {
        heading: "2. Access control",
        body: [
          "All portal sign-ins require a password and a one-time code sent to the account's verified email or phone. Unverified accounts must verify before gaining access. Staff access is role-based and limited to what each role needs. Repeated failed attempts are rate-limited and codes lock after five incorrect entries.",
        ],
      },
      {
        heading: "3. Protecting submissions",
        body: [
          "Forms are protected against cross-site request forgery. Uploaded files are checked for permitted type and size, and application details are escaped before being displayed to prevent script injection. Responses carry standard browser-hardening headers, and uploaded photographs and documents are automatically checked for signs of tampering or artificial generation; suspicious items are referred to an officer for review.",
        ],
      },
      {
        heading: "4. Monitoring and audit",
        body: [
          "Sign-ins, failed sign-ins and significant actions are recorded in audit logs reviewed by authorised staff. Suspicious addresses can be blocked.",
        ],
      },
      {
        heading: "5. Incident response",
        body: [
          "Suspected incidents are reported to the ZMC IT administrator, contained, investigated and documented. Affected users and authorities are notified where required.",
        ],
      },
      {
        heading: "6. Your responsibilities",
        body: [
          "Keep your password and one-time codes private, never share them (ZMC staff will never ask for them), and report suspicious activity immediately.",
        ],
      },
      {
        heading: "7. Reporting a vulnerability",
        body: ["If you believe you have found a security problem, please report it responsibly using the contact below."],
      },
    ],
  },
};

export default function PolicyPage({ onNavigate, kind }: PolicyPageProps) {
  const policy = POLICIES[kind];

  return (
    <div className="animate-fadeIn pt-[140px] md:pt-[180px]">
      <PageHero
        title={policy.title}
        subtitle={policy.subtitle}
        breadcrumbs={[
          { label: "Home", onClick: () => onNavigate("home") },
          { label: policy.title },
        ]}
      />
      <div className="py-12 md:py-16 px-4 md:px-8">
        <article className="max-w-[860px] mx-auto" style={{ color: "var(--neutral-700)" }}>
          <p className="text-[0.9rem] mb-8" style={{ color: "var(--neutral-500)" }}>Last updated: {LAST_UPDATED}</p>
          {policy.sections.map((s) => (
            <section key={s.heading} className="mb-8">
              <h2 className="text-[1.25rem] mb-3" style={{ color: "var(--neutral-800)" }}>{s.heading}</h2>
              {s.body.map((p, i) => (
                <p key={i} className="leading-relaxed mb-3">{p}</p>
              ))}
            </section>
          ))}
          <section>
            <h2 className="text-[1.25rem] mb-3" style={{ color: "var(--neutral-800)" }}>Contact</h2>
            <p>
              Zimbabwe Media Commission, 108 Swan Drive, Alexandra Park, Harare.{" "}
              <a href={`mailto:${CONTACT_EMAIL}`} className="underline font-semibold">{CONTACT_EMAIL}</a>
            </p>
          </section>
        </article>
      </div>
    </div>
  );
}
