import { useEffect, useRef, useState, type CSSProperties } from "react";
import zmcLogo from "@assets/zmc_logo-removebg-preview_1771225841865.png";

/** Shimmering placeholder block used while data is loading. */
export function Skeleton({ className = "", style }: { className?: string; style?: CSSProperties }) {
  return <div aria-hidden="true" className={`zmc-skeleton ${className}`} style={style} />;
}

/**
 * Image that shows a faint ZMC watermark until the picture has loaded.
 * Keeps the layout stable and gives the user something branded to look at
 * instead of an empty box.
 */
export function WatermarkImage({
  src,
  alt,
  className = "",
  imgClassName = "",
  eager = false,
}: {
  src?: string | null;
  alt: string;
  className?: string;
  imgClassName?: string;
  eager?: boolean;
}) {
  const [loaded, setLoaded] = useState(false);
  const [failed, setFailed] = useState(false);
  const imgRef = useRef<HTMLImageElement>(null);

  useEffect(() => {
    setLoaded(false);
    setFailed(false);
    // A cached image can finish before React attaches onLoad; check its state directly.
    const img = imgRef.current;
    if (img?.complete) {
      if (img.naturalWidth > 0) setLoaded(true);
      else setFailed(true);
    }
  }, [src]);

  return (
    <div className={`relative overflow-hidden ${className}`} style={{ background: "var(--neutral-100)" }}>
      <div
        aria-hidden="true"
        className="absolute inset-0"
        style={{
          backgroundImage: `url(${zmcLogo})`,
          backgroundRepeat: "no-repeat",
          backgroundPosition: "center",
          backgroundSize: "min(45%, 140px)",
          opacity: 0.12,
        }}
      />
      {src && !failed && (
        <img
          ref={imgRef}
          src={src}
          alt={alt}
          loading={eager ? "eager" : "lazy"}
          decoding="async"
          onLoad={() => setLoaded(true)}
          onError={() => setFailed(true)}
          className={`relative w-full h-full transition-opacity duration-500 ${loaded ? "opacity-100" : "opacity-0"} ${imgClassName}`}
        />
      )}
    </div>
  );
}

export function EventCardSkeleton() {
  return (
    <div className="bg-white rounded-[22px] overflow-hidden" style={{ border: "1px solid var(--neutral-100)" }}>
      <Skeleton className="aspect-[16/10] rounded-none" />
      <div className="p-6">
        <Skeleton className="h-6 w-3/4 mb-3" />
        <Skeleton className="h-4 w-full mb-2" />
        <Skeleton className="h-4 w-5/6 mb-5" />
        <div className="flex gap-2 mb-5">
          <Skeleton className="h-7 w-24 rounded-full" />
          <Skeleton className="h-7 w-32 rounded-full" />
        </div>
        <Skeleton className="h-11 w-full" />
      </div>
    </div>
  );
}

export function PersonCardSkeleton({ className = "" }: { className?: string }) {
  return (
    <div className={`bg-white rounded-2xl p-5 text-center ${className}`} style={{ border: "1px solid var(--neutral-200)" }}>
      <Skeleton className="w-24 h-24 mx-auto mb-4" style={{ borderRadius: "9999px" }} />
      <Skeleton className="h-5 w-24 mx-auto mb-3 rounded-full" />
      <Skeleton className="h-5 w-3/4 mx-auto mb-2" />
      <Skeleton className="h-3 w-full" />
    </div>
  );
}

export function DetailSkeleton() {
  return (
    <div className="bg-white rounded-2xl overflow-hidden" style={{ border: "1px solid var(--neutral-100)" }}>
      <Skeleton className="h-[240px] md:h-[420px] rounded-none" />
      <div className="p-6 md:p-10">
        <Skeleton className="h-6 w-24 rounded-full mb-5" />
        <Skeleton className="h-9 w-4/5 mb-3" />
        <Skeleton className="h-9 w-2/5 mb-8" />
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
          {[0, 1, 2, 3].map((item) => (
            <Skeleton key={item} className="h-16" />
          ))}
        </div>
        <Skeleton className="h-5 w-40 mb-4" />
        <Skeleton className="h-4 w-full mb-2" />
        <Skeleton className="h-4 w-full mb-2" />
        <Skeleton className="h-4 w-4/5" />
      </div>
    </div>
  );
}

export function ListRowSkeleton() {
  return (
    <div className="bg-white rounded-xl p-5" style={{ border: "1px solid var(--neutral-100)" }}>
      <div className="flex items-center justify-between gap-4">
        <div className="flex-1 min-w-0">
          <Skeleton className="h-5 w-2/3 mb-2" />
          <Skeleton className="h-3.5 w-1/3" />
        </div>
        <Skeleton className="h-10 w-24 flex-shrink-0" />
      </div>
    </div>
  );
}

export function AlbumSkeleton() {
  return (
    <div className="rounded-2xl overflow-hidden bg-white" style={{ border: "1px solid var(--neutral-100)" }}>
      <Skeleton className="h-48 md:h-56 rounded-none" />
      <div className="p-5">
        <Skeleton className="h-5 w-2/3 mb-2" />
        <Skeleton className="h-3.5 w-1/3" />
      </div>
    </div>
  );
}

/** Screen-reader announcement for a loading region. */
export function LoadingStatus({ label }: { label: string }) {
  return <span role="status" className="sr-only">{label}</span>;
}

/** Generic page-level fallback used while a lazy route chunk loads. */
export function PageFallback() {
  return (
    <div className="pt-[var(--header-h,140px)] md:pt-[var(--header-h,180px)] px-4 md:px-8 pb-16" aria-busy="true">
      <LoadingStatus label="Loading page" />
      <div className="max-w-[1100px] mx-auto">
        <Skeleton className="h-10 w-1/3 mb-4" />
        <Skeleton className="h-4 w-2/3 mb-10" />
        <Skeleton className="h-[320px] w-full" />
      </div>
    </div>
  );
}
