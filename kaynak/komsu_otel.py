import json,re,sys,collections,math
import os
# Fethiye / Oludeniz / Gocek / Faralya otel listesi ureticisi -> komsu-otel/komsu-otel.js. Girdi: kaynak/veri/komsu-aday.json (Overture Maps 2026-12-16,
# CDLA-Permissive 2.0, elle ayiklanmis adaylar). norm_tr: antalya-harita deposu (betik/). Kullanim: HARITA=/yol/antalya-harita python3 kaynak/komsu_otel.py
KOK=os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
sys.path.insert(0,os.path.join(os.environ.get('HARITA',os.path.join(os.path.dirname(KOK),'antalya-harita')),'betik'));from norm_tr import norm
L=json.load(open(os.path.join(KOK,'kaynak/veri/komsu-aday.json'),encoding='utf-8'))
AT={norm(x) for x in ["Majesty Club Tuana","Club Tuana Fethiye x","Golden Life Resort & Spa Hotel","Green Anatolia Hotel","The Grand Ucel Hotel & Aquapark","The Grand Ucel Hotel","Idee Suites Fethiye","Fethiye Cumhuriyet Mah","Fethiye Tuzla Mahallesi","Relais & Châteaux","Patlangıc Hıdırlık","Fethiye Yeşil Vadi","Camp Caretta x","Faralya / Fethiye Villa White House","Hotel Letoon / Fethiye Calis beach","Urasbeachhotel","Belle Vue Hotel Pool Bar","Lovfaralya","Bohaus Lycian","Helios Güneş Campings","Defne Olive Gardens, Koca Calis/Fethiye","Lykia World Holiday Village Oludeniz Fethiye","Scape Hotel Fethiye","Liberty Hotels","MeĞRİ Bungalov","olüdeniz ayyıldız /ölüdeniz moonstar","Suncity Beach Club","Dalos Otel","Asgard Camping Kayaköy","Wings Tatil","Yavuz Selim Arapoğlu","Roome","Kampus Garden","Fethiye Best Holidays","Joy Lettings","Gocek Rentals","Orka Holidays","MG Butik Otel ilan","Titan Villa","Fethiye Kabak Vadisi","Rosary Beach","Fethiye City","TatilEvi","Kayaköy pa","Karaçulha Parkı","Otağ Kamp Alanı","Yeni Mahalle Gunlukbasi","Emekvillaları","Fethiyede Tatil Evi","Tezgahtayiz","Letoon Homes","NEHİR OTEL ilan","Smans Villas - Standard Villa","GB Holiday Villas","Hotel Garden of Eden ilan","Gurol Hotel ilan","Ozdogan A S Fethiye Subesi","Villass","F48 Kalender Apart ilan","Latcho","Fethiye Şövalye Adası","Villa.EMREs","Terrace Life Holiday Rentals","Dov"]}
DUZ={'Mr. Dim Exclusive Apart Hotel':'Mr. Dim Exclusive Apart Hotel','oludenizmanzarahotel':'Ölüdeniz Manzara Hotel','Greenpinebeachhotel':'Green Pine Beach Hotel','portvillasgocek':'Port Villas Göcek','Gocekinn Hotel':'Göcek Inn Hotel','Riversidegocek':'Riverside Göcek','ErnaHotel':'Erna Hotel','makribeachhotel':'Makri Beach Hotel','Pashambeachhotel':'Pasham Beach Hotel','hisaraquahotel':'Hisar Aqua Hotel','Bungalovparkfethiye':'Bungalov Park Fethiye','HotelLetoon Calis-Beach':'Hotel Letoon Çalış Beach','Pineyardsfethiye':'Pineyards Fethiye','Theveraresidence':'The Vera Residence','Villa nevc@n':'Villa Nevcan',
'Liberty Hotels LYKIA':'Liberty Lykia','D-Resort Gocek':'D-Resort Göcek','Ozturk Hotel, Turkey':'Öztürk Hotel','Lemon Tree Hotel Hotel':'Lemon Tree Hotel','Thebaybeachclub':'The Bay Beach Club','Ay Hotel (Göcek)':'Ay Hotel Göcek','Lykia Park Hotels - St.Nicholas Park Hotel':'Lykia Park St. Nicholas Park Hotel','Garden RÜYa Hotel FethİYe':'Garden Rüya Hotel','Club Ecrin Hotel Fethiye - Halal All Inclusive':'Club Ecrin Hotel','TO BE SOCIAL HOUSE Adults-Only Boutique Hotel':'To Be Social House Boutique Hotel','Ece Hotel Sovalye Island':'Ece Hotel Şövalye Adası','Zehra Villas Hotel':'Zehra Villas Hotel','Göcek NAZ Hotel':'Göcek Naz Hotel','Villa DanLin Hotel GÖCEK':'Villa Danlin Hotel Göcek','Karya SuİTes':'Karya Suites'}
EK={'Club Tuana Fethiye':'Majesty','Jiva Beach Resort':'Jiva','Ece Saray Marina & Resort':'Ece Saray Hotel','Yacht Classic Hotel':'Yat','Sertil Deluxe Hotel & Spa':'Sertil','Orka Cove Hotel':'Orka','Orka Sunlife':'Orka Hotel','Montebello Resort Hotel':'Montebello Deluxe','Belcekiz Beach Club':'Belcekız','Sun City Hotel & Beach Club':'Suncity','Club Hotel Meri Ölüdeniz':'Meri','Yonca Lodge':'Yonca','XO Cape Arnna':'Arnna','Sundia Exclusive by Liberty Fethiye':'Sundia','Alesta Yacht Hotel':'Alesta','Orka Boutique Hotel':'Orka','Hotel Unique':'Unique','Liberty Lykia':'Liberty Hotels Lykia Lykia World Likya','TUI BLUE Sensatori Akra Fethiye':'Barut Sensatori Akra Fethiye Residence','Club & Hotel Letoonia':'Letoonia Club','Hillside Beach Club':'Hillside Oludeniz','Sundia By Liberty Ölüdeniz':'Liberty Oludeniz','Swissotel Göcek Marina & Resort':'Swiss Otel','Rixos Premium Göcek':'Rixos Gocek','Ramada Fethiye Oludeniz':'Ramada Wyndham','D-Resort Göcek':'D Resort','Hotel Letoon Çalış Beach':''}
KIS={'ve':'ve'}
def ad(n):
    n=DUZ.get(n,n);n=re.sub(r'\s*[-–/|,(]\s*(fethiye|turkey|türkiye|ölüdeniz|oludeniz|muğla)\s*(/|,)?\s*(ölüdeniz|oludeniz|fethiye)?\)?$','',n,flags=re.I).strip(' ,-/|')
    def w(x):
        if len(x)>3 and (x.isupper() or (x.islower() and x not in('and','the','with'))):
            y=x.replace('I','ı').replace('İ','i').lower() if re.search('[ıİğüşöçĞÜŞÖÇ]',x) else x.lower()
            return y[0].replace('i','İ' if re.search('[ıİğüşöçĞÜŞÖÇ]',x) else 'I').upper()+y[1:]
        return x
    n=' '.join(w(x) for x in n.split());return n[0].upper()+n[1:]
