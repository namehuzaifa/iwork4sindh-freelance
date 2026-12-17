/* ===========================================================================
   UI audit for the freelancing home page.   Run:  node tools/audit-ui.js [-v]
   No dependencies — plain Node.

   Checks the things a browser-less test cannot: that every custom property
   resolves, that text meets WCAG AA contrast against the ground it sits on,
   that everything focusable shows a focus ring, that motion is switched off
   under prefers-reduced-motion, that masked/clipped CSS ships its -webkit-
   prefix and a fallback, that no stylesheet points at a missing file, and that
   no colour literal is a stale copy of a token's old value.

   Exits non-zero when it finds a problem, so it can gate a build later.
   =========================================================================== */
/* Static audit of the home page's CSS and markup — the things jsdom cannot see,
   because it does no layout and applies no stylesheet: unresolved custom
   properties, unbalanced blocks, colour contrast, focus states, motion that
   ignores a reduced-motion preference, and features that need a fallback. */
const fs = require('fs');
const path = require('path');
const ROOT = path.resolve(__dirname, '..');

/* Comments are stripped before anything is scanned. A comment that documents
   a token -- "--aj-cloth: var(--aj-ink)" -- is not a declaration, and reading
   it as one silently redefined that token and broke every check downstream of
   it. The browser ignores comments; so does this. */
