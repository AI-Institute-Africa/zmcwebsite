import { useEffect, useRef, useState } from "react";

const COUNTDOWN_SECONDS = 4;
const SEEN_KEY = "zmc_launch_intro_seen";

export default function LaunchIntro() {
  const [seconds, setSeconds] = useState(() => {
    try {
      return sessionStorage.getItem(SEEN_KEY) ? 0 : COUNTDOWN_SECONDS;
    } catch {
      return COUNTDOWN_SECONDS;
    }
  });
  const timer = useRef<number | null>(null);

  useEffect(() => {
    if (seconds === 0) return;

    // Show the intro once per browser session.
    try {
      sessionStorage.setItem(SEEN_KEY, "1");
    } catch {
      // storage unavailable: keep the intro for this page load
    }

    if (window.matchMedia?.("(prefers-reduced-motion: reduce)").matches) {
      setSeconds(0);
      return;
    }

    timer.current = window.setInterval(() => {
      setSeconds((current) => {
        if (current <= 1) {
          if (timer.current !== null) window.clearInterval(timer.current);
          timer.current = null;
          return 0;
        }
        return current - 1;
      });
    }, 1000);

    return () => {
      if (timer.current !== null) window.clearInterval(timer.current);
    };
  }, []);

  if (seconds === 0) return null;

  const skipIntro = () => {
    if (timer.current !== null) window.clearInterval(timer.current);
    timer.current = null;
    setSeconds(0);
  };

  return (
    <div
      className="fixed inset-0 z-[3000] flex items-center justify-center overflow-hidden text-white"
      style={{ background: "radial-gradient(120% 90% at 50% 0%, #1f6b45 0%, #0d3b25 55%, #071f14 100%)" }}
      role="region"
      aria-label="Website launch intro"
      data-testid="launch-intro"
    >
      <div
        className="absolute inset-x-0 top-0 h-2"
        style={{ background: "linear-gradient(90deg,#8a6a12,#f5d76e,#c9a227,#f5d76e,#8a6a12)" }}
        aria-hidden="true"
      />
      <div
        className="absolute inset-0 opacity-20"
        style={{ backgroundImage: "radial-gradient(#ffffff 0.7px, transparent 0.8px)", backgroundSize: "18px 18px" }}
        aria-hidden="true"
      />

      <div className="relative z-10 flex flex-col items-center px-6 text-center">
        <img src="/zmc_logo.png" alt="" className="mb-5 h-20 w-20 object-contain" />
        <p className="mb-3 text-sm font-semibold uppercase tracking-[0.3em] text-white/85 sm:text-base">
          Zimbabwe Media Commission
        </p>
        <p className="mb-2 text-lg font-medium text-white/90 sm:text-2xl">Launching website in</p>
        <div
          className="text-8xl font-black leading-none tabular-nums sm:text-9xl"
          style={{ color: "#f5d76e" }}
          aria-live="polite"
          aria-atomic="true"
        >
          {seconds}
        </div>
        <button
          type="button"
          onClick={skipIntro}
          className="mt-10 rounded-full border border-white/50 bg-white/10 px-5 py-2 text-sm font-semibold text-white backdrop-blur transition hover:bg-white/20"
        >
          Skip intro
        </button>
      </div>
    </div>
  );
}
