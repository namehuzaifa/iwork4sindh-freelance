/* ==========================================================================
   Reusable UI components. Each function = one Blade component later:
   <x-job-card>, <x-job-row>, <x-company-card>, <x-category-card>
   ========================================================================== */
window.IW = window.IW || {};

IW.esc = (s) => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

IW.jobBadges = (j) =>
  `<span class="badge ${j.type === 'Govt Job' ? 'badge-green' : ''}">${IW.esc(j.type)}</span>` +
  (j.internship ? `<span class="badge badge-warning">Internship</span>` : '');

/* Grid card — used on Home + grid view */
/* Helpers for job cards */
IW.daysLeft = (d) => { const t = Date.parse(d); return isNaN(t) ? null : Math.ceil((t - Date.now()) / 864e5); };
IW.isNew = (j) => /minute|hour/.test(j.posted || '');

/* Grid card — Home, grid view, related jobs */
IW.jobCard = (j) => {
  const url = `job-detail.html?job=${encodeURIComponent(j.slug)}`;
  const left = IW.daysLeft(j.deadline);
  const urgent = left !== null && left <= 14;
  const paid = /\d/.test(j.salary);
  return `
  <article class="jcard ${j.type === 'Govt Job' ? 'jcard--govt' : ''} reveal">
    <div class="jcard__head">
      <div class="jcard__logo"><img src="${j.company.logo}" alt="" loading="lazy"></div>
      <div class="jcard__co">
        <span class="jcard__coname">${IW.esc(j.company.name)}</span>
        <span class="jcard__posted"><i class="bi bi-clock"></i>${IW.esc(j.posted || '')}</span>
      </div>
      ${IW.isNew(j) ? '<span class="jcard__new">New</span>' : ''}
      <button class="jcard__save" type="button" aria-label="Save job" data-save><i class="bi bi-bookmark"></i></button>
    </div>
    <h3 class="jcard__title"><a href="${url}">${IW.esc(j.title)}</a></h3>
    <div class="jcard__tags">${IW.jobBadges(j)}<span class="badge badge-gray">${IW.esc(j.category || '')}</span></div>
    <dl class="jcard__info">
      <div><dt><i class="bi bi-cash-stack"></i>Salary</dt><dd class="${paid ? 'is-paid' : ''}">${IW.esc(j.salary)}</dd></div>
      <div><dt><i class="bi bi-geo-alt"></i>Location</dt><dd>${IW.esc(j.location.split(',')[0])}</dd></div>
    </dl>
    <div class="jcard__foot">
      <span class="jcard__deadline ${urgent ? 'is-urgent' : ''}"><i class="bi bi-hourglass-split"></i>${left !== null && left >= 0 ? `Closes in ${left} day${left === 1 ? '' : 's'}` : `Deadline ${IW.esc(j.deadline)}`}</span>
      <span class="jcard__apply">Apply Now <i class="bi bi-arrow-right"></i></span>
    </div>
  </article>`;
};

/* List row — used on Find Job list view + related jobs */
IW.jobRow = (j) => `
  <div class="card card-hover job-row reveal">
    <div class="avatar"><img src="${j.company.logo}" alt="" loading="lazy"></div>
    <a class="job-row__body" href="job-detail.html?job=${encodeURIComponent(j.slug)}">
      <div class="job-row__title"><h3 class="job-card__title">${IW.esc(j.title)}</h3>${IW.jobBadges(j)}</div>
      <div class="job-card__meta">
        <span><i class="bi bi-building"></i>${IW.esc(j.company.name)}</span>
        <span><i class="bi bi-geo-alt"></i>${IW.esc(j.location)}</span>
        <span><i class="bi bi-cash-stack"></i>${IW.esc(j.salary)}</span>
        <span><i class="bi bi-calendar-event"></i>Deadline ${IW.esc(j.deadline)}</span>
      </div>
    </a>
    <div class="job-row__actions">
      <button class="btn btn-outline btn-sm btn-icon" type="button" aria-label="Save job" data-save><i class="bi bi-bookmark"></i></button>
      <a class="btn btn-soft btn-sm" href="job-detail.html?job=${encodeURIComponent(j.slug)}">Apply Now <i class="bi bi-arrow-right"></i></a>
    </div>
  </div>`;

