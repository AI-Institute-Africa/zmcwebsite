import { useEffect, useState } from "react";
import { portalApi } from "../lib/api";

interface FeeData {
  currency: string;
  accreditation: { local_new: number; local_renewal: number; foreign_new: number; foreign_renewal: number };
  media_house: {
    application_fee: number;
    renewal_fee: number;
    replacement_fee: number;
    levy_rate_percent: number;
    types: { code: string; label: string; registration_fee: number; annual_levy: number }[];
  };
  foia_appeal_fee: number;
}

const FEE_SCHEDULE_PDF = "/documents/si-65-of-2022-fee-schedule.pdf";

function Money({ value, currency }: { value: number; currency: string }) {
  return <span className="font-semibold">{currency} {Number(value).toFixed(2)}</span>;
}

function FeeTable({ caption, rows }: { caption: string; rows: [string, React.ReactNode][] }) {
  return (
    <div className="rounded-2xl overflow-hidden" style={{ background: "white", border: "1px solid var(--neutral-200)" }}>
      <table className="w-full text-left text-[0.95rem]">
        <caption className="text-left px-5 py-4 font-bold text-[1.05rem]" style={{ color: "var(--neutral-800)" }}>
          {caption}
        </caption>
        <thead className="sr-only">
          <tr><th scope="col">Item</th><th scope="col">Fee</th></tr>
        </thead>
        <tbody>
          {rows.map(([label, value], i) => (
            <tr key={i} style={{ borderTop: "1px solid var(--neutral-200)" }}>
              <th scope="row" className="px-5 py-3 font-normal" style={{ color: "var(--neutral-700)" }}>{label}</th>
              <td className="px-5 py-3 text-right whitespace-nowrap">{value}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

export default function FeeSchedule() {
  const [data, setData] = useState<{ data: FeeData } | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [isError, setIsError] = useState(false);

  useEffect(() => {
    let cancelled = false;
    portalApi
      .getFees()
      .then((res) => { if (!cancelled) setData(res); })
      .catch(() => { if (!cancelled) setIsError(true); })
      .finally(() => { if (!cancelled) setIsLoading(false); });
    return () => { cancelled = true; };
  }, []);

  if (isLoading) {
    return <p role="status" className="text-center py-8" style={{ color: "var(--neutral-600)" }}>Loading fee schedule…</p>;
  }

  if (isError || !data?.data) {
    return (
      <div className="text-center py-8" role="alert">
        <p style={{ color: "var(--neutral-700)" }}>The live fee schedule could not be loaded right now.</p>
        <a href={FEE_SCHEDULE_PDF} className="underline font-semibold" target="_blank" rel="noopener noreferrer">
          View the official fee schedule (SI 65 of 2022, PDF)
        </a>
      </div>
    );
  }

  const f = data.data;
  const c = f.currency;

  return (
    <div data-testid="fee-schedule">
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <FeeTable
          caption="Media practitioner accreditation"
          rows={[
            ["Local practitioner – new application", <Money value={f.accreditation.local_new} currency={c} />],
            ["Local practitioner – renewal", <Money value={f.accreditation.local_renewal} currency={c} />],
            ["Foreign practitioner – new application", <Money value={f.accreditation.foreign_new} currency={c} />],
            ["Foreign practitioner – renewal", <Money value={f.accreditation.foreign_renewal} currency={c} />],
          ]}
        />
        <FeeTable
          caption="Media house application & related charges"
          rows={[
            ["Media house application fee", <Money value={f.media_house.application_fee} currency={c} />],
            ["Registration renewal", <Money value={f.media_house.renewal_fee} currency={c} />],
            ["Certificate replacement", <Money value={f.media_house.replacement_fee} currency={c} />],
            ["Mass media levy (of gross turnover)", <span className="font-semibold">{f.media_house.levy_rate_percent}%</span>],
            ["FOIA appeal fee", <Money value={f.foia_appeal_fee} currency={c} />],
          ]}
        />
      </div>

      <div className="mt-6 rounded-2xl overflow-x-auto" style={{ background: "white", border: "1px solid var(--neutral-200)" }}>
        <table className="w-full text-left text-[0.95rem] min-w-[520px]">
          <caption className="text-left px-5 py-4 font-bold text-[1.05rem]" style={{ color: "var(--neutral-800)" }}>
            Media house registration and annual levy, by category
          </caption>
          <thead>
            <tr style={{ background: "var(--neutral-100)" }}>
              <th scope="col" className="px-5 py-3">Category</th>
              <th scope="col" className="px-5 py-3 text-right">Registration</th>
              <th scope="col" className="px-5 py-3 text-right">Annual levy</th>
            </tr>
          </thead>
          <tbody>
            {f.media_house.types.map((t) => (
              <tr key={t.code} style={{ borderTop: "1px solid var(--neutral-200)" }}>
                <th scope="row" className="px-5 py-3 font-normal">{t.label}</th>
                <td className="px-5 py-3 text-right"><Money value={t.registration_fee} currency={c} /></td>
                <td className="px-5 py-3 text-right"><Money value={t.annual_levy} currency={c} /></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      <p className="mt-4 text-[0.9rem]" style={{ color: "var(--neutral-600)" }}>
        Amounts are in {c}. Fees are set under Statutory Instrument 65 of 2022 and may be revised by the Commission.{" "}
        <a href={FEE_SCHEDULE_PDF} className="underline font-semibold" target="_blank" rel="noopener noreferrer">
          Download the official fee schedule (PDF)
        </a>
        .
      </p>
    </div>
  );
}