const strip = css => css.replace(/\/\*[\s\S]*?\*\//g, '');
const read = f => strip(fs.readFileSync(path.join(ROOT, f), 'utf8'));
const home = read('assets/css/home.css');
const main = read('assets/css/main.css');
const fl = read('assets/css/freelancing.css');
const html = read('freelancing/index.html');
const all = main + fl + home;

let problems = [], notes = [];
const bad = (m) => problems.push(m);
const note = (m) => notes.push(m);

/* ---- 1. Custom properties all resolve --------------------------------- */
const declared = new Set([...all.matchAll(/(--[\w-]+)\s*:/g)].map(m => m[1]));
const used = new Set([...home.matchAll(/var\(\s*(--[\w-]+)/g)].map(m => m[1]));
// Properties set inline on elements in the HTML count as declared too.
[...html.matchAll(/style="[^"]*?(--[\w-]+)\s*:/g)].forEach(m => declared.add(m[1]));
// …as do those given a fallback at the point of use.
const withFallback = new Set([...home.matchAll(/var\(\s*(--[\w-]+)\s*,/g)].map(m => m[1]));
const unresolved = [...used].filter(v => !declared.has(v) && !withFallback.has(v));
unresolved.length ? bad(`CSS variables never defined: ${unresolved.join(', ')}`)
                  : note(`all ${used.size} custom properties used in home.css resolve`);

/* ---- 2. Blocks balance ------------------------------------------------- */
const open = (home.match(/\{/g) || []).length, close = (home.match(/\}/g) || []).length;
open === close ? note(`home.css blocks balance (${open} pairs)`)
               : bad(`home.css braces do not balance: ${open} open, ${close} close`);

/* ---- 3. Colour contrast ------------------------------------------------ */
const hex = h => { h = h.replace('#', ''); if (h.length === 3) h = [...h].map(c => c + c).join('');
  return [0, 2, 4].map(i => parseInt(h.slice(i, i + 2), 16)); };
const lum = ([r, g, b]) => { const f = v => { v /= 255; return v <= .03928 ? v / 12.92 : ((v + .055) / 1.055) ** 2.4; };
  return .2126 * f(r) + .7152 * f(g) + .0722 * f(b); };
const ratio = (a, b) => { const [x, y] = [lum(hex(a)), lum(hex(b))].sort((p, q) => q - p);
  return (x + .05) / (y + .05); };
/* Flatten a translucent white over a known ground, the way the browser will. */
const over = (fg, bgHex, alpha) => { const b = hex(bgHex), f = hex(fg);
  return '#' + f.map((v, i) => Math.round(v * alpha + b[i] * (1 - alpha)).toString(16).padStart(2, '0')).join(''); };

/* Resolve a colour the way the browser would: follow var() through the token
   table, so the audit tests what the stylesheet actually says today rather
   than a copy of it that can drift. */
const TOKENS = {};
for (const m of all.matchAll(/(--[\w-]+)\s*:\s*(#[0-9A-Fa-f]{3,8})\s*;/g)) TOKENS[m[1]] = m[2];
for (const m of all.matchAll(/(--[\w-]+)\s*:\s*var\(\s*(--[\w-]+)\s*\)/g)) TOKENS[m[1]] = m[2];
const resolve = (v, depth = 0) => {
  if (depth > 8 || !v) return null;
  v = v.trim();
  if (/^#[0-9A-Fa-f]{3,8}$/.test(v)) return v;
  /* A token may alias another token, stored either bare (--x) or as var(--x). */
  const t = v.match(/^var\(\s*(--[\w-]+)/) || v.match(/^(--[\w-]+)$/);
  return t ? resolve(TOKENS[t[1]], depth + 1) : null;
};
/* Read one declaration out of one rule, by selector. */
const declOf = (sel, prop) => {
  const esc = sel.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const rule = all.match(new RegExp('(?:^|[}\n])\\s*' + esc + '\\s*\\{([^}]*)\\}'));
  if (!rule) return null;
  const d = rule[1].match(new RegExp('(?:^|;)\\s*' + prop + '\\s*:\\s*([^;]+)'));
  return d ? d[1].trim() : null;
};
const colourOf = (sel, prop = 'color') => resolve(declOf(sel, prop));

const WHITE = '#FFFFFF';
const TINT = resolve('var(--aj-tint)') || '#F3F8FD';
/* The dark sections are printed on whichever ground the cloth switch names,
   so the ground is read from the switch and never hardcoded -- a check that
   measures a colour the page stopped using passes while the page fails.
   A gradient is judged at its lightest stop: that is the worst case for the
   light text sitting on it. */
const lightestStop = (token, fallback) => {
  const m = home.match(new RegExp(`${token}:\\s*([^;]+);`));
  if (!m) return fallback;
  const hexes = m[1].match(/#[0-9A-Fa-f]{6}/g);
  if (!hexes) return resolve(m[1].trim()) || fallback;
  return hexes.sort((a, b) => lum(hex(b)) - lum(hex(a)))[0];
};
const NAVY = lightestStop('--aj-cloth-band', resolve('var(--aj-navy)'));
const DEEP = lightestStop('--aj-cloth-cta', resolve('var(--aj-deep)'));
const GRAY50 = resolve('var(--gray-50)');

/* [label, colour read from the stylesheet, ground, minimum] */
const pairs = [
  ['hero lead', colourOf('.hx-lead'), TINT, 4.5],
  ['search placeholder', colourOf('.hx-search__field input::placeholder'), WHITE, 4.5],
  ['"Popular:" label', colourOf('.hx-chips > span'), TINT, 4.5],
  ['hero float caption', colourOf('.hx-float small'), WHITE, 4.5],
  ['stat number', colourOf('.hx-stat b'), WHITE, 4.5],
  ['stat label', colourOf('.hx-stat span'), WHITE, 4.5],
  ['category skill chip', colourOf('.hx-cat__skills em'), GRAY50, 4.5],
  ['category "+N" chip', colourOf('.hx-cat__skills em.is-more'), WHITE, 4.5],
  ['category footer', colourOf('.hx-cat__foot'), WHITE, 4.5],
  ['quote attribution', colourOf('.hx-quote__who small'), WHITE, 4.5],
  ['FAQ answer', colourOf('.hx-faq p'), WHITE, 4.5],
  ['trust row', colourOf('.hx-trust'), TINT, 4.5],
  ['gov strip caption', colourOf('.hx-gov__lead span'), TINT, 4.5],
];
/* The hero accent is a gradient: check its lightest stop, where it is weakest. */
const accent = declOf('.hx-hero h1 em', 'background');
if (accent) {
  const stops = [...accent.matchAll(/var\(\s*(--[\w-]+)\s*\)/g)].map(m => resolve('var(' + m[1] + ')'));
  const lightest = stops.filter(Boolean).sort((a, b) => lum(hex(b)) - lum(hex(a)))[0];
  if (lightest) pairs.push(['hero accent, lightest stop', lightest, TINT, 3.0]);  // large text
}
/* Translucent white on the dark bands, flattened first. */
for (const [label, sel, prop, ground] of [
  ['band body', '.hx-band p', 'color', NAVY],
  ['band figure label', '.hx-band__fig span', 'color', NAVY],
  ['CTA body', '.hx-cta p', 'color', DEEP],
]) {
  const raw = declOf(sel, prop) || '';
  const m = raw.match(/rgba\(\s*255\s*,\s*255\s*,\s*255\s*,\s*([\d.]+)/);
  if (m && !ground) bad(`ground colour for "${label}" did not resolve`);
  if (m && ground) pairs.push([`${label} (${Math.round(m[1] * 100)}% white)`, over(WHITE, ground, +m[1]), ground, 4.5]);
}

for (const [label, fg, bg, min] of pairs) {
  if (!fg || !bg) { bad(`could not read a colour for "${label}" — selector or token changed`); continue; }
  const r = ratio(fg, bg);
  const line = `${label}: ${r.toFixed(2)}:1 (${fg} on ${bg})`;
  if (r < min) bad(`contrast below ${min}:1 — ${line}`);
  else note(`contrast ok — ${line}`);
}

/* ---- 4. Focus states for everything clickable -------------------------- */
const interactive = ['.hx-chip', '.hx-cat', '.hx-search__tabs button', '.hx-how__tabs button', '.hx-faq summary'];
/* A bare `:focus-visible { outline: … }` applies to every focusable element,
   so a per-component rule is only needed when something cancels it. */
const blanket = /(^|[}\n])\s*:focus-visible\s*\{[^}]*outline:(?!\s*none)/.test(main);
for (const sel of interactive) {
  const esc = sel.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const own = new RegExp(esc + '[^{]*:focus').test(all);
  const cancels = new RegExp(esc + '[^{]*\\{[^}]*outline:\\s*none').test(all);
  if (own) note(`focus style defined for ${sel}`);
  else if (blanket && !cancels) note(`${sel} inherits the global :focus-visible outline`);
  else bad(`no visible focus state for ${sel} (keyboard users cannot see it)`);
}

/* ---- 5. Motion respects prefers-reduced-motion ------------------------- */
const rm = home.slice(home.indexOf('prefers-reduced-motion'));
/* Walk real rules rather than regexing the whole file: `translateY(-5px)`
   otherwise looks like a selector called `.5px`. */
const rules = [...home.matchAll(/([^{}]+)\{([^}]*)\}/g)]
  .map(m => ({ sel: m[1].trim().split('\n').pop().trim(), body: m[2] }))
  .filter(r => r.sel.startsWith('.') || r.sel.startsWith('#'));
const animated = rules.filter(r => /animation:\s*(?!none)/.test(r.body)).map(r => r.sel);
const transformed = rules.filter(r => {
  if (!r.sel.includes(':hover')) return false;
  const v = r.body.match(/transform:\s*([^;]+)/);
  return v && v[1].trim() !== 'none';
}).map(r => r.sel);
for (const s of new Set([...animated, ...transformed])) {
  rm.includes(s) ? note(`reduced-motion covers ${s}`) : bad(`${s} animates but is not disabled under prefers-reduced-motion`);
}

/* ---- 6. Modern features that need a fallback --------------------------- */
const feats = [
  ['mask-image', /(^|[^-])mask-image:/m, /-webkit-mask-image:/],
  ['mask-size', /(^|[^-])mask-size:/m, /-webkit-mask-size:/],
  ['background-clip: text', /background-clip: text/, /-webkit-background-clip: text/],
];
for (const [name, std, prefixed] of feats) {
  if (!std.test(home)) continue;
  prefixed.test(home) ? note(`${name} ships with its -webkit- prefix`) : bad(`${name} used without a -webkit- prefix (Safari)`);
}
if (/background-clip: text/.test(home) && !/@supports not \(background-clip: text\)/.test(home))
  bad('background-clip: text has no @supports fallback — the text would vanish where unsupported');
else if (/background-clip: text/.test(home)) note('background-clip: text has an @supports fallback');

/* ---- 7. Dead references ------------------------------------------------ */
for (const m of home.matchAll(/url\("\.\.\/([^"]+)"\)/g)) {
  fs.existsSync(path.join(ROOT, 'assets', m[1]))
    ? note(`asset exists: ${m[1]}`) : bad(`CSS points at a missing file: assets/${m[1]}`);
}

/* ---- 8. Responsive coverage -------------------------------------------- */
const bps = [...home.matchAll(/@media \(max-width: (\d+)px\)/g)].map(m => +m[1]);
const uniq = [...new Set(bps)].sort((a, b) => b - a);
note(`breakpoints: ${uniq.join(', ')}`);
const gridRules = [...home.matchAll(/\.hx-cats \{[^}]*repeat\((\d)/g)].map(m => +m[1]);
note(`category grid columns across breakpoints: ${gridRules.join(' → ')}`);
if (gridRules.some((v, i) => i && v > gridRules[i - 1])) bad('category grid columns do not decrease monotonically');

/* ---- 8b. The cloth switch stays decoration ----------------------------- */
/* --aj-cloth exists so the Ajrak can be printed in madder red instead of the
   logo's blue. That is a decision about a pattern, not about the interface:
   the moment the cloth colour reaches text, a border, a fill or a state, the
   blue-and-white theme is gone. Here it may only tint a masked motif. */
/* The switch has two kinds of token, and they answer to different rules.
   A tint colours a masked motif. A ground is the surface a section is printed
   on, and is meant to be a flat field. Both may only ever reach a background
   property: the moment the cloth reaches text, a border or a state, the
   blue-and-white interface is gone. */
/* The dye, the undyed resist, and two darker madders for grounds a real
   Ajrak would print on. Nothing else may enter the switch. */
const CLOTH_PALETTE = ['#9E2B24', '#F7EDDC', '#7A211B', '#5E1A15'];
const CLOTH_OK = new Set(['background-color', 'background', 'background-image']);
const GROUNDS = ['--aj-cloth-dark', '--aj-cloth-band', '--aj-cloth-cta'];
const clothUses = [...home.matchAll(/([^{}]+)\{([^}]*var\(--aj-cloth[^}]*)\}/g)];
note(`the cloth switch is read by ${clothUses.length} rule(s)`);
for (const [, sel, block] of clothUses) {
  if (sel.includes(':root')) continue;
  const props = [...block.matchAll(/([a-z-]+)\s*:\s*[^;]*var\(--aj-cloth/g)].map(m => m[1]);
  if (!props.every(pr => CLOTH_OK.has(pr))) {
    bad(`${sel.trim()} puts the cloth on ${props.join(', ')} — the cloth is decoration, never interface`);
    continue;
  }
  if (GROUNDS.some(g => block.includes(g))) { note(`${sel.trim()} is printed on a cloth ground`); continue; }
  /* A tint has to be carrying a motif, or it is just a panel of dye. Two
     shapes carry none of their own: a hairline, which is the fine rule that
     closes a printed band, and a --modifier override, which inherits its
     mask from the selector it overrides. */
  const masked = /mask-image|background-image/.test(block);
  const hairline = /height:\s*[12]px/.test(block);
  const override = sel.includes('--');
  (masked || hairline || override)
    ? note(`${sel.trim()} tints a motif with the cloth colour`)
    : bad(`${sel.trim()} tints nothing with the cloth colour — it would be a flat block of dye`);
}
/* Every colour in the switch has to come from the cloth palette, so a stray
   cannot be smuggled in as part of a gradient. */
for (const m of home.matchAll(/--aj-cloth[\w-]*:\s*([^;]+);/g)) {
  const hexes = (m[1].match(/#[0-9A-Fa-f]{6}/g) || []).map(h => h.toUpperCase());
  const rogue = hexes.filter(h => !CLOTH_PALETTE.includes(h));
  rogue.length ? bad(`the cloth switch contains ${rogue.join(', ')}, which is not in the cloth palette`)
               : null;
}
note(`every colour in the cloth switch comes from the ${CLOTH_PALETTE.length}-value cloth palette`);
/* Whichever field the switch points at has to exist on disk. */
{
  const m = home.match(/--aj-cloth-tile:\s*url\("\.\.\/([^"]+)"\)/);
  if (!m) bad('--aj-cloth-tile is not set to a tile');
  else fs.existsSync(path.join(ROOT, 'assets', m[1]))
    ? note(`the cloth switch points at assets/${m[1]}, which exists`)
    : bad(`--aj-cloth-tile points at assets/${m[1]}, which is missing`);
}

/* ---- 9. Off-brand colours ---------------------------------------------- */
/* #F5A524 is the rating gold .fl-stars already uses site-wide; matching it is
   deliberate, since talent cards using it sit on this same page.
   The four madder values are the cloth switch in home.css -- the dye, the
   undyed resist, and two darker madders for grounds a real Ajrak would print
   on. They are not interface colours; the check above holds them to the cloth
   and its grounds. They are chosen, not strays. */
const brand = new Set(['#FFFFFF', '#FFF', '#000', '#F5A524', ...CLOTH_PALETTE]);
const toHex = (r, g, b) => '#' + [r, g, b].map(v => (+v).toString(16).padStart(2, '0').toUpperCase()).join('');
const literals = [
  ...[...home.matchAll(/#[0-9A-Fa-f]{6}\b/g)].map(m => m[0].toUpperCase()),
  /* rgb()/rgba() hide the same mistake a hex would show, so normalise them. */
  ...[...home.matchAll(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/g)].map(m => toHex(m[1], m[2], m[3])),
].filter(c => !brand.has(c));

/* Every colour literal should be a token's value — otherwise a token can be
   changed and a hand-written copy of its old value quietly stays behind. */
const palette = new Set(Object.values(TOKENS).map(v => resolve(v)).filter(Boolean).map(c => c.toUpperCase()));
const strays = [...new Set(literals)].filter(c => !palette.has(c) && c !== '#FFFFFF');
strays.length ? strays.forEach(c => bad(`literal ${c} matches no design token — likely a stale copy of an old token value`))
              : note(`all ${new Set(literals).size} colour literals match a design token`);
const counts = literals.reduce((a, c) => (a[c] = (a[c] || 0) + 1, a), {});
for (const [c, n] of Object.entries(counts)) {
  const b = hex(c);
  const isBlueish = b[2] >= b[0] && b[2] >= b[1];
  const isNeutral = Math.max(...b) - Math.min(...b) < 12;
  (isBlueish || isNeutral) ? note(`literal ${c} x${n} is on-palette`)
                           : bad(`literal ${c} x${n} is off-brand (not blue, not neutral)`);
}

/* ---- report ------------------------------------------------------------ */
const verbose = process.argv.includes('-v');
if (verbose) notes.forEach(n => console.log('  ok  ' + n));
console.log(`\n${notes.length} checks passed.\n`);
if (!problems.length) { console.log('No problems found.\n'); process.exit(0); }
console.log(`${problems.length} problem(s):\n`);
problems.forEach((p, i) => console.log(`  ${i + 1}. ${p}`));
console.log();
process.exit(1);
