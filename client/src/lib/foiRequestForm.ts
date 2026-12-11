/**
 * Shared model for the First Schedule request form (Request for Access to
 * Information), Freedom of Information (General) Regulations, S.I. 229 of 2021.
 * Used by the on-screen form sheet, the PDF generator and the submit flow.
 */

export type RequestTarget = "zmc" | "other";

export const ZMC_ENTITY_NAME = "Zimbabwe Media Commission";

// The FOI request endpoint caps the message body at 10000 characters.
export const MAX_MESSAGE_LENGTH = 10000;

export const TITLES = ["Mr", "Mrs", "Miss", "Ms", "Dr"];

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
    group: "(2) If record consists of visual images (this includes photographs, slides, video recordings, computer-generated images, sketches, etc.)",
    options: ["View the images", "Copy the images", "Transcription of the images"],
  },
  {
    group: "(3) If record consists of recorded words or information which can be reproduced in sound",
    options: ["Listen to the soundtrack", "Transcription of soundtrack"],
  },
  {
    group: "(4) If record is held on computer or in an electronic or machine-readable form",
    options: [
      "Printed copy of record",
      "Printed copy of information derived from the record",
      "Copy in computer readable form (compact disc or flash drive)",
    ],
  },
];

export const DETAILS_NOTES = [
  "(a) Provide full particulars of the record to which access is requested, including the reference number if that is known to you, to enable the record to be located. If possible, state subject matter, date range, type of records etc. Be as specific as possible.",
  "(b) If the provided space is inadequate, please continue on a separate sheet and attach it to this form. You must sign all the additional sheets.",
];

export const FEE_NOTES = [
  "(a) A request for access to a record, other than a record containing personal information about yourself, will be processed only after a fee has been paid.",
  "(b) You will be notified of the amount required to be paid as the access fee.",
  "(c) The fee payable for access to a record depends on the form in which access is required and the reasonable time required to search for and prepare a record.",
  "(d) If you qualify for exemption of the payment of any fee, please state the reason for exemption.",
];

export const ADDITIONAL_NOTES = [
  "(a) Compliance with your request for access in the specified form may depend on the form in which the record is available.",
  "(b) Access in the form requested may be refused in certain circumstances. In such a case you will be informed if access will be granted in another form.",
  "(c) You may be asked to provide additional information to help the information officer meet your request. The entity may not be able to process your request if you do not provide sufficient information.",
];

export const NOTICE_TEXT =
  "You will be notified in writing whether your request has been approved / denied. If you wish to be informed in another manner, please specify the manner and provide the necessary particulars to enable compliance with your request.";

export const LANGUAGE_NOTE =
  "Note that if the record is not available in the language you prefer, access may be granted in the language in which the record is available.";

export const DISABILITY_NOTE =
  "If you are prevented by a disability to read, view or listen to the record in the form of access provided for in 1 to 4 below, state your disability and indicate in which form the record is required.";

export const emptyForm = {
  entityTarget: "zmc" as RequestTarget,
  entityName: ZMC_ENTITY_NAME,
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

export type FormState = typeof emptyForm;

export function formForTarget(target: RequestTarget): FormState {
  return { ...emptyForm, entityTarget: target, entityName: target === "zmc" ? ZMC_ENTITY_NAME : "" };
}

const ordinal = (n: number) => {
  const s = ["th", "st", "nd", "rd"];
  const v = n % 100;
  return `${n}${s[(v - 20) % 10] || s[v] || s[0]}`;
};

/** "3rd" and "December 2026", for the "Signed at … this … day of …" line. */
export function signingDateParts(date: Date) {
  return {
    day: ordinal(date.getDate()),
    monthYear: date.toLocaleDateString("en-GB", { month: "long", year: "numeric" }),
  };
}

export function buildRequestMessage(form: FormState, today: Date, attachmentName?: string) {
  const { day, monthYear } = signingDateParts(today);
  const lines = [
    "FOI request for access to information (First Schedule, S.I. 229 of 2021) submitted through the ZMC website.",
    `To: The Information Officer, ${form.entityName.trim()}`,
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
    `Entity: ${form.entityName.trim()}`,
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

/** Returns the first problem with the form, or null when it can be previewed and submitted. */
export function validateRequest(form: FormState, today = new Date(), attachmentName?: string): string | null {
  const required = [form.surname, form.forenames, form.idNumber, form.postalAddress, form.email, form.details, form.signedAt];
  if (form.entityTarget === "other") required.push(form.entityName);
  if (form.onBehalf) required.push(form.capacity, form.otherSurname, form.otherForenames, form.otherIdNumber);
  if (required.some((v) => !v.trim())) return "Please complete all required fields.";
  if (form.entityTarget === "other" && form.entityName.trim().toLowerCase() === ZMC_ENTITY_NAME.toLowerCase()) {
    return "For information held by ZMC, use \"Request Information from ZMC\" so your request is sent to us directly.";
  }
  if (!form.accessMethod) return "Please choose one method of access.";
  if (form.entityTarget === "zmc" && !form.signed) return "Please tick the box to sign the request.";
  if (form.entityTarget === "zmc" && buildRequestMessage(form, today, attachmentName).length > MAX_MESSAGE_LENGTH) {
    return "Your request is too long to submit online. Please shorten the details and attach the rest as a signed separate sheet.";
  }
  return null;
}

export function slugify(value: string) {
  return value.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "").slice(0, 60) || "entity";
}
