import { useEffect, useState } from "react";
import { createPortal } from "react-dom";
import { CheckCircle, Loader2, AlertCircle, X } from "lucide-react";
import { portalApi, CONTACT_EMAIL } from "../lib/api";

/**
 * Online version of the First Schedule request form (Request for Access to
 * Information) in the Freedom of Information (General) Regulations, S.I. 229 of 2021.
 * It is addressed to the ZMC Information Officer only: requests to other public
 * entities must be sent to that entity's own Information Officer.
 */

interface InformationRequestDialogProps {
  open: boolean;
  onClose: () => void;
}

const MAX_FILE_SIZE = 10 * 1024 * 1024;
// The FOI request endpoint caps the message body at 10000 characters.
const MAX_MESSAGE_LENGTH = 10000;

export const ACCESS_METHODS: { group: string; options: string[] }[] = [
  {
    group: "(1) If the record is in written or printed form",
    options: [
      "Receive paper copies of the documents",
      "Receive electronic copies of the documents",
      "Examine the documents in government offices",
    ],
  },
  {
    group: "(2) If the record consists of visual images (photographs, slides, video recordings, computer-generated images, sketches, etc.)",
    options: ["View the images", "Copy the images", "Transcription of the images"],
  },
  {
    group: "(3) If the record consists of recorded words or information which can be reproduced in sound",
    options: ["Listen to the soundtrack", "Transcription of soundtrack"],
  },
  {
    group: "(4) If the record is held on computer or in an electronic or machine-readable form",
    options: [
      "Printed copy of record",
      "Printed copy of information derived from the record",
      "Copy in computer readable form (compact disc or flash drive)",
    ],
  },
];

const TITLES = ["Mr", "Mrs", "Miss", "Ms", "Dr"];

const emptyForm = {
  surname: "",
  forenames: "",
  title: "",
  idNumber: "",
  postalAddress: "",
  phone: "",
  fax: "",
  email: "",
  onBehalf: false,
  capacity: "",
  otherSurname: "",
  otherForenames: "",
  otherIdNumber: "",
  details: "",
  disability: "",
  disabilityForm: "",
  accessMethod: "",
  language: "",
  feeExemption: "",
  notifyManner: "",
  signedAt: "",
  signed: false,
};

type FormState = typeof emptyForm;

const ordinal = (n: number) => {
  const s = ["th", "st", "nd", "rd"];
  const v = n % 100;
  return `${n}${s[(v - 20) % 10] || s[v] || s[0]}`;
};

export function buildRequestMessage(form: FormState, today: Date, attachmentName?: string) {
  const day = ordinal(today.getDate());
  const monthYear = today.toLocaleDateString("en-GB", { month: "long", year: "numeric" });
  const lines = [
    "FOI request for access to information (First Schedule, S.I. 229 of 2021) submitted through the ZMC website.",
    "To: The Information Officer, Zimbabwe Media Commission",
    "",
    "1. PARTICULARS OF PERSON REQUESTING ACCESS TO THE RECORD",
    `Surname: ${form.surname.trim()}`,
    `Forename(s): ${form.forenames.trim()}`,
    `Title: ${form.title || "N/A"}`,
    `I.D. No.: ${form.idNumber.trim()}`,
    `Postal Address: ${form.postalAddress.trim()}`,
    `Tel No.: ${form.phone.trim() || "N/A"}`,
    `Fax No.: ${form.fax.trim() || "N/A"}`,
    `Email: ${form.email.trim()}`,
  ];
  if (form.onBehalf) {
    lines.push(
      `Capacity in which request is made on behalf of another person: ${form.capacity.trim()}`,
      `Person on whose behalf request is made: ${form.otherSurname.trim()}, ${form.otherForenames.trim()} (I.D. No. ${form.otherIdNumber.trim()})`,
    );
  } else {
    lines.push("Request made on own behalf.");
  }
  lines.push(
    "",
    "2. INFORMATION REQUESTED",
    "Entity: Zimbabwe Media Commission",
    "Details of information requested:",
    form.details.trim(),
    "",
    "Method of access preferred:",
    form.accessMethod,
  );
  if (form.disability.trim()) {
    lines.push(`Disability: ${form.disability.trim()}`, `Form in which record is required: ${form.disabilityForm.trim() || "N/A"}`);
  }
  lines.push(
    `Preferred language of the record: ${form.language.trim() || "No preference"}`,
    "",
    "3. FEES",
    `Reason for exemption from payment of fees: ${form.feeExemption.trim() || "None claimed"}`,
    "",
    "4. NOTICE OF DECISION REGARDING REQUEST FOR ACCESS",
    `Preferred manner of being informed: ${form.notifyManner.trim() || "In writing (to the email address above)"}`,
    "",
    `Signed electronically at ${form.signedAt.trim()} this ${day} day of ${monthYear} by ${form.forenames.trim()} ${form.surname.trim()}${form.onBehalf ? " on behalf of " + `${form.otherForenames.trim()} ${form.otherSurname.trim()}` : ""}.`,
  );
  if (attachmentName) lines.push(`Attachment: ${attachmentName}`);
  return lines.join("\n");
}

