// Client routes declared in client/src/App.tsx. Shared by the server (honest
// 404 status for unknown URLs), the crawler (seed pages) and the chatbot
// (decide whether a link can be opened inside the SPA).
export const SPA_ROUTES: RegExp[] = [
  /^\/$/,
  /^\/(?:about|commissioners|secretariat|accreditation|accredited-practitioners|verify-accreditation|registration|registered-media-houses|complaints|appeals|downloads|events|contact|vacancies|tenders|press-releases|magazine|photos|media-hub)\/?$/,
  /^\/(?:events|notices|vacancies|tenders|press-releases)\/[^/]+\/?$/,
];

/** Static (non-detail) pages worth crawling/indexing. */
export const STATIC_PAGES = [
  "/",
  "/about",
  "/commissioners",
  "/secretariat",
  "/accreditation",
  "/accredited-practitioners",
  "/verify-accreditation",
  "/registration",
  "/registered-media-houses",
  "/complaints",
  "/appeals",
  "/downloads",
  "/events",
  "/contact",
  "/vacancies",
  "/tenders",
  "/press-releases",
  "/magazine",
  "/photos",
] as const;

export function isSpaRoute(pathname: string): boolean {
  return SPA_ROUTES.some((route) => route.test(pathname));
}

/** Hosts the chatbot/crawler may read from. Nothing else is ever indexed. */
export const ALLOWED_HOSTS = ["zmc.org.zw", "www.zmc.org.zw", "traininghub.zmc.org.zw"] as const;

export function isAllowedHost(host: string): boolean {
  return (ALLOWED_HOSTS as readonly string[]).includes(host.toLowerCase());
}
