import { useEffect, useRef, useState } from "react";
import { Volume2, VolumeX } from "lucide-react";

const COUNTDOWN_SECONDS = 4;
const VIDEO_PATH = "/01_ZMC_Official_Launch_Opening.mp4";
const SEEN_KEY = "zmc_launch_intro_seen";

export default function LaunchIntro() {
  const [seconds, setSeconds] = useState(() => {
    try {
      return sessionStorage.getItem(SEEN_KEY) ? 0 : COUNTDOWN_SECONDS;
    } catch {
      return COUNTDOWN_SECONDS;
    }
  });
  const [muted, setMuted] = useState(true);
  const timer = useRef<number | null>(null);
  const video = useRef<HTMLVideoElement>(null);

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

  const toggleSound = () => {
    const nextMuted = !muted;
    if (video.current) video.current.muted = nextMuted;
    setMuted(nextMuted);
  };

  const skipIntro = () => {
    if (timer.current !== null) window.clearInterval(timer.current);
    timer.current = null;
    setSeconds(0);
  };

  return (
    <div
      className="fixed inset-0 z-[3000] flex items-center justify-center overflow-hidden bg-black text-white"
      role="region"
      aria-label="Website launch intro"
      data-testid="launch-intro"
    >
      <video
        ref={video}
        className="absolute inset-0 h-full w-full object-cover"
        src={VIDEO_PATH}
        autoPlay
        muted={muted}
        playsInline
        preload="metadata"
        aria-hidden="true"
      />
      <div className="absolute inset-0 bg-black/50" aria-hidden="true" />

      <div className="relative z-10 flex flex-col items-center px-6 text-center">
        <p className="mb-3 text-sm font-semibold uppercase tracking-[0.3em] text-white/85 sm:text-base">
          Zimbabwe Media Commission
        </p>
        <p className="mb-2 text-lg font-medium text-white/90 sm:text-2xl">Launching website in</p>
        <div
          className="text-8xl font-black leading-none tabular-nums sm:text-9xl"
          aria-live="polite"
          aria-atomic="true"
        >
          {seconds}
        </div>
      </div>

      <div className="absolute right-4 top-4 z-10 flex gap-2 sm:right-6 sm:top-6">
        <button
          type="button"
          onClick={toggleSound}
          className="rounded-full border border-white/60 bg-black/35 px-4 py-2 text-sm font-semibold text-white backdrop-blur transition hover:bg-black/60"
          aria-label={muted ? "Unmute launch video" : "Mute launch video"}
        >
          {muted ? <VolumeX className="mr-2 inline h-4 w-4" /> : <Volume2 className="mr-2 inline h-4 w-4" />}
          {muted ? "Sound off" : "Sound on"}
        </button>
        <button
          type="button"
          onClick={skipIntro}
          className="rounded-full border border-white/60 bg-black/35 px-4 py-2 text-sm font-semibold text-white backdrop-blur transition hover:bg-black/60"
        >
          Skip intro
        </button>
      </div>
    </div>
  );
}
