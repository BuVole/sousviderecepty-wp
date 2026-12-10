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
html,body{{width:{W}px;height:{H}px}}
{lay}</style></head><body><div class=bgdeco></div><div class=wrap>
<div class=txt><img class=logo src=../../../themes/sousvide/assets/img/logo.png alt=""><span class=kicker>Nový web je tady</span>
<h1>Vařte přesně.<br><em>Každý den.</em></h1>
<p>Přes 480 sous vide receptů s přesnou teplotou a časem, interaktivní tabulka teplot a režim vaření krok za krokem.</p>
<span class=url>sousviderecepty.cz</span></div>
<div class=dev>
<div class=laptop><div class=screen><div class=vp><iframe src="https://novy.sousviderecepty.cz/" width=1440 height=900 scrolling=no></iframe></div></div><div class=base></div></div>
<div class=phone><div class=pscreen><div class=vp><iframe src="https://novy.sousviderecepty.cz/recipe/sous-vide-roastbeef/" width=390 height=844 scrolling=no></iframe></div></div></div>
</div></div></body></html>"""
open(f'{HERE}/{mode}.html','w').write(html)
