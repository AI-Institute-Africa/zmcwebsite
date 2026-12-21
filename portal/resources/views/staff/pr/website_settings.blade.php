@extends('layouts.portal')

@section('title', 'Website Text')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <a href="{{ route('staff.pr.dashboard') }}" class="btn btn-sm btn-light border rounded-pill mb-3">
                <i class="ri-arrow-left-line me-1"></i> Back to Dashboard
            </a>
            <h1 class="h3 fw-bold mb-1">Website Text</h1>
            <p class="text-muted mb-0">Edit the text shown on the public website for the Media menu, the Contact page and the ZMC Assistant chatbot.</p>
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('staff.pr.website-settings.update') }}">
        @csrf
        <div class="row g-4">
            <div class="col-lg-6">
                <section class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-0 py-3">
                        <h2 class="h5 fw-bold mb-1"><i class="ri-links-line me-1"></i> Media Menu Links</h2>
                        <p class="small text-muted mb-0">The Gallery and Magazine entries under the Media tab. Use a site path like <code>/photos</code> or a full <code>https://</code> URL.</p>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label" for="gallery_label">Gallery label</label>
                                <input id="gallery_label" name="gallery_label" class="form-control" maxlength="60" value="{{ old('gallery_label', $settings['gallery_label']) }}" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label" for="gallery_url">Gallery link</label>
                                <input id="gallery_url" name="gallery_url" class="form-control" maxlength="255" value="{{ old('gallery_url', $settings['gallery_url']) }}" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label" for="magazine_label">Magazine label</label>
                                <input id="magazine_label" name="magazine_label" class="form-control" maxlength="60" value="{{ old('magazine_label', $settings['magazine_label']) }}" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label" for="magazine_url">Magazine link</label>
                                <input id="magazine_url" name="magazine_url" class="form-control" maxlength="255" value="{{ old('magazine_url', $settings['magazine_url']) }}" required>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-lg-6">
                <section class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white border-0 py-3">
                        <h2 class="h5 fw-bold mb-1"><i class="ri-contacts-line me-1"></i> Contact Tab</h2>
                        <p class="small text-muted mb-0">Head office details shown on the Contact page.</p>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="contact_address">Address</label>
                                <input id="contact_address" name="contact_address" class="form-control" maxlength="255" value="{{ old('contact_address', $settings['contact_address']) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="contact_switchboard">Switchboard</label>
                                <input id="contact_switchboard" name="contact_switchboard" class="form-control" maxlength="255" value="{{ old('contact_switchboard', $settings['contact_switchboard']) }}" required>
                                <div class="form-text">Separate numbers with a comma.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="contact_hotline">Hotline</label>
                                <input id="contact_hotline" name="contact_hotline" class="form-control" maxlength="100" value="{{ old('contact_hotline', $settings['contact_hotline']) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="contact_email">Email</label>
                                <input id="contact_email" name="contact_email" type="email" class="form-control" maxlength="255" value="{{ old('contact_email', $settings['contact_email']) }}" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="contact_hours">Office hours</label>
                                <input id="contact_hours" name="contact_hours" class="form-control" maxlength="255" value="{{ old('contact_hours', $settings['contact_hours']) }}" required>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12">
                <section class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-0 py-3">
                        <h2 class="h5 fw-bold mb-1"><i class="ri-robot-2-line me-1"></i> Chatbot (ZMC Assistant)</h2>
                        <p class="small text-muted mb-0">The assistant's name and the messages it opens and falls back with.</p>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label" for="chatbot_name">Assistant name</label>
                                <input id="chatbot_name" name="chatbot_name" class="form-control" maxlength="60" value="{{ old('chatbot_name', $settings['chatbot_name']) }}" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="chatbot_welcome">Welcome message</label>
                                <textarea id="chatbot_welcome" name="chatbot_welcome" class="form-control" rows="3" maxlength="2000" required>{{ old('chatbot_welcome', $settings['chatbot_welcome']) }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="chatbot_fallback">Message when it does not understand</label>
                                <textarea id="chatbot_fallback" name="chatbot_fallback" class="form-control" rows="2" maxlength="2000" required>{{ old('chatbot_fallback', $settings['chatbot_fallback']) }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="chatbot_suggestions">Suggested questions</label>
                                <textarea id="chatbot_suggestions" name="chatbot_suggestions" class="form-control" rows="5" maxlength="600">{{ old('chatbot_suggestions', $settings['chatbot_suggestions']) }}</textarea>
                                <div class="form-text">Shown as "Try asking" buttons when the chat opens. One question per line, up to 6. Leave empty to hide them. Pick ones the assistant answers well (see the weekly chat report).</div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12">
                <section class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white border-0 py-3">
                        <h2 class="h5 fw-bold mb-1"><i class="ri-question-answer-line me-1"></i> Chatbot answers</h2>
                        <p class="small text-muted mb-0">What the assistant says when a visitor picks one of the five main categories (or asks about it). Plain text; blank lines separate paragraphs and lines starting with <code>•</code> show as bullets. The buttons and links under each answer are fixed. Fees are read automatically from the fee schedule.</p>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label" for="chatbot_answer_accreditation">Accreditation</label>
                                <textarea id="chatbot_answer_accreditation" name="chatbot_answer_accreditation" class="form-control" rows="8" maxlength="4000" required>{{ old('chatbot_answer_accreditation', $settings['chatbot_answer_accreditation']) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="chatbot_answer_registration">Mass media registration</label>
                                <textarea id="chatbot_answer_registration" name="chatbot_answer_registration" class="form-control" rows="8" maxlength="4000" required>{{ old('chatbot_answer_registration', $settings['chatbot_answer_registration']) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="chatbot_answer_complaints">Media complaints</label>
                                <textarea id="chatbot_answer_complaints" name="chatbot_answer_complaints" class="form-control" rows="8" maxlength="4000" required>{{ old('chatbot_answer_complaints', $settings['chatbot_answer_complaints']) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="chatbot_answer_appeals">FOIA appeals</label>
                                <textarea id="chatbot_answer_appeals" name="chatbot_answer_appeals" class="form-control" rows="8" maxlength="4000" required>{{ old('chatbot_answer_appeals', $settings['chatbot_answer_appeals']) }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="chatbot_answer_training">Capacity building</label>
                                <textarea id="chatbot_answer_training" name="chatbot_answer_training" class="form-control" rows="8" maxlength="4000" required>{{ old('chatbot_answer_training', $settings['chatbot_answer_training']) }}</textarea>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12 d-flex justify-content-end">
                <button class="btn btn-primary px-4" type="submit"><i class="ri-save-line me-1"></i> Save website text</button>
            </div>
        </div>
    </form>
</div>
@endsection
