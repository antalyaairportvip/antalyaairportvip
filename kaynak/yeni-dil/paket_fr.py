"""Fransızca metin paketi. Bölge metinleri bolge_fr.txt, ana sayfa ana_fr.txt (okuyan: oku.py). « » ? ! ; : önünde kesilmez boşluk (U+00A0) vardır; kesme işareti ’ (U+2019)."""
import oku
AD='Français'; DIGER='Autres langues'; OG='fr_FR'; TRANSFER_K='Transfert'
D=oku.ana('fr',lambda b:f'Transfert aéroport d’Antalya – {b}',lambda b:f'{b} – prix du transfert depuis l’aéroport d’Antalya',lambda b:f'Transfert {b}')
BOLGE=dict(zip(oku.KODLAR,oku.MARKA)); B=oku.bolge('fr',lambda a:f'à {a}',lambda a:f'à {a}')
de=lambda a:("d’" if a[0] in 'AEIOUİIÜÖ' else 'de ')+a
adres=lambda k:f'/fr/transfert-aeroport-antalya-{k}.html'
LISTE='/fr/transferts-populaires.html'
HAVA_MENU='Aéroport'; MERKEZ_MENU='centre d’Antalya'; ANAMENU='Menu principal'; ANASAYFA='Accueil'; TRANSFERLER='Transferts'
GRUP=['Antalya et environs','Belek et Manavgat','Kemer et environs','Alanya et environs']
TUM='Toutes les zones de transfert'; FIYAT='Prix'; NEDEN='Pourquoi nous'; C_NEDEN='pourquoi'; SSS='Questions'; ILETISIM='Contact'; C_ILET='contact'; REZ='Réservation'
IPTAL='Conditions d’annulation (EN)'; GIZLI='Confidentialité et cookies (EN)'; UYG='Installer l’application'; DAHA='AUTRES DESTINATIONS'; FOTOG='Photo'
# --- bölge sayfaları
POP='Transferts populaires'; HIZMET='Transfert aéroport'; TEK=['1 à 3 passagers, aller simple','4 à 6 passagers, aller simple','7 à 11 passagers (Sprinter), aller simple']
YAKIN='À proximité'; OTELLER='hôtels'; VITO='Transfert privé en Mercedes Vito'; KIRINTI='Fil d’Ariane'
MESAFE='Distance'; MESAFE2='Distance de l’aéroport'; SURE='Durée estimée'; Y13='1–3 passagers'; Y46='4–6 passagers'; Y1346='1–3 / 4–6 passagers'
REZ_SIMDI='Réserver'; WAYAZ='Écrire sur WhatsApp'; CT='Réserver le transfert'; C1='Réservation'; GEZ='À voir dans les environs'; SURE_H='Durée du trajet et distance'
HNOT='Les noms d’hôtels servent uniquement de repères pour la zone ; nous n’avons pas de lien officiel avec ces hôtels. Si votre hôtel n’est pas dans la liste, écrivez son nom ou son adresse dans le champ « Vers (destination) » du formulaire.'
DAKIKA='La réservation avec le formulaire ci-dessus prend quelques minutes.'; TH=['Passagers','Aller simple','Aller-retour (2 transferts)']
TD=['1–3 passagers (Mercedes Vito)','4–6 passagers (Mercedes Vito)','7–11 passagers (Mercedes Sprinter)']
SSS_H='Questions fréquentes'; YAKIN_H='Transferts à proximité'; ONEMLI='L’essentiel'; KISACA='En bref'; BOLGE_DT='Zone'; ODEME='Paiement'; ODEME2='Au chauffeur, dans le véhicule'
KISACA_AD=lambda ad:f'{ad} en bref'
IY=lambda k,g:'Transfert centre d’Antalya' if k=='centrum' else f"Transfert {g['ad']}"
h1=lambda g:f"Transfert de l’aéroport d’Antalya {g['do']}"
FOTO={'alanya':'Alanya – la Tour Rouge et les remparts au-dessus de la baie','avsallar':'Plage de sable d’Avsallar','belek':'Belek – parc à thème The Land of Legends','kemer':'Kemer – la tour de l’horloge et les monts Taurus','kundu':'Kundu – hôtels et plage vus d’en haut','lara':'Plage et hôtels de Lara','side':'Side – ruines du temple d’Apollon au coucher du soleil','centrum':'Antalya – le vieux port de Kaleiçi'}
def metin(k,g,c,km,dk,a,b6,sp,a2,ca,fark):
    do,w=g['do'],g['w']; ve=lambda x:'vers le centre d’Antalya' if x['do'].startswith('au ') else 'vers '+x['ad']; v=ve(g); cv=ve(c); mrk=k=='centrum'; dkm=f'{dk} minutes'
    TIT='Transfert aéroport – centre d’Antalya : prix et durée' if mrk else f"Transfert aéroport Antalya – {g['ad']} : prix et durée"
    bas='Transfert privé de l’aéroport au centre d’Antalya' if mrk else f'Transfert privé de l’aéroport d’Antalya {do}'
    DES=f'{bas} : {km} km, env. {dk} min. Prix fixe par véhicule, accueil gratuit, paiement au chauffeur. TÜRSAB 13848.'
    if len(DES)>160: DES=DES.replace(' TÜRSAB 13848.','')
    hv='de l’aéroport' if mrk else 'de l’aéroport d’Antalya'
    cev='Oui.' if fark==0 else 'Presque.' if fark<=150 else 'Non.'
    cc=(f'Pour 1 à 3 passagers, un aller simple coûte {a} vers les deux destinations.' if fark==0 else f"Pour 1 à 3 passagers, un aller simple coûte {a} {v} et {ca} {cv}.")
    FAQ=[(f'Combien coûte un transfert {hv} {do} ?',f'Un aller simple {v} coûte {a} pour 1 à 3 passagers, {b6} pour 4 à 6 passagers et {sp} pour 7 à 11 passagers (Mercedes Sprinter). Le prix vaut pour le véhicule entier et il est le même dans les deux sens ; il peut varier légèrement selon l’adresse exacte. Le formulaire affiche aussi le prix en euros.'),
    (f'Combien de temps dure le trajet {hv} {do} ?',f'La distance est d’environ {km} km et le trajet dure à peu près {dkm}. La durée dépend de la circulation, de la saison et de la météo.'),
    (f"Un transfert {v} coûte-t-il le même prix qu’un transfert {cv} ?",f'{cev} {cc} Le prix dépend de la distance entre l’aéroport et votre adresse ; le montant exact s’affiche dès que vous choisissez l’adresse dans le formulaire.'),
    ('Puis-je réserver l’aller et le retour en une seule fois ?',f'Oui, cochez « Aller-retour » dans le formulaire. Ce sont deux transferts distincts, et vous payez chacun au chauffeur le jour même. Pour 1 à 3 passagers, l’aller-retour {v} coûte {a2} au total.'),
    (f'Comment réserver un transfert {v} ?','Dans les champs « De (lieu de prise en charge) » et « Vers (destination) », écrivez l’aéroport et l’hôtel ou l’adresse, puis choisissez-les dans la liste ; le prix s’affiche aussitôt. Remplissez ensuite vos coordonnées et envoyez le formulaire. Vous recevez le bon de réservation (PDF) par e-mail.'),
    ('Que faire si mon hôtel ou mon adresse n’est pas dans la liste ?','Écrivez le nom de la rue, du quartier ou d’un lieu connu à proximité et choisissez-le dans la liste. Nous calculons le prix jusque-là. Indiquez le numéro ou le nom de la villa dans les détails de l’adresse ; si besoin, nous vous demanderons la position sur WhatsApp.'),
    ('Que se passe-t-il si mon vol est retardé ou si mes plans changent ?','Nous suivons l’heure d’atterrissage grâce au numéro de vol et, en cas de retard, l’attente est gratuite. Si vous annulez au moins 24 heures avant le transfert, le montant payé est remboursé en totalité ; à moins de 24 heures, 50 % est remboursé. Si vous annulez moins de 4 heures avant ou si vous ne vous présentez pas, aucun remboursement n’est possible. Prévenez-nous au plus vite sur WhatsApp de toute modification ou annulation.')]
    return dict(tit=TIT,des=DES,faq=FAQ,h1='Transfert de l’aéroport au centre d’Antalya' if mrk else h1(g),h2='En voiture privée de l’aéroport au centre-ville' if mrk else f"En voiture privée de l’aéroport d’Antalya {do}",
     otel=(f'Quels hôtels desservons-nous {w} ?',f'Depuis l’aéroport d’Antalya, nous conduisons nos clients dans les hôtels situés {w}, mais aussi dans des appartements, des pensions et à des adresses privées. Voici quelques exemples ; tous les hôtels de la zone ne figurent pas dans la liste.'),
     adres=(f'À n’importe quelle adresse {w}',f'Depuis l’aéroport d’Antalya, nous conduisons nos clients dans les hôtels, maisons et appartements situés {w}. Écrivez dans le formulaire le nom de l’hôtel, de la résidence ou de la rue. Voici des exemples d’hôtels dans les localités voisines.'),
     fig=f"{g['ad']}, à environ {dkm} de voiture de l’aéroport d’Antalya",vito=f'Mercedes Vito – transfert privé {hv} {do}',
     giris=f'Antalya Airport VIP vous conduit en voiture privée {hv} (AYT) {do}, et retour. Le véhicule est réservé rien que pour vous : aucun autre passager ne monte à bord et nous ne nous arrêtons pas dans d’autres hôtels.',
     sure=f"{hv[0].upper()+hv[1:]} {do}, il y a environ <strong>{km} km</strong> et le trajet dure à peu près <strong>{dkm}</strong>. La durée dépend de la circulation, de la saison et de la météo.",
     fiyat_h=f'Prix du transfert {v}',tablo='Les prix valent pour le véhicule entier et sont les mêmes de l’aéroport à l’hôtel et de l’hôtel à l’aéroport. '+('Le tableau indique les prix jusqu’au centre-ville' if mrk else f"Le tableau indique les prix jusqu’au centre {de(g['ad'])}")+' ; le formulaire calcule le montant exact pour votre adresse. Vous payez chaque transfert au chauffeur, dans le véhicule.')