IW.categoryCard = (c) => `
  <a class="card card-hover cat-card reveal" href="jobs.html?category=${encodeURIComponent(c.slug)}">
    <span class="icon-box"><i class="bi ${c.icon}"></i></span>
    <div><h3>${IW.esc(c.name)}</h3><p>${c.open} Open Positions</p></div>
  </a>`;

IW.companyCard = (c) => `
  <a class="card card-hover company-card reveal" href="company.html?company=${encodeURIComponent(c.slug)}">
    <div class="company-card__head">
      <div class="avatar"><img src="${c.logo}" alt="" loading="lazy"></div>
      <div>
        <h3>${IW.esc(c.name)}</h3>
        <span class="company-card__loc"><i class="bi bi-briefcase"></i>${IW.esc(c.industry)}</span>
      </div>
    </div>
    <div class="company-card__foot">
      <span><strong>${c.open}</strong> Open Position${c.open === 1 ? '' : 's'}</span>
      <span class="link-arrow">View <i class="bi bi-arrow-right"></i></span>
    </div>
  </a>`;

/* Bookmark toggle (shared behaviour) */
document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-save]');
  if (!b) return;
  e.preventDefault(); e.stopPropagation();
  const i = b.querySelector('i');
  const on = i.classList.toggle('bi-bookmark-fill');
  i.classList.toggle('bi-bookmark', !on);
  b.setAttribute('aria-pressed', String(on));
  b.classList.toggle('is-saved', on);
});

IW.render = (sel, html) => { const el = document.querySelector(sel); if (el) { el.innerHTML = html; IW.reveal && IW.reveal(); } };

/* ---- Extended components ---- */
IW.initials = (name) => name.replace(/\*/g, '').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase() || '?';
IW.logoOrInitials = (c, cls = 'avatar') => c.logo
  ? `<div class="${cls}"><img src="${c.logo}" alt="" loading="lazy"></div>`
  : `<div class="${cls}"><span class="initials">${IW.initials(c.name)}</span></div>`;

/* Override company card so companies without a logo show initials */
IW.companyCard = (c) => `
  <a class="card card-hover company-card reveal" href="company.html?company=${encodeURIComponent(c.slug)}">
    <div class="company-card__head">
      ${c.logo ? `<div class="avatar"><img src="${c.logo}" alt="" loading="lazy"></div>` : `<span class="initials">${IW.initials(c.name)}</span>`}
      <div>
        <h3>${IW.esc(c.name)}</h3>
        <span class="company-card__loc"><i class="bi bi-briefcase"></i>${IW.esc(c.industry)}</span>
      </div>
    </div>
    <div class="company-card__foot">
      <span><strong>${c.open}</strong> Open Position${c.open === 1 ? '' : 's'}</span>
      <span class="link-arrow">View Profile <i class="bi bi-arrow-right"></i></span>
    </div>
  </a>`;

/* Masked names ("Z*** A** B*****") are shown as tidy initials: "Z. A. B." */
IW.maskName = (n) => n.split(/\s+/).filter(Boolean).map(w => w[0].toUpperCase() + '.').join(' ');

