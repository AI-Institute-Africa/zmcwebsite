import { useEffect, useState } from "react";
import { portalApi } from "./api";

/**
 * Text on the public website that the PR Dashboard can edit.
 * Mirrors WebsiteSettings::DEFAULTS in the portal; these defaults are used
 * until the API responds (or if it is unreachable).
 */
export interface WebsiteSettings {
  gallery_label: string;
  gallery_url: string;
  magazine_label: string;
  magazine_url: string;
  contact_address: string;
  contact_switchboard: string;
  contact_hotline: string;
  contact_email: string;
  contact_hours: string;
  chatbot_name: string;
  chatbot_welcome: string;
  chatbot_fallback: string;
  chatbot_suggestions: string;
  chatbot_answer_accreditation: string;
  chatbot_answer_registration: string;
  chatbot_answer_complaints: string;
  chatbot_answer_appeals: string;
  chatbot_answer_training: string;
}

export const DEFAULT_WEBSITE_SETTINGS: WebsiteSettings = {
  gallery_label: "Gallery",
  gallery_url: "/photos",
  magazine_label: "Magazine",
  magazine_url: "/magazine",
  contact_address: "Zimbabwe Media Commission House, 108 Swan Drive, Alexandra Park, Harare",
  contact_switchboard: "+263 242 253509/10, +263 242 253572/5/6",
  contact_hotline: "0719 299 150",
  contact_email: "info@zmc.org.zw",
  contact_hours: "Mon - Fri: 8:00 AM - 4:30 PM",
  chatbot_name: "ZMC Assistant",
  chatbot_welcome:
    "Hello! Welcome to the Zimbabwe Media Commission. I'm the ZMC Assistant.\n\nChoose a category below to get started, or type your question.",
  chatbot_fallback:
    "I can help with Accreditation, Registration, Media Complaint Handling, FOIA Appeals, Capacity Building, fees, and contact details. Tap the Main Menu button below to browse categories, or rephrase your question.",

  chatbot_suggestions: `Latest press releases
Open tenders
Any vacancies?
How do I register a media house?
How do I get a press card?
Verify an accreditation number`,
  chatbot_answer_accreditation: `📋 Accreditation

Accreditation of journalists and media practitioners is provided for by Statutory Instrument 169C of 2002. SI 65 of 2022 prescribes the fees payable.

Requirements — Local Practitioners:
• Certified copy of National ID
• One passport-sized photograph
• Certified academic & professional qualifications (or samples of past work)
• Reference materials (employer letter, testimonial, or referral)
• Accreditation fee (SI 65 of 2022)

Requirements — Foreign Practitioners:
• Temporary Employment Permit (TEP) / Ministry clearance
• Copy of a valid passport
• One passport-sized photograph
• Accreditation fee (SI 65 of 2022)`,
  chatbot_answer_registration: `🏢 Mass Media Service Registration

Registration of mass media services is provided for by SI 169C of 2002 as read with SI 10 of 2004. SI 65 of 2022 prescribes the fees payable.

Requirements — Local Media Organizations:
• Projected cash flow & balance sheet (3 years)
• Editorial charter, code of ethics & code of conduct
• Market analysis and in-house style book
• Certified IDs for directors
• Dummy copy, mission statement
• Certificate of incorporation & memorandum of association
• Application & registration fee (SI 65 of 2022)

Requirements — Foreign Representative Office:
• Ministry clearance to operate a representative office
• Proof of registration in home country
• Names & certified IDs of office personnel
• Zimbabwe contact details (address, email, phone)
• Application & registration fee (SI 65 of 2022)`,
  chatbot_answer_complaints: `⚖️ Media Complaint Handling

The Zimbabwe Media Commission handles complaints related to media and media practitioners — covering print, broadcast and digital media.

The Commission receives and considers complaints from the public and, where appropriate, takes action against journalists or persons employed in the media who breach any law or applicable code of conduct.`,
  chatbot_answer_appeals: `📑 Freedom of Information Act (FOIA) Appeals

Under the FOIA, the Zimbabwe Media Commission reviews decisions relating to access to information held by public entities, and receives appeals from members of the public denied access to requested information.

You have the right to appeal if a public entity has refused your request, delayed unreasonably, charged excessive fees, or provided incomplete information.

The FOIA forms (the Request Form and the Appeal Form) are contained in the Statutory Instrument documents — specifically SI 229 of 2021, the Freedom of Information (General) Regulations — which you can download from the Resources page.`,
  chatbot_answer_training: `🎓 Capacity Building

In line with its mandate to promote freedom of expression and uphold professional standards, the ZMC provides targeted capacity-building programs for media practitioners.

These focus on enhancing digital skills, enforcing media ethics and professional standards, ensuring journalist safety, advancing inclusive policies, and delivering decentralized training across all provinces.`,};

const KEYS = Object.keys(DEFAULT_WEBSITE_SETTINGS) as (keyof WebsiteSettings)[];

let cached: WebsiteSettings | null = null;
let pending: Promise<WebsiteSettings> | null = null;

/** Fetch once per page load and reuse the result everywhere. */
export function loadWebsiteSettings(): Promise<WebsiteSettings> {
  if (cached) return Promise.resolve(cached);
  if (!pending) {
    pending = Promise.resolve()
      .then(() => portalApi.getWebsiteSettings?.())
      .then((response: any) => {
        const data = response?.data ?? response ?? {};
        const merged = { ...DEFAULT_WEBSITE_SETTINGS };
        for (const key of KEYS) {
          // An empty suggestions list is a valid choice (it hides the chips); other empty values keep the default.
          if (typeof data[key] === "string" && (data[key].trim() || key === "chatbot_suggestions")) merged[key] = data[key];
        }
        cached = merged;
        return merged;
      })
      .catch(() => DEFAULT_WEBSITE_SETTINGS);
  }
  return pending;
}

/** Settings, starting from the defaults and updating when the API responds. */
export function useWebsiteSettings(): WebsiteSettings {
  const [settings, setSettings] = useState<WebsiteSettings>(cached ?? DEFAULT_WEBSITE_SETTINGS);

  useEffect(() => {
    let active = true;
    loadWebsiteSettings().then((loaded) => {
      if (active) setSettings(loaded);
    });
    return () => {
      active = false;
    };
  }, []);

  return settings;
}
