import { useEffect, useState } from "react";

const COUNTDOWN_SECONDS = 3;
const WELCOME_MS = 2000;
const SEEN_KEY = "zmc_launch_intro_seen";

type Phase = "countdown" | "welcome" | "done";

/**
 * Full-screen launch timer: counts 3 - 2 - 1, welcomes visitors, then reveals
 * the website. Shown once per browser session.
 */
export default function LaunchIntro() {
  const [phase, setPhase] = useState<Phase>(() => {
    try {
      return sessionStorage.getItem(SEEN_KEY) ? "done" : "countdown";
    } catch {
      return "countdown";
    }
  });
  const [seconds, setSeconds] = useState(COUNTDOWN_SECONDS);

  // 3 - 2 - 1, then the welcome screen.
  useEffect(() => {
    if (phase !== "countdown") return;
    if (seconds === 0) {
      setPhase("welcome");
      return;
    }
    const tick = window.setTimeout(() => setSeconds((s) => s - 1), 1000);
    return () => window.clearTimeout(tick);
  }, [phase, seconds]);

  // Welcome, then reveal the website.
  useEffect(() => {
    if (phase !== "welcome") return;
    const done = window.setTimeout(() => setPhase("done"), WELCOME_MS);
    return () => window.clearTimeout(done);
  }, [phase]);

  // Show once per session; honour reduced motion.
  useEffect(() => {
    if (phase === "done") return;
    try {
      sessionStorage.setItem(SEEN_KEY, "1");
    } catch {
      // storage unavailable: keep the intro for this page load
    }
    if (window.matchMedia?.("(prefers-reduced-motion: reduce)").matches) {
      setPhase("done");
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  if (phase === "done") return null;

  return (
    <div
      className="fixed inset-0 z-[3000] flex min-h-[100svh] flex-col overflow-hidden text-white"
      style={{ background: "radial-gradient(ellipse at 50% 45%,#1b6b3b 0%,#0b3f22 55%,#062b16 100%)" }}
      role="region"
      aria-label="Website launch intro"
      data-testid="launch-intro"
    >
      <div className="relative flex min-h-[100svh] flex-1 flex-col items-center px-6 py-8 sm:py-10">
        <div className="flex items-center gap-3" aria-label="Zimbabwe Media Commission">
          <img src="/zmc_logo.png" alt="" className="h-12 w-12 object-contain sm:h-14 sm:w-14" />
          <span className="text-sm font-bold tracking-[0.25em] sm:text-base">ZIMBABWE MEDIA COMMISSION</span>
        </div>

        <div className="flex flex-1 flex-col items-center justify-center text-center">
          {phase === "countdown" ? (
            <>
              <div className="text-[min(48vh,56vw)] font-black leading-none tracking-[-0.08em] text-white drop-shadow-[0_8px_32px_rgba(0,0,0,0.28)] tabular-nums" aria-hidden="true" key={seconds}>
                {seconds}
              </div>
              <p className="mt-5 text-sm font-semibold uppercase tracking-[0.45em] text-white/75 sm:text-lg">Seconds</p>
              <span className="sr-only" aria-live="assertive">{seconds}</span>
            </>
          ) : (
            <p className="animate-welcome-glow text-4xl font-black leading-tight sm:text-6xl">
              WELCOME TO
              <br />
              <span className="text-[#f5d76e]">ZMC WEBSITE</span>
            </p>
          )}
        </div>

        <button
          type="button"
          onClick={() => setPhase("done")}
          className="absolute right-5 top-5 rounded-full border border-white/40 bg-white/10 px-4 py-2 text-xs font-semibold text-white backdrop-blur transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
        >
          Skip
        </button>
      </div>
    </div>
  );
}