/* Person card — Candidates + Skilled Labour (one design for both) */
IW.personCard = (p, kind = 'candidate') => {
  const url = `candidate.html?id=${p.id}${kind === 'worker' ? '&type=worker' : ''}`;
  const skills = p.skills || [];
  return `
  <article class="pcard ${kind === 'worker' ? 'pcard--worker' : ''} reveal">
    <div class="pcard__cover"></div>
    <button class="jcard__save pcard__save" type="button" aria-label="Save ${kind}" data-save><i class="bi bi-bookmark"></i></button>
    <div class="pcard__avatar">${IW.initials(p.name)}<span class="pcard__online" title="Available"></span></div>
    <h3 class="pcard__name"><a href="${url}">${IW.maskName(p.name)}</a><i class="bi bi-patch-check-fill" title="Verified profile"></i></h3>
    <p class="pcard__role">${IW.esc(p.profession)}</p>
    <span class="pcard__private"><i class="bi bi-shield-lock"></i>Name hidden for privacy</span>
    <dl class="jcard__info pcard__info">
      <div><dt><i class="bi bi-bar-chart"></i>Experience</dt><dd>${IW.esc(p.exp)}</dd></div>
      <div><dt><i class="bi bi-geo-alt"></i>District</dt><dd>${IW.esc(p.district)}</dd></div>
    </dl>
    ${skills.length ? `<div class="pcard__skills">${skills.map(x => `<span class="badge">${IW.esc(x)}</span>`).join('')}</div>` : ''}
    <div class="pcard__foot">
      ${kind === 'worker'
        ? `<span class="btn btn-outline btn-sm">View Profile</span><a class="btn btn-primary btn-sm pcard__cta" href="login.html"><i class="bi bi-telephone"></i>Hire</a>`
        : `<span class="btn btn-outline btn-sm">View Resume</span><span class="btn btn-soft btn-sm pcard__go">View Profile <i class="bi bi-arrow-right"></i></span>`}
    </div>
  </article>`;
};
IW.candidateCard = (p) => IW.personCard(p, 'candidate');
IW.workerCard = (p) => IW.personCard(p, 'worker');

IW.courseCard = (c) => `
  <a class="card card-hover course-card reveal" href="#" data-modal-open="enrollModal">
    <div class="course-card__img">${c.img ? `<img src="${c.img}" alt="" loading="lazy">` : `<div class="course-card__ph"><i class="bi bi-mortarboard"></i></div>`}</div>
    <div class="course-card__body">
      <div class="course-card__provider"><span>${IW.esc(c.provider)}</span><span class="course-card__price"><s>Rs 5,000</s><span class="text-green">Free</span></span></div>
      <h3>${IW.esc(c.title)}</h3>
      <p>${IW.esc(c.excerpt)}</p>
      <div class="course-card__foot"><span class="badge badge-gray">${IW.esc(c.category)}</span><span class="link-arrow">Enroll Now <i class="bi bi-arrow-right"></i></span></div>
    </div>
  </a>`;

IW.sessionCard = (s) => `
  <div class="card card-hover session-card reveal">
    <div class="person-card__head">
      <span class="initials">${IW.initials(s.counselor)}</span>
      <div>
        <h3 class="company-name">${IW.esc(s.title)}</h3>
        <div class="person-card__role">with ${IW.esc(s.counselor)}</div>
      </div>
      <span class="badge badge-green session-price">${IW.esc(s.price)}</span>
    </div>
    <span class="badge">${IW.esc(s.category)}</span>
    <p>${IW.esc(s.desc)}</p>
    <div class="session-card__info">
      <span><i class="bi bi-camera-video"></i>${IW.esc(s.mode)}</span>
      <span><i class="bi bi-clock"></i>${IW.esc(s.duration)}</span>
      <span><i class="bi bi-calendar-week"></i>${IW.esc(s.days)}</span>
      <span><i class="bi bi-patch-check"></i>Verified counselor</span>
    </div>
    <button class="btn btn-primary btn-block" type="button" data-modal-open="bookModal" data-session="${IW.esc(s.title)}">View &amp; Book <i class="bi bi-arrow-right"></i></button>
  </div>`;

