/* ==========================================================================
   Freelancer profile: the 7-step wizard (#wizard) and the "Edit profile" page
   (#editForm). Both use the same field builders below. Data comes from
   window.PROFILE (resources/views/freelancer/_script.blade.php).
   ========================================================================== */
(function () {
  const P = window.PROFILE;
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];
  const esc = FL.esc;
  /* Online hours: the zone they were saved in, else the one of the person's country and city, else the browser's */
  const zoneSelect = (profile) => {
    const zones = [...new Set([profile.schedule?.timezone, profile.timeZone || P.timeZone, Intl.DateTimeFormat().resolvedOptions().timeZone].filter(Boolean))];
    const clock = (zone) => { try { return `, now ${new Date().toLocaleTimeString('en-US', { timeZone: zone, hour: 'numeric', minute: '2-digit' })}`; } catch (e) { return ''; } };
    return options((zones.length ? zones : ['Asia/Karachi']).map(z => [z, z.replace(/_/g, ' ') + clock(z)]), zones[0]);
  };
  const options = (pairs, selected) => pairs.map(([value, label]) => `<option value="${esc(value)}"${value === selected ? ' selected' : ''}>${esc(label)}</option>`).join('');

  /* ---------- Field builders ----------
     Inputs carry data-f="<server field name>", so readFields() can collect them. */
  let nextId = 0;
  const field = (label, name, value = '', attrs = '', wrap = '') => {
    const id = `f${++nextId}`;
    return `<div class="field ${wrap}"><label class="label" for="${id}">${label}</label><input class="input" id="${id}" data-f="${name}" value="${esc(value)}" ${attrs}></div>`;
  };
  const select = (label, name, pairs, value) => {
    const id = `f${++nextId}`;
    return `<div class="field"><label class="label" for="${id}">${label}</label><select class="select" id="${id}" data-f="${name}">${options(pairs, value)}</select></div>`;
  };
  const required = ' <span class="req">*</span>';
  const textBox = (label, name, value, max, placeholder, rows = 4) => {
    const id = `f${++nextId}`;
    return `<div class="field span-2"><label class="label" for="${id}">${label}</label><textarea class="textarea" id="${id}" data-f="${name}" rows="${rows}" maxlength="${max}" placeholder="${esc(placeholder)}" data-editor>${esc(value)}</textarea></div>`;
  };
  const thisYear = new Date().getFullYear();
  const years = (from) => [['', 'Year'], ...Array.from({ length: from - 1949 }, (_, i) => [String(from - i), String(from - i)])];
  const monthAttrs = 'type="month" placeholder="YYYY-MM"';

  const experienceFields = (item = {}) => `<div class="form-grid" data-fields>
    ${field('Job title' + required, 'title', item.title, 'maxlength="120" placeholder="e.g. Web Developer"')}
    ${field('Company' + required, 'company', item.company, 'maxlength="120" placeholder="e.g. Software House"')}
    ${FL.locationFields(`loc${++nextId}`, item.id ? item.country : P.country || P.profile?.country, item.city)}
    ${field('From', 'started_on', item.from, monthAttrs)}
    ${field('To', 'ended_on', item.to, monthAttrs + (item.current ? ' disabled' : ''))}
    <label class="check span-2"><input type="checkbox" data-f="is_current"${item.current ? ' checked' : ''}> I currently work here</label>
    ${textBox('Description <span class="help">(optional)</span>', 'description', item.description, 2000, 'What did you do, and what did you achieve?')}</div>`;
  const educationFields = (item = {}, optional = false) => `<div class="form-grid" data-fields>
    ${field('School / University' + (optional ? '' : required), 'school', item.school, 'maxlength="160" placeholder="e.g. Mehran UET, Jamshoro"', 'span-2')}
    ${select('From', 'start_year', years(thisYear), String(item.from || ''))}
    ${select('To, or expected graduation year', 'year', years(thisYear + 10), String(item.to || ''))}
    ${field('Degree', 'degree', item.degree, 'maxlength="160" list="degreeList" autocomplete="off" placeholder="e.g. Bachelor of Science (BS)"')}
    ${field('Area of study', 'area', item.area, 'maxlength="160" placeholder="e.g. Computer Science"')}
    ${textBox('Description <span class="help">(optional)</span>', 'description', item.description, 1000, 'Subjects, final project, awards…', 3)}</div>`;
  const languageFields = (item = {}) => `<div class="form-grid" data-fields>
    ${field('Language' + required, 'name', item.name, 'maxlength="60" placeholder="e.g. Sindhi"')}
    ${select('Proficiency', 'level', P.languageLevels.map(l => [l, l]), item.level || 'Fluent')}</div>`;

  document.body.insertAdjacentHTML('beforeend', `<datalist id="degreeList">${P.degrees.map(d => `<option value="${esc(d)}">`).join('')}</datalist>`);

  /** Collects the data-f inputs, plus country and city when the block has them. */
  const readFields = (root) => {
    const data = {};
    $$('[data-f]', root).forEach(el => { data[el.dataset.f] = el.type === 'checkbox' ? el.checked : el.disabled ? '' : el.value.trim(); });
    const country = $('select[data-country]', root);
    if (country) { data.country_code = country.value; data.city = FL.city(country.id, root); }
    return data;
  };
  document.addEventListener('change', (e) => {
    if (!e.target.matches('[data-f="is_current"]')) return;
    $('[data-f="ended_on"]', e.target.closest('[data-fields]')).disabled = e.target.checked;
  });

  /* Rate, availability and usual online hours */
  const rateFields = (profile) => {
    const schedule = profile.schedule || { days: [], start: '', end: '' };
    const days = schedule.days.map(Number);
    return `<div class="form-grid">
        <div class="field"><label class="label" for="rAmount">Hourly rate${required}</label><div class="input-group"><select class="select" id="rCurrency" aria-label="Currency">${options(Object.keys(APP.currencies).map(c => [c, c]), profile.rate?.cur || 'PKR')}</select><input class="input" id="rAmount" type="number" min="1" step="any" inputmode="decimal" placeholder="2000" value="${esc(profile.rate?.amt)}"></div><span class="help" id="rHint"></span></div>
        <div class="field"><label class="label" for="rAvailability">Availability</label><select class="select" id="rAvailability">${options(Object.entries(P.availabilityOptions), profile.availability || 'part_time')}</select></div>
      </div>
      <div class="field mt-4" id="rAwayBox"${profile.availability === 'unavailable' ? '' : ' hidden'}><label class="label" for="rAway">Available again on <span class="help">(optional)</span></label><input class="input" type="date" id="rAway" min="${tomorrow()}" value="${esc(profile.awayUntil || '')}" style="max-width:240px">
        <span class="help">Clients see “Not available” on your profile and no green dot. On this date your availability changes to “As needed — open to offers” by itself.</span></div>
      <label class="check mt-4"><input type="checkbox" id="rShowOnline"${profile.showOnline === false ? '' : ' checked'}> Show clients the green “Online” dot while I am using the website</label>
      <div class="field mt-6"><span class="label">Typical online hours (optional)</span><p class="help">Choose when you’re usually available online. The green dot only shows while you’re using the website.</p>
        <div class="fl-schedule__days">${[[1, 'Mon'], [2, 'Tue'], [3, 'Wed'], [4, 'Thu'], [5, 'Fri'], [6, 'Sat'], [0, 'Sun']].map(([value, label]) => `<label class="check"><input type="checkbox" data-day value="${value}"${days.includes(value) ? ' checked' : ''}>${label}</label>`).join('')}</div>
        <div class="form-grid mt-4"><div class="field"><label class="label" for="rStart">Usually online from</label><input class="input" type="time" id="rStart" value="${esc(schedule.start)}"></div><div class="field"><label class="label" for="rEnd">Usually online until</label><input class="input" type="time" id="rEnd" value="${esc(schedule.end)}"></div></div>
        <div class="field mt-4"><label class="label" for="rZone">Time zone of these hours</label><select class="select" id="rZone">${zoneSelect(profile)}</select></div></div>`;
  };
  const tomorrow = () => { const d = new Date(Date.now() + 864e5); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
  const wireRate = () => {
    $('#rAvailability').addEventListener('change', () => { $('#rAwayBox').hidden = $('#rAvailability').value !== 'unavailable'; });
    const hint = () => { const v = Number($('#rAmount').value); $('#rHint').textContent = v > 0 ? `Shown to clients as ${FL.money(v, $('#rCurrency').value)}/hr` : ''; };
    $('#rAmount').addEventListener('input', hint);
    $('#rCurrency').addEventListener('change', hint);
    hint();
  };
  const readRate = () => ({
    hourly_rate: $('#rAmount').value,
    rate_currency: $('#rCurrency').value,
    availability: $('#rAvailability').value,
    away_until: $('#rAvailability').value === 'unavailable' ? $('#rAway').value : '',
    show_online: $('#rShowOnline').checked ? 1 : 0,
    schedule: { days: $$('[data-day]:checked').map(d => d.value), start: $('#rStart').value, end: $('#rEnd').value, timezone: $('#rZone').value },
  });
  const rateError = () => {
    const { hourly_rate: rate, schedule: s } = readRate();
    if (!(Number(rate) >= 1)) return 'Please enter your hourly rate.';
    if ((s.days.length || s.start || s.end) && (!s.days.length || !s.start || !s.end || s.start === s.end)) return 'For typical online hours, choose at least one day and different start and end times.';
    return '';
  };

  const skillPicker = (root, initial, category) => FL.skillPicker(root, {
    skills: initial, max: P.limits.skills_max, suggestions: () => P.suggestions[category()] || [],
  });

  if ($('#wizard')) wizard();
  if ($('#editForm')) editor();

  /* ==========================================================================
     Wizard
     ========================================================================== */
  function wizard() {
    const form = $('#wizard'), last = P.steps.length, error = $('#wizardError');
    let step = 1, photo = null, finished = false, dirty = false;

    const rows = {
      experiences: [experienceFields, 'Remove this role'],
      educations: [() => educationFields({}, true), 'Remove this qualification'], // the whole step can be skipped
      languages: [languageFields, 'Remove this language'],
    };
    const list = (type) => $(`[data-rows="${type}"]`);
    const addRow = (type) => {
      if (list(type).children.length >= P.limits[type]) return;
      const row = document.createElement('div');
      row.className = 'fl-profile-entry';
      row.innerHTML = rows[type][0]() + `<button class="btn btn-ghost btn-sm mt-4" type="button" data-remove-row><i class="bi bi-trash3"></i>${rows[type][1]}</button>`;
      list(type).appendChild(row);
      FL.wireLocation(row);
    };
    // A row the person has not touched is ignored. Country and level do not count: they are filled in for them.
    const started = (item) => Object.entries(item).some(([key, value]) => value && !['country_code', 'city', 'level', 'is_current'].includes(key));
    const read = (type) => [...list(type).children].map(row => readFields(row)).filter(started);
    Object.keys(rows).forEach(addRow);
    form.addEventListener('click', (e) => {
      const add = e.target.closest('[data-add-row]'), remove = e.target.closest('[data-remove-row]');
      if (add) addRow(add.dataset.addRow);
      if (remove) remove.closest('.fl-profile-entry').remove();
    });

    const skills = skillPicker($('#wSkills'), [], () => $('#wCategory').value);
    $('#wCategory').addEventListener('change', skills.refresh);
    $('#wRate').innerHTML = rateFields({});
    wireRate();
    $('#wLocation').innerHTML = FL.locationFields('meCountry', P.country, P.city);
    FL.wireLocation($('#wLocation'));
    $('#noExperience').addEventListener('change', (e) => {
      list('experiences').hidden = e.target.checked;
      $('[data-add-row="experiences"]').hidden = e.target.checked;
    });
    $('#photoInput').addEventListener('change', async (e) => {
      if (!e.target.files[0]) return;
      try {
        photo = await FL.shrinkImage(e.target.files[0], 512);
        FL.paintAvatar($('#photoPreview'), URL.createObjectURL(photo), P.name);
        $('#photoNote').textContent = 'Looks good. It will be saved with your profile.';
      } catch (err) { $('#photoNote').textContent = err.message; }
    });

    const problem = () => {
      if (step === 1 && (!$('#wTitle').value.trim() || !$('#wCategory').value)) return 'Please add your title and category.';
      if (step === 2 && skills.values().length < P.limits.skills_min) return `Please add at least ${P.limits.skills_min} skills.`;
      if (step === 3 && !$('#noExperience').checked) {
        const jobs = read('experiences');
        if (!jobs.length) return 'Add a work experience, or select that you are new to the field.';
        if (jobs.some(j => !j.title || !j.company)) return 'For each role, add both a job title and a company.';
        if (jobs.some(j => j.started_on && j.ended_on && j.ended_on < j.started_on)) return 'The end month must be after the start month.';
      }
      if (step === 4) {
        const schools = read('educations');
        if (schools.some(e => !e.school)) return 'Add the school name, or remove the incomplete entry.';
        if (schools.some(e => e.start_year && e.year && e.year < e.start_year)) return 'The end year cannot be before the start year.';
      }
      if (step === 5) {
        const names = read('languages').map(l => l.name.toLowerCase());
        if (!names.length) return 'Please add at least one language.';
        if (new Set(names).size !== names.length) return 'Each language can be added only once.';
      }
      if (step === 6) return rateError();
      if (step === 7) {
        if (!$('#meCountry').value || !FL.city('meCountry')) return 'Please choose your country and city.';
        if (FL.text($('#wOverview')).length < 100) return 'Please write at least 100 characters in your overview.';
      }
      return '';
    };
    const show = () => {
      $$('[data-step]', form).forEach(p => { p.hidden = Number(p.dataset.step) !== step; });
      $$('#steps li').forEach((li, i) => {
        li.classList.toggle('is-done', i + 1 < step);
        li.classList.toggle('is-current', i + 1 === step);
        $('.fl-steps__n', li).innerHTML = i + 1 < step ? '<i class="bi bi-check-lg"></i>' : i + 1;
      });
      $('#stepLabel').textContent = `Step ${step} of ${last} — ${P.steps[step - 1]}`;
      $('#stepBar').style.width = `${step / last * 100}%`;
      $('#back').style.visibility = step === 1 ? 'hidden' : 'visible';
      $('#next').innerHTML = step === last ? '<i class="bi bi-check2-circle"></i>Submit profile' : `Next: ${esc(P.steps[step])} <i class="bi bi-arrow-right"></i>`;
      error.textContent = '';
      window.scrollTo({ top: 0, behavior: 'smooth' });
    };
    /* Which step a server message belongs to */
    const stepOf = (name) => {
      const key = name.split('.')[0];
      const found = [['title', 'category', 'experience_level'], ['skills'], ['experiences'], ['educations'], ['languages'], ['hourly_rate', 'rate_currency', 'availability', 'away_until', 'show_online', 'schedule']].findIndex(keys => keys.includes(key));
      return found < 0 ? last : found + 1;
    };

    form.addEventListener('input', () => { dirty = true; });
    window.addEventListener('beforeunload', (e) => { if (dirty && !finished) e.preventDefault(); });
    $('#back').addEventListener('click', () => { if (step > 1) { step--; show(); } });
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const message = problem();
      if (message) { error.textContent = message; return; }
      if (step < last) { step++; show(); return; }
      const button = $('#next');
      button.disabled = true;
      try {
        const answer = await FL.request('POST', form.action, {
          title: $('#wTitle').value.trim(),
          category: $('#wCategory').value,
          experience_level: $('[name="level"]:checked').value,
          skills: skills.values(),
          experiences: $('#noExperience').checked ? [] : read('experiences'),
          educations: read('educations'),
          languages: read('languages'),
          ...readRate(),
          country_code: $('#meCountry').value,
          city: FL.city('meCountry'),
          overview: $('#wOverview').value,
          photo,
        });
        finished = true;
        location.href = answer.redirect;
      } catch (err) {
        button.disabled = false;
        const first = Object.keys(err.fields || {})[0];
        if (first) { step = stepOf(first); show(); }
        error.textContent = err.message;
      }
    });
    show();
  }

  /* ==========================================================================
     Edit profile
     ========================================================================== */
  function editor() {
    let profile = P.profile;
    const form = $('#editForm'), body = $('#editBody'), modal = $('#editModal'), error = $('#editError');
    const view = (id) => $(`[data-view="${id}"]`);
    const itemUrl = (type, id) => `${P.urls.items}/${type}${id ? `/${id}` : ''}`;
    const empty = (text) => `<div class="fl-edit__empty"><i class="bi bi-plus-circle"></i>${esc(text)}</div>`;
    const buttons = (section, item, label) => `<div class="fl-item-act"><button class="fl-edit__btn" type="button" data-edit="${section}" data-id="${item.id}" aria-label="Edit ${esc(label)}"><i class="bi bi-pencil"></i></button><button class="fl-edit__btn" type="button" data-delete="${section}" data-id="${item.id}" aria-label="Remove ${esc(label)}"><i class="bi bi-trash3"></i></button></div>`;
    const row = (icon, section, item, title, detail) => `<div class="fl-item-row"><span class="icon-box"><i class="bi ${icon}"></i></span><div><strong>${esc(title)}</strong><span>${detail}</span>${item.descriptionHtml ? `<div class="rich rich--sm">${item.descriptionHtml}</div>` : ''}</div>${buttons(section, item, title)}</div>`;
    const listOr = (items, html, text) => items.length ? items.map(html).join('') : empty(text);

    const draw = () => {
      const s = profile.strength;
      $('#ring').style.setProperty('--p', s.percent);
      $('#percent').textContent = `${s.percent}%`;
      $('#levelText').textContent = `Level: ${s.level}`;
      $('#nextLevel').innerHTML = s.next
        ? `Reach <strong>${s.next.target}%</strong> to become <strong>${esc(s.next.label)}</strong> and rank higher.`
        : '<strong>All-Star profile!</strong> Complete profiles rank higher in search.';
      $('#checklist').innerHTML = s.tasks.map(t => `<li class="${t.done ? 'is-done' : ''}"><i class="bi ${t.done ? 'bi-check-circle-fill' : 'bi-circle'}"></i>${esc(t.label)}${t.done ? '' : t.section === 'photo' ? `<label for="photoInput" class="fl-pts" style="cursor:pointer">+${t.points}%</label>` : !t.section ? `<span class="fl-pts">+${t.points}%</span>` : `<button type="button" data-edit="${t.section}">+${t.points}%</button>`}</li>`).join('');
      $$('[data-points]').forEach(el => {
        const task = s.tasks.find(t => t.key === el.dataset.points);
        el.hidden = !task || task.done;
        if (task) el.textContent = `+${task.points}%`;
      });

      FL.paintAvatar($('#editAvatar'), profile.photo, profile.name);
      $('#removePhoto').hidden = !profile.photo;
      $('#vTitle').textContent = profile.title;
      $('#vRate').textContent = `${FL.money(profile.rate.amt, profile.rate.cur)}/hr`;
      $('#vLocation').textContent = profile.location;
      $('#vAvailability').textContent = profile.availabilityLabel;
      $('#vLevel').textContent = P.levels[profile.level];
      $('#vSchedule').textContent = `Usually online: ${profile.scheduleLabel}`;
      $('#vSchedule').hidden = !profile.scheduleLabel;

      view('overview').innerHTML = `<div class="rich rich--muted">${profile.overviewHtml}</div>`; // cleaned by the server (RichText)
      view('skills').innerHTML = `<div class="fl-skills">${profile.skills.map(n => `<span class="chip chip--sm">${esc(n)}</span>`).join('')}</div>`;
      view('portfolio').innerHTML = profile.portfolio.length
        ? `<div class="fl-portfolio">${profile.portfolio.map((p, i) => `<div class="fl-profile-item"><button class="fl-port" type="button" data-edit="portfolio" data-id="${p.id}"><div class="fl-port__img fl-port__img--${'abcd'[i % 4]}">${p.cover ? `<img src="${esc(p.cover)}" alt="">` : '<i class="bi bi-folder2-open"></i>'}</div><span>${esc(p.title)}${p.role ? `<small>${esc(p.role)}</small>` : ''}</span></button>${buttons('portfolio', p, p.title)}</div>`).join('')}</div>`
        : empty('Add portfolio projects to show your work.');
      view('employment').innerHTML = listOr(profile.experiences, e => row('bi-building', 'employment', e, `${e.title} — ${e.company}`, esc(e.summary)), 'Add your work experience.');
      view('education').innerHTML = listOr(profile.educations, e => row('bi-mortarboard', 'education', e, e.heading, esc(e.summary)), 'Add your education details.');
      view('video').innerHTML = profile.video
        ? `<a class="fl-video" href="${esc(profile.video.url)}" target="_blank" rel="noopener" data-video="${esc(profile.video.id)}" aria-label="Play your introduction video"><img src="https://i.ytimg.com/vi/${esc(profile.video.id)}/hqdefault.jpg" alt=""><span class="fl-video__play"><i class="bi bi-play-fill"></i></span></a>`
        : empty('Add a 1–2 minute video that introduces you. Clients can hear how you speak and what you do.');
      view('links').innerHTML = profile.links
        ? `<ul class="fl-links">${Object.entries(P.accounts).filter(([site]) => profile.links[site]).map(([site, [name, icon]]) => `<li><a href="${esc(profile.links[site])}" target="_blank" rel="noopener"><i class="bi ${icon}"></i><span><strong>${esc(name)}</strong><small>${esc(decodeURIComponent(profile.links[site].slice(P.accounts[site][2].length)))}</small></span><i class="bi bi-box-arrow-up-right"></i></a></li>`).join('')}</ul>`
        : empty('Link your GitHub, Stack Overflow, LinkedIn, Behance or Dribbble account.');
      const [seen, seenBy] = P.visibility[profile.visibility];
      view('settings').innerHTML = `<dl class="fl-mycard__facts"><div><dt>Visibility</dt><dd><strong>${esc(seen)}</strong><small>${esc(seenBy)}</small></dd></div><div><dt>Project preference</dt><dd><strong>${esc(P.preferences[profile.preference])}</strong></dd></div></dl>`;
      view('certs').innerHTML = listOr(profile.certifications, c => row('bi-award', 'certs', c, c.name, esc(c.summary) + (c.fileUrl ? `${c.summary ? ' · ' : ''}<a href="${esc(c.fileUrl)}" target="_blank" rel="noopener">${esc(c.fileName)}</a>` : '')), 'Add a certificate — e.g. DigiSkills, Google or a course from Learn & Earn.');
      view('languages').innerHTML = listOr(profile.languages, l => row('bi-translate', 'languages', l, l.name, esc(l.level)), 'Add the languages you can work in.');
    };

    /* ---------- Forms ----------
       url: one fixed endpoint · list: a repeating part (adds, edits and removes entries)
       build(item) gives the HTML, read() the values to send. */
    let picker = null;
    const readBody = () => readFields(body);
    const fileDrop = (id, label, hint, accept) => `<label class="fl-drop"><i class="bi bi-cloud-arrow-up"></i><strong>${label}</strong><span data-file-note>${esc(hint)}</span><input type="file" class="sr-only" id="${id}" accept="${accept}"></label>`;
    const forms = {
      intro: {
        title: 'Title, rate & location', url: P.urls.intro,
        build: () => `${field('Professional title' + required, 'title', profile.title, 'maxlength="120"')}
          <div class="form-grid">${select('Main category', 'category', P.categories, profile.category)}${select('Experience level', 'experience_level', Object.entries(P.levels), profile.level)}</div>
          <div>${rateFields(profile)}</div><div class="form-grid">${FL.locationFields('introCountry', profile.country, profile.city)}</div>`,
        wire: wireRate,
        check: rateError,
        read: () => ({ ...readBody(), ...readRate() }),
      },
      overview: {
        title: 'Overview', url: P.urls.overview,
        build: () => `<div class="field"><label class="label" for="fOverview">Overview</label><textarea class="textarea" id="fOverview" rows="9" maxlength="5000" data-f="overview" data-editor>${esc(profile.overview)}</textarea><span class="help">At least 100 characters. Do not add your phone number or email.</span></div>`,
        read: readBody,
      },
      skills: {
        title: 'Skills', url: P.urls.skills,
        build: () => '<div id="fSkills"></div>',
        wire: () => { picker = skillPicker($('#fSkills'), profile.skills, () => profile.category); },
        read: () => ({ skills: picker.values() }),
      },
      portfolio: { list: 'portfolio' }, // has its own page: js/portfolio.js
      video: {
        title: 'Introduction video', url: P.urls.video,
        build: () => `${field('YouTube link', 'video', profile.video?.url, 'type="url" maxlength="300" placeholder="https://youtu.be/…"')}
          <div class="note"><i class="bi bi-camera-video"></i><div>Record 1 to 2 minutes: who you are, what you do best and how you work. Upload it to YouTube as “Public” or “Unlisted”, then paste the link here. Leave the box empty to remove the video.</div></div>`,
        read: readBody,
      },
      links: {
        title: 'Linked accounts', url: P.urls.links,
        build: () => `<p class="help mb-0">Type your username or paste the address of your profile. Leave a box empty to remove that account.</p>
          ${Object.entries(P.accounts).map(([site, [name, icon, start, example]]) => field(`<i class="bi ${icon}"></i> ${esc(name)}`, site, profile.links?.[site], `maxlength="300" autocomplete="off" placeholder="${esc(start + example)}"`)).join('')}`,
        read: readBody,
      },
      settings: {
        title: 'Profile settings', url: P.urls.settings,
        build: () => `<fieldset class="field"><legend class="label">Who can see your profile?</legend><div class="fl-radios">${Object.entries(P.visibility).map(([value, [name, text]]) => `<label><input type="radio" name="visibility" value="${value}"${value === profile.visibility ? ' checked' : ''}><span><strong>${esc(name)}</strong><small>${esc(text)}</small></span></label>`).join('')}</div></fieldset>
          <fieldset class="field"><legend class="label">Which projects are you looking for?</legend><div class="fl-radios">${Object.entries(P.preferences).map(([value, name]) => `<label><input type="radio" name="preference" value="${value}"${value === profile.preference ? ' checked' : ''}><span><strong>${esc(name)}</strong></span></label>`).join('')}</div><span class="help">Clients see this on your profile, and projects of this length come higher in “Best matches”.</span></fieldset>`,
        read: () => ({ visibility: $('[name="visibility"]:checked', body).value, project_preference: $('[name="preference"]:checked', body).value }),
      },
      employment: { title: 'Employment history', list: 'experiences', build: experienceFields, read: readBody },
      education: { title: 'Education', list: 'educations', build: educationFields, read: readBody },
      certs: {
        title: 'Certification', list: 'certifications',
        build: (item) => `${field('Certificate name' + required, 'name', item.name, 'maxlength="160"')}
          <div class="form-grid">${field('Issued by', 'issuer', item.issuer, 'maxlength="160"')}${field('Issue date', 'issued_on', item.date, monthAttrs)}</div>
          ${fileDrop('fFile', item.fileName ? 'Replace certificate' : 'Select certificate', item.fileName ? `Saved file: ${item.fileName}` : 'PDF or image, up to 5 MB. Only you and our team can open it.', '.pdf,.jpg,.jpeg,.png,.webp')}`,
        read: () => {
          const file = $('#fFile').files[0];
          if (file && file.size > 5 * 1024 * 1024) throw new Error('The certificate must be smaller than 5 MB.');
          return { ...readBody(), file };
        },
      },
      languages: { title: 'Language', list: 'languages', build: languageFields, read: readBody },
    };

    let current = null, currentId = null;
    const save = async (method, url, data, message) => {
      profile = await FL.request(method, url, data);
      draw();
      FL.toast(message);
    };
    const open = (section, id) => {
      if (section === 'portfolio') { location.href = `${P.urls.portfolio}/${id ? `${id}/edit` : 'create'}`; return; }
      current = forms[section]; currentId = id || null;
      const item = currentId ? profile[current.list].find(i => i.id === currentId) : {};
      $('#editTitle').textContent = `${current.list && !currentId ? 'Add' : 'Edit'} ${current.title.toLowerCase()}`;
      body.innerHTML = current.build(item);
      error.textContent = '';
      FL.wireLocation(body);
      current.wire?.();
      FL.openModal(modal);
    };
    document.addEventListener('click', async (e) => {
      const edit = e.target.closest('[data-edit]'), remove = e.target.closest('[data-delete]');
      if (edit) open(edit.dataset.edit, Number(edit.dataset.id));
      if (!remove || !window.confirm('Remove this entry from your profile?')) return;
      remove.disabled = true;
      try { await save('DELETE', itemUrl(forms[remove.dataset.delete].list, remove.dataset.id), null, 'Entry removed.'); }
      catch (err) { remove.disabled = false; window.alert(err.message); }
    });
    body.addEventListener('change', (e) => {
      if (e.target.type !== 'file') return;
      $('[data-file-note]', e.target.parentElement).textContent = [...e.target.files].map(f => f.name).join(', ');
    });
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const button = $('button[type=submit]', form);
      error.textContent = current.check?.() || '';
      if (error.textContent) return;
      button.disabled = true;
      try {
        const data = await current.read();
        const url = current.list ? itemUrl(current.list, currentId) : current.url;
        await save(current.list && !currentId ? 'POST' : 'PUT', url, data, 'Profile updated.');
        FL.closeModal(modal);
      } catch (err) { error.textContent = err.message; }
      button.disabled = false;
    });
    $('#photoInput').addEventListener('change', async (e) => {
      if (!e.target.files[0]) return;
      try { await save('POST', P.urls.photo, { photo: await FL.shrinkImage(e.target.files[0], 512) }, 'Profile photo saved.'); }
      catch (err) { window.alert(err.message); }
      e.target.value = '';
    });
    $('#removePhoto').addEventListener('click', async () => {
      if (!window.confirm('Remove your profile photo?')) return;
      try { await save('DELETE', P.urls.photo, null, 'Profile photo removed.'); } catch (err) { window.alert(err.message); }
    });
    draw();
  }
})();
