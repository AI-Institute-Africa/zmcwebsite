import { useEffect, useState } from "react";
import { createPortal } from "react-dom";
import { CheckCircle, Loader2, AlertCircle, X, Download, Printer, Pencil, Send, Eye } from "lucide-react";
import { portalApi, CONTACT_EMAIL } from "../lib/api";
import { buildRequestMessage, formForTarget, validateRequest, type FormState, type RequestTarget } from "../lib/foiRequestForm";
import { downloadRequestFormPdf, printRequestFormPdf } from "../lib/foiRequestPdf";
import RequestFormSheet from "./foi/RequestFormSheet";

/**
 * Digital version of the First Schedule request form (Request for Access to Information),
 * Freedom of Information (General) Regulations, S.I. 229 of 2021, laid out as in the gazette.
 * Flow: read → fill → preview (edit or submit) → done.
 *  - target "zmc": submitted to the ZMC Information Officer through the portal.
 *  - target "other": nothing is sent; the applicant downloads or prints the filled form,
 *    signs it and sends it to that entity's Information Officer.
 */

interface InformationRequestDialogProps {
  /** Which kind of request to open, or null when the dialog is closed. */
  target: RequestTarget | null;
  onClose: () => void;
}

type Step = "read" | "fill" | "preview" | "done";

const MAX_FILE_SIZE = 10 * 1024 * 1024;

