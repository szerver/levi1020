"""A demó összeállítása a valódi sablon stílusából és a bővítmény szövegeiből. python epit.py <célmappa>"""
import sys,re,json,shutil,os,subprocess
H=os.path.dirname(os.path.abspath(__file__));G=os.path.dirname(H);ki=sys.argv[1];os.makedirs(ki+'/kepek',exist_ok=True);os.makedirs(ki+'/3d',exist_ok=True);os.makedirs(ki+'/assets',exist_ok=True)
for f in('index.html','demo.css','demo.js'):shutil.copy(f'{H}/{f}',ki)
shutil.copy(G+'/szirony/style.css',ki);shutil.copy(G+'/szirony-bolt/assets/bolt.css',ki);shutil.copy(G+'/szirony-bolt/assets/model-viewer.min.js',ki)
for f in os.listdir(G+'/szirony/assets'):
    if f.endswith('.woff2'):shutil.copy(f'{G}/szirony/assets/{f}',ki+'/assets')
    elif f.endswith(('.jpg','.mp4')):shutil.copy(f'{G}/szirony/assets/{f}',ki+'/kepek')
for f in os.listdir(G+'/szirony-bolt/demo-kepek'):shutil.copy(f'{G}/szirony-bolt/demo-kepek/{f}',ki+'/kepek')
for f in os.listdir(G+'/szirony-bolt/demo-3d'):shutil.copy(f'{G}/szirony-bolt/demo-3d/{f}',ki+'/3d')
php="define('ABSPATH','1');$d=require '%s';echo json_encode($d);"%(G+'/szirony-bolt/inc/termekek-adat.php')
T={k:dict(nev=v[0],ar=v[1],kat=v[2],szin=v[3],leiras=v[4],meret=v[5],mono=v[7]) for k,v in json.loads(subprocess.check_output(['php','-r',php])).items()}
O={}
for s,c in dict(aszf='Általános Szerződési Feltételek',**{'adatkezelesi-tajekoztato':'Adatkezelési tájékoztató','suti-tajekoztato':'Süti-tájékoztató','impresszum':'Impresszum','szallitas-es-fizetes':'Szállítás és fizetés','rolunk':'A műhely'}).items():
    t=open(f'{G}/szirony-bolt/jogi/{s}.html').read();t=re.sub(r'\[ceg mezo="[a-z]+"\]','<mark>a te adatod</mark>',t);t=re.sub(r'\[suti_beallitas\]','<button type="button" class="sz-gomb" data-suti="nyit">Süti-beállítások megnyitása</button>',t);t=re.sub(r'href="/([a-z-]+)/"',r'href="#\1"',t);O[s]=[c,t]
SZ=dict(konyak=['Konyak','#a9591f'],bordo=['Bordó','#5d1119'],fekete=['Fekete','#1f1c1b'],oliva=['Olíva','#55582a'],homok=['Homok','#cfae88'])
open(ki+'/adat.js','w').write('const ADAT = '+json.dumps(dict(glb='glb',szinek=SZ,termekek=T,oldalak=O),ensure_ascii=False,indent=1)+';\n')
