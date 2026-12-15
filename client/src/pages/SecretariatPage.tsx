import { useEffect, useState } from "react";
import { GraduationCap } from "lucide-react";
import { useLanguage } from "../i18n/LanguageContext";
import PageHero from "../components/PageHero";
import zmcLogo from "@assets/zmc_logo-removebg-preview_1771225841865.png";
import { portalApi, portalPublicUrl } from "../lib/api";
import { LoadingStatus, PersonCardSkeleton, WatermarkImage } from "../components/Loading";


interface SecretariatPageProps {
  onNavigate: (page: string) => void;
}

interface WebsitePerson {
  id: number;
  name: string;
  position?: string | null;
  title?: string | null;
  department?: string | null;
  biography?: string | null;
  image_url?: string | null;
  tier?: number | null;
  section_id?: number | null;
  section_name?: string | null;
  section_order?: number | null;
}

interface PersonGroup {
  key: string;
  name: string;
  people: WebsitePerson[];
}

const groupPeople = (people: WebsitePerson[] | null | undefined, fallbackName: string): PersonGroup[] =>
  (people ?? []).reduce<PersonGroup[]>((groups, person) => {
    const key = person.section_id != null ? `section-${person.section_id}` : "ungrouped";
    let group = groups.find((entry) => entry.key === key);
    if (!group) {
      group = { key, name: person.section_name || fallbackName, people: [] };
      groups.push(group);
    }
    group.people.push(person);
    return groups;
  }, [])
    // Follow the section order the PR team sets in the Portal; ungrouped people go last.
    .map((group, index) => ({ group, index, order: group.people[0]?.section_order ?? Number.MAX_SAFE_INTEGER }))
    .sort((a, b) => a.order - b.order || a.index - b.index)
    .map(({ group }) => group);

