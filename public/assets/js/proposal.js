/* Submit a proposal. Data comes from window.PROPOSAL (resources/views/proposals/create.blade.php). */
(function () {
  const P = window.PROPOSAL;
  const $ = (s) => document.querySelector(s);
  const form = $('#proposalForm'), error = $('#propError'), suffix = P.hourly ? '/hr' : '';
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
  $('#cover').addEventListener('input', () => { $('#cc').textContent = $('#cover').value.length; });
  form.addEventListener('input', () => { dirty = true; error.textContent = ''; });
  const attachments = FL.fileBox($('[data-file-box]', form), () => { dirty = true; });
  calc();

  /* The same rules as ProposalRequest, so mistakes show before sending */
  const problem = () => {
    if (!(Number($('#bid').value) > 0)) return 'Please enter your bid.';
    if (!$('#dur').value) return 'Please choose how long the work will take.';
    if (!$('#start').value) return 'Please choose when you can start.';
    if ($('#cover').value.trim().length < 50) return 'Please write at least 50 characters in your cover letter.';
    if ($('#answer') && !$('#answer').value.trim()) return 'Please answer the client’s question.';
    return '';
  };

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const message = problem();
    if (message) { error.textContent = message; FL.toast(message, 'error'); return; }
    const button = $('#propSubmit'), data = new FormData(form);
    attachments.append(data);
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
