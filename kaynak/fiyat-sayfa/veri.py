"""fiyat-sayfa/aav-fiyat-veri.php ureticisi: 48 bolge (ad -> harita kimligi) + 14 dilde "X ile Y arasinda fiyat farki var mi?" sorusunun cevap kaliplari.
Kullanim: python3 kaynak/fiyat-sayfa/veri.py CANLI_KOPYA   (CANLI_KOPYA = public_html kopyasi; her cumle oradaki sayfayla bayt bayt karsilastirilir, tutmazsa durur)
Yeni bir dil eklenince DIL listesine kodu yaz, betigi calistir; paket_XX.py'deki metin() kullanilir."""
import re,os,sys,json,html,importlib
KLS=os.path.dirname(os.path.abspath(__file__)); KOK=os.path.join(KLS,'..','..'); sys.path.insert(0,os.path.join(KOK,'kaynak','yeni-dil'))
C=sys.argv[1]; YENI='pl nl uk ro cs fr lt sv hu it'.split(); ANA={'tr':'','en':'en','de':'de','ru':'ru'}
R=json.loads(re.search(r'var R=(\[\[.*?\]\]);',open(f'{C}/assets/data.js',encoding='utf-8').read(),re.S)[1])
BOLGE={r[0]:r[1] for r in R}; assert len(BOLGE)==48
PR=re.compile(r'(\d{1,3}(?:\.\d{3})+|\d{3,5}) TL')
SON={'tr':' Fiyat, havalimanı ile adresiniz','en':' The fare is based','de':' Der Preis richtet','ru':' Цена зависит от'}
def ana(l,q):   # tr/en/de/ru: ad cifti sorudan; (esit, farkli)
    x,y=re.fullmatch({'tr':r'(.*) ile (.*) arasında fiyat farkı var mı\?','en':r'Is there a price difference between (.*) and (.*)\?','de':r'Gibt es einen Preisunterschied zwischen (.*) und (.*)\?','ru':r'Есть ли разница в цене между (.*) и (.*)\?'}[l],q).groups()
    return {'tr':(f'{x} ve {y} için 1–3 kişilik tek yön fiyat aynıdır: {{a}}.',f'{x} için 1–3 kişilik tek yön fiyat {{a}}, {y} için {{c}}’dir.'),
     'en':(f'For {x} and {y} the one-way price for 1–3 passengers is the same: {{a}}.',f'The one-way price for 1–3 passengers is {{a}} for {x} and {{c}} for {y}.'),
     'de':(f'Für {x} und {y} ist der einfache Preis für 1–3 Personen gleich: {{a}}.',f'Der einfache Preis für 1–3 Personen beträgt für {x} {{a}}, für {y} {{c}}.'),
     'ru':(f'Для направлений {x} и {y} цена в одну сторону для 1–3 пассажиров одинакова: {{a}}.',f'Цена в одну сторону для 1–3 пассажиров: {x} — {{a}}, {y} — {{c}}.')}[l],y
def oku(d):
    for f in sorted(os.listdir(f'{C}/{d}')):
        if not f.endswith('.html'): continue
        s=open(f'{C}/{d}/{f}',encoding='utf-8').read(); m=re.search(r'data-fb="([^"]*)" data-fk="p13x2"',s)
        if m: yield f,m[1],s
def sss(s):
    b=re.sub(r'<(script|style)\b.*?</\1>','',s,flags=re.S).partition('<body')[2]
    return [(m[1],re.sub(r'</?span[^>]*>','',m[2])) for m in re.finditer(r'<summary>(.*?)</summary>\s*<p>(.*?)</p>',b,re.S)]
KARS={}; say=0
# en sayfasi: karsilastirilan bolge (tum dillerde ayni)
AD={'Antalya City Centre':'Şehir İçi','Antalya Stadtzentrum':'Şehir İçi','Olympos':'Olimpos','Titreyengöl':'Titreyen Göl'}
CIFT={}; ENDOSYA={}
for f,M,s in oku('en'):
    for q,a in sss(s):
        if q.startswith('Is there a price difference between '): y=html.unescape(ana('en',q)[1]); CIFT[M]=AD.get(y,y); assert CIFT[M] in BOLGE,(M,y)
    ENDOSYA[re.search(r'antalya-airport-(.*)-transfer',f)[1]]=M
assert len(CIFT)==48
def kontrol(l,M,s,q,uc,son):   # sayfadaki cevap bu uc kaliptan biriyle bayt bayt ayni mi (fiyatlar haric); JSON-LD'de de ayni metin var mi
    c=[a for x,a in sss(s) if x==q]; assert len(c)==1,(l,M,q)
    n=lambda t:PR.sub('#',t); assert c[0].endswith(son),(l,M,c[0]); g=n(c[0])
    assert g in [u.replace('{a}','#').replace('{c}','#')+son for u in uc],(l,M,c[0],uc)
    j=lambda t:json.dumps(html.unescape(t),ensure_ascii=False)[1:-1]
    assert n(s).count('"'+j(q)+'"')==1 and n(s).count('"'+j(g)+'"')==1,(l,M,'json-ld')
for l,d in ANA.items():
    K=KARS[l]={}
    for f,M,s in oku(d):
        for q,a in sss(s):
            try: (es,fa),y=ana(l,q)
            except AttributeError: continue
            son=a[a.index(SON[l]):]; kontrol(l,M,s,q,(es,fa,fa),son); K[M]=(q,CIFT[M],es+son,fa+son,fa+son); say+=1
    assert len(K)==48,(l,len(K))
for l in YENI:
    P=importlib.import_module('paket_'+l); K=KARS[l]={}; F={M:s for f,M,s in oku(l)}; assert len(F)==48
    ters={v:k for k,v in ENDOSYA.items()}; ters['Şehir İçi']='centrum'
    for M,s in F.items():
        k=ters[M]; c=ters[CIFT[M]]; g=P.B[k]; km,dk='1','30'
        m=[P.metin(k,g,P.B[c],km,30,'{a}','{b}','{s}','{t}','{c}',x)['faq'] for x in (0,100,1000)]
        i=[i for i in range(len(m[0])) if '{c}' in m[1][i][1]]; assert len(i)==1,(l,M); i=i[0]
        q=html.escape(m[0][i][0],quote=False); uc=[html.escape(x[i][1],quote=False) for x in m]; kontrol(l,M,s,q,uc,''); K[M]=(q,CIFT[M],*uc); say+=1
def p(x): return "'"+x.replace('\\','\\\\').replace("'","\\'")+"'"
o=["<?php","// OTOMATIK URETILDI: kaynak/fiyat-sayfa/veri.py (elle degistirmeyin). aav-fiyat-sayfa.php kullanir; tarayicida acilinca bos sayfadir.",
 "// bolge: sayfadaki ad => harita kimligi. kars: dil => bolge => (soru, karsilastirilan bolge, fiyat ayniysa, fark 150 TL'ye kadarsa, fark daha buyukse).","return array(","'bolge' => array("]
o+=[f"  {p(a)} => {p(b)}," for a,b in BOLGE.items()]+["),","'kars' => array("]
for l,K in KARS.items(): o+=[f"{p(l)} => array("]+[f"  {p(M)} => array({', '.join(p(x) for x in v)})," for M,v in sorted(K.items())]+["),"]
o+=["));",""]
open(f'{KOK}/fiyat-sayfa/aav-fiyat-veri.php','w',encoding='utf-8').write('\n'.join(o)); print('tamam:',len(KARS),'dil,',say,'cumle sayfayla birebir')
