import PageHero from "../components/PageHero";
import FeeSchedule from "../components/FeeSchedule";

interface FeesPageProps {
  onNavigate: (page: string) => void;
}

export default function FeesPage({ onNavigate }: FeesPageProps) {
  return (
    <div className="animate-fadeIn pt-[140px] md:pt-[180px]">
      <PageHero
        title="Fees & Charges"
        subtitle="A transparent schedule of accreditation fees, application fees and related charges."
        breadcrumbs={[
          { label: "Home", onClick: () => onNavigate("home") },
          { label: "Fees & Charges" },
        ]}
      />
      <div className="py-12 md:py-16 px-4 md:px-8">
        <div className="max-w-[1200px] mx-auto">
          <FeeSchedule />
        </div>
      </div>
    </div>
  );
}
