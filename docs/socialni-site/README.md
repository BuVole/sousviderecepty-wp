# Grafiky pro sociální sítě

| Soubor | Kam |
|---|---|
| `facebook-1200x630.png`, `teploty-facebook-1200x630.png` | Facebook – příspěvek / náhled odkazu |
| `instagram-prispevek-1080x1350.png`, `teploty-instagram-prispevek-1080x1350.png` | Instagram – příspěvek (4:5) |
| `instagram-story-1080x1920.png`, `teploty-instagram-story-1080x1920.png` | Instagram / Facebook – story |

Sada „teploty-“ ukazuje interaktivní tabulku teplot.

Zdroj je ve složce `zdroj/`: `make.py` (první sada) a `make2.py` (teploty) vytvoří HTML (`fb.html`, `ig.html`, `story.html`, `t-*.html`),
ta se pak vyfotí v prohlížeči v uvedené velikosti. Písma se berou ze šablony (`themes/sousvide/assets/fonts/`).