B={'Fethiye':0,'Ölüdeniz':1,'Göcek':2,'Faralya':3};MH={'Foça':'Çalış'}
UZ=[(u[0],u[1]) for u in json.loads(re.search(r'var UZ=(\[\[.*?\]\]);',open(os.path.join(KOK,'komsu-otel/app.js'),encoding='utf-8').read(),re.S)[1])]
nz=lambda s:norm(s)
def etiket(a,b,m):
    y={0:(m+', ' if m else '')+'Fethiye / Muğla',1:(m+', ' if m else '')+'Ölüdeniz / Muğla',2:'Göcek / Muğla',3:(m or 'Faralya')+', Fethiye / Muğla'}[b];return a+' ('+y+')'
def sunucu(key,lab): # rezervasyon.php uzBulS taklidi: strtolower'li duz metin icinde en uzun yer adi
    n=re.sub(r'\s+',' ',lab.translate(str.maketrans('çÇğĞıIİöÖşŞüÜâÂîû','ccggiiioossuuaaiu')).lower());k=lambda s:s.translate(str.maketrans('çÇğĞıIİöÖşŞüÜâÂîû','ccggiiioossuuaaiu')).lower()
    u=key
    if k(u[1])not in n:return None
    for w in UZ:
        if w[1] and k(w[1]) in n and (len(w[1])>len(u[1])):u=w
    return u
o=[];gor=set();hat=[]
for x in L:
    if norm(x['ad']) in AT:continue
    a=ad(x['ad']);b=B[x['b']];m=MH.get(x['m'],x['m'])
    if b==0 and m in('Cami','Yeni'):m=''
    if b==2:a=re.sub(r'\s*,?\s*fethiye\b','',a,flags=re.I).strip()
    if b==0:a=re.sub(r'\b(ölüdeniz|oludeniz)\b','',a,flags=re.I).strip()
    k=(norm(a),b)
    if k in gor or not a:continue
    gor.add(k);o.append([a,b,m,round(x['lat'],4),round(x['lon'],4),EK.get(a,'')])
for a,b,m,la,lo,e in [('Yacht Classic Hotel',0,'Karagözler',36.6218,29.0997,''),('Alesta Yacht Hotel',0,'Karagözler',36.6222,29.1042,''),('Symbola Ölüdeniz Beach Hotel',1,'Belceğiz',36.5461,29.1273,''),('St. Nicholas Park Hotel',1,'Hisarönü',36.5665,29.1341,'Saint Nicholas')]:
    if (norm(a),b) not in gor:o.append([a,b,m,la,lo,e])
for r in o:
    key=[('Muğla','Fethiye'),('Muğla','Ölüdeniz'),('Muğla','Göcek'),None][r[1]]
    if key and sunucu(key,etiket(r[0],r[1],r[2]))!=key:hat.append((r[0],key,sunucu(key,etiket(r[0],r[1],r[2]))))
if __name__=='__main__':print(len(o),collections.Counter(r[1] for r in o),'fiyat anahtari tutmayan:',hat)
o=[r for r in o if r[0] not in {h[0] for h in hat}]
o.sort(key=lambda r:(r[1],norm(r[0])))
js='/* Fethiye, Ölüdeniz, Göcek, Faralya konaklama yerleri (rezervasyon formu araması). [ad, bölge 0 Fethiye 1 Ölüdeniz 2 Göcek 3 Faralya/Kabak, mahalle, enlem, boylam, diğer adlar].\n   Kaynak: Overture Maps Foundation (CDLA-Permissive 2.0), elle ayıklandı. Üretici: kaynak/komsu_otel.py */\nwindow.TR_KO='+json.dumps(o,ensure_ascii=False,separators=(',',':'))+';\n'
import gzip
if __name__=='__main__':open(os.path.join(KOK,'komsu-otel/komsu-otel.js'),'w',encoding='utf-8').write(js);print(len(o),len(js.encode()),len(gzip.compress(js.encode())))
