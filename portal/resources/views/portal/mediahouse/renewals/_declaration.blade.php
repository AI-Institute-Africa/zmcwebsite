{{--
  AP5 declaration block (contact person, signatory, Editor/Publisher, declaration).
  Expects: $p (id prefix), $defaults (array of contact defaults).
--}}
@php $old = fn ($k, $d = '') => old($k, $defaults[$k] ?? $d); @endphp

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <h4 class="fw-bold mb-3" style="font-size:15px;">Contact person for queries</h4>
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label required" for="{{ $p }}_contact_person">Name</label>
        <input type="text" class="form-control zmc-input" id="{{ $p }}_contact_person" name="contact_person" value="{{ $old('contact_person') }}" maxlength="150" required>
      </div>
      <div class="col-md-4">
        <label class="form-label required" for="{{ $p }}_contact_phone">Telephone</label>
        <input type="text" class="form-control zmc-input" id="{{ $p }}_contact_phone" name="contact_phone" value="{{ $old('contact_phone') }}" maxlength="50" required>
      </div>
      <div class="col-md-4">
        <label class="form-label required" for="{{ $p }}_contact_address">Address</label>
        <input type="text" class="form-control zmc-input" id="{{ $p }}_contact_address" name="contact_address" value="{{ $old('contact_address') }}" maxlength="500" required>
      </div>
    </div>
  </div>
</div>

<div class="card shadow-sm mb-3">
  <div class="card-body">
    <h4 class="fw-bold mb-3" style="font-size:15px;">Declaration</h4>
    <p class="small mb-3">I declare that all the information given above, to the best of my knowledge, is true and complete.</p>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label required" for="{{ $p }}_signatory_name">Name of applicant / authorised representative (signing)</label>
        <input type="text" class="form-control zmc-input" id="{{ $p }}_signatory_name" name="signatory_name" value="{{ old('signatory_name') }}" maxlength="150" required>
      </div>
      <div class="col-md-6">
        <label class="form-label required" for="{{ $p }}_editor_name">Name of Editor/Publisher</label>
        <input type="text" class="form-control zmc-input" id="{{ $p }}_editor_name" name="editor_publisher_name" value="{{ old('editor_publisher_name') }}" maxlength="150" required>
      </div>
    </div>

    <div class="form-check mt-3">
      <input class="form-check-input" type="checkbox" id="{{ $p }}_editor_confirm" name="editor_publisher_confirmed" value="1" required>
      <label class="form-check-label" for="{{ $p }}_editor_confirm">The Editor/Publisher has seen and endorses this application (the paper AP5 carries the Editor/Publisher's signature).</label>
    </div>
    <div class="form-check mt-2">
      <input class="form-check-input" type="checkbox" id="{{ $p }}_declare" name="declaration_confirmed" value="1" required>
      <label class="form-check-label" for="{{ $p }}_declare">
        I confirm this declaration and sign it as the applicant. I accept the
        <a href="{{ rtrim(config('app.website_url'), '/') }}/data-protection" target="_blank" rel="noopener">Data Protection Policy</a> and
        <a href="{{ rtrim(config('app.website_url'), '/') }}/cybersecurity" target="_blank" rel="noopener">Cybersecurity Policy</a>.
      </label>
    </div>

    @if($errors->hasAny(['contact_person','contact_phone','contact_address','signatory_name','editor_publisher_name','editor_publisher_confirmed','declaration_confirmed']))
      <div class="alert alert-danger mt-3 mb-0" role="alert">
        <ul class="mb-0">
          @foreach(['contact_person','contact_phone','contact_address','signatory_name','editor_publisher_name','editor_publisher_confirmed','declaration_confirmed'] as $f)
            @error($f)<li>{{ $message }}</li>@enderror
          @endforeach
        </ul>
      </div>
    @endif
  </div>
</div>
