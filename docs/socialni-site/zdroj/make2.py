import os
HERE = os.path.dirname(os.path.abspath(__file__))
import sys
W,H,mode=int(sys.argv[1]),int(sys.argv[2]),sys.argv[3]
css=open(HERE+'/base.css').read()
if mode=='fb':
    lay=f"""
.wrap{{display:grid;grid-template-columns:470px 1fr;align-items:center;height:100%;padding:0 0 0 64px}}
.txt h1{{font-size:62px}} .txt p{{font-size:22px;max-width:400px}}
.dev{{position:relative;height:100%}}
.laptop{{position:absolute;left:10px;top:112px;--s:.4}}
.phone{{position:absolute;left:425px;top:150px;--s:.5}}
.txt{{display:flex;flex-direction:column;align-items:flex-start}}
"""
elif mode=='ig':
    lay=f"""
.wrap{{display:flex;flex-direction:column;height:100%;padding:90px 80px 0}}
.txt{{text-align:center;display:flex;flex-direction:column;align-items:center}}
.txt h1{{font-size:96px}} .txt p{{font-size:32px;max-width:820px}}
.dev{{position:relative;flex:1}}
.laptop{{position:absolute;left:-10px;top:80px;--s:.6}}
.phone{{position:absolute;left:640px;top:250px;--s:.72}}
"""
else:
    lay=f"""
.wrap{{display:flex;flex-direction:column;height:100%;padding:170px 80px 0}}
.txt{{text-align:center;display:flex;flex-direction:column;align-items:center}}
.txt h1{{font-size:110px}} .txt p{{font-size:36px;max-width:860px}}
.dev{{position:relative;flex:1}}
.laptop{{position:absolute;left:-10px;top:120px;--s:.6}}
.phone{{position:absolute;left:250px;top:470px;--s:1.05}}
"""
html=f"""<!doctype html><html lang=cs><head><meta charset=utf-8><style>{css}
.laptop iframe.shift,.phone iframe.shift{{transform:scale(var(--s)) translateY(var(--y))}}
html,body{{width:{W}px;height:{H}px}}
{lay}</style></head><body><div class=bgdeco></div><div class=wrap>
<div class=txt><img class=logo src=../../../themes/sousvide/assets/img/logo.png alt=""><span class=kicker>Novinka na webu</span>
<h1>Kolik stupňů?<br><em>Už žádné hádání.</em></h1>
<p>Interaktivní tabulka teplot a časů: 100 potravin, stupně propečení a posuvník. Nastavte, na kolik máte lázeň, a hned uvidíte, co uvařit.</p>
<span class=url>sousviderecepty.cz</span></div>
<div class=dev>
<div class=laptop><div class=screen><div class=vp><iframe class=shift style="--y:-375px" src="https://novy.sousviderecepty.cz/sous-vide-tabulka-teplot-a-casu/" width=1440 height=1400 scrolling=no></iframe></div></div><div class=base></div></div>
<div class=phone><div class=pscreen><div class=vp><iframe class=shift style="--y:-3828px" src="https://novy.sousviderecepty.cz/" width=390 height=4672 scrolling=no></iframe></div></div></div>
</div></div></body></html>"""
open(f'{HERE}/t-{mode}.html','w').write(html)
