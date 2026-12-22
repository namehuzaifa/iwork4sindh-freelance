/* Send an offer: terms and milestones. Data comes from window.OFFER (resources/views/offers/create.blade.php). */
(function () {
  const O = window.OFFER;
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];
  const form = $('#offerForm'), error = $('#offerError'), list = $('#msList');
  const cents = (value) => Math.round((Number(value) || 0) * 100);
  const isHourly = () => $('#oType').value === 'hourly';
  let dirty = false, finished = false;

  /* Milestones: the last one takes what is left, so the total stays right while typing */
  const milestones = O.milestones.map(m => ({ ...m }));
  const share = () => {
    const total = cents($('#oAmt').value), base = Math.floor(total / milestones.length);
    milestones.forEach((m, i) => { m.amount = (i === milestones.length - 1 ? total - base * (milestones.length - 1) : base) / 100; });
  };
  const capture = () => $$('.ms-row', list).forEach((row, i) => {
    milestones[i].title = $('.ms-title', row).value;
    milestones[i].amount = Number($('.ms-amt', row).value) || 0;
    milestones[i].due_on = $('.ms-due', row).value;
  });
  const total = () => {
    const sum = $$('.ms-amt', list).reduce((s, input) => s + cents(input.value), 0), want = cents($('#oAmt').value), currency = $('#oCur').value;
    $('#msTotal').innerHTML = `Milestones total: <b>${FL.esc(FL.money(sum / 100, currency))}</b>${sum !== want ? ` <span class="text-danger">(contract: ${FL.esc(FL.money(want / 100, currency))})</span>` : ''}`;
  };
  const draw = () => {
    const currency = $('#oCur').value, start = $('#oStart').value;
    list.innerHTML = milestones.map((m, i) => `
      <div class="form-grid ms-row">
        <div class="field"><label class="label" for="msT${i}">Milestone ${i + 1}</label><input class="input ms-title" id="msT${i}" maxlength="120" value="${FL.esc(m.title)}"></div>
        <div class="field"><label class="label" for="msA${i}">Amount (${currency}) &amp; due date</label>
          <div class="row"><input class="input ms-amt" id="msA${i}" type="number" min="0.01" step="any" value="${m.amount || ''}" style="max-width:140px"><input class="input ms-due" type="date" min="${FL.esc(start)}" value="${FL.esc(m.due_on)}" aria-label="Due date of milestone ${i + 1}">
          ${milestones.length > 1 ? `<button class="btn btn-ghost btn-icon btn-sm" type="button" data-rm="${i}" aria-label="Remove milestone ${i + 1}"><i class="bi bi-trash3"></i></button>` : ''}</div></div>
      </div>`).join('');
    $('#addMs').disabled = milestones.length >= O.maxMilestones;
    total();
  };
  // A changed offer keeps its milestone amounts when they still add up
  if (!(O.keepAmounts && milestones.reduce((s, m) => s + cents(m.amount), 0) === cents($('#oAmt').value))) share();
  draw();

  $('#oType').addEventListener('change', () => {
    const hourly = isHourly();
    $('#weeklyField').hidden = !hourly;
    $('#msCard').hidden = hourly;
    $('[data-amount-label]').textContent = hourly ? 'Hourly rate' : 'Total amount';
  });
  $('#oCur').addEventListener('change', () => { capture(); draw(); });
  $('#oStart').addEventListener('change', () => { capture(); draw(); $('#oEnd').min = $('#oStart').value; });
  $('#oAmt').addEventListener('input', () => {
    capture();
    const others = milestones.slice(0, -1).reduce((s, m) => s + cents(m.amount), 0);
    milestones[milestones.length - 1].amount = Math.max(0, cents($('#oAmt').value) - others) / 100;
    draw();
  });
  list.addEventListener('input', (e) => { if (e.target.classList.contains('ms-amt')) total(); });
  $('#addMs').addEventListener('click', () => {
    capture();
    const last = milestones[milestones.length - 1], half = Math.floor(cents(last.amount) / 2);
    milestones.push({ title: '', amount: (cents(last.amount) - half) / 100, due_on: '' });
    last.amount = half / 100;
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
  form.addEventListener('input', () => { dirty = true; error.textContent = ''; });

  /* The same rules as OfferRequest, so mistakes show before sending */
  const problem = () => {
    if (!(Number($('#oAmt').value) > 0) || !$('#oStart').value) return 'Please add the amount and start date.';
    if ($('#oTitle').value.trim().length < 5 || FL.text($('#oScope')).length < 20) return 'Please add a contract title and a scope of at least 20 characters.';
    if ($('#oEnd').value && $('#oEnd').value < $('#oStart').value) return 'The end date must be on or after the start date.';
    if (isHourly() && !(Number($('#oWeek').value) >= 1 && Number($('#oWeek').value) <= 80)) return 'Please enter a weekly limit between 1 and 80 hours.';
    if (!isHourly()) {
      capture();
      if (milestones.some(m => m.title.trim().length < 3 || !(m.amount > 0))) return 'Every milestone needs a title (at least 3 characters) and an amount greater than zero.';
      if (milestones.reduce((s, m) => s + cents(m.amount), 0) !== cents($('#oAmt').value)) return 'The milestones must add up to the offer amount.';
    }
    if (!$('#agree').checked) return 'Please accept the Terms.';
    return '';
  };

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const message = problem();
    if (message) { error.textContent = message; FL.toast(message, 'error'); return; }
    const data = new FormData(form);
    if (!isHourly()) milestones.forEach((m, i) => {
      data.append(`milestones[${i}][title]`, m.title.trim());
      data.append(`milestones[${i}][amount]`, m.amount);
      data.append(`milestones[${i}][due_on]`, m.due_on);
    });
    const button = $('#offerSubmit');
    button.disabled = true;
    try {
      const answer = await FL.request('POST', form.action, data);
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
