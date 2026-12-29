#!/usr/bin/env python3
"""Uygulamaya (/app/) yeni dil ekler (Romence 2026-12-28 ile basladi). Canli i18n.js / i18n2.js'e DOKUNULMAZ: dilin metinleri gorunum.js ile gelir
(gorunum.js, i18n*.js'den sonra ve app.js'den once yuklenir). Kaynak: dil-ek.json (dil kaydi + i18n metinleri), ceviri.json (125 metin), form.json.
Kullanim: python3 kaynak/app-gorunum/yeni_dil.py   -> app-gorunum/dosya/{gorunum.js,index.html,icerik/<dil>.json}. Idempotent.
Once: yeni-dil/tablo.json'da dilin sayfalari olmali. Sonra: app-gorunum/uygula.php'de $DIL ve app.js capalari (<dil>-*.txt)."""
import re,json,html,hashlib,os,sys,glob
B=os.path.dirname(os.path.abspath(__file__)); D=f'{B}/../../app-gorunum/dosya'
sys.path.insert(0,f'{B}/../sss'); import sss as SSS
def oku(p): return open(p,encoding='utf-8').read()
CEV=json.loads(oku(f'{B}/ceviri.json')); FRM=json.loads(oku(f'{B}/form.json')); EK=json.loads(oku(f'{B}/dil-ek.json'))
YD={l:{r[2]:r[0] for r in x['sayfa']} for l,x in json.loads(oku(f'{B}/../../yeni-dil/tablo.json'))['diller'].items()}
SIRA=['tr','en','de','ru','pl','nl','uk','ar','fr','cs']+list(EK)   # icerik surumu bu sirayla hesaplanir
eks=set()
def cev(s,l,K):
    A,H,T_,km,dk=K['kal']
    def c(t):
        if t in CEV: return CEV[t][l]
        m=re.fullmatch(r'Airport – (.+) VIP Transfer',t)
        if m: return A.format(K['merkez'] if m[1]=='City Centre' else m[1])
        m=re.fullmatch(r'(\w+) Hotels( →)?',t)
        if m: return H.format(m[1])+(' →' if m[2] else '')
        m=re.fullmatch(r'(\w+) Transfer',t)
        if m: return T_.format(m[1])
        m=re.fullmatch(r'(?:(\w+) · )?([\d.]+) km · ≈(\d+) min',t)
        if m: return (m[1]+' · ' if m[1] else '')+m[2].replace('.',',')+f' {km} · ≈{m[3]} {dk}'
        if re.search(r'[A-Za-z]{3}',t): eks.add(t)
        return t
    def g(m):
        t=html.unescape(m[1]); k=t.strip()
        if not k: return m[0]
        i=t.index(k); return '>'+html.escape(t[:i]+c(k)+t[i+len(k):],quote=False)+'<'
    return re.sub(r'>([^<>]+)<',g,'>'+s+'<')[1:-1]
BEB=re.compile(r'<span data-ex="baby">(\d+ TL)</span>')   # SSS'deki bebek koltugu fiyati: gorunum.js formdaki guncel fiyati yazar; ceviri isaretsiz metinle yapilir, sonra isaret geri konur
ANAM=re.compile(r'<!--ana-metin-->[\s\S]*?<!--/ana-metin-->')   # ana sayfa metni (kaynak/ana-metin) simdilik yalniz tr en de ru: diger dillere gecmez
def icerik(l,K):
    o={k:re.sub(r'href="(/en/[^"#]*)"',lambda m:'href="%s"'%YD[l].get(m[1],m[1]),re.sub(r'\b200 TL',r'<span data-ex="baby">\g<0></span>',cev(BEB.sub(r'\1',ANAM.sub('',SSS.sil(v))),l,K))) for k,v in json.loads(oku(f'{D}/icerik/en.json')).items() if k!='yr'}
    o['g3']=SSS.ek(l,o['g3'])   # sik sorulan sorular: iki ek soru sss/metin.json'dan, cevrilmez
    f=f'{D}/icerik/{l}.json'; o['yr']=json.loads(oku(f)).get('yr','') if os.path.exists(f) else ''   # misafir yorumlari: kaynak/yorumlar/olustur.js yazar, burada cevrilmez
    return json.dumps(o,ensure_ascii=False,separators=(',',':'))+'\n'
