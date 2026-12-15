import { useCallback, useEffect, useRef, useState } from "react";
import { ChevronLeft, ChevronRight, X } from "lucide-react";

interface PictureSliderProps {
  pictures: string[];
  alt: string;
  testId?: string;
}

/**
 * Hero picture area of an opened press release. A single picture is shown as before; several pictures
 * become one horizontal slider (swipe, scroll or arrows) with a counter, and a click opens a lightbox.
 */
export default function PictureSlider({ pictures, alt, testId = "press-release-pictures" }: PictureSliderProps) {
  const trackRef = useRef<HTMLDivElement>(null);
  const [index, setIndex] = useState(0);
  const [lightbox, setLightbox] = useState<number | null>(null);
  const count = pictures.length;

  const altFor = (i: number) => (count > 1 ? `${alt} (picture ${i + 1} of ${count})` : alt);

  const goTo = useCallback(
    (next: number) => {
      const target = Math.max(0, Math.min(count - 1, next));
      setIndex(target);
      const track = trackRef.current;
      track?.scrollTo?.({ left: target * track.clientWidth, behavior: "smooth" });
    },
    [count],
  );

  // Keep the counter in step when the visitor swipes or scrolls instead of using the arrows.
  const onScroll = () => {
    const track = trackRef.current;
    if (!track || !track.clientWidth) return;
    const current = Math.round(track.scrollLeft / track.clientWidth);
    setIndex((previous) => (previous === current ? previous : current));
  };

  const onTrackKeyDown = (event: React.KeyboardEvent) => {
    if (event.key === "ArrowRight") { event.preventDefault(); goTo(index + 1); }
    if (event.key === "ArrowLeft") { event.preventDefault(); goTo(index - 1); }
  };

  // Closing the lightbox leaves the slider on the picture that was being viewed.
  const closeLightbox = () => {
    if (lightbox !== null && lightbox !== index) goTo(lightbox);
    setLightbox(null);
  };

  if (count === 0) return null;

  const arrowClass =
    "btn-static touch-manipulation absolute inset-y-0 my-auto z-10 flex items-center justify-center w-10 h-10 md:w-11 md:h-11 rounded-full border-0 cursor-pointer text-white hover:bg-black/80 focus-visible:outline focus-visible:outline-2 focus-visible:outline-white disabled:opacity-0 disabled:pointer-events-none";

  return (
    <div className="relative h-[240px] md:h-[360px] w-full group" style={{ background: "#0f172a" }} data-testid={testId}>
      <div
        ref={trackRef}
        onScroll={onScroll}
        onKeyDown={onTrackKeyDown}
        tabIndex={count > 1 ? 0 : undefined}
        role={count > 1 ? "region" : undefined}
        aria-roledescription={count > 1 ? "carousel" : undefined}
        aria-label={count > 1 ? "Press release pictures" : undefined}
        className="flex h-full w-full overflow-x-auto snap-x snap-mandatory [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
        style={{ scrollBehavior: "smooth" }}
      >
        {pictures.map((src, i) => (
          <button
            key={src}
            type="button"
            onClick={() => setLightbox(i)}
            className="flex-none w-full h-full snap-center p-0 border-0 bg-transparent cursor-zoom-in"
            aria-label={`View picture ${i + 1} of ${count} full size`}
            data-testid={`${testId}-slide-${i}`}
          >
            <img src={src} alt={altFor(i)} loading={i === 0 ? "eager" : "lazy"} draggable={false} className="w-full h-full object-contain" />
          </button>
        ))}
      </div>

      {count > 1 && (
        <>
          <button
            type="button"
            className={`${arrowClass} left-3`}
            style={{ background: "rgba(0,0,0,0.55)" }}
            onClick={() => goTo(index - 1)}
            disabled={index === 0}
            aria-label="Previous picture"
            data-testid="slider-prev"
          >
            <ChevronLeft className="w-6 h-6" />
          </button>
          <button
            type="button"
            className={`${arrowClass} right-3`}
            style={{ background: "rgba(0,0,0,0.55)" }}
            onClick={() => goTo(index + 1)}
            disabled={index === count - 1}
            aria-label="Next picture"
            data-testid="slider-next"
          >
            <ChevronRight className="w-6 h-6" />
          </button>
          <div
            className="absolute bottom-3 right-3 z-10 rounded-full px-3 py-1 text-xs font-semibold text-white"
            style={{ background: "rgba(0,0,0,0.6)" }}
            aria-live="polite"
            data-testid="slider-counter"
          >
            {index + 1} / {count}
          </div>
        </>
      )}

      {lightbox !== null && (
        <PictureLightbox pictures={pictures} index={lightbox} alt={alt} onIndexChange={setLightbox} onClose={closeLightbox} />
      )}
    </div>
  );
}

