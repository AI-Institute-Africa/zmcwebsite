@extends('layouts.portal')

@section('title', 'New Registration — AP2 News Agency')

@section('content')
@unless($formBuilderPreview ?? false)
  @include('portal.partials.existing_documents')
@endunless
<div id="ap2-registration-page">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold text-dark m-0" style="font-size:18px;">
      New Registration — News Agency (AP2) — Digital Form
    </h4>
    <a href="{{ route('mediahouse.new') }}" class="btn btn-outline-secondary btn-sm">
      <i class="ri-arrow-left-line me-1"></i> Back
    </a>
  </div>

  <div class="form-container">
    <a href="{{ route('mediahouse.portal') }}" style="display:inline-flex;align-items:center;gap:4px;margin-bottom:10px;font-size:13px;font-weight:700;text-decoration:none;color:inherit;"><i class="ri-arrow-left-line" aria-hidden="true"></i> Back to dashboard</a>
    <div class="form-header">
      <h1>AP2 — Application for Registration of a News Agency</h1>
      <p class="m-0">Complete this digital AP2 form. Ensure all details are accurate before submission.</p>
    </div>

    <div class="form-steps-container">
      <div class="step-progress">
        <div class="step-progress-bar">
          <div class="step active" data-step="1"><div class="step-number">1</div><div class="step-label">Contact Details</div></div>
          <div class="step" data-step="2"><div class="step-number">2</div><div class="step-label">Agency Details</div></div>
          <div class="step" data-step="3"><div class="step-number">3</div><div class="step-label">Directors</div></div>
          <div class="step" data-step="4"><div class="step-number">4</div><div class="step-label">Uploads</div></div>
          <div class="step" data-step="5"><div class="step-number">5</div><div class="step-label">Declaration</div></div>
        </div>
      </div>

      <form id="ap2Form" onsubmit="return false;" enctype="multipart/form-data">
        <input type="hidden" name="form_type" value="AP2">

        {{-- STEP 1: Contact --}}
        <div class="step-content active" id="ap2-step-1">
          <h2 class="step-title">Contact Person Details</h2>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Provide the contact person details and collection office preference.
          </div>
          @include('portal.partials.form_instructions', ['form' => 'AP2'])

          <div class="section-card">
            <div class="section-title"><i class="ri-user-3-line me-2"></i>Contact Person</div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Name</label>
                <input type="text" class="form-control" name="contact_name" required>
              </div>
              <div class="form-field">
                <label class="form-label required">Surname</label>
                <input type="text" class="form-control" name="contact_surname" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Physical Address</label>
                <textarea class="form-control" name="contact_address" rows="2" required></textarea>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Phone No.</label>
                <div class="d-flex gap-2">
                  <select class="form-control zmc-phone-code-select" name="contact_phone_country_code" style="max-width:200px;" required>
                    <option value="">Dial Code</option>
                  </select>
                  <input type="text" class="form-control" name="contact_phone" placeholder="e.g. 771234567" required>
                </div>
              </div>
              <div class="form-field">
                <label class="form-label required">Email Address</label>
                <input type="email" class="form-control" name="contact_email" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Collection Office</label>
                <select class="form-control" name="collection_region" required>
                  <option value="">Select collection office</option>
                  <option value="harare">Harare Head Office - ZMC House, {{ config('organization.registered_address') }}</option>
                  <option value="bulawayo">Bulawayo Regional Office - 17 Rylanders Court, Windsor Park Complex, 16th Avenue, Famona, Bulawayo</option>
                </select>
              </div>
            </div>
          </div>
        </div>

        {{-- STEP 2: Agency Details --}}
        <div class="step-content" id="ap2-step-2">
          <h3 class="step-title">News Agency Details</h3>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Provide the details of the news agency to be registered.
          </div>

          <div class="section-card">
            <div class="section-title"><i class="ri-newspaper-line me-2"></i>Agency Information</div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Name of News Agency</label>
                <input type="text" class="form-control" name="agency_name" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Postal Address</label>
                <textarea class="form-control" name="agency_postal_address" rows="2" required></textarea>
              </div>
              <div class="form-field">
                <label class="form-label required">Physical Address</label>
                <textarea class="form-control" name="agency_physical_address" rows="2" required></textarea>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Telephone</label>
                <input type="text" class="form-control" name="agency_telephone" required>
              </div>
              <div class="form-field">
                <label class="form-label">Fax</label>
                <input type="text" class="form-control" name="agency_fax">
              </div>
              <div class="form-field">
                <label class="form-label required">Email Address</label>
                <input type="email" class="form-control" name="agency_email" required>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label">Website</label>
                <input type="url" class="form-control" name="agency_website" placeholder="https://">
              </div>
            </div>
          </div>

          <div class="section-card mt-3">
            <div class="section-title"><i class="ri-briefcase-4-line me-2"></i>Ownership & Operations</div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required" for="ap2_media_type">Is the news agency electronic, print or both?</label>
                <select class="form-control" id="ap2_media_type" name="agency_media_type" required>
                  <option value="">Select</option>
                  <option value="Electronic">Electronic</option>
                  <option value="Print">Print</option>
                  <option value="Both">Both</option>
                </select>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required" for="ap2_shareholding">Indicate shareholding structure (including the nationality of shareholders)</label>
                <textarea class="form-control" id="ap2_shareholding" name="shareholding_structure" rows="3" required placeholder="Include shareholders who are not directors. Write 'Not applicable' if none."></textarea>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Name(s) of Owner(s)</label>
                <textarea class="form-control" name="agency_owners" rows="2" required placeholder="List each owner, one per line"></textarea>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                @include('portal.partials.country_selector', [
                  'selectorId' => 'ap2_owners_nationality',
                  'fieldName' => 'agency_owners_nationality',
                  'fieldLabel' => 'Nationality of Owner(s)',
                  'isRequired' => true,
                  'currentValue' => ''
                ])
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Nature of News Gathering & Distribution Activities</label>
                <textarea class="form-control" name="agency_activities" rows="3" required></textarea>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Media Houses Served / Clients</label>
                <textarea class="form-control" name="agency_clients" rows="2" required placeholder="List media houses served"></textarea>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Number of Staff</label>
                <input type="number" class="form-control" name="agency_staff_count" min="1" required>
              </div>
              <div class="form-field">
                <label class="form-label required">Date Established</label>
                <input type="date" class="form-control" name="agency_date_established" required>
              </div>
            </div>
          </div>
        </div>

        {{-- STEP 3: Directors --}}
        <div class="step-content" id="ap2-step-3">
          <h3 class="step-title">Directors / Proprietors</h3>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Add all directors or proprietors of the news agency.
          </div>

          <div class="section-card">
            <div class="section-title"><i class="ri-team-line me-2"></i>Directors / Proprietors</div>
            <div class="table-responsive">
              <table class="table table-bordered align-middle" id="ap2DirectorsTable">
                <thead>
                  <tr>
                    <th>Full Name</th>
                    <th>Nationality</th>
                    <th>ID / Passport No.</th>
                    <th>Physical Address</th>
                    <th>Occupation</th>
                    <th>Other Directorships (companies)</th>
                    <th>Public / Political Party Office</th>
                    <th>Email</th>
                    <th>Phone Number</th>
                    <th>Gender</th>
                    <th style="width:70px;">Action</th>
                  </tr>
                </thead>
                <tbody id="ap2DirectorsRows"></tbody>
              </table>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ap2AddDirector()">
              <i class="ri-add-line me-1"></i> Add Director
            </button>
          </div>

          <div class="section-card mt-3">
            <div class="section-title"><i class="ri-user-star-line me-2"></i>Chief Executive Officer</div>
            <div class="form-row">
              <div class="form-field"><label class="form-label required">Name</label><input type="text" class="form-control" name="ceo_name" required></div>
              <div class="form-field"><label class="form-label required">Surname</label><input type="text" class="form-control" name="ceo_surname" required></div>
            </div>
            <div class="form-row">
              <div class="form-field"><label class="form-label required">Address</label><input type="text" class="form-control" name="ceo_address" required></div>
              <div class="form-field"><label class="form-label required">Nationality</label><input type="text" class="form-control" name="ceo_nationality" required></div>
            </div>
            <div class="form-row">
              <div class="form-field"><label class="form-label required">Qualifications</label><input type="text" class="form-control" name="ceo_qualifications" required></div>
              <div class="form-field"><label class="form-label required">Experience</label><textarea class="form-control" name="ceo_experience" rows="2" required></textarea></div>
            </div>
          </div>

          <div class="section-card mt-3">
            <div class="section-title"><i class="ri-team-line me-2"></i>Senior Managers involved or to be involved in the news agency</div>
            <div class="table-responsive">
              <table class="table table-bordered align-middle">
                <thead><tr><th>Name</th><th>Surname</th><th>Address</th><th>Nationality</th><th>Qualifications</th><th style="width:70px;">Action</th></tr></thead>
                <tbody id="ap2SeniorManagerRows"></tbody>
              </table>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="ap2AddSeniorManager()"><i class="ri-add-line me-1"></i> Add Senior Manager</button>
          </div>

          <div class="section-card mt-3">
            <div class="section-title"><i class="ri-links-line me-2"></i>Applicant's Other Interests</div>
            <p class="small text-muted">Answer "Not applicable" where none.</p>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Shareholding, if any, in any other news agency or mass media service</label>
                <textarea class="form-control" name="applicant_other_media_shareholding" rows="2" required placeholder="Not applicable"></textarea>
              </div>
              <div class="form-field">
                <label class="form-label required">Shareholding in, or ownership of, a person licensed under the Broadcasting Services Act [Chapter 12:06]</label>
                <textarea class="form-control" name="applicant_broadcasting_shareholding" rows="2" required placeholder="Not applicable"></textarea>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Shareholding in, or ownership of, a person licensed under the Postal and Telecommunications Act [Chapter 12:05]</label>
                <textarea class="form-control" name="applicant_telecom_shareholding" rows="2" required placeholder="Not applicable"></textarea>
              </div>
              <div class="form-field">
                <label class="form-label required">Shareholding in, or ownership of, any advertising agency</label>
                <textarea class="form-control" name="applicant_advertising_shareholding" rows="2" required placeholder="Not applicable"></textarea>
              </div>
            </div>
          </div>

          <div class="section-card mt-3">
            <div class="section-title"><i class="ri-scales-3-line me-2"></i>Conduct of the Applicant and its Directors</div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Has the applicant or any of its directors ever been convicted of any offence within or outside Zimbabwe?</label>
                <select class="form-control" name="q_convicted" required><option value="">Select</option><option value="yes">Yes</option><option value="no">No</option></select>
              </div>
              <div class="form-field"><label class="form-label">If yes, provide details</label><textarea class="form-control" name="q_convicted_details" rows="2"></textarea></div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Has the applicant or any of its directors failed to satisfy within one year any judgment debt issued in Zimbabwe or elsewhere?</label>
                <select class="form-control" name="q_judgment_debt" required><option value="">Select</option><option value="yes">Yes</option><option value="no">No</option></select>
              </div>
              <div class="form-field"><label class="form-label">If yes, provide details</label><textarea class="form-control" name="q_judgment_debt_details" rows="2"></textarea></div>
            </div>
            <label class="form-label required">Has the applicant or any of its directors ever:</label>
            <div class="form-row">
              <div class="form-field"><label class="form-label">(a) been adjudged insolvent by a court, in Zimbabwe or elsewhere?</label><select class="form-control" name="q_insolvent_a" required><option value="">Select</option><option value="yes">Yes</option><option value="no">No</option></select></div>
              <div class="form-field"><label class="form-label">(b) been served with an insolvency petition within the last 10 years in Zimbabwe or elsewhere?</label><select class="form-control" name="q_insolvent_b" required><option value="">Select</option><option value="yes">Yes</option><option value="no">No</option></select></div>
            </div>
            <div class="form-row">
              <div class="form-field"><label class="form-label">(c) made any compromise with his/her creditors?</label><select class="form-control" name="q_insolvent_c" required><option value="">Select</option><option value="yes">Yes</option><option value="no">No</option></select></div>
              <div class="form-field"><label class="form-label">(d) been declared insolvent?</label><select class="form-control" name="q_insolvent_d" required><option value="">Select</option><option value="yes">Yes</option><option value="no">No</option></select></div>
            </div>
            <div class="form-row">
              <div class="form-field"><label class="form-label">If the answer to any of these questions is yes, provide details</label><textarea class="form-control" name="q_insolvent_details" rows="2"></textarea></div>
            </div>
          </div>
        </div>

        @include('portal.partials.custom_form_fields', ['customFormType' => 'ap2', 'customFieldStep' => null])

        {{-- STEP 4: Uploads --}}
        <div class="step-content" id="ap2-step-4">
          <h3 class="step-title">Supporting Documents</h3>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Upload the required supporting documents.
          </div>

          <div class="section-card">
            <div class="section-title"><i class="ri-attachment-2 me-2"></i>Required Documents</div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Certificate of Incorporation</label>
                <input type="file" class="form-control" name="documents[certificate_of_incorporation]" accept=".pdf,.jpg,.jpeg,.png">
                <div class="uploaded-files" data-doc-type="certificate_of_incorporation"></div>
              </div>
              <div class="form-field">
                <label class="form-label required">Memorandum of Association</label>
                <input type="file" class="form-control" name="documents[memorandum_of_association]" accept=".pdf,.jpg,.jpeg,.png">
                <div class="uploaded-files" data-doc-type="memorandum_of_association"></div>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">CR14 Form</label>
                <input type="file" class="form-control" name="documents[cr14_form]" accept=".pdf,.jpg,.jpeg,.png">
                <div class="uploaded-files" data-doc-type="cr14_form"></div>
              </div>
              <div class="form-field">
                <label class="form-label required">Directors' ID Copies</label>
                <input type="file" class="form-control" name="documents[directors_ids]" accept=".pdf,.jpg,.jpeg,.png,.zip">
                <div class="uploaded-files" data-doc-type="directors_ids"></div>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label">Editorial Charter</label>
                <input type="file" class="form-control" name="documents[editorial_charter]" accept=".pdf,.jpg,.jpeg,.png">
                <div class="uploaded-files" data-doc-type="editorial_charter"></div>
              </div>
              <div class="form-field">
                <label class="form-label">Code of Ethics</label>
                <input type="file" class="form-control" name="documents[code_of_ethics]" accept=".pdf,.jpg,.jpeg,.png">
                <div class="uploaded-files" data-doc-type="code_of_ethics"></div>
              </div>
            </div>
          </div>
        </div>

        {{-- STEP 5: Declaration --}}
        <div class="step-content" id="ap2-step-5">
          <h3 class="step-title">Declaration</h3>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Review and confirm the declaration before submitting.
          </div>

          <div class="section-card">
            <div class="section-title"><i class="ri-checkbox-circle-line me-2"></i>Declaration</div>
            <div class="declaration-text p-3 border rounded bg-light mb-3" style="font-size:13px; max-height:200px; overflow-y:auto;">
              <p>I/We, the undersigned, do hereby declare that the particulars given in this application are true and correct. I/We understand that any false or misleading information may render this application null and void and may result in prosecution under the relevant laws of Zimbabwe.</p>
              <p>I/We further declare that the news agency described herein will operate in compliance with all applicable laws, regulations, and the standards set by the Zimbabwe Media Commission.</p>
            </div>
            <div class="row g-2 mb-3">
              <div class="col-md-8">
                <label class="form-label required" for="ap2_signatory">Signature of Applicant (full name of the person signing)</label>
                <input type="text" class="form-control" id="ap2_signatory" name="declaration_signatory" maxlength="150">
              </div>
              <div class="col-md-4">
                <label class="form-label" for="ap2_decl_date">Date</label>
                <input type="text" class="form-control" id="ap2_decl_date" value="{{ now()->format('d M Y') }}" readonly>
              </div>
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="checkbox" name="declaration_agreed" id="ap2_declaration" value="1">
              <label class="form-check-label fw-bold" for="ap2_declaration">
                I confirm that the information provided is true and accurate. I accept the <a href="{{ rtrim(config('app.website_url'), '/') }}/data-protection" target="_blank" rel="noopener">Data Protection Policy</a> and <a href="{{ rtrim(config('app.website_url'), '/') }}/cybersecurity" target="_blank" rel="noopener">Cybersecurity Policy</a>.
              </label>
            </div>
          </div>
        </div>

        {{-- Navigation --}}
        <div class="form-navigation d-flex justify-content-between mt-4">
          <button type="button" class="btn btn-outline-secondary" id="ap2PrevBtn" style="display:none;" onclick="ap2Navigate(-1)">
            <i class="ri-arrow-left-line me-1"></i> Previous
          </button>
          <div class="ms-auto d-flex gap-2">
            <button type="button" class="btn btn-outline-dark" id="ap2SaveDraftBtn" onclick="ap2SaveDraft()">
              <i class="ri-save-line me-1"></i> Save Draft
            </button>
            <button type="button" class="btn btn-dark" id="ap2NextBtn" onclick="ap2Navigate(1)">
              Next <i class="ri-arrow-right-line ms-1"></i>
            </button>
            <button type="button" class="btn btn-success" id="ap2SubmitBtn" style="display:none;" onclick="ap2Submit()">
              <i class="ri-check-line me-1"></i> Submit Application
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

