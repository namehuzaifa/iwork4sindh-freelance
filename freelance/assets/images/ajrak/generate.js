/* Builds the Ajrak tile used across the freelancing home page.
   The layout follows a real Sindhi Ajrak block print: a checkerboard of large
   rosette medallions and large diamonds, with smaller squares on the grid
   corners and four-petal florets filling the gaps, every shape ringed by dots.

   The print's three dyes map onto the iWork4Sindh logo instead of madder red:
     madder ground -> brand blue      resist white -> white
     black field   -> deep navy       red centres   -> logo sky blue
   Motifs that cross a tile edge are emitted again on the opposite side, so the
   tile repeats seamlessly instead of showing a seam. */
const fs = require('fs');
const OUT = '/Users/mac/Desktop/iwork4sindh-Freelancing-NewUI/assets/images/ajrak';
fs.mkdirSync(OUT, { recursive: true });

const P = 200;                               // tile size
const n = (v) => Number(v.toFixed(2));
const INK = 'var(--ink)';                    // placeholder, substituted per build

/* ---- primitive shapes -------------------------------------------------- */

const dottedRing = (cx, cy, r, count, dr, fill) => {
  let s = '';
  for (let i = 0; i < count; i++) {
    const a = (2 * Math.PI * i) / count - Math.PI / 2;
    s += `<circle cx="${n(cx + r * Math.cos(a))}" cy="${n(cy + r * Math.sin(a))}" r="${n(dr)}" fill="${fill}"/>`;
  }
  return s;
};

/* Dots marched along the four sides of a square or a diamond. */
const dottedPath = (pts, perSide, dr, fill) => {
  let s = '';
  for (let i = 0; i < pts.length; i++) {
    const [x1, y1] = pts[i], [x2, y2] = pts[(i + 1) % pts.length];
    for (let k = 0; k < perSide; k++) {
      const t = k / perSide;
      s += `<circle cx="${n(x1 + (x2 - x1) * t)}" cy="${n(y1 + (y2 - y1) * t)}" r="${n(dr)}" fill="${fill}"/>`;
    }
  }
  return s;
};

/* The four-petal floret that fills every gap in a real Ajrak. */
const floret = (cx, cy, s, fill) => {
  const q = s * 0.36;
  return `<path fill="${fill}" d="M${n(cx)},${n(cy - s)}Q${n(cx + q)},${n(cy - q)} ${n(cx + s)},${n(cy)}`
    + `Q${n(cx + q)},${n(cy + q)} ${n(cx)},${n(cy + s)}Q${n(cx - q)},${n(cy + q)} ${n(cx - s)},${n(cy)}`
    + `Q${n(cx - q)},${n(cy - q)} ${n(cx)},${n(cy - s)}Z"/>`;
};

/* The eight-petal flower at the heart of a medallion. Each petal is a rounded
   oval, not a spike: that is what the printed block actually leaves behind. */
const petals = (cx, cy, rInner, rOuter, fill, count = 8) => {
  const mid = (rInner + rOuter) / 2, ry = (rOuter - rInner) / 2;
  const rx = Math.min(ry * 0.78, (Math.PI * mid) / count * 0.42);
  let s = `<g transform="translate(${n(cx)} ${n(cy)})" fill="${fill}">`;
  for (let i = 0; i < count; i++) {
    s += `<ellipse cx="0" cy="${n(-mid)}" rx="${n(rx)}" ry="${n(ry)}"`
      + ` transform="rotate(${n((360 / count) * i)})"/>`;
  }
  return s + '</g>';
};

/* ---- the three big motifs ---------------------------------------------- */

const rosette = (cx, cy, R, c) =>
  dottedRing(cx, cy, R, 24, R * 0.055, c.light)
  + `<circle cx="${n(cx)}" cy="${n(cy)}" r="${n(R * 0.84)}" fill="none" stroke="${c.light}" stroke-width="${n(R * 0.055)}"/>`
  + `<circle cx="${n(cx)}" cy="${n(cy)}" r="${n(R * 0.74)}" fill="${c.deep}"/>`
  + petals(cx, cy, R * 0.26, R * 0.62, c.light)
  + `<circle cx="${n(cx)}" cy="${n(cy)}" r="${n(R * 0.13)}" fill="${c.accent}"/>`;

const diamond = (cx, cy, H, c) => {
  const pts = (k) => [[cx, cy - H * k], [cx + H * k, cy], [cx, cy + H * k], [cx - H * k, cy]];
  const poly = (k, fill, stroke, sw) =>
    `<polygon points="${pts(k).map(([x, y]) => `${n(x)},${n(y)}`).join(' ')}" fill="${fill}"`
    + (stroke ? ` stroke="${stroke}" stroke-width="${n(sw)}"` : '') + `/>`;
  return dottedPath(pts(1), 7, H * 0.045, c.light)
    + poly(0.82, 'none', c.light, H * 0.05)
    + poly(0.7, c.deep)
    + floret(cx, cy, H * 0.4, c.light)
    + `<circle cx="${n(cx)}" cy="${n(cy)}" r="${n(H * 0.1)}" fill="${c.accent}"/>`;
};

