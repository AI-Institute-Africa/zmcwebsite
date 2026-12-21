import PageHero from "../components/PageHero";
import VerifyMediaHouse from "../components/VerifyMediaHouse";

interface VerifyMediaHousePageProps {
  onNavigate: (page: string) => void;
}

export default function VerifyMediaHousePage({ onNavigate }: VerifyMediaHousePageProps) {
  return (
    <div className="animate-fadeIn pt-[var(--header-h,140px)] md:pt-[var(--header-h,180px)]">
      <PageHero
        title="Verify Media House"
        subtitle="Confirm that a media house registration number is valid and view the organisation's details."
        breadcrumbs={[
          { label: "Home", onClick: () => onNavigate("home") },
          { label: "Registration", onClick: () => onNavigate("registration") },
          { label: "Verify Media House" },
        ]}
      />

      <div className="py-12 md:py-16 px-4 md:px-8">
        <div className="max-w-[1000px] mx-auto">
          <VerifyMediaHouse />
        </div>
      </div>
    </div>
  );
}
