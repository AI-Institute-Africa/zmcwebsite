/*
 * ZMC applicant wizard helpers (additive; does not replace each form's own validation).
 * Works with the multi-step applicant forms: practitioner AP3 (#ap3Form) and the
 * Media House forms (#ap1Form, #ap2Form, #ap4Form). A form is picked up when it has
 * .step-content blocks and a button whose id ends in "NextBtn".
 *
 *  1. "Step X of N" meter with a progress bar (screen-reader friendly, aria-live).
 *  2. Error summary: if Next is pressed with two or more required fields empty, list
 *     them all as links that jump to the field (the form's own handler only reports
 *     the first one). With 0 or 1 problems the form's own handler runs untouched.
 *  3. Inline "required" message on blur, cleared as soon as the person types.
 */
(function () {
  'use strict';

  var form = document.querySelector('form[id^="ap"][id$="Form"]');
  if (!form) return;
  var contents = Array.prototype.slice.call(form.querySelectorAll('.step-content'));
  if (contents.length < 2) return;
  var uid = 0;

  function visible(el) {
    return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
  }
  function activeContent() {
    for (var i = 0; i < contents.length; i++) if (contents[i].classList.contains('active')) return contents[i];
    return contents[0];
  }
  function ensureId(el) {
    if (!el.id) el.id = 'zaf-' + (++uid);
    return el.id;
  }
  function labelFor(el) {
    var txt = '';
    if (el.id) {
      var l = document.querySelector('label[for="' + (window.CSS && CSS.escape ? CSS.escape(el.id) : el.id) + '"]');
      if (l) txt = l.textContent;
    }
    if (!txt) {
      var wrap = el.closest('.af-field, .form-group, .mb-3, [class*="col-"]');
      var lab = wrap && wrap.querySelector('label, .af-lbl, .form-label');
      if (lab) txt = lab.textContent;
    }
    if (!txt) txt = (el.getAttribute('aria-label') || el.name || 'This field').replace(/[_\[\]]+/g, ' ');
    return txt.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
  }

  /* ------------------------------------------------ 1. step meter */
  var meter = document.createElement('div');
  meter.className = 'za-stepmeter';
  meter.setAttribute('aria-live', 'polite');
  meter.innerHTML = '<span class="za-stepmeter__txt"></span><span class="za-stepmeter__bar" aria-hidden="true"><i></i></span>';
  var anchor = document.querySelector('.af-stepper, .step-progress');
  if (anchor && anchor.parentNode) anchor.parentNode.insertBefore(meter, anchor);

  function updateMeter() {
    var cur = contents.indexOf(activeContent());
    var lab = document.querySelector('.af-step.active .af-step-label, .step-progress .step.active .step-label');
    var title = lab ? lab.textContent.trim() : '';
    meter.querySelector('.za-stepmeter__txt').textContent =
      'Step ' + (cur + 1) + ' of ' + contents.length + (title ? ' — ' + title : '');
    meter.querySelector('i').style.width = Math.round(((cur + 1) / contents.length) * 100) + '%';
  }
  updateMeter();

  /* ------------------------------------------------ 2. error summary */
  function missingFields(root) {
    var out = [], seenGroups = {};
    root.querySelectorAll('[required]').forEach(function (el) {
      if (el.disabled || el.type === 'hidden' || el.type === 'file' || !visible(el)) return;
      if (el.type === 'radio') {
        if (seenGroups[el.name]) return;
        seenGroups[el.name] = 1;
        var any = false;
        root.querySelectorAll('input[type="radio"][name="' + el.name + '"]').forEach(function (r) { if (r.checked) any = true; });
        if (!any) out.push(el);
      } else if (el.type === 'checkbox') {
        if (!el.checked) out.push(el);
      } else if (!String(el.value || '').trim()) {
        out.push(el);
      }
    });
    return out;
  }

  function clearSummary() {
    var s = document.getElementById('zaErrSummary');
    if (s) s.remove();
  }

  function showSummary(root, fields) {
    clearSummary();
    var box = document.createElement('div');
    box.id = 'zaErrSummary';
    box.className = 'za-errsummary';
    box.setAttribute('role', 'alert');
    box.tabIndex = -1;
    var h = document.createElement('h2');
    h.textContent = fields.length + ' things need your attention before you can continue';
    var ul = document.createElement('ul');
    fields.forEach(function (f) {
      var li = document.createElement('li');
      var a = document.createElement('a');
      a.href = '#' + ensureId(f);
      a.textContent = labelFor(f);
      a.addEventListener('click', function (e) {
        e.preventDefault();
        f.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (f.focus) f.focus({ preventScroll: true });
      });
      li.appendChild(a);
      ul.appendChild(li);
      f.setAttribute('aria-invalid', 'true');
    });
    box.appendChild(h);
    box.appendChild(ul);
    root.insertBefore(box, root.firstChild);
    box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    box.focus({ preventScroll: true });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('button[id$="NextBtn"]');
    if (!btn || !form.contains(btn)) return;
    var root = activeContent();
    // The form's own validator reports the first problem; take over only when several remain.
    var missing = missingFields(root);
    if (missing.length >= 2) {
      var old = document.getElementById('ap3StepError');
      if (old) old.remove();
      e.preventDefault();
      e.stopImmediatePropagation();
      showSummary(root, missing);
    } else {
      clearSummary();
    }
  }, true);

  // Drop an item from the summary as soon as its field is fixed.
  function onFixed(e) {
    var el = e.target;
    var box = document.getElementById('zaErrSummary');
    if (!box || !el.id) return;
    var ok = el.type === 'checkbox' || el.type === 'radio' ? (el.type === 'radio' || el.checked) : String(el.value || '').trim() !== '';
    if (!ok) return;
    var link = box.querySelector('a[href="#' + el.id + '"]');
    if (link) link.parentNode.remove();
    var left = box.querySelectorAll('li').length;
    if (!left) box.remove();
    else box.querySelector('h2').textContent = left === 1 ? '1 thing needs your attention before you can continue' : left + ' things need your attention before you can continue';
  }
  form.addEventListener('input', onFixed);
  form.addEventListener('change', onFixed);

  /* ------------------------------------------------ 3. inline blur message */
  form.addEventListener('focusout', function (e) {
    var el = e.target;
    if (!el.matches || !el.matches('input[required], select[required], textarea[required]')) return;
    if (el.type === 'radio' || el.type === 'checkbox' || el.type === 'file' || el.type === 'hidden' || !visible(el)) return;
    var errId = ensureId(el) + '-err';
    var existing = document.getElementById(errId);
    if (String(el.value || '').trim()) {
      if (existing) existing.remove();
      el.removeAttribute('aria-invalid');
      return;
    }
    if (existing) return;
    var msg = document.createElement('div');
    msg.id = errId;
    msg.className = 'za-field-err';
    msg.innerHTML = '<i class="ri-error-warning-line" aria-hidden="true"></i> ';
    msg.appendChild(document.createTextNode(labelFor(el) + ' is required.'));
    el.insertAdjacentElement('afterend', msg);
    el.setAttribute('aria-invalid', 'true');
    el.setAttribute('aria-describedby', ((el.getAttribute('aria-describedby') || '') + ' ' + errId).trim());
  });
  form.addEventListener('input', function (e) {
    var el = e.target;
    var m = el.id && document.getElementById(el.id + '-err');
    if (m && String(el.value || '').trim()) {
      m.remove();
      el.removeAttribute('aria-invalid');
    }
  });

  /* ------------------------------------------------ keep in sync with step changes */
  var mo = new MutationObserver(function () {
    updateMeter();
    clearSummary();
  });
  contents.forEach(function (c) { mo.observe(c, { attributes: true, attributeFilter: ['class'] }); });
})();