IW.syncPhoneCode = (select, countryCode) => {
  const country = IW.phoneCountries.find(item => item.code === countryCode || item.name === countryCode);
  const option = country && [...select.options].find(item => item.dataset.countryCode === country.code);
  if (option) option.selected = true;
};
IW.wirePhoneCodes = (root = document) => {
  root.querySelectorAll('select[data-phone-code]:not([data-phone-wired])').forEach(select => {
    select.innerHTML = IW.phoneCountries.map(country => {
      const flag = [...country.code].map(letter => String.fromCodePoint(letter.charCodeAt(0) + 127397)).join('');
      return `<option value="${country.dial}" data-country-code="${country.code}" title="${IW.esc(country.name)}">${flag} ${country.dial}</option>`;
    }).join('');
    select.dataset.phoneWired = '1';
    const countrySelect = select.dataset.phoneCountry
      ? document.getElementById(select.dataset.phoneCountry)
      : null;
    if (countrySelect) {
      const sync = () => IW.syncPhoneCode(select, countrySelect.value);
      countrySelect.addEventListener('change', sync);
      sync();
    } else {
      IW.syncPhoneCode(select, select.dataset.defaultCountry || 'PK');
    }
  });
};
IW.wirePhoneCodes();

/* ==========================================================================
   Page banners — one component for all 7 section pages (same size/layout).
   Usage: <div data-banner="jobs"></div>
   ========================================================================== */
