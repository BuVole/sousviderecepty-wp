# Generuje finální logo B (monogram „sv“) – text převeden na křivky z písma Fraunces.
import sys
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
FD = sys.argv[1]; OUT = sys.argv[2]
def font(f, wght, opsz):
    t = TTFont(f'{FD}/{f}'); return instantiateVariableFont(t, {'wght': wght, 'opsz': opsz})
def text_path(fnt, s, size, x, y, track=0):
    gs = fnt.getGlyphSet(); cmap = fnt.getBestCmap(); upm = fnt['head'].unitsPerEm; k = size / upm
    pen = SVGPathPen(gs, ntos=lambda v: ('%.1f' % v).rstrip('0').rstrip('.')); cx = 0
    for ch in s:
        g = cmap[ord(ch)]
        tp = TransformPen(pen, (k, 0, 0, -k, x + cx * k, y)); gs[g].draw(tp)
        cx += gs[g].width + track
    return pen.getCommands(), cx * k
ital = font('fraunces-italic-latin.woff2', 720, 72)
bold = font('fraunces-latin.woff2', 720, 72)
RED, BLUE, INK = '#b32125', '#176b87', '#1b1a18'
# monogram: 64×64
sv, w = text_path(ital, 'sv', 36, 0, 0, track=-40)
sx = 32 - w / 2 - 1
sv, _ = text_path(ital, 'sv', 36, sx, 36.5, track=-40)
wave = 'M0 41c5.3 0 5.3-4 10.7-4s5.3 4 10.6 4 5.4-4 10.7-4 5.3 4 10.7 4 5.3-4 10.6-4 5.4 4 10.7 4v9a14 14 0 0 1-14 14H14A14 14 0 0 1 0 50z'
def mark(red=RED, blue=BLUE, fg='#fff'):
    return (f'<rect width="64" height="64" rx="14" fill="{red}"/><path d="{wave}" fill="{blue}"/>'
            + ( f'<path d="{wave.split("v9")[0]}" fill="none" stroke="#fff" stroke-width="2.5"/>' if red == blue else '' )
            + f'<path d="{sv}" fill="{fg}"/>')
def svg(w, h, body, title='Sous vide recepty'):
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w:.1f} {h}" width="{w:.0f}" height="{h}" role="img" aria-label="{title}"><title>{title}</title>{body}</svg>\n'
open(f'{OUT}/sv-znak.svg', 'w').write(svg(64, 64, mark()))
open(f'{OUT}/sv-znak-mono.svg', 'w').write(svg(64, 64, mark(INK, INK)))
# lockup: znak + „Sous vide recepty“
def lockup(ink, red, mk):
    a, wa = text_path(bold, 'Sous vide', 40, 80, 45, track=-20)
    b, wb = text_path(ital, 'recepty', 40, 80 + wa + 10, 45, track=-10)
    W = 80 + wa + 10 + wb + 2
    return W, f'{mk}<path d="{a}" fill="{ink}"/><path d="{b}" fill="{red}"/>'
for name, ink, red, mk in [('logo', INK, RED, mark()), ('logo-tmave', '#fffdfa', '#ef6a64', mark('#c8302f')), ('logo-mono', INK, INK, mark(INK, INK))]:
    W, body = lockup(ink, red, mk); open(f'{OUT}/{name}.svg', 'w').write(svg(W, 64, body))
print('ok')

# čtvercová profilovka / favicon bez zaoblení (sítě si ořežou kruh samy)
open(f'{OUT}/sv-ikona-ctverec.svg', 'w').write(svg(64, 64, mark().replace('rx="14"', 'rx="0"').replace('a14 14 0 0 1-14 14H14A14 14 0 0 1 0 50z', 'v23H0z')))
# verze pro šablonu: barva nápisu z CSS (světlý/tmavý režim)
W, body = lockup('currentColor', 'var(--sv-logo-accent,#b32125)', mark())
open(f'{OUT}/logo-web.svg', 'w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {W:.1f} 64" width="{W:.0f}" height="64" role="img" aria-label="Sous vide recepty" class="sv-logo">{body}</svg>\n')
