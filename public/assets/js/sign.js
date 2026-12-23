/* The undertaking: language tabs, and the signature drawn with a finger or mouse, or typed. See <x-undertaking>.
   A drawing is saved as the lines of an SVG path, "M10 20L11 24…", in the size of the viewBox (App\Models\Undertaking). */
(function () {
  const TYPED = 'typed', MAX = 19900;
  const $$ = (s, root) => [...root.querySelectorAll(s)];

  $$('[data-undertaking]', document).forEach(root => {
    const $ = (s) => root.querySelector(s);

    $$('[data-und-lang]', root).forEach(button => button.addEventListener('click', () => {
      const code = button.dataset.undLang;
      $$('[data-und-lang]', root).forEach(b => { b.classList.toggle('is-active', b === button); b.setAttribute('aria-pressed', String(b === button)); });
      $$('[data-und-text]', root).forEach(text => { text.hidden = text.dataset.undText !== code; });
      $('[name=sign_language]').value = code;
    }));

    const value = $('[name=sign_signature]'), name = $('[name=sign_name]');
    const pad = $('[data-sign-pad]'), svg = pad.querySelector('svg'), path = svg.querySelector('path');
    const typed = $('[data-sign-typed]'), hint = $('[data-sign-hint]'), clear = $('[data-sign-clear]');
    const { width, height } = svg.viewBox.baseVal;
    let mode = value.value === TYPED ? 'type' : 'draw';
    let lines = mode === 'draw' ? value.value : '';
    let locked = lines !== ''; // a signature from last time stays as it is until "Sign again"
    let stroke = null, last = null;

    const show = () => {
      const drawing = mode === 'draw';
      $$('[data-sign-mode]', root).forEach(b => { b.classList.toggle('is-active', b.dataset.signMode === mode); b.setAttribute('aria-pressed', String(b.dataset.signMode === mode)); });
      svg.style.display = drawing ? '' : 'none';
      typed.hidden = drawing;
      typed.textContent = name.value.trim() || 'Your name';
      path.setAttribute('d', lines);
      hint.hidden = !drawing || lines !== '';
      clear.hidden = !drawing || lines === '';
      clear.querySelector('span').textContent = locked ? 'Sign again' : 'Clear';
      pad.classList.toggle('is-open', drawing && !locked);
    };
    const save = () => {
      value.value = mode === 'type' ? TYPED : lines;
      value.dispatchEvent(new Event('input', { bubbles: true })); // takes away a message under the field
    };

    const at = (e) => {
      const box = svg.getBoundingClientRect(), fit = (n, max) => Math.min(max, Math.max(0, Math.round(n)));
      return [fit((e.clientX - box.left) * width / box.width, width), fit((e.clientY - box.top) * height / box.height, height)];
    };
    pad.addEventListener('pointerdown', (e) => {
      if (mode !== 'draw' || locked || stroke !== null || (e.pointerType === 'mouse' && e.button !== 0) || lines.length > MAX) return;
      e.preventDefault();
      stroke = e.pointerId;
      pad.setPointerCapture(stroke);
      last = at(e);
      lines += `M${last[0]} ${last[1]}L${last[0]} ${last[1]}`; // a dot, if nothing follows
      show();
    });
    pad.addEventListener('pointermove', (e) => {
      if (e.pointerId !== stroke) return;
      const events = e.getCoalescedEvents?.() || [];
      (events.length ? events : [e]).forEach(point => {
        const [x, y] = at(point);
        if (Math.hypot(x - last[0], y - last[1]) < 2 || lines.length > MAX) return;
        last = [x, y];
        lines += `L${x} ${y}`;
      });
      path.setAttribute('d', lines);
    });
    const lift = (e) => { if (e.pointerId === stroke) { stroke = null; save(); } };
    pad.addEventListener('pointerup', lift);
    pad.addEventListener('pointercancel', lift);

    clear.addEventListener('click', () => { lines = ''; locked = false; show(); save(); });
    $$('[data-sign-mode]', root).forEach(b => b.addEventListener('click', () => { mode = b.dataset.signMode; show(); save(); }));
    name.addEventListener('input', () => { typed.textContent = name.value.trim() || 'Your name'; });
    show();
  });
})();
