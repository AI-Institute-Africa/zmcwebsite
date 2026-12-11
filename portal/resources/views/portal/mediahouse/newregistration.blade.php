@extends('layouts.portal')

@section('title', 'New Registration (AP1, AP2 and AP4)')

@section('content')
@unless($formBuilderPreview ?? false)
  @include('portal.partials.existing_documents')
@endunless
<div style="display:none">
  @include('portal.partials.country_selector', ['selectorId' => '_ap1_phone_helper', 'fieldName' => '_ap1_unused', 'fieldLabel' => '', 'isRequired' => false, 'currentValue' => ''])
</div>
<div id="new-registration-page">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold text-dark m-0" style="font-size:18px;">
      New Registration — Mass Media Service (AP1, AP2 and AP4) — Digital Form
    </h4>
  </div>

  @if((isset($returnReasons) && $returnReasons->isNotEmpty()) || filled($draft?->correction_notes) || filled($draft?->proof_review_notes))
  <div class="alert alert-warning border-start border-4 border-warning mb-4" style="background:#fff8e1;">
    <h5 class="fw-bold mb-2"><i class="ri-error-warning-line me-1"></i> Your application was returned for the following reason(s):</h5>
    @foreach($returnReasons ?? collect() as $reason)
    <div class="mb-2 ps-3 border-start border-2 border-secondary" style="border-color:#e0c100!important;">
      <small class="text-muted">{{ $reason->created_at->format('d M Y H:i') }} &mdash; {{ ucfirst(str_replace('_', ' ', $reason->comment_type)) }}</small>
      <p class="mb-0" style="font-size:14px;">{{ $reason->body }}</p>
    </div>
    @endforeach
    @foreach(['Correction requested' => $draft?->correction_notes, 'Payment proof feedback' => $draft?->proof_review_notes] as $reasonTitle => $reasonBody)
      @if(filled($reasonBody) && collect($returnReasons ?? [])->doesntContain(fn ($reason) => trim((string) $reason->body) === trim((string) $reasonBody)))
        <div class="alert alert-warning py-2 mb-2"><strong>{{ $reasonTitle }}:</strong> {{ $reasonBody }}</div>
      @endif
    @endforeach
    <p class="mb-0 mt-2" style="font-size:13px;"><i class="ri-information-line me-1"></i> Please address the issues above before resubmitting your application.</p>
  </div>
  @endif

  <div class="form-container">
    <a href="{{ route('mediahouse.portal') }}" style="display:inline-flex;align-items:center;gap:4px;margin-bottom:10px;font-size:13px;font-weight:700;text-decoration:none;color:inherit;"><i class="ri-arrow-left-line" aria-hidden="true"></i> Back to dashboard</a>
    <div class="form-header">
      <h1>AP1 — Application for Registration of a Mass Media Service</h1>
      <p class="m-0">
        Complete this digital AP1 form and upload required annexures. Ensure all details are accurate.
      </p>
    </div>

    <div class="form-steps-container">
      {{-- PROGRESS --}}
      <div class="step-progress">
        <div class="step-progress-bar">
          <div class="step active" data-step="1">
            <div class="step-number">1</div>
            <div class="step-label">Contact & Organization</div>
          </div>
          <div class="step" data-step="2">
            <div class="step-number">2</div>
            <div class="step-label">Directors & Shareholding</div>
          </div>
          <div class="step" data-step="3">
            <div class="step-number">3</div>
            <div class="step-label">Management</div>
          </div>
          <div class="step" data-step="4">
            <div class="step-number">4</div>
            <div class="step-label">Questions</div>
          </div>
          <div class="step" data-step="5">
            <div class="step-number">5</div>
            <div class="step-label">Uploads</div>
          </div>
          <div class="step" data-step="6">
            <div class="step-number">6</div>
            <div class="step-label">Declaration</div>
          </div>
        </div>
      </div>

      <form id="ap1Form" onsubmit="return false;" enctype="multipart/form-data">
        <input type="hidden" name="registration_scope" id="ap1_registration_scope" value="local">

        {{-- STEP 1 --}}
        <div class="step-content active" id="ap1-step-1">
          <h2 class="step-title">Contact Person Details</h2>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Provide the Contact Person details and Organization details. As on the official AP1 form, do not leave any question blank: where it does not apply, answer "Not applicable" or "Not known".
          </div>

          <div class="alert alert-info mt-3" id="ap1Instructions">
            <div class="fw-bold mb-1"><i class="ri-list-check-2 me-1"></i>Instructions on how to complete this form (Form AP 1, Second Schedule, Section 2)</div>
            <ul class="mb-2 ps-3" style="font-size:13px;">
              <li>Attach annexures wherever necessary.</li>
              <li>Attach a certified copy of a national identity card for each director listed, the mission statement, the in-house code of ethics, the in-house code of conduct for employees (if different from the code of ethics) and the in-house style book.</li>
              <li>Do not leave any question blank or unanswered: where necessary answer "Not applicable" or "Not known".</li>
              <li>All responses in this form and all annexures must be typewritten.</li>
            </ul>
            <div style="font-size:12px;">The completed application and annexures are submitted to: The Executive Secretary, Zimbabwe Media Commission, {{ config('organization.registered_address') }}. Enquiries about this form go to the Chairman at the same address.</div>
          </div>

          {{-- CONTACT PERSON --}}
          <div class="section-card">
            <div class="section-title"><i class="ri-user-3-line me-2"></i>Contact Person Details</div>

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
                <textarea class="form-control" name="contact_address" rows="3" required></textarea>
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
                <div class="form-hint"><i class="ri-map-pin-line"></i> Choose where you will collect your certificate after approval.</div>
              </div>
            </div>
          </div>

          {{-- ORGANIZATION --}}
          <div class="section-card mt-3">
            <div class="section-title"><i class="ri-building-4-line me-2"></i>Organization Details</div>

            {{-- Local Organization Details --}}
            <div class="registration-local-only">
              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Organization Name</label>
                  <input type="text" class="form-control" name="organization_name" id="organization_name" placeholder="Full registered business name">
                </div>
                <div class="form-field">
                  <label class="form-label">Organization Registration Number</label>
                  <input type="text" class="form-control" name="organization_reg_number" id="organization_reg_number" placeholder="e.g. Company Registration Number">
                  <small class="text-muted">If registered with ZIMRA, BIPA, or other regulatory body</small>
                </div>
              </div>

              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Mass Media Type Activity</label>
                  <select class="form-control" name="mass_media_activity" id="mass_media_activity">
                    <option value="">Select</option>
                    <option value="MC">Community Media</option>
                    <option value="MA">Advertising agency as media service</option>
                    <option value="MV">Media service in film and video production</option>
                    <option value="MN">National media service publishing newspaper</option>
                    <option value="DG">Internet base media service</option>
                    <option value="MP">Production house as media service</option>
                    <option value="MS">Media service fitting multiple categories</option>
                  </select>
                </div>
              </div>

              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Head Office Physical Address</label>
                  <textarea class="form-control" name="head_office_address" id="head_office_address" rows="2" placeholder="Full physical address including street, suburb, city"></textarea>
                </div>
              </div>

              <div class="form-row">
                <div class="form-field">
                  <label class="form-label">Postal/Mailing Address</label>
                  <textarea class="form-control" name="postal_address" id="postal_address" rows="2" placeholder="P.O. Box or postal address"></textarea>
                </div>
              </div>
            </div>

            <div class="form-row registration-foreign-only" style="display:none;">
              {{-- Foreign Media Type (Electronic/Print/Both) --}}
              <div class="form-field">
                <label class="form-label required">Media House Type</label>
                <div class="d-flex gap-3 mt-2">
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="foreign_media_type" value="Electronic" id="fmt_electronic">
                    <label class="form-check-label" for="fmt_electronic">Electronic</label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="foreign_media_type" value="Print" id="fmt_print">
                    <label class="form-check-label" for="fmt_print">Print</label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="radio" name="foreign_media_type" value="Both" id="fmt_both">
                    <label class="form-check-label" for="fmt_both">Both</label>
                  </div>
                </div>
              </div>
            </div>

            {{-- Foreign Organization Details --}}
            <div class="registration-foreign-only section-subcard mt-3" style="display:none;">
              <div class="subcard-title"><i class="ri-global-line me-2"></i>Organization Details (Foreign)</div>
              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Organization Name</label>
                  <input type="text" class="form-control" name="org_name" id="org_name">
                </div>
              </div>
              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Address of Head Office</label>
                  <textarea class="form-control" name="org_head_office" id="org_head_office" rows="2"></textarea>
                </div>
              </div>
              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Mailing Address</label>
                  <textarea class="form-control" name="org_mailing_address" id="org_mailing_address" rows="2"></textarea>
                </div>
              </div>
            </div>

            {{-- Foreign Representative Office Details --}}
            <div class="registration-foreign-only section-card mt-3" style="display:none;">
              <div class="section-title"><i class="ri-hotel-line me-2"></i>Representative Office Details</div>
              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Name of Representative Office</label>
                  <input type="text" class="form-control" name="rep_office_name" id="rep_office_name">
                </div>
                <div class="form-field">
                  <label class="form-label required">Email Address</label>
                  <input type="email" class="form-control" name="rep_office_email" id="rep_office_email">
                </div>
              </div>
              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Physical Address</label>
                  <textarea class="form-control" name="rep_office_address" id="rep_office_address" rows="2"></textarea>
                </div>
              </div>
              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Activities Description</label>
                  <textarea class="form-control" name="rep_office_activities" id="rep_office_activities" rows="3"></textarea>
                </div>
              </div>

              <div class="q-block mt-3">
                <label class="form-label required">
                  Will the proposed representative office be owned wholly by the applicant?
                </label>
                <div class="d-flex gap-3">
                  <div class="form-check">
                    <input class="form-check-input wholly-owned-toggle" type="radio" name="rep_office_wholly_owned" value="yes" id="row_yes">
                    <label class="form-check-label" for="row_yes">Yes</label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input wholly-owned-toggle" type="radio" name="rep_office_wholly_owned" value="no" id="row_no">
                    <label class="form-check-label" for="row_no">No</label>
                  </div>
                </div>

                <div id="repOfficeShareholdersSection" class="mt-3" style="display:none;">
                  <label class="form-label mb-2">Shareholders / Members holding 10% or more</label>
                  <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                      <thead>
                        <tr>
                          <th>Name</th>
                          <th style="width:200px;">Share Capital / Voting Rights %</th>
                          <th style="width:70px;">Action</th>
                        </tr>
                      </thead>
                      <tbody id="repOfficeShareholdersRows">
                        {{-- rows injected by JS --}}
                      </tbody>
                    </table>
                  </div>
                  <button type="button" class="btn btn-outline-secondary btn-sm" id="addRepShareholderBtn">
                    <i class="ri-add-line me-1"></i> Add Shareholder
                  </button>
                </div>
              </div>
            </div>

            {{-- Titles published (AP1 question 3) - asked of every applicant --}}
            <div id="radioFields" class="section-subcard">
              <div class="subcard-title"><i class="ri-newspaper-line me-2"></i>Titles Published, Frequency and Circulation</div>
              <p class="text-muted small mb-2">State titles published, their frequency, circulation figures and whether general news or specialised information. Answer "Not applicable" if you publish no titles.</p>

              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Titles Published</label>
                  <input type="text" class="form-control" name="radio_titles_published" id="radio_titles_published">
                </div>
                <div class="form-field">
                  <label class="form-label required">Frequency</label>
                  <input type="text" class="form-control" name="radio_frequency" id="radio_frequency">
                </div>
              </div>

              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Circulation Figures</label>
                  <input type="text" class="form-control" name="radio_circulation_figures" id="radio_circulation_figures">
                </div>
                <div class="form-field">
                  <label class="form-label required">General News</label>
                  <select class="form-control" name="radio_general_news" id="radio_general_news">
                    <option value="">Select</option>
                    <option value="yes">Yes</option>
                    <option value="no">No</option>
                  </select>
                </div>
              </div>

              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Specialized Information</label>
                  <select class="form-control" name="radio_specialized_info" id="radio_specialized_info">
                    <option value="">Select</option>
                    <option value="yes">Yes</option>
                    <option value="no">No</option>
                  </select>
                </div>
                <div class="form-field">
                  <label class="form-label">Give Details</label>
                  <input type="text" class="form-control" name="radio_specialized_details" id="radio_specialized_details" placeholder="Provide details (if applicable)">
                </div>
              </div>
            </div>

            {{-- Other activity field --}}
            <div id="otherActivityField" class="section-subcard" style="display:none;">
              <div class="subcard-title"><i class="ri-edit-2-line me-2"></i>Other Activity</div>
              <div class="form-row">
                <div class="form-field">
                  <label class="form-label required">Specify Other Activity</label>
                  <input type="text" class="form-control" name="mass_media_activity_other" id="mass_media_activity_other">
                </div>
              </div>
            </div>
          </div>
        </div>

        {{-- STEP 2 --}}
        <div class="step-content" id="ap1-step-2">
          <h3 class="step-title">Directors and Shareholding</h3>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Add each Director / Shareholder row. Use “Add Director” if there are multiple.
          </div>

          <div class="table-responsive">
            <table class="table table-bordered align-middle">
              <thead>
                <tr>
                  <th style="min-width:140px;">Name</th>
                  <th style="min-width:140px;">Surname</th>
                  <th style="min-width:220px;">Address</th>
                  <th style="min-width:160px;">Occupation</th>
                  <th style="min-width:160px;">Nationality</th>
                  <th style="min-width:180px;">ID / Passport Number</th>
                  <th style="min-width:140px;">Email</th>
                  <th style="min-width:140px;">Phone Number</th>
                  <th style="min-width:100px;">Gender</th>
                  <th style="min-width:140px;">Shareholding %</th>

                  <th style="min-width:180px;">Other Directorships?</th>
                  <th style="min-width:240px;">Companies Concerned</th>

                  <th style="min-width:200px;">Public/Political Office?</th>
                  <th style="min-width:240px;">Public/Political Details</th>

                  <th style="min-width:180px;">Other Shareholdings?</th>
                  <th style="min-width:240px;">Other Shareholdings (Specify)</th>

                  <th style="min-width:260px;">Owns/licensed under Broadcasting Act?</th>
                  <th style="min-width:260px;">Owns/licensed under Postal & Telecom Act?</th>
                  <th style="min-width:220px;">Owns/Shareholding in Advertising Agency?</th>

                  <th style="width:70px;">Action</th>
                </tr>
              </thead>
              <tbody id="directorsRows">
                {{-- rows injected by JS --}}
              </tbody>
            </table>
          </div>

          <button type="button" class="btn btn-outline-secondary btn-sm" id="addDirectorRowBtn">
            <i class="ri-add-line me-1"></i> Add Director
          </button>

          <div class="section-card mt-4">
            <div class="section-title"><i class="ri-pie-chart-line me-2"></i>Shareholding Structure</div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required" for="shareholding_structure">Indicate shareholding structure (including the nationality of shareholders)</label>
                <textarea class="form-control" id="shareholding_structure" name="shareholding_structure" rows="3" required placeholder="Include shareholders who are not directors. Write 'Not applicable' if none."></textarea>
              </div>
            </div>
          </div>

          <div class="section-card mt-3">
            <div class="section-title"><i class="ri-links-line me-2"></i>Applicant's Other Interests</div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required" for="applicant_other_media_shareholding">Shareholding, if any, in any other mass media service or news agency</label>
                <textarea class="form-control" id="applicant_other_media_shareholding" name="applicant_other_media_shareholding" rows="2" required placeholder="Not applicable"></textarea>
              </div>
              <div class="form-field">
                <label class="form-label required" for="applicant_broadcasting_shareholding">Shareholding in, or ownership of, a person licensed under the Broadcasting Services Act [Chapter 12:06]</label>
                <textarea class="form-control" id="applicant_broadcasting_shareholding" name="applicant_broadcasting_shareholding" rows="2" required placeholder="Not applicable"></textarea>
              </div>
            </div>
            <div class="form-row">
              <div class="form-field">
                <label class="form-label required" for="applicant_telecom_shareholding">Shareholding in, or ownership of, a person licensed under the Postal and Telecommunications Act [Chapter 12:05]</label>
                <textarea class="form-control" id="applicant_telecom_shareholding" name="applicant_telecom_shareholding" rows="2" required placeholder="Not applicable"></textarea>
              </div>
              <div class="form-field">
                <label class="form-label required" for="applicant_advertising_shareholding">Shareholding in, or ownership of, any advertising agency</label>
                <textarea class="form-control" id="applicant_advertising_shareholding" name="applicant_advertising_shareholding" rows="2" required placeholder="Not applicable"></textarea>
              </div>
            </div>
          </div>
        </div>

        {{-- STEP 3 --}}
        <div class="step-content" id="ap1-step-3">
          <h3 class="step-title">Management</h3>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Provide the Chief Executive Officer details, Senior Manager rows, and Editor details if applicable.
          </div>

          <div class="section-card">
            <div class="section-title"><i class="ri-user-star-line me-2"></i>Chief Executive Officer</div>

            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Name</label>
                <input type="text" class="form-control" name="ceo_name" required>
              </div>
              <div class="form-field">
                <label class="form-label required">Surname</label>
                <input type="text" class="form-control" name="ceo_surname" required>
              </div>
            </div>

            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Nationality</label>
                <input type="text" class="form-control" name="ceo_nationality" required>
              </div>
              <div class="form-field">
                <label class="form-label required">Qualifications</label>
                <input type="text" class="form-control" name="ceo_qualifications" required>
              </div>
            </div>

            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Address</label>
                <input type="text" class="form-control" name="ceo_address" required>
              </div>
            </div>

            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Experience</label>
                <textarea class="form-control" name="ceo_experience" rows="3" required></textarea>
              </div>
            </div>
          </div>

          <div class="section-card mt-3">
            <div class="section-title"><i class="ri-team-line me-2"></i>Senior Managers</div>

            <div class="table-responsive">
              <table class="table table-bordered align-middle">
                <thead>
                  <tr>
                    <th style="min-width:160px;">Name</th>
                    <th style="min-width:160px;">Surname</th>
                    <th style="min-width:220px;">Address</th>
                    <th style="min-width:160px;">Nationality</th>
                    <th style="min-width:240px;">Qualifications</th>
                    <th style="width:70px;">Action</th>
                  </tr>
                </thead>
                <tbody id="seniorManagersRows">
                  {{-- rows injected by JS --}}
                </tbody>
              </table>
            </div>

            <button type="button" class="btn btn-outline-secondary btn-sm" id="addSeniorManagerBtn">
              <i class="ri-add-line me-1"></i> Add Senior Manager
            </button>
          </div>

          <div class="section-card mt-3">
            <div class="section-title"><i class="ri-edit-line me-2"></i>Editor</div>

            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Name</label>
                <input type="text" class="form-control" name="editor_name" required>
              </div>
              <div class="form-field">
                <label class="form-label required">Surname</label>
                <input type="text" class="form-control" name="editor_surname" required>
              </div>
            </div>

            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Email</label>
                <input type="email" class="form-control" name="editor_email" required>
              </div>
              <div class="form-field">
                <label class="form-label required">Phone Number</label>
                <input type="tel" class="form-control" name="editor_phone_number" required>
              </div>
            </div>

            <div class="form-row">
              <div class="form-field">
                <label class="form-label required">Gender</label>
                <select class="form-control" name="editor_gender" required>
                  <option value="">Select</option>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                  <option value="Other">Other</option>
                </select>
              </div>
              <div class="form-field">
                <label class="form-label required">Address</label>
                <input type="text" class="form-control" name="editor_address" required>
              </div>
            </div>
          </div>
        </div>

        {{-- STEP 4 --}}
        <div class="step-content" id="ap1-step-4">
          <h3 class="step-title">Questions</h3>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Answer all questions. Provide details if you select “Yes”.
          </div>

          <div class="section-card">
            <div class="section-title"><i class="ri-questionnaire-line me-2"></i>Compliance Questions</div>

            <div class="q-block">
              <label class="form-label required">
                Has the applicant or any of its directors ever been convicted of any offence within or outside Zimbabwe?
              </label>
              <div class="d-flex gap-3">
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="q_convicted" value="yes" required>
                  <label class="form-check-label">Yes</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="q_convicted" value="no" required>
                  <label class="form-check-label">No</label>
                </div>
              </div>
              <div class="mt-2">
                <label class="form-label">If yes, provide details</label>
                <textarea class="form-control" name="q_convicted_details" rows="2"></textarea>
              </div>
            </div>

            <hr>

            <div class="q-block">
              <label class="form-label required">
                Has applicant or any of its directors failed to satisfy within one year any judgment debt issued in Zimbabwe or elsewhere?
              </label>
              <div class="d-flex gap-3">
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="q_judgment_debt" value="yes" required>
                  <label class="form-check-label">Yes</label>
                </div>
                <div class="form-check">
                  <input class="form-check-input" type="radio" name="q_judgment_debt" value="no" required>
                  <label class="form-check-label">No</label>
                </div>
              </div>
              <div class="mt-2">
                <label class="form-label">If yes, provide details</label>
                <textarea class="form-control" name="q_judgment_debt_details" rows="2"></textarea>
              </div>
            </div>

            <hr>

            <div class="q-block">
              <label class="form-label required">Has applicant or any of its directors ever:</label>

              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label required">(a) been adjudged insolvent by a court, in Zimbabwe or elsewhere?</label>
                  <select class="form-control" name="q_insolvent_a" required>
                    <option value="">Select</option>
                    <option value="yes">Yes</option>
                    <option value="no">No</option>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label required">(b) been served with an insolvency petition within the last 10 years?</label>
                  <select class="form-control" name="q_insolvent_b" required>
                    <option value="">Select</option>
                    <option value="yes">Yes</option>
                    <option value="no">No</option>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label required">(c) made any compromise with his/her creditors?</label>
                  <select class="form-control" name="q_insolvent_c" required>
                    <option value="">Select</option>
                    <option value="yes">Yes</option>
                    <option value="no">No</option>
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label required">(d) been declared insolvent?</label>
                  <select class="form-control" name="q_insolvent_d" required>
                    <option value="">Select</option>
                    <option value="yes">Yes</option>
                    <option value="no">No</option>
                  </select>
                </div>
              </div>

              <div class="mt-3">
                <label class="form-label">If the answer to any of these questions is yes, provide details</label>
                <textarea class="form-control" name="q_insolvent_details" rows="3"></textarea>
              </div>
            </div>

            <hr>

            <div class="q-block">
              <label class="form-label">Provide any other information relevant to evaluating the merits of the application</label>
              <textarea class="form-control" name="other_relevant_info" rows="4" placeholder="Optional details..."></textarea>
            </div>

          </div>
        </div>

        @include('portal.partials.custom_form_fields', ['customFormType' => 'ap1', 'customFieldStep' => null])

        {{-- STEP 5 --}}
        <div class="step-content" id="ap1-step-5">
          <h3 class="step-title">Uploads / Annexures</h3>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Upload all required annexures. Ensure scans are clear and readable.
          </div>

          <div class="row g-3">
            @php
              $docs = [
                ['key'=>'directors_ids', 'label'=>'1. Certified copy of a national identity card for each director listed', 'required'=>true, 'hint'=>'Combine into one PDF if possible'],
                ['key'=>'mission_statement', 'label'=>'2. Mission statement', 'required'=>true],
                ['key'=>'code_of_ethics', 'label'=>'3. In-house code of ethics', 'required'=>true],
                ['key'=>'code_of_conduct', 'label'=>'4. In-house code of conduct for employees', 'required'=>true],
                ['key'=>'style_book', 'label'=>'5. In-house style book', 'required'=>true],
                ['key'=>'certificate_of_incorporation', 'label'=>'6. Certificate of incorporation', 'required'=>true],
                ['key'=>'cr7_cr14', 'label'=>'7. CR7/CR14', 'required'=>true],
                ['key'=>'editorial_charter', 'label'=>'8. Editorial Charter', 'required'=>true],
                ['key'=>'balance_sheet_3yr', 'label'=>'9. Balance sheet for 3 years', 'required'=>true],
                ['key'=>'memorandum_of_association', 'label'=>'10. Memorandum of Association', 'required'=>true],
                ['key'=>'market_analysis', 'label'=>'11. Market Analysis', 'required'=>true],
                ['key'=>'cashflow_projection_3yr', 'label'=>'12. Cashflow Projection for the next 3 years', 'required'=>true],
                ['key'=>'journalist_list', 'label'=>'13. List of names and addresses of media practitioners employed in the representative office', 'required'=>false, 'hint'=>'Required for Foreign Media Houses'],
              ];
            @endphp

            @foreach($docs as $d)
              <div class="col-12 col-lg-6 {{ $d['key'] === 'journalist_list' ? 'registration-foreign-only' : '' }}" @if($d['key'] === 'journalist_list') style="display:none;" @endif>
                <div class="form-field">
                  <label class="form-label {{ $d['required'] ? 'required' : '' }}">{{ $d['label'] }}</label>
                  <div class="upload-area">
                    <i class="ri-folder-upload-line"></i>
                    <h4>Upload File</h4>
                    <p class="m-0">{{ $d['hint'] ?? 'PDF/JPG/PNG/ZIP' }}</p>
                    <input
                      type="file"
                      name="documents[{{ $d['key'] }}]"
                      data-doc-type="{{ $d['key'] }}"
                      accept=".pdf,.jpg,.jpeg,.png,.zip"
                      style="display:none;"
                      {{ $d['required'] ? 'required' : '' }}
                    >
                    <button type="button" class="upload-btn">Choose File</button>
                  </div>
                  <div class="uploaded-files" data-doc-type="{{ $d['key'] }}"></div>
                </div>
              </div>
            @endforeach
          </div>
        </div>

        {{-- STEP 6 --}}
        <div class="step-content" id="ap1-step-6">
          <h3 class="step-title">Declaration</h3>
          <div class="current-step-info">
            <i class="ri-information-line me-2"></i>
            Tick the declaration to confirm the information is true and complete.
          </div>

          <div class="alert alert-warning mt-3">
            <h4 class="mb-2"><i class="ri-file-text-line me-2"></i>DECLARATION</h4>
            <p class="mb-2">I declare that all the information given above, to the best of my knowledge is true and complete.</p>

            <div class="row g-2 mb-2">
              <div class="col-md-8">
                <label class="form-label required" for="ap1SignatoryName">Signature of Applicant (full name of the person signing)</label>
                <input type="text" class="form-control" id="ap1SignatoryName" name="declaration_signatory" maxlength="150" required>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="ap1DeclDate">Date</label>
                <input type="text" class="form-control" id="ap1DeclDate" value="{{ now()->format('d M Y') }}" readonly>
              </div>
            </div>

            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" id="ap1Agree" name="declaration_agreed" required>
              <label class="form-check-label fw-semibold" for="ap1Agree">
                I agree to the declaration. I accept the <a href="{{ rtrim(config('app.website_url'), '/') }}/data-protection" target="_blank" rel="noopener">Data Protection Policy</a> and <a href="{{ rtrim(config('app.website_url'), '/') }}/cybersecurity" target="_blank" rel="noopener">Cybersecurity Policy</a>.
              </label>
            </div>
          </div>
        </div>

        {{-- BUTTONS --}}
        <div class="form-buttons">
          <div>
            <button type="button" class="btn btn-secondary" id="ap1PrevBtn">
              <i class="ri-arrow-left-line"></i> Previous
            </button>

            <button type="button" class="btn btn-outline-secondary ms-2" id="ap1SaveDraftBtn">
              <i class="ri-save-line"></i> Save Draft
            </button>
          </div>

          <button type="button" class="btn btn-primary" id="ap1NextBtn">
            Next <i class="ri-arrow-right-line"></i>
          </button>
        </div>
      </form>
    </div>
  </div>

  {{-- REVIEW MODAL --}}
  <div class="modal fade" id="ap1ReviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="ri-file-search-line me-2"></i>Review Your Registration</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" id="ap1ReviewContent"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Edit Application</button>
          <button type="button" class="btn btn-primary" id="ap1ConfirmSubmitBtn">
            <i class="ri-send-plane-line me-2"></i>Confirm & Submit
          </button>
        </div>
      </div>
    </div>
  </div>

