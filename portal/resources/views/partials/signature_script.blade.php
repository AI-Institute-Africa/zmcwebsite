<script>
(function () {
  function initPad(block) {
    if (!block || block.dataset.ready === '1') return;
    var canvas = block.querySelector('canvas');
    var input = block.querySelector('input[name="signature_data"]');
    if (!canvas || !input || canvas.offsetParent === null) return;

    block.dataset.ready = '1';
    var ctx = canvas.getContext('2d');
    var ratio = window.devicePixelRatio || 1;
    var width = canvas.clientWidth || 500;
    var height = 120;
    canvas.width = width * ratio;
    canvas.height = height * ratio;
    canvas.style.height = height + 'px';
    ctx.scale(ratio, ratio);
    ctx.lineWidth = 2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#0b3a6e';

    var drawing = false;
    function point(event) {
      var rect = canvas.getBoundingClientRect();
      return [event.clientX - rect.left, event.clientY - rect.top];
    }

    canvas.addEventListener('pointerdown', function (event) {
      var saved = block.querySelector('input[name="use_saved_signature"]');
      if (saved) saved.checked = false;
      drawing = true;
      if (canvas.setPointerCapture) canvas.setPointerCapture(event.pointerId);
      var p = point(event);
      ctx.beginPath();
      ctx.moveTo(p[0], p[1]);
      event.preventDefault();
    });
    canvas.addEventListener('pointermove', function (event) {
      if (!drawing) return;
      var p = point(event);
      ctx.lineTo(p[0], p[1]);
      ctx.stroke();
      event.preventDefault();
    });
    function stop() {
      if (!drawing) return;
      drawing = false;
      input.value = canvas.toDataURL('image/png');
    }
    canvas.addEventListener('pointerup', stop);
    canvas.addEventListener('pointerleave', stop);
    canvas.addEventListener('pointercancel', stop);

    var clear = block.querySelector('[data-signature-clear]');
    if (clear) {
      clear.addEventListener('click', function () {
        ctx.save();
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.restore();
        input.value = '';
      });
    }
  }

  window.zmcInitSignatures = function (root) {
    (root || document).querySelectorAll('[data-signature]').forEach(initPad);
  };

  document.addEventListener('DOMContentLoaded', function () { window.zmcInitSignatures(document); });
  document.addEventListener('shown.bs.modal', function (event) { window.zmcInitSignatures(event.target); });
})();
</script>
