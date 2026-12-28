"""Litvanca metin paketi. Bölge metinleri bolge_lt.txt (yer adları Litvanca ekli: @kod|ad|į …|… -e/-oje), ana sayfa ana_lt.txt (okuyan: oku.py).
YER_KIRIL: menü ve kartlarda yer adı bölge metninden alınır (Belekas, Sidė, Alanija); adresler Latin."""
import oku
AD='Lietuvių'; DIGER='Kitos kalbos'; OG='lt_LT'; IL='Antalija'; YER_KIRIL=True; TR_IY=True
B=oku.bolge('lt',lambda a:f'į {a}',lambda a:a)
_Y={m:B[k]['ad'] for m,k in zip(oku.MARKA,oku.KODLAR)}
D=oku.ana('lt',lambda b:f'Antalijos oro uostas – {b}',lambda b:f'{b} – pervežimo iš Antalijos oro uosto kaina',lambda b:f'Pervežimas: {b}',_Y)
D.update(_Y)
for _m,_k in zip(oku.MARKA,oku.KODLAR): D[f'{_m} Hotels']=D[f'{_m} Transfer']=f"Pervežimas {B[_k]['do']}"; D[f'{_m} Hotels →']=D[f'{_m} Hotels']+' →'
BOLGE=dict(zip(oku.KODLAR,oku.MARKA))
adres=lambda k:f'/lt/pervezimas-antalijos-oro-uostas-{k}.html'
LISTE='/lt/populiarus-pervezimai.html'
HAVA_MENU='Oro uostas'; MERKEZ_MENU='Antalijos centras'; ANAMENU='Pagrindinis meniu'; ANASAYFA='Pradžia'; TRANSFERLER='Pervežimai'
GRUP=['Antalija ir apylinkės','Belekas ir Manavgatas','Kemeras ir apylinkės','Alanija ir apylinkės']
TUM='Visos pervežimo kryptys'; FIYAT='Kainos'; NEDEN='Kodėl mes'; C_NEDEN='kodel'; SSS='Klausimai'; ILETISIM='Kontaktai'; C_ILET='kontaktai'; REZ='Rezervacija'
IPTAL='Atšaukimo sąlygos (EN)'; GIZLI='Privatumas ir slapukai (EN)'; UYG='Įdiegti programėlę'; DAHA='KITOS VIETOVĖS'; FOTOG='Nuotrauka'
# --- bölge sayfaları
POP='Populiarūs pervežimai'; HIZMET='Pervežimas iš oro uosto'; TEK=['1–3 keleiviai, į vieną pusę','4–6 keleiviai, į vieną pusę','7–11 keleivių (Sprinter), į vieną pusę']
YAKIN='Netoliese'; OTELLER='viešbučiai'; VITO='Privatus pervežimas „Mercedes Vito“'; KIRINTI='Naršymo kelias'
MESAFE='Atstumas'; MESAFE2='Atstumas nuo oro uosto'; SURE='Kelionės laikas'; Y13='1–3 keleiviai'; Y46='4–6 keleiviai'; Y1346='1–3 / 4–6 keleiviai'
REZ_SIMDI='Rezervuoti'; WAYAZ='Rašyti per „WhatsApp“'; CT='Rezervuokite pervežimą'; C1='Rezervacija'; GEZ='Ką pamatyti netoliese'; SURE_H='Kelionės laikas ir atstumas'
HNOT='Viešbučių pavadinimai padeda tik orientuotis vietovėje; oficialių ryšių su šiais viešbučiais neturime. Jei jūsų viešbučio sąraše nėra, įrašykite jo pavadinimą arba adresą formos laukelyje „Į kur (kelionės tikslas)“.'
DAKIKA='Rezervacija per aukščiau esančią formą užtrunka kelias minutes.'; TH=['Keleiviai','Į vieną pusę','Pirmyn ir atgal (2 pervežimai)']
TD=['1–3 keleiviai (Mercedes Vito)','4–6 keleiviai (Mercedes Vito)','7–11 keleivių (Mercedes Sprinter)']
SSS_H='Dažni klausimai'; YAKIN_H='Pervežimai į gretimas vietoves'; ONEMLI='Svarbiausia informacija'; KISACA='Trumpai'; BOLGE_DT='Vietovė'; ODEME='Mokėjimas'; ODEME2='Vairuotojui automobilyje'
KISACA_AD=lambda ad:f'{ad}: trumpai apie vietovę'
IY=lambda k,g:f"Pervežimas {g['do']}"
h1=lambda g:f"Pervežimas iš Antalijos oro uosto {g['do']}"
FOTO={'alanya':'Alanija – Raudonasis bokštas ir pilies sienos virš įlankos','avsallar':'Smėlio paplūdimys Avsallare','belek':'Belekas – pramogų parkas „The Land of Legends“','kemer':'Kemeras – laikrodžio bokštas ir Tauro kalnai','kundu':'Kundu – viešbučiai ir paplūdimys iš viršaus','lara':'Paplūdimys ir viešbučiai Laroje','side':'Sidė – Apolono šventyklos griuvėsiai saulei leidžiantis','centrum':'Antalija – senasis uostas Kaleiçi'}
def dakika(n,hal=0):
    """1, 21, 31 minutė; 2–9, 22–29 minutės; 10–20, 30, 40 minučių.  hal=1: galininkas (trunka …): minutę / minutes / minučių"""
    x=int(n); b,o=x%10,x%100
    return f"{n} "+('minučių' if b==0 or 10<o<20 else ('minutę' if hal else 'minutė') if b==1 else ('minutes' if hal else 'minutės'))