@include('portal.partials.nid_validator')
@include('portal.partials.form_review_modal')

@push('scripts')
<script>
  const csrfToken = '{{ csrf_token() }}';
  let ap2CurrentStep = 1;
  const ap2TotalSteps = 5;
  let ap2DirectorCount = 0;

  function ap2AddDirector() {
    ap2DirectorCount++;
    const row = document.createElement('tr');
    row.innerHTML = `
      <td><input type="text" class="form-control form-control-sm" name="directors[${ap2DirectorCount}][name]" required></td>
      <td><input type="text" class="form-control form-control-sm" name="directors[${ap2DirectorCount}][nationality]" required></td>
      <td><input type="text" class="form-control form-control-sm zmc-nid-input" name="directors[${ap2DirectorCount}][id_number]" required placeholder="XX-XXXXXXXXXXX"></td>
      <td><input type="text" class="form-control form-control-sm" name="directors[${ap2DirectorCount}][address]" required></td>
      <td><input type="text" class="form-control form-control-sm" name="directors[${ap2DirectorCount}][occupation]" required></td>
      <td><input type="text" class="form-control form-control-sm" name="directors[${ap2DirectorCount}][other_directorships]" required placeholder="None"></td>
      <td><input type="text" class="form-control form-control-sm" name="directors[${ap2DirectorCount}][public_political_office]" required placeholder="None"></td>
      <td><input type="email" class="form-control form-control-sm" name="directors[${ap2DirectorCount}][email]" required></td>
      <td><input type="tel" class="form-control form-control-sm" name="directors[${ap2DirectorCount}][phone_number]" required></td>
      <td><select class="form-control form-control-sm" name="directors[${ap2DirectorCount}][gender]" required><option value="">Select</option><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option></select></td>
      <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="ri-delete-bin-line"></i></button></td>
    `;
    document.getElementById('ap2DirectorsRows').appendChild(row);
    if (window.zmcAttachNIDValidation) zmcAttachNIDValidation('.zmc-nid-input:last-of-type');
  }

  let ap2SmCount = 0;
  function ap2AddSeniorManager(m) {
    ap2SmCount++;
    const row = document.createElement('tr');
    row.innerHTML = ['name', 'surname', 'address', 'nationality', 'qualifications'].map(f =>
      `<td><input type="text" class="form-control form-control-sm" name="senior_managers[${ap2SmCount}][${f}]" required></td>`
    ).join('') + `<td><button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('tr').remove()"><i class="ri-delete-bin-line"></i></button></td>`;
    document.getElementById('ap2SeniorManagerRows').appendChild(row);
    if (m) Object.keys(m).forEach(k => { const i = row.querySelector(`[name$="[${k}]"]`); if (i) i.value = m[k] || ''; });
  }

  // Questions the paper AP2 requires to be answered (use "Not applicable" where none).
  function ap2MissingAnswers(d) {
    const required = {
      agency_media_type: 'whether the news agency is electronic, print or both', shareholding_structure: 'the shareholding structure',
      ceo_name: 'the CEO name', ceo_surname: 'the CEO surname', ceo_address: 'the CEO address',
      ceo_nationality: 'the CEO nationality', ceo_qualifications: 'the CEO qualifications', ceo_experience: 'the CEO experience',
      applicant_other_media_shareholding: 'shareholding in other news agencies or mass media',
      applicant_broadcasting_shareholding: 'interest in a Broadcasting Services Act licensee',
      applicant_telecom_shareholding: 'interest in a Postal and Telecommunications Act licensee',
      applicant_advertising_shareholding: 'interest in an advertising agency',
      q_convicted: 'the conviction question', q_judgment_debt: 'the judgment debt question',
      q_insolvent_a: 'insolvency question (a)', q_insolvent_b: 'insolvency question (b)',
      q_insolvent_c: 'insolvency question (c)', q_insolvent_d: 'insolvency question (d)'
    };
    for (const k of Object.keys(required)) if (!String(d[k] || '').trim()) return 'Please complete ' + required[k] + '.';
    if (d.q_convicted === 'yes' && !String(d.q_convicted_details || '').trim()) return 'Please give details of the conviction.';
    if (d.q_judgment_debt === 'yes' && !String(d.q_judgment_debt_details || '').trim()) return 'Please give details of the judgment debt.';
    if (['q_insolvent_a','q_insolvent_b','q_insolvent_c','q_insolvent_d'].some(k => d[k] === 'yes') && !String(d.q_insolvent_details || '').trim()) return 'Please give details of the insolvency answers.';
    if (!d.senior_managers.length) return 'Please add at least one senior manager.';
    if (d.senior_managers.some(m => ['name','surname','address','nationality','qualifications'].some(f => !String(m[f] || '').trim()))) return 'Please complete every senior manager row.';
    if (d.directors.some(x => !String(x.occupation || '').trim() || !String(x.address || '').trim())) return 'Please give the address and occupation of every director.';
    return null;
  }

  function ap2FieldLabel(el) {
    const wrap = el.closest('.form-field');
    const lbl = wrap && wrap.querySelector('label');
    if (lbl) return lbl.textContent.replace(/\s+/g, ' ').trim();
    const td = el.closest('td');
    if (td) {
      const th = el.closest('table') && el.closest('table').querySelectorAll('thead th')[td.cellIndex];
      if (th) return th.textContent.replace(/\s+/g, ' ').trim();
    }
    return el.name || 'this field';
  }

  function ap2Visible(el) {
    if (!el) return false;
    if (el.offsetParent !== null) return true;
    const p = el.closest('.form-field') || el.parentElement;
    return !!(p && p.offsetParent !== null);
  }

  function ap2Notify(msg, el) {
    const step = document.getElementById('ap2-step-' + ap2CurrentStep);
    let box = document.getElementById('ap2StepError');
    if (!box) {
      box = document.createElement('div');
      box.id = 'ap2StepError';
      box.className = 'alert alert-danger';
      box.setAttribute('role', 'alert');
      box.tabIndex = -1;
    }
    box.textContent = msg;
    step.insertBefore(box, step.firstChild);
    if (el) {
      el.setAttribute('aria-invalid', 'true');
      el.addEventListener('input', () => { el.removeAttribute('aria-invalid'); box.remove(); }, { once: true });
      el.focus && el.focus();
      el.scrollIntoView && el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    } else {
      box.focus();
      box.scrollIntoView && box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  }
  function ap2ClearNotify() { document.getElementById('ap2StepError')?.remove(); }

  function ap2HasExistingFile(docType) {
    const c = document.querySelector(`.uploaded-files[data-doc-type="${docType}"]`);
    return !!(c && c.children.length);
  }

  // Validate the current step before it can be left (same contract as AP1/AP3).
  function ap2ValidateStep(step) {
    ap2ClearNotify();
    const root = document.getElementById('ap2-step-' + step);
    if (!root) return true;

    for (const el of root.querySelectorAll('[required]')) {
      if (!ap2Visible(el)) continue;
      if (el.type === 'radio') {
        const anyChecked = Array.from(root.querySelectorAll(`input[name="${el.name}"]`)).some(r => r.checked);
        if (!anyChecked) { ap2Notify('Please choose an option for: ' + ap2FieldLabel(el) + '.', el); return false; }
      } else if (el.type === 'checkbox') {
        if (!el.checked) { ap2Notify('Please agree to the declaration.', el); return false; }
      } else if (el.type !== 'file') {
        if (!String(el.value || '').trim()) { ap2Notify('Please complete: ' + ap2FieldLabel(el) + '.', el); return false; }
        if (el.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value)) {
          ap2Notify('Please enter a valid email address for: ' + ap2FieldLabel(el) + '.', el); return false;
        }
      }
    }

    if (step === 3) {
      if (!document.querySelectorAll('#ap2DirectorsRows tr').length) { ap2Notify('Please add at least one director.'); return false; }
      const missing = ap2MissingAnswers(ap2GetFormData());
      if (missing) { ap2Notify(missing); return false; }
    }

    if (step === 4) {
      for (const input of root.querySelectorAll('input[type="file"]')) {
        const lbl = input.closest('.form-field') && input.closest('.form-field').querySelector('label');
        if (!input.required && !(lbl && lbl.classList.contains('required'))) continue;
        const docType = (input.name.match(/documents\[([^\]]+)\]/) || [])[1];
        if ((!input.files || !input.files[0]) && !(docType && ap2HasExistingFile(docType))) {
          ap2Notify('Please upload: ' + ap2FieldLabel(input) + '.', input); return false;
        }
      }
      if (window.zmcValidateUploads && !window.zmcValidateUploads(root)) return false;
    }

    return true;
  }

  function ap2ShowStep(step) {
    document.getElementById(`ap2-step-${ap2CurrentStep}`).classList.remove('active');
    document.getElementById(`ap2-step-${step}`).classList.add('active');
    ap2CurrentStep = step;

    document.querySelectorAll('.step-progress-bar .step').forEach((s, i) => {
      s.classList.toggle('active', i + 1 <= ap2CurrentStep);
    });

    document.getElementById('ap2PrevBtn').style.display = ap2CurrentStep > 1 ? '' : 'none';
    document.getElementById('ap2NextBtn').style.display = ap2CurrentStep < ap2TotalSteps ? '' : 'none';
    document.getElementById('ap2SubmitBtn').style.display = ap2CurrentStep === ap2TotalSteps ? '' : 'none';

    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function ap2Navigate(dir) {
    const next = ap2CurrentStep + dir;
    if (next < 1 || next > ap2TotalSteps) return;
    if (dir > 0 && !ap2ValidateStep(ap2CurrentStep)) return;
    ap2ClearNotify();
    ap2ShowStep(next);
  }

  function ap2GetFormData() {
    const form = document.getElementById('ap2Form');
    const fd = {};
    const inputs = form.querySelectorAll('input:not([type=file]):not([type=checkbox]), select, textarea');
    inputs.forEach(el => {
      if (el.name && !el.name.startsWith('directors') && !el.name.startsWith('senior_managers')) fd[el.name] = el.value;
    });

    const chk = form.querySelector('[name="declaration_agreed"]');
    fd.declaration_agreed = chk && chk.checked ? true : false;
    fd.registration_scope = 'local';
    fd.form_type = 'AP2';

    const rowFields = (tr, prefix) => {
      const out = {};
      tr.querySelectorAll('input, select').forEach(i => {
        const m = i.name.match(new RegExp('^' + prefix + '\\[\\d+\\]\\[(\\w+)\\]$'));
        if (m) out[m[1]] = i.value;
      });
      return out;
    };

    fd.directors = [];
    document.querySelectorAll('#ap2DirectorsRows tr').forEach(tr => {
      const r = rowFields(tr, 'directors');
      if (Object.keys(r).length) fd.directors.push(r);
    });

    fd.senior_managers = [];
    document.querySelectorAll('#ap2SeniorManagerRows tr').forEach(tr => {
      const r = rowFields(tr, 'senior_managers');
      if (Object.values(r).some(v => String(v).trim() !== '')) fd.senior_managers.push(r);
    });
    return fd;
  }

  // Skip files already uploaded in a previous successful save.
  const ap2SavedFileSigs = new Set();
  function ap2FileSig(input, file) {
    return input.name + '|' + file.name + '|' + file.size + '|' + file.lastModified;
  }

  async function ap2SaveDraft() {
    if (window.zmcValidateUploads && !window.zmcValidateUploads(document.getElementById('ap2Form'))) { alert('Please fix the file problems highlighted on this page before saving.'); return; }
    const data = ap2GetFormData();
    const region = document.querySelector('select[name="collection_region"]')?.value || 'harare';
    const btn = document.getElementById('ap2SaveDraftBtn');
    try {
      btn.disabled = true;
      btn.innerHTML = '<i class="ri-loader-4-line"></i> Saving...';
      const fd = new FormData();
      fd.append('collection_region', region);
      fd.append('form_data', JSON.stringify(data));
      const pendingAp2FileSigs = [];
      document.querySelectorAll('#ap2Form input[type="file"]').forEach(input => {
        if (input.files && input.files[0]) {
          const sig = ap2FileSig(input, input.files[0]);
          if (ap2SavedFileSigs.has(sig)) return;
          fd.append(input.name, input.files[0]);
          pendingAp2FileSigs.push(sig);
        }
      });
      const res = await fetch('{{ route("mediahouse.saveDraft") }}', {
        method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }, body: fd
      });
      const json = await res.json();
      if (json.success) pendingAp2FileSigs.forEach(sig => ap2SavedFileSigs.add(sig));
      alert(json.success ? 'Draft saved successfully.' : ap2ErrorMessage(json, 'Failed.'));
    } catch(e) { alert('Error: ' + e.message); }
    finally { btn.disabled = false; btn.innerHTML = '<i class="ri-save-line"></i> Save Draft'; }
  }

  function ap2ErrorMessage(json, fallback) {
    const errs = json && json.errors ? Object.values(json.errors).flat() : [];
    return errs[0] || (json && json.message) || fallback;
  }

  async function ap2Submit() {
    for (let s = 1; s <= 4; s++) {
      if (s !== ap2CurrentStep) ap2ShowStep(s);
      if (!ap2ValidateStep(s)) return;
    }
    const data = ap2GetFormData();
    if (!String(data.declaration_signatory || '').trim()) { alert('Please enter the name of the person signing the declaration.'); return; }
    if (!data.declaration_agreed) { alert('Please agree to the declaration.'); return; }

    zmcShowFormReview('ap2Form', { title: 'Review Your AP2 Application', onConfirm: ap2ConfirmedSubmit });
  }

  async function ap2ConfirmedSubmit() {
    if (window.zmcValidateUploads && !window.zmcValidateUploads(document.getElementById('ap2Form'))) { alert('Please fix the file problems highlighted on this page before submitting.'); return; }
    const data = ap2GetFormData();
    const region = document.querySelector('select[name="collection_region"]')?.value || '';
    const btn = document.getElementById('ap2SubmitBtn');
    try {
      btn.disabled = true;
      btn.innerHTML = '<i class="ri-loader-4-line"></i> Submitting...';
      const fd = new FormData();
      fd.append('collection_region', region);
      fd.append('form_data', JSON.stringify(data));
      document.querySelectorAll('#ap2Form input[type="file"]').forEach(input => {
        if (input.files && input.files[0]) fd.append(input.name, input.files[0]);
      });
      const res = await fetch('{{ route("mediahouse.submit") }}', {
        method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }, body: fd
      });
      const json = await res.json();
      if (json.success) {
        alert('AP2 Application submitted successfully! Reference: ' + json.reference);
        window.location.href = '{{ route("mediahouse.portal") }}';
      } else {
        alert(ap2ErrorMessage(json, 'Submission failed.'));
      }
    } catch(e) { alert('Error: ' + e.message); }
    finally { btn.disabled = false; btn.innerHTML = '<i class="ri-check-line"></i> Submit Application'; }
  }

  document.addEventListener('DOMContentLoaded', function() {
    ap2AddDirector();
    ap2AddSeniorManager();
    zmcInitCountrySelector('ap2_owners_nationality_wrapper');

    @if($draft && $draft->form_data)
    const draftData = @json($draft->form_data);
    if (draftData) {
      Object.entries(draftData).forEach(([key, val]) => {
        if (key === 'directors' || key === 'declaration_agreed' || key === 'senior_managers') return;
        const el = document.querySelector(`[name="${key}"]`);
        if (el) el.value = val || '';
      });
      if (Array.isArray(draftData.directors)) {
        document.getElementById('ap2DirectorsRows').innerHTML = '';
        ap2DirectorCount = 0;
        draftData.directors.forEach(d => {
          ap2DirectorCount++;
          const row = document.createElement('tr');
          const fields = [
            {name: `directors[${ap2DirectorCount}][name]`, val: d.name||'', cls: ''},
            {name: `directors[${ap2DirectorCount}][nationality]`, val: d.nationality||'', cls: ''},
            {name: `directors[${ap2DirectorCount}][id_number]`, val: d.id_number||'', cls: 'zmc-nid-input', ph: 'XX-XXXXXXXXXXX'},
            {name: `directors[${ap2DirectorCount}][address]`, val: d.address||'', cls: ''},
            {name: `directors[${ap2DirectorCount}][occupation]`, val: d.occupation||'', cls: ''},
            {name: `directors[${ap2DirectorCount}][other_directorships]`, val: d.other_directorships||'', cls: '', ph: 'None'},
            {name: `directors[${ap2DirectorCount}][public_political_office]`, val: d.public_political_office||'', cls: '', ph: 'None'},
            {name: `directors[${ap2DirectorCount}][email]`, val: d.email||'', cls: '', type: 'email'},
            {name: `directors[${ap2DirectorCount}][phone_number]`, val: d.phone_number||'', cls: '', type: 'tel'},
            {name: `directors[${ap2DirectorCount}][gender]`, val: d.gender||'', cls: '', type: 'select', options: ['', 'Male', 'Female', 'Other']}
          ];
          fields.forEach(f => {
            const td = document.createElement('td');
            let element;
            if (f.type === 'select') {
              element = document.createElement('select');
              element.className = 'form-control form-control-sm' + (f.cls ? ' ' + f.cls : '');
              f.options.forEach(opt => {
                const option = document.createElement('option');
                option.value = opt;
                option.text = opt || 'Select';
                element.appendChild(option);
              });
              element.value = f.val;
            } else {
              element = document.createElement('input');
              element.type = f.type || 'text';
              element.className = 'form-control form-control-sm' + (f.cls ? ' ' + f.cls : '');
              element.value = f.val;
              if (f.ph) element.placeholder = f.ph;
            }
            element.name = f.name;
            element.required = true;
            td.appendChild(element);
            row.appendChild(td);
          });
          const actionTd = document.createElement('td');
          const delBtn = document.createElement('button');
          delBtn.type = 'button'; delBtn.className = 'btn btn-sm btn-outline-danger';
          delBtn.innerHTML = '<i class="ri-delete-bin-line"></i>';
          delBtn.onclick = function() { this.closest('tr').remove(); };
          actionTd.appendChild(delBtn);
          row.appendChild(actionTd);
          document.getElementById('ap2DirectorsRows').appendChild(row);
        });
      }
      if (Array.isArray(draftData.senior_managers) && draftData.senior_managers.length) {
        document.getElementById('ap2SeniorManagerRows').innerHTML = '';
        ap2SmCount = 0;
        draftData.senior_managers.forEach(m => ap2AddSeniorManager(m));
      }
      zmcSyncCountrySelector('ap2_owners_nationality_wrapper');
      if (window.zmcAttachNIDValidation) {
        document.querySelectorAll('.zmc-nid-input').forEach(inp => {
          if (!inp.dataset.nidBound) {
            inp.dataset.nidBound = '1';
            const feedback = document.createElement('div');
            feedback.style.cssText = 'font-size:11px; margin-top:2px;';
            inp.parentElement.appendChild(feedback);
            inp.addEventListener('blur', function() {
              if (!this.value.trim()) { feedback.textContent = ''; feedback.className = ''; return; }
              const result = window.zmcValidateNID(this.value);
              if (result.valid) {
                this.value = result.formatted;
                feedback.textContent = result.message; feedback.className = 'text-success';
                this.classList.remove('is-invalid'); this.classList.add('is-valid');
              } else {
                feedback.textContent = result.message; feedback.className = 'text-danger';
                this.classList.remove('is-valid'); this.classList.add('is-invalid');
              }
            });
          }
        });
      }

      // Show existing uploaded documents with remove buttons
      const existingDocs = @json($draft->documents ?? []);
      const deleteBaseUrl = @json(route('mediahouse.documents.delete', ['document' => '__ID__']));
      if (existingDocs && existingDocs.length) {
        existingDocs.forEach(doc => {
          const container = document.querySelector(`.uploaded-files[data-doc-type="${doc.doc_type}"]`);
          if (!container) return;
          const docName = doc.original_name || doc.doc_type.replace(/_/g, ' ');
          const docSize = doc.size ? ((doc.size / 1024).toFixed(1) + ' KB') : '';
          const deleteUrl = deleteBaseUrl.replace('__ID__', doc.id);
          const isImage = (doc.mime || '').startsWith('image/');
          const iconClass = isImage ? 'ri-image-line' : 'ri-file-text-line';
          const el = document.createElement('div');
          el.className = 'existing-doc-item';
          el.innerHTML = `
            <div class="doc-info">
              <i class="${iconClass}"></i>
              <div>
                <div class="doc-name">${docName}</div>
                <div class="doc-meta">${docSize}</div>
              </div>
            </div>
            <button type="button" class="btn-remove-doc" onclick="zmcRemoveDocument(${doc.id}, this, '${deleteUrl}')">
              <i class="ri-delete-bin-line"></i> Remove
            </button>
          `;
          container.appendChild(el);
        });
      }
    }
    @endif
  });
</script>
@endpush
@endsection
