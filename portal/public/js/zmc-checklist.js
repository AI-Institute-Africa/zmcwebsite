/* Requirement checklists (applicant requirements pages).
   Each <ul class="za-checklist" data-key="..."> gets a progress bar and remembers ticks on this device. */
(function () {
  'use strict';
  var store = {
    get: function (k) { try { return JSON.parse(localStorage.getItem(k) || '[]'); } catch (e) { return []; } },
    set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* storage full or blocked */ } }
  };

  document.querySelectorAll('ul.za-checklist').forEach(function (ul) {
    var key = 'zmc.req.' + (ul.getAttribute('data-key') || '');
    var boxes = Array.prototype.slice.call(ul.querySelectorAll('input[type="checkbox"]'));
    if (!boxes.length) return;
    var saved = store.get(key);

    var wrap = document.createElement('div');
    wrap.className = 'mb-3';
    wrap.innerHTML = '<div class="d-flex justify-content-between small mb-1"><span class="za-prog-text" aria-live="polite"></span></div>' +
      '<div class="za-progress" role="progressbar" aria-label="Documents ready" aria-valuemin="0"><i></i></div>';
    ul.parentNode.insertBefore(wrap, ul);
    var text = wrap.querySelector('.za-prog-text');
    var bar = wrap.querySelector('.za-progress');

    function render() {
      var done = boxes.filter(function (b) { return b.checked; }).length;
      text.textContent = done + ' of ' + boxes.length + ' ready';
      bar.setAttribute('aria-valuemax', boxes.length);
      bar.setAttribute('aria-valuenow', done);
      bar.firstChild.style.width = Math.round((done / boxes.length) * 100) + '%';
    }

    boxes.forEach(function (b, i) {
      b.checked = saved.indexOf(i) !== -1;
      b.addEventListener('change', function () {
        store.set(key, boxes.map(function (x, n) { return x.checked ? n : -1; }).filter(function (n) { return n >= 0; }));
        render();
      });
    });
    render();
  });
})();
