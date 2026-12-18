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
      className="zmc-launch fixed inset-0 z-[3000] flex min-h-[100svh] flex-col overflow-hidden text-white"
      role="region"
      aria-label="Website launch intro"
      data-testid="launch-intro"
    >
      <div className="relative flex min-h-[100svh] flex-1 flex-col items-center px-6 py-7 sm:py-10">
        <div className="zmc-launch-brand flex items-center gap-3" aria-label="Zimbabwe Media Commission">
          <img src="/zmc_logo.png" alt="" className="h-11 w-11 object-contain sm:h-14 sm:w-14" />
          <span className="text-xs font-bold tracking-[0.2em] sm:text-sm sm:tracking-[0.25em]">ZIMBABWE MEDIA COMMISSION</span>
        </div>

        <div className="flex flex-1 flex-col items-center justify-center text-center">
          {phase === "countdown" ? (
            <>
              <div className="zmc-count-wrap" key={seconds} aria-hidden="true">
                <div className="zmc-count-ring" />
                <div className="zmc-count-number tabular-nums">{seconds}</div>
              </div>
              <p className="zmc-count-label">SECONDS</p>
              <div className="zmc-count-progress" aria-hidden="true">
                {[3, 2, 1].map((tick) => <span key={tick} className={seconds <= tick ? "is-lit" : ""} />)}
              </div>
              <span className="sr-only" aria-live="polite">{seconds} seconds left</span>
            </>
          ) : (
            <div className="zmc-launch-welcome" role="status">
              <span className="zmc-welcome-kicker">THE WAIT IS OVER</span>
              <p className="zmc-welcome-title">WELCOME TO<br /><span>ZMC WEBSITE</span></p>
              <div className="zmc-welcome-rule"><i /><i /><i /></div>
            </div>
          )}
        </div>

        <button
          type="button"
          onClick={() => setPhase("done")}
          className="absolute right-5 top-5 rounded-full border border-white/40 bg-white/10 px-4 py-2 text-xs font-semibold text-white backdrop-blur transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
        >
          Skip
        </button>
        <div className="zmc-launch-foot" aria-hidden="true">PROMOTING MEDIA FREEDOM IN ZIMBABWE</div>
      </div>
    </div>
  );
}
