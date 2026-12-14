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
};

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
          if (typeof data[key] === "string" && data[key].trim()) merged[key] = data[key];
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
