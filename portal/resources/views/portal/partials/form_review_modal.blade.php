{{--
  Generic "review before submit" modal for multi-step portal forms.

  Usage (after the form markup):
    @include('portal.partials.form_review_modal')
    zmcShowFormReview('ap2Form', { title: 'Review Your AP2 Application', onConfirm: () => doSubmit() });

  The summary is built from the live form DOM: each .section-card (or step) becomes a
  block; labelled inputs become label/value rows; tables become one row per entry;
  file inputs list the chosen file names; checkboxes show Yes/No.
--}}
<div class="modal fade" id="zmcFormReviewModal" tabindex="-1" aria-labelledby="zmcFormReviewTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="zmcFormReviewTitle"><i class="ri-file-search-line me-2"></i>Review Your Application</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="zmcFormReviewBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Edit Application</button>
        <button type="button" class="btn btn-primary" id="zmcFormReviewConfirmBtn">
          <i class="ri-send-plane-line me-2"></i>Confirm &amp; Submit
        </button>
      </div>
    </div>
  </div>
</div>

<script>
  (function () {
    function esc(s) {
      return String(s == null ? '' : s)
        .replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');
    }

    function labelFor(el, form) {
      if (el.type === 'radio') {
        // The question is the group's heading label, not the option's own label.
        for (let n = el.parentElement; n && n !== form; n = n.parentElement) {
          const l = Array.from(n.children).find(c => c.matches && c.matches('label.form-label, .form-label, .af-lbl'));
          if (l) return l.textContent;
        }
        return el.name || '';
      }
      if (el.id) {
        const l = form.querySelector('label[for="' + (window.CSS && CSS.escape ? CSS.escape(el.id) : el.id) + '"]');
        if (l) return l.textContent;
      }
      if (/(country_code|dial)/i.test(el.name || '')) return 'Dial code';
      const wrap = el.closest('.form-field, .af-field, .mb-3, .col-12, .col-md-6, .col-md-4, .col-md-3');
      const l = wrap && wrap.querySelector('.form-label, .af-lbl, label');
      return l ? l.textContent : (el.getAttribute('placeholder') || el.name || '');
    }

    // Hidden by conditional logic (not merely on another wizard step).
    function isConditionallyHidden(el, form) {
      for (let n = el; n && n !== form; n = n.parentElement) {
        if (n.hidden || (n.classList && n.classList.contains('d-none'))) return true;
        const st = (n.getAttribute && n.getAttribute('style')) || '';
        if (/display\s*:\s*none/i.test(st)) return true;
      }
      return false;
    }

    function clean(t) { return String(t || '').replace(/\s+/g, ' ').replace(/\*+$/, '').trim(); }

    function valueOf(el) {
      if (el.tagName === 'SELECT') {
        if (el.selectedIndex < 0 || String(el.value || '') === '') return ''; // placeholder option = nothing chosen
        return el.options[el.selectedIndex].text.trim();
      }
      return String(el.value || '').trim();
    }

    function tableHtml(table) {
      const heads = Array.from(table.querySelectorAll('thead th')).map(th => clean(th.textContent));
      const rows = Array.from(table.querySelectorAll('tbody tr')).map(tr => {
        const cells = Array.from(tr.querySelectorAll('td')).map(td => {
          const c = td.querySelector('input:not([type=hidden]), select, textarea');
          return c ? valueOf(c) : '';
        });
        return cells;
      }).filter(r => r.some(v => v !== ''));
      if (!rows.length) return '<p class="text-muted small mb-2">None entered.</p>';
      const hasAction = heads.length && /^action$/i.test(heads[heads.length - 1]);
      const cols = hasAction ? heads.slice(0, -1) : heads;
      return '<div class="table-responsive"><table class="table table-sm table-bordered align-middle" style="font-size:12px;">' +
        '<thead><tr><th>#</th>' + cols.map(h => '<th>' + esc(h) + '</th>').join('') + '</tr></thead><tbody>' +
        rows.map((r, i) => '<tr><td>' + (i + 1) + '</td>' + cols.map((_, j) => '<td>' + esc(r[j] || '-') + '</td>').join('') + '</tr>').join('') +
        '</tbody></table></div>';
    }

    function blockHtml(root, form) {
      let rows = '';
      const done = new Set();
      root.querySelectorAll('table').forEach(t => {
        t.querySelectorAll('input, select, textarea').forEach(i => done.add(i));
      });
      const seenRadio = new Set();
      root.querySelectorAll('input, select, textarea').forEach(el => {
        if (done.has(el) || isConditionallyHidden(el, form) || el.type === 'hidden' || el.type === 'button' || el.type === 'submit' || el.disabled) return;
        if (el.name === '_token') return;
        let val;
        if (el.type === 'file') {
          val = Array.from(el.files || []).map(f => f.name).join(', ');
          const saved = el.closest('.form-field') && el.closest('.form-field').querySelectorAll('.existing-doc-item .doc-name');
          if (!val && saved && saved.length) val = Array.from(saved).map(n => n.textContent.trim()).join(', ');
          val = val || 'Not attached';
        } else if (el.type === 'radio') {
          if (seenRadio.has(el.name)) return;
          seenRadio.add(el.name);
          const chosen = form.querySelector('input[type=radio][name="' + el.name + '"]:checked');
          val = chosen ? ((chosen.id && form.querySelector('label[for="' + chosen.id + '"]')?.textContent) || chosen.value) : '-';
        } else if (el.type === 'checkbox') {
          val = el.checked ? 'Yes' : 'No';
        } else {
          val = valueOf(el) || '-';
        }
        const label = clean(labelFor(el, form));
        if (!label) return;
        rows += '<div class="row mb-1" style="font-size:13px;"><div class="col-sm-5 fw-semibold">' + esc(label) +
          '</div><div class="col-sm-7" style="white-space:pre-wrap;">' + esc(val) + '</div></div>';
      });
      root.querySelectorAll('table').forEach(t => {
        if (isConditionallyHidden(t, form)) return;
        const cap = t.closest('.form-field, .table-responsive, div');
        const title = cap && cap.querySelector('.form-label, h4, h5, h6');
        rows += (title ? '<div class="fw-semibold mt-2 mb-1" style="font-size:13px;">' + esc(clean(title.textContent)) + '</div>' : '') + tableHtml(t);
      });
      return rows;
    }

    window.zmcShowFormReview = function (formId, opts) {
      opts = opts || {};
      const form = document.getElementById(formId);
      if (!form) { if (opts.onConfirm) opts.onConfirm(); return; }
      const body = document.getElementById('zmcFormReviewBody');
      let html = '';
      let sections = form.querySelectorAll('.section-card');
      if (!sections.length) sections = form.querySelectorAll('.card'); // e.g. AP5 confirm forms
      sections.forEach(card => {
        const t = card.querySelector('.section-title, h3, h4, h5');
        const inner = blockHtml(card, form);
        if (!inner) return;
        html += '<div class="border rounded p-3 mb-3"><div class="fw-bold mb-2">' + (t ? esc(clean(t.textContent)) : '') + '</div>' + inner + '</div>';
      });
      if (!sections.length) html = '<div class="border rounded p-3">' + blockHtml(form, form) + '</div>';
      body.innerHTML = html;
      if (opts.title) document.getElementById('zmcFormReviewTitle').innerHTML = '<i class="ri-file-search-line me-2"></i>' + esc(opts.title);

      const modalEl = document.getElementById('zmcFormReviewModal');
      const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      const oldBtn = document.getElementById('zmcFormReviewConfirmBtn');
      const btn = oldBtn.cloneNode(true); // drop previous listeners
      oldBtn.parentNode.replaceChild(btn, oldBtn);
      btn.addEventListener('click', function () {
        modal.hide();
        if (opts.onConfirm) opts.onConfirm();
      });
      modal.show();
    };
  })();
</script>
