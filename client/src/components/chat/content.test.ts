import { describe, it, expect } from "vitest";
import { CATEGORIES, categoryContent } from "./content";
import { getLocalIntent } from "./intents";
import { DEFAULT_WEBSITE_SETTINGS, type WebsiteSettings } from "../../lib/websiteSettings";

describe("curated answers come from website settings", () => {
  it("uses the text PR staff saved in the portal", () => {
    const edited: WebsiteSettings = { ...DEFAULT_WEBSITE_SETTINGS, chatbot_answer_complaints: "Custom complaints text." };
    expect(categoryContent("complaints", edited).content).toBe("Custom complaints text.");
    const viaTyping = getLocalIntent("how do I complain", edited) as { content: string };
    expect(viaTyping.content).toBe("Custom complaints text.");
  });

  it("every category has non-empty default text and keeps its buttons and link", () => {
    for (const cat of CATEGORIES) {
      const m = categoryContent(cat.key, DEFAULT_WEBSITE_SETTINGS);
      expect(m.content.trim().length).toBeGreaterThan(50);
      expect(m.actions?.some((a) => a.value === "menu")).toBe(true);
      expect(m.link?.page).toBe(cat.page);
    }
  });
});
