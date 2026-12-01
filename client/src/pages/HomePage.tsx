import Hero from "../components/Hero";
import NewsSlider from "../components/NewsSlider";
import ServicesCards from "../components/ServicesCards";
import FeeSchedule from "../components/FeeSchedule";

interface HomePageProps {
  onNavigate: (page: string) => void;
}

export default function HomePage({ onNavigate }: HomePageProps) {
  return (
    <div className="animate-fadeIn">
      <Hero onNavigate={onNavigate} />
      <NewsSlider />
      <ServicesCards onNavigate={onNavigate} />
      <section aria-labelledby="home-fees-heading" className="py-12 md:py-16 px-4 md:px-8" style={{ background: "var(--neutral-50)" }}>
        <div className="max-w-[1200px] mx-auto">
          <h2 id="home-fees-heading" className="text-center mb-2" style={{ color: "var(--neutral-800)" }}>Fees &amp; Charges</h2>
          <p className="text-center mb-8" style={{ color: "var(--neutral-600)" }}>
            Accreditation fees, application fees and related charges at a glance.
          </p>
          <FeeSchedule />
        </div>
      </section>
    </div>
  );
}
