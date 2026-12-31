/* Identity verification: fields for a CNIC or a passport, smaller pictures, and the selfie from the camera. */
(function () {
  const form = document.getElementById('identityForm');
  if (!form) return;
  const $ = (s, root = form) => root.querySelector(s);
  const $$ = (s, root = form) => [...root.querySelectorAll(s)];
  const setFile = (input, file) => { const list = new DataTransfer(); list.items.add(file); input.files = list.files; };
  const paint = (img, file) => { if (img.src) URL.revokeObjectURL(img.src); img.src = URL.createObjectURL(file); img.hidden = false; };

  /* ---------- CNIC or passport ---------- */
  const number = $('[name=number]'), expires = $('[name=expires_on]'), lifetime = $('[name=lifetime]');
  const kind = () => $('[name=document]:checked').value;
  const dashes = () => {
    if (kind() !== 'cnic') return;
    const d = number.value.replace(/\D/g, '').slice(0, 13);
    number.value = [d.slice(0, 5), d.slice(5, 12), d.slice(12)].filter(Boolean).join('-');
  };
  const expiry = () => { expires.disabled = kind() === 'cnic' && lifetime.checked; if (expires.disabled) FL.clearError(expires); };
  const show = () => {
    $$('[data-for]').forEach(part => {
      part.hidden = part.dataset.for !== kind();
      $$('input, select', part).forEach(input => { input.disabled = part.hidden; });
    });
    number.placeholder = kind() === 'cnic' ? '42101-1234567-1' : 'AB1234567';
    number.inputMode = kind() === 'cnic' ? 'numeric' : 'text';
    expiry();
  };
  $$('[name=document]').forEach(radio => radio.addEventListener('change', () => { number.value = ''; show(); }));
  number.addEventListener('input', () => { if (number.selectionStart === number.value.length) dashes(); }); // not while correcting the middle
  number.addEventListener('blur', dashes);
  lifetime.addEventListener('change', expiry);
  show();
  dashes();

  /* ---------- Pictures of the document ---------- */
  $$('[data-picture]').forEach(input => {
    const box = input.closest('.kyc-up');
    let chosen = null;
    input.addEventListener('change', async () => {
      if (!input.files[0]) { if (chosen) setFile(input, chosen); return; } // "Cancel" in the file window keeps the picture
      try {
        chosen = await FL.shrinkImage(input.files[0], 2200, { screenshot: true });
        setFile(input, chosen);
        paint($('img', box), chosen);
        box.classList.add('is-done');
        $('.kyc-up__change', box).hidden = false;
      } catch (error) {
        input.value = '';
        chosen = null;
        $('img', box).hidden = $('.kyc-up__change', box).hidden = true;
        box.classList.remove('is-done');
        FL.setError(input, error.message);
      }
    });
  });

  /* ---------- Selfie ---------- */
  const root = $('#selfie'), video = $('video', root), photo = $('img', root), input = $('[name=selfie]', root), frame = $('.kyc-selfie__frame', root);
  const open = $('[data-selfie-open]', root), take = $('[data-selfie-take]', root), again = $('[data-selfie-again]', root);
  const empty = $('[data-selfie-empty]', root), count = $('[data-selfie-count]', root), note = $('[data-selfie-note]', root);
  let stream = null, timer = null;
  const stop = () => {
    clearInterval(timer);
    stream?.getTracks().forEach(track => track.stop());
    stream = null;
    video.srcObject = null;
    video.hidden = count.hidden = take.hidden = true;
    take.disabled = false;
  };
  const start = async () => {
    if (!navigator.mediaDevices?.getUserMedia) { note.textContent = 'This browser cannot open the camera. Please open this page in Chrome or Safari.'; return; }
    open.disabled = again.disabled = true;
    try {
      stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: 'user', width: { ideal: 1920 }, height: { ideal: 1440 } } });
      video.srcObject = stream;
      await video.play();
      frame.style.aspectRatio = `${video.videoWidth} / ${video.videoHeight}`;
      FL.clearError(input);
      empty.hidden = photo.hidden = open.hidden = again.hidden = true;
      video.hidden = take.hidden = false;
      note.textContent = 'You have 3 seconds after pressing the button.';
      take.focus();
    } catch (error) {
      stop();
      open.hidden = !!input.files[0];
      again.hidden = photo.hidden = !input.files[0];
      note.textContent = error.name === 'NotAllowedError' ? 'The camera is blocked. Allow it for this website in the settings of your browser, then try again.'
        : error.name === 'NotFoundError' ? 'We found no camera. Please open this page on your phone.'
          : 'The camera could not be opened. Close other apps that use it, then try again.';
    } finally {
      open.disabled = again.disabled = false;
    }
  };
  const capture = () => {
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0); // not mirrored like the preview: the document has to be readable
    canvas.toBlob(blob => {
      stop();
      const file = new File([blob], 'selfie.jpg', { type: 'image/jpeg' });
      setFile(input, file);
      FL.clearError(input);
      paint(photo, file);
      again.hidden = false;
      note.textContent = 'Can you read the document and see your face clearly? If not, take it again.';
    }, 'image/jpeg', 0.92);
  };
  take.addEventListener('click', () => {
    let left = 3;
    take.disabled = true;
    count.textContent = left;
    count.hidden = false;
    timer = setInterval(() => {
      left -= 1;
      count.textContent = left || '';
      if (!left) { clearInterval(timer); capture(); }
    }, 1000);
  });
  open.addEventListener('click', start);
  again.addEventListener('click', start);
  window.addEventListener('pagehide', stop);
})();
