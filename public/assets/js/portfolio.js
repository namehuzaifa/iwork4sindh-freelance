/* ==========================================================================
   The full-page portfolio editor: details → preview → thumbnail → publish.
   Data comes from window.PORTFOLIO (resources/views/freelancer/portfolio-edit.blade.php).
   Pictures stay in the browser until "Publish"; the server cuts the thumbnail.
   ========================================================================== */
(function () {
  const P = window.PORTFOLIO;
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];
  const esc = FL.esc;
  const form = $('#pfForm'), error = $('#pfError'), next = $('#pfNext'), back = $('#pfBack'), picError = $('#pfPicError');
  const LAST = 3;
  let step = 1, dirty = false, busy = 0, finished = false;

  /* Each picture: { url, name (a saved file) or file (a new one), crop: {x, y, w} once chosen, width, height } */
  let pictures = P.pictures.map(p => ({ ...p }));
  let cover = pictures[P.cover] || pictures[0] || null;
  if (cover && P.crop) cover.crop = { x: Number(P.crop.x), y: Number(P.crop.y), w: Number(P.crop.w) };

  const skills = FL.skillPicker($('#pfSkills'), { skills: P.skills, max: P.maxSkills, suggestions: () => P.suggestions, onChange: () => { dirty = true; } });

  /* ---------- Pictures ---------- */
  const list = $('#pfPics');
  const drawPictures = () => {
    $('#pfCount').textContent = `(${pictures.length} of ${P.maxPictures})`;
    $('#pfDrop').hidden = pictures.length >= P.maxPictures;
    list.innerHTML = pictures.map((p, i) => `<figure class="fl-pf__pic" draggable="true" data-i="${i}"><img src="${esc(p.url)}" alt="Picture ${i + 1}" draggable="false"><span class="fl-pf__n">${i + 1}</span>
      <figcaption><button type="button" data-move="-1" aria-label="Move picture ${i + 1} earlier"${i ? '' : ' disabled'}><i class="bi bi-arrow-left"></i></button><button type="button" data-move="1" aria-label="Move picture ${i + 1} later"${i < pictures.length - 1 ? '' : ' disabled'}><i class="bi bi-arrow-right"></i></button><button type="button" data-remove aria-label="Remove picture ${i + 1}"><i class="bi bi-trash3"></i></button></figcaption></figure>`).join('');
  };
  const move = (from, to) => { pictures.splice(to, 0, pictures.splice(from, 1)[0]); dirty = true; drawPictures(); };
  const addPictures = async (files) => {
    picError.textContent = '';
    const room = P.maxPictures - pictures.length, chosen = [...files];
    if (chosen.length > room) picError.textContent = `A project can have up to ${P.maxPictures} pictures. Only the first ${room} of these were added.`;
    busy++;
    next.disabled = true;
    for (const file of chosen.slice(0, room)) {
      try {
        const small = await FL.shrinkImage(file, 1600, { screenshot: true });
        pictures.push({ file: small, url: URL.createObjectURL(small) });
        dirty = true;
        error.textContent = '';
        drawPictures();
      } catch (err) { picError.textContent = `${file.name}: ${err.message}`; }
    }
    busy--;
    next.disabled = busy > 0;
  };
  $('#pfFiles').addEventListener('change', (e) => { addPictures(e.target.files).then(() => { e.target.value = ''; }); });
  const drop = $('#pfDrop');
  ['dragenter', 'dragover'].forEach(name => drop.addEventListener(name, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
  ['dragleave', 'drop'].forEach(name => drop.addEventListener(name, (e) => { e.preventDefault(); drop.classList.remove('is-over'); }));
  drop.addEventListener('drop', (e) => { if (e.dataTransfer.files.length) addPictures(e.dataTransfer.files); });
  list.addEventListener('click', (e) => {
    const i = Number(e.target.closest('[data-i]')?.dataset.i), arrow = e.target.closest('[data-move]');
    if (arrow) {
      const to = i + Number(arrow.dataset.move);
      move(i, to);
      ($(`[data-i="${to}"] [data-move="${arrow.dataset.move}"]:not(:disabled)`, list) || $(`[data-i="${to}"] [data-move]:not(:disabled)`, list))?.focus();
    }
    if (e.target.closest('[data-remove]')) {
      const [gone] = pictures.splice(i, 1);
      if (gone === cover) cover = null;
      if (gone.file) URL.revokeObjectURL(gone.url);
      picError.textContent = '';
      dirty = true;
      drawPictures();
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

  /* ---------- Preview: the same blocks as the public page (freelancer/portfolio.blade.php) ---------- */
  const values = () => ({
    title: $('#pfTitle').value.trim(), role: $('#pfRole').value.trim(), description: $('#pfDescription').value, url: $('#pfUrl').value.trim(), skills: skills.values(),
  });
  const drawPreview = () => {
    const v = values(), box = $('#pfPreview');
    box.innerHTML = `<div class="fl-work__info"><div class="card"><h2 class="fl-work__title break-anywhere">${esc(v.title)}</h2>
        ${v.role ? `<p class="fl-work__role"><span>My role</span>${esc(v.role)}</p>` : ''}
        ${FL.text($('#pfDescription')) ? '<h3>Project description</h3><div class="rich break-anywhere" data-text></div>' : ''}
        ${v.skills.length ? `<h3>Skills and deliverables</h3><div class="fl-skills">${v.skills.map(s => `<span class="chip chip--sm">${esc(s)}</span>`).join('')}</div>` : ''}
        ${v.url ? `<p class="fl-work__link break-anywhere"><i class="bi bi-link-45deg"></i>${esc(v.url)}</p>` : ''}
        <p class="help mt-6 mb-0">Published on ${esc(P.today)}</p></div></div>
      <div class="fl-work__pics">${pictures.map((p, i) => `<img src="${esc(p.url)}" alt="Picture ${i + 1}">`).join('') || '<div class="card text-muted">No pictures added. Clients can open your link.</div>'}</div>`;
    const text = $('[data-text]', box);
    // The editor's own content: it only ever holds the simple tags the editor allows
    if (text) { const area = $('#pfDescription').editor; if (area) text.append(...[...area.childNodes].map(n => n.cloneNode(true))); else text.textContent = v.description; }
  };

  /* ---------- Thumbnail ----------
     crop.x and crop.y are the top left corner of the frame, as parts of the picture's width and height; crop.w is the
     width of the frame in picture-widths. ImageStore::thumbnail() on the server uses the same numbers. */
  const frame = $('#cropFrame'), image = $('#cropImage'), small = $('#cropSmall'), zoom = $('#cropZoom');
  const fill = (p) => Math.min(1, p.height / (p.width * 0.75));        // the picture covers the whole frame
  const widest = (p) => Math.max(1, p.height / (p.width * 0.75));      // the whole picture fits in the frame
  const closest = (p) => fill(p) / 4;
  const high = (p) => p.crop.w * p.width * 0.75 / p.height;            // height of the frame in picture-heights
  const between = (value, size) => Math.min(Math.max(value, Math.min(0, 1 - size)), Math.max(0, 1 - size));
  const measure = (p) => p.width ? Promise.resolve(p) : new Promise((resolve, reject) => {
    const probe = new Image();
    probe.onload = () => { p.width = probe.naturalWidth; p.height = probe.naturalHeight; resolve(p); };
    probe.onerror = () => reject(new Error('This picture could not be opened.'));
    probe.src = p.url;
  });
  const place = () => {
    const c = cover.crop;
    c.w = Math.min(Math.max(c.w, closest(cover)), widest(cover));
    c.x = between(c.x, c.w);
    c.y = between(c.y, high(cover));
    [image, small].forEach(el => {
      el.style.width = `${100 / c.w}%`;
      el.style.left = `${-c.x / c.w * 100}%`;
      el.style.top = `${-c.y / high(cover) * 100}%`;
    });
    zoom.value = Math.round(Math.log(c.w / widest(cover)) / Math.log(closest(cover) / widest(cover)) * 100);
  };
  const setZoom = (value) => {
    const c = cover.crop, oldHigh = high(cover), x = c.x + c.w / 2, y = c.y + oldHigh / 2;
    c.w = widest(cover) * (closest(cover) / widest(cover)) ** (Math.min(100, Math.max(0, value)) / 100);
    c.x = x - c.w / 2; // the middle stays where it is
    c.y = y - high(cover) / 2;
    dirty = true;
    place();
  };
  const start = (p) => ({ x: (1 - fill(p)) / 2, y: 0, w: fill(p) });
  const choose = async (p) => {
    cover = await measure(p);
    cover.crop ??= start(cover);
    image.src = small.src = cover.url;
    $$('button', $('#cropList')).forEach((b, i) => b.setAttribute('aria-pressed', String(pictures[i] === cover)));
    place();
  };
  const drawThumbnail = async () => {
    $('#cropList').innerHTML = pictures.map((p, i) => `<button type="button" data-pick="${i}" aria-label="Use picture ${i + 1}"><img src="${esc(p.url)}" alt=""></button>`).join('');
    const v = values();
    $('#cropCaption').innerHTML = `${esc(v.title)}${v.role ? `<small>${esc(v.role)}</small>` : ''}`;
    try { await choose(cover || pictures[0]); } catch (err) { error.textContent = err.message; }
  };
  $('#cropList').addEventListener('click', (e) => {
    const button = e.target.closest('[data-pick]');
    if (button) { dirty = true; choose(pictures[Number(button.dataset.pick)]).catch(err => { error.textContent = err.message; }); }
  });
  zoom.addEventListener('input', () => setZoom(Number(zoom.value)));
  $$('[data-zoom]').forEach(b => b.addEventListener('click', () => setZoom(Number(zoom.value) + Number(b.dataset.zoom))));
  $('#cropReset').addEventListener('click', () => { cover.crop = start(cover); dirty = true; place(); });
  let grab = null;
  frame.addEventListener('pointerdown', (e) => { if (!cover?.crop) return; grab = { x: e.clientX, y: e.clientY, crop: { ...cover.crop } }; frame.setPointerCapture(e.pointerId); frame.classList.add('is-moving'); });
  frame.addEventListener('pointermove', (e) => {
    if (!grab) return;
    cover.crop.x = grab.crop.x - (e.clientX - grab.x) / frame.clientWidth * cover.crop.w;
    cover.crop.y = grab.crop.y - (e.clientY - grab.y) / frame.clientHeight * high(cover);
    dirty = true;
    place();
  });
  ['pointerup', 'pointercancel'].forEach(name => frame.addEventListener(name, () => { grab = null; frame.classList.remove('is-moving'); }));
  frame.addEventListener('wheel', (e) => { if (!cover?.crop) return; e.preventDefault(); setZoom(Number(zoom.value) - Math.sign(e.deltaY) * 4); }, { passive: false });
  frame.addEventListener('keydown', (e) => {
    const by = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] }[e.key];
    if (!by || !cover?.crop) return;
    e.preventDefault();
    cover.crop.x -= by[0] * cover.crop.w * 0.03; // the picture moves the way the arrow points
    cover.crop.y -= by[1] * high(cover) * 0.03;
    dirty = true;
    place();
  });

  /* ---------- Steps ---------- */
  const lastStep = () => pictures.length ? LAST : 2; // without pictures there is no thumbnail to choose
  const problem = () => {
    const v = values();
    if (!v.title) return ['Please add a project title.', '#pfTitle'];
    if (v.url && !/^https?:\/\/[^\s/]+\.[^\s]+$/i.test(v.url)) return ['The link must be a full address that starts with https://', '#pfUrl'];
    if (FL.text($('#pfDescription')).length > 3000) return ['The description can be up to 3,000 characters.', null];
    if (!pictures.length && !v.url) return ['Add at least one picture, or a link to the project.', null];
    return null;
  };
  const show = (to, remember = true) => {
    step = Math.min(to, lastStep());
    $$('[data-pf-step]').forEach(el => { el.hidden = Number(el.dataset.pfStep) !== step; });
    $$('#pfSteps li').forEach((li, i) => {
      li.hidden = i + 1 > lastStep() && step > 1;
      li.classList.toggle('is-done', i + 1 < step);
      li.classList.toggle('is-current', i + 1 === step);
    });
    back.hidden = step === 1;
    next.innerHTML = step === lastStep() && step > 1 ? '<i class="bi bi-check2-circle"></i>Publish' : `Next: ${step === 1 ? 'preview' : 'thumbnail'} <i class="bi bi-arrow-right"></i>`;
    error.textContent = '';
    if (step === 2) drawPreview();
    if (step === 3) drawThumbnail();
    if (remember) history.pushState({ step }, '');
    window.scrollTo({ top: 0 });
  };
  const fixUrl = () => { const input = $('#pfUrl'), value = input.value.trim(); if (value && !/^[a-z]+:/i.test(value)) input.value = `https://${value}`; };

  const publish = async () => {
    next.disabled = true;
    back.disabled = true;
    next.innerHTML = '<i class="bi bi-hourglass-split"></i>Publishing…';
    const v = values(), files = pictures.filter(p => p.file);
    try {
      const answer = await FL.request(P.id ? 'PUT' : 'POST', P.saveUrl, {
        ...v,
        skills: v.skills.length ? v.skills : '',
        images: files.map(p => p.file),
        order: pictures.length ? pictures.map(p => p.name || `new:${files.indexOf(p)}`) : '',
        ...(cover?.crop && pictures.includes(cover) ? { cover: pictures.indexOf(cover), crop: cover.crop } : {}),
      });
      finished = true;
      location.href = answer.itemUrl;
    } catch (err) {
      // Messages about the text or the pictures belong to the first step
      const field = Object.keys(err.fields || {})[0];
      if (field && !/^(crop|cover)/.test(field)) show(1);
      else show(step, false);
      error.textContent = err.message;
      next.disabled = false;
      back.disabled = false;
    }
  };
  form.addEventListener('input', () => { dirty = true; error.textContent = ''; });
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    if (busy) return;
    fixUrl();
    const [message, field] = problem() || [];
    if (message) {
      if (step !== 1) show(1);
      error.textContent = message;
      if (field) $(field).focus();
      return;
    }
    if (step < lastStep()) show(step + 1); else publish();
  });
  back.addEventListener('click', () => history.back());
  window.addEventListener('popstate', (e) => show(e.state?.step || 1, false));
  window.addEventListener('beforeunload', (e) => { if (dirty && !finished) e.preventDefault(); });

  history.replaceState({ step: 1 }, '');
  drawPictures();
  show(1, false);
})();
