import { lazy, Suspense, useEffect } from "react";
import { Switch, Route, useLocation } from "wouter";
import { QueryClientProvider } from "@tanstack/react-query";
import { queryClient } from "./lib/queryClient";
import { Toaster } from "@/components/ui/toaster";
import { LanguageProvider } from "./i18n/LanguageContext";
import Header from "./components/Header";
import Footer from "./components/Footer";
import Chatbot from "./components/Chatbot";
import SocialSidebar from "./components/SocialSidebar";
import BackButton from "./components/BackButton";
import HomePage from "./pages/HomePage";
import { SubscribeProvider } from "./components/SubscribeDialog";
import NotFound from "./pages/not-found";
import { PageFallback } from "./components/Loading";

// Every page except the landing page is split into its own chunk so the
// first visit only downloads what it needs.
const AboutPage = lazy(() => import("./pages/AboutPage"));
const AccreditationPage = lazy(() => import("./pages/AccreditationPage"));
const AccreditedPractitionersPage = lazy(() => import("./pages/AccreditedPractitionersPage"));
const VerifyAccreditationPage = lazy(() => import("./pages/VerifyAccreditationPage"));
const RegistrationPage = lazy(() => import("./pages/RegistrationPage"));
const RegisteredMediaHousesPage = lazy(() => import("./pages/RegisteredMediaHousesPage"));
const ComplaintsPage = lazy(() => import("./pages/ComplaintsPage"));
const AppealsPage = lazy(() => import("./pages/AppealsPage"));
const DownloadsPage = lazy(() => import("./pages/DownloadsPage"));
const EventsPage = lazy(() => import("./pages/EventsPage"));
const EventDetailPage = lazy(() => import("./pages/EventDetailPage"));
const ContactPage = lazy(() => import("./pages/ContactPage"));
const SecretariatPage = lazy(() => import("./pages/SecretariatPage"));
const CommissionersPage = lazy(() => import("./pages/CommissionersPage"));
const TendersPage = lazy(() => import("./pages/TendersPage"));
const TenderDetailPage = lazy(() => import("./pages/TenderDetailPage"));
const PressReleasesPage = lazy(() => import("./pages/PressReleasesPage"));
const NoticeDetailPage = lazy(() => import("./pages/NoticeDetailPage"));
const MagazinePage = lazy(() => import("./pages/MagazinePage"));
const PhotosPage = lazy(() => import("./pages/PhotosPage"));
const MediaHubPage = lazy(() => import("./pages/MediaHubPage"));
const VacanciesPage = lazy(() => import("./pages/VacanciesPage"));
const VacancyDetailPage = lazy(() => import("./pages/VacancyDetailPage"));
const FeesPage = lazy(() => import("./pages/FeesPage"));
const PolicyPage = lazy(() => import("./pages/PolicyPage"));

function Router() {
  const [, setLocation] = useLocation();

  const handleNavigate = (page: string) => {
    const path = page === "home" ? "/" : `/${page}`;
    setLocation(path);
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  return (
    <Suspense fallback={<PageFallback />}>
      <Switch>
        <Route path="/">
          <HomePage onNavigate={handleNavigate} />
        </Route>
      <Route path="/about">
        <AboutPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/commissioners">
        <CommissionersPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/secretariat">
        <SecretariatPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/accreditation">
        <AccreditationPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/accredited-practitioners">
        <AccreditedPractitionersPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/verify-accreditation">
        <VerifyAccreditationPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/registration">
        <RegistrationPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/registered-media-houses">
        <RegisteredMediaHousesPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/complaints">
        <ComplaintsPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/appeals">
        <AppealsPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/downloads">
        <DownloadsPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/events">
        <EventsPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/events/:id">
        <EventDetailPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/notices/:id">
        <NoticeDetailPage onNavigate={handleNavigate} backTo={{ label: "Press Releases", page: "press-releases" }} />
      </Route>
      <Route path="/contact">
        <ContactPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/vacancies">
        <VacanciesPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/vacancies/:id">
        <VacancyDetailPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/tenders">
        <TendersPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/tenders/:id">
        <TenderDetailPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/press-releases">
        <PressReleasesPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/press-releases/:id">
        <PressReleasesPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/magazine">
        <MagazinePage onNavigate={handleNavigate} />
      </Route>
      <Route path="/photos">
        <PhotosPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/media-hub">
        <MediaHubPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/fees">
        <FeesPage onNavigate={handleNavigate} />
      </Route>
      <Route path="/data-protection">
        <PolicyPage kind="data-protection" onNavigate={handleNavigate} />
      </Route>
      <Route path="/cybersecurity">
        <PolicyPage kind="cybersecurity" onNavigate={handleNavigate} />
      </Route>
      <Route>
        <NotFound />
      </Route>
      </Switch>
    </Suspense>
  );
}

function AppContent() {
  const [location, setLocation] = useLocation();
  
  const currentPage = location === "/" ? "home" : location.slice(1);

  const handleNavigate = (page: string) => {
    const path = page === "home" ? "/" : `/${page}`;
    setLocation(path);
    window.scrollTo({ top: 0, behavior: "smooth" });
  };

  useEffect(() => {
    const handleScrollAnimations = () => {
      const elements = document.querySelectorAll(".scroll-animate");
      elements.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight - 100) {
          el.classList.add("visible");
        }
      });
    };

    window.addEventListener("scroll", handleScrollAnimations);
    handleScrollAnimations();

    return () => window.removeEventListener("scroll", handleScrollAnimations);
  }, [location]);

  return (
    <div className="min-h-screen flex flex-col" style={{ background: "var(--neutral-50)" }}>
      <a href="#main-content" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[2000] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-white focus:text-black focus:shadow-lg">Skip to main content</a>
      <Header currentPage={currentPage} onNavigate={handleNavigate} />
      <main id="main-content" tabIndex={-1} className="flex-1 outline-none">
        <Router />
      </main>
      <Footer onNavigate={handleNavigate} />
      <SocialSidebar />
      <BackButton />
      <Chatbot onNavigate={handleNavigate} />
      <Toaster />
    </div>
  );
}

function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <LanguageProvider>
        <SubscribeProvider>
          <AppContent />
        </SubscribeProvider>
      </LanguageProvider>
    </QueryClientProvider>
  );
}

export default App;
