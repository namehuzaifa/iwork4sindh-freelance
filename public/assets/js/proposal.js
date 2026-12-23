/* Submit a proposal, or change its terms. Data comes from window.PROPOSAL (resources/views/proposals/create.blade.php). */
(function () {
  const P = window.PROPOSAL;
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];
  const form = $('#proposalForm'), error = $('#propError'), suffix = P.hourly ? '/hr' : '';
  const cents = (value) => Math.round((Number(value) || 0) * 100);
  let dirty = false, finished = false;

  /* What the client sees: the bid, and about how much that is in the project's currency */
  const calc = () => {
    const amount = Number($('#bid').value), currency = $('#bidCur').value;
    const bid = amount > 0 ? FL.money(amount, currency) + suffix : '—';
    $('#cBid').textContent = bid;
    $('#cSee').textContent = amount > 0 && currency !== P.currency
      ? `${bid} (about ${FL.money(Math.round(amount * P.pkr[currency] / P.pkr[P.currency]), P.currency)}${suffix})` : bid;
  };
  $('#bid').addEventListener('input', calc);
  $('#bidCur').addEventListener('change', calc);
  calc();

  /* Fixed price, "By milestone": the bid is shared equally until the freelancer types an amount; from then on the last
     milestone takes what is left, so the total stays right while typing the bid */
  const list = $('#msList');
  const byMilestone = () => !P.hourly && $('input[name=payment]:checked')?.value === 'milestones';
  const milestones = (P.milestones.length ? P.milestones : [{ title: '', amount: 0, due_on: '' }, { title: '', amount: 0, due_on: '' }])
    .map(m => ({ title: m.title, amount: Number(m.amount) || 0, due_on: m.due_on || '' }));
  let ownAmounts = P.milestones.length > 0;
  const share = () => {
    const total = cents($('#bid').value), base = Math.floor(total / milestones.length);
    milestones.forEach((m, i) => { m.amount = (i === milestones.length - 1 ? total - base * (milestones.length - 1) : base) / 100; });
  };
  const capture = () => $$('.ms-row', list).forEach((row, i) => {
    milestones[i].title = $('.ms-title', row).value;
    milestones[i].amount = Number($('.ms-amt', row).value) || 0;
    milestones[i].due_on = $('.ms-due', row).value;
  });
  const total = () => {
    const sum = $$('.ms-amt', list).reduce((s, input) => s + cents(input.value), 0), want = cents($('#bid').value), currency = $('#bidCur').value;
    $('#msTotal').innerHTML = `Milestones total: <b>${FL.esc(FL.money(sum / 100, currency))}</b>${sum !== want ? ` <span class="text-danger">(your bid: ${FL.esc(FL.money(want / 100, currency))})</span>` : ''}`;
  };
  const draw = () => {
    const currency = $('#bidCur').value, start = $('#start').value;
    list.innerHTML = milestones.map((m, i) => `
      <div class="form-grid ms-row">
        <div class="field"><label class="label" for="msT${i}">Milestone ${i + 1}</label><input class="input ms-title" id="msT${i}" maxlength="120" placeholder="${i === 0 ? 'e.g. Design and first draft' : 'e.g. Final version and handover'}" value="${FL.esc(m.title)}"></div>
        <div class="field"><label class="label" for="msA${i}">Amount (${currency}) &amp; due date <span class="help">(date is optional)</span></label>
          <div class="row"><input class="input ms-amt" id="msA${i}" type="number" min="0.01" step="any" inputmode="decimal" value="${m.amount || ''}" style="max-width:140px"><input class="input ms-due" type="date" min="${FL.esc(start)}" value="${FL.esc(m.due_on)}" aria-label="Due date of milestone ${i + 1} (optional)">
          ${milestones.length > 1 ? `<button class="btn btn-ghost btn-icon btn-sm" type="button" data-rm="${i}" aria-label="Remove milestone ${i + 1}"><i class="bi bi-trash3"></i></button>` : ''}</div></div>
      </div>`).join('');
    $('#addMs').disabled = milestones.length >= P.maxMilestones;
    total();
  };
  if (list) {
    // A bid that already has milestones keeps their amounts when they still add up
    if (milestones.reduce((s, m) => s + cents(m.amount), 0) !== cents($('#bid').value)) share();
    draw();
    $$('input[name=payment]').forEach(radio => radio.addEventListener('change', () => {
      $('#msBox').hidden = !byMilestone();
      if (byMilestone()) { capture(); draw(); $('.ms-title', list).focus(); }
    }));
    $('#bidCur').addEventListener('change', () => { capture(); draw(); });
    $('#start').addEventListener('change', () => { capture(); draw(); });
    $('#bid').addEventListener('input', () => {
      capture();
      if (ownAmounts) {
        const others = milestones.slice(0, -1).reduce((s, m) => s + cents(m.amount), 0);
        milestones[milestones.length - 1].amount = Math.max(0, cents($('#bid').value) - others) / 100;
      } else share();
      draw();
    });
    list.addEventListener('input', (e) => { if (e.target.classList.contains('ms-amt')) { ownAmounts = true; total(); } });
    $('#addMs').addEventListener('click', () => {
      capture();
      const last = milestones[milestones.length - 1], half = Math.floor(cents(last.amount) / 2);
      milestones.push({ title: '', amount: (cents(last.amount) - half) / 100, due_on: '' });
      if (ownAmounts) last.amount = half / 100; else share();
      draw();
      $('.ms-row:last-child .ms-title', list).focus();
    });
    list.addEventListener('click', (e) => {
      const button = e.target.closest('[data-rm]');
      if (!button) return;
      capture();
      const [removed] = milestones.splice(Number(button.dataset.rm), 1);
      milestones[milestones.length - 1].amount = (cents(milestones[milestones.length - 1].amount) + cents(removed.amount)) / 100;
      draw();
    });
  }

  form.addEventListener('input', () => { dirty = true; error.textContent = ''; });
  const fileBox = $('[data-file-box]', form);
  const attachments = fileBox ? FL.fileBox(fileBox, () => { dirty = true; }) : null;

  /* The same rules as ProposalRequest, so mistakes show before sending */
  const problem = () => {
    if (!(Number($('#bid').value) > 0)) return 'Please enter your bid.';
    if (byMilestone()) {
      capture();
      if (milestones.some(m => m.title.trim().length < 3 || !(m.amount > 0))) return 'Every milestone needs a title (at least 3 characters) and an amount greater than zero.';
      if (milestones.reduce((s, m) => s + cents(m.amount), 0) !== cents($('#bid').value)) return 'The milestones must add up to your bid.';
      if (milestones.some(m => m.due_on && m.due_on < $('#start').value)) return 'A milestone cannot be due before your start date.';
    }
    if (!$('#dur').value) return 'Please choose how long the work will take.';
    if (!$('#start').value) return 'Please choose when you can start.';
    if ($('#cover') && FL.text($('#cover')).length < 50) return 'Please write at least 50 characters in your cover letter.';
    if ($('#answer') && !FL.text($('#answer'))) return 'Please answer the client’s question.';
    return '';
  };

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const message = problem();
    if (message) { error.textContent = message; FL.toast(message, 'error'); return; }
    const button = $('#propSubmit'), data = new FormData(form);
    if (byMilestone()) milestones.forEach((m, i) => {
      data.append(`milestones[${i}][title]`, m.title.trim());
      data.append(`milestones[${i}][amount]`, m.amount);
      data.append(`milestones[${i}][due_on]`, m.due_on);
    });
    if (attachments) attachments.append(data);
    button.disabled = true;
    try {
      const answer = await FL.request(form.dataset.method || 'POST', form.action, data);
      finished = true;
      location.href = answer.redirect;
    } catch (err) {
      button.disabled = false;
      error.textContent = err.message;
      FL.toast(err.message, 'error');
    }
  });
  window.addEventListener('beforeunload', (e) => { if (dirty && !finished) e.preventDefault(); });
})();
