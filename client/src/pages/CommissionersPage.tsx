import { useEffect, useState } from "react";
import { Scale, User, GraduationCap } from "lucide-react";
import { useLanguage } from "../i18n/LanguageContext";
import PageHero from "../components/PageHero";
import { portalApi, portalPublicUrl } from "../lib/api";
import { LoadingStatus, PersonCardSkeleton, WatermarkImage } from "../components/Loading";

interface CommissionersPageProps {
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

export default function CommissionersPage({ onNavigate }: CommissionersPageProps) {
  const { t } = useLanguage();
  const [managedPeople, setManagedPeople] = useState<WebsitePerson[] | null>(null);

  useEffect(() => {
    async function fetchPeople() {
      try {
        const response = await portalApi.getWebsitePeople("commissioners");
        const people = Array.isArray(response?.data) ? response.data : [];
        setManagedPeople(people);
      } catch (error) {
        console.error("Unable to load managed commissioner profiles:", error);
        setManagedPeople([]);
      }
    }
    fetchPeople();
  }, []);

  interface Commissioner {
    title: string;
    name?: string;
    scope?: string;
  }

  const board = {
    chair: {
      title: "Chairperson",
      scope: "Leads the Board of Commissioners and chairs all meetings of the Commission",
    } as Commissioner,
    deputyChair: {
      title: "Deputy Chairperson",
      scope: "Supports the Chairperson and acts in their place when required",
    } as Commissioner,
    commissioners: [
      { title: "Commissioner" },
      { title: "Commissioner" },
      { title: "Commissioner" },
      { title: "Commissioner" },
      { title: "Commissioner" },
      { title: "Commissioner" },
      { title: "Commissioner" },
    ] as Commissioner[],
  };

  const PersonCard = ({ title, name, scope, image, size = "md", highlight = false }: {
    title: string;
    name?: string;
    scope?: string;
    image?: string | null;
    size?: "lg" | "md" | "sm";
    highlight?: boolean;
  }) => {
    const avatarSize = size === "lg" ? "w-32 h-32 md:w-40 md:h-40" : size === "md" ? "w-24 h-24 md:w-28 md:h-28" : "w-20 h-20 md:w-24 md:h-24";
    const iconSize = size === "lg" ? "w-12 h-12 md:w-14 md:h-14" : size === "md" ? "w-8 h-8 md:w-10 md:h-10" : "w-6 h-6 md:w-7 md:h-7";

    return (
      <div
        className={`bg-white rounded-2xl text-center transition-all hover:-translate-y-1 h-full min-h-[220px] ${size === "lg" ? "p-6 md:p-8 min-h-[360px]" : size === "md" ? "p-5 md:p-7 min-h-[290px]" : "p-5 md:p-6 min-h-[250px]"}`}
        style={{
          boxShadow: highlight ? "0 8px 32px rgba(46, 125, 86, 0.15)" : "var(--shadow-sm)",
          border: highlight ? "3px solid var(--primary)" : "1px solid var(--neutral-200)",
        }}
        data-testid={`card-commissioner-${title.toLowerCase().replace(/\s+/g, "-")}`}
      >
        <div
          className={`${avatarSize} rounded-full mx-auto mb-3 flex items-center justify-center overflow-hidden relative`}
          style={{
            background: highlight
              ? "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)"
              : "var(--neutral-100)",
          }}
        >
          {image ? (
            <WatermarkImage src={portalPublicUrl(image)} alt={name || title} className="w-full h-full" imgClassName="object-cover object-top" />
          ) : (
            <User className={`${iconSize} ${highlight ? "text-white" : ""}`} style={highlight ? {} : { color: "var(--neutral-400)" }} />
          )}
        </div>
        <p className="inline-flex items-center justify-center rounded-full px-3 py-1 mb-2 text-[11px] md:text-xs font-bold uppercase tracking-wide" style={{ color: "var(--primary-dark)", background: "var(--primary-lighter)" }}>
          {title}
        </p>
        {name && (
          <h4 className={`${size === "lg" ? "text-lg md:text-xl" : size === "md" ? "text-base md:text-lg" : "text-base md:text-lg"} font-semibold leading-snug break-words`} style={{ color: "var(--primary)" }}>
            {name}
          </h4>
        )}
        {scope && (
          <p className="text-xs md:text-sm" style={{ color: "var(--neutral-600)" }}>
            {scope}
          </p>
        )}
      </div>
    );
  };

  const hasManagedPeople = Boolean(managedPeople?.length);
  const managedGroups = groupPeople(managedPeople, "Commissioners");

  return (
    <div className="animate-fadeIn pt-[var(--header-h,140px)] md:pt-[var(--header-h,180px)]">
      <PageHero
        title={t.pages.commissioners.title}
        subtitle={t.pages.commissioners.subtitle}
        breadcrumbs={[{ label: "Home", onClick: () => onNavigate("home") }, { label: "About", onClick: () => onNavigate("about") }, { label: "Board of Commissioners" }]}
      />

      {/* Constitutional Mandate */}
      <div className="py-12 md:py-16 px-4 md:px-8">
        <div className="max-w-[1200px] mx-auto">
          <div
            className="text-center mb-12 md:mb-16 p-6 md:p-10 rounded-2xl"
            style={{ background: "var(--primary-lighter)", border: "1px solid var(--primary-light)" }}
          >
            <Scale className="w-10 h-10 md:w-12 md:h-12 mx-auto mb-4" style={{ color: "var(--primary)" }} />
            <h2 className="mb-4 text-xl md:text-2xl" style={{ color: "var(--primary-dark)" }}>Constitutional Mandate</h2>
            <p className="max-w-[800px] mx-auto text-sm md:text-base" style={{ color: "var(--neutral-600)" }}>
              The Zimbabwe Media Commission is established under Section 249 of the Constitution of Zimbabwe.
              The Board of Commissioners is appointed by the President after consultation with the Committee
              on Standing Rules and Orders. Commissioners serve to promote and protect freedom of expression
              and media freedom in Zimbabwe.
            </p>
          </div>

          {/* Board Structure */}
          <div className="text-center mb-12 md:mb-16">
            <h2 className="text-xl md:text-2xl mb-4" style={{ color: "var(--primary-dark)" }}>Board of Commissioners</h2>
            <p className="max-w-[700px] mx-auto text-sm md:text-base" style={{ color: "var(--neutral-600)" }}>
              The Commission consists of a Chairperson, Deputy Chairperson, and seven other Commissioners
              appointed in accordance with Section 237 of the Constitution.
            </p>
          </div>

          {managedPeople === null && (
            <div className="flex flex-wrap justify-center gap-5 md:gap-6 max-w-[1200px] mx-auto mb-12" aria-busy="true">
              <LoadingStatus label="Loading commissioners" />
              {[0, 1, 2, 3, 4, 5, 6, 7].map((item) => (
                <PersonCardSkeleton key={item} />
              ))}
            </div>
          )}

          {hasManagedPeople && (
            <div className="space-y-10 mb-12">
              {managedGroups.map((group) => (
                <div key={group.key}>
                  <h3 className="text-center text-lg md:text-xl mb-6" style={{ color: "var(--primary-dark)" }}>{group.name}</h3>
                  <div className="flex flex-wrap justify-center gap-5 md:gap-6 max-w-[1200px] mx-auto">
                    {group.people.map((person) => {
                      const role = person.title || person.position || "Commissioner";
                      const isChair = /^chairperson$/i.test(role);
                      return (
                        <div key={person.id} className="w-full sm:w-1/2 lg:w-1/3 xl:w-1/4 max-w-sm">
                          <PersonCard
                            title={role}
                            name={person.name}
                            scope={person.biography || undefined}
                            image={person.image_url}
                            size="md"
                            highlight={isChair}
                          />
                        </div>
                      );
                    })}
                  </div>
                </div>
              ))}
            </div>
          )}

          {/* Chairperson - Top Level (static fallback) */}
          {!hasManagedPeople && managedPeople !== null && (
            <div className="flex justify-center mb-8 md:mb-10">
              <div className="max-w-[380px] w-full">
                <PersonCard title={board.chair.title} scope={board.chair.scope} size="lg" highlight />
              </div>
            </div>
          )}

          {/* Connecting Line */}
          {!hasManagedPeople && managedPeople !== null && (
            <div className="hidden md:flex justify-center mb-6">
              <div className="w-0.5 h-8" style={{ background: "var(--primary-light)" }} />
            </div>
          )}

          {/* Deputy Chairperson */}
          {!hasManagedPeople && managedPeople !== null && (
            <div className="flex justify-center mb-8 md:mb-10">
              <div className="max-w-[340px] w-full">
                <PersonCard title={board.deputyChair.title} scope={board.deputyChair.scope} size="md" highlight />
              </div>
            </div>
          )}

          {/* Connecting Line */}
          {!hasManagedPeople && managedPeople !== null && (
            <div className="hidden md:flex justify-center mb-6">
              <div className="w-0.5 h-8" style={{ background: "var(--neutral-300)" }} />
            </div>
          )}

          {/* Commissioners */}
          {!hasManagedPeople && managedPeople !== null && (
            <div className="mb-12">
              <h3 className="text-center text-lg md:text-xl mb-6" style={{ color: "var(--primary-dark)" }}>
                Commissioners
              </h3>
              <div className="flex flex-wrap justify-center gap-5 md:gap-6 max-w-[1200px] mx-auto">
                {board.commissioners.map((person, index) => (
                  <div key={index} className="w-full sm:w-1/2 lg:w-1/3 xl:w-1/4 max-w-sm">
                    <PersonCard title={person.title} name={person.name} size="md" />
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* Commitment */}
          <div
            className="p-6 md:p-10 rounded-2xl text-center"
            style={{ background: "var(--primary-lighter)", border: "1px solid var(--primary-light)" }}
          >
            <GraduationCap className="w-10 h-10 md:w-12 md:h-12 mx-auto mb-4" style={{ color: "var(--primary)" }} />
            <h3 className="mb-4 text-lg md:text-xl" style={{ color: "var(--primary-dark)" }}>Our Commitment</h3>
            <p className="max-w-[600px] mx-auto text-sm md:text-base" style={{ color: "var(--neutral-600)" }}>
              The Board of Commissioners is committed to upholding the principles of media freedom, transparency
              and accountability set out in the Constitution, and to serving the people of Zimbabwe with
              integrity and impartiality.
            </p>
          </div>

        </div>
      </div>
    </div>
  );
}