def metin(k,g,c,km,dk,a,b6,sp,a2,ca,fark):
    do,w=g['do'],g['w']; mrk=k=='centrum'; dkm=dakika(dk,1)
    ayt='iš oro uosto į Antalijos centrą' if mrk else f'iš Antalijos oro uosto {do}'
    TIT='Pervežimas iš oro uosto į Antalijos centrą – kaina, laikas' if mrk else f'Pervežimas iš Antalijos oro uosto {do} – kaina, laikas'
    if len(TIT)>60: TIT=f'Pervežimas iš Antalijos oro uosto {do} – kaina'
    DES=f'Privatus pervežimas {ayt}: {km} km, apie {dk} min. Fiksuota automobilio kaina, nemokamas pasitikimas, mokate vairuotojui. TÜRSAB 13848.'
    if len(DES)>160: DES=DES.replace(' TÜRSAB 13848.','')
    cev='Taip.' if fark==0 else 'Beveik.' if fark<=150 else 'Ne.'
    cc=(f'1–3 keleiviams kelionė į vieną pusę į bet kurią iš šių vietovių kainuoja {a}.' if fark==0 else f"1–3 keleiviams kelionė {do} (į vieną pusę) kainuoja {a}, o {c['do']} – {ca}.")
    FAQ=[(f'Kiek kainuoja pervežimas {ayt}?',f'Kelionė {do} (į vieną pusę) kainuoja {a} 1–3 keleiviams, {b6} 4–6 keleiviams ir {sp} 7–11 keleivių grupei („Mercedes Sprinter“). Kaina nurodyta už visą automobilį ir abiem kryptimis yra vienoda; pagal tikslų adresą ji gali šiek tiek skirtis. Formoje kainą matote ir eurais.'),
    (f'Kiek laiko trunka kelionė {ayt}?',f'Atstumas yra apie {km} km, o kelionė trunka maždaug {dkm}. Kelionės laikas priklauso nuo eismo, sezono ir oro.'),
    (f"Ar pervežimas {do} kainuoja tiek pat, kiek {c['do']}?",f'{cev} {cc} Kaina priklauso nuo atstumo tarp oro uosto ir jūsų adreso; tikslią sumą pamatysite iš karto, kai formoje pasirinksite adresą.'),
    ('Ar galiu iš karto rezervuoti kelionę pirmyn ir atgal?',f'Taip, formoje pažymėkite „Pirmyn ir atgal“. Tai du atskiri pervežimai, ir už kiekvieną mokate vairuotojui kelionės dieną. 1–3 keleiviams kelionė {do} ir atgal iš viso kainuoja {a2}.'),
    (f'Kaip rezervuoti pervežimą {do}?','Laukeliuose „Iš kur (paėmimo vieta)“ ir „Į kur (kelionės tikslas)“ įrašykite oro uostą ir viešbutį arba adresą ir pasirinkite juos iš sąrašo; kaina pasirodys iš karto. Tada užpildykite savo duomenis ir išsiųskite formą. Rezervacijos vaučerį (PDF) gausite el. paštu.'),
    ('Ką daryti, jei mano viešbučio ar adreso sąraše nėra?','Įrašykite gatvės, rajono ar žinomos netoliese esančios vietos pavadinimą ir pasirinkite jį iš sąrašo. Kainą apskaičiuosime iki tos vietos. Namo numerį ar vilos pavadinimą nurodykite adreso informacijoje; prireikus per „WhatsApp“ paprašysime atsiųsti vietą.'),
    ('Kas, jei skrydis vėluoja arba pasikeičia mano planai?','Nusileidimo laiką stebime pagal skrydžio numerį, o skrydžiui vėluojant laukiame nemokamai. Jei rezervaciją atšaukiate likus ne mažiau kaip 24 valandoms iki pervežimo, grąžiname visą sumokėtą sumą; likus mažiau kaip 24 valandoms, grąžiname 50 %. Jei atšaukiate likus mažiau kaip 4 valandoms arba neatvykstate, suma negrąžinama. Apie kiekvieną pakeitimą ar atšaukimą kuo greičiau praneškite per „WhatsApp“.')]
    return dict(tit=TIT,des=DES,faq=FAQ,h1='Pervežimas iš oro uosto į Antalijos centrą' if mrk else h1(g),h2='Privačiu automobiliu iš oro uosto į miesto centrą' if mrk else f"Privačiu automobiliu iš Antalijos oro uosto {do}",
     otel=(f'Į kuriuos viešbučius {w} vežame?',f'Iš Antalijos oro uosto vežame svečius į viešbučius {w}, taip pat į apartamentus, svečių namus ir privačiais adresais. Žemiau rasite kelis pavyzdžius; sąraše nėra visų vietovės viešbučių.'),
     adres=(f'Bet kuriuo adresu {w}',f'Iš Antalijos oro uosto vežame svečius į viešbučius, namus ir butus {w}. Formoje įrašykite viešbučio, gyvenamojo komplekso arba gatvės pavadinimą. Žemiau rasite viešbučių gretimose vietovėse pavyzdžių.'),
     fig=f"{g['ad']}: apie {dakika(dk)} automobiliu nuo Antalijos oro uosto",vito=f'„Mercedes Vito“ – privatus pervežimas {ayt}',
     giris=f'„Antalya Airport VIP“ privačiu automobiliu nuveš jus {ayt.replace("oro uosto","oro uosto (AYT)")} ir atgal. Automobilis rezervuotas tik jums: kitų keleivių neįlaipiname ir prie kitų viešbučių nestojame.',
     sure=f"{ayt[0].upper()+ayt[1:]} yra apie <strong>{km} km</strong>, o kelionė trunka maždaug <strong>{dkm}</strong>. Kelionės laikas priklauso nuo eismo, sezono ir oro.",
     fiyat_h=f'Pervežimo {do} kainos',tablo='Kainos nurodytos už visą automobilį ir yra vienodos iš oro uosto į viešbutį ir iš viešbučio į oro uostą. '+('Lentelėje pateiktos kainos iki miesto centro' if mrk else f"Lentelėje pateiktos kainos iki vietovės ({g['ad']}) centro")+'; tikslią sumą iki jūsų adreso apskaičiuos forma. Už kiekvieną pervežimą mokate vairuotojui automobilyje.')