export default function SecretariatPage({ onNavigate }: SecretariatPageProps) {
  const { t } = useLanguage();
  const [managedPeople, setManagedPeople] = useState<WebsitePerson[] | null>(null);

  useEffect(() => {
    async function fetchPeople() {
      try {
        const response = await portalApi.getWebsitePeople("secretariat");
        const people = Array.isArray(response?.data) ? response.data : [];
        setManagedPeople(people);
      } catch (error) {
        console.error("Unable to load managed secretariat profiles:", error);
        setManagedPeople([]);
      }
    }
    fetchPeople();
  }, []);

  interface TeamMember {
    title: string;
    department?: string;
    role?: string;
    scope?: string;
  }

  const secretariatTeam = {
    head: {
      title: "Executive Secretary",
      scope: "Chief Executive Officer of the Commission, leading the Secretariat",
    },
    principalDirector: {
      title: "Chief Director",
      scope: "Supports the Secretary in strategic and operational matters",
    },
    managers: [
      {
        title: "Director",
        department: "Media Development and Governance",
      },
      {
        title: "Director",
        department: "Public Information Compliance and Promotion",
      },
      {
        title: "Director",
        department: "Finance and Administration",
      },
      {
        title: "Director",
        department: "Legal and Corporate Affairs",
      },
    ] as TeamMember[],
    staff: [
      { title: "Manager", department: "Procurement" },
      { title: "Manager", department: "Research, Training and Development" },
      { title: "Manager", department: "Human Resources" },
      { title: "Manager", department: "Legal Services" },
      { title: "Manager", department: "Audit" },
      { title: "Registrar", department: "Registration & Accreditation" },
      { title: "Acting Chief Accountant", department: "Finance" },
      { title: "Manager", department: "Public Information Compliance" },
      { title: "Manager", department: "IT" },
      { title: "Manager", department: "Admin" },
      { title: "Manager", department: "Communications and PR" },
    ] as TeamMember[],
  };

  const hasManagedPeople = Boolean(managedPeople?.length);
  const managedGroups = groupPeople(managedPeople, "Secretariat Team");

  const personSubtitle = (person: WebsitePerson) =>
    [person.title || person.position, person.department].filter(Boolean).join(" • ");

  const PersonCard = ({ title, subtitle, scope, image, size = "md", highlight = false }: {
    title: string;
    subtitle?: string;
    scope?: string;
    image?: string | null;
    size?: "lg" | "md" | "sm";
    highlight?: boolean;
  }) => {
    const avatarSize = size === "lg" ? "w-32 h-32 md:w-40 md:h-40" : size === "md" ? "w-24 h-24 md:w-28 md:h-28" : "w-20 h-20 md:w-24 md:h-24";
    const photo = portalPublicUrl(image);

    return (
      <div
        className={`bg-white rounded-2xl text-center transition-all hover:-translate-y-1 ${size === "lg" ? "p-6 md:p-8" : size === "md" ? "p-4 md:p-6" : "p-3 md:p-4"}`}
        style={{
          boxShadow: highlight ? "0 8px 32px rgba(46, 125, 86, 0.15)" : "var(--shadow-sm)",
          border: highlight ? "3px solid var(--primary)" : "1px solid var(--neutral-200)",
        }}
      >
        <div
          className={`${avatarSize} rounded-full mx-auto mb-3 flex items-center justify-center overflow-hidden`}
          style={{ background: "var(--neutral-100)" }}
        >
          {photo ? (
            <WatermarkImage src={photo} alt={title} className="w-full h-full" imgClassName="object-cover object-top" />
          ) : (
            <img src={zmcLogo} alt="Zimbabwe Media Commission logo" className="w-full h-full object-contain p-2" />
          )}
        </div>
        <h4
          className={`mb-1 ${size === "lg" ? "text-lg md:text-xl" : size === "md" ? "text-base md:text-lg" : "text-sm md:text-base"}`}
          style={{ color: "var(--primary-dark)" }}
        >
          {title}
        </h4>
        {subtitle && (
          <p className="text-xs md:text-sm font-semibold mb-1" style={{ color: "var(--primary)" }}>
            {subtitle}
          </p>
        )}
        {scope && (
          <p className="text-xs md:text-sm" style={{ color: "var(--neutral-600)" }}>
            {scope}
          </p>
        )}
      </div>
    );
  };

  return (
    <div className="animate-fadeIn pt-[var(--header-h,140px)] md:pt-[var(--header-h,180px)]">
      <PageHero
        title={t.pages.secretariat.title}
        subtitle={t.pages.secretariat.subtitle}
        breadcrumbs={[{ label: "Home", onClick: () => onNavigate("home") }, { label: "About", onClick: () => onNavigate("about") }, { label: "Secretariat" }]}
      />

      {/* Team Section */}
      <div className="py-12 md:py-16 px-4 md:px-8">
        <div className="max-w-[1200px] mx-auto">
          {/* Introduction */}
          <div className="text-center mb-12 md:mb-16">
            <h2 className="text-xl md:text-2xl mb-4" style={{ color: "var(--primary-dark)" }}>Our Team</h2>
            <p className="max-w-[700px] mx-auto text-sm md:text-base" style={{ color: "var(--neutral-600)" }}>
              The Secretariat is headed by the Secretary who is the Chief Executive Officer. The Secretariat implements
              the policies and decisions of the Commission and manages day-to-day operations.
            </p>
          </div>

          {managedPeople === null ? (
            <div className="flex flex-wrap justify-center gap-4 md:gap-6" aria-busy="true">
              <LoadingStatus label="Loading secretariat team" />
              {[0, 1, 2, 3, 4, 5, 6, 7].map((item) => (
                <PersonCardSkeleton key={item} />
              ))}
            </div>
          ) : hasManagedPeople ? (
            <div className="space-y-10 mb-12">
              {managedGroups.map((group, groupIndex) => (
                <div key={group.key}>
                  <h3 className="text-center text-lg md:text-xl mb-6" style={{ color: "var(--primary-dark)" }}>{group.name}</h3>
                  <div className="flex flex-wrap justify-center gap-4 md:gap-6">
                    {group.people.map((person, index) => (
                      <div key={person.id} className="w-full sm:w-1/2 md:w-1/3 lg:w-1/4 max-w-sm">
                        <PersonCard
                          title={person.name}
                          subtitle={personSubtitle(person)}
                          scope={person.biography || undefined}
                          image={person.image_url}
                          size={groupIndex === 0 && index === 0 ? "lg" : "md"}
                          highlight={groupIndex === 0 && index === 0}
                        />
                      </div>
                    ))}
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <>
              {/* Executive Secretary - Top Level */}
              <div className="flex justify-center mb-8 md:mb-10">
                <div className="max-w-[380px] w-full">
                  <PersonCard
                    title={secretariatTeam.head.title}
                    scope={secretariatTeam.head.scope}
                    size="lg"
                    highlight
                  />
                </div>
              </div>

              {/* Connecting Line */}
              <div className="hidden md:flex justify-center mb-6">
                <div className="w-0.5 h-8" style={{ background: "var(--primary-light)" }} />
              </div>

              {/* Principal Director */}
              <div className="flex justify-center mb-8 md:mb-10">
                <div className="max-w-[340px] w-full">
                  <PersonCard
                    title={secretariatTeam.principalDirector.title}
                    scope={secretariatTeam.principalDirector.scope}
                    size="md"
                    highlight
                  />
                </div>
              </div>

              {/* Connecting Line */}
              <div className="hidden md:flex justify-center mb-6">
                <div className="w-0.5 h-8" style={{ background: "var(--primary-light)" }} />
              </div>

              {/* Directors */}
              <div className="mb-10">
                <h3 className="text-center text-lg md:text-xl mb-6" style={{ color: "var(--primary-dark)" }}>
                  Directors
                </h3>
                <div className="flex flex-wrap justify-center gap-4 md:gap-6 max-w-[1100px] mx-auto">
                  {secretariatTeam.managers.map((person, index) => (
                    <div key={`default-director-${index}`} className="w-full sm:w-1/2 lg:w-1/4 max-w-sm">
                      <PersonCard
                        title={person.title}
                        subtitle={person.department}
                        scope={person.scope}
                        size="md"
                      />
                    </div>
                  ))}
                </div>
              </div>

              {/* Connecting Line */}
              <div className="hidden md:flex justify-center mb-6">
                <div className="w-0.5 h-8" style={{ background: "var(--neutral-300)" }} />
              </div>

              {/* Managers / Staff */}
              <div className="mb-12">
                <h3 className="text-center text-lg md:text-xl mb-6" style={{ color: "var(--primary-dark)" }}>
                  Managers & Senior Staff
                </h3>
                <div className="flex flex-wrap justify-center gap-4">
                  {secretariatTeam.staff.map((person, index) => (
                    <div key={`default-staff-${index}`} className="w-full sm:w-1/2 md:w-1/3 lg:w-1/4 max-w-xs">
                      <PersonCard
                        title={person.title}
                        subtitle={person.department}
                        scope={person.scope}
                        size="sm"
                      />
                    </div>
                  ))}
                </div>
              </div>
            </>
          )}

          {/* Additional Info */}
          <div
            className="p-6 md:p-10 rounded-2xl text-center"
            style={{ background: "var(--primary-lighter)", border: "1px solid var(--primary-light)" }}
          >
            <GraduationCap className="w-10 h-10 md:w-12 md:h-12 mx-auto mb-4" style={{ color: "var(--primary)" }} />
            <h3 className="mb-4 text-lg md:text-xl" style={{ color: "var(--primary-dark)" }}>Our Commitment</h3>
            <p className="max-w-[600px] mx-auto text-sm md:text-base" style={{ color: "var(--neutral-600)" }}>
              The Secretariat is committed to providing efficient and professional services to all stakeholders
              in the media industry. We strive to uphold the principles of transparency, accountability, and
              excellence in all our operations.
            </p>
          </div>

          {/* Organogram CTA */}
          <div className="mt-8 p-6 rounded-2xl text-center" style={{ background: "var(--accent-soft)", border: "1px solid var(--accent)" }}>
            <p className="text-sm md:text-base m-0 mb-3" style={{ color: "var(--neutral-700)" }}>
              Download the full ZMC Organogram below.
            </p>
            <a
              href="/documents/zmc-organogram.pdf"
              download
              className="inline-block py-3 px-6 rounded-xl font-semibold no-underline cursor-pointer text-white transition-all hover:-translate-y-0.5"
              style={{ background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" }}
              data-testid="button-download-organogram"
            >
              {t.pages.commissioners.downloadOrganogram}
            </a>
          </div>
        </div>
      </div>
    </div>
  );
}