export default function InformationRequestDialog({ open, onClose }: InformationRequestDialogProps) {
  const [form, setForm] = useState<FormState>(emptyForm);
  const [file, setFile] = useState<File | null>(null);
  const [fileError, setFileError] = useState("");
  const [formError, setFormError] = useState("");
  const [reviewing, setReviewing] = useState(false);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [reference, setReference] = useState<string | null>(null);
  const [done, setDone] = useState(false);

  useEffect(() => {
    if (!open) return;
    document.body.style.overflow = "hidden";
    document.documentElement.style.overflow = "hidden";
    return () => {
      document.body.style.overflow = "";
      document.documentElement.style.overflow = "";
    };
  }, [open]);

  const reset = () => {
    setForm(emptyForm);
    setFile(null);
    setFileError("");
    setFormError("");
    setReviewing(false);
    setReference(null);
    setDone(false);
  };

  const close = () => {
    onClose();
    setTimeout(reset, 200);
  };

  const update = (key: keyof FormState) => (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>) =>
    setForm((f) => ({ ...f, [key]: e.target.value }));

  const handleFileChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const selected = e.target.files?.[0];
    if (!selected) {
      setFile(null);
      setFileError("");
      return;
    }
    if (selected.size > MAX_FILE_SIZE) {
      setFileError(`File "${selected.name}" exceeds the 10MB size limit.`);
      e.target.value = "";
      setFile(null);
      return;
    }
    setFileError("");
    setFile(selected);
  };

  const handleReview = (e: React.FormEvent) => {
    e.preventDefault();
    if (fileError) return;
    const required = [form.surname, form.forenames, form.idNumber, form.postalAddress, form.email, form.details, form.signedAt];
    const onBehalfRequired = form.onBehalf ? [form.capacity, form.otherSurname, form.otherForenames, form.otherIdNumber] : [];
    if ([...required, ...onBehalfRequired].some((v) => !v.trim())) {
      setFormError("Please complete all required fields.");
      return;
    }
    if (!form.accessMethod) {
      setFormError("Please choose one method of access.");
      return;
    }
    if (!form.signed) {
      setFormError("Please tick the box to sign the request.");
      return;
    }
    if (buildRequestMessage(form, new Date(), file?.name).length > MAX_MESSAGE_LENGTH) {
      setFormError("Your request is too long to submit online. Please shorten the details and attach the rest as a signed separate sheet.");
      return;
    }
    setFormError("");
    setReviewing(true);
  };

  const confirm = async () => {
    setFormError("");
    setIsSubmitting(true);
    try {
      const payload = new FormData();
      payload.append("full_name", `${form.forenames.trim()} ${form.surname.trim()}`);
      payload.append("email", form.email.trim());
      payload.append("phone", form.phone.trim());
      payload.append("subject", `FOI Request for Access to Information - ${form.forenames.trim()} ${form.surname.trim()}`.slice(0, 255));
      payload.append("message", buildRequestMessage(form, new Date(), file?.name));
      if (file) payload.append("attachment", file);

      const res: any = await portalApi.submitFoiRequest(payload);
      const data = res?.data ?? res;
      setReference(data?.reference ? String(data.reference) : null);
      setDone(true);
    } catch (err: any) {
      setFormError(err?.message || "Failed to submit your request. Please try again.");
    } finally {
      setIsSubmitting(false);
    }
  };

  if (!open) return null;

  const inputStyle = { border: "2px solid var(--neutral-200)", background: "var(--neutral-50)" } as const;
  const labelCls = "block mb-1.5 font-medium text-sm";
  const labelStyle = { color: "var(--neutral-700)" };
  const inputCls = "w-full py-2.5 px-4 rounded-xl text-sm outline-none";
  const sectionCls = "font-bold text-sm mb-3 mt-2";
  const sectionStyle = { color: "var(--neutral-800)" };
  const primaryBtn = { background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" };
  const footerStyle = { borderColor: "var(--neutral-200)", background: "var(--neutral-50)", borderRadius: "0 0 1rem 1rem" };

  return createPortal(
    <>
      <div className="fixed inset-0 z-[2000]" style={{ background: "rgba(0,0,0,0.55)", backdropFilter: "blur(4px)" }} onClick={close} />
      <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="foi-request-title"
        className="fixed top-4 bottom-4 left-0 right-0 mx-auto w-[calc(100%-2rem)] max-w-[680px] bg-white rounded-2xl md:rounded-3xl shadow-2xl flex flex-col z-[2001]"
        data-testid="foi-request-dialog"
      >
        {done ? (
          <div className="p-8 md:p-12 text-center flex-1 flex flex-col items-center justify-center">
            <div className="w-16 h-16 md:w-20 md:h-20 rounded-full mx-auto mb-6 flex items-center justify-center text-white" style={{ background: "linear-gradient(135deg, #22c55e 0%, #16a34a 100%)" }}>
              <CheckCircle className="w-8 h-8 md:w-10 md:h-10" />
            </div>
            <h3 id="foi-request-title" className="mb-4 text-lg md:text-xl" style={{ color: "var(--primary)" }}>Request Submitted!</h3>
            <p className="text-sm md:text-base mb-2" style={{ color: "var(--neutral-600)" }}>
              Your request has been sent to the ZMC Information Officer. Under the Freedom of Information Act you should receive a
              decision within 21 days, excluding weekends and public holidays.
            </p>
            {reference && (
              <p className="text-sm md:text-base mb-6" style={{ color: "var(--neutral-700)" }} data-testid="text-foi-request-reference">
                Your reference number is <strong>{reference}</strong>. Please quote it in any future correspondence.
              </p>
            )}
            <button onClick={close} className="py-2.5 px-6 rounded-xl font-semibold text-white border-none cursor-pointer" style={primaryBtn} data-testid="button-foi-request-done">
              Done
            </button>
          </div>
        ) : (
          <>
            <div className="p-5 md:p-6 rounded-t-2xl md:rounded-t-3xl flex-shrink-0" style={primaryBtn}>
              <div className="flex items-start justify-between gap-3">
                <div>
                  <h3 id="foi-request-title" className="text-white m-0 text-lg md:text-xl">Request for Access to Information</h3>
                  <p className="text-white/80 text-xs md:text-sm m-0 mt-1">
                    To the Information Officer, Zimbabwe Media Commission (First Schedule, S.I. 229 of 2021)
                  </p>
                </div>
                <button
                  type="button"
                  onClick={close}
                  aria-label="Close"
                  title="Close"
                  className="w-9 h-9 rounded-full flex items-center justify-center cursor-pointer border-none flex-shrink-0"
                  style={{ background: "rgba(255,255,255,0.15)", color: "white" }}
                  data-testid="button-close-foi-request"
                >
                  <X className="w-4 h-4" aria-hidden="true" />
                </button>
              </div>
            </div>

            {reviewing ? (
              <div className="flex flex-col flex-1 min-h-0" data-testid="foi-request-review">
                <div className="p-5 md:p-8 overflow-y-auto flex-1">
                  <h3 className="font-bold mb-3" style={{ color: "var(--neutral-800)" }}>Review your request</h3>
                  <dl className="text-sm space-y-3">
                    <div><dt className="font-semibold">Name</dt><dd data-testid="review-foi-name">{form.title ? `${form.title} ` : ""}{form.forenames} {form.surname}</dd></div>
                    <div><dt className="font-semibold">I.D. No.</dt><dd data-testid="review-foi-id">{form.idNumber}</dd></div>
                    <div><dt className="font-semibold">Postal address</dt><dd>{form.postalAddress}</dd></div>
                    <div><dt className="font-semibold">Tel / Fax / Email</dt><dd>{form.phone || "-"} / {form.fax || "-"} / {form.email}</dd></div>
                    {form.onBehalf && (
                      <div>
                        <dt className="font-semibold">On behalf of</dt>
                        <dd data-testid="review-foi-on-behalf">{form.otherForenames} {form.otherSurname} (I.D. No. {form.otherIdNumber}), as {form.capacity}</dd>
                      </div>
                    )}
                    <div><dt className="font-semibold">Details of information requested</dt><dd className="whitespace-pre-wrap" data-testid="review-foi-details">{form.details}</dd></div>
                    <div><dt className="font-semibold">Method of access</dt><dd data-testid="review-foi-access">{form.accessMethod}</dd></div>
                    {form.disability && <div><dt className="font-semibold">Disability / form required</dt><dd>{form.disability} / {form.disabilityForm || "-"}</dd></div>}
                    <div><dt className="font-semibold">Preferred language</dt><dd>{form.language || "No preference"}</dd></div>
                    <div><dt className="font-semibold">Reason for fee exemption</dt><dd>{form.feeExemption || "None claimed"}</dd></div>
                    <div><dt className="font-semibold">How to inform you of the decision</dt><dd>{form.notifyManner || "In writing (to the email address above)"}</dd></div>
                    <div><dt className="font-semibold">Signed at</dt><dd>{form.signedAt}, today</dd></div>
                    <div><dt className="font-semibold">Attachment</dt><dd data-testid="review-foi-file">{file?.name ?? "-"}</dd></div>
                  </dl>
                  {formError && (
                    <div className="mt-4 flex items-center gap-2 text-sm p-3 rounded-xl" style={{ background: "#fef2f2", color: "#b91c1c" }}>
                      <AlertCircle className="w-4 h-4 flex-shrink-0" /> {formError}
                    </div>
                  )}
                </div>
                <div className="flex gap-3 justify-end flex-wrap p-4 md:px-8 md:py-4 border-t flex-shrink-0" style={footerStyle}>
                  <button type="button" onClick={() => setReviewing(false)} disabled={isSubmitting} className="py-2.5 md:py-3 px-5 md:px-6 rounded-xl font-semibold border-none text-sm md:text-base cursor-pointer" style={{ background: "var(--neutral-200)" }} data-testid="button-edit-foi-request">Edit</button>
                  <button type="button" onClick={confirm} disabled={isSubmitting} className="py-2.5 md:py-3 px-5 md:px-6 rounded-xl font-semibold border-none text-white text-sm md:text-base cursor-pointer flex items-center gap-2 disabled:opacity-60" style={primaryBtn} data-testid="button-confirm-foi-request">
                    {isSubmitting ? <Loader2 className="w-4 h-4 animate-spin" /> : null}
                    {isSubmitting ? "Submitting..." : "Confirm & Submit Request"}
                  </button>
                </div>
              </div>
            ) : (
              <form onSubmit={handleReview} className="flex flex-col flex-1 min-h-0" noValidate>
                <div className="p-5 md:p-8 overflow-y-auto flex-1">
                  <h4 className={sectionCls} style={sectionStyle}>1. Particulars of person requesting access to the record</h4>
                  <div className="grid grid-cols-1 sm:grid-cols-[1fr_1fr_120px] gap-4 mb-4">
                    <div>
                      <label className={labelCls} style={labelStyle} htmlFor="foi-surname">Surname *</label>
                      <input id="foi-surname" type="text" maxLength={100} value={form.surname} onChange={update("surname")} className={inputCls} style={inputStyle} data-testid="input-foi-surname" />
                    </div>
                    <div>
                      <label className={labelCls} style={labelStyle} htmlFor="foi-forenames">Forename(s) *</label>
                      <input id="foi-forenames" type="text" maxLength={150} value={form.forenames} onChange={update("forenames")} className={inputCls} style={inputStyle} data-testid="input-foi-forenames" />
                    </div>
                    <div>
                      <label className={labelCls} style={labelStyle} htmlFor="foi-title">Title</label>
                      <select id="foi-title" value={form.title} onChange={update("title")} className={inputCls} style={inputStyle} data-testid="input-foi-title">
                        <option value="">-</option>
                        {TITLES.map((t) => <option key={t} value={t}>{t}</option>)}
                      </select>
                    </div>
                  </div>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <div>
                      <label className={labelCls} style={labelStyle} htmlFor="foi-id">I.D. No. *</label>
                      <input id="foi-id" type="text" maxLength={50} value={form.idNumber} onChange={update("idNumber")} placeholder="e.g. 63-123456A78" className={inputCls} style={inputStyle} data-testid="input-foi-id" />
                    </div>
                    <div>
                      <label className={labelCls} style={labelStyle} htmlFor="foi-email">Email *</label>
                      <input id="foi-email" type="email" maxLength={255} value={form.email} onChange={update("email")} placeholder="you@example.com" className={inputCls} style={inputStyle} data-testid="input-foi-email" />
                    </div>
                  </div>
                  <div className="mb-4">
                    <label className={labelCls} style={labelStyle} htmlFor="foi-address">Postal Address *</label>
                    <input id="foi-address" type="text" maxLength={300} value={form.postalAddress} onChange={update("postalAddress")} className={inputCls} style={inputStyle} data-testid="input-foi-address" />
                  </div>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <div>
                      <label className={labelCls} style={labelStyle} htmlFor="foi-phone">Tel No.</label>
                      <input id="foi-phone" type="tel" maxLength={50} value={form.phone} onChange={update("phone")} placeholder="+263..." className={inputCls} style={inputStyle} data-testid="input-foi-phone" />
                    </div>
                    <div>
                      <label className={labelCls} style={labelStyle} htmlFor="foi-fax">Fax No.</label>
                      <input id="foi-fax" type="tel" maxLength={50} value={form.fax} onChange={update("fax")} className={inputCls} style={inputStyle} data-testid="input-foi-fax" />
                    </div>
                  </div>
                  <label className="flex items-start gap-2 text-sm mb-4" style={labelStyle}>
                    <input type="checkbox" checked={form.onBehalf} onChange={(e) => setForm((f) => ({ ...f, onBehalf: e.target.checked }))} className="mt-1" data-testid="input-foi-on-behalf" />
                    <span>I am making this request on behalf of another person</span>
                  </label>
                  {form.onBehalf && (
                    <div className="mb-4 p-4 rounded-xl" style={{ background: "var(--neutral-50)", border: "1px solid var(--neutral-200)" }}>
                      <div className="mb-4">
                        <label className={labelCls} style={labelStyle} htmlFor="foi-capacity">Capacity in which request is made *</label>
                        <input id="foi-capacity" type="text" maxLength={200} value={form.capacity} onChange={update("capacity")} placeholder="e.g. legal practitioner, parent, guardian" className={inputCls} style={inputStyle} data-testid="input-foi-capacity" />
                      </div>
                      <p className="text-xs font-semibold mb-2" style={labelStyle}>Particulars of person on whose behalf request is made</p>
                      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <input type="text" aria-label="Their surname" maxLength={100} value={form.otherSurname} onChange={update("otherSurname")} placeholder="Surname *" className={inputCls} style={inputStyle} data-testid="input-foi-other-surname" />
                        <input type="text" aria-label="Their forename(s)" maxLength={150} value={form.otherForenames} onChange={update("otherForenames")} placeholder="Forename(s) *" className={inputCls} style={inputStyle} data-testid="input-foi-other-forenames" />
                        <input type="text" aria-label="Their I.D. No." maxLength={50} value={form.otherIdNumber} onChange={update("otherIdNumber")} placeholder="I.D. No. *" className={inputCls} style={inputStyle} data-testid="input-foi-other-id" />
                      </div>
                    </div>
                  )}

                  <h4 className={sectionCls} style={sectionStyle}>2. Information requested</h4>
                  <div className="mb-4">
                    <label className={labelCls} style={labelStyle} htmlFor="foi-details">Details of information requested *</label>
                    <textarea id="foi-details" rows={5} maxLength={2500} value={form.details} onChange={update("details")} className={inputCls} style={inputStyle} data-testid="input-foi-details" />
                    <p className="text-xs mt-1" style={{ color: "var(--neutral-500)" }}>
                      Give full particulars of the record, including the reference number if you know it, so it can be located. If possible
                      state the subject matter, date range and type of record. Be as specific as possible.
                    </p>
                  </div>

                  <fieldset className="mb-4 border-none p-0 m-0 min-w-0">
                    <legend className="block mb-1.5 font-medium text-sm" style={labelStyle}>Method of access preferred (please choose one) *</legend>
                    {ACCESS_METHODS.map((g) => (
                      <div key={g.group} className="mb-3">
                        <p className="text-xs font-semibold mb-1.5" style={{ color: "var(--neutral-600)" }}>{g.group}:</p>
                        <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
                          {g.options.map((opt) => (
                            <label key={opt} className="flex items-start gap-2 text-sm" style={labelStyle}>
                              <input type="radio" name="foi-access-method" value={opt} checked={form.accessMethod === opt} onChange={update("accessMethod")} className="mt-1" />
                              <span>{opt}</span>
                            </label>
                          ))}
                        </div>
                      </div>
                    ))}
                  </fieldset>
                  <p className="text-xs mb-2" style={{ color: "var(--neutral-500)" }}>
                    If a disability prevents you from reading, viewing or listening to the record in the forms above, state your disability
                    and the form in which you need the record.
                  </p>
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <input type="text" aria-label="Disability" maxLength={200} value={form.disability} onChange={update("disability")} placeholder="Disability (if any)" className={inputCls} style={inputStyle} data-testid="input-foi-disability" />
                    <input type="text" aria-label="Form in which record is required" maxLength={200} value={form.disabilityForm} onChange={update("disabilityForm")} placeholder="Form in which record is required" className={inputCls} style={inputStyle} data-testid="input-foi-disability-form" />
                  </div>
                  <div className="mb-4">
                    <label className={labelCls} style={labelStyle} htmlFor="foi-language">In which language would you prefer the record?</label>
                    <input id="foi-language" type="text" maxLength={50} value={form.language} onChange={update("language")} placeholder="e.g. English, Shona, Ndebele" className={inputCls} style={inputStyle} data-testid="input-foi-language" />
                    <p className="text-xs mt-1" style={{ color: "var(--neutral-500)" }}>If the record is not available in your preferred language, access may be granted in the language in which it is available.</p>
                  </div>

                  <h4 className={sectionCls} style={sectionStyle}>3. Fees</h4>
                  <ul className="text-xs list-disc pl-5 mb-3 space-y-1" style={{ color: "var(--neutral-600)" }}>
                    <li>There is no fee for making a request. Fees apply only to reproduction, photocopying, transcription and translation of copies, and none is charged if you inspect the record at our offices.</li>
                    <li>A request for a record other than one containing your own personal information is processed only after any fee has been paid. You will be told the amount before access is granted.</li>
                  </ul>
                  <div className="mb-4">
                    <label className={labelCls} style={labelStyle} htmlFor="foi-fee-exemption">Reason for exemption from payment of fees (if you qualify)</label>
                    <textarea id="foi-fee-exemption" rows={2} maxLength={500} value={form.feeExemption} onChange={update("feeExemption")} className={inputCls} style={inputStyle} data-testid="input-foi-fee-exemption" />
                  </div>

                  <h4 className={sectionCls} style={sectionStyle}>4. Notice of decision regarding request for access</h4>
                  <div className="mb-4">
                    <label className={labelCls} style={labelStyle} htmlFor="foi-notify">How would you prefer to be informed of the decision?</label>
                    <input id="foi-notify" type="text" maxLength={200} value={form.notifyManner} onChange={update("notifyManner")} placeholder="In writing to your email address, unless you state otherwise" className={inputCls} style={inputStyle} data-testid="input-foi-notify" />
                  </div>

                  <div className="mb-4">
                    <label className={labelCls} style={labelStyle} htmlFor="foi-file">Additional sheets or supporting documents (optional)</label>
                    <input id="foi-file" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" onChange={handleFileChange} className="w-full py-2.5 px-4 rounded-xl text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:cursor-pointer" style={inputStyle} data-testid="input-foi-file" />
                    <p className="text-xs mt-1" style={{ color: "var(--neutral-500)" }}>
                      If you are asking for your own personal information, attach a copy of your I.D. so the Information Officer can confirm
                      your identity. Accepted: PDF, DOC, DOCX, JPG, PNG (max 10MB). You may also email documents to {CONTACT_EMAIL}.
                    </p>
                    {fileError && <p className="text-xs mt-1" style={{ color: "#dc2626" }} data-testid="text-foi-file-error">{fileError}</p>}
                  </div>

                  <div className="mb-4">
                    <label className={labelCls} style={labelStyle} htmlFor="foi-signed-at">Signed at (place) *</label>
                    <input id="foi-signed-at" type="text" maxLength={100} value={form.signedAt} onChange={update("signedAt")} placeholder="e.g. Harare" className={inputCls} style={inputStyle} data-testid="input-foi-signed-at" />
                  </div>
                  <label className="flex items-start gap-2 text-sm mb-2" style={labelStyle}>
                    <input type="checkbox" checked={form.signed} onChange={(e) => setForm((f) => ({ ...f, signed: e.target.checked }))} className="mt-1" data-testid="input-foi-signed" />
                    <span>I sign this request as the applicant{form.onBehalf ? " on behalf of the person named above" : ""}, and confirm the particulars given are correct.</span>
                  </label>

                  {formError && (
                    <div className="flex items-center gap-2 text-sm p-3 rounded-xl mt-3" style={{ background: "#fef2f2", color: "#b91c1c" }} data-testid="text-foi-form-error">
                      <AlertCircle className="w-4 h-4 flex-shrink-0" /> {formError}
                    </div>
                  )}
                </div>
                <div className="flex gap-3 justify-end flex-wrap p-4 md:px-8 md:py-4 border-t flex-shrink-0" style={footerStyle}>
                  <button type="button" onClick={close} className="py-2.5 md:py-3 px-5 md:px-6 rounded-xl font-semibold border-none text-sm md:text-base cursor-pointer" style={{ background: "var(--neutral-200)" }} data-testid="button-cancel-foi-request">Cancel</button>
                  <button type="submit" className="py-2.5 md:py-3 px-5 md:px-6 rounded-xl font-semibold border-none text-white text-sm md:text-base cursor-pointer" style={primaryBtn} data-testid="button-review-foi-request">Review &amp; Continue</button>
                </div>
              </form>
            )}
          </>
        )}
      </div>
    </>,
    document.body,
  );
}
