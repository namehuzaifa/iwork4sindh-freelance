/* "Continue with Google". Google's popup returns a token; our server checks it and
   either logs the person in or opens the sign-up form with the name and email filled in. */
(function () {
  const button = document.querySelector('[data-google]');
  if (!button) return;
  const error = document.getElementById('googleErr');
  const fail = (message) => { error.textContent = message; button.disabled = false; };

  const tag = document.createElement('script');
  tag.src = 'https://accounts.google.com/gsi/client';
  tag.async = true;
  document.head.appendChild(tag);

  let client = null;
  button.addEventListener('click', () => {
    error.textContent = '';
    if (!window.google?.accounts?.oauth2) { fail('Google sign-in could not be loaded. Please use your email instead.'); return; }
    client = client || google.accounts.oauth2.initTokenClient({
      client_id: button.dataset.google,
      scope: 'openid email profile',
      prompt: 'select_account',
      error_callback: () => fail('Google sign-in was cancelled.'),
      callback: async (answer) => {
        if (!answer.access_token) { fail('Google sign-in was cancelled.'); return; }
        button.disabled = true;
        try {
          const role = document.querySelector('[name=role]:checked')?.value || null;
          const result = await FL.request('POST', button.dataset.url, { access_token: answer.access_token, role });
          location.href = result.redirect;
        } catch (e) { fail(e.message); }
      },
    });
    client.requestAccessToken();
  });
})();
