# Change Request – manual QA checklist

These changes were written without a runnable Laravel install (no `vendor/`), so they were only syntax-checked. Run this on staging before release.

## Before testing
- `php artisan migrate` – pending migrations: phone-verified, staff departure, policy consent, document authenticity checks.
- Set/confirm `.env`: `WEBSITE_URL`, `SESSION_SECURE_COOKIE=true` (HTTPS), Twilio keys (phone OTP), `ANTHROPIC_API_KEY` (optional, AI image review), queue worker running (`php artisan queue:work`).
- Raise PHP `post_max_size` / `upload_max_filesize` and nginx `client_max_body_size` above 50MB if large videos are needed.

## Sign-up and login (item 1, 7)
- [ ] Register: policy checkbox required; `users.policies_accepted_at` set.
- [ ] Applicant login sends an OTP by email; wrong code 5 times locks; resend works.
- [ ] Unverified account: login offers email or phone verification.
- [ ] Staff login requires the emailed OTP.

## AP3 accreditation form (items 2, 3, 5, 12)
- [ ] Local, Foreign (standard) and Foreign (temporary) paths each submit.
- [ ] New fields saved and shown in staff details: place of birth, previous card no., qualifications, cell/fax, organisation HQ/editor contacts, proposed arrival, convicted question (+details when "yes").
- [ ] Validation messages appear inline (no browser alerts); first invalid field is focused.
- [ ] Save draft then reopen: qualification and link rows are restored.
- [ ] Reporter appears under Designation; Radio/TV can submit with no links; Letters of Accreditation uploads.
- [ ] Preview shows exactly the fields entered (no Driver's Licence), values escaped.
- [ ] Submit blocked without the declaration/policy tick.

## AP5 renewal (item 2)
- [ ] Contact, address and previous-registration fields save; "describe changes" required when changes = yes.

## Uploads (item 4)
- [ ] pdf/doc/docx/images/audio/video accepted where listed; oversize rejected with a clear message.

## Directory and verification (item 15)
- [ ] Directory shows only Name, Profession, Job Title; search by name/profession/job title works.
- [ ] Verify page shows number, name, designation, profession, validity – no nationality/organisation/medium.

## Individual dashboard (items 9, 10)
- [ ] Digital ID opens with QR; QR resolves on the website verify page; print works.
- [ ] Complaints list shows only the user's complaints; status change notifies them.
- [ ] Recommended events listed; renewal form pre-filled.

## Organisation portal (item 14)
- [ ] Link request → practitioner sees it on the dashboard → Accept. Decline works. Organisation cannot see ID or pay until accepted.
- [ ] Organisation: View ID, Renew & pay → Paynow → returns to staff page; payment appears under "Payments for staff" and Accounts sees payer = organisation.
- [ ] Cannot pay for a practitioner who is not actively linked (try a hand-built URL: expect 403).
- [ ] Report departure: officer sees the warning banner on that practitioner's renewal.

## Automation (item 9)
- [ ] `php artisan accreditation:process-expiries --create-drafts --dry-run` lists expected actions.
- [ ] Real run: holder reminder at 60/30/14/7/0 days and once at -7/-30; organisation digest; one pre-filled draft per expiring record; re-run creates no duplicates.
- [ ] `php artisan drafts:clean-expired` keeps auto-created renewal drafts.

## Authenticity check (item 16)
- [ ] Submit an application with a passport photo: a check row is created (queue worker running).
- [ ] Image with AI/editing metadata or reused by another applicant → officer sees the red "authenticity check" banner and a follow-up item. Nothing is rejected automatically.
- [ ] With no `ANTHROPIC_API_KEY` only local rules run; no errors.

## Staff dashboards
- [ ] Old applications still show Driver's Licence and link descriptions where present; new ones show neither empty column.
- [ ] "Accreditation Letter (N)" labelled in documents.

## AP1 registration and AP6 levy (compared with the official forms)
- [ ] AP1 step 1 always shows "Titles published, frequency and circulation" (previously never shown) and requires an answer ("Not applicable" allowed).
- [ ] AP1 step 2: shareholding structure and the four applicant-level interests (other media, Broadcasting Act, Postal & Telecoms Act, advertising agency) are required.
- [ ] AP1 step 3: CEO address and a senior-manager address column are required; preview and staff views show them.
- [ ] AP1/AP2/AP4 final submit is rejected without the declaration tick (server side).
- [ ] AP6: labels match the paper form; levy rate shown comes from config; owner/representative name and declaration are required; the declaration is stored with the levy record.

## AP2, AP3 and AP4 (compared with the official forms)
- [ ] AP2: electronic/print/both, shareholding structure, directors' occupation/other directorships/public office, CEO, senior managers, the four applicant interests and the conviction/judgment/insolvency questions are present; submit is blocked until answered; draft restore refills senior-manager and director rows.
- [ ] AP2 intake check now expects certificate of incorporation, memorandum, CR14 and directors' IDs (not mission statement / codes).
- [ ] AP4: the application can actually be submitted (the server used to demand document keys the form never sent). Required annexures match the form: parent letter, passport copies, proof of address, clearance letter, certificate of incorporation, directors' IDs, mission statement, codes, style book, journalists list.
- [ ] AP4: representative-office mailing address, address for each journalist, wholly-owned yes/no and 10%+ shareholders, and other information.
- [ ] AP3 local: place of birth, previous card no., qualifications and conviction question shown. AP3 foreign/temporary: those are hidden; Zimbabwe telephone/fax-email/cell shown; employed applicants must tick the Editor/Publisher endorsement.

## AP5 renewal (compared with the official form)
- [ ] Media house AP5: "Type of applicant" and the Editor/Publisher name + endorsement are required; details of changes required when "Yes" (server side too); review summary shows them.
- [ ] Practitioner AP5: contact person, telephone, address and mailing address are required and pre-filled from the accreditation record; the employer letter stands in for the Editor/Publisher signature.

## AP6 second pass
- [ ] AP6 asks for the date the financial year ended (paper item 5 "Ending"); future dates rejected; the date and the signatory show on the review screen and under the entity on the Accounts pending-levies list.
- [ ] AP6 category list includes the paper's examples (News Agency, Magazine / Periodical, Newspaper) alongside the registration categories.

## Loose ends: risk summary, audio/video checks, My Accreditation
- [ ] Officer screens (details card and the modals on the officer, registrar, production and accounts dashboards) show a "Risk summary" banner only when the level is medium or high. Test with: an ID number already on another applicant's application, a file identical to another applicant's, an earlier rejected application, an employer-reported departure.
- [ ] A submitted video/audio file produces an authenticity check row (queue worker running); metadata naming an AI or face-swap tool, or a file reused by another applicant, raises a flag. It does not analyse the picture or voice itself.
- [ ] "My Accreditation" appears in the practitioner sidebar: shows details, days left, renewal state (draft / in progress), a link to review the pre-filled renewal draft, linked organisations and application history.

## Live media-house AP5 (renewal / replacement) flow
- [ ] Lookup by application reference, certificate/card number, or an issued registration number (previously every lookup crashed on a missing database column).
- [ ] Choosing "replacement" is stored (it used to be dropped).
- [ ] Confirm step shows name, type of applicant, head office, mailing address and contact person from the original registration.
- [ ] Both paths (no changes / changes) require contact person, signatory, Editor/Publisher name + endorsement and the declaration with policy links; the declaration appears on the applicant's renewal page and the staff renewal view.
- [ ] Run `php artisan migrate` (adds `renewal_applications.declaration`).

## Review before submit and AP1/AP6 hardcopy alignment
- [ ] Every form shows a review screen before anything is sent: AP1, AP2, AP3, AP4, AP5 (practitioner and media house, both "no changes" and "changes" paths), AP6, public Complaints and FOIA Appeals. "Edit" returns to the form with entries intact; only "Confirm" submits.
- [ ] AP2, AP4 and media-house AP5 use the shared `portal/partials/form_review_modal.blade.php` (`zmcShowFormReview`). Check each section, table row (directors, senior managers, staff, shareholders) and attached file name appears.
- [ ] AP1 step 1 shows the paper instructions block (annexures, "Not applicable / Not known", typewritten, Executive Secretary address); step 6 asks for the signatory name and shows the date; both appear on the review.
- [ ] AP6 labels carry the paper item numbers 1-9; postal address, business address, telephone and category are required (client and server); Form AP 6 regulation reference shown.
- [ ] Not verified against paper: AP2-AP5 (no hardcopies supplied).
- [ ] AP2 and AP4: paper instruction block (shared `portal/partials/form_instructions.blade.php`) on step 1; declaration asks for the signatory name and date (client-side required; stored as `declaration_signatory`).
- [ ] AP3: instruction block with processing times; local form has Training and Awards (Driver's Licence stays removed by earlier change request); both show on the review.
- [ ] AP5 (media house): instruction block above the "any changes?" choice.
- [ ] FOIA appeal follows the Fourth Schedule (S.I. 229 of 2021): name, surname, address, telephone, fax, e-mail; entity, officer designation and address, date of decision; grounds and relief; declaration; copy of the decision attached. All sent in the appeal message.
- [ ] Appeal fee is US$1.00 (confirmed by ZMC). Payment is required: there is no "continue without paying" path, and the success screen only appears after proof of payment is submitted.
- [ ] FOIA appeal reference numbers follow `ZMC/FOIA/<year>/<sequential number>` (e.g. `ZMC/FOIA/2026/001`), starting at 001 and resetting each year.
