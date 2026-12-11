import type { ReactNode } from "react";
import {
  ACCESS_METHODS,
  ADDITIONAL_NOTES,
  DETAILS_NOTES,
  DISABILITY_NOTE,
  FEE_NOTES,
  LANGUAGE_NOTE,
  NOTICE_TEXT,
  TITLES,
  signingDateParts,
  type FormState,
} from "../../lib/foiRequestForm";

/**
 * The First Schedule request form (S.I. 229 of 2021, page 1479) laid out as in the gazette.
 * mode="edit" puts inputs inside the printed cells; mode="preview" shows the same page with
 * the answers filled in, so the preview is exactly what will be submitted or printed.
 */

interface RequestFormSheetProps {
  form: FormState;
  mode: "edit" | "preview";
  onChange?: (patch: Partial<FormState>) => void;
  reference?: string;
  today?: Date;
  /** Show the blank form for reading, with no inputs and no answers. */
  blank?: boolean;
}

const SERIF = { fontFamily: '"Times New Roman", Times, Georgia, serif' } as const;
const INK = "#1e3a8a";
const DOTS = "………………………………";

// Grid "table": the container draws the top/left rules, each cell its right/bottom rules.
const gridBox = "grid border-t border-l border-black";
const cellCls = "border-r border-b border-black p-2 min-w-0";
const shaded = "bg-[#e4e4e4]";
const inputCls =
  "w-full bg-[#fffdf3] border border-dashed border-neutral-400 rounded-sm px-1.5 py-1 text-sm outline-none focus:border-solid focus:border-[var(--primary)] disabled:opacity-50 disabled:cursor-not-allowed";

