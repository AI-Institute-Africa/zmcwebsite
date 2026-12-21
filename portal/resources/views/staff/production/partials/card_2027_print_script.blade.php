  <script>
    (function () {
      var box = document.getElementById('rotateBack');
      var KEY = 'zmcRotateBack';
      function apply() { document.body.classList.toggle('rotate-back', box.checked); }
      // On by default (the card printer needs the back turned 180 degrees).
      // If someone unticks it, remember that on this computer for later jobs.
      try { if (localStorage.getItem(KEY) === '0') box.checked = false; } catch (e) {}
      apply();
      box.addEventListener('change', function () {
        apply();
        try { localStorage.setItem(KEY, box.checked ? '1' : '0'); } catch (e) {}
      });
    })();
    window.addEventListener('load', function () {
      const images = Array.from(document.images);
      Promise.all(images.map(function (image) {
        if (image.complete) return Promise.resolve();
        return new Promise(function (resolve) {
          image.addEventListener('load', resolve, { once: true });
          image.addEventListener('error', resolve, { once: true });
        });
      })).finally(function () {
        setTimeout(function () {
          if (typeof window.print === 'function') window.print();
        }, 300);
      });
    });
  </script>
