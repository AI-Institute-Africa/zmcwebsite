import { portalApi } from "../../lib/api";
import type { ChatAction, FeeKind, Message } from "./types";

/** Shape of GET /api/v1/fees on the portal (the amounts the portal actually charges). */
export interface FeeSchedule {
  currency?: string;
  accreditation?: { local_new?: number; local_renewal?: number; foreign_new?: number; foreign_renewal?: number };
  media_house?: {
    application_fee?: number;
    renewal_fee?: number;
    replacement_fee?: number;
    levy_rate_percent?: number;
    types?: { code: string; label: string; registration_fee: number; annual_levy?: number }[];
  };
  foia_appeal_fee?: number;
}

export const SI65_URL = "https://zmc.org.zw/documents/si-65-of-2022-fee-schedule.pdf";

let cached: Promise<FeeSchedule | null> | null = null;

/** Fetch the fee schedule once; a failed fetch is retried on the next question. */
export function loadFees(): Promise<FeeSchedule | null> {
  if (!cached) {
    cached = Promise.resolve()
      .then(() => portalApi.getFees())
      .then((res: any) => (res?.data ?? res ?? null) as FeeSchedule | null)
      .catch(() => {
        cached = null;
        return null;
      });
  }
  return cached;
}

export function resetFeesCache() {
  cached = null;
}

const menu: ChatAction = { label: "Main Menu", value: "menu", icon: "menu" };

const money = (n: number | undefined, cur = "US$") => (typeof n === "number" ? `${cur}${n.toLocaleString("en-US").replace(/,/g, " ")}` : "—");

/** Build the fee answer from live portal data; never invent numbers when it is unavailable. */
export function feesMessage(kind: FeeKind, fees: FeeSchedule | null): Message {
  const back: ChatAction = { label: kind === "accreditation" ? "Back to Accreditation" : "Back to Registration", value: `cat:${kind}`, icon: "link" };
  const si65 = { label: "Full fee schedule (SI 65 of 2022)", url: SI65_URL };

  const a = fees?.accreditation;
  const mh = fees?.media_house;
  const has = kind === "accreditation" ? !!a : !!mh;

  if (!fees || !has) {
    return {
      type: "bot",
      content: "I couldn't load the current fees right now. You can see them on the page below or in the statutory fee schedule.",
      actions: [back, menu],
      link: { label: kind === "accreditation" ? "Accreditation page" : "Registration page", page: kind },
      links: [si65],
    };
  }

  if (kind === "accreditation") {
    return {
      type: "bot",
      content: `💵 Accreditation Fees:

New accreditation
• Local journalist: ${money(a!.local_new)}
• Foreign journalist: ${money(a!.foreign_new)}

Renewal
• Local journalist: ${money(a!.local_renewal)}
• Foreign journalist: ${money(a!.foreign_renewal)}

Fees for local journalists are also payable in local currency at the prevailing interbank rate on the day of payment. Other categories (temporary, special) are in the statutory schedule.`,
      actions: [back, menu],
      links: [si65],
    };
  }

  const types = (mh!.types ?? []).map((t) => `• ${t.label}: registration ${money(t.registration_fee)}${t.annual_levy != null ? ` · annual levy ${money(t.annual_levy)}` : ""}`);
  return {
    type: "bot",
    content: `💵 Registration Fees:

Application: ${money(mh!.application_fee)}
Renewal of registration: ${money(mh!.renewal_fee)}
Replacement certificate: ${money(mh!.replacement_fee)}${mh!.levy_rate_percent != null ? `\nLevy rate: ${mh!.levy_rate_percent}%` : ""}${types.length ? `\n\nBy type of media service:\n${types.join("\n")}` : ""}

Fees for local mass media services are also payable in local currency at the prevailing interbank rate on the day of payment. Foreign representative offices are in the statutory schedule.`,
    actions: [back, menu],
    links: [si65],
  };
}
