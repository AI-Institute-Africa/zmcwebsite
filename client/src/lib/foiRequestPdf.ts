import {
  ACCESS_METHODS,
  ADDITIONAL_NOTES,
  DETAILS_NOTES,
  DISABILITY_NOTE,
  FEE_NOTES,
  LANGUAGE_NOTE,
  NOTICE_TEXT,
  signingDateParts,
  slugify,
  type FormState,
} from "./foiRequestForm";

/**
 * Builds a filled copy of the First Schedule request form (S.I. 229 of 2021, page 1479)
 * laid out like the gazette: bordered tables, shaded tick boxes and the For Office Use box.
 * jsPDF is loaded on demand, as in pdfExport.ts, so it stays out of the main bundle.
 */

interface PdfOptions {
  reference?: string;
  today?: Date;
}

const MARGIN = 50;
const DOTS = "................................";
const GREY: [number, number, number] = [228, 228, 228];

export function requestFormFilename(form: FormState, today = new Date()) {
  const pad = (n: number) => String(n).padStart(2, "0");
  const date = `${today.getFullYear()}-${pad(today.getMonth() + 1)}-${pad(today.getDate())}`;
  return `FOI-request-${slugify(form.entityName)}-${date}.pdf`;
}

export async function generateRequestFormPdf(form: FormState, { reference, today = new Date() }: PdfOptions = {}) {
  const [{ jsPDF }, { autoTable }] = await Promise.all([import("jspdf"), import("jspdf-autotable")]);
  const doc = new jsPDF({ orientation: "portrait", unit: "pt", format: "a4" });
  const pageWidth = doc.internal.pageSize.getWidth();
  const pageHeight = doc.internal.pageSize.getHeight();
  const contentWidth = pageWidth - MARGIN * 2;
  const isZmc = form.entityTarget === "zmc";
  let y = 56;

  const ensureSpace = (height: number) => {
    if (y + height > pageHeight - 50) {
      doc.addPage();
      y = 56;
    }
  };

  const write = (
    str: string,
    { size = 10, style = "normal", align = "left", gap = 4 }: { size?: number; style?: "normal" | "bold" | "italic" | "bolditalic"; align?: "left" | "center"; gap?: number } = {},
  ) => {
    doc.setFont("times", style);
    doc.setFontSize(size);
    const lines: string[] = doc.splitTextToSize(str, contentWidth);
    const lineHeight = size * 1.25;
    ensureSpace(lines.length * lineHeight);
    doc.text(lines, align === "center" ? pageWidth / 2 : MARGIN, y, align === "center" ? { align: "center" } : undefined);
    y += lines.length * lineHeight + gap;
  };

  type Cell = string | { content: string; colSpan?: number; styles?: Record<string, unknown> };
  const bold = (content: string, colSpan?: number): Cell => ({ content, colSpan, styles: { fontStyle: "bold" } });
  const span = (content: string, colSpan: number, styles: Record<string, unknown> = {}): Cell => ({ content, colSpan, styles });

  // keepTogether: estimated height (pt) of a block that must not be split across pages.
  const table = (body: Cell[][], extra: Record<string, unknown> = {}, keepTogether = 0) => {
    if (keepTogether) ensureSpace(keepTogether);
    autoTable(doc, {
      rowPageBreak: "avoid",
      startY: y,
      body,
      theme: "grid",
      styles: { font: "times", fontSize: 9.5, textColor: 20, lineColor: 0, lineWidth: 0.6, cellPadding: 4, valign: "top", overflow: "linebreak" },
      margin: { left: MARGIN, right: MARGIN, top: 56, bottom: 50 },
      ...extra,
    });
    y = ((doc as unknown as { lastAutoTable?: { finalY: number } }).lastAutoTable?.finalY ?? y) + 10;
  };

  // Heading, as printed in the gazette.
  write("FIRST SCHEDULE (Section 8)", { size: 9.5, align: "center", gap: 2 });
  write("REQUEST FORM", { size: 10.5, align: "center", gap: 2 });
  write("ZIMBABWE MEDIA COMMISSION", { size: 10.5, align: "center", gap: 2 });
  write("REQUEST FOR ACCESS TO INFORMATION", { size: 10.5, align: "center", gap: 10 });

  // 1. Particulars of person requesting access.
  write("1. PARTICULARS OF PERSON REQUESTING ACCESS TO THE RECORD", { size: 10.5, style: "bold" });
  table([
    [bold("Surname"), bold("Forename(s)"), bold("Title")],
    [form.surname, form.forenames, form.title || "*Mr/Mrs/Miss/Ms/Dr"],
    [bold("I.D. No."), bold("Postal Address", 2)],
    [form.idNumber, span(form.postalAddress, 2)],
    [bold("Tel No."), bold("Fax No."), bold("Email")],
    [form.phone, form.fax, form.email],
    [bold("Capacity in which request is made, when made on behalf of another person:", 3)],
    [span(form.onBehalf ? form.capacity : "", 3, { minCellHeight: 18 })],
    [bold("Particulars of person on whose behalf request is made (complete ONLY if a request for information is made on behalf of another person.)", 3)],
    [bold("Surname"), bold("Forename(s)"), bold("I.D. No.")],
    form.onBehalf ? [form.otherSurname, form.otherForenames, form.otherIdNumber] : ["", "", ""],
  ], { columnStyles: { 0: { cellWidth: contentWidth * 0.3 }, 1: { cellWidth: contentWidth * 0.4 } } });
  write("*Delete inapplicable", { size: 9, style: "italic", gap: 10 });

  // 2. Information requested.
  write("2. INFORMATION REQUESTED", { size: 10.5, style: "bold" });
  table([
    [`To: The Information Officer\nFor: ${form.entityName}`],
    [bold("Details of Information Requested")],
    [{ content: `Notes:\n${DETAILS_NOTES.join("\n")}`, styles: { fontSize: 8.5 } }],
    [{ content: form.details, styles: { minCellHeight: 110 } }],
  ]);

  table([
    [{ content: `METHOD OF ACCESS PREFERRED (Please choose one)\n${DISABILITY_NOTE}`, styles: { fontSize: 9 } }],
    [`Disability: ${form.disability || DOTS}`],
    [`Form in which record is required: ${form.disabilityForm || DOTS}`],
  ]);

  const tickWidth = 26;
  for (const group of ACCESS_METHODS) {
    const n = group.options.length;
    const optionWidth = (contentWidth - tickWidth * n) / n;
    const columnStyles: Record<number, Record<string, unknown>> = {};
    group.options.forEach((_, i) => {
      columnStyles[i * 2] = { cellWidth: optionWidth };
      columnStyles[i * 2 + 1] = { cellWidth: tickWidth, fillColor: GREY, halign: "center", valign: "middle", fontStyle: "bold" };
    });
    const row: Cell[] = group.options.flatMap((opt) => [opt, form.accessMethod === opt ? "X" : ""]);
    table([[bold(`${group.group}:`, n * 2)], row], { columnStyles }, 75);
  }

  write(LANGUAGE_NOTE, { size: 9.5, style: "bolditalic" });
  write(`In which language would you prefer the record? ${form.language || DOTS}`, { gap: 10 });

  // 3. Fees.
  write("3. FEES", { size: 10.5, style: "bold" });
  table([
    [{ content: FEE_NOTES.join("\n"), styles: { fontSize: 9 } }],
    [{ content: `Reason for exemption from payment of fees: ${form.feeExemption || DOTS}`, styles: { minCellHeight: 50 } }],
  ]);

  // 4. Notice of decision.
  write("4. NOTICE OF DECISION REGARDING REQUEST FOR ACCESS", { size: 10.5, style: "bold" });
  write(NOTICE_TEXT);
  write("How would you prefer to be informed of the decision regarding your request for access to the record?", { gap: 2 });
  write(form.notifyManner || DOTS, { gap: 14 });

  const { day, monthYear } = signingDateParts(today);
  write(`Signed at ${form.signedAt || DOTS} this ${day} day of ${monthYear}`, { gap: 16 });
  const signer = form.onBehalf ? `${form.otherForenames} ${form.otherSurname}` : `${form.forenames} ${form.surname}`;
  write(isZmc ? `Signed electronically by ${form.forenames} ${form.surname}${form.onBehalf ? ` on behalf of ${signer}` : ""}` : DOTS + DOTS, { gap: 2 });
  write("Signature of Applicant/ Person on whose behalf request is made", { size: 9.5, gap: 12 });

  table([[bold("ADDITIONAL NOTES:")], [{ content: ADDITIONAL_NOTES.join("\n"), styles: { fontSize: 9 } }]], {}, 95);

  table(
    [
      [bold("FOR OFFICE USE")],
      [`Reference number: ${reference || DOTS}`],
      [`Request received by ${DOTS}${DOTS}\n(State rank, name and surname of information officer)`],
      [`on ${DOTS}${DOTS} (date)`],
      [`at ${DOTS}${DOTS} (place)`],
      [`Access fee (if any): $ ${DOTS}`],
      [`Deposit (if any): $ ${DOTS}`],
      [`\n${DOTS}${DOTS}\nSIGNATURE OF INFORMATION OFFICER`],
    ],
    { styles: { font: "times", fontSize: 9.5, textColor: 20, lineColor: 0, lineWidth: 0, cellPadding: 3, fillColor: GREY }, tableLineWidth: 0.6, tableLineColor: 0 },
    200,
  );

  const footer = isZmc
    ? `Submitted online to the Zimbabwe Media Commission${reference ? `. Reference ${reference}` : ""}.`
    : "Completed online via the ZMC website (zmc.org.zw). Sign this form and send it to the Information Officer of the entity named above.";
  const pages = doc.getNumberOfPages();
  for (let i = 1; i <= pages; i++) {
    doc.setPage(i);
    doc.setFont("times", "italic");
    doc.setFontSize(8);
    doc.setTextColor(110, 110, 110);
    doc.text(`${footer}  Page ${i} of ${pages}`, pageWidth / 2, pageHeight - 22, { align: "center" });
    doc.setTextColor(20, 20, 20);
  }

  return doc;
}

export async function downloadRequestFormPdf(form: FormState, options: PdfOptions = {}) {
  const doc = await generateRequestFormPdf(form, options);
  const filename = requestFormFilename(form, options.today);
  doc.save(filename);
  return filename;
}

export async function printRequestFormPdf(form: FormState, options: PdfOptions = {}) {
  const doc = await generateRequestFormPdf(form, options);
  doc.autoPrint();
  const url = doc.output("bloburl");
  window.open(String(url), "_blank", "noopener");
}