export default function RequestFormSheet({ form, mode, onChange, reference, today = new Date(), blank = false }: RequestFormSheetProps) {
  const editing = mode === "edit" && !blank;
  const isZmc = form.entityTarget === "zmc";
  const set = (patch: Partial<FormState>) => onChange?.(patch);
  const { day, monthYear } = signingDateParts(today);

  // Renders an answer: an input while editing, the filled-in value in "ink" otherwise.
  const answer = (
    key: keyof FormState,
    { testId, type = "text", maxLength = 200, multiline = false, rows = 3, disabled = false, placeholder, ariaLabel }: {
      testId: string; type?: string; maxLength?: number; multiline?: boolean; rows?: number; disabled?: boolean; placeholder?: string; ariaLabel: string;
    },
  ): ReactNode => {
    const value = String(form[key] ?? "");
    if (editing) {
      return multiline ? (
        <textarea aria-label={ariaLabel} rows={rows} maxLength={maxLength} value={value} disabled={disabled} placeholder={placeholder} onChange={(e) => set({ [key]: e.target.value } as Partial<FormState>)} className={`${inputCls} font-sans`} data-testid={`input-foi-${testId}`} />
      ) : (
        <input aria-label={ariaLabel} type={type} maxLength={maxLength} value={value} disabled={disabled} placeholder={placeholder} onChange={(e) => set({ [key]: e.target.value } as Partial<FormState>)} className={`${inputCls} font-sans`} data-testid={`input-foi-${testId}`} />
      );
    }
    return (
      <div className="min-h-[1.4rem] text-sm font-sans whitespace-pre-wrap break-words" style={{ color: INK }} data-testid={blank ? undefined : `sheet-foi-${testId}`}>
        {blank || disabled ? " " : value || " "}
      </div>
    );
  };

  const inline = (key: keyof FormState, testId: string, ariaLabel: string, maxLength = 100) =>
    editing ? (
      <input aria-label={ariaLabel} type="text" maxLength={maxLength} value={String(form[key] ?? "")} onChange={(e) => set({ [key]: e.target.value } as Partial<FormState>)} className={`${inputCls} font-sans inline-block w-auto min-w-[10rem] mx-1`} data-testid={`input-foi-${testId}`} />
    ) : (
      <span className="font-sans mx-1" style={{ color: INK }} data-testid={blank ? undefined : `sheet-foi-${testId}`}>{blank ? DOTS : String(form[key] ?? "") || DOTS}</span>
    );

  const label = (text: string) => <div className="font-bold text-[13px] mb-1">{text}</div>;
  const onBehalfOff = !form.onBehalf;

  return (
    <div className="bg-white text-black mx-auto max-w-[780px] p-4 sm:p-8 shadow-sm border border-neutral-200 text-[13px] leading-snug" style={SERIF} data-testid={`foi-sheet-${blank ? "blank" : mode}`}>
      <div className="text-center mb-4 space-y-0.5">
        <div className="text-[12px] tracking-wide">F<span className="text-[10px]">IRST</span> S<span className="text-[10px]">CHEDULE</span> (<em>Section 8</em>)</div>
        <div>REQUEST FORM</div>
        <div>ZIMBABWE MEDIA COMMISSION</div>
        <div>REQUEST FOR ACCESS TO INFORMATION</div>
      </div>

      {/* 1. Particulars */}
      <h3 className="font-bold text-[13px] mb-2">1. PARTICULARS OF PERSON REQUESTING ACCESS TO THE RECORD</h3>
      <div className={`${gridBox} grid-cols-1 sm:grid-cols-[30%_44%_26%]`}>
        <div className={cellCls}>{label("Surname")}{answer("surname", { testId: "surname", ariaLabel: "Surname", maxLength: 100 })}</div>
        <div className={cellCls}>{label("Forename(s)")}{answer("forenames", { testId: "forenames", ariaLabel: "Forename(s)", maxLength: 150 })}</div>
        <div className={cellCls}>
          {label("Title")}
          {editing ? (
            <select aria-label="Title" value={form.title} onChange={(e) => set({ title: e.target.value })} className={`${inputCls} font-sans`} data-testid="input-foi-title">
              <option value="">*Mr/Mrs/Miss/Ms/Dr</option>
              {TITLES.map((t) => <option key={t} value={t}>{t}</option>)}
            </select>
          ) : (
            <div className="text-sm font-sans" style={{ color: blank || !form.title ? undefined : INK }}>{blank || !form.title ? "*Mr/Mrs/Miss/Ms/Dr" : form.title}</div>
          )}
        </div>
        <div className={cellCls}>{label("I.D. No.")}{answer("idNumber", { testId: "id", ariaLabel: "I.D. No.", maxLength: 50 })}</div>
        <div className={`${cellCls} sm:col-span-2`}>{label("Postal Address")}{answer("postalAddress", { testId: "address", ariaLabel: "Postal Address", maxLength: 300 })}</div>
        <div className={cellCls}>{label("Tel No.")}{answer("phone", { testId: "phone", type: "tel", ariaLabel: "Tel No.", maxLength: 50 })}</div>
        <div className={cellCls}>{label("Fax No.")}{answer("fax", { testId: "fax", type: "tel", ariaLabel: "Fax No.", maxLength: 50 })}</div>
        <div className={cellCls}>{label("Email")}{answer("email", { testId: "email", type: "email", ariaLabel: "Email", maxLength: 255 })}</div>
        <div className={`${cellCls} sm:col-span-3`}>
          {label("Capacity in which request is made, when made on behalf of another person:")}
          {editing && (
            <label className="flex items-center gap-2 text-xs font-sans mb-1.5 text-neutral-600">
              <input type="checkbox" checked={form.onBehalf} onChange={(e) => set({ onBehalf: e.target.checked })} data-testid="input-foi-on-behalf" />
              I am making this request on behalf of another person
            </label>
          )}
          {answer("capacity", { testId: "capacity", ariaLabel: "Capacity in which request is made", disabled: onBehalfOff, placeholder: "e.g. legal practitioner, parent, guardian" })}
        </div>
        <div className={`${cellCls} sm:col-span-3`}>
          <span className="font-bold">Particulars of person on whose behalf request is made</span>{" "}
          (<em>complete <strong>ONLY</strong> if a request for information is made on behalf of another person.</em>)
        </div>
        <div className={cellCls}>{label("Surname")}{answer("otherSurname", { testId: "other-surname", ariaLabel: "Their surname", disabled: onBehalfOff, maxLength: 100 })}</div>
        <div className={cellCls}>{label("Forename(s)")}{answer("otherForenames", { testId: "other-forenames", ariaLabel: "Their forename(s)", disabled: onBehalfOff, maxLength: 150 })}</div>
        <div className={cellCls}>{label("I.D. No.")}{answer("otherIdNumber", { testId: "other-id", ariaLabel: "Their I.D. No.", disabled: onBehalfOff, maxLength: 50 })}</div>
      </div>
      <p className="italic mt-1 mb-5"><strong>*</strong>Delete inapplicable</p>

      {/* 2. Information requested */}
      <h3 className="font-bold text-[13px] mb-2">2. INFORMATION REQUESTED</h3>
      <div className={`${gridBox} grid-cols-1`}>
        <div className={cellCls}>
          <div>To: The Information Officer</div>
          <div className="flex flex-wrap items-center gap-1">
            For:
            {editing && !isZmc ? (
              <input aria-label="Name of the entity where information is requested" type="text" maxLength={200} value={form.entityName} onChange={(e) => set({ entityName: e.target.value })} placeholder="Name of the ministry, department or public body" className={`${inputCls} font-sans flex-1 min-w-[12rem]`} data-testid="input-foi-entity" />
            ) : (
              <span className="font-sans" style={{ color: blank ? undefined : INK }} data-testid={blank ? undefined : "sheet-foi-entity"}>{blank ? "" : form.entityName}</span>
            )}
          </div>
          {(blank || editing) && <div className="font-bold mt-1">[State the name of the Entity where information is requested]</div>}
        </div>
        <div className={cellCls}>
          <div className="font-bold">Details of Information Requested</div>
          <div className="font-bold">Notes:</div>
          <ol className="list-none pl-4 space-y-1">{DETAILS_NOTES.map((n) => <li key={n}>{n}</li>)}</ol>
        </div>
        <div className={`${cellCls} min-h-[9rem]`}>{answer("details", { testId: "details", ariaLabel: "Details of information requested", multiline: true, rows: 7, maxLength: 2500 })}</div>
        <div className={cellCls}>
          <div><strong>METHOD OF ACCESS PREFERRED</strong> (<em>Please choose one</em>)</div>
          <p className="mb-2">{DISABILITY_NOTE}</p>
          <div className="flex flex-wrap items-center mb-1">Disability:{inline("disability", "disability", "Disability", 200)}</div>
          <div className="flex flex-wrap items-center">Form in which record is required:{inline("disabilityForm", "disability-form", "Form in which record is required", 200)}</div>
        </div>
      </div>

      <div role="radiogroup" aria-label="Method of access preferred" className="mb-4">
        {ACCESS_METHODS.map((group) => (
          <div key={group.group} className={`${gridBox} grid-cols-[1fr_44px] sm:grid-cols-[1fr_44px_1fr_44px_1fr_44px] -mt-px`}>
            <div className={`${cellCls} col-span-2 sm:col-span-6 font-bold`}>{group.group}:</div>
            {[0, 1, 2].map((i) => {
              const opt = group.options[i];
              if (!opt) return [<div key={`e${i}`} className={`${cellCls} hidden sm:block`} />, <div key={`t${i}`} className={`${cellCls} hidden sm:block`} />];
              const id = `foi-access-${group.options.indexOf(opt)}-${opt.replace(/\W+/g, "-")}`;
              const chosen = !blank && form.accessMethod === opt;
              return [
                <label key={`o${i}`} htmlFor={editing ? id : undefined} className={`${cellCls} ${editing ? "cursor-pointer" : ""}`}>{opt}</label>,
                <div key={`t${i}`} className={`${cellCls} ${shaded} flex items-center justify-center`}>
                  {editing ? (
                    <input id={id} type="radio" name="foi-access-method" value={opt} checked={form.accessMethod === opt} onChange={() => set({ accessMethod: opt })} className="w-4 h-4 cursor-pointer" />
                  ) : (
                    <span className="font-sans font-bold text-base" style={{ color: INK }} data-testid={chosen ? "sheet-foi-access-chosen" : undefined}>{chosen ? "✗" : ""}</span>
                  )}
                </div>,
              ];
            })}
          </div>
        ))}
      </div>

      <p className="font-bold italic mb-1">{LANGUAGE_NOTE}</p>
      <div className="flex flex-wrap items-center mb-5">In which language would you prefer the record?{inline("language", "language", "Preferred language of the record", 50)}</div>

      {/* 3. Fees */}
      <h3 className="font-bold text-[13px] mb-2">3. FEES</h3>
      <div className={`${gridBox} grid-cols-1 mb-5`}>
        <div className={cellCls}>
          <ol className="list-none pl-4 space-y-1 mb-3">{FEE_NOTES.map((n) => <li key={n}>{n}</li>)}</ol>
          <div className="mb-1">Reason for exemption from payment of fees:</div>
          {answer("feeExemption", { testId: "fee-exemption", ariaLabel: "Reason for exemption from payment of fees", multiline: true, rows: 2, maxLength: 500 })}
        </div>
      </div>

      {/* 4. Notice of decision */}
      <h3 className="font-bold text-[13px] mb-2">4. NOTICE OF DECISION REGARDING REQUEST FOR ACCESS</h3>
      <p className="mb-2 indent-6">{NOTICE_TEXT}</p>
      <p className="mb-1 indent-6">How would you prefer to be informed of the decision regarding your request for access to the record?</p>
      <div className="mb-5">{answer("notifyManner", { testId: "notify", ariaLabel: "How would you prefer to be informed of the decision", placeholder: "In writing to your email address, unless you state otherwise" })}</div>

      <div className="flex flex-wrap items-center gap-y-1 mb-6 justify-center">
        Signed at{inline("signedAt", "signed-at", "Signed at (place)")}this <span className="font-sans mx-1" style={{ color: blank ? undefined : INK }}>{blank ? "…………" : day}</span> day of <span className="font-sans mx-1" style={{ color: blank ? undefined : INK }}>{blank ? "………………" : monthYear}</span>
      </div>
      <div className="flex flex-col items-end mb-5">
        {isZmc && editing ? (
          <label className="flex items-start gap-2 text-xs font-sans max-w-sm text-neutral-700 mb-1">
            <input type="checkbox" checked={form.signed} onChange={(e) => set({ signed: e.target.checked })} className="mt-0.5" data-testid="input-foi-signed" />
            <span>I sign this request electronically as the applicant{form.onBehalf ? " on behalf of the person named above" : ""}, and confirm the particulars given are correct.</span>
          </label>
        ) : isZmc && !blank && form.signed ? (
          <div className="font-sans text-sm mb-1" style={{ color: INK }} data-testid="sheet-foi-signature">Signed electronically by {form.forenames} {form.surname}</div>
        ) : (
          <div className="mb-1">{"............................................................"}{!isZmc && !blank && <span className="block text-xs font-sans text-neutral-500 text-right">Sign by hand on the printed copy</span>}</div>
        )}
        <div className="text-center">Signature of Applicant/<br />Person on whose behalf request is made</div>
      </div>

      <div className={`${gridBox} grid-cols-1 mb-4`}>
        <div className={cellCls}>
          <div className="font-bold mb-1">ADDITIONAL NOTES:</div>
          <ol className="list-none pl-4 space-y-1">{ADDITIONAL_NOTES.map((n) => <li key={n}>{n}</li>)}</ol>
        </div>
      </div>

      <div className={`border border-black ${shaded} p-3 space-y-1.5`} data-testid="foi-office-use">
        <div>FOR OFFICE USE</div>
        <div className="text-right">Reference number: <span className="font-sans" style={{ color: reference ? INK : undefined }} data-testid={reference ? "sheet-foi-reference" : undefined}>{reference || DOTS}</span></div>
        <div>Request received by {DOTS}{DOTS}</div>
        <div className="text-center italic">(State rank, name and surname of information officer)</div>
        <div>on {DOTS}{DOTS} (date)</div>
        <div>at {DOTS}{DOTS} (place).</div>
        <div>Access fee (if any): $ {DOTS}</div>
        <div>Deposit (if any): $ {DOTS}</div>
        <div className="pt-4">{DOTS}{DOTS}</div>
        <div>SIGNATURE OF INFORMATION OFFICER</div>
      </div>
    </div>
  );
}