# --- liste sayfası
LTIT='Pervežimai iš Antalijos oro uosto – kainos į 48 vietoves'
LDES='Privatūs pervežimai iš Antalijos oro uosto į Larą, Beleką, Kemerą, Sidę, Alaniją, Kaşą ir kitur: 48 vietovės su atstumu, kelionės laiku ir kaina.'
LGRUP={'Antalya City Centre and Surroundings':'Antalija – centras ir apylinkės','Belek and Serik':'Belekas ir Serikas','Kemer and Surroundings':'Kemeras ir apylinkės','Taurus Mountains and Highland Towns':'Tauro kalnų miesteliai',
 'Side and Manavgat':'Sidė ir Manavgatas','Alanya and Surroundings':'Alanija ir apylinkės','Lycian Coast – from Olympos to Kaş':'Likijos pakrantė – nuo Olymposo iki Kaşo'}
LAD='Pervežimai iš Antalijos oro uosto'; LH1='Populiarūs pervežimai iš Antalijos oro uosto'
LLEAD='Privatūs pervežimai tarp Antalijos oro uosto (AYT) ir 48 vietovių – nuo Laros iki Alanijos ir nuo Kemero iki Kaşo. Pasirinkite vietovę ir pamatysite atstumą, apytikslį kelionės laiką, kainas ir viešbučius.'
LMETIN='''<h2>Nuo ko priklauso pervežimo kaina?</h2>
<p>Kainą skaičiuojame pagal tikrąjį atstumą tarp oro uosto ir jūsų adreso. Vingiuotuose keliuose į Kemerą ir kalnuose pagal atstumą pridedama nedidelė priemoka; į nurodytas kainas ji jau įskaičiuota. Kortelėse pateiktos kainos galioja iki vietovės centro, atskirai 1–3 ir 4–6 keleiviams; 7–11 žmonių grupės važiuoja „Mercedes Sprinter“. Iš oro uosto į viešbutį ir iš viešbučio į oro uostą mokate tiek pat.</p>
<p>Kelionė pirmyn ir atgal – tai du atskiri pervežimai, ir už kiekvieną mokate vairuotojui kelionės dieną. Jei skrydis vėluoja, laukiame nemokamai.</p>
<h2>Kaip sužinoti kainą iki mano adreso?</h2>
<p>Formos laukeliuose „Iš kur (paėmimo vieta)“ ir „Į kur (kelionės tikslas)“ įrašykite oro uostą ir viešbučio, komplekso ar rajono pavadinimą ir pasirinkite juos iš sąrašo; tiksli kaina pasirodys iš karto. Taip pat sužinosite ir kelionės tarp dviejų vietovių kainą, pavyzdžiui, iš Laros į Kemerą. Jei jūsų adreso sąraše nėra, įrašykite gatvės, rajono ar kaimo pavadinimą.</p>
<p>Kelionės laikas ir atstumai yra apytiksliai ir priklauso nuo eismo, sezono ir oro.</p>'''