def gmetin(l,G):
    # G.en'deki her anahtar: ceviri.json (Ingilizce karsiligi) ya da form.json
    ters=dict(glnf='lnf',glnt='lnt',grq='rq',glv='lv',gvmb='vmb',geh='eh',gek='ek2',gpfn='pfn',gpfn2='pfn2',gvqn='vqn',grm='rm',gum='um',gpp='pp',gow='ow',grt='rt',grpb='rpb',grpx='rpx',grpl='rpl',gyn='yn',gpe='pe',gpx='gpx',gtu='tu',gbr='gbr',gpa='pa',gkp='pp')
    r={}
    for k in G['nl']:
        if k in ters: r[k]=FRM[l][ters[k]]
        elif k=='guk': r[k]='km'
        elif k=='ginfo': x,y=CEV['24/7 booking • Free meet & greet •'][l].rstrip(' •').split(' • '); r[k]=f"{x} • <b>{y}</b> {CEV['• Pay in the vehicle'][l]}"
        else: r[k]=CEV[G['en'][k]][l]
    return r
KONTROL={'nl':dict(kal=('Luchthaven – {} VIP-transfer','Hotels {}','Transfer {}','km','min'),merkez='Centrum'),'cs':dict(kal=('Letiště – {} VIP transfer','Hotely {}','Transfer {}','km','min'),merkez='Centrum'),'fr':dict(kal=('Aéroport – {} transfert VIP','Hôtels {}','Transfert {}','km','min'),merkez='Centre-ville')}
js=oku(f'{D}/gorunum.js'); m=re.search(r'\(function\(\)\{var G=(\{[\s\S]*?\});for\(var l in G\)',js); G=json.loads(m[1])
# arac canlidaki nl ve cs dosyalarini birebir uretebiliyor mu? uretemiyorsa en.json ya da kural degismistir: dur
# sitede sayfasi olan dilin bolge baglantilari tablo.json'dan yenilenir; karsilastirma baglantilar /en/ haline getirilerek yapilir
def duz(l,s): return re.sub(r'href=\\"(/[^"#\\]*)\\"',lambda m:'href=\\"%s\\"'%{y:e for e,y in YD[l].items()}.get(m[1],m[1]),s)
for l,K in KONTROL.items():
    ic=icerik(l,K); f=f'{D}/icerik/{l}.json'; assert duz(l,ic)==duz(l,oku(f)),'denetim: '+l; open(f,'w',encoding='utf-8').write(ic)
    g=gmetin(l,G); assert g==G[l],[(k,g[k],G[l][k]) for k in g if g[k]!=G[l][k]]
ozel=set(eks); eks.clear()   # nl/cs'de de cevrilmeyenler: otel, yer ve hesap adlari
for l,K in EK.items():
    ic=icerik(l,K); open(f'{D}/icerik/{l}.json','w',encoding='utf-8').write(ic); G[l]=gmetin(l,G)
if eks-ozel: print('CEVRILMEYEN:',sorted(eks-ozel)); sys.exit(1)
j=lambda x:json.dumps(x,ensure_ascii=False,separators=(',',':'))
js=js.replace(m[1],j(G),1)
blok='/*yeni-dil*/(function(){var E='+j([dict(d=K['dil'],o=K['once'],t=K['t']) for K in EK.values()])+',L=window.AAV_LANGS,T=window.AAV_T;if(L&&T)E.forEach(function(e){if(T[e.d.c])return;T[e.d.c]=e.t;for(var i=0;i<L.length&&L[i].c!==e.o;)i++;L.splice(i,0,e.d)})})();/*yeni-dil-son*/\n'
js=re.sub(r'/\*yeni-dil\*/[\s\S]*?/\*yeni-dil-son\*/\n','',js); js=js.replace('(function(){var G=',blok+'(function(){var G=',1)
sur=hashlib.md5(''.join(oku(f'{D}/icerik/{l}.json').rstrip('\n') for l in SIRA).encode()).hexdigest()[:8]
js,n=re.subn(r'var AAV_ICERIK="\w+";',f'var AAV_ICERIK="{sur}";',js); assert n==1
open(f'{D}/gorunum.js','w',encoding='utf-8').write(js)
ix,n=re.subn(r'gorunum\.js\?v=\w+','gorunum.js?v='+hashlib.md5(js.encode()).hexdigest()[:8],oku(f'{D}/index.html')); assert n==1
# app.js canlida yamalanir (app-gorunum/*-yeni.txt); yamalar degisince anahtari da degissin, tarayici eskisini tutmasin
yam=''.join(oku(p) for p in sorted(glob.glob(f'{D}/../*-yeni.txt'))); ix,n=re.subn(r'"app\.js\?v=\w+','"app.js?v='+hashlib.md5(yam.encode()).hexdigest()[:8],ix); assert n==1
open(f'{D}/index.html','w',encoding='utf-8').write(ix); print('tamam',list(EK),sur)
