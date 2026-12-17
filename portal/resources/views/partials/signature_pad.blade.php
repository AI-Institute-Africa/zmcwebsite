@php
  $sigUid = $uid ?? 'sig';
  $savedSig = !empty($user?->signature_path) ? \Illuminate\Support\Facades\Storage::url($user->signature_path) : null;
@endphp
<div class="zmc-signature border rounded-3 p-2 bg-white" data-signature>
  <div class="d-flex justify-content-between align-items-center mb-1">
    <label class="form-label small mb-0 fw-semibold">Signature</label>
    @if($savedSig)
      <label class="small text-muted mb-0">
        <input type="checkbox" name="use_saved_signature" value="1" checked> Use my saved signature
      </label>
    @endif
  </div>
  <canvas class="border rounded bg-white w-100 zmc-signature-canvas" height="120" style="touch-action:none; max-height:120px;"></canvas>
  <input type="hidden" name="signature_data" value="">
  <div class="d-flex justify-content-between align-items-center mt-1">
    <button type="button" class="btn btn-sm btn-light border" data-signature-clear>
      <i class="ri-eraser-line me-1"></i>Clear
    </button>
    <label class="small text-muted mb-0">
      <input type="checkbox" name="save_signature" value="1" checked> Save as my signature
    </label>
  </div>
  @if($savedSig)
    <div class="small text-muted mt-1 d-flex align-items-center gap-2">
      Saved: <img src="{{ $savedSig }}" alt="Saved signature" style="height:24px; max-width:140px; object-fit:contain;">
    </div>
  @endif
</div>