</div>
@endsection

@push('scripts')
<script>
  let ap1Step = 1;
  const csrfToken = '{{ csrf_token() }}';

  const ap1SelectedDocs = {};
  const ap1ObjectUrls = [];

  function escapeHtml(str) {
    return String(str ?? '')
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');
  }

  function checkRequestSize(formData) {
    let totalSize = 0;
    for (let pair of formData.entries()) {
      if (pair[1] instanceof File) {
        totalSize += pair[1].size;
      } else {
        totalSize += (pair[1].length || 0);
      }
    }
    // Keep the browser payload below the server's 50 MB request limit,
    // while allowing the required supporting documents to be submitted together.
    const maxPostSize = 45 * 1024 * 1024;
    if (totalSize > maxPostSize) {
      alert(`The total size of your files (${(totalSize / 1024 / 1024).toFixed(2)}MB) exceeds the server limit (approx 8MB). Please reduce file sizes or upload fewer documents at a time.`);
      return false;
    }
    return true;
  }

  // ===== Step UI =====
  function ap1UpdateSteps() {
    const steps = document.querySelectorAll('#new-registration-page .step');
    const contents = document.querySelectorAll('#new-registration-page .step-content');

    steps.forEach(s => {
      const n = parseInt(s.dataset.step, 10);
      s.classList.remove('active','completed');
      const num = s.querySelector('.step-number');

      if (n < ap1Step) {
        s.classList.add('completed');
        if (num) num.innerHTML = '<i class="ri-check-line"></i>';
      } else {
        if (num) num.textContent = String(n);
      }

      if (n === ap1Step) s.classList.add('active');
    });

    contents.forEach(c => c.classList.remove('active'));
    document.getElementById('ap1-step-' + ap1Step)?.classList.add('active');

    const prev = document.getElementById('ap1PrevBtn');
    const next = document.getElementById('ap1NextBtn');

    if (prev) prev.style.display = (ap1Step === 1) ? 'none' : 'inline-block';
    if (next) next.innerHTML = (ap1Step === 6)
      ? 'Review & Submit <i class="ri-file-search-line"></i>'
      : 'Next <i class="ri-arrow-right-line"></i>';
  }

  function ap1ValidateStep() {
    const active = document.getElementById('ap1-step-' + ap1Step);
    if (!active) return true;

    // validate required fields inside visible step
    const required = active.querySelectorAll('[required]');
    for (const el of required) {
      if (el.type === 'file') continue;
      if (el.type === 'checkbox' && !el.checked) { alert('Please agree to the declaration.'); el.focus(); return false; }
      if (!String(el.value || '').trim()) { alert('Please fill in all required fields.'); el.focus(); return false; }
    }

    // files required on Step 5
    if (ap1Step === 5) {
      if (window.zmcFileProblem) {
        for (const f of active.querySelectorAll('input[type="file"]')) {
          if (f.files && f.files[0]) {
            const problem = window.zmcFileProblem(f);
            if (problem) { alert(problem); f.focus(); return false; }
          }
        }
      }
      const scope = document.getElementById('ap1_registration_scope')?.value;
      const files = active.querySelectorAll('input[type="file"][required]');
      for (const f of files) {
        if (!f.files || !f.files[0]) { alert('Please upload all required annexures.'); return false; }
      }
      
      // Journalist list is required for Foreign Media
      if (scope === 'foreign') {
        const jList = document.querySelector('input[name="documents[journalist_list]"]');
        if (jList && (!jList.files || !jList.files[0])) {
          alert('Foreign Media Houses must upload the list of media practitioners.');
          return false;
        }
      }
    }

    return true;
  }

  // ===== Dynamic Activity (Radio + Other) =====
  function applyActivityVisibility() {
    const activity = document.getElementById('mass_media_activity')?.value;

    const radioWrap = document.getElementById('radioFields');
    const otherWrap = document.getElementById('otherActivityField');

    const radioRequiredIds = [
      'radio_titles_published','radio_frequency','radio_circulation_figures','radio_general_news','radio_specialized_info'
    ];

    // Titles / circulation are asked of every applicant (AP1 question 3).
    if (radioWrap) radioWrap.style.display = '';
    if (otherWrap) otherWrap.style.display = (activity === 'Other') ? '' : 'none';

    // Required toggles for radio
    radioRequiredIds.forEach(id => {
      const el = document.getElementById(id);
      if (!el) return;
      el.setAttribute('required','required');
    });

    // Required toggle for other
    const otherEl = document.getElementById('mass_media_activity_other');
    if (otherEl) {
      if (activity === 'Other') otherEl.setAttribute('required','required');
      else otherEl.removeAttribute('required');
    }
  }

  // ===== Scope Visibility (AP1 is always local) =====
  function applyScopeVisibility() {
    document.querySelectorAll('.registration-local-only').forEach(el => el.style.display = 'block');
    document.querySelectorAll('.registration-foreign-only').forEach(el => el.style.display = 'none');
    document.querySelectorAll('input[name="foreign_media_type"]').forEach(r => r.removeAttribute('required'));
    document.querySelectorAll('input[name="rep_office_wholly_owned"]').forEach(r => r.removeAttribute('required'));
  }

  function applyWhollyOwnedVisibility() {
    const val = document.querySelector('input[name="rep_office_wholly_owned"]:checked')?.value;
    const section = document.getElementById('repOfficeShareholdersSection');
    if (section) section.style.display = (val === 'no') ? 'block' : 'none';
    
    // Manage required for repeater if visible
    const inputs = section?.querySelectorAll('input');
    inputs?.forEach(input => {
        if (val === 'no') input.setAttribute('required', 'required');
        else input.removeAttribute('required');
    });
  }

  // ===== Repeaters =====
  let directorIdx = 0;
  function directorRowHtml(i) {
    return `
      <tr data-row="${i}">
        <td><input class="form-control" name="directors[name][]" required></td>
        <td><input class="form-control" name="directors[surname][]" required></td>
        <td><input class="form-control" name="directors[address][]" required></td>
        <td><input class="form-control" name="directors[occupation][]" required></td>
        <td><input class="form-control" name="directors[nationality][]" required></td>
        <td><input class="form-control" name="directors[id_number][]" autocomplete="off" required></td>
        <td><input class="form-control" type="email" name="directors[email][]" required></td>
        <td><input class="form-control" type="tel" name="directors[phone_number][]" required></td>
        <td><select class="form-control" name="directors[gender][]" required><option value="">Select</option><option value="Male">Male</option><option value="Female">Female</option><option value="Other">Other</option></select></td>
        <td><input class="form-control" type="number" name="directors[shareholding_percent][]" min="0" max="100" step="0.01" required></td>

        <td>
          <select class="form-control director-toggle" data-target="directorships_${i}" name="directors[other_directorships][]" required>
            <option value="">Select</option>
            <option value="no">No</option>
            <option value="yes">Yes</option>
          </select>
        </td>
        <td>
          <input class="form-control director-dependent" id="directorships_${i}" name="directors[companies_concerned][]" placeholder="If yes, specify">
        </td>

        <td>
          <select class="form-control director-toggle" data-target="publicoffice_${i}" name="directors[public_political_office][]" required>
            <option value="">Select</option>
            <option value="no">No</option>
            <option value="yes">Yes</option>
          </select>
        </td>
        <td>
          <input class="form-control director-dependent" id="publicoffice_${i}" name="directors[public_political_details][]" placeholder="If yes, provide details">
        </td>

        <td>
          <select class="form-control director-toggle" data-target="othershare_${i}" name="directors[other_shareholdings][]" required>
            <option value="">Select</option>
            <option value="no">No</option>
            <option value="yes">Yes</option>
          </select>
        </td>
        <td>
          <input class="form-control director-dependent" id="othershare_${i}" name="directors[other_shareholdings_details][]" placeholder="If yes, specify">
        </td>

        <td>
          <select class="form-control" name="directors[broadcasting_act_shareholding][]" required>
            <option value="">Select</option>
            <option value="no">No</option>
            <option value="yes">Yes</option>
          </select>
        </td>
        <td>
          <select class="form-control" name="directors[postal_telecom_act_shareholding][]" required>
            <option value="">Select</option>
            <option value="no">No</option>
            <option value="yes">Yes</option>
          </select>
        </td>
        <td>
          <select class="form-control" name="directors[advertising_agency_shareholding][]" required>
            <option value="">Select</option>
            <option value="no">No</option>
            <option value="yes">Yes</option>
          </select>
        </td>

        <td class="text-center">
          <button type="button" class="btn btn-light btn-sm remove-row"><i class="ri-close-line"></i></button>
        </td>
      </tr>
    `;
  }

  function addDirectorRow() {
    const tbody = document.getElementById('directorsRows');
    if (!tbody) return;
    directorIdx++;
    tbody.insertAdjacentHTML('beforeend', directorRowHtml(directorIdx));
    wireRowActions();
    applyDirectorDependencies(); // keep consistent
  }

  let smIdx = 0;
  function seniorManagerRowHtml(i) {
    return `
      <tr data-row="${i}">
        <td><input class="form-control" name="senior_managers[name][]" required></td>
        <td><input class="form-control" name="senior_managers[surname][]" required></td>
        <td><input class="form-control" name="senior_managers[address][]" required></td>
        <td><input class="form-control" name="senior_managers[nationality][]" required></td>
        <td><input class="form-control" name="senior_managers[qualifications][]" required></td>
        <td class="text-center">
          <button type="button" class="btn btn-light btn-sm remove-row"><i class="ri-close-line"></i></button>
        </td>
      </tr>
    `;
  }

  function addSeniorManagerRow() {
    const tbody = document.getElementById('seniorManagersRows');
    if (!tbody) return;
    smIdx++;
    tbody.insertAdjacentHTML('beforeend', seniorManagerRowHtml(smIdx));
    wireRowActions();
  }

  let repShareIdx = 0;
  function repShareholderRowHtml(i) {
    return `
      <tr data-row="${i}">
        <td><input class="form-control" name="rep_office_shareholders[name][]" required></td>
        <td><input class="form-control" type="number" name="rep_office_shareholders[percent][]" min="0" max="100" step="0.01" required></td>
        <td class="text-center">
          <button type="button" class="btn btn-light btn-sm remove-row"><i class="ri-close-line"></i></button>
        </td>
      </tr>
    `;
  }

  function addRepShareholderRow() {
    const tbody = document.getElementById('repOfficeShareholdersRows');
    if (!tbody) return;
    repShareIdx++;
    tbody.insertAdjacentHTML('beforeend', repShareholderRowHtml(repShareIdx));
    wireRowActions();
  }

  function wireRowActions() {
    document.querySelectorAll('.remove-row').forEach(btn => {
      btn.onclick = (e) => {
        const tr = e.currentTarget.closest('tr');
        if (tr) tr.remove();
      };
    });

    document.querySelectorAll('.director-toggle').forEach(sel => {
      sel.onchange = applyDirectorDependencies;
    });
  }

  function applyDirectorDependencies() {
    document.querySelectorAll('.director-toggle').forEach(sel => {
      const targetId = sel.dataset.target;
      const target = document.getElementById(targetId);
      if (!target) return;

      if (sel.value === 'yes') {
        target.removeAttribute('disabled');
      } else {
        target.value = '';
        target.setAttribute('disabled', 'disabled');
      }
    });
  }

  // ===== Upload UI + Preview storage =====
  function ap1SetupUploads() {
    document.querySelectorAll('#new-registration-page .upload-btn').forEach(btn => {
      btn.addEventListener('click', function() {
        const input = this.parentElement.querySelector('input[type="file"]');
        if (input) input.click();
      });
    });

    document.querySelectorAll('#new-registration-page .upload-area input[type="file"]').forEach(input => {
      input.addEventListener('change', function() {
        const file = this.files && this.files[0];
        const docType = this.dataset.docType;

        if (docType) ap1SelectedDocs[docType] = file || null;

        const area = this.closest('.upload-area');
        const list = area?.parentElement?.querySelector('.uploaded-files');

        if (area) {
          if (file) {
            area.style.borderColor = '#10b981';
            area.style.backgroundColor = 'rgba(16, 185, 129, 0.05)';
          } else {
            area.style.borderColor = '';
            area.style.backgroundColor = '';
          }
        }

        if (list) {
          if (!file) { list.innerHTML = ''; return; }

          const fileName = file.name.length > 32 ? file.name.slice(0, 32) + '...' : file.name;
          const size = (file.size / 1024).toFixed(1) + ' KB';

          list.innerHTML = `
            <div class="uploaded-file d-flex align-items-center justify-content-between p-2 border rounded mb-2">
              <div class="d-flex align-items-center gap-2">
                <i class="ri-file-text-line file-icon"></i>
                <div>
                  <div class="file-name fw-semibold" style="font-size:13px;">${escapeHtml(fileName)}</div>
                  <div class="file-size text-muted" style="font-size:11px;">${escapeHtml(size)}</div>
                </div>
              </div>
              <button type="button" class="btn btn-sm btn-light">Remove</button>
            </div>
          `;

          list.querySelector('button')?.addEventListener('click', () => {
            input.value = '';
            if (docType) ap1SelectedDocs[docType] = null;
            list.innerHTML = '';
            if (area) { area.style.borderColor = ''; area.style.backgroundColor = ''; }
          });
        }
      });
    });
  }

  // ===== Collect Form Data (Text only) =====
  function getFormData() {
    const formData = {};
    const inputs = document.querySelectorAll('#ap1Form input, #ap1Form select, #ap1Form textarea');

    inputs.forEach(input => {
      if (input.type === 'file') return;
      if (!input.name && !input.id) return;

      const key = input.name || input.id;

      // radio handling
      if (input.type === 'radio') {
        if (input.checked) formData[key] = input.value;
        return;
      }

      // checkbox
      if (input.type === 'checkbox') {
        formData[key] = input.checked;
        return;
      }

      formData[key] = input.value;
    });

    // Foreign specific: get radio values manually for safety
    formData.foreign_media_type = document.querySelector('input[name="foreign_media_type"]:checked')?.value || null;
    formData.rep_office_wholly_owned = document.querySelector('input[name="rep_office_wholly_owned"]:checked')?.value || null;

    // Directors table -> structured array
    formData.directors = [];
    const directorRows = document.querySelectorAll('#directorsRows tr');
    directorRows.forEach(tr => {
      const row = {
        name: tr.querySelector('[name="directors[name][]"]')?.value || '',
        surname: tr.querySelector('[name="directors[surname][]"]')?.value || '',
        address: tr.querySelector('[name="directors[address][]"]')?.value || '',
        occupation: tr.querySelector('[name="directors[occupation][]"]')?.value || '',
        nationality: tr.querySelector('[name="directors[nationality][]"]')?.value || '',
        id_number: tr.querySelector('[name="directors[id_number][]"]')?.value || '',
        email: tr.querySelector('[name="directors[email][]"]')?.value || '',
        phone_number: tr.querySelector('[name="directors[phone_number][]"]')?.value || '',
        gender: tr.querySelector('[name="directors[gender][]"]')?.value || '',
        shareholding_percent: tr.querySelector('[name="directors[shareholding_percent][]"]')?.value || '',

        other_directorships: tr.querySelector('[name="directors[other_directorships][]"]')?.value || '',
        companies_concerned: tr.querySelector('[name="directors[companies_concerned][]"]')?.value || '',

        public_political_office: tr.querySelector('[name="directors[public_political_office][]"]')?.value || '',
        public_political_details: tr.querySelector('[name="directors[public_political_details][]"]')?.value || '',

        other_shareholdings: tr.querySelector('[name="directors[other_shareholdings][]"]')?.value || '',
        other_shareholdings_details: tr.querySelector('[name="directors[other_shareholdings_details][]"]')?.value || '',

        broadcasting_act_shareholding: tr.querySelector('[name="directors[broadcasting_act_shareholding][]"]')?.value || '',
        postal_telecom_act_shareholding: tr.querySelector('[name="directors[postal_telecom_act_shareholding][]"]')?.value || '',
        advertising_agency_shareholding: tr.querySelector('[name="directors[advertising_agency_shareholding][]"]')?.value || '',
      };

      const hasAny = Object.values(row).some(v => String(v).trim() !== '');
      if (hasAny) formData.directors.push(row);
    });

    // Senior managers -> structured array
    formData.senior_managers = [];
    const smRows = document.querySelectorAll('#seniorManagersRows tr');
    smRows.forEach(tr => {
      const row = {
        name: tr.querySelector('[name="senior_managers[name][]"]')?.value || '',
        surname: tr.querySelector('[name="senior_managers[surname][]"]')?.value || '',
        address: tr.querySelector('[name="senior_managers[address][]"]')?.value || '',
        nationality: tr.querySelector('[name="senior_managers[nationality][]"]')?.value || '',
        qualifications: tr.querySelector('[name="senior_managers[qualifications][]"]')?.value || '',
      };
      const hasAny = Object.values(row).some(v => String(v).trim() !== '');
      if (hasAny) formData.senior_managers.push(row);
    });

    // Representative Office Shareholders
    formData.rep_office_shareholders = [];
    const repRows = document.querySelectorAll('#repOfficeShareholdersRows tr');
    repRows.forEach(tr => {
      const row = {
        name: tr.querySelector('[name="rep_office_shareholders[name][]"]')?.value || '',
        percent: tr.querySelector('[name="rep_office_shareholders[percent][]"]')?.value || '',
      };
      if (row.name || row.percent) formData.rep_office_shareholders.push(row);
    });

    return formData;
  }

  // ===== Review (with file previews) =====
  function buildDocsPreviewHtml() {
    const entries = Object.keys(ap1SelectedDocs).map(docType => {
      const file = ap1SelectedDocs[docType];
      if (!file) return '';

      const safeName = escapeHtml(file.name);
      const ext = (file.name.split('.').pop() || '').toLowerCase();
      const mime = (file.type || '').toLowerCase();

      let preview = `<div class="text-muted small">Preview not available</div>`;
      if (ext === 'pdf' || mime.includes('pdf')) {
        const url = URL.createObjectURL(file);
        ap1ObjectUrls.push(url);
        preview = `
          <div class="border rounded overflow-hidden" style="height:420px;">
            <iframe src="${url}" style="width:100%;height:100%;border:0;"></iframe>
          </div>
        `;
      } else if (mime.startsWith('image/')) {
        const url = URL.createObjectURL(file);
        ap1ObjectUrls.push(url);
        preview = `
          <div class="border rounded p-2">
            <img src="${url}" alt="${safeName}" style="max-width:100%;height:auto;">
          </div>
        `;
      } else if (ext === 'zip') {
        preview = `<div class="alert alert-light border mb-0">ZIP file attached (cannot preview). (${safeName})</div>`;
      }

      return `
        <div class="mb-4">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="fw-semibold">${escapeHtml(docType.replaceAll('_',' ').toUpperCase())}</div>
            <div class="small text-muted">${safeName}</div>
          </div>
          ${preview}
        </div>
      `;
    }).join('');

    if (!entries.trim()) {
      return `<div class="alert alert-danger border mb-0"><i class="ri-error-warning-line me-2"></i>No documents have been uploaded.</div>`;
    }

    return entries;
  }

  function showReviewModal() {
    const fd = getFormData();

    const scope = (fd.registration_scope === 'foreign') ? 'Foreign Media House' : 'Local Media House';
    const regionValue = document.querySelector('select[name="collection_region"]')?.value || '';
    const regionText = regionValue ? regionValue.charAt(0).toUpperCase() + regionValue.slice(1).toLowerCase() : '-';

    const directorsHtml = (fd.directors || []).length ? `
      <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle">
          <thead>
            <tr>
              <th>#</th><th>Name</th><th>Surname</th><th>Nationality</th><th>ID / Passport</th><th>Occupation</th><th>Email</th><th>Phone</th><th>Gender</th><th>%</th>
              <th>Other Directorships</th><th>Public/Political Office</th><th>Other Shareholdings</th>
              <th>Broadcasting Act</th><th>Postal/Telecom Act</th><th>Advertising Agency</th>
            </tr>
          </thead>
          <tbody>
            ${(fd.directors || []).map((d,i)=>`
              <tr>
                <td>${i+1}</td>
                <td>${escapeHtml(d.name||'-')}</td>
                <td>${escapeHtml(d.surname||'-')}</td>
                <td>${escapeHtml(d.nationality||'-')}</td>
                <td>${escapeHtml(d.id_number||'-')}</td>
                <td>${escapeHtml(d.occupation||'-')}</td>
                <td>${escapeHtml(d.email||'-')}</td>
                <td>${escapeHtml(d.phone_number||'-')}</td>
                <td>${escapeHtml(d.gender||'-')}</td>
                <td>${escapeHtml(d.shareholding_percent||'-')}</td>
                <td>${escapeHtml(d.other_directorships||'-')} ${d.companies_concerned ? '— ' + escapeHtml(d.companies_concerned) : ''}</td>
                <td>${escapeHtml(d.public_political_office||'-')} ${d.public_political_details ? '— ' + escapeHtml(d.public_political_details) : ''}</td>
                <td>${escapeHtml(d.other_shareholdings||'-')} ${d.other_shareholdings_details ? '— ' + escapeHtml(d.other_shareholdings_details) : ''}</td>
                <td>${escapeHtml(d.broadcasting_act_shareholding||'-')}</td>
                <td>${escapeHtml(d.postal_telecom_act_shareholding||'-')}</td>
                <td>${escapeHtml(d.advertising_agency_shareholding||'-')}</td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    ` : `<div class="alert alert-light border mb-0">No directors/shareholding rows provided.</div>`;

    const smHtml = (fd.senior_managers || []).length ? `
      <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle">
          <thead><tr><th>#</th><th>Name</th><th>Surname</th><th>Address</th><th>Nationality</th><th>Qualifications</th></tr></thead>
          <tbody>
            ${(fd.senior_managers || []).map((m,i)=>`
              <tr>
                <td>${i+1}</td>
                <td>${escapeHtml(m.name||'-')}</td>
                <td>${escapeHtml(m.surname||'-')}</td>
                <td>${escapeHtml(m.address||'-')}</td>
                <td>${escapeHtml(m.nationality||'-')}</td>
                <td>${escapeHtml(m.qualifications||'-')}</td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      </div>
    ` : `<div class="alert alert-light border mb-0">No senior manager rows provided.</div>`;

    const radioBlock = true ? `
      <div class="mt-2">
        <div><strong>Titles Published:</strong> ${escapeHtml(fd.radio_titles_published||'-')}</div>
        <div><strong>Frequency:</strong> ${escapeHtml(fd.radio_frequency||'-')}</div>
        <div><strong>Circulation Figures:</strong> ${escapeHtml(fd.radio_circulation_figures||'-')}</div>
        <div><strong>General News:</strong> ${escapeHtml(fd.radio_general_news||'-')}</div>
        <div><strong>Specialized Information:</strong> ${escapeHtml(fd.radio_specialized_info||'-')}</div>
        <div><strong>Details:</strong> ${escapeHtml(fd.radio_specialized_details||'-')}</div>
      </div>
    ` : '';

    const reviewHtml = `
      <div class="review-section">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-building-2-line me-2"></i>Registration Type</h6>
        <p><strong>Type:</strong> ${escapeHtml(scope)}</p>
      </div>

      <div class="review-section mt-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-user-3-line me-2"></i>Contact Person</h6>
        <div class="row">
          <div class="col-6"><p><strong>Name:</strong> ${escapeHtml(fd.contact_name||'-')}</p></div>
          <div class="col-6"><p><strong>Surname:</strong> ${escapeHtml(fd.contact_surname||'-')}</p></div>
          <div class="col-12"><p><strong>Address:</strong> ${escapeHtml(fd.contact_address||'-')}</p></div>
          <div class="col-6"><p><strong>Phone:</strong> ${escapeHtml((fd.contact_phone_country_code||'') + ' ' + (fd.contact_phone||'-'))}</p></div>
          <div class="col-6"><p><strong>Email:</strong> ${escapeHtml(fd.contact_email||'-')}</p></div>
          <div class="col-12"><p><strong>Collection Office:</strong> ${escapeHtml(regionText)}</p></div>
        </div>
      </div>

      <div class="review-section mt-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-organization-chart me-2"></i>Organization Details</h6>
        
        <div class="registration-local-only" ${fd.registration_scope === 'foreign' ? 'style="display:none;"' : ''}>
            <p><strong>Mass Media Activity:</strong> ${escapeHtml(fd.mass_media_activity||'-')} ${fd.mass_media_activity==='Other' ? ('— ' + escapeHtml(fd.mass_media_activity_other||'')) : ''}</p>
            ${radioBlock}
        </div>

        <div class="registration-foreign-only" ${fd.registration_scope !== 'foreign' ? 'style="display:none;"' : ''}>
            <p><strong>Media House Type:</strong> ${escapeHtml(fd.foreign_media_type||'-')}</p>
            <p><strong>Organization Name:</strong> ${escapeHtml(fd.org_name||'-')}</p>
            <p><strong>Head Office Address:</strong> ${escapeHtml(fd.org_head_office||'-')}</p>
            <p><strong>Mailing Address:</strong> ${escapeHtml(fd.org_mailing_address||'-')}</p>
            
            <div class="mt-3 p-3 border rounded bg-light">
                <h6 class="fw-bold border-bottom pb-1 mb-2"><i class="ri-hotel-line me-2"></i>Representative Office</h6>
                <p><strong>Office Name:</strong> ${escapeHtml(fd.rep_office_name||'-')}</p>
                <p><strong>Physical Address:</strong> ${escapeHtml(fd.rep_office_address||'-')}</p>
                <p><strong>Email:</strong> ${escapeHtml(fd.rep_office_email||'-')}</p>
                <div class="mb-2"><strong>Activities Description:</strong><br>${escapeHtml(fd.rep_office_activities||'-')}</div>
                <p><strong>Wholly Owned:</strong> ${escapeHtml(fd.rep_office_wholly_owned||'-')}</p>
                
                ${(fd.rep_office_shareholders || []).length ? `
                    <div class="table-responsive mt-2">
                        <table class="table table-sm table-bordered bg-white">
                            <thead><tr><th>Shareholder Name</th><th>Share %</th></tr></thead>
                            <tbody>
                                ${(fd.rep_office_shareholders || []).map(s => `
                                    <tr><td>${escapeHtml(s.name)}</td><td>${escapeHtml(s.percent)}%</td></tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                ` : ''}
            </div>
        </div>
      </div>

      <div class="review-section mt-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-team-line me-2"></i>Directors & Shareholding</h6>
        ${directorsHtml}
      </div>

      <div class="review-section mt-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-user-star-line me-2"></i>CEO</h6>
        <div class="row">
          <div class="col-6"><p><strong>Name:</strong> ${escapeHtml(fd.ceo_name||'-')}</p></div>
          <div class="col-6"><p><strong>Surname:</strong> ${escapeHtml(fd.ceo_surname||'-')}</p></div>
          <div class="col-6"><p><strong>Nationality:</strong> ${escapeHtml(fd.ceo_nationality||'-')}</p></div>
          <div class="col-6"><p><strong>Qualifications:</strong> ${escapeHtml(fd.ceo_qualifications||'-')}</p></div>
          <div class="col-12"><p><strong>Address:</strong> ${escapeHtml(fd.ceo_address||'-')}</p></div>
          <div class="col-12"><p><strong>Experience:</strong> ${escapeHtml(fd.ceo_experience||'-')}</p></div>
        </div>
      </div>

      <div class="review-section mt-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-pie-chart-line me-2"></i>Shareholding and Other Interests</h6>
        <div class="row">
          <div class="col-12"><p><strong>Shareholding structure:</strong> ${escapeHtml(fd.shareholding_structure||'-')}</p></div>
          <div class="col-12"><p><strong>Other mass media / news agency:</strong> ${escapeHtml(fd.applicant_other_media_shareholding||'-')}</p></div>
          <div class="col-12"><p><strong>Broadcasting Services Act licensee:</strong> ${escapeHtml(fd.applicant_broadcasting_shareholding||'-')}</p></div>
          <div class="col-12"><p><strong>Postal and Telecommunications Act licensee:</strong> ${escapeHtml(fd.applicant_telecom_shareholding||'-')}</p></div>
          <div class="col-12"><p><strong>Advertising agency:</strong> ${escapeHtml(fd.applicant_advertising_shareholding||'-')}</p></div>
        </div>
      </div>

      <div class="review-section mt-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-team-line me-2"></i>Senior Managers</h6>
        ${smHtml}
      </div>

      <div class="review-section mt-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-edit-line me-2"></i>Editor</h6>
        <div class="row">
          <div class="col-6"><p><strong>Name:</strong> ${escapeHtml(fd.editor_name||'-')}</p></div>
          <div class="col-6"><p><strong>Surname:</strong> ${escapeHtml(fd.editor_surname||'-')}</p></div>
          <div class="col-6"><p><strong>Email:</strong> ${escapeHtml(fd.editor_email||'-')}</p></div>
          <div class="col-6"><p><strong>Phone Number:</strong> ${escapeHtml(fd.editor_phone_number||'-')}</p></div>
          <div class="col-6"><p><strong>Gender:</strong> ${escapeHtml(fd.editor_gender||'-')}</p></div>
          <div class="col-6"><p><strong>Address:</strong> ${escapeHtml(fd.editor_address||'-')}</p></div>
        </div>
      </div>

      <div class="review-section mt-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-questionnaire-line me-2"></i>Questions</h6>
        <p><strong>Convicted offence:</strong> ${escapeHtml(fd.q_convicted||'-')} ${fd.q_convicted_details ? '— ' + escapeHtml(fd.q_convicted_details) : ''}</p>
        <p><strong>Judgment debt:</strong> ${escapeHtml(fd.q_judgment_debt||'-')} ${fd.q_judgment_debt_details ? '— ' + escapeHtml(fd.q_judgment_debt_details) : ''}</p>
        <p><strong>Insolvency:</strong> a=${escapeHtml(fd.q_insolvent_a||'-')}, b=${escapeHtml(fd.q_insolvent_b||'-')}, c=${escapeHtml(fd.q_insolvent_c||'-')}, d=${escapeHtml(fd.q_insolvent_d||'-')}</p>
        <p><strong>Insolvency details:</strong> ${escapeHtml(fd.q_insolvent_details||'-')}</p>
        ${fd.other_relevant_info ? `<div class="mt-2 text-muted small"><strong>Other Relevant Information:</strong><br>${escapeHtml(fd.other_relevant_info)}</div>` : ''}
      </div>

      <div class="review-section mt-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-attachment-2 me-2"></i>Uploads</h6>
        ${buildDocsPreviewHtml()}
      </div>

      <div class="review-section mt-4">
        <h6 class="fw-bold border-bottom pb-2 mb-3"><i class="ri-checkbox-circle-line me-2"></i>Declaration</h6>
        <p><strong>Signature of Applicant:</strong> ${escapeHtml(fd.declaration_signatory || '-')}</p>
        <p><strong>Date:</strong> {{ now()->format('d M Y') }}</p>
        <p><strong>Agreed:</strong> ${fd.declaration_agreed ? 'Yes' : 'No'}</p>
      </div>

      <div class="alert alert-warning mt-4 mb-0">
        <i class="ri-information-line me-2"></i>
        Please review all information carefully before submitting.
      </div>
    `;

    document.getElementById('ap1ReviewContent').innerHTML = reviewHtml;

    const modalEl = document.getElementById('ap1ReviewModal');
    const modal = new bootstrap.Modal(modalEl);
    modal.show();

    modalEl.addEventListener('hidden.bs.modal', function cleanup() {
      ap1ObjectUrls.forEach(u => { try { URL.revokeObjectURL(u); } catch(e){} });
      ap1ObjectUrls.length = 0;
      modalEl.removeEventListener('hidden.bs.modal', cleanup);
    });
  }

  // ===== Save Draft (multipart + files) =====
  // Skip files already uploaded in a previous successful save so repeated
  // "Save Draft" clicks do not re-send unchanged files.
  const ap1SavedFileSigs = new Set();
  function ap1FileSig(input, file) {
    return input.name + '|' + file.name + '|' + file.size + '|' + file.lastModified;
  }

  async function saveDraft() {
    const data = getFormData();
    const region = document.querySelector('select[name="collection_region"]')?.value || '';

    const btn = document.getElementById('ap1SaveDraftBtn');
    try {
      btn.disabled = true;
      btn.innerHTML = '<i class="ri-loader-4-line"></i> Saving...';

      const fd = new FormData();
      fd.append('collection_region', region);
      fd.append('form_data', JSON.stringify(data));

      const pendingAp1FileSigs = [];
      document.querySelectorAll('#ap1Form input[type="file"][name^="documents"]').forEach(input => {
        if (input.files && input.files[0]) {
          const sig = ap1FileSig(input, input.files[0]);
          if (ap1SavedFileSigs.has(sig)) return;
          fd.append(input.name, input.files[0]);
          pendingAp1FileSigs.push(sig);
        }
      });

      if (!checkRequestSize(fd)) {
        btn.disabled = false;
        btn.innerHTML = '<i class="ri-save-line"></i> Save Draft';
        return;
      }

      const res = await fetch('{{ route("mediahouse.saveDraft") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: fd,
      });

      if (!res.ok) {
        let errMsg = 'Server returned an error (' + res.status + ').';
        try {
          const errJson = await res.json();
          if (errJson.message) errMsg += '\nDetails: ' + errJson.message;
        } catch (e) {}
        
        if (res.status === 413) {
          errMsg = 'Payload Too Large (413). Your files are too large for the server to process. Please reduce file sizes.';
        }
        
        throw new Error(errMsg);
      }

      const json = await res.json();
      if (json.success) {
        pendingAp1FileSigs.forEach(sig => ap1SavedFileSigs.add(sig));
        alert('Draft saved successfully (including uploads).');
      } else {
        alert(json.message || 'Failed to save draft.');
      }
    } catch (e) {
      console.error(e);
      alert('An error occurred while saving draft: ' + e.message);
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="ri-save-line"></i> Save Draft';
    }
  }

  // ===== Submit application first, then show payment modal =====
  async function submitApplication() {
    const data = getFormData();
    const region = document.querySelector('select[name="collection_region"]')?.value || '';
    const btn = document.getElementById('ap1ConfirmSubmitBtn');

    // Close review modal
    const reviewModal = bootstrap.Modal.getInstance(document.getElementById('ap1ReviewModal'));
    if (reviewModal) reviewModal.hide();

    try {
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="ri-loader-4-line"></i> Submitting Application...';
      }

      // Prepare FormData
      const fd = new FormData();
      fd.append('collection_region', region);
      fd.append('form_data', JSON.stringify(data));

      document.querySelectorAll('#ap1Form input[type="file"][name^="documents"]').forEach(input => {
        if (input.files && input.files[0]) fd.append(input.name, input.files[0]);
      });

      if (!checkRequestSize(fd)) {
        alert('Your files are too large. Please reduce file sizes.');
        return;
      }

      // Submit application to backend first
      const submitUrl = @json(isset($draft) && !$draft->is_draft && ($draft->status ?? null) === \App\Models\Application::CORRECTION_REQUESTED
        ? route('mediahouse.applications.resubmit', $draft)
        : route('mediahouse.submit'));

      const res = await fetch(submitUrl, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
        body: fd,
      });

      if (!res.ok) {
        let errMsg = 'Server returned an error (' + res.status + ').';
        try {
          const errJson = await res.json();
          if (errJson.message) errMsg += '\nDetails: ' + errJson.message;
        } catch (e) {}

        if (res.status === 413) {
          errMsg = 'Payload Too Large (413). Your files are too large for the server to process. Please reduce file sizes.';
        }

        throw new Error(errMsg);
      }

      const json = await res.json();
      
      if (json.success) {
        // Application submitted successfully, now show payment modal
        const appId = json.application_id || json.id;
        const appRef = json.reference;
        
        if (!appId) {
          alert('Application submitted but ID not returned. Please contact support.');
          window.location.href = "{{ route('mediahouse.portal') }}";
          return;
        }

        // Show payment modal with the real application ID
        if (typeof window.initPaymentModal === 'function') {
          window.initPaymentModal(appId, appRef, 'application_fee', 'mediahouse');
        } else {
          alert('Application submitted successfully! Reference: ' + appRef + '\nPlease pay from your dashboard.');
          window.location.href = "{{ route('mediahouse.portal') }}";
        }
      } else {
        alert(json.message || 'Failed to submit application.');
      }
    } catch (e) {
      console.error(e);
      alert('An error occurred while submitting: ' + e.message);
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="ri-send-plane-line"></i> Submit Application';
      }
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    ap1UpdateSteps();
    ap1SetupUploads();
    applyScopeVisibility();

    // default rows
    addDirectorRow();
    addSeniorManagerRow();

    // activity dynamic
    document.getElementById('mass_media_activity')?.addEventListener('change', applyActivityVisibility);
    applyActivityVisibility();

    // nav
    document.getElementById('ap1PrevBtn')?.addEventListener('click', () => {
      ap1Step = Math.max(1, ap1Step - 1);
      ap1UpdateSteps();
    });

    document.getElementById('ap1NextBtn')?.addEventListener('click', () => {
      if (!ap1ValidateStep()) return;
      if (ap1Step === 6) { showReviewModal(); return; }
      ap1Step = Math.min(6, ap1Step + 1);
      ap1UpdateSteps();
    });

    document.getElementById('ap1SaveDraftBtn')?.addEventListener('click', saveDraft);
    document.getElementById('ap1ConfirmSubmitBtn')?.addEventListener('click', submitApplication);

    document.getElementById('addDirectorRowBtn')?.addEventListener('click', addDirectorRow);
    document.getElementById('addSeniorManagerBtn')?.addEventListener('click', addSeniorManagerRow);

    // Draft restore
    @if(isset($draft) && $draft)
      const draftData = @json($draft->form_data ?? []);
      if (draftData && typeof draftData === 'object') {
        // fill plain fields
        Object.keys(draftData).forEach(key => {
          if (key === 'directors' || key === 'senior_managers') return;

          const el = document.querySelector(`[name="${key}"]`) || document.getElementById(key);
          if (!el) return;

          if (el.type === 'radio') {
            const r = document.querySelector(`[name="${key}"][value="${draftData[key]}"]`);
            if (r) r.checked = true;
          } else if (el.type === 'checkbox') {
            el.checked = !!draftData[key];
          } else {
            el.value = draftData[key];
          }
        });

        // scope card highlight
        // scope is always local for AP1

        // directors
        if (Array.isArray(draftData.directors)) {
          const tbody = document.getElementById('directorsRows');
          if (tbody) tbody.innerHTML = '';
          directorIdx = 0;
          draftData.directors.forEach(() => addDirectorRow());

          const rows = document.querySelectorAll('#directorsRows tr');
          draftData.directors.forEach((d, i) => {
            const tr = rows[i];
            if (!tr) return;

            tr.querySelector('[name="directors[name][]"]').value = d.name || '';
            tr.querySelector('[name="directors[surname][]"]').value = d.surname || '';
            tr.querySelector('[name="directors[address][]"]').value = d.address || '';
            tr.querySelector('[name="directors[occupation][]"]').value = d.occupation || '';
            tr.querySelector('[name="directors[nationality][]"]').value = d.nationality || '';
            tr.querySelector('[name="directors[id_number][]"]').value = d.id_number || d.id_passport || '';
            tr.querySelector('[name="directors[shareholding_percent][]"]').value = d.shareholding_percent || '';

            tr.querySelector('[name="directors[other_directorships][]"]').value = d.other_directorships || '';
            tr.querySelector('[name="directors[companies_concerned][]"]').value = d.companies_concerned || '';

            tr.querySelector('[name="directors[public_political_office][]"]').value = d.public_political_office || '';
            tr.querySelector('[name="directors[public_political_details][]"]').value = d.public_political_details || '';

            tr.querySelector('[name="directors[other_shareholdings][]"]').value = d.other_shareholdings || '';
            tr.querySelector('[name="directors[other_shareholdings_details][]"]').value = d.other_shareholdings_details || '';

            tr.querySelector('[name="directors[broadcasting_act_shareholding][]"]').value = d.broadcasting_act_shareholding || '';
            tr.querySelector('[name="directors[postal_telecom_act_shareholding][]"]').value = d.postal_telecom_act_shareholding || '';
            tr.querySelector('[name="directors[advertising_agency_shareholding][]"]').value = d.advertising_agency_shareholding || '';
          });

          applyDirectorDependencies();
        }

        // senior managers
        if (Array.isArray(draftData.senior_managers)) {
          const tbody = document.getElementById('seniorManagersRows');
          if (tbody) tbody.innerHTML = '';
          smIdx = 0;
          draftData.senior_managers.forEach(() => addSeniorManagerRow());

          const rows = document.querySelectorAll('#seniorManagersRows tr');
          draftData.senior_managers.forEach((m, i) => {
            const tr = rows[i];
            if (!tr) return;
            tr.querySelector('[name="senior_managers[name][]"]').value = m.name || '';
            tr.querySelector('[name="senior_managers[surname][]"]').value = m.surname || '';
            tr.querySelector('[name="senior_managers[address][]"]').value = m.address || '';
            tr.querySelector('[name="senior_managers[nationality][]"]').value = m.nationality || '';
            tr.querySelector('[name="senior_managers[qualifications][]"]').value = m.qualifications || '';
          });
        }

        // representative office shareholders
        if (Array.isArray(draftData.rep_office_shareholders)) {
          const tbody = document.getElementById('repOfficeShareholdersRows');
          if (tbody) tbody.innerHTML = '';
          repShareIdx = 0;
          draftData.rep_office_shareholders.forEach(() => addRepShareholderRow());

          const rows = document.querySelectorAll('#repOfficeShareholdersRows tr');
          draftData.rep_office_shareholders.forEach((s, i) => {
            const tr = rows[i];
            if (!tr) return;
            tr.querySelector('[name="rep_office_shareholders[name][]"]').value = s.name || '';
            tr.querySelector('[name="rep_office_shareholders[percent][]"]').value = s.percent || '';
          });
        }

        // activity visibility
        applyActivityVisibility();
        applyScopeVisibility();
        applyWhollyOwnedVisibility();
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

          const fileInput = container.closest('.form-field')?.querySelector('input[type="file"]');
          if (fileInput) fileInput.removeAttribute('required');
        });
      }
    @endif

    // Bind wholly owned toggle
    document.querySelectorAll('.wholly-owned-toggle').forEach(r => {
        r.addEventListener('change', applyWhollyOwnedVisibility);
    });
    document.getElementById('addRepShareholderBtn')?.addEventListener('click', addRepShareholderRow);

  });
</script>

<style>
  .section-card{
    background:#fff;
    border:1px solid #eef2f7;
    border-radius:14px;
    padding:14px;
  }
  .section-title{
    font-weight:800;
    color:#0f172a;
    margin-bottom:10px;
    display:flex;
    align-items:center;
  }
  .section-subcard{
    margin-top:12px;
    padding:12px;
    border:1px dashed #cbd5e1;
    border-radius:12px;
    background:#f8fafc;
  }
  .subcard-title{font-weight:800;margin-bottom:10px;color:#334155;display:flex;align-items:center;}

  .app-type-container{margin-top:10px;}
  .app-type-cards{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
  @media(max-width:768px){.app-type-cards{grid-template-columns:1fr;}}
  .app-type-card{
    border:1px solid #e5e7eb;border-radius:14px;padding:14px;
    cursor:pointer;background:#fff;transition:.15s;
  }
  .app-type-card:hover{transform:translateY(-1px);box-shadow:0 .25rem .8rem rgba(0,0,0,.06);}
  .app-type-card.selected{border-color:#2563eb;background:rgba(37,99,235,.06);}
  .app-type-card i{font-size:26px;color:#2563eb;}
  .app-type-card h4{margin:8px 0 4px;font-weight:900;color:#0f172a;}
  .app-type-card p{margin:0;color:#64748b;font-size:13px;}

  .q-block{padding:10px;border:1px solid #eef2f7;border-radius:12px;background:#fff;}

  .upload-area{
    border:2px dashed #cbd5e1;border-radius:14px;padding:12px;text-align:center;background:#fff;
  }
  .upload-area i{font-size:22px;color:#2563eb;}
  .upload-area h5{font-size:14px;font-weight:800;margin:6px 0 0;}
  .upload-area p{font-size:12px;color:#64748b;margin:4px 0 10px;}
  .upload-btn{border:1px solid #cbd5e1;background:#fff;border-radius:10px;padding:8px 12px;font-weight:700;}
</style>
@endpush

{{-- Include Payment Modal --}}
@include('portal.partials.payment_modal')
@push('scripts')
<script>
  window.IS_MEDIA_HOUSE_PORTAL = true;
</script>
@endpush
