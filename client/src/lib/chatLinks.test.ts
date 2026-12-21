import { describe, it, expect } from "vitest";
import { urlToTarget, linkLabel } from "./chatLinks";

describe("urlToTarget", () => {
  it("opens known website pages inside the SPA", () => {
    expect(urlToTarget("https://zmc.org.zw/registration")).toEqual({ kind: "internal", page: "registration" });
    expect(urlToTarget("https://www.zmc.org.zw/events/12")).toEqual({ kind: "internal", page: "events/12" });
    expect(urlToTarget("https://zmc.org.zw/")).toEqual({ kind: "internal", page: "home" });
  });

  it("opens files, the Training Hub and unknown paths in a new tab", () => {
    const pdf = "https://zmc.org.zw/documents/zmc-act-chapter-10-35.pdf";
    expect(urlToTarget(pdf)).toEqual({ kind: "external", url: pdf });
    expect(urlToTarget("https://traininghub.zmc.org.zw/courses").kind).toBe("external");
    expect(urlToTarget("https://zmc.org.zw/not-a-page").kind).toBe("external");
    expect(urlToTarget("not a url").kind).toBe("external");
  });
});

describe("linkLabel", () => {
  it("truncates and tags non-website sources", () => {
    expect(linkLabel("Short", "website")).toBe("Short");
    expect(linkLabel("Courses", "hub")).toBe("Courses · Training Hub");
    expect(linkLabel("x".repeat(60), "website").length).toBeLessThanOrEqual(38);
  });
});