const square = (cx, cy, S, c) => {
  const pts = (k) => [[cx - S * k, cy - S * k], [cx + S * k, cy - S * k], [cx + S * k, cy + S * k], [cx - S * k, cy + S * k]];
  const rect = (k, fill, stroke, sw) =>
    `<rect x="${n(cx - S * k)}" y="${n(cy - S * k)}" width="${n(2 * S * k)}" height="${n(2 * S * k)}" fill="${fill}"`
    + (stroke ? ` stroke="${stroke}" stroke-width="${n(sw)}"` : '') + `/>`;
  return dottedPath(pts(1), 6, S * 0.07, c.light)
    + rect(0.78, 'none', c.light, S * 0.08)
    + rect(0.64, c.deep)
    + [[-1, -1], [1, -1], [1, 1], [-1, 1]].map(([sx, sy]) =>
      floret(cx + sx * S * 0.33, cy + sy * S * 0.33, S * 0.2, c.light)).join('')
    + `<circle cx="${n(cx)}" cy="${n(cy)}" r="${n(S * 0.12)}" fill="${c.accent}"/>`;
};

const smallRing = (cx, cy, R, c) =>
  dottedRing(cx, cy, R, 12, R * 0.12, c.light)
  + `<circle cx="${n(cx)}" cy="${n(cy)}" r="${n(R * 0.66)}" fill="${c.deep}"/>`
  + floret(cx, cy, R * 0.44, c.light);

/* ---- layout ------------------------------------------------------------ */

/* Emit a motif, plus the wrapped copies needed when it crosses a tile edge. */
function place(fn, x, y, reach) {
  const out = [];
  for (const dx of [-P, 0, P]) {
    for (const dy of [-P, 0, P]) {
      const cx = x + dx, cy = y + dy;
      if (cx + reach < 0 || cx - reach > P || cy + reach < 0 || cy - reach > P) continue;
      out.push(fn(cx, cy));
    }
  }
  return out.join('');
}

function body(c) {
  const R = 36, H = 40, S = 21, r = 13;
  let s = '';
  // Medallions and diamonds alternate on a 100px checkerboard.
  s += place((x, y) => rosette(x, y, R, c), 50, 50, R + 2);
  s += place((x, y) => rosette(x, y, R, c), 150, 150, R + 2);
  s += place((x, y) => diamond(x, y, H, c), 150, 50, H + 2);
  s += place((x, y) => diamond(x, y, H, c), 50, 150, H + 2);
  // Squares sit on the grid corners, between the four big motifs.
  for (const [x, y] of [[0, 0], [100, 0], [200, 0], [0, 100], [100, 100], [200, 100], [0, 200], [100, 200], [200, 200]])
    s += place((cx, cy) => square(cx, cy, S, c), x, y, S + 2);
  // Small rings and florets close the remaining gaps.
  for (const [x, y] of [[50, 0], [150, 0], [0, 50], [100, 50], [200, 50], [50, 100], [150, 100], [0, 150], [100, 150], [200, 150], [50, 200], [150, 200]])
    s += place((cx, cy) => smallRing(cx, cy, r, c), x, y, r + 2);
  return s;
}

/* ---- builds ------------------------------------------------------------ */

const svg = (inner, ground) =>
  `<svg xmlns="http://www.w3.org/2000/svg" width="${P}" height="${P}" viewBox="0 0 ${P} ${P}">`
  + (ground ? `<rect width="${P}" height="${P}" fill="${ground}"/>` : '')
  + inner + `</svg>`;

/* Full colour: the print as cloth, in the logo's blues. */
const COLOUR = { light: '#FFFFFF', deep: '#073F82', accent: '#0895FC' };
fs.writeFileSync(`${OUT}/tile.svg`, svg(body(COLOUR), '#0A65CC'));

/* The same drawing in the dyes a real Ajrak uses: madder red over indigo,
   resist in undyed cotton. Which of the two fields the page shows is decided
   by --aj-cloth-tile in home.css, so both are always built. */
const RED = { light: '#F7EDDC', deep: '#16325C', accent: '#C0392F' };
fs.writeFileSync(`${OUT}/tile-red.svg`, svg(body(RED), '#9E2B24'));

/* One colour, for masking. In the print the figure is the white resist, not
   the dyed field, so the mask keeps the resist lines and drops the fields:
   that leaves delicate linework CSS can draw in any colour at any opacity. */
const MONO = { light: '#000', deep: 'none', accent: 'none' };
fs.writeFileSync(`${OUT}/mono.svg`, svg(body(MONO), null));

/* A single medallion, for use as a bullet or an accent mark. */
fs.writeFileSync(`${OUT}/medallion.svg`,
  `<svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 48 48">${rosette(24, 24, 23, MONO)}</svg>`);

/* The printed selvedge: the band that closes one section and opens the next.
   Same motifs at a smaller scale, so the rule and the field clearly belong
   to one cloth. Single colour, for masking. */
const BW = 96, BH = 32;
fs.writeFileSync(`${OUT}/border.svg`,
  `<svg xmlns="http://www.w3.org/2000/svg" width="${BW}" height="${BH}" viewBox="0 0 ${BW} ${BH}">`
  + rosette(24, BH / 2, 13, MONO)
  + diamond(72, BH / 2, 13, MONO)
  + [0, 48, 96].map(x => floret(x, BH / 2, 4, MONO.light)).join('')
  + [12, 36, 60, 84].map(x => `<circle cx="${x}" cy="${BH / 2}" r="1.6" fill="${MONO.light}"/>`).join('')
  + `</svg>`);

for (const f of ['tile.svg', 'tile-red.svg', 'mono.svg', 'medallion.svg']) {
  console.log(`  ${f.padEnd(15)} ${(fs.statSync(`${OUT}/${f}`).size / 1024).toFixed(1)} KB`);
}
