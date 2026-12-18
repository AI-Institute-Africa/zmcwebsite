import Hero from "../components/Hero";
import LaunchIntro from "../components/LaunchIntro";
import NewsSlider from "../components/NewsSlider";
import ServicesCards from "../components/ServicesCards";

interface HomePageProps {
  onNavigate: (page: string) => void;
}

export default function HomePage({ onNavigate }: HomePageProps) {
  return (
    <div className="animate-fadeIn">
      <LaunchIntro />
      <Hero onNavigate={onNavigate} />
      <NewsSlider />
      <ServicesCards onNavigate={onNavigate} />
    </div>
  );
}
