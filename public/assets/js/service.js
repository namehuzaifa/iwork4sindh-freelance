/* ==========================================================================
   The editor of a service: packages, what is included, pictures, questions.
   Data comes from window.SERVICE (resources/views/services/form.blade.php).
   Inputs have data-field="packages.0.price", the name the server uses for its messages.
   ========================================================================== */
(function () {
  const S = window.SERVICE;
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];
  const esc = FL.esc;
  const form = $('#svForm'), save = $('#svSave'), note = $('#svError'), category = $('#svCategory'), currency = $('#svCurrency');
  const NAMES = ['Basic', 'Standard', 'Premium'], REVISIONS = [0, 1, 2, 3, 4, 5, 10];
  let dirty = false, sending = false;

  /* ---------- State. revisions: null means unlimited. A feature knows in which packages it is. ---------- */
  const packages = S.packages.length ? S.packages.map(p => ({ ...p })) : [{ name: NAMES[0], description: '', price: '', days: '', revisions: 1 }];
  const features = S.features.map(name => ({ name, in: new Set(packages.filter(p => p.features.includes(name))) }));
  const faqs = S.faqs.map(f => ({ ...f }));

  const skills = FL.skillPicker($('#svSkills'), {
    skills: S.skills, max: S.max.skills, onChange: () => { dirty = true; FL.clearError($('[data-field="skills"]')); },
    suggestions: () => [...new Set([...S.mySkills, ...(S.suggestions[category.value] || [])])],
  });
  category.addEventListener('change', skills.refresh);
  const box = FL.pictures($('#svPictures'), {
    pictures: S.pictures, max: S.max.pictures,
    onChange: () => { dirty = true; FL.clearError($('[data-field="images"]')); },
    onBusy: (busy) => { save.disabled = busy; },
  });

  /* ---------- Packages ---------- */
  const drawPackages = () => {
    const root = $('#svPackages');
    root.dataset.count = packages.length;
    root.innerHTML = packages.map((p, i) => {
      const id = `svP${i}`, revisions = [...new Set([...REVISIONS, ...(p.revisions === null ? [] : [Number(p.revisions)])])].sort((a, b) => a - b);
      return `<fieldset class="fl-packs__one" data-package="${i}"><legend class="sr-only">Package ${i + 1}</legend>
        <div class="row-between"><strong>Package ${i + 1}</strong>${packages.length > 1 ? `<button class="btn btn-ghost btn-sm btn-icon" type="button" data-remove-package aria-label="Remove package ${i + 1}"><i class="bi bi-trash3"></i></button>` : ''}</div>
        <div class="field"><label class="label" for="${id}n">Name <span class="req">*</span></label><input class="input" id="${id}n" data-key="name" data-field="packages.${i}.name" maxlength="25" value="${esc(p.name)}"></div>
        <div class="field"><label class="label" for="${id}d">What the client gets <span class="req">*</span></label><input class="input" id="${id}d" data-key="description" data-field="packages.${i}.description" maxlength="160" value="${esc(p.description)}" placeholder="e.g. One logo idea in PNG"></div>
        <div class="field"><label class="label" for="${id}p">Price <span class="req">*</span></label><div class="input-group"><span class="addon" data-symbol>${esc(S.symbols[currency.value])}</span><input class="input" id="${id}p" data-key="price" data-field="packages.${i}.price" type="number" min="1" step="any" inputmode="decimal" value="${esc(p.price)}"></div></div>
        <div class="field"><label class="label" for="${id}t">Delivery <span class="req">*</span></label><div class="input-group"><input class="input" id="${id}t" data-key="days" data-field="packages.${i}.days" type="number" min="1" max="365" step="1" inputmode="numeric" value="${esc(p.days)}" placeholder="e.g. 3"><span class="addon">days</span></div></div>
        <div class="field"><label class="label" for="${id}r">Revisions</label><select class="select" id="${id}r" data-key="revisions" data-field="packages.${i}.revisions">${revisions.map(n => `<option value="${n}"${p.revisions !== null && Number(p.revisions) === n ? ' selected' : ''}>${n || 'None'}</option>`).join('')}<option value=""${p.revisions === null ? ' selected' : ''}>Unlimited</option></select></div>
      </fieldset>`;
    }).join('');
    $('#svAddPackage').hidden = packages.length >= S.max.packages;
  };
  $('#svPackages').addEventListener('input', (e) => {
    const key = e.target.dataset.key;
    if (!key) return;
    const p = packages[e.target.closest('[data-package]').dataset.package];
    p[key] = key === 'revisions' && e.target.value === '' ? null : e.target.value;
    if (key === 'name') $$(`[data-pack-name="${packages.indexOf(p)}"]`).forEach(el => { el.textContent = p.name || `Package ${packages.indexOf(p) + 1}`; });
  });
  $('#svPackages').addEventListener('click', (e) => {
    if (!e.target.closest('[data-remove-package]')) return;
    const [gone] = packages.splice(Number(e.target.closest('[data-package]').dataset.package), 1);
    features.forEach(f => f.in.delete(gone));
    dirty = true;
    drawPackages();
    drawFeatures();
  });
  $('#svAddPackage').addEventListener('click', () => {
    const last = packages[packages.length - 1], added = { name: NAMES.find(name => !packages.some(p => p.name === name)) || '', description: '', price: '', days: last.days, revisions: last.revisions };
    packages.push(added);
    features.forEach(f => { if (f.in.has(last)) f.in.add(added); }); // a bigger package usually has all of the smaller one
    dirty = true;
    drawPackages();
    drawFeatures();
    $(`#svP${packages.length - 1}d`).focus();
  });
  currency.addEventListener('change', () => $$('[data-symbol]').forEach(el => { el.textContent = S.symbols[currency.value]; }));

  /* ---------- What is included ---------- */
  const drawFeatures = () => {
    $('#svFeatures').innerHTML = features.map((f, i) => `<div class="fl-inc" data-feature="${i}">
      <div class="field"><input class="input" data-name data-field="features.${i}" maxlength="60" value="${esc(f.name)}" aria-label="Line ${i + 1}" placeholder="e.g. Source file"></div>
      <div class="fl-inc__in">${packages.map((p, n) => `<label class="check"><input type="checkbox" data-in="${n}"${f.in.has(p) ? ' checked' : ''}> <span data-pack-name="${n}">${esc(p.name || `Package ${n + 1}`)}</span></label>`).join('')}</div>
      <button class="btn btn-ghost btn-sm btn-icon" type="button" data-remove-feature aria-label="Remove line ${i + 1}"><i class="bi bi-trash3"></i></button></div>`).join('');
    $('#svAddFeature').hidden = features.length >= S.max.features;
  };
  const addFeature = () => {
    if (features.length >= S.max.features) return;
    features.push({ name: '', in: new Set(packages) });
    dirty = true;
    drawFeatures();
    $('#svFeatures').lastElementChild.querySelector('input').focus();
  };
  $('#svAddFeature').addEventListener('click', addFeature);
  $('#svFeatures').addEventListener('input', (e) => {
    const f = features[e.target.closest('[data-feature]').dataset.feature];
    if ('name' in e.target.dataset) f.name = e.target.value;
    if (e.target.dataset.in) f.in[e.target.checked ? 'add' : 'delete'](packages[e.target.dataset.in]);
  });
  $('#svFeatures').addEventListener('keydown', (e) => { if (e.key === 'Enter' && 'name' in e.target.dataset) { e.preventDefault(); if (e.target.value.trim()) addFeature(); } });
  $('#svFeatures').addEventListener('click', (e) => {
    if (!e.target.closest('[data-remove-feature]')) return;
    features.splice(Number(e.target.closest('[data-feature]').dataset.feature), 1);
    dirty = true;
    drawFeatures();
  });

  /* ---------- Questions and answers ---------- */
  const drawFaqs = () => {
    $('#svFaqs').innerHTML = faqs.map((f, i) => `<div class="fl-faq" data-faq="${i}">
      <div class="row-between"><strong>Question ${i + 1}</strong><button class="btn btn-ghost btn-sm btn-icon" type="button" data-remove-faq aria-label="Remove question ${i + 1}"><i class="bi bi-trash3"></i></button></div>
      <div class="field"><label class="label" for="svQ${i}">Question</label><input class="input" id="svQ${i}" data-key="question" data-field="faqs.${i}.question" maxlength="150" value="${esc(f.question)}" placeholder="e.g. Can I see an example first?"></div>
      <div class="field"><label class="label" for="svA${i}">Answer</label><textarea class="textarea" id="svA${i}" data-key="answer" data-field="faqs.${i}.answer" rows="3" maxlength="600" data-editor>${esc(f.answer)}</textarea></div></div>`).join('');
    $('#svAddFaq').hidden = faqs.length >= S.max.faqs;
  };
  /* The editors write to their text areas; read them before the list is drawn again or sent. */
  const readFaqs = () => $$('[data-faq]').forEach((row, i) => { faqs[i] = { question: $('[data-key=question]', row).value.trim(), answer: $('textarea', row).value }; });
  $('#svAddFaq').addEventListener('click', () => { readFaqs(); faqs.push({ question: '', answer: '' }); dirty = true; drawFaqs(); $(`#svQ${faqs.length - 1}`).focus(); });
  $('#svFaqs').addEventListener('click', (e) => {
    if (!e.target.closest('[data-remove-faq]')) return;
    readFaqs();
    faqs.splice(Number(e.target.closest('[data-faq]').dataset.faq), 1);
    dirty = true;
    drawFaqs();
  });

  /* ---------- Save ---------- */
  const field = (name) => $(`[data-field="${name}"]`);
  const problems = () => {
    const list = [], need = (bad, name, message) => { if (bad) list.push([field(name), message]); };
    need($('#svTitle').value.trim().length < 10, 'title', 'Please write a title of at least 10 characters.');
    need(!category.value, 'category', 'Please choose a category.');
    need(!skills.values().length, 'skills', 'Add at least one skill.');
    need(FL.text($('#svDescription')).length < 100, 'description', 'Please write at least 100 characters about your service.');
    packages.forEach((p, i) => {
      need(!p.name.trim(), `packages.${i}.name`, 'Give this package a name.');
      need(!p.description.trim(), `packages.${i}.description`, 'Say in one line what the client gets.');
      need(!(Number(p.price) >= 1), `packages.${i}.price`, 'Add a price.');
      need(!(Number.isInteger(Number(p.days)) && p.days >= 1 && p.days <= 365), `packages.${i}.days`, 'From 1 to 365 days.');
    });
    need(!box.pictures.length, 'images', 'Add at least one picture. Services with pictures get far more attention.');
    faqs.forEach((f, i) => {
      need(!f.question, `faqs.${i}.question`, 'Write the question, or remove it.');
      need(!FL.text($(`#svA${i}`)), `faqs.${i}.answer`, 'Write the answer, or remove the question.');
    });
    return list;
  };
  const stop = (errors) => {
    FL.showErrors(errors);
    note.textContent = errors.length > 1 ? `${errors.length} things need your attention.` : errors[0][1];
  };
  form.addEventListener('input', () => { dirty = true; note.textContent = ''; });
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (sending || box.busy()) return;
    readFaqs();
    const errors = problems();
    if (errors.length) { stop(errors); return; }
    sending = save.disabled = true;
    note.textContent = '';
    const label = save.innerHTML, lines = features.filter(f => f.name.trim()); // empty lines are left out
    save.innerHTML = '<i class="bi bi-hourglass-split"></i>Saving…';
    try {
      const { redirect } = await FL.request(S.method, S.saveUrl, {
        title: $('#svTitle').value, category: category.value, skills: skills.values(), description: $('#svDescription').value, currency: currency.value,
        packages: packages.map(p => ({ name: p.name, description: p.description, price: p.price, days: p.days, revisions: p.revisions === null ? '' : p.revisions, features: lines.map((f, i) => (f.in.has(p) ? i : null)).filter(i => i !== null) })),
        features: lines.map(f => f.name), needs: $('#svNeeds').value, faqs, ...box.fields(),
      });
      dirty = false;
      location.href = redirect;
    } catch (error) {
      sending = save.disabled = false;
      save.innerHTML = label;
      const seen = new Set(), found = [];
      Object.entries(error.fields || {}).forEach(([key, [message]]) => {
        const line = key.match(/^features\.(\d+)/), root = key.split('.')[0];
        const el = line ? field(`features.${features.indexOf(lines[line[1]])}`) : field(key) || field(root === 'order' ? 'images' : root);
        if (el && !seen.has(el)) { seen.add(el); found.push([el, message]); }
      });
      if (found.length) stop(found); else note.textContent = error.message;
    }
  });
  window.addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });

  drawPackages();
  drawFeatures();
  drawFaqs();
})();