export default function InformationRequestDialog({ target, onClose }: InformationRequestDialogProps) {
  const [form, setForm] = useState<FormState>(() => formForTarget(target ?? "zmc"));
  const [step, setStep] = useState<Step>("read");
  const [file, setFile] = useState<File | null>(null);
  const [fileError, setFileError] = useState("");
  const [formError, setFormError] = useState("");
  const [busy, setBusy] = useState<null | "submit" | "download" | "print">(null);
  const [reference, setReference] = useState<string | undefined>(undefined);

  // Start fresh whenever the dialog is opened for a target.
  useEffect(() => {
    if (!target) return;
    setForm(formForTarget(target));
    setStep("read");
    setFile(null);
    setFileError("");
    setFormError("");
    setBusy(null);
    setReference(undefined);
  }, [target]);

  useEffect(() => {
    if (!target) return;
    document.body.style.overflow = "hidden";
    document.documentElement.style.overflow = "hidden";
    return () => {
      document.body.style.overflow = "";
      document.documentElement.style.overflow = "";
    };
  }, [target]);

  if (!target) return null;
  const isZmc = target === "zmc";

  const update = (patch: Partial<FormState>) => setForm((f) => ({ ...f, ...patch }));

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

  const goToPreview = (e: React.FormEvent) => {
    e.preventDefault();
    if (fileError) return;
    const error = validateRequest(form, new Date(), file?.name);
    if (error) {
      setFormError(error);
      return;
    }
    setFormError("");
    setStep("preview");
  };

  const submitToZmc = async () => {
    setFormError("");
    setBusy("submit");
    try {
      const name = `${form.forenames.trim()} ${form.surname.trim()}`;
      const payload = new FormData();
      payload.append("full_name", name);
      payload.append("email", form.email.trim());
      payload.append("phone", form.phone.trim());
      payload.append("subject", `FOI Request for Access to Information - ${name}`.slice(0, 255));
      payload.append("message", buildRequestMessage(form, new Date(), file?.name));
      if (file) payload.append("attachment", file);

      const res: any = await portalApi.submitFoiRequest(payload);
      const data = res?.data ?? res;
      setReference(data?.reference ? String(data.reference) : undefined);
      setStep("done");
    } catch (err: any) {
      setFormError(err?.message || "Failed to submit your request. Please try again.");
    } finally {
      setBusy(null);
    }
  };

  const pdf = async (kind: "download" | "print") => {
    setFormError("");
    setBusy(kind);
    try {
      if (kind === "download") await downloadRequestFormPdf(form, { reference });
      else await printRequestFormPdf(form, { reference });
      if (!isZmc) setStep("done");
    } catch {
      setFormError("The PDF could not be created. Please try again, or download the blank form and fill it in by hand.");
    } finally {
      setBusy(null);
    }
  };

  const primaryBtn = { background: "linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)" };
  const btn = "py-2.5 md:py-3 px-5 md:px-6 rounded-xl font-semibold border-none text-sm md:text-base cursor-pointer flex items-center gap-2 disabled:opacity-60";
  const footerStyle = { borderColor: "var(--neutral-200)", background: "var(--neutral-50)", borderRadius: "0 0 1rem 1rem" };
  const stepLabels: Record<Exclude<Step, "done">, string> = { read: "1. Read the form", fill: "2. Fill it in", preview: "3. Preview & submit" };

  const errorBox = formError && (
    <div className="mt-4 flex items-center gap-2 text-sm p-3 rounded-xl" style={{ background: "#fef2f2", color: "#b91c1c" }} data-testid="text-foi-form-error">
      <AlertCircle className="w-4 h-4 flex-shrink-0" /> {formError}
    </div>
  );

  const close = () => onClose();

  return createPortal(
    <>
      <div className="fixed inset-0 z-[2000]" style={{ background: "rgba(0,0,0,0.55)", backdropFilter: "blur(4px)" }} onClick={close} />
      <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="foi-request-title"
        className="fixed top-4 bottom-4 left-0 right-0 mx-auto w-[calc(100%-1rem)] sm:w-[calc(100%-2rem)] max-w-[860px] bg-white rounded-2xl md:rounded-3xl shadow-2xl flex flex-col z-[2001]"
        data-testid="foi-request-dialog"
      >
        <div className="p-5 md:p-6 rounded-t-2xl md:rounded-t-3xl flex-shrink-0" style={primaryBtn}>
          <div className="flex items-start justify-between gap-3">
            <div>
              <h3 id="foi-request-title" className="text-white m-0 text-lg md:text-xl">Request for Access to Information</h3>
              <p className="text-white/80 text-xs md:text-sm m-0 mt-1">
                {isZmc ? "To the Information Officer, Zimbabwe Media Commission" : "To the Information Officer of another public entity"} · First Schedule, S.I. 229 of 2021
              </p>
            </div>
            <button type="button" onClick={close} aria-label="Close" title="Close" className="w-9 h-9 rounded-full flex items-center justify-center cursor-pointer border-none flex-shrink-0" style={{ background: "rgba(255,255,255,0.15)", color: "white" }} data-testid="button-close-foi-request">
              <X className="w-4 h-4" aria-hidden="true" />
            </button>
          </div>
          {step !== "done" && (
            <ol className="flex flex-wrap gap-2 mt-3 m-0 p-0 list-none text-xs" aria-label="Progress">
              {(Object.keys(stepLabels) as Exclude<Step, "done">[]).map((s) => (
                <li key={s} className="px-2.5 py-1 rounded-full" style={{ background: s === step ? "white" : "rgba(255,255,255,0.15)", color: s === step ? "var(--primary)" : "white", fontWeight: s === step ? 700 : 500 }} aria-current={s === step ? "step" : undefined}>
                  {stepLabels[s]}
                </li>
              ))}
            </ol>
          )}
        </div>

        {step === "read" && (
          <div className="flex flex-col flex-1 min-h-0" data-testid="foi-step-read">
            <div className="p-4 md:p-8 overflow-y-auto flex-1" style={{ background: "var(--neutral-50)" }}>
              <div className="mb-5 text-sm space-y-2" style={{ color: "var(--neutral-700)" }}>
                <p className="m-0">
                  This is the official <strong>Request for Access to Information</strong> form (First Schedule, Freedom of Information (General)
                  Regulations, S.I. 229 of 2021). Read it below, then fill it in on screen. You will see a preview before anything is sent or downloaded.
                </p>
                <ul className="list-disc pl-5 m-0 space-y-1">
                  <li>There is no fee for making a request. Fees apply only to copies, transcription or translation.</li>
                  <li>The entity must respond within 21 days, excluding weekends and public holidays.</li>
                  {isZmc ? (
                    <li>Your request goes straight to the ZMC Information Officer. You will get a reference number and an acknowledgement by email.</li>
                  ) : (
                    <li><strong>Nothing is sent to ZMC.</strong> When you finish, download or print the filled form, sign it, and send it to the Information Officer of the entity that holds the information.</li>
                  )}
                </ul>
              </div>
              <RequestFormSheet form={form} mode="preview" blank />
            </div>
            <div className="flex gap-3 justify-end flex-wrap p-4 md:px-8 md:py-4 border-t flex-shrink-0" style={footerStyle}>
              <button type="button" onClick={close} className={btn} style={{ background: "var(--neutral-200)" }} data-testid="button-cancel-foi-request">Cancel</button>
              <button type="button" onClick={() => setStep("fill")} className={`${btn} text-white`} style={primaryBtn} data-testid="button-start-foi-request">
                <Pencil className="w-4 h-4" /> Start Filling In
              </button>
            </div>
          </div>
        )}

        {step === "fill" && (
          <form onSubmit={goToPreview} className="flex flex-col flex-1 min-h-0" noValidate data-testid="foi-step-fill">
            <div className="p-4 md:p-8 overflow-y-auto flex-1" style={{ background: "var(--neutral-50)" }}>
              <p className="text-xs mb-3 mt-0" style={{ color: "var(--neutral-500)" }}>
                Type your answers into the boxes. Required: surname, forename(s), I.D. No., postal address, email, {isZmc ? "" : "the entity, "}details of the information, one method of access, and the place signed{isZmc ? ", plus the signature box" : ""}.
              </p>
              <RequestFormSheet form={form} mode="edit" onChange={update} />
              {isZmc && (
                <div className="max-w-[780px] mx-auto mt-4">
                  <label className="block mb-1.5 font-medium text-sm" style={{ color: "var(--neutral-700)" }} htmlFor="foi-file">Additional signed sheets or supporting documents (optional)</label>
                  <input id="foi-file" type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" onChange={handleFileChange} className="w-full py-2.5 px-4 rounded-xl text-sm bg-white file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:cursor-pointer" style={{ border: "2px solid var(--neutral-200)" }} data-testid="input-foi-file" />
                  <p className="text-xs mt-1" style={{ color: "var(--neutral-500)" }}>
                    If you are asking for your own personal information, attach a copy of your I.D. so the Information Officer can confirm your identity.
                    Accepted: PDF, DOC, DOCX, JPG, PNG (max 10MB). You may also email documents to {CONTACT_EMAIL}.
                  </p>
                  {fileError && <p className="text-xs mt-1" style={{ color: "#dc2626" }} data-testid="text-foi-file-error">{fileError}</p>}
                </div>
              )}
              <div className="max-w-[780px] mx-auto">{errorBox}</div>
            </div>
            <div className="flex gap-3 justify-end flex-wrap p-4 md:px-8 md:py-4 border-t flex-shrink-0" style={footerStyle}>
              <button type="button" onClick={() => setStep("read")} className={`${btn} mr-auto`} style={{ background: "var(--neutral-200)" }} data-testid="button-back-to-read">Back</button>
              <button type="submit" className={`${btn} text-white`} style={primaryBtn} data-testid="button-preview-foi-request">
                <Eye className="w-4 h-4" /> Preview
              </button>
            </div>
          </form>
        )}

        {step === "preview" && (
          <div className="flex flex-col flex-1 min-h-0" data-testid="foi-step-preview">
            <div className="p-4 md:p-8 overflow-y-auto flex-1" style={{ background: "var(--neutral-50)" }}>
              <p className="text-sm mt-0 mb-3" style={{ color: "var(--neutral-700)" }}>
                Check your form. This is exactly what will be {isZmc ? "sent to ZMC" : "in your PDF"}. Choose <strong>Edit</strong> to change anything.
              </p>
              <RequestFormSheet form={form} mode="preview" />
              {isZmc && file && (
                <p className="max-w-[780px] mx-auto text-sm mt-3" style={{ color: "var(--neutral-700)" }} data-testid="review-foi-file">Attachment: {file.name}</p>
              )}
              <div className="max-w-[780px] mx-auto">{errorBox}</div>
            </div>
            <div className="flex gap-3 justify-end flex-wrap p-4 md:px-8 md:py-4 border-t flex-shrink-0" style={footerStyle}>
              <button type="button" onClick={() => setStep("fill")} disabled={!!busy} className={`${btn} mr-auto`} style={{ background: "var(--neutral-200)" }} data-testid="button-edit-foi-request">
                <Pencil className="w-4 h-4" /> Edit
              </button>
              {isZmc ? (
                <button type="button" onClick={submitToZmc} disabled={!!busy} className={`${btn} text-white`} style={primaryBtn} data-testid="button-submit-foi-request">
                  {busy === "submit" ? <Loader2 className="w-4 h-4 animate-spin" /> : <Send className="w-4 h-4" />}
                  {busy === "submit" ? "Submitting..." : "Submit to ZMC"}
                </button>
              ) : (
                <>
                  <button type="button" onClick={() => pdf("print")} disabled={!!busy} className={btn} style={{ background: "var(--neutral-100)", color: "var(--primary)" }} data-testid="button-print-foi-request">
                    {busy === "print" ? <Loader2 className="w-4 h-4 animate-spin" /> : <Printer className="w-4 h-4" />} Print
                  </button>
                  <button type="button" onClick={() => pdf("download")} disabled={!!busy} className={`${btn} text-white`} style={primaryBtn} data-testid="button-download-foi-pdf">
                    {busy === "download" ? <Loader2 className="w-4 h-4 animate-spin" /> : <Download className="w-4 h-4" />} Download PDF
                  </button>
                </>
              )}
            </div>
          </div>
        )}

        {step === "done" && (
          <div className="p-8 md:p-12 text-center flex-1 flex flex-col items-center justify-center overflow-y-auto" data-testid="foi-step-done">
            <div className="w-16 h-16 md:w-20 md:h-20 rounded-full mx-auto mb-6 flex items-center justify-center text-white flex-shrink-0" style={{ background: "linear-gradient(135deg, #22c55e 0%, #16a34a 100%)" }}>
              <CheckCircle className="w-8 h-8 md:w-10 md:h-10" />
            </div>
            {isZmc ? (
              <>
                <h3 className="mb-4 text-lg md:text-xl" style={{ color: "var(--primary)" }}>Request Submitted!</h3>
                <p className="text-sm md:text-base mb-2 max-w-lg" style={{ color: "var(--neutral-600)" }}>
                  Your request has been sent to the ZMC Information Officer. You should receive a decision within 21 days, excluding weekends and public holidays.
                </p>
                {reference && (
                  <p className="text-sm md:text-base mb-6" style={{ color: "var(--neutral-700)" }} data-testid="text-foi-request-reference">
                    Your reference number is <strong>{reference}</strong>. Please quote it in any future correspondence.
                  </p>
                )}
              </>
            ) : (
              <>
                <h3 className="mb-4 text-lg md:text-xl" style={{ color: "var(--primary)" }}>Your Form Is Ready</h3>
                <ol className="text-left text-sm md:text-base mb-6 max-w-lg space-y-1.5 pl-5" style={{ color: "var(--neutral-700)" }} data-testid="text-foi-next-steps">
                  <li>Print the form and <strong>sign</strong> it (and any additional sheets).</li>
                  <li>Send or deliver it to the <strong>Information Officer of {form.entityName}</strong>.</li>
                  <li>Keep a copy. The entity must acknowledge your request and respond within 21 days, excluding weekends and public holidays.</li>
                  <li>If your request is refused, delayed or ignored, you can appeal to the Zimbabwe Media Commission (Step 2 on this page).</li>
                </ol>
              </>
            )}
            {errorBox}
            <div className="flex gap-3 flex-wrap justify-center mt-2">
              <button type="button" onClick={() => pdf("download")} disabled={!!busy} className={btn} style={{ background: "var(--neutral-100)", color: "var(--primary)" }} data-testid="button-done-download-pdf">
                {busy === "download" ? <Loader2 className="w-4 h-4 animate-spin" /> : <Download className="w-4 h-4" />} {isZmc ? "Download a Copy (PDF)" : "Download Again"}
              </button>
              <button type="button" onClick={close} className={`${btn} text-white`} style={primaryBtn} data-testid="button-foi-request-done">Done</button>
            </div>
          </div>
        )}
      </div>
    </>,
    document.body,
  );
}
