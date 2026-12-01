import { ArrowLeft } from "lucide-react";

interface BackLinkProps {
  label: string;
  onClick: () => void;
  testId?: string;
  className?: string;
}

/** In-content "Back to ..." link used on detail pages, so they all look and behave the same. */
export default function BackLink({ label, onClick, testId, className = "mb-8" }: BackLinkProps) {
  return (
    <button
      type="button"
      onClick={onClick}
      className={`flex items-center gap-2 text-sm font-medium bg-transparent border-none cursor-pointer hover:opacity-80 p-0 ${className}`}
      style={{ color: "var(--primary)" }}
      data-testid={testId}
    >
      <ArrowLeft className="w-4 h-4" aria-hidden="true" /> {label}
    </button>
  );
}