# --- liste sayfası
LTIT='Transferts aéroport d’Antalya – prix pour 48 zones'
LDES='Transferts privés de l’aéroport d’Antalya à Lara, Belek, Kemer, Side, Alanya, Kaş et ailleurs : 48 zones avec distance, durée et prix par véhicule.'
LGRUP={'Antalya City Centre and Surroundings':'Antalya – centre et environs','Belek and Serik':'Belek et Serik','Kemer and Surroundings':'Kemer et environs','Taurus Mountains and Highland Towns':'Localités des monts Taurus',
 'Side and Manavgat':'Side et Manavgat','Alanya and Surroundings':'Alanya et environs','Lycian Coast – from Olympos to Kaş':'Côte lycienne – d’Olympos à Kaş'}
LAD='Transferts depuis l’aéroport d’Antalya'; LH1='Transferts populaires depuis l’aéroport d’Antalya'
LLEAD='Transferts privés entre l’aéroport d’Antalya (AYT) et 48 zones, de Lara à Alanya et de Kemer à Kaş. Choisissez une localité pour voir la distance, la durée estimée, les prix et les hôtels.'
LMETIN='''<h2>De quoi dépend le prix d’un transfert ?</h2>
<p>Nous calculons le prix d’après la distance réelle entre l’aéroport et votre adresse. Sur les routes sinueuses vers Kemer et en montagne, un petit supplément s’ajoute selon la distance ; il est déjà compris dans les prix affichés. Les prix des cartes valent jusqu’au centre de la localité, séparément pour 1 à 3 et 4 à 6 passagers ; les groupes de 7 à 11 personnes voyagent en Mercedes Sprinter. De l’aéroport à l’hôtel ou de l’hôtel à l’aéroport, vous payez le même prix.</p>
<p>Un aller-retour comprend deux transferts distincts, que vous payez au chauffeur, chacun le jour même. Si votre vol est retardé, l’attente est gratuite.</p>
<h2>Comment voir le prix pour mon adresse ?</h2>
<p>Dans les champs « De (lieu de prise en charge) » et « Vers (destination) » du formulaire, écrivez l’aéroport et le nom de l’hôtel, de la résidence ou du quartier, puis choisissez-les dans la liste ; le prix exact s’affiche aussitôt. Vous pouvez aussi voir le prix d’un trajet entre deux localités, par exemple de Lara à Kemer. Si votre adresse n’est pas dans la liste, écrivez le nom de la rue, du quartier ou du village.</p>
<p>Les durées et les distances sont indicatives et dépendent de la circulation, de la saison et de la météo.</p>'''
