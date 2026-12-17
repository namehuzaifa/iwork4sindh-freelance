/* Freelancing access guard — runs in <head> before the page renders.
   <html data-access="...">:
     public     → anyone (guest or signed in)
     auth       → login / sign-up pages; signed-in users go to their dashboard
     any        → any signed-in user
     freelancer → freelancer accounts only
     client     → client accounts only
   Demo only: state lives in localStorage. In Laravel this is route middleware. */
(function () {
  var access = document.documentElement.getAttribute('data-access') || 'any';
  var get = function (k, d) { try { return localStorage.getItem(k) || d; } catch (e) { return d; } };
  var authed = get('fl-auth', '0') === '1';
  var role = get('fl-role', 'freelancer');
  var home = 'freelancing/' + (role === 'client' ? 'client-dashboard.html' : 'freelancer-dashboard.html');
  if (access === 'auth') { if (authed) location.replace(home); return; }
  if (access === 'public') return;
  if (!authed) {
    var here = location.pathname.split('/').pop() + location.search;
    location.replace('freelancing/login.html?next=' + encodeURIComponent(here));
    return;
  }
  if ((access === 'freelancer' || access === 'client') && access !== role) location.replace(home);
})();
