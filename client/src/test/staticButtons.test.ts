import { describe, it, expect } from "vitest";
import { readFileSync } from "node:fs";
import { resolve } from "node:path";

const css = readFileSync(resolve(__dirname, "../index.css"), "utf8");

/**
 * Regression guard. A global rule shrinks every pressed button (transform: scale). A button that is centred
 * with a transform (-translate-y-1/2) loses its centring while pressed, jumps by half its height, can slip out
 * from under the pointer, and the click is lost. Viewer arrows therefore opt out with .btn-static and are
 * centred without any transform.
 */
describe("static buttons (picture viewer arrows)", () => {
  it("keeps the global press effect away from buttons marked btn-static", () => {
    expect(css).toMatch(/button:active:not\(\.btn-static\)/);
  });

  it("forces btn-static buttons to have no transform, transition or animation in every state", () => {
    const block = css.match(/button\.btn-static,[\s\S]*?\{([\s\S]*?)\}/);
    expect(block).not.toBeNull();
    expect(block![0]).toContain("button.btn-static:active");
    expect(block![0]).toContain("button.btn-static:hover");
    expect(block![1]).toMatch(/transform:\s*none\s*!important/);
    expect(block![1]).toMatch(/transition:\s*none\s*!important/);
    expect(block![1]).toMatch(/animation:\s*none\s*!important/);
  });
});
