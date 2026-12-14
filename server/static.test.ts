// @vitest-environment node
import { describe, it, expect, vi, beforeEach } from "vitest";

const { existsSyncMock } = vi.hoisted(() => ({ existsSyncMock: vi.fn() }));
vi.mock("fs", () => ({ default: { existsSync: existsSyncMock }, existsSync: existsSyncMock }));

import { serveStatic, isSpaRoute } from "./static";

const DIST_PATH = "/home/zmc/app/public";

function fakeApp() {
  return { use: vi.fn() } as any;
}

describe("serveStatic", () => {
  beforeEach(() => {
    existsSyncMock.mockReset();
  });

  it("throws when the build directory is missing", () => {
    existsSyncMock.mockReturnValue(false);
    expect(() => serveStatic(fakeApp())).toThrow(/Could not find the build directory/);
  });

  it("checks the expected production build path", () => {
    existsSyncMock.mockReturnValue(false);
    try {
      serveStatic(fakeApp());
    } catch {
      /* expected */
    }
    expect(existsSyncMock).toHaveBeenCalledWith(DIST_PATH);
  });

  it("registers a static middleware and a catch-all route when the dir exists", () => {
    existsSyncMock.mockReturnValue(true);
    const app = fakeApp();
    serveStatic(app);

    expect(app.use).toHaveBeenCalledTimes(2);
    expect(typeof app.use.mock.calls[0][0]).toBe("function");
    expect(app.use.mock.calls[1][0]).toBe("*");
    expect(typeof app.use.mock.calls[1][1]).toBe("function");
  });

  function fallbackHandler() {
    existsSyncMock.mockReturnValue(true);
    const app = fakeApp();
    serveStatic(app);
    return app.use.mock.calls[1][1];
  }

  it("serves index.html with 200 for known client routes", () => {
    const handler = fallbackHandler();
    const sendFile = vi.fn();
    const status = vi.fn(() => ({ sendFile }));

    handler({ originalUrl: "/events/12?ref=home" }, { status });

    expect(status).toHaveBeenCalledWith(200);
    expect(sendFile).toHaveBeenCalledTimes(1);
    expect(sendFile.mock.calls[0][0]).toMatch(/index\.html$/);
  });

  it("serves the SPA shell with 404 for unknown routes", () => {
    const handler = fallbackHandler();
    const sendFile = vi.fn();
    const status = vi.fn(() => ({ sendFile }));

    handler({ originalUrl: "/not-a-page" }, { status });

    expect(status).toHaveBeenCalledWith(404);
    expect(sendFile).toHaveBeenCalledTimes(1);
  });

  it("returns a plain 404 for missing asset files", () => {
    const handler = fallbackHandler();
    const end = vi.fn();
    const status = vi.fn(() => ({ end }));

    handler({ originalUrl: "/assets/missing.js" }, { status });

    expect(status).toHaveBeenCalledWith(404);
    expect(end).toHaveBeenCalledTimes(1);
  });
});

describe("isSpaRoute", () => {
  it("accepts the routes declared in App.tsx", () => {
    expect(isSpaRoute("/")).toBe(true);
    expect(isSpaRoute("/about")).toBe(true);
    expect(isSpaRoute("/events")).toBe(true);
    expect(isSpaRoute("/events/12")).toBe(true);
    expect(isSpaRoute("/press-releases/9")).toBe(true);
    expect(isSpaRoute("/data-protection")).toBe(true);
  });

  it("rejects unknown paths and asset requests", () => {
    expect(isSpaRoute("/not-a-page")).toBe(false);
    expect(isSpaRoute("/assets/missing.js")).toBe(false);
  });
});
