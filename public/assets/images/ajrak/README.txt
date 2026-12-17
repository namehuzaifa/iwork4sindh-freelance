Ajrak assets — iWork4Sindh Freelancing
======================================

These are not stock images. generate.js draws them, so the pattern can be
re-tuned (scale, motif sizes, colours) by editing that file and running:

    node assets/images/ajrak/generate.js

The layout follows a real Sindhi Ajrak block print: a checkerboard of large
rosette medallions and large diamonds, smaller squares on the grid corners,
four-petal florets filling the gaps, and dotted rings around everything.

The print's three dyes are mapped onto the iWork4Sindh logo instead of the
cloth's madder red. Both blues were sampled from the logo files, not guessed:

    madder ground  ->  #0A65CC   logo mark blue      (--primary-500)
    resist white   ->  #FFFFFF   white
    black field    ->  #073F82   deep blue           (--primary-700)
    red centres    ->  #0895FC   logo wordmark blue  (--brand-sky)

Files
-----
  tile.svg       200x200  full colour cloth. Used behind the hero photo.
  mono.svg       200x200  the white resist lines only, drawn in black so CSS
                          can mask it and paint the pattern any colour at any
                          opacity. Used for every subtle texture.
  border.svg      96x32   the printed selvedge, for the rule between sections.
  medallion.svg   48x48   one rosette, used in place of a quote mark.

tile.svg and mono.svg are ~72 KB each but about 4 KB over the wire once the
server gzips them, which any static host does by default.

Motifs that cross a tile edge are emitted again on the opposite side, so the
tiles repeat with no visible seam.
