@extends('layouts.portal')

@section('title', 'Settings')

@section('content')
<div class="zmc-dashboard-wrapper" style="font-family:'Roboto', sans-serif; color:#334155;">
  <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
      <h1 class="fw-bold m-0" style="font-size:22px; color:#1e293b;">Settings</h1>
      <div class="text-muted mt-1" style="font-size:13px;">Manage your account, security and preferences.</div>
    </div>
    <a href="{{ route('accreditation.home') }}" class="btn btn-sm btn-outline-dark"><i class="ri-arrow-left-line me-1"></i> Back</a>
  </div>

  @if(session('success'))
    <div class="alert alert-success d-flex align-items-start gap-2">
      <i class="ri-checkbox-circle-line" style="font-size:18px;line-height:1;"></i>
      <div>{{ session('success') }}</div>
    </div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger">
      <div class="fw-bold mb-1">Please fix the following:</div>
      <ul class="mb-0">
        @foreach($errors->all() as $e)
          <li>{{ $e }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="row g-4">
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-2">
          <div class="list-group list-group-flush" id="settingsTabs" role="tablist">
            <a class="list-group-item list-group-item-action active" data-bs-toggle="list" href="#tab-profile" role="tab">
              <i class="ri-user-3-line me-2"></i> Profile
            </a>
            <a class="list-group-item list-group-item-action" data-bs-toggle="list" href="#tab-security" role="tab">
              <i class="ri-lock-password-line me-2"></i> Security
            </a>
            <a class="list-group-item list-group-item-action" data-bs-toggle="list" href="#tab-appearance" role="tab">
              <i class="ri-palette-line me-2"></i> Appearance
            </a>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-8">
      <div class="tab-content">

        <div class="tab-pane fade show active" id="tab-profile" role="tabpanel">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3">
              <div class="fw-bold">Profile Information</div>
              <div class="text-muted" style="font-size:12px;">{{ Auth::user()->account_type === 'journalist' ? 'Request a profile update. Changes are recorded and must be reviewed by ZMC.' : 'Full personal details for your ZMC account.' }}</div>
            </div>
            <div class="card-body">
              {{-- Profile picture: saved straight away (details below go through ZMC review) --}}
              <form method="POST" action="{{ route('settings.profile-picture') }}" enctype="multipart/form-data" class="zs-avatar-row" id="profilePictureForm">
                @csrf
                <div class="zs-avatar">
                  <img id="profile-photo-preview" src="{{ Auth::user()->profilePhotoUrl(160) }}" alt="Your profile picture">
                  <label for="profile_pic_input" class="zs-avatar-edit" title="Change picture"><i class="ri-camera-line"></i><span class="visually-hidden">Change picture</span></label>
                  <input type="file" name="profile_picture" id="profile_pic_input" hidden accept="image/png,image/jpeg,image/webp">
                </div>
                <div>
                  <div class="fw-bold">Profile picture</div>
                  <div class="text-muted small">JPG, PNG or WebP, up to 2&nbsp;MB. It is saved immediately and shown in your menu and profile.</div>
                  <button type="submit" class="btn btn-sm btn-dark mt-2 d-none" id="profilePictureSave"><i class="ri-upload-2-line me-1"></i> Save picture</button>
                </div>
              </form>
              <hr class="my-4">

              <form method="POST" action="{{ route('settings.profile') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Full Name (as per ID)</label>
                        <input name="name" class="form-control" value="{{ old('name', Auth::user()->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Email Address</label>
                        <input name="email" type="email" class="form-control" value="{{ old('email', Auth::user()->email) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Phone Number</label>
                        <input name="phone_number" class="form-control" value="{{ old('phone_number', Auth::user()->phone_number) }}" placeholder="+263...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">National ID / Passport Number</label>
                        <input name="profile[national_id]" class="form-control" value="{{ old('profile.national_id', Auth::user()->profile_data['national_id'] ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Date of Birth</label>
                        <input name="profile[dob]" type="date" class="form-control" value="{{ old('profile.dob', Auth::user()->profile_data['dob'] ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Sex</label>
                        <select name="profile[gender]" class="form-select">
                            <option value="">Select...</option>
                            <option value="male" @selected((Auth::user()->profile_data['gender'] ?? '') === 'male')>Male</option>
                            <option value="female" @selected((Auth::user()->profile_data['gender'] ?? '') === 'female')>Female</option>
                            <option value="other" @selected((Auth::user()->profile_data['gender'] ?? '') === 'other')>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Nationality</label>
                        <input name="profile[nationality]" class="form-control" value="{{ old('profile.nationality', Auth::user()->profile_data['nationality'] ?? '') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Residential Address</label>
                        <textarea name="profile[residential_address]" class="form-control" rows="2">{{ old('profile.residential_address', Auth::user()->profile_data['residential_address'] ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Postal Address</label>
                        <textarea name="profile[postal_address]" class="form-control" rows="2">{{ old('profile.postal_address', Auth::user()->profile_data['postal_address'] ?? '') }}</textarea>
                    </div>
                </div>
                @if(Auth::user()->account_type === 'journalist')
                  <div class="mt-3">
                    <label class="form-label fw-bold" for="request_reason">Reason for the requested changes</label>
                    <textarea class="form-control" id="request_reason" name="request_reason" rows="3" maxlength="{{ config('portal.limits.reason_max_length') }}" required placeholder="Explain why these profile details need to be updated."></textarea>
                    <div class="form-text">Your submitted details will be saved as a request. ZMC must review it before your profile changes.</div>
                  </div>
                @endif
                <hr>
                <button class="btn btn-primary mt-2"><i class="ri-save-3-line me-1"></i>{{ Auth::user()->account_type === 'journalist' ? 'Submit Profile Change Request' : 'Save Changes' }}</button>
              </form>
            </div>
          </div>
        </div>

        <div class="tab-pane fade" id="tab-security" role="tabpanel">
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 py-3">
              <div class="fw-bold">Password</div>
              <div class="text-muted" style="font-size:12px;">Change your login password.</div>
            </div>
            <div class="card-body">
              <form method="POST" action="{{ route('settings.password') }}">
                @csrf
                <div class="mb-3">
                  <label class="form-label fw-bold">Current Password</label>
                  <input name="current_password" type="password" class="form-control" required>
                </div>
                <div class="mb-3">
                  <label class="form-label fw-bold">New Password</label>
                  <input name="password" type="password" class="form-control" required>
                </div>
                <div class="mb-3">
                  <label class="form-label fw-bold">Confirm New Password</label>
                  <input name="password_confirmation" type="password" class="form-control" required>
                </div>
                <button class="btn btn-primary"><i class="ri-shield-keyhole-line me-1"></i> Update Password</button>
              </form>
            </div>
          </div>

          <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-0 py-3">
              <div class="fw-bold">Two-Factor Authentication</div>
              <div class="text-muted" style="font-size:12px;">Secure your account with OTP via Email/SMS.</div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('settings.security') }}">
                    @csrf
                    <div class="form-check form-switch mb-3">
                        <input name="two_factor_enabled" type="hidden" value="0">
                        <input name="two_factor_enabled" class="form-check-input" type="checkbox" role="switch" id="twoFactorSwitch" value="1" @checked(Auth::user()->profile_data['two_factor_enabled'] ?? false)>
                        <label class="form-check-label fw-bold" for="twoFactorSwitch">Enable Two-Factor Authentication</label>
                    </div>
                    <button class="btn btn-outline-primary btn-sm">Save Preference</button>
                </form>
            </div>
          </div>

          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3">
              <div class="fw-bold">Login Activity History</div>
              <div class="text-muted" style="font-size:12px;">Your recent sign-ins.</div>
            </div>
            <div class="card-body p-0">
               <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0" style="font-size:12px;">
                        <thead class="bg-light">
                            <tr>
                                <th>Date & Time</th>
                                <th>IP Address</th>
                                <th>Device / Browser</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $loginActivity = \App\Models\AuditLog::where('actor_user_id', Auth::id())
                                    ->where('action', 'login_applicant')
                                    ->orderByDesc('created_at')
                                    ->limit(5)
                                    ->get();
                            @endphp
                            @forelse($loginActivity as $act)
                                <tr>
                                    <td>{{ $act->created_at->format('M d, Y H:i') }}</td>
                                    <td>{{ $act->ip }}</td>
                                    <td><span class="text-muted">{{ substr($act->user_agent, 0, 40) }}...</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center py-3">No recent activity detected.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
               </div>
            </div>
          </div>
        </div>

        <div class="tab-pane fade" id="tab-appearance" role="tabpanel">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 py-3">
              <div class="fw-bold">Appearance</div>
              <div class="text-muted" style="font-size:12px;">Choose light or dark theme.</div>
            </div>
            <div class="card-body">
              <form method="POST" action="{{ route('settings.theme') }}" class="d-flex gap-2 align-items-center flex-wrap">
                @csrf
                <select name="theme" class="form-select" style="max-width:220px;">
                  <option value="light" @selected((Auth::user()->theme ?? 'light') === 'light')>Light</option>
                  <option value="dark" @selected((Auth::user()->theme ?? 'light') === 'dark')>Dark</option>
                </select>
                <button class="btn btn-outline-primary" type="submit"><i class="ri-palette-line me-1"></i> Apply</button>
                <span class="text-muted small">Refresh to see changes everywhere.</span>
              </form>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<style>
  .zs-avatar-row{display:flex;align-items:center;gap:18px;flex-wrap:wrap}
  .zs-avatar{position:relative;width:96px;height:96px;flex:none}
  .zs-avatar img{width:96px;height:96px;border-radius:50%;object-fit:cover;border:3px solid #fff;box-shadow:0 2px 12px rgba(15,23,42,.15);background:#f1f5f9}
  .zs-avatar-edit{position:absolute;right:-2px;bottom:-2px;width:34px;height:34px;border-radius:50%;background:#facc15;color:#111;display:flex;align-items:center;justify-content:center;cursor:pointer;border:2px solid #fff;box-shadow:0 1px 6px rgba(0,0,0,.2)}
  .zs-avatar-edit:hover,.zs-avatar-edit:focus-visible{background:#eab308;outline:2px solid #111;outline-offset:2px}
  .zs-lock{background:#f8fafc !important}
</style>
<script>
  (function(){
    var input=document.getElementById('profile_pic_input'),img=document.getElementById('profile-photo-preview'),btn=document.getElementById('profilePictureSave');
    if(!input)return;
    input.addEventListener('change',function(){
      var f=input.files&&input.files[0]; if(!f)return;
      if(f.size>2*1024*1024){alert('Please choose a picture smaller than 2 MB.');input.value='';return;}
      img.src=URL.createObjectURL(f); btn.classList.remove('d-none');
    });
  })();
</script>

<script>
  // Handle hash navigation for direct tab access
  document.addEventListener('DOMContentLoaded', function() {
    if (window.location.hash) {
      const hash = window.location.hash;
      const tabTrigger = document.querySelector(`a[href="${hash}"]`);
      if (tabTrigger) {
        const tab = new bootstrap.Tab(tabTrigger);
        tab.show();
      }
    }
  });
</script>
@endsection
