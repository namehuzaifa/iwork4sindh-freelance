/* Post a project (6 steps) and "Edit project" (all parts on one page).
   Data comes from window.PROJECT (resources/views/projects/form.blade.php). */
(function () {
  const P = window.PROJECT;
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];
  const form = $('#projectForm'), error = $('#projectError'), last = P.steps.length;
  const value = (name) => form.elements[name].value.trim();
  const isHourly = () => value('budget_type') === 'hourly';
  const isCustom = () => value('duration') === 'custom'; // "Other": the client types the days
  let step = 1, dirty = false, finished = false;

  /* ---------- Skills, budget and description ---------- */
  const skills = FL.skillPicker($('#pSkills'), {
    skills: P.skills, max: P.maxSkills, suggestions: () => P.suggestions[value('category')] || [], onChange: () => { dirty = true; },
  });
  $('#pCategory').addEventListener('change', skills.refresh);

  const syncBudget = () => {
    const currency = value('currency'), amount = Number(value('budget_min'));
    $$('[data-currency]').forEach(el => { el.textContent = currency; });
    $('#pMaxBox').hidden = !isHourly();
    $('[data-min-label]').textContent = isHourly() ? 'From (per hour)' : 'Project budget';
    const other = currency === 'PKR' ? 'USD' : 'PKR';
    $('#pHint').textContent = amount > 0 ? `About ${FL.money(Math.round(amount * P.pkr[currency] / P.pkr[other]), other)}${isHourly() ? '/hr' : ''}` : '';
  };
  form.addEventListener('input', (e) => { dirty = true; error.textContent = ''; if (['budget_type', 'currency', 'budget_min'].includes(e.target.name)) syncBudget(); });
  const syncDays = () => { $('#pDaysBox').hidden = !isCustom(); };
  form.addEventListener('change', (e) => {
    if (e.target.name !== 'duration') return;
    syncDays();
    if (isCustom()) $('#pDays').focus();
  });

  const attachments = FL.fileBox($('[data-file-box]', form), () => { dirty = true; });

  /* ---------- Checks: the same rules as ProjectRequest, so mistakes show before sending ---------- */
  const problem = (n) => {
    if (n === 1) {
      if (value('title').length < 5 || !value('category')) return 'Please add a title (at least 5 characters) and choose a category.';
    } else if (n === 2) {
      if (!skills.values().length) return 'Please add at least one skill.';
    } else if (n === 3) {
      const days = Number(value('duration_days'));
      if (isCustom() && !(Number.isInteger(days) && days >= 1 && days <= Number($('#pDays').max))) return `Please enter the number of days, from 1 to ${$('#pDays').max}.`;
    } else if (n === 4) {
      const from = Number(value('budget_min')), to = Number(value('budget_max'));
      if (!(from >= 1) || (isHourly() && !(to >= 1))) return 'Please enter your budget.';
      if (isHourly() && from > to) return 'The “From” rate should be lower than “To”.';
    } else if (n === 5 && FL.text($('#pDescription')).length < 50) return 'Please write at least 50 characters in the description.';
    return '';
  };

  /* ---------- Steps ---------- */
  const chosen = (name) => $(`[name="${name}"]:checked`, form).closest('label').querySelector('strong').textContent;
  const review = () => {
    const category = $('#pCategory'), money = (name) => FL.money(value(name), value('currency')), text = FL.text($('#pDescription'));
    const rows = [
      ['Title', value('title')], ['Category', category.options[category.selectedIndex].text], ['Skills', skills.values().join(', ')],
      ['Size', chosen('size')], ['Duration', isCustom() ? `${value('duration_days')} ${value('duration_days') === '1' ? 'day' : 'days'}` : chosen('duration')], ['Time per week', chosen('commitment')], ['Experience', chosen('experience_level')], ['Who can apply', chosen('talent_scope')],
      ['Budget', isHourly() ? `Hourly: ${money('budget_min')} – ${money('budget_max')}/hr` : `Fixed price: ${money('budget_min')}`],
      ['Description', text.length > 220 ? `${text.slice(0, 220)}…` : text],
      ['Attachments', attachments.names().join(', ') || 'None'], ['Screening question', value('screening_question') || 'None'],
    ];
    $('#pReview').innerHTML = rows.map(([label, content]) => `<dt>${label}</dt><dd class="break-anywhere">${FL.esc(content)}</dd>`).join('');
  };
  const show = () => {
    $$('[data-step]', form).forEach(panel => { panel.hidden = Number(panel.dataset.step) !== step; });
    $$('#steps li').forEach((li, i) => {
      li.classList.toggle('is-done', i + 1 < step);
      li.classList.toggle('is-current', i + 1 === step);
      $('.fl-steps__n', li).innerHTML = i + 1 < step ? '<i class="bi bi-check-lg"></i>' : i + 1;
    });
    $('#stepLabel').textContent = `Step ${step} of ${last} — ${P.steps[step - 1]}`;
    $('#stepBar').style.width = `${step / last * 100}%`;
    $('#back').style.visibility = step === 1 ? 'hidden' : 'visible';
    $('#next').innerHTML = step === last ? '<i class="bi bi-send"></i>Post project' : `Next: ${FL.esc(P.steps[step])} <i class="bi bi-arrow-right"></i>`;
    error.textContent = '';
    if (step === last) review();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };
  /* Which step a server message belongs to */
  const stepOf = (field) => {
    const found = [['title', 'category'], ['skills'], ['size', 'duration', 'duration_days', 'commitment', 'experience_level', 'talent_scope'], ['budget_type', 'currency', 'budget_min', 'budget_max'], ['description', 'files', 'screening_question']].findIndex(names => names.includes(field.split('.')[0]));
    return found < 0 ? last : found + 1;
  };
  const goTo = (n) => {
    if (P.editing) $(`[data-step="${n}"]`, form)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    else { step = n; show(); }
  };

  const send = async () => {
    const button = $('#next'), data = new FormData(form);
    skills.values().forEach(name => data.append('skills[]', name));
    attachments.append(data);
    button.disabled = true;
    try {
      const answer = await FL.request(form.dataset.method, form.action, data);
      finished = true;
      location.href = answer.redirect;
    } catch (err) {
      button.disabled = false;
      const field = Object.keys(err.fields || {})[0];
      if (field) goTo(stepOf(field));
      error.textContent = err.message;
    }
  };

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    error.textContent = '';
    if (!P.editing) {
      const message = problem(step);
      if (message) error.textContent = message;
      else if (step < last) { step++; show(); } else send();
      return;
    }
    for (let n = 1; n < last; n++) {
      const message = problem(n);
      if (message) { goTo(n); error.textContent = message; FL.toast(message, 'error'); return; }
    }
    send();
  });
  window.addEventListener('beforeunload', (e) => { if (dirty && !finished) e.preventDefault(); });
  $('#back')?.addEventListener('click', () => { if (step > 1) { step--; show(); } });
  syncBudget();
  if (!P.editing) show();
})();