IW.banners = {
  jobs: {
    tag: ['bi-search', 'Find Job'], title: 'Opportunities <span>Across Sindh</span>',
    sub: 'From cities to small towns — jobs for everyone. Build your future with the right opportunity.',
    stats: [['976', 'Live jobs'], ['Govt & Pvt', 'Sectors'], ['Free', 'To apply']],
    photo: ['find-job.jpg', '100%'],
    visual: () => `
      <div class="pbc pb-float" style="bottom:30px;left:-30px;width:230px">
        <div class="pbc--row"><div class="avatar"><img src="assets/images/companies/pvt-job.svg" alt=""></div><div><strong>HR Intern (3 Months)</strong><small>Pvt Job Pakistan</small></div></div>
        <div class="pbc--row" style="margin-top:10px;gap:6px"><span class="badge">Pvt Job</span><span class="badge badge-warning">Internship</span></div>
      </div>`,
  },
  candidates: {
    tag: ['bi-people', 'Find Candidates'], title: 'Discover Better <span>Career Opportunities</span>',
    sub: 'Connect with top employers and take the next step in your professional journey with iWork4Sindh.',
    stats: [['96,613+', 'Candidates'], ['80+', 'Professions'], ['All Sindh', 'Districts']],
    photo: ['candidates.jpg', '100%'],
    visual: () => `
      <div class="pbc pb-float" style="top:30px;left:0;width:210px">
        <div class="pbc--row"><span class="icon-box"><i class="bi bi-person-vcard"></i></span><div><strong>Software Developer</strong><small>Karachi · 2 Years</small></div></div>
        <div style="margin-top:8px"><span class="status-dot">I am available</span></div>
      </div>`,
  },
  companies: {
    tag: ['bi-buildings', 'Companies'], title: 'Empowering Careers <span>Across Sindh</span>',
    sub: 'Unlock endless job opportunities with iWork4Sindh — join a growing network of trusted employers.',
    stats: [['385+', 'Companies'], ['976', 'Open jobs'], ['100%', 'Free hiring']],
    photo: ['companies.jpg', '100%'],
    visual: () => `
      <div class="pb-tiles pb-float" style="position:absolute;top:30px;left:0;grid-template-columns:repeat(3,52px);gap:8px">
        ${['daraz.png', 'careem.png', 'gsk.jpg'].map(l => `<div class="pb-tile pb-tile--sm"><img src="assets/images/companies/${l}" alt=""></div>`).join('')}
      </div>`,
  },
  skilled: {
    tag: ['bi-tools', 'Skilled Labour'], new: true, title: '5,000+ Skilled Labour <span>From All Over Sindh</span>',
    sub: 'Explore and hire skilled workers across Sindh easily — electricians, plumbers, drivers and more.',
    stats: [['5,000+', 'Workers'], ['75+', 'Trades'], ['No fee', 'To hire']],
    photo: ['jobs-banner.jpg', '88%'],
    visual: () => `
      <div class="pb-tiles pb-float" style="position:absolute;top:22px;left:0;grid-template-columns:repeat(3,auto);gap:8px">
        ${[['bi-lightning-charge', 'Electrician'], ['bi-wrench-adjustable', 'Plumber'], ['bi-hammer', 'Carpenter']]
          .map(([i, l]) => `<div class="pb-tile pb-tile--label"><i class="bi ${i}"></i>${l}</div>`).join('')}
      </div>`,
  },
  resume: {
    tag: ['bi-stars', 'AI Resume Maker'], new: true, title: 'Create Your Resume <span>with AI</span>',
    sub: '50+ international formats & styles — create professional resumes instantly, for free.',
    stats: [['50+', 'Formats'], ['ATS', 'Optimized'], ['PDF · DOCX', 'Export']],
    photo: ['resume.jpg', '92%'],
    visual: () => `
      <div class="pbc pbc--row pb-float" style="top:40px;left:0"><div class="pb-ring"><span>92%</span></div><div><strong>ATS score</strong><small>Ready to apply</small></div></div>`,
  },
  courses: {
    tag: ['bi-mortarboard', 'Learn & Earn'], new: true, title: '2,000+ Free Online Courses, <span>Available Now</span>',
    sub: 'Explore free courses from around the world and earn certificates that open up new opportunities.',
    stats: [['2,000+', 'Free courses'], ['30+', 'Categories'], ['100%', 'Free certificates']],
    photo: ['about-2.jpg', '40%'],
    visual: () => `
      <div class="pbc pbc--row pb-float" style="top:30px;left:0"><span class="pb-play pb-play--sm"><i class="bi bi-play-fill"></i></span><div><strong>Teaching Skills</strong><small>Alison · Free course</small></div></div>`,
  },
  counseling: {
    tag: ['bi-chat-square-heart', 'Expert Connect'], new: true, title: 'Career Counseling with <span>Industry Experts</span>',
    sub: 'Book a free one-on-one Zoom session with verified professionals — get guided, on your terms.',
    stats: [['Free', 'Sessions'], ['30 min', 'One-on-one'], ['Zoom', 'From anywhere']],
    photo: ['counseling-banner.jpg', '100%'],
    visual: () => `
      <div class="pbc pb-float" style="top:28px;left:0;width:196px">
        <strong>Book a session</strong><small>Career Counseling · 30 min</small>
        <div class="pb-slots" style="margin-top:8px"><span>10:00</span><span class="on">11:00</span><span>3:00</span></div>
      </div>`,
  },
};

IW.pageBanner = (key) => {
  const b = IW.banners[key]; if (!b) return '';
  return `
    <div class="pb__text">
      <span class="pb__tag"><i class="bi ${b.tag[0]}"></i>${b.tag[1]}${b.new ? '<em>New</em>' : ''}</span>
      <h1>${b.title}</h1>
      <p class="pb__sub">${b.sub}</p>
      <div class="pb__stats">${b.stats.map(([n, l]) => `<div><strong>${n}</strong><span>${l}</span></div>`).join('')}</div>
    </div>
    ${b.photo ? `<div class="pb__photo" aria-hidden="true"><img src="assets/images/banners/${b.photo[0]}" alt="" style="object-position:${b.photo[1]} 50%"></div>` : ''}
    <div class="pb__visual" aria-hidden="true">${b.visual()}</div>`;
};
document.querySelectorAll('[data-banner]').forEach(el => { el.classList.add('pb'); el.innerHTML = IW.pageBanner(el.dataset.banner); });
