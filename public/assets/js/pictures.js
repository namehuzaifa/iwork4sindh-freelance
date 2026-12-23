/* ==========================================================================
   Pictures to add, sort and remove, for <x-picture-box>. Used by the portfolio and the service editor.
   They stay in the browser until the form is sent; ImageStore::arrange() on the server reads images[] and order[].
   ========================================================================== */
(function () {
  /** root holds the box and a [data-pics-count]. pictures: [{ url, name }] are the saved ones; new ones have a "file". */
  FL.pictures = (root, { pictures: saved = [], max, onChange = () => {}, onRemove = () => {}, onBusy = () => {} }) => {
    const $ = (s, from = root) => from.querySelector(s);
    const list = $('[data-pics]'), drop = $('[data-pics-drop]'), input = $('input[type=file]', drop), error = $('[data-pics-error]');
    const pictures = saved.map(p => ({ ...p }));
    let busy = 0;

    const draw = () => {
      $('[data-pics-count]').textContent = `(${pictures.length} of ${max})`;
      drop.hidden = pictures.length >= max;
      list.innerHTML = pictures.map((p, i) => `<figure class="fl-pf__pic" draggable="true" data-i="${i}"><img src="${FL.esc(p.url)}" alt="Picture ${i + 1}" draggable="false"><span class="fl-pf__n">${i + 1}</span>
        <figcaption><button type="button" data-move="-1" aria-label="Move picture ${i + 1} earlier"${i ? '' : ' disabled'}><i class="bi bi-arrow-left"></i></button><button type="button" data-move="1" aria-label="Move picture ${i + 1} later"${i < pictures.length - 1 ? '' : ' disabled'}><i class="bi bi-arrow-right"></i></button><button type="button" data-remove aria-label="Remove picture ${i + 1}"><i class="bi bi-trash3"></i></button></figcaption></figure>`).join('');
    };
    const changed = () => { onChange(); draw(); };
    const move = (from, to) => { pictures.splice(to, 0, pictures.splice(from, 1)[0]); changed(); };
    const add = async (files) => {
      error.textContent = '';
      const room = max - pictures.length, chosen = [...files];
      if (chosen.length > room) error.textContent = `You can add up to ${max} pictures. Only the first ${room} of these were added.`;
      onBusy(++busy > 0);
      for (const file of chosen.slice(0, room)) {
        try {
          const small = await FL.shrinkImage(file, 1600, { screenshot: true });
          pictures.push({ file: small, url: URL.createObjectURL(small) });
          changed();
        } catch (err) { error.textContent = `${file.name}: ${err.message}`; }
      }
      onBusy(--busy > 0);
    };

    input.addEventListener('change', () => { add(input.files).then(() => { input.value = ''; }); });
    ['dragenter', 'dragover'].forEach(name => drop.addEventListener(name, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
    ['dragleave', 'drop'].forEach(name => drop.addEventListener(name, (e) => { e.preventDefault(); drop.classList.remove('is-over'); }));
    drop.addEventListener('drop', (e) => { if (e.dataTransfer.files.length) add(e.dataTransfer.files); });
    list.addEventListener('click', (e) => {
      const i = Number(e.target.closest('[data-i]')?.dataset.i), arrow = e.target.closest('[data-move]');
      if (arrow) {
        const to = i + Number(arrow.dataset.move);
        move(i, to);
        ($(`[data-i="${to}"] [data-move="${arrow.dataset.move}"]:not(:disabled)`, list) || $(`[data-i="${to}"] [data-move]:not(:disabled)`, list))?.focus();
      }
      if (e.target.closest('[data-remove]')) {
        const [gone] = pictures.splice(i, 1);
        onRemove(gone);
        if (gone.file) URL.revokeObjectURL(gone.url);
        error.textContent = '';
        changed();
      }
    });
    let dragged = null;
    list.addEventListener('dragstart', (e) => { dragged = Number(e.target.closest('[data-i]').dataset.i); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', ''); });
    list.addEventListener('dragover', (e) => { if (dragged !== null) e.preventDefault(); });
    list.addEventListener('drop', (e) => {
      const target = e.target.closest('[data-i]');
      if (dragged === null || !target) return;
      e.preventDefault();
      move(dragged, Number(target.dataset.i));
    });
    list.addEventListener('dragend', () => { dragged = null; });

    draw();
    return {
      pictures,                 // this very list: read it, do not replace it
      busy: () => busy > 0,
      error: (message) => { error.textContent = message; },
      /** The fields for FL.request: the new files, and the order of all pictures. */
      fields: () => {
        const files = pictures.filter(p => p.file);
        return { images: files.map(p => p.file), order: pictures.length ? pictures.map(p => p.name || `new:${files.indexOf(p)}`) : '' };
      },
    };
  };
})();