interface PictureLightboxProps {
  pictures: string[];
  index: number;
  alt: string;
  /** Optional text shown under the picture (e.g. a gallery caption). */
  caption?: string;
  onIndexChange: (index: number) => void;
  onClose: () => void;
}

/** Full-size viewer: Esc closes, arrow keys move, the page behind does not scroll. */
export function PictureLightbox({ pictures, index, alt, caption, onIndexChange, onClose }: PictureLightboxProps) {
  const count = pictures.length;
  const altFor = (i: number) => (count > 1 ? `${alt} (picture ${i + 1} of ${count})` : alt);

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if (event.key === "Escape") onClose();
      if (event.key === "ArrowRight") onIndexChange(Math.min(count - 1, index + 1));
      if (event.key === "ArrowLeft") onIndexChange(Math.max(0, index - 1));
    };
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    window.addEventListener("keydown", onKey);
    return () => {
      window.removeEventListener("keydown", onKey);
      document.body.style.overflow = previousOverflow;
    };
  }, [index, count, onClose, onIndexChange]);

  return (
    <div
      className="fixed inset-0 z-[1000] flex items-center justify-center"
      style={{ background: "rgba(2, 6, 23, 0.94)" }}
      role="dialog"
      aria-modal="true"
      aria-label="Picture viewer"
      onClick={onClose}
      data-testid="picture-lightbox"
    >
      <img
        src={pictures[index]}
        alt={altFor(index)}
        className="max-w-[94vw] max-h-[88vh] object-contain"
        onClick={(event) => event.stopPropagation()}
      />
      <button
        type="button"
        className="btn-static touch-manipulation absolute top-4 right-4 flex items-center justify-center w-11 h-11 rounded-full border-0 cursor-pointer text-white"
        style={{ background: "rgba(255,255,255,0.15)" }}
        onClick={(event) => { event.stopPropagation(); onClose(); }}
        aria-label="Close picture viewer"
        data-testid="lightbox-close"
        autoFocus
      >
        <X className="w-6 h-6" />
      </button>
      {count > 1 && (
        <>
          <button
            type="button"
            className="btn-static touch-manipulation absolute left-3 md:left-6 inset-y-0 my-auto flex items-center justify-center w-12 h-12 rounded-full border-0 cursor-pointer text-white disabled:opacity-0 disabled:pointer-events-none"
            style={{ background: "rgba(255,255,255,0.15)" }}
            onClick={(event) => { event.stopPropagation(); onIndexChange(Math.max(0, index - 1)); }}
            disabled={index === 0}
            aria-label="Previous picture"
            data-testid="lightbox-prev"
          >
            <ChevronLeft className="w-7 h-7" />
          </button>
          <button
            type="button"
            className="btn-static touch-manipulation absolute right-3 md:right-6 inset-y-0 my-auto flex items-center justify-center w-12 h-12 rounded-full border-0 cursor-pointer text-white disabled:opacity-0 disabled:pointer-events-none"
            style={{ background: "rgba(255,255,255,0.15)" }}
            onClick={(event) => { event.stopPropagation(); onIndexChange(Math.min(count - 1, index + 1)); }}
            disabled={index === count - 1}
            aria-label="Next picture"
            data-testid="lightbox-next"
          >
            <ChevronRight className="w-7 h-7" />
          </button>
          <div className="absolute bottom-4 left-1/2 -translate-x-1/2 text-sm font-semibold text-white/90">
            {index + 1} / {count}
          </div>
        </>
      )}
      {caption && (
        <p
          className={`absolute left-1/2 -translate-x-1/2 w-[min(92vw,720px)] text-center text-sm md:text-base text-white/90 m-0 ${count > 1 ? "bottom-12" : "bottom-5"}`}
          data-testid="lightbox-caption"
        >
          {caption}
        </p>
      )}
    </div>

  );
}
