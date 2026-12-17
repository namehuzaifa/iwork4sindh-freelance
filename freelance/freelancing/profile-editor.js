(function () {
  const $ = selector => document.querySelector(selector);
  const me = FL.freelancer(FL.me.id);
  const has = key => Object.prototype.hasOwnProperty.call(FL.myProfile, key);
  const list = key => {
    const value = has(key) ? FL.myProfile[key] : !FL.isNew ? me[key] : [];
    return Array.isArray(value) ? value.map(item => item && typeof item === 'object' ? { ...item } : item) : [];
  };
  const savedEducation = has('education') ? FL.myProfile.education : !FL.isNew ? me.education : [];
  const education = Array.isArray(savedEducation)
    ? savedEducation.map(item => ({ ...item }))
    : savedEducation && typeof savedEducation === 'object' ? [{ ...savedEducation }] : [];
  const availabilityOptions = ['More than 30 hrs/week', 'Less than 30 hrs/week', 'As needed — open to offers', 'Not available right now'];
  const onlineDays = [['1', 'Mon'], ['2', 'Tue'], ['3', 'Wed'], ['4', 'Thu'], ['5', 'Fri'], ['6', 'Sat'], ['0', 'Sun']];
  const timeZone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'local time';
  const savedSchedule = FL.myProfile.onlineSchedule && typeof FL.myProfile.onlineSchedule === 'object' ? FL.myProfile.onlineSchedule : me.onlineSchedule || {};
  const state = {
    title: me.title, rate: { ...me.rate }, city: me.city, country: me.country,
    avail: me.commitment || (availabilityOptions.includes(me.available) ? me.available : 'Less than 30 hrs/week'),
    availableNow: me.available !== false && me.available !== 'Not available right now',
    onlineSchedule: {
      days: Array.isArray(savedSchedule.days) ? savedSchedule.days.map(String) : [],
      start: typeof savedSchedule.start === 'string' ? savedSchedule.start : '',
      end: typeof savedSchedule.end === 'string' ? savedSchedule.end : '',
      timeZone: typeof savedSchedule.timeZone === 'string' ? savedSchedule.timeZone : timeZone,
    },
    overview: me.overview || '', skills: [...(me.skills || [])],
    portfolio: list('portfolio'), experience: list('experience'),
    education,
    certifications: list('certifications'), languages: list('languages'),
    photo: has('photo') ? FL.myProfile.photo : !FL.isNew ? me.photo || '' : '',
  };
  const tasks = [
    { k: 'photo', t: 'Add a profile photo', pts: 5, sec: 'intro' },
    { k: 'title', t: 'Title, rate & location', pts: 15, sec: 'intro' },
    { k: 'overview', t: 'Write an overview', pts: 10, sec: 'overview' },
    { k: 'skills', t: 'Add at least 5 skills', pts: 10, sec: 'skills' },
    { k: 'portfolio', t: 'Add 3 portfolio projects', pts: 15, sec: 'portfolio' },
    { k: 'employment', t: 'Add employment history', pts: 10, sec: 'employment' },
    { k: 'education', t: 'Add education', pts: 10, sec: 'education' },
    { k: 'certs', t: 'Add a certification', pts: 10, sec: 'certs' },
    { k: 'kyc', t: 'Set demo identity status', pts: 15, sec: 'kyc' },
  ];
  const profileData = () => ({
    title: state.title, rate: state.rate, city: state.city, country: state.country,
    available: state.availableNow, commitment: state.avail,
    onlineSchedule: state.onlineSchedule,
    overview: state.overview, skills: state.skills, portfolio: state.portfolio, experience: state.experience,
    education: state.education, certifications: state.certifications, languages: state.languages, photo: state.photo,
  });
  const save = () => FL.saveMyProfile(profileData());
  const empty = text => `<div class="fl-edit__empty"><i class="bi bi-plus-circle"></i>${FL.esc(text)}</div>`;
  const removeButton = (type, index, label) => `<button class="fl-edit__btn" type="button" data-remove-type="${type}" data-index="${index}" aria-label="Remove ${FL.esc(label)}"><i class="bi bi-trash3"></i></button>`;
  const editButton = (type, index, label) => `<button class="fl-edit__btn" type="button" data-profile-edit="${type}" data-index="${index}" aria-label="Edit ${FL.esc(label)}"><i class="bi bi-pencil"></i></button>`;
  const month = value => {
    if (!value) return '';
    const date = new Date(`${value}-01T00:00:00`);
    return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString(undefined, { month: 'short', year: 'numeric' });
  };
  const itemRow = (icon, title, detail, type, index) => `<div class="fl-item-row"><span class="icon-box"><i class="bi ${icon}"></i></span><div><strong>${FL.esc(title)}</strong><span>${FL.esc(detail)}</span></div><div class="fl-item-act">${editButton(type, index, title)}${removeButton(type, index, title)}</div></div>`;
  const draw = () => {
    $('#publicProfileLink').href = `freelancing/freelancer.html?id=${encodeURIComponent(FL.me.id)}`;
    tasks.find(task => task.k === 'photo').done = !!state.photo;
    tasks.find(task => task.k === 'title').done = !!(state.title && state.rate.amt > 0 && state.city && state.country);
    tasks.find(task => task.k === 'overview').done = state.overview.trim().length >= 100;
    tasks.find(task => task.k === 'skills').done = state.skills.length >= 5;
    tasks.find(task => task.k === 'portfolio').done = state.portfolio.length >= 3;
    tasks.find(task => task.k === 'employment').done = state.experience.length > 0;
    tasks.find(task => task.k === 'education').done = state.education.some(item => item.school);
    tasks.find(task => task.k === 'certs').done = state.certifications.length > 0;
    tasks.find(task => task.k === 'kyc').done = FL.kyc === 'approved';

    const pct = tasks.filter(task => task.done).reduce((total, task) => total + task.pts, 0);
    $('#ring').style.setProperty('--p', pct);
    $('#pct').textContent = `${pct}%`;
    const level = pct >= 90 ? 'All-Star' : pct >= 70 ? 'Expert' : pct >= 40 ? 'Intermediate' : 'Beginner';
    $('#lvlTxt').textContent = `Level: ${level}`;
    $('#nextLvl').innerHTML = pct >= 90
      ? '<strong>All-Star profile!</strong> You appear at the top of search.'
      : `Reach <strong>${pct >= 70 ? 90 : pct >= 40 ? 70 : 40}%</strong> to unlock <strong>${pct >= 70 ? 'All-Star' : pct >= 40 ? 'Expert' : 'Intermediate'}</strong> and rank higher.`;
    $('#checklist').innerHTML = tasks.map(task => `<li class="${task.done ? 'is-done' : ''}"><i class="bi ${task.done ? 'bi-check-circle-fill' : 'bi-circle'}"></i>${task.t}${task.done ? '' : task.k === 'kyc' ? `<a class="fl-pts" href="freelancing/kyc.html">+${task.pts}%</a>` : `<button type="button" data-edit="${task.sec}">+${task.pts}%</button>`}</li>`).join('');

    $('#profileName').textContent = FL.me.name;
    $('#editOnlineDot').hidden = !FL.isOnline(FL.me);
    $('#editOnlineStatus').hidden = !FL.isOnline(FL.me);
    $('#editAvatar').textContent = state.photo ? '' : FL.initials(FL.me.name);
    $('#editAvatar').style.backgroundImage = state.photo ? `url("${state.photo}")` : '';
    $('#editAvatar').style.backgroundSize = state.photo ? 'cover' : '';
    $('#editAvatar').style.backgroundPosition = state.photo ? 'center' : '';
    $('#vTitle').textContent = state.title;
    $('#vRate').innerHTML = FL.money(state.rate.amt, state.rate.cur, { suffix: '/hr' });
    $('#vLoc').textContent = `${state.city}, ${state.country}`;
    $('#vAvail').textContent = state.avail;
    const scheduleLabel = FL.onlineScheduleLabel(state.onlineSchedule);
    $('#vSchedule').textContent = scheduleLabel ? `Usually online: ${scheduleLabel}` : 'Typical online hours not set.';
    $('#vSchedule').hidden = !scheduleLabel;
    $('#vOverview').textContent = state.overview;
    $('#vSkills').innerHTML = state.skills.map(skill => `<span class="chip chip--sm">${FL.esc(skill)}</span>`).join('');
    $('#vPort').innerHTML = state.portfolio.length ? state.portfolio.map((item, index) => `<div class="fl-profile-item"><button class="fl-port" type="button"><div class="fl-port__img fl-port__img--${'abcd'[index % 4]}"><i class="bi bi-folder2-open"></i></div><span>${FL.esc(item.title)}</span></button><div class="fl-item-act">${editButton('portfolio', index, item.title)}${removeButton('portfolio', index, item.title)}</div></div>`).join('') : empty('Add portfolio projects to show your work.');
    $('#vEmp').innerHTML = state.experience.length ? state.experience.map((item, index) => {
      const dates = [month(item.from), item.current ? 'Present' : month(item.to)].filter(Boolean).join(' – ');
      return itemRow('bi-building', `${item.title} — ${item.company}`, [item.city, item.country, dates].filter(Boolean).join(' · '), 'experience', index);
    }).join('') : empty('Add your work experience, or note that you are new to the field.');
    $('#vEducation').innerHTML = state.education.length
      ? state.education.map((item, index) => itemRow('bi-mortarboard', item.degree || 'Education', [item.school, item.year].filter(Boolean).join(' · '), 'education', index)).join('')
      : empty('Add your education details.');
    $('#vCert').innerHTML = state.certifications.length ? state.certifications.map((item, index) => itemRow('bi-award', item.name, [item.issuer, month(item.date), item.fileName ? `${item.fileName} (name only; not uploaded)` : ''].filter(Boolean).join(' · '), 'certifications', index)).join('') : empty('Add a certificate — e.g. DigiSkills, Google or a course from Learn & Earn.');
    $('#vLangs').innerHTML = state.languages.length ? state.languages.map((language, index) => `<li><i class="bi bi-translate"></i>${FL.esc(language)}<span class="fl-item-act">${removeButton('languages', index, language)}</span></li>`).join('') : '<li class="text-muted">Add the languages you can work in.</li>';

    const states = {
      '': ['Not started', 'draft', 'Identity checks are not active in this UI prototype', 'Open demo'],
      pending: ['Demo pending', 'review', 'Simulated status only — no documents are reviewed', 'View demo'],
      approved: ['Demo only', 'review', 'This is not a real identity verification', 'View demo'],
      rejected: ['Demo action needed', 'draft', 'Sample status only — no documents are reviewed', 'View demo'],
    };
    const kyc = states[FL.kyc] || states[''];
    $('#kycPill').className = `fl-status fl-status--${kyc[1]}`;
    $('#kycPill').textContent = kyc[0];
    $('#kycTxt').textContent = kyc[2];
    $('#kycBtn').textContent = kyc[3];
  };
  const selected = (value, current) => value === current ? ' selected' : '';
  const currentItem = () => {
    if (editingIndex < 0) return {};
    const collection = { portfolio: 'portfolio', employment: 'experience', education: 'education', certs: 'certifications', languages: 'languages' }[cur];
    return state[collection]?.[editingIndex] || {};
  };
  const forms = {
    intro: ['Title, rate & location', () => `<div class="field"><label class="label" for="fT">Professional title</label><input class="input" id="fT" value="${FL.esc(state.title)}" required></div>
      <div class="field"><label class="label" for="fR">Hourly rate</label><div class="input-group"><select class="select" id="fRc">${['PKR', 'USD', 'EUR'].map(currency => `<option${selected(currency, state.rate.cur)}>${currency}</option>`).join('')}</select><input class="input" id="fR" type="number" min="1" value="${FL.esc(state.rate.amt)}" required></div></div>
      <div class="form-grid"><div class="field"><label class="label" for="fCountry">Country</label><select class="select" id="fCountry" data-country="${FL.esc(state.country)}"></select></div><div class="field"><label class="label" for="fCity">City</label><select class="select" id="fCity" data-city-for="fCountry" data-city="${FL.esc(state.city)}"></select></div></div>
      <div class="field"><label class="label" for="fA">Availability</label><select class="select" id="fA">${['More than 30 hrs/week', 'Less than 30 hrs/week', 'As needed — open to offers', 'Not available right now'].map(value => `<option${selected(value, state.avail)}>${value}</option>`).join('')}</select></div>
      <div class="field"><span class="label">Typical online hours (your local time)</span><p class="help">Choose when you’re usually online. The green dot appears only while you’re actively using this app.</p>
        <div class="fl-schedule__days">${onlineDays.map(([value, label]) => `<label class="check"><input type="checkbox" data-online-day value="${value}"${state.onlineSchedule.days.includes(value) ? ' checked' : ''}>${label}</label>`).join('')}</div>
        <div class="form-grid mt-4"><div class="field"><label class="label" for="onlineStart">Usually online from</label><input class="input" type="time" id="onlineStart" value="${FL.esc(state.onlineSchedule.start)}"></div><div class="field"><label class="label" for="onlineEnd">Usually online until</label><input class="input" type="time" id="onlineEnd" value="${FL.esc(state.onlineSchedule.end)}"></div></div>
        <span class="help">Time zone: ${FL.esc(timeZone)}.</span>
      </div>`,
      () => {
        state.title = $('#fT').value.trim(); state.rate = { amt: Number($('#fR').value), cur: $('#fRc').value }; state.country = $('#fCountry').value; state.city = FL.cityValue('fCity', '[data-city-other="fCountry"]'); state.avail = $('#fA').value; state.availableNow = state.avail !== 'Not available right now';
        const days = [...document.querySelectorAll('[data-online-day]:checked')].map(input => input.value);
        const start = $('#onlineStart').value, end = $('#onlineEnd').value;
        if ((days.length || start || end) && (!days.length || !start || !end || start === end)) throw new Error('Choose at least one online day and different start and end times, or leave all hours empty.');
        state.onlineSchedule = { days, start, end, timeZone };
      }],
    overview: ['Overview', () => `<div class="field"><label class="label" for="fO">Overview</label><textarea class="textarea" id="fO" rows="7">${FL.esc(state.overview)}</textarea></div>`, () => { state.overview = $('#fO').value.trim(); }],
    skills: ['Skills', () => `<div class="field"><label class="label" for="fS">Skills (comma separated)</label><input class="input" id="fS" value="${FL.esc(state.skills.join(', '))}"></div>`, () => { state.skills = [...new Set($('#fS').value.split(',').map(value => value.trim()).filter(Boolean))]; }],
    portfolio: ['Portfolio project', () => {
      const item = currentItem();
      return `<div class="field"><label class="label" for="fPt">Project title</label><input class="input" id="fPt" value="${FL.esc(item.title || '')}" required></div>
        <div class="field"><label class="label" for="fPd">Description</label><textarea class="textarea" id="fPd" rows="3">${FL.esc(item.description || '')}</textarea></div>
        <div class="field"><label class="label" for="fPl">Link</label><input class="input" id="fPl" type="url" value="${FL.esc(item.url || '')}" placeholder="https://"></div>
        <label class="fl-drop"><i class="bi bi-cloud-arrow-up"></i><strong>Select images</strong><span>Demo only: names are saved; image files are not uploaded</span><input type="file" class="sr-only" id="fPF" data-profile-files="fPFNames" multiple accept="image/*"></label>
        <p class="help" id="fPFNames"${item.imageNames?.length ? '' : ' hidden'}>${item.imageNames?.length ? `Saved file names only: ${item.imageNames.map(FL.esc).join(', ')}` : ''}</p>`;
    }, () => {
      const item = { ...currentItem(), title: $('#fPt').value.trim(), description: $('#fPd').value.trim(), url: $('#fPl').value.trim() };
      if ($('#fPF').files.length) item.imageNames = [...$('#fPF').files].map(file => file.name);
      if (editingIndex < 0) state.portfolio.push(item); else state.portfolio[editingIndex] = item;
    }],
    employment: ['Employment history', () => {
      const item = currentItem();
      return `<div class="form-grid"><div class="field"><label class="label" for="fE1">Title</label><input class="input" id="fE1" value="${FL.esc(item.title || '')}" required></div>
        <div class="field"><label class="label" for="fE2">Company</label><input class="input" id="fE2" value="${FL.esc(item.company || '')}" required></div>
        <div class="field"><label class="label" for="eCountry">Country</label><select class="select" id="eCountry" data-country="${FL.esc(item.country || 'Pakistan')}"></select></div>
        <div class="field"><label class="label" for="eCity">City</label><select class="select" id="eCity" data-city-for="eCountry" data-city="${FL.esc(item.city || '')}"></select></div>
        <div class="field"><label class="label" for="fE3">From</label><input class="input" id="fE3" type="month" value="${FL.esc(item.from || '')}"></div>
        <div class="field"><label class="label" for="fE4">To</label><input class="input" id="fE4" type="month" value="${FL.esc(item.to || '')}"${item.current ? ' disabled' : ''}></div></div>
        <label class="check"><input type="checkbox" id="fECurrent"${item.current ? ' checked' : ''}> I currently work here</label>`;
    }, () => {
      const item = { title: $('#fE1').value.trim(), company: $('#fE2').value.trim(), country: $('#eCountry').value, city: FL.cityValue('eCity', '[data-city-other="eCountry"]'), from: $('#fE3').value, to: $('#fECurrent').checked ? '' : $('#fE4').value, current: $('#fECurrent').checked };
      if (editingIndex < 0) state.experience.push(item); else state.experience[editingIndex] = item;
    }],
    education: ['Education', () => {
      const item = currentItem();
      return `<div class="field"><label class="label" for="fD1">School / University</label><input class="input" id="fD1" value="${FL.esc(item.school || '')}" required></div>
        <div class="form-grid"><div class="field"><label class="label" for="fD2">Degree</label><input class="input" id="fD2" value="${FL.esc(item.degree || '')}"></div>
        <div class="field"><label class="label" for="fD3">Year</label><input class="input" id="fD3" type="number" min="1900" max="2100" value="${FL.esc(item.year || '')}"></div></div>`;
    }, () => {
      const item = { school: $('#fD1').value.trim(), degree: $('#fD2').value.trim(), year: $('#fD3').value.trim() };
      if (editingIndex < 0) state.education.push(item); else state.education[editingIndex] = item;
    }],
    certs: ['Certification', () => {
      const item = currentItem();
      return `<div class="field"><label class="label" for="fC1">Certificate name</label><input class="input" id="fC1" value="${FL.esc(item.name || '')}" required></div>
        <div class="form-grid"><div class="field"><label class="label" for="fC2">Issued by</label><input class="input" id="fC2" value="${FL.esc(item.issuer || '')}"></div>
        <div class="field"><label class="label" for="fC3">Issue date</label><input class="input" id="fC3" type="month" value="${FL.esc(item.date || '')}"></div></div>
        <label class="fl-drop"><i class="bi bi-cloud-arrow-up"></i><strong>Select certificate</strong><span>Demo only: file name is saved; file is not uploaded</span><input type="file" class="sr-only" id="fCF" data-profile-files="fCFNames" accept=".pdf,image/*"></label>
        <p class="help" id="fCFNames"${item.fileName ? '' : ' hidden'}>${item.fileName ? `Saved file name only: ${FL.esc(item.fileName)}` : ''}</p>`;
    }, () => {
      const item = { ...currentItem(), name: $('#fC1').value.trim(), issuer: $('#fC2').value.trim(), date: $('#fC3').value };
      if ($('#fCF').files[0]) item.fileName = $('#fCF').files[0].name;
      if (editingIndex < 0) state.certifications.push(item); else state.certifications[editingIndex] = item;
    }],
    languages: ['Language', () => {
      const item = editingIndex < 0 ? '' : state.languages[editingIndex];
      const match = /^(.*?) \((.*?)\)$/.exec(item);
      return `<div class="form-grid"><div class="field"><label class="label" for="fL1">Language</label><input class="input" id="fL1" value="${FL.esc(match?.[1] || '')}" placeholder="Type any language" required></div>
        <div class="field"><label class="label" for="fL2">Proficiency</label><select class="select" id="fL2">${['Basic', 'Conversational', 'Fluent', 'Native'].map(value => `<option${selected(value, match?.[2] || '')}>${value}</option>`).join('')}</select></div></div>`;
    }, () => {
      const value = `${$('#fL1').value} (${$('#fL2').value})`;
      if (state.languages.some((language, index) => language === value && index !== editingIndex)) throw new Error('That language and proficiency are already listed.');
      if (editingIndex < 0) state.languages.push(value); else state.languages[editingIndex] = value;
    }],
  };
  let cur = null;
  let editingIndex = -1;
  const openForm = (section, index = -1) => {
    cur = section;
    editingIndex = index;
    const form = forms[cur];
    if (!form) return;
    $('#emTitle').textContent = `${index < 0 ? 'Add' : 'Edit'} ${form[0].toLowerCase()}`;
    $('#emBody').innerHTML = form[1]();
    FL.wireLocation($('#emBody'));
    for (const country of $('#emBody').querySelectorAll('[data-country]')) {
      const city = country.id === 'fCountry' ? state.city : currentItem().city;
      const citySelect = $('#emBody').querySelector(`[data-city-for="${country.id}"]`);
      if (citySelect && city && ![...citySelect.options].some(option => option.value === city)) {
        citySelect.value = '__other';
        const other = $('#emBody').querySelector(`[data-city-other="${country.id}"]`);
        if (other) { other.value = city; other.hidden = false; }
      }
    }
    $('#editModal').hidden = false;
    document.body.style.overflow = 'hidden';
    $('#emBody').querySelector('input,textarea,select')?.focus();
  };
  document.addEventListener('click', event => {
    const edit = event.target.closest('[data-edit]');
    if (edit) { openForm(edit.dataset.edit); return; }
    const rowEdit = event.target.closest('[data-profile-edit]');
    if (rowEdit) { openForm(rowEdit.dataset.profileEdit, Number(rowEdit.dataset.index)); return; }
    const remove = event.target.closest('[data-remove-type]');
    if (!remove) return;
    const type = remove.dataset.removeType;
    const index = Number(remove.dataset.index);
    const snapshot = JSON.stringify(profileData());
    const collection = type === 'certifications' ? 'certifications' : type;
    if (Array.isArray(state[collection])) state[collection].splice(index, 1);
    try { save(); draw(); FL.toast('Profile section updated in this browser.'); }
    catch (error) {
      Object.assign(state, JSON.parse(snapshot));
      console.error('Could not save this profile change.', error);
      FL.toast(error instanceof Error ? error.message : 'Could not save the profile change.');
      draw();
    }
  });
  $('#emBody').addEventListener('change', event => {
    if (event.target.matches('#fECurrent')) $('#fE4').disabled = event.target.checked;
    if (!event.target.matches('[data-profile-files]')) return;
    const output = document.getElementById(event.target.dataset.profileFiles);
    const names = [...event.target.files].map(file => file.name);
    output.textContent = names.length ? `Selected file names only (not uploaded): ${names.join(', ')}` : '';
    output.hidden = !names.length;
  });
  $('#emForm').addEventListener('submit', event => {
    event.preventDefault();
    const snapshot = JSON.stringify(profileData());
    try {
      forms[cur][2]();
      save();
      $('#editModal').hidden = true;
      document.body.style.overflow = '';
      draw();
      FL.toast('Profile updated in this browser.');
    } catch (error) {
      Object.assign(state, JSON.parse(snapshot));
      console.error('Could not save this profile section.', error);
      FL.toast(error instanceof Error ? error.message : 'Could not save the profile section.');
      draw();
    }
  });
  $('#photoInput').addEventListener('change', async event => {
    const file = event.target.files[0];
    if (!file) return;
    const oldPhoto = state.photo;
    try {
      state.photo = await FL.photoDataUrl(file);
      save();
      draw();
      FL.toast('Profile photo saved in this browser.');
    } catch (error) {
      state.photo = oldPhoto;
      console.error('Could not save the profile photo.', error);
      FL.toast(error instanceof Error ? error.message : 'Could not save the profile photo.');
    }
  });
  draw();
})();
