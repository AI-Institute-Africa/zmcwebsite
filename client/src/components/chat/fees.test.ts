import { describe, it, expect } from "vitest";
import { feesMessage, SI65_URL, type FeeSchedule } from "./fees";
import { getLocalIntent, hasWord } from "./intents";
import { DEFAULT_WEBSITE_SETTINGS } from "../../lib/websiteSettings";

const fees: FeeSchedule = {
  accreditation: { local_new: 20, local_renewal: 15, foreign_new: 300, foreign_renewal: 300 },
  media_house: {
    application_fee: 30,
    renewal_fee: 100,
    replacement_fee: 50,
    levy_rate_percent: 0.5,
    types: [{ code: "MC", label: "Community Media", registration_fee: 1000, annual_levy: 50 }],
  },
};

describe("feesMessage", () => {
  it("builds the accreditation answer from the schedule", () => {
    const m = feesMessage("accreditation", fees);
    expect(m.content).toContain("Local journalist: US$20");
    expect(m.content).toContain("US$15");
    expect(m.links?.[0].url).toBe(SI65_URL);
  });

  it("lists each registration type with formatted amounts", () => {
    const m = feesMessage("registration", fees);
    expect(m.content).toContain("Community Media: registration US$1 000");
    expect(m.content).toContain("Application: US$30");
  });

  it("never invents numbers when the schedule is unavailable", () => {
    for (const kind of ["accreditation", "registration"] as const) {
      const m = feesMessage(kind, null);
      expect(m.content).not.toMatch(/US\$\d/);
      expect(m.link?.page).toBe(kind);
      expect(m.links?.[0].url).toBe(SI65_URL);
    }
  });
});

describe("getLocalIntent", () => {
  const s = DEFAULT_WEBSITE_SETTINGS;
  it("routes fee questions to the fee flow", () => {
    expect(getLocalIntent("accreditation fee?", s)).toEqual({ fees: "accreditation" });
    expect(getLocalIntent("how much to register", s)).toEqual({ fees: "registration" });
    expect(getLocalIntent("what are the fees", s)).toEqual({ fees: "ask" });
  });
  it("uses contact details from website settings", () => {
    const m = getLocalIntent("what is your phone number", s) as { content: string };
    expect(m.content).toContain(s.contact_email);
  });
  it("matches whole words only", () => {
    expect(hasWord("which board", "hi")).toBe(false);
    expect(hasWord("hi there", "hi")).toBe(true);
    expect(getLocalIntent("which board", s)).toBeNull();
  });
});
