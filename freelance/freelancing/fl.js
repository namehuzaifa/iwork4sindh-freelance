/* ==========================================================================
   iWork4Sindh Freelancing — app shell, session, helpers and components
   Every freelancing page uses <base href="../">, so all paths are root-relative
   (freelancing pages are linked as "freelancing/xyz.html").
   In Laravel: session → auth middleware, header/footer → Blade layout,
   helpers → view composers / Blade components.
   ========================================================================== */
window.FL = window.FL || {};
(function () {
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  FL.esc = esc;
  FL.photoDataUrl = (file) => new Promise((resolve, reject) => {
    if (!file || !file.type.startsWith('image/')) {
      reject(new TypeError('Choose an image file.'));
      return;
    }
    if (file.size > 10 * 1024 * 1024) {
      reject(new RangeError('Choose an image smaller than 10 MB.'));
      return;
    }
    const url = URL.createObjectURL(file), image = new Image();
    image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('The selected image could not be opened.')); };
    image.onload = () => {
      try {
        const scale = Math.min(1, 512 / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
        const context = canvas.getContext('2d');
        if (!context) throw new Error('Image preview is unavailable in this browser.');
        context.drawImage(image, 0, 0, canvas.width, canvas.height);
        resolve(canvas.toDataURL('image/jpeg', 0.78));
      } catch (error) {
        reject(error);
      } finally {
        URL.revokeObjectURL(url);
      }
    };
    image.src = url;
  });
  const P = (f) => `freelancing/${f}`;
  FL.P = P;
  FL.qs = (k) => new URLSearchParams(location.search).get(k);

  /* =====================================================================
     Session (demo: localStorage). Freelancer and Client are SEPARATE accounts.
     fl-auth '1'|'0' · fl-role 'freelancer'|'client' · fl-new '1' = brand-new account
     fl-kyc ''|'pending'|'approved'|'rejected'
     ===================================================================== */
  const store = {
    get(k, d) { try { const v = localStorage.getItem(k); return v === null ? d : v; } catch (e) { return d; } },
    set(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* ignore */ } },
  };
  FL.store = store;
  FL.authed = store.get('fl-auth', '0') === '1';
  FL.role = store.get('fl-role', 'freelancer');
  FL.isNew = store.get('fl-new', '0') === '1';
  FL.kyc = store.get('fl-kyc', '');
  const localAccounts = JSON.parse(store.get('fl-local-accounts', '[]'));
  if (!Array.isArray(localAccounts) || localAccounts.some(account => !account || typeof account.id !== 'string' || typeof account.name !== 'string' || typeof account.email !== 'string' || !['freelancer', 'client'].includes(account.role))) {
    throw new TypeError('Stored local account data is invalid.');
  }
  FL.localAccounts = localAccounts;
  FL.findLocalAccount = email => FL.localAccounts.find(account => account.email.toLowerCase() === String(email).trim().toLowerCase()) || null;
  FL.createLocalAccount = ({ name, email, role }) => {
    const normalizedEmail = String(email).trim().toLowerCase();
    if (!name?.trim() || !/^\S+@\S+\.\S+$/.test(normalizedEmail) || !['freelancer', 'client'].includes(role)) {
      throw new TypeError('Enter a valid name, email, and account type.');
    }
    if (FL.findLocalAccount(normalizedEmail) || Object.values(FL.accounts).some(account => account.email.toLowerCase() === normalizedEmail)) {
      throw new Error('An account already uses this email. Please log in instead.');
    }
    const account = {
      id: `local-${Date.now().toString(36)}${Math.random().toString(36).slice(2, 8)}`,
      name: name.trim(), email: normalizedEmail, role,
    };
    if (!FL.localAccounts.length && FL.isNew) {
      const legacyKey = `fl-user-${role}-profile`;
      const legacyValue = localStorage.getItem(legacyKey);
      if (legacyValue) {
        const legacyProfile = JSON.parse(legacyValue);
        if (!legacyProfile || typeof legacyProfile !== 'object' || Array.isArray(legacyProfile)) {
          throw new TypeError(`Stored ${legacyKey} data must be an object.`);
        }
        if (Object.keys(legacyProfile).length) {
          localStorage.setItem(`fl-user-${role}-${account.id}-profile`, JSON.stringify({ ...legacyProfile, name: account.name }));
        }
      }
    }
    const accounts = [...FL.localAccounts, account];
    localStorage.setItem('fl-local-accounts', JSON.stringify(accounts));
    FL.localAccounts = accounts;
    return account;
  };
  const activeAccountValue = store.get('fl-active-account', '');
  const activeAccount = activeAccountValue ? JSON.parse(activeAccountValue) : null;
  if (activeAccount && (!activeAccount.id || !activeAccount.name || !activeAccount.email || !['freelancer', 'client'].includes(activeAccount.role))) {
    throw new TypeError('Stored active account data is invalid.');
  }
  const accountProfile = account => {
    const key = `fl-user-${account.role}-${account.id}-profile`;
    const profile = JSON.parse(store.get(key, '{}'));
    if (!profile || typeof profile !== 'object' || Array.isArray(profile)) throw new TypeError(`Stored ${key} data must be an object.`);
    return profile;
  };
  FL.localAccounts.forEach(account => {
    const profile = accountProfile(account);
    if (account.role === 'freelancer' && !FL.freelancers.some(item => item.id === account.id)) {
      FL.freelancers.push({
        id: account.id, name: account.name, title: 'Freelancer', city: '', country: '', photo: '',
        rating: 0, reviews: 0, success: 0, projects: 0, badge: '', available: false, response: 'not available',
        rate: { amt: 0, cur: 'PKR' }, earned: { amt: 0, cur: 'PKR' }, skills: [], category: '', level: 'entry',
        languages: [], overview: '', portfolio: [], experience: [], education: [], certifications: [], ...profile,
      });
    } else if (account.role === 'client' && !FL.clients[account.id]) {
      FL.clients[account.id] = {
        id: account.id, name: account.name, logo: '', city: '', country: '', verified: false,
        rating: 0, reviews: 0, posted: 0, hireRate: 0, spent: { amt: 0, cur: 'PKR' }, ...profile,
      };
    }
  });
  FL.signIn = (role, { isNew = false, next = '', account = null } = {}) => {
    if (account && (account.role !== role || !FL.localAccounts.some(item => item.id === account.id))) {
      throw new Error('This local account is not available in this browser.');
    }
    store.set('fl-auth', '1'); store.set('fl-role', role); store.set('fl-new', isNew ? '1' : '0');
    store.set('fl-kyc', isNew ? '' : 'approved'); // established demo accounts start in the approved prototype state
    store.set('fl-active-account', account ? JSON.stringify(account) : '');
    location.href = P(next || (role === 'client' ? 'client-dashboard.html' : 'freelancer-dashboard.html'));
  };
  FL.signOut = () => { store.set('fl-auth', '0'); store.set('fl-active-account', ''); location.href = P('index.html'); };
  FL.localAccount = activeAccount?.role === FL.role
    ? FL.localAccounts.find(account => account.id === activeAccount.id) || null
    : null;
  const acct = FL.localAccount || FL.accounts[FL.role] || FL.accounts.freelancer;
  FL.me = FL.role === 'client'
    ? { ...acct, type: 'Client', profile: `client-profile.html?id=${encodeURIComponent(acct.id)}`, edit: 'create-client-profile.html', dash: 'client-dashboard.html' }
    : { ...acct, type: 'Freelancer', profile: `freelancer.html?id=${acct.id}`, edit: 'edit-profile.html', dash: 'freelancer-dashboard.html' };
  const profileKey = FL.localAccount
    ? `fl-user-${FL.role}-${FL.localAccount.id}-profile`
    : `fl-user-${FL.role}-profile`;
  FL.profileKey = profileKey;
  const savedProfile = store.get(profileKey, '{}');
  FL.myProfile = JSON.parse(savedProfile);
  if (!FL.myProfile || typeof FL.myProfile !== 'object' || Array.isArray(FL.myProfile)) {
    throw new TypeError(`Stored ${profileKey} data must be an object.`);
  }
  FL.applyMyProfile = () => {
    const updates = { ...FL.myProfile };
    if (FL.role === 'freelancer' && typeof updates.available === 'string') {
      updates.commitment = updates.commitment || updates.available;
      updates.available = updates.available !== 'Not available right now';
    }
    if (FL.role === 'client') {
      FL.clients[FL.me.id] = { ...FL.clients[FL.me.id], ...updates };
    } else {
      const profile = FL.freelancers.find(item => item.id === FL.me.id);
      if (profile) Object.assign(profile, updates);
    }
    Object.assign(FL.me, updates);
    FL.me.ini = FL.me.name.split(/\s+/).filter(Boolean).slice(0, 2).map(part => part[0]).join('').toUpperCase();
  };
  FL.saveMyProfile = (updates) => {
    const next = { ...FL.myProfile, ...updates };
    localStorage.setItem(profileKey, JSON.stringify(next));
    FL.myProfile = next;
    FL.applyMyProfile();
  };
  FL.applyMyProfile();
  const PRESENCE_TTL = 90 * 1000;
  const presenceSession = `${Date.now().toString(36)}${Math.random().toString(36).slice(2, 8)}`;
  const presenceKey = id => `fl-presence-${id}`;
  FL.isOnline = freelancer => {
    try {
      const sessions = JSON.parse(localStorage.getItem(presenceKey(freelancer.id)) || '{}');
      return Object.values(sessions).some(timestamp => Number.isFinite(timestamp) && Date.now() - timestamp < PRESENCE_TTL);
    } catch (error) {
      console.error('Could not read local online status.', error);
      return false;
    }
  };
  const updatePresence = () => {
    if (!FL.authed || FL.role !== 'freelancer' || document.visibilityState !== 'visible') return;
    try {
      const key = presenceKey(FL.me.id);
      const sessions = JSON.parse(localStorage.getItem(key) || '{}');
      Object.keys(sessions).forEach(id => {
        if (!Number.isFinite(sessions[id]) || Date.now() - sessions[id] >= PRESENCE_TTL) delete sessions[id];
      });
      sessions[presenceSession] = Date.now();
      localStorage.setItem(key, JSON.stringify(sessions));
    } catch (error) {
      console.error('Could not update local online status.', error);
    }
  };
  const clearPresence = () => {
    if (!FL.authed || FL.role !== 'freelancer') return;
    try {
      const key = presenceKey(FL.me.id);
      const sessions = JSON.parse(localStorage.getItem(key) || '{}');
      delete sessions[presenceSession];
      if (Object.keys(sessions).length) localStorage.setItem(key, JSON.stringify(sessions));
      else localStorage.removeItem(key);
    } catch (error) {
      console.error('Could not clear local online status.', error);
    }
  };
  updatePresence();
  window.setInterval(updatePresence, 30000);
  document.addEventListener('visibilitychange', updatePresence);
  window.addEventListener('pagehide', clearPresence);
  FL.readCollection = (key) => {
    const raw = localStorage.getItem(key);
    if (raw === null) return [];
    const value = JSON.parse(raw);
    if (!Array.isArray(value)) throw new TypeError(`Stored ${key} data must be a list.`);
    return value;
  };
  FL.savedItems = () => FL.readCollection(`fl-user-saved-${FL.role}`);
  FL.isSaved = (type, id) => FL.savedItems().some(item => item.type === type && item.id === id);
  FL.toggleSaved = (type, id) => {
    const items = FL.savedItems();
    const index = items.findIndex(item => item.type === type && item.id === id);
    if (index >= 0) items.splice(index, 1);
    else items.push({ type, id });
    FL.writeCollection(`fl-user-saved-${FL.role}`, items);
    return index < 0;
  };
  FL.writeCollection = (key, value) => localStorage.setItem(key, JSON.stringify(value));
  FL.userOffers = () => FL.readCollection('fl-user-offers');
  FL.offersForMe = () => FL.userOffers().filter(offer => FL.role === 'client'
    ? offer.client === FL.me.id
    : offer.freelancer === FL.me.id);
  FL.offerForBid = (project, freelancer) => FL.userOffers()
    .filter(offer => offer.project === project && offer.freelancer === freelancer)
    .sort((a, b) => b.createdAt.localeCompare(a.createdAt))[0] || null;
  FL.createOffer = (offer) => {
    if (FL.role !== 'client' || offer.client !== FL.me.id) throw new Error('Sign in as the project client to send an offer.');
    if (FL.projectIsHired(offer.project)) {
      throw new Error('This project is already hired or completed.');
    }
    const offers = FL.userOffers();
    if (offers.some(item => item.project === offer.project && item.freelancer === offer.freelancer && item.status === 'pending')) {
      throw new Error('An offer is already waiting for this freelancer.');
    }
    const saved = { ...offer, id: `o${Date.now().toString(36)}${Math.random().toString(36).slice(2, 7)}`, status: 'pending', createdAt: new Date().toISOString() };
    offers.push(saved);
    FL.writeCollection('fl-user-offers', offers);
    return saved;
  };
  FL.declineOffer = (id) => {
    const offers = FL.userOffers();
    const offer = offers.find(item => item.id === id && item.freelancer === FL.me.id && item.status === 'pending');
    if (!offer) throw new Error('This offer is no longer available.');
    offer.status = 'declined';
    offer.declinedAt = new Date().toISOString();
    FL.writeCollection('fl-user-offers', offers);
  };
  FL.acceptOffer = (id) => {
    const offers = FL.userOffers();
    if (FL.role !== 'freelancer') throw new Error('Sign in as the invited freelancer to accept this offer.');
    const offer = offers.find(item => item.id === id && item.freelancer === FL.me.id && item.status === 'pending');
    if (!offer) throw new Error('This offer is no longer available.');
    const contracts = FL.readCollection('fl-user-contracts');
    if (FL.projectIsHired(offer.project)) {
      throw new Error('This project is already hired or completed.');
    }
    const now = new Date().toISOString();
    offer.status = 'accepted';
    offer.acceptedAt = now;
    offers.filter(item => item.project === offer.project && item.id !== offer.id && item.status === 'pending')
      .forEach(item => { item.status = 'closed'; });
    const contract = {
      id: `c${offer.id}`, project: offer.project, client: offer.client, freelancer: offer.freelancer,
      type: offer.type, cur: offer.currency, total: offer.amount, weeklyLimit: offer.weeklyLimit,
      started: offer.startDate, ends: offer.endDate, scope: offer.scope, message: offer.message,
      status: 'active', createdAt: now, activity: [],
      milestones: offer.milestones.map((milestone, index) => ({ ...milestone, status: index === 0 ? 'active' : 'pending' })),
    };
    contracts.push(contract);
    FL.writeCollection('fl-user-offers', offers);
    FL.writeCollection('fl-user-contracts', contracts);

    const proposals = FL.readCollection('fl-user-proposals');
    const proposal = proposals.find(item => item.project === offer.project && item.freelancer === offer.freelancer);
    if (proposal) {
      proposal.status = 'accepted';
      FL.writeCollection('fl-user-proposals', proposals);
    }
    const projects = FL.readCollection('fl-user-projects');
    const project = projects.find(item => item.id === offer.project);
    if (project) {
      project.status = 'hired';
      project.hiredFreelancer = offer.freelancer;
      FL.writeCollection('fl-user-projects', projects);
      const inMemoryProject = FL.userProjects.find(item => item.id === offer.project);
      if (inMemoryProject) Object.assign(inMemoryProject, project);
    }
    return contract;
  };
  FL.contractsForMe = () => {
    const saved = FL.readCollection('fl-user-contracts').filter(contract => FL.role === 'client'
      ? contract.client === FL.me.id
      : contract.freelancer === FL.me.id);
    const demoContract = !FL.isNew && FL.contract && (FL.role === 'client'
      ? FL.contract.client === FL.me.id
      : FL.contract.freelancer === FL.me.id)
      ? [{ ...FL.contract, id: 'demo-p1', status: 'active', demo: true }]
      : [];
    return [...new Map([...demoContract, ...saved].map(contract => [`${contract.project}:${contract.client}:${contract.freelancer}`, contract])).values()];
  };
  FL.contractFor = (project) => FL.contractsForMe().find(contract => contract.project === project) || null;
  FL.projectIsHired = (project) => FL.projects.some(item => item.id === project && item.status === 'hired')
    || FL.readCollection('fl-user-contracts').some(contract => contract.project === project && ['active', 'completed'].includes(contract.status))
    || (FL.contract && FL.contract.project === project);
  FL.saveContract = (contract) => {
    const contracts = FL.readCollection('fl-user-contracts');
    const index = contracts.findIndex(item => item.project === contract.project && item.client === contract.client && item.freelancer === contract.freelancer);
    if (index === -1) contracts.push(contract);
    else contracts[index] = contract;
    FL.writeCollection('fl-user-contracts', contracts);
  };
  FL.messagesForProject = (project, client, freelancer) => FL.readCollection('fl-user-messages')
    .filter(message => message.project === project && message.client === client && message.freelancer === freelancer);
  FL.saveMessage = (message) => {
    const messages = FL.readCollection('fl-user-messages');
    const saved = { ...message, id: `m${Date.now().toString(36)}${Math.random().toString(36).slice(2, 7)}`, createdAt: new Date().toISOString() };
    messages.push(saved);
    FL.writeCollection('fl-user-messages', messages);
    return saved;
  };
  FL.isBidAccepted = (project, freelancer) => FL.contractsForMe().some(contract => contract.project === project && contract.freelancer === freelancer && ['active', 'completed'].includes(contract.status));
  FL.acceptedBidsForMe = () => FL.contractsForMe()
    .filter(contract => ['active', 'completed'].includes(contract.status))
    .map(({ project, client, freelancer, status, demo }) => ({ project, client, freelancer, status, demo }));

  /* =====================================================================
     Money — amounts stay in the currency selected for the project, bid or
     contract. Conversion is used only for explicit comparison estimates.
     ===================================================================== */
  FL.convert = (amt, from, to) => (amt / FL.currencies[from].perPKR) * FL.currencies[to].perPKR;
  FL.money = (amt, from = 'PKR', { suffix = '', compact = false } = {}) => {
    const v = amt;
    const c = FL.currencies[from];
    let txt;
    if (compact && v >= 1e6) txt = (v / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
    else if (compact && v >= 1e4) txt = Math.round(v / 1e3) + 'K';
    else txt = Math.round(v).toLocaleString('en-US');
    return `${c.symbol}${from === 'PKR' ? ' ' : ''}${txt}${suffix ? `<small>${suffix}</small>` : ''}`;
  };
  FL.budget = (p) => p.budget.type === 'hourly'
    ? `${FL.money(p.budget.min, p.budget.cur)} – ${FL.money(p.budget.max, p.budget.cur)}<small>/hr</small>`
    : FL.money(p.budget.amt, p.budget.cur);
  FL.typeLabel = (p) => p.budget.type === 'hourly' ? 'Hourly' : 'Fixed price';
  FL.rate = (f) => FL.money(f.rate.amt, f.rate.cur, { suffix: '/hr' });
  FL.renderMoney = (root = document) => root.querySelectorAll('[data-money]').forEach(el => {
    el.innerHTML = FL.money(+el.dataset.money, el.dataset.cur || 'PKR', { suffix: el.dataset.suffix || '', compact: el.dataset.compact === '1' });
  });

  /* =====================================================================
     Location — Country → City (+ "Other"), phone code, ID types per country
     <select id="x" data-country="Pakistan"> <select data-city-for="x" data-city="Karachi">
     <input data-city-other="x" hidden> <select data-phone-code data-phone-country="x"> <select data-idtype id="t" data-idtype-for="x">
     <input data-idnum-for="t"> <span data-idhint-for="t">
     ===================================================================== */
  FL.loc = (x) => `${x.city}, ${x.country}`;
  FL.onlineScheduleLabel = schedule => {
    if (!schedule || !Array.isArray(schedule.days) || !schedule.days.length || !schedule.start || !schedule.end) return '';
    const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    const selectedDays = schedule.days.map(day => days[Number(day)]).filter(Boolean);
    return selectedDays.length
      ? `${selectedDays.join(', ')} · ${schedule.start}–${schedule.end} (${schedule.timeZone || 'local time'})`
      : '';
  };
  FL.countryOptions = (sel = 'Pakistan', any = false) => (any ? '<option value="">Any country</option>' : '<option value="">Select country</option>') +
    [...FL.countries].sort((a, b) => a.name.localeCompare(b.name)).map(c => `<option${c.name === sel ? ' selected' : ''}>${c.name}</option>`).join('');
  FL.wireLocation = (root = document) => {
    root.querySelectorAll('select[data-country]:not([data-wired])').forEach(cs => {
      cs.dataset.wired = '1';
      cs.innerHTML = FL.countryOptions(cs.dataset.country, cs.hasAttribute('data-any'));
      const city = root.querySelector(`select[data-city-for="${cs.id}"]`);
      let other = root.querySelector(`input[data-city-other="${cs.id}"]`);
      const phoneCode = root.querySelector(`select[data-phone-code][data-phone-country="${cs.id}"]`);
      if (city && !other && !cs.hasAttribute('data-any')) {
        other = document.createElement('input');
        other.type = 'text';
        other.className = 'input mt-4';
        other.placeholder = 'Type your city';
        other.dataset.cityOther = cs.id;
        other.hidden = true;
        city.insertAdjacentElement('afterend', other);
      }
      let cityNote = city && root.querySelector(`[data-city-note="${cs.id}"]`);
      if (city && !cityNote) {
        cityNote = document.createElement('span');
        cityNote.className = 'help';
        cityNote.dataset.cityNote = cs.id;
        (other || city).insertAdjacentElement('afterend', cityNote);
      }
      const idSel = root.querySelector(`select[data-idtype-for="${cs.id}"]`);
      let cityLoadStarted = false;
      // Set when the fetch fails, so the retry below cannot re-enter itself.
      // Cleared only when the person changes country, i.e. one try per gesture.
      let cityLoadFailed = false;
      const fillCity = c => {
        const want = city.dataset.city || '';
        const names = FL.cityData?.[c.code] || c.cities;
        const listed = names.includes(want);
        city.innerHTML = `<option value="">${city.hasAttribute('data-any') ? 'Any city' : 'Select city'}</option>${names.map(n => `<option${n === want ? ' selected' : ''}>${FL.esc(n)}</option>`).join('')}${other ? '<option value="__other">Other city…</option>' : ''}`;
        city.disabled = false;
        if (other) {
          other.hidden = !want || listed;
          if (want && !listed) {
            city.value = '__other';
            other.value = want;
          } else if (listed) other.value = '';
        }
      };
      const fill = () => {
        const c = FL.countries.find(x => x.name === cs.value);
        if (city) {
          if (!c) {
            city.innerHTML = `<option value="">${cs.hasAttribute('data-any') ? 'Any city' : 'Select a country first'}</option>`;
            city.disabled = true;
          } else if (FL.cityData) fillCity(c);
          else if (c.cities.length) fillCity(c);
          else if (cityLoadFailed) fillCity(c);
          else {
            city.innerHTML = '<option value="">Loading city suggestions…</option>';
            city.disabled = true;
          }
          if (other && !c) other.hidden = true;
          if (c && !FL.cityData && !cityLoadStarted && !cityLoadFailed) {
            cityLoadStarted = true;
            cityNote.textContent = 'Loading global city suggestions…';
            FL.loadCityData().then(() => {
              fill();
              cityNote.textContent = '';
            }).catch(error => {
              console.error('Could not load global city suggestions.', error);
              cityLoadStarted = false;
              cityLoadFailed = true;
              fill();
              cityNote.textContent = other
                ? 'City suggestions could not load. Choose “Other city” to enter your city.'
                : 'City suggestions could not load. Try again when online.';
            });
          }
        }
        if (phoneCode && c) IW.syncPhoneCode(phoneCode, c.code);
        if (idSel) {
          const keep = idSel.value;
          const ids = c ? c.ids : ['passport'];
          idSel.innerHTML = ids.map(k => `<option value="${k}">${FL.idTypes[k].label}</option>`).join('');
          if (ids.includes(keep)) idSel.value = keep;
          idSel.dispatchEvent(new Event('change'));
        }
      };
      cs.addEventListener('change', () => { if (city) city.dataset.city = ''; cityLoadFailed = false; fill(); });
      if (city && other) city.addEventListener('change', () => { other.hidden = city.value !== '__other'; if (!other.hidden) other.focus(); });
      fill();
    });
    root.querySelectorAll('select[data-idtype]:not([data-wired])').forEach(sel => {
      sel.dataset.wired = '1';
      const num = root.querySelector(`input[data-idnum-for="${sel.id}"]`);
      const hint = root.querySelector(`[data-idhint-for="${sel.id}"]`);
      const sync = () => {
        const t = FL.idTypes[sel.value] || FL.idTypes.passport;
        if (num) { num.placeholder = t.placeholder; num.dataset.kind = sel.value; num.maxLength = sel.value === 'cnic' ? 15 : 9; num.inputMode = sel.value === 'cnic' ? 'numeric' : 'text'; }
        if (hint) hint.textContent = t.hint;
        document.querySelectorAll('[data-id-only]').forEach(el => { el.hidden = el.dataset.idOnly !== sel.value; });
      };
      sel.addEventListener('change', sync); sync();
      if (num) num.addEventListener('input', () => {
        if (num.dataset.kind === 'cnic') { const d = num.value.replace(/\D/g, '').slice(0, 13); num.value = d.length > 12 ? `${d.slice(0, 5)}-${d.slice(5, 12)}-${d.slice(12)}` : d.length > 5 ? `${d.slice(0, 5)}-${d.slice(5)}` : d; }
        else num.value = num.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 9);
      });
    });
  };
  FL.validId = (kind, v) => kind === 'cnic' ? v.replace(/\D/g, '').length === 13 : /^[A-Z0-9]{6,9}$/.test(v);
  FL.cityValue = (cityId, otherSel) => { const c = document.getElementById(cityId); const o = document.querySelector(otherSel); return c.value === '__other' ? (o ? o.value.trim() : '') : c.value; };

  /* =====================================================================
     Header / footer
     ===================================================================== */
  const current = document.body.dataset.fl || '';
  const notif = FL.isNew ? 1 : 5;
  const home = FL.authed ? FL.me.dash : 'index.html';
  const MENUS = {
    guest: [
      ['find-talent', 'Find Talent', [
        ['Post a project & get proposals', 'Tell us what you need — freelancers can apply', 'signup.html?role=client', 'bi-megaphone'],
        ['Browse talent', 'Search freelancers by skill, rating and country', 'find-talent.html', 'bi-people'],
      ]],
      ['find-work', 'Find Work', [
        ['Find projects', 'Browse the latest freelance projects worldwide', 'find-work.html', 'bi-search'],
        ['Create a freelancer profile', 'Show your skills and start getting invited', 'signup.html?role=freelancer', 'bi-person-plus'],
      ]],
      ['how', 'How it works', 'guide.html'],
    ],
    freelancer: [
      ['find-work', 'Find Work', [
        ['Find work', 'Projects matched to your skills', 'find-work.html', 'bi-search'],
        ['Saved projects', 'Projects you saved for later', 'saved.html', 'bi-heart'],
        ['Proposals & offers', 'Track proposals, invitations and offers', 'my-proposals.html', 'bi-file-earmark-text'],
        ['Your profile', 'Improve your profile to get hired faster', 'edit-profile.html', 'bi-person-vcard'],
      ]],
      ['dashboard', 'My Jobs', [
        ['Dashboard', 'Overview of your freelance work', 'freelancer-dashboard.html', 'bi-grid-1x2'],
        ['Active project workspace', 'Milestones, files and activity', 'workspace.html', 'bi-kanban'],
      ]],
      ['messages', 'Messages', 'messages.html'],
    ],
    client: [
      ['hire', 'Hire Talent', [
        ['Post a project', 'Describe your project and get proposals', 'post-project.html', 'bi-plus-square'],
        ['Your project posts', 'Review proposals and shortlist', 'client-dashboard.html', 'bi-card-list'],
        ['Search talent', 'Find and invite freelancers', 'find-talent.html', 'bi-people'],
        ['Saved talent', 'Freelancers you bookmarked', 'saved.html', 'bi-heart'],
      ]],
      ['manage', 'Manage Work', [
        ['Dashboard', 'Projects, proposals and hires', 'client-dashboard.html', 'bi-grid-1x2'],
        ['Active project workspace', 'Review milestones and files', 'workspace.html', 'bi-kanban'],
      ]],
      ['messages', 'Messages', 'messages.html'],
    ],
  };
  const menu = FL.authed
    ? MENUS[FL.role].filter(([key]) => key !== 'messages' || FL.acceptedBidsForMe().length > 0)
    : MENUS.guest;
  const ACTIVE = FL.authed
    ? (FL.role === 'client' ? { post: 'hire', 'find-talent': 'hire', saved: 'hire', dashboard: 'manage', messages: 'messages' } : { 'find-work': 'find-work', 'my-proposals': 'find-work', saved: 'find-work', profile: 'find-work', dashboard: 'dashboard', messages: 'messages' })
    : { 'find-talent': 'find-talent', 'find-work': 'find-work', guide: 'how' };
  const activeKey = ACTIVE[current] || '';

  const navHTML = menu.map(([k, label, target], i) => Array.isArray(target)
    ? `<div class="flh__item">
         <button type="button" class="flh__link ${k === activeKey ? 'is-active' : ''}" aria-expanded="false" aria-controls="dd${i}" data-dd>${label}<i class="bi bi-chevron-down"></i></button>
         <div class="flh__dd" id="dd${i}" hidden>${target.map(([t, d, h, ic]) => `<a href="${P(h)}"><span class="icon-box"><i class="bi ${ic}"></i></span><span><strong>${t}</strong><small>${d}</small></span></a>`).join('')}</div>
       </div>`
    : `<a class="flh__link ${k === activeKey ? 'is-active' : ''}" href="${P(target)}">${label}</a>`).join('');

  const searchTarget = !FL.authed ? null : FL.role === 'client' ? 'find-talent.html' : 'find-work.html';
  const searchHTML = `
    <form class="flh__search" role="search" id="flSearch">
      <i class="bi bi-search"></i>
      <label class="sr-only" for="flQ">Search</label>
      <input id="flQ" name="q" type="search" placeholder="${searchTarget === 'find-talent.html' ? 'Search talent' : searchTarget ? 'Search projects' : 'Search'}">
      ${searchTarget ? '' : `<label class="sr-only" for="flWhat">Search in</label><select id="flWhat"><option value="find-talent.html">Talent</option><option value="find-work.html">Projects</option></select>`}
    </form>`;
  const rightHTML = FL.authed ? `
      <a class="flh__icon" href="${P('notifications.html')}" aria-label="Notifications (${notif} new)"><i class="bi bi-bell"></i><span class="fl-dot"></span></a>
      <div class="fl-menu-wrap">
        <button class="flh__me" type="button" id="meBtn" aria-haspopup="true" aria-expanded="false" aria-controls="meMenu" aria-label="Account menu"><span class="initials">${esc(FL.me.ini)}</span></button>
        <div class="fl-menu" id="meMenu" hidden>
          <div class="fl-menu__head"><span class="initials">${esc(FL.me.ini)}</span><div><strong>${esc(FL.me.name)}</strong><small>${FL.me.type} account · Demo KYC: ${FL.kyc === 'approved' ? 'Approved' : FL.kyc || 'Not started'}</small></div></div>
          <a href="${P(FL.me.profile)}"><i class="bi bi-person"></i>Your public profile</a>
          <a href="${P(FL.me.edit)}"><i class="bi bi-pencil-square"></i>Edit profile</a>
          <a href="${P(FL.me.dash)}"><i class="bi bi-grid-1x2"></i>Dashboard</a>
          <a href="${P('kyc.html')}"><i class="bi bi-shield-check"></i>Identity verification</a>
          <a href="${P('settings.html')}"><i class="bi bi-gear"></i>Settings</a>
          <hr>
          <a href="index.html"><i class="bi bi-box-arrow-up-left"></i>Back to iWork4Sindh</a>
          <button type="button" data-logout><i class="bi bi-box-arrow-right"></i>Log out</button>
        </div>
      </div>` : `
      <a class="flh__login" href="${P('login.html')}">Log in</a>
      <a class="btn btn-primary btn-sm" href="${P('signup.html')}">Sign up</a>`;
  const authPage = current === 'auth';

  const header = `
    <header class="flh" id="flHeader">
      <div class="container flh__in">
        <a class="flh__brand" href="${P(home)}" aria-label="iWork4Sindh Freelancing home"><img src="assets/images/logo-wordmark.png" alt="iWork4Sindh"><span class="flh__tag">Freelancing</span></a>
        ${authPage ? '' : `<nav class="flh__nav" aria-label="Freelancing">${navHTML}</nav>${searchHTML}`}
        <div class="flh__right">${authPage ? `<a class="flh__login" href="${P('index.html')}"><i class="bi bi-arrow-left"></i> Back to Freelancing</a>` : rightHTML}</div>
        ${authPage ? '' : `<button class="flh__burger" type="button" id="flBurger" aria-label="Open menu" aria-expanded="false" aria-controls="flMobile"><i class="bi bi-list"></i></button>`}
      </div>
      <div class="flh__mobile" id="flMobile" hidden>
        ${menu.map(([, label, target]) => Array.isArray(target) ? `<div class="flh__mgroup"><span>${label}</span>${target.map(([t, , h, ic]) => `<a href="${P(h)}"><i class="bi ${ic}"></i>${t}</a>`).join('')}</div>` : `<a href="${P(target)}">${label}</a>`).join('')}
        ${FL.authed ? `<a href="${P('notifications.html')}"><i class="bi bi-bell"></i>Notifications <span class="fl-count">${notif}</span></a><a href="${P('settings.html')}"><i class="bi bi-gear"></i>Settings</a>` : ''}
        <div class="flh__mfoot">${FL.authed
          ? `<a class="btn btn-outline btn-block" href="${P(FL.me.dash)}">Dashboard</a><button class="btn btn-ghost btn-block" type="button" data-logout>Log out</button>`
          : `<a class="btn btn-outline btn-block" href="${P('login.html')}">Log in</a><a class="btn btn-primary btn-block" href="${P('signup.html')}">Sign up</a>`}</div>
      </div>
    </header>`;

  const year = new Date().getFullYear();
  const footer = `
    <footer class="flf">
      <div class="container flf__top">
        <div class="flf__brand"><img src="assets/images/logo-wordmark.png" alt="iWork4Sindh"><span class="flh__tag">Freelancing</span><p>A global freelance marketplace UI prototype by iWork4Sindh, with demo client and freelancer profiles.</p></div>
        <div><h3>For clients</h3><a href="${P('guide.html#client')}">How to hire</a><a href="${P('find-talent.html')}">Find talent</a><a href="${P('signup.html?role=client')}">Post a project</a></div>
        <div><h3>For freelancers</h3><a href="${P('guide.html#freelancer')}">How to find work</a><a href="${P('find-work.html')}">Find projects</a><a href="${P('signup.html?role=freelancer')}">Create a profile</a></div>
        <div><h3>Trust &amp; safety</h3><a href="${P('guide.html#kyc')}">Identity verification</a><a href="contact.html">Help &amp; support</a><a href="faq.html">FAQ</a></div>
        <div><h3>iWork4Sindh</h3><a href="terms.html">Terms</a><a href="privacy.html">Privacy</a></div>
      </div>
      <div class="flf__bottom"><div class="container">© ${year} iWork4Sindh Freelancing · Information Department, Government of Sindh</div></div>
    </footer>`;

  const hSlot = document.getElementById('fl-header'), fSlot = document.getElementById('fl-footer');
  if (hSlot) hSlot.outerHTML = header;
  if (fSlot) fSlot.outerHTML = footer;

  /* Dropdowns & menus */
  const closeAll = (except) => document.querySelectorAll('[data-dd]').forEach(b => { if (b === except) return; b.setAttribute('aria-expanded', 'false'); document.getElementById(b.getAttribute('aria-controls')).hidden = true; });
  document.querySelectorAll('[data-dd]').forEach(b => {
    const dd = document.getElementById(b.getAttribute('aria-controls'));
    const open = (o) => { closeAll(b); b.setAttribute('aria-expanded', String(o)); dd.hidden = !o; };
    b.addEventListener('click', (e) => { e.stopPropagation(); open(dd.hidden); });
    const item = b.parentElement;
    item.addEventListener('mouseenter', () => { if (matchMedia('(hover: hover)').matches) open(true); });
    item.addEventListener('mouseleave', () => { if (matchMedia('(hover: hover)').matches) open(false); });
  });
  const popups = [['meBtn', 'meMenu']].map(([b, m]) => [document.getElementById(b), document.getElementById(m)]).filter(([b]) => b);
  const closePopups = (except) => popups.forEach(([b, m]) => { if (m !== except) { m.hidden = true; b.setAttribute('aria-expanded', 'false'); } });
  popups.forEach(([b, m]) => b.addEventListener('click', (e) => { e.stopPropagation(); const o = m.hidden; closePopups(m); m.hidden = !o; b.setAttribute('aria-expanded', String(o)); }));
  document.addEventListener('click', (e) => { if (!e.target.closest('.fl-menu-wrap')) closePopups(); if (!e.target.closest('.flh__item')) closeAll(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { closePopups(); closeAll(); } });
  const burger = document.getElementById('flBurger'), mob = document.getElementById('flMobile');
  if (burger) burger.addEventListener('click', () => { const o = mob.hidden; mob.hidden = !o; burger.setAttribute('aria-expanded', String(o)); burger.innerHTML = `<i class="bi ${o ? 'bi-x-lg' : 'bi-list'}"></i>`; });
  const sf = document.getElementById('flSearch');
  if (sf) sf.addEventListener('submit', (e) => { e.preventDefault(); const w = document.getElementById('flWhat'); location.href = P(`${w ? w.value : searchTarget}?q=${encodeURIComponent(document.getElementById('flQ').value)}`); });
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-logout]')) FL.signOut();
  });

  /* =====================================================================
     Demo identity-status gate:
     <a|button data-kyc-gate="submit a proposal" href="…">
     ===================================================================== */
  FL.kycText = {
    '': ['Identity setup preview', 'This prototype gates the action on a local demo status. No real identity check is performed; set the status to approved in Prototype controls to continue with'],
    pending: ['Demo status: pending', 'This status is simulated and no documents are reviewed. Set the status to approved in Prototype controls to continue with'],
    rejected: ['Demo status: action needed', 'This is a sample state only; no document was reviewed. Set the status to approved in Prototype controls to continue with'],
  };
  FL.gate = (action) => {
    if (FL.kyc === 'approved') return true;
    let m = document.getElementById('kycGate');
    if (!m) { m = document.createElement('div'); m.className = 'modal'; m.id = 'kycGate'; m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true'); m.setAttribute('aria-labelledby', 'kycGateT'); document.body.appendChild(m); }
    const [t, d] = FL.kycText[FL.kyc] || FL.kycText[''];
    m.innerHTML = `<div class="modal__box text-center">
      <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="Close"><i class="bi bi-x-lg"></i></button>
      <span class="icon-box enroll-icon ${FL.kyc === 'pending' ? '' : 'icon-box--green'}"><i class="bi ${FL.kyc === 'pending' ? 'bi-hourglass-split' : 'bi-shield-lock'}"></i></span>
      <h2 id="kycGateT">${t}</h2><p class="text-muted">${d} ${esc(action)}.</p>
      <div class="form-stack"><a class="btn btn-primary btn-block" href="${P('kyc.html')}">${FL.kyc === 'pending' ? 'View verification status' : FL.kyc === 'rejected' ? 'Fix &amp; resubmit' : 'Verify my identity'} <i class="bi bi-arrow-right"></i></a>
      <button class="btn btn-ghost btn-block" type="button" data-modal-close>Not now</button></div></div>`;
    m.hidden = false; document.body.style.overflow = 'hidden';
    return false;
  };
  document.addEventListener('click', (e) => {
    const g = e.target.closest('[data-kyc-gate]'); if (!g || FL.kyc === 'approved') return;
    e.preventDefault(); e.stopPropagation(); FL.gate(g.dataset.kycGate);
  }, true);

  /* =====================================================================
     Prototype panel (demo controls — remove in production)
     ===================================================================== */
  const demo = document.createElement('div');
  demo.className = 'fl-demo-panel';
  demo.innerHTML = `
    <button class="fl-demo-panel__btn" type="button" aria-expanded="false" aria-controls="demoBody"><i class="bi bi-sliders"></i>Prototype</button>
    <div class="fl-demo-panel__body" id="demoBody" hidden>
      <strong>Prototype controls</strong>
      <p>Switch accounts and states to walk through every flow. Not part of the product.</p>
      <span class="fl-demo-label">Signed in as</span>
      <div class="fl-demo-seg">${[['guest', 'Guest'], ['freelancer', 'Freelancer'], ['client', 'Client']].map(([k, l]) => `<button type="button" data-as="${k}" class="${(FL.authed ? FL.role : 'guest') === k ? 'is-on' : ''}">${l}</button>`).join('')}</div>
      <span class="fl-demo-label">Account</span>
      <div class="fl-demo-seg">${[['0', 'Established'], ['1', 'Brand new']].map(([k, l]) => `<button type="button" data-new="${k}" class="${(FL.isNew ? '1' : '0') === k ? 'is-on' : ''}">${l}</button>`).join('')}</div>
      <span class="fl-demo-label">KYC status</span>
      <div class="fl-demo-seg fl-demo-seg--4">${[['', 'None'], ['pending', 'Pending'], ['approved', 'Approved'], ['rejected', 'Rejected']].map(([k, l]) => `<button type="button" data-kyc="${k}" class="${FL.kyc === k ? 'is-on' : ''}">${l}</button>`).join('')}</div>
      <a class="btn btn-soft btn-sm btn-block" href="${P('guide.html')}"><i class="bi bi-signpost-split"></i>Open flow guide</a>
    </div>`;
  document.body.appendChild(demo);
  const dBtn = demo.querySelector('.fl-demo-panel__btn'), dBody = demo.querySelector('#demoBody');
  dBtn.addEventListener('click', () => { dBody.hidden = !dBody.hidden; dBtn.setAttribute('aria-expanded', String(!dBody.hidden)); });
  demo.addEventListener('click', (e) => {
    const a = e.target.closest('[data-as]'), n = e.target.closest('[data-new]'), k = e.target.closest('[data-kyc]');
    if (a) { if (a.dataset.as === 'guest') FL.signOut(); else FL.signIn(a.dataset.as); }
    if (n) { store.set('fl-new', n.dataset.new); store.set('fl-kyc', n.dataset.new === '1' ? '' : 'approved'); location.reload(); }
    if (k) { store.set('fl-kyc', k.dataset.kyc); location.reload(); }
  });

  /* =====================================================================
     Components
     ===================================================================== */
  FL.initials = (n) => n.replace(/[^A-Za-z ]/g, '').split(' ').filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase();
  FL.avatar = (p, cls = '') => p.photo
    ? `<img class="fl-avatar ${cls}" src="${p.photo}" alt="">`
    : `<span class="fl-avatar fl-avatar--ini ${cls}">${FL.initials(p.name)}</span>`;
  FL.logo = (c, cls = '') => c.logo
    ? `<span class="fl-logo ${cls}"><img src="${c.logo}" alt=""></span>`
    : `<span class="fl-logo fl-logo--ini ${cls}">${FL.initials(c.name)}</span>`;
  FL.stars = (r) => {
    const full = Math.round(r * 2) / 2; let h = '';
    for (let i = 1; i <= 5; i++) h += `<i class="bi ${full >= i ? 'bi-star-fill' : full >= i - .5 ? 'bi-star-half' : 'bi-star'}"></i>`;
    return `<span class="fl-stars" aria-label="Rated ${r} out of 5">${h}</span>`;
  };
  FL.badge = (b) => b ? `<span class="fl-badge ${/Plus/.test(b) ? 'fl-badge--plus' : /Rising/.test(b) ? 'fl-badge--rising' : ''}"><i class="bi ${/Rising/.test(b) ? 'bi-graph-up-arrow' : 'bi-award-fill'}"></i>${esc(b)}</span>` : '';
  FL.cat = (slug) => (FL.categories.find(c => c.slug === slug) || {}).name || '';
  FL.project = (id) => FL.projects.find(p => p.id === id) || FL.projects[0];
  FL.freelancer = (id) => FL.freelancers.find(f => f.id === id) || FL.freelancers[0];
  FL.client = (id) => FL.clients[id] || FL.clients.mehran;
  FL.userProjects = FL.readCollection('fl-user-projects');
  FL.projects.push(...FL.userProjects);
  FL.isUserProject = (id) => FL.userProjects.some(p => p.id === id);
  FL.proposalsFor = (id) => FL.readCollection('fl-user-proposals').filter(p => p.project === id);
  FL.saveProject = (project) => {
    const projects = FL.readCollection('fl-user-projects');
    projects.push(project);
    FL.writeCollection('fl-user-projects', projects);
    FL.userProjects.push(project);
    FL.projects.push(project);
  };
  FL.saveProposal = (proposal) => {
    const proposals = FL.readCollection('fl-user-proposals');
    if (proposals.some(p => p.project === proposal.project && p.freelancer === proposal.freelancer)) {
      throw new Error('You have already submitted a proposal for this project.');
    }
    proposals.push(proposal);
    FL.writeCollection('fl-user-proposals', proposals);
    const projectIndex = FL.userProjects.findIndex(p => p.id === proposal.project);
    if (projectIndex !== -1) {
      FL.userProjects[projectIndex].proposals = String(proposals.filter(p => p.project === proposal.project).length);
      FL.writeCollection('fl-user-projects', FL.userProjects);
    }
  };

  FL.metaLine = (p) => `
    <ul class="fl-meta">
      <li class="fl-meta__budget"><i class="bi bi-cash-stack"></i><span>${FL.typeLabel(p)}: <strong>${FL.budget(p)}</strong></span></li>
      <li><i class="bi bi-bar-chart"></i><span>${FL.levels[p.level]}</span></li>
      <li><i class="bi bi-calendar3"></i><span>${esc(p.duration)}</span></li>
      <li><i class="bi bi-globe2"></i><span>Talent: ${esc(p.talentLocation)}</span></li>
    </ul>`;

  FL.projectCard = (p) => {
    const c = FL.client(p.client);
    const saved = FL.authed && FL.role === 'freelancer' && FL.isSaved('project', p.id);
    return `
    <article class="fl-pcard reveal">
      <div class="fl-pcard__top">
        <span class="fl-pcard__posted">Posted ${esc(p.posted)}</span>
        ${p.featured ? '<span class="fl-feat"><i class="bi bi-lightning-charge-fill"></i>Featured</span>' : ''}
        <button class="fl-like ${saved ? 'is-on' : ''}" type="button" aria-label="${saved ? 'Remove saved project' : 'Save project'}" aria-pressed="${saved}" data-like data-like-kind="project" data-like-id="${esc(p.id)}"><i class="bi ${saved ? 'bi-heart-fill' : 'bi-heart'}"></i></button>
      </div>
      <h3 class="fl-pcard__title"><a href="${P(`project.html?id=${p.id}`)}">${esc(p.title)}</a></h3>
      ${FL.metaLine(p)}
      <p class="fl-pcard__sum">${esc(p.summary)}</p>
      <div class="fl-skills">${p.skills.map(s => `<span class="chip chip--sm">${esc(s)}</span>`).join('')}</div>
      <div class="fl-pcard__foot">
        <span class="${c.verified ? 'fl-verified' : 'fl-unverified'}"><i class="bi ${c.verified ? 'bi-patch-check-fill' : 'bi-patch-question'}"></i>${c.verified ? 'Demo client status: approved' : 'Demo client status: not verified'}</span>
        <span class="fl-rating">${FL.stars(c.rating)}<b>${c.rating.toFixed(1)}</b></span>
        <span><i class="bi bi-geo-alt"></i>${esc(c.country)}</span>
        <span><i class="bi bi-people"></i>Proposals: <b>${esc(p.proposals)}</b></span>
      </div>
    </article>`;
  };

  FL.freelancerCard = (f) => {
    const canInvite = !FL.authed || FL.role === 'client';
    const saved = FL.authed && FL.role === 'client' && FL.isSaved('freelancer', f.id);
    return `
    <article class="fl-fcard reveal">
      <div class="fl-fcard__head">
        <div class="fl-fcard__ava">${FL.avatar(f, 'fl-avatar--lg')}${FL.isOnline(f) ? '<span class="fl-online" title="Online now" aria-label="Online now"></span>' : ''}</div>
        <div class="fl-fcard__id">
          <h3><a href="${P(`freelancer.html?id=${f.id}`)}">${esc(f.name)}</a></h3>
          <p>${esc(f.title)}</p>
          <span class="fl-fcard__loc"><i class="bi bi-geo-alt"></i>${esc(FL.loc(f))}</span>
        </div>
        <button class="fl-like ${saved ? 'is-on' : ''}" type="button" aria-label="${saved ? 'Remove saved freelancer' : 'Save freelancer'}" aria-pressed="${saved}" data-like data-like-kind="freelancer" data-like-id="${esc(f.id)}"><i class="bi ${saved ? 'bi-heart-fill' : 'bi-heart'}"></i></button>
      </div>
      <div class="fl-fcard__stats">
        <div><strong>${FL.rate(f)}</strong><span>Hourly rate</span></div>
        <div><strong>${f.success}%</strong><span>Job success</span></div>
        <div><strong>${f.rating.toFixed(1)} <i class="bi bi-star-fill"></i></strong><span>${f.reviews} reviews</span></div>
      </div>
      ${f.badge ? `<div>${FL.badge(f.badge)}</div>` : ''}
      <p class="fl-fcard__ov">${esc(f.overview)}</p>
      <div class="fl-skills">${f.skills.slice(0, 4).map(s => `<span class="chip chip--sm">${esc(s)}</span>`).join('')}${f.skills.length > 4 ? `<span class="chip chip--sm chip--more">+${f.skills.length - 4}</span>` : ''}</div>
      <div class="fl-fcard__foot ${canInvite ? '' : 'fl-fcard__foot--one'}">
        <a class="btn btn-outline btn-sm" href="${P(`freelancer.html?id=${f.id}`)}">View profile</a>
        ${canInvite ? `<a class="btn btn-primary btn-sm" href="${P(FL.authed ? `freelancer.html?id=${f.id}&invite=1` : 'signup.html?role=client')}"><i class="bi bi-send"></i>Invite</a>` : ''}
      </div>
    </article>`;
  };

  FL.catCard = (c) => `
    <a class="card card-hover cat-card reveal" href="${P(`find-work.html?cat=${c.slug}`)}">
      <span class="icon-box"><i class="bi ${c.icon}"></i></span>
      <div><h3>${esc(c.name)}</h3><p>${c.count} open projects</p></div>
    </a>`;
  FL.emptyState = (icon, title, text, cta = '') => `<div class="fl-empty"><span class="icon-box"><i class="bi ${icon}"></i></span><h3>${title}</h3><p>${text}</p>${cta}</div>`;

  /* Like / save toggle (guests are sent to log in) */
  document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-like]'); if (!b) return;
    e.preventDefault();
    if (!FL.authed) { location.href = P('login.html'); return; }
    const type = b.dataset.likeKind, id = b.dataset.likeId;
    if (!type || !id || (type === 'project' && FL.role !== 'freelancer') || (type === 'freelancer' && FL.role !== 'client')) {
      FL.toast('This item cannot be saved from the current account.');
      return;
    }
    const on = FL.toggleSaved(type, id);
    const i = b.querySelector('i');
    b.classList.toggle('is-on', on); i.className = `bi ${on ? 'bi-heart-fill' : 'bi-heart'}`;
    b.setAttribute('aria-pressed', String(on));
    b.setAttribute('aria-label', `${on ? 'Remove saved' : 'Save'} ${type}`);
    const label = b.querySelector('[data-like-text]');
    if (label) label.textContent = on ? 'Saved' : `Save ${type}`;
  });
  /* Generic tabs: [data-tabset] > [data-tab] + [data-panel] */
  document.addEventListener('click', (e) => {
    const t = e.target.closest('[data-tab]'); if (!t) return;
    const set = t.closest('[data-tabset]'); if (!set) return;
    if (t.tagName === 'A') e.preventDefault();
    set.querySelectorAll('[data-tab]').forEach(x => { const on = x === t; x.classList.toggle('is-active', on); x.setAttribute('aria-selected', String(on)); });
    set.querySelectorAll('[data-panel]').forEach(p => { p.hidden = p.dataset.panel !== t.dataset.tab; });
  });

  FL.render = (sel, html) => { const el = document.querySelector(sel); if (el) { el.innerHTML = html; FL.renderMoney(el); window.IW && IW.reveal && IW.reveal(); } };
  FL.toast = (msg) => {
    let t = document.getElementById('flToast');
    if (!t) { t = document.createElement('div'); t.id = 'flToast'; t.className = 'fl-toast'; t.setAttribute('role', 'status'); document.body.appendChild(t); }
    t.innerHTML = `<i class="bi bi-check-circle-fill"></i>${esc(msg)}`; t.classList.add('is-on');
    clearTimeout(t._h); t._h = setTimeout(() => t.classList.remove('is-on'), 2600);
  };
  /* =====================================================================
     "Continue with Google"

     Picking a Google account does not log anyone in: it hands the chosen
     name and address back to the page, which fills them into the form. The
     person then carries on with the normal form and its own submit button.

     Two ways to get that account, same ending:

     1. GOOGLE_CLIENT_ID set  → real Google sign-in. Google's own popup lists
        the Google accounts actually signed in on this computer and returns
        the real name and address of whichever one is picked.
     2. GOOGLE_CLIENT_ID empty → a mock Google-style chooser, so the page
        still demos without any Google setup. A page cannot read the accounts
        on your computer by itself (browsers forbid it), so the mock can only
        offer the addresses listed in FL.GOOGLE_ACCOUNTS.
     ===================================================================== */

  /* ---- Google OAuth client ID: set = real Google sign-in. ----
     A client ID is a public identifier, not a secret; it ships in the page.
     It is tied to the origins allowed for it in Google Cloud console →
     Google Auth platform → Clients, so a new origin (another port, a real
     domain) has to be added there under "Authorized JavaScript origins".
     While the app is in Testing, only the addresses listed under Audience →
     Test users can sign in. Empty this to go back to the mock chooser. */
  FL.GOOGLE_CLIENT_ID = '847561373084-bkr2nk3232ktpqdhbmsqssb5ld3evo3h.apps.googleusercontent.com';

  /* Addresses the MOCK chooser offers, on top of this browser's own accounts.
     Only used when there is no client ID, or when Google cannot be reached. */
  FL.GOOGLE_ACCOUNTS = [
    { name: 'Sana Memon', email: 'sana.memon@gmail.com' },
  ];

  const GOOGLE_MARK = '<svg class="fl-gmark" viewBox="0 0 18 18" aria-hidden="true" focusable="false">'
    + '<path fill="#4285F4" d="M17.64 9.2c0-.64-.06-1.25-.16-1.84H9v3.48h4.84a4.14 4.14 0 0 1-1.8 2.72v2.26h2.92A8.78 8.78 0 0 0 17.64 9.2Z"/>'
    + '<path fill="#34A853" d="M9 18c2.43 0 4.47-.8 5.96-2.18l-2.92-2.26c-.81.54-1.84.86-3.04.86a5.33 5.33 0 0 1-5-3.68H1.03v2.34A8.99 8.99 0 0 0 9 18Z"/>'
    + '<path fill="#FBBC05" d="M4 10.74a5.4 5.4 0 0 1 0-3.48V4.92H1.03a9 9 0 0 0 0 8.16L4 10.74Z"/>'
    + '<path fill="#EA4335" d="M9 3.58c1.32 0 2.51.46 3.44 1.35l2.58-2.59A8.99 8.99 0 0 0 1.03 4.92L4 7.26A5.33 5.33 0 0 1 9 3.58Z"/></svg>';

  const initials = (name) => String(name).trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase() || '?';

  FL.googleButton = (label = 'Continue with Google') =>
    `<button class="fl-oauth__btn" type="button" data-google>${GOOGLE_MARK}<span>${esc(label)}</span></button>`;

  /* Splits Google's single display name into the two fields sign-up asks for. */
  FL.splitName = (full) => {
    const parts = String(full ?? '').trim().split(/\s+/).filter(Boolean);
    return { first: parts.slice(0, -1).join(' ') || parts[0] || '', last: parts.length > 1 ? parts[parts.length - 1] : '' };
  };

  /* The mock chooser. Calls onPick({ name, email }) and closes. */
  function openGoogleSheet(onPick) {
    const googleAccounts = [
      ...FL.localAccounts.map(a => ({ name: a.name, email: a.email })),
      ...Object.values(FL.accounts).map(a => ({ name: a.name, email: a.email })),
      ...FL.GOOGLE_ACCOUNTS,
    ].filter((a, i, list) => list.findIndex(x => x.email.toLowerCase() === a.email.toLowerCase()) === i);

    const el = document.createElement('div');
    el.className = 'modal fl-gsheet';
    el.innerHTML = `
      <div class="modal__box fl-gsheet__box" role="dialog" aria-modal="true" aria-labelledby="flGTitle">
        <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-gclose aria-label="Cancel"><i class="bi bi-x-lg"></i></button>
        <div class="fl-gsheet__head">${GOOGLE_MARK}<span>Sign in with Google</span></div>

        <div data-gstep="pick">
          <h2 id="flGTitle">Choose an account</h2>
          <p class="fl-gsheet__sub">to continue to <strong>iWork4Sindh Freelancing</strong></p>
          ${googleAccounts.map((a, i) => `<button class="fl-gsheet__acct" type="button" data-gpick="${i}"><span class="fl-avatar fl-avatar--ini fl-avatar--sm">${esc(initials(a.name))}</span><span><b>${esc(a.name)}</b><small>${esc(a.email)}</small></span></button>`).join('')}
          <button class="fl-gsheet__acct" type="button" data-gother><span class="fl-avatar fl-avatar--ini fl-avatar--sm"><i class="bi bi-person-plus"></i></span><span><b>Use another account</b></span></button>
          <p class="fl-gsheet__note">Prototype only: this is a mock chooser, not Google, so it cannot list the Google accounts on your computer. Nothing is sent to Google.</p>
        </div>

        <form data-gstep="other" hidden>
          <h2>Use another account</h2>
          <p class="fl-gsheet__sub">Enter any name and address to continue.</p>
          <div class="field"><label class="label" for="flGName">Name <span class="req">*</span></label><input class="input" id="flGName" autocomplete="name" required></div>
          <div class="field mt-4"><label class="label" for="flGEmail">Email <span class="req">*</span></label><input class="input" id="flGEmail" type="email" autocomplete="email" required></div>
          <p class="help text-danger" data-gerr aria-live="polite"></p>
          <div class="form-actions mt-4" style="justify-content:space-between"><button class="btn btn-ghost" type="button" data-gback><i class="bi bi-arrow-left"></i>Back</button><button class="btn btn-primary" type="submit">Continue</button></div>
        </form>
      </div>`;

    const onKey = (e) => { if (e.key === 'Escape') close(); };
    const close = () => { el.remove(); document.body.style.overflow = ''; document.removeEventListener('keydown', onKey); };
    const step = (name) => {
      el.querySelectorAll('[data-gstep]').forEach(x => { x.hidden = x.dataset.gstep !== name; });
      const focus = el.querySelector(`[data-gstep="${name}"] input, [data-gstep="${name}"] button`);
      if (focus) focus.focus();
    };
    const take = (profile) => { close(); onPick(profile); };

    el.addEventListener('click', (e) => {
      if (e.target === el || e.target.closest('[data-gclose]')) { close(); return; }
      if (e.target.closest('[data-gother]')) { step('other'); return; }
      if (e.target.closest('[data-gback]')) { step('pick'); return; }
      const pick = e.target.closest('[data-gpick]');
      if (pick) take(googleAccounts[+pick.dataset.gpick]);
    });
    el.querySelector('[data-gstep="other"]').addEventListener('submit', (e) => {
      e.preventDefault();
      const fail = (m) => { el.querySelector('[data-gstep="other"] [data-gerr]').textContent = m; };
      const name = el.querySelector('#flGName').value.trim();
      const email = el.querySelector('#flGEmail').value.trim();
      if (!name) return fail('Please enter a name.');
      if (!/^\S+@\S+\.\S+$/.test(email)) return fail('Please enter a valid email address.');
      take({ name, email });
    });

    document.body.appendChild(el);
    document.body.style.overflow = 'hidden';
    document.addEventListener('keydown', onKey);
    step('pick');
  }

  /* Loads Google's Identity Services library once. */
  let gisLoad = null;
  const loadGis = () => gisLoad || (gisLoad = new Promise((resolve, reject) => {
    if (window.google?.accounts?.oauth2) { resolve(); return; }
    const tag = document.createElement('script');
    tag.src = 'https://accounts.google.com/gsi/client';
    tag.async = true;
    // A blocked or filtered script can fire neither event, so cap the wait and
    // fall back rather than leaving the button doing nothing.
    const giveUp = setTimeout(() => { gisLoad = null; reject(new Error('Google Identity Services timed out.')); }, 8000);
    tag.onload = () => {
      clearTimeout(giveUp);
      if (window.google?.accounts?.oauth2) resolve();
      else { gisLoad = null; reject(new Error('Google Identity Services did not load.')); }
    };
    tag.onerror = () => { clearTimeout(giveUp); gisLoad = null; reject(new Error('Google Identity Services could not be reached.')); };
    document.head.appendChild(tag);
  }));

  /* Reads the profile behind the token Google's popup returned. */
  const readGoogleProfile = async (response, onPick) => {
    if (!response?.access_token) { FL.toast('Google sign-in was cancelled'); return; }
    try {
      const result = await fetch('https://www.googleapis.com/oauth2/v3/userinfo', {
        headers: { Authorization: `Bearer ${response.access_token}` },
      });
      if (!result.ok) throw new Error(`Google replied ${result.status}`);
      const info = await result.json();
      if (!info.email) throw new Error('Google did not return an email address.');
      onPick({ name: info.name || info.email.split('@')[0], email: info.email });
    } catch (error) {
      console.error('Could not read the Google profile.', error);
      FL.toast('Could not read your Google profile');
    }
  };

  /* Access-token flow, so the button stays ours while Google's own popup lists
     the accounts signed in on this computer. */
  let gisClient = null, gisWaiting = null;
  const buildGisClient = () => google.accounts.oauth2.initTokenClient({
    client_id: FL.GOOGLE_CLIENT_ID,
    scope: 'openid email profile',
    // Always show the chooser, so a second try can pick a different account.
    prompt: 'select_account',
    callback: (response) => { const onPick = gisWaiting; gisWaiting = null; if (onPick) readGoogleProfile(response, onPick); },
  });

  /* Load Google's library up front, not on click: requestAccessToken() has to run
     in the same tick as the click or the browser's popup blocker stops the popup. */
  if (FL.GOOGLE_CLIENT_ID) {
    // Printed so the exact origin can be copied into Google Cloud console →
    // Google Auth platform → Clients → Authorized JavaScript origins. A
    // mismatch here is what "no registered origin" / invalid_client means.
    console.info('[iWork4Sindh] Google sign-in origin:', location.origin,
      '· client:', FL.GOOGLE_CLIENT_ID);
    loadGis().then(() => { gisClient = buildGisClient(); })
      .catch(error => console.error('Google Identity Services is unavailable; the prototype chooser will be used.', error));
  }

  /* onPick({ name, email }) runs once an account is chosen. Nothing is signed in
     and nothing is stored: the page decides what to do with the profile. */
  FL.googleAuth = (onPick) => {
    if (typeof onPick !== 'function') throw new TypeError('FL.googleAuth needs a callback.');
    if (!FL.GOOGLE_CLIENT_ID) { openGoogleSheet(onPick); return; }
    if (gisClient) { gisWaiting = onPick; gisClient.requestAccessToken(); return; }
    // Library not ready yet (clicked very early, or the client ID was set late):
    // load it now and try anyway. The browser may ask to allow the popup once.
    loadGis().then(() => {
      gisClient = gisClient || buildGisClient();
      gisWaiting = onPick;
      gisClient.requestAccessToken();
    }).catch(error => {
      // Say so rather than quietly showing the mock: with a client ID set, a
      // silent fallback looks like the real sign-in simply not working.
      console.error('Real Google sign-in is unavailable; using the prototype chooser.', error);
      FL.toast('Google sign-in is unavailable — showing the prototype chooser');
      openGoogleSheet(onPick);
    });
  };

  /* Static markup helpers run once the page's own script has rendered */
  window.addEventListener('load', () => { FL.renderMoney(); FL.wireLocation(); });
})();
