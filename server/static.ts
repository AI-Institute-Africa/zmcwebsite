import express, { type Express } from "express";
import fs from "fs";
import path from "path";

// Client routes declared in client/src/App.tsx. Everything else falls through
// to the SPA so it can render the 404 page, but with an honest 404 status.
const SPA_ROUTES: RegExp[] = [
  /^\/$/,
  /^\/(?:about|commissioners|secretariat|accreditation|accredited-practitioners|verify-accreditation|registration|registered-media-houses|complaints|appeals|downloads|events|contact|vacancies|tenders|press-releases|magazine|photos|media-hub|fees|data-protection|cybersecurity)\/?$/,
  /^\/(?:events|notices|vacancies|tenders|press-releases)\/[^/]+\/?$/,
];

export function isSpaRoute(pathname: string): boolean {
  return SPA_ROUTES.some((route) => route.test(pathname));
}

export function serveStatic(app: Express) {
  // In production (esbuild bundle), __dirname/require.main are unreliable.
  // Use the known deployment path.
  const distPath = "/home/zmc/app/public";
  if (!fs.existsSync(distPath)) {
    throw new Error(
      `Could not find the build directory: ${distPath}, make sure to build the client first`,
    );
  }

  app.use(express.static(distPath));

  // fall through to index.html if the file doesn't exist
  app.use("*", (req, res) => {
    // Inside a wildcard app.use, req.path is stripped to "/"; keep the real URL.
    const pathname = (req.originalUrl || req.path || "/").split("?")[0];

    // A missing asset should be a plain 404, not the SPA shell.
    if (path.extname(pathname)) {
      res.status(404).end();
      return;
    }

    res.status(isSpaRoute(pathname) ? 200 : 404).sendFile(path.resolve(distPath, "index.html"));
  });
}
