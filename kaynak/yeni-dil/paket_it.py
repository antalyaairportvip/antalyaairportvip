"""İtalyanca metin paketi. Bölge metinleri bolge_it.txt, ana sayfa ana_it.txt (okuyan: oku.py). Misafire "tu" denir; kesme işareti ’ (U+2019), a + A… = "ad"."""
import oku
AD='Italiano'; DIGER='Altre lingue'; OG='it_IT'; TRANSFER_K='Transfer'
D=oku.ana('it',lambda b:f'Transfer aeroporto di Antalya – {b}',lambda b:f'{b} – prezzo del transfer dall’aeroporto di Antalya',lambda b:f'Transfer {b}')
BOLGE=dict(zip(oku.KODLAR,oku.MARKA)); A_=lambda a:('ad ' if a[0]=='A' else 'a ')+a; B=oku.bolge('it',A_,A_)
adres=lambda k:f'/it/transfer-aeroporto-antalya-{k}.html'
LISTE='/it/transfer-popolari.html'
HAVA_MENU='Aeroporto'; MERKEZ_MENU='centro di Antalya'; ANAMENU='Menu principale'; ANASAYFA='Home'; TRANSFERLER='Transfer'
GRUP=['Antalya e dintorni','Belek e Manavgat','Kemer e dintorni','Alanya e dintorni']
TUM='Tutte le zone dei transfer'; FIYAT='Prezzi'; NEDEN='Perché noi'; C_NEDEN='perche'; SSS='Domande'; ILETISIM='Contatti'; C_ILET='contatti'; REZ='Prenotazione'
IPTAL='Condizioni di cancellazione (EN)'; GIZLI='Privacy e cookie (EN)'; UYG='Installa l’app'; DAHA='ALTRE DESTINAZIONI'; FOTOG='Foto'
# --- bölge sayfaları
POP='Transfer popolari'; HIZMET='Transfer aeroportuale'; TEK=['1–3 passeggeri, sola andata','4–6 passeggeri, sola andata','7–11 passeggeri (Sprinter), sola andata']
YAKIN='Nelle vicinanze'; OTELLER='hotel'; VITO='Transfer privato in Mercedes Vito'; KIRINTI='Percorso di navigazione'
MESAFE='Distanza'; MESAFE2='Distanza dall’aeroporto'; SURE='Durata stimata'; Y13='1–3 passeggeri'; Y46='4–6 passeggeri'; Y1346='1–3 / 4–6 passeggeri'
REZ_SIMDI='Prenota'; WAYAZ='Scrivi su WhatsApp'; CT='Prenota il transfer'; C1='Prenotazione'; GEZ='Cosa vedere nei dintorni'; SURE_H='Durata del viaggio e distanza'
HNOT='I nomi degli hotel servono solo come riferimento per la zona; non abbiamo alcun legame ufficiale con questi hotel. Se il tuo hotel non è nell’elenco, scrivi il nome o l’indirizzo nel campo «A (destinazione)» del modulo.'
DAKIKA='Prenotare con il modulo qui sopra richiede pochi minuti.'; TH=['Passeggeri','Sola andata','Andata e ritorno (2 transfer)']
TD=['1–3 passeggeri (Mercedes Vito)','4–6 passeggeri (Mercedes Vito)','7–11 passeggeri (Mercedes Sprinter)']
SSS_H='Domande frequenti'; YAKIN_H='Transfer nelle vicinanze'; ONEMLI='Le informazioni principali'; KISACA='In breve'; BOLGE_DT='Zona'; ODEME='Pagamento'; ODEME2='All’autista, in auto'
KISACA_AD=lambda ad:f'{ad} in breve'
IY=lambda k,g:'Transfer centro di Antalya' if k=='centrum' else f"Transfer {g['ad']}"
h1=lambda g:f"Transfer dall’aeroporto di Antalya {g['do']}"
FOTO={'alanya':'Alanya – la Torre Rossa e le mura sopra la baia','avsallar':'Spiaggia di sabbia di Avsallar','belek':'Belek – parco divertimenti The Land of Legends','kemer':'Kemer – la torre dell’orologio e i monti Tauri','kundu':'Kundu – hotel e spiaggia visti dall’alto','lara':'Spiaggia e hotel di Lara','side':'Side – rovine del tempio di Apollo al tramonto','centrum':'Antalya – il porto antico di Kaleiçi'}
def metin(k,g,c,km,dk,a,b6,sp,a2,ca,fark):
    do,w=g['do'],g['w']; ve=lambda x:'per il centro di Antalya' if x['do'].startswith('al ') else 'per '+x['ad']; v=ve(g); cv=ve(c); mrk=k=='centrum'; dkm=f'{dk} minuti'
    TIT='Transfer aeroporto – centro di Antalya: prezzi e durata' if mrk else f"Transfer aeroporto Antalya – {g['ad']}: prezzi e durata"
    bas='Transfer privato dall’aeroporto al centro di Antalya' if mrk else f'Transfer privato dall’aeroporto di Antalya {do}'
    DES=f'{bas}: {km} km, circa {dk} min. Prezzo fisso per veicolo, accoglienza gratuita, paghi in auto. TÜRSAB 13848.'
    if len(DES)>160: DES=DES.replace(' TÜRSAB 13848.','')
    hv='dall’aeroporto' if mrk else 'dall’aeroporto di Antalya'
    cev='Sì.' if fark==0 else 'Quasi.' if fark<=150 else 'No.'
    cc=(f'Per 1–3 passeggeri la sola andata costa {a} per entrambe le destinazioni.' if fark==0 else f'Per 1–3 passeggeri la sola andata costa {a} {v} e {ca} {cv}.')
    FAQ=[(f'Quanto costa un transfer {hv} {do}?',f'La sola andata {v} costa {a} per 1–3 passeggeri, {b6} per 4–6 passeggeri e {sp} per 7–11 passeggeri (Mercedes Sprinter). Il prezzo vale per l’intero veicolo ed è lo stesso in entrambe le direzioni; può variare leggermente in base all’indirizzo esatto. Il modulo mostra il prezzo anche in euro.'),
    (f'Quanto dura il viaggio {hv} {do}?',f'La distanza è di circa {km} km e il viaggio dura più o meno {dkm}. La durata dipende dal traffico, dalla stagione e dal meteo.'),
    (f'Un transfer {v} costa quanto un transfer {cv}?',f'{cev} {cc} Il prezzo dipende dalla distanza tra l’aeroporto e il tuo indirizzo; l’importo esatto compare appena scegli l’indirizzo nel modulo.'),
    ('Posso prenotare andata e ritorno insieme?',f'Sì, seleziona «Andata e ritorno» nel modulo. Sono due transfer distinti e paghi ognuno all’autista il giorno stesso. Per 1–3 passeggeri l’andata e ritorno {v} costa {a2} in totale.'),
    (f'Come si prenota un transfer {v}?','Nei campi «Da (luogo di partenza)» e «A (destinazione)» scrivi l’aeroporto e l’hotel o l’indirizzo, poi scegli dall’elenco; il prezzo compare subito. Inserisci quindi i tuoi dati e invia il modulo. Riceverai il voucher della prenotazione (PDF) via e-mail.'),
    ('Cosa faccio se il mio hotel o il mio indirizzo non è nell’elenco?','Scrivi il nome della via, del quartiere o di un luogo conosciuto nelle vicinanze e sceglilo dall’elenco. Calcoliamo il prezzo fino a quel punto. Indica il numero civico o il nome della villa nei dettagli dell’indirizzo; se serve, ti chiederemo la posizione su WhatsApp.'),
    ('Cosa succede se il volo è in ritardo o se cambio programma?','Seguiamo l’orario di atterraggio tramite il numero del volo e, in caso di ritardo, l’attesa è gratuita. Se cancelli almeno 24 ore prima del transfer, l’importo pagato viene rimborsato per intero; se mancano meno di 24 ore, viene rimborsato il 50%. Se cancelli meno di 4 ore prima o non ti presenti, non è previsto alcun rimborso. Comunicaci il prima possibile su WhatsApp qualsiasi modifica o cancellazione.')]
    return dict(tit=TIT,des=DES,faq=FAQ,h1='Transfer dall’aeroporto al centro di Antalya' if mrk else h1(g),h2='In auto privata dall’aeroporto al centro città' if mrk else f"In auto privata dall’aeroporto di Antalya {do}",
     otel=(f'In quali hotel {w} ti portiamo?',f'Dall’aeroporto di Antalya portiamo i nostri ospiti negli hotel {w}, ma anche in appartamenti, pensioni e indirizzi privati. Ecco alcuni esempi; l’elenco non comprende tutti gli hotel della zona.'),
     adres=(f'A qualsiasi indirizzo {w}',f'Dall’aeroporto di Antalya portiamo i nostri ospiti in hotel, case e appartamenti {w}. Scrivi nel modulo il nome dell’hotel, del residence o della via. Ecco alcuni esempi di hotel nelle località vicine.'),
     fig=f"{g['ad']}, a circa {dkm} di auto dall’aeroporto di Antalya",vito=f'Mercedes Vito – transfer privato {hv} {do}',
     giris=f'Antalya Airport VIP ti porta in auto privata {hv} (AYT) {do} e viceversa. Il veicolo è riservato solo a te: a bordo non salgono altri passeggeri e non ci fermiamo presso altri hotel.',
     sure=f'{hv[0].upper()+hv[1:]} {do} ci sono circa <strong>{km} km</strong> e il viaggio dura più o meno <strong>{dkm}</strong>. La durata dipende dal traffico, dalla stagione e dal meteo.',
     fiyat_h=f'Prezzi del transfer {v}',tablo='I prezzi valgono per l’intero veicolo e sono gli stessi dall’aeroporto all’hotel e dall’hotel all’aeroporto. '+('La tabella mostra i prezzi fino al centro città' if mrk else f"La tabella mostra i prezzi fino al centro di {g['ad']}")+'; il modulo calcola l’importo esatto per il tuo indirizzo. Paghi ogni transfer all’autista, in auto.')
# --- liste sayfası
LTIT='Transfer aeroporto di Antalya – prezzi per 48 zone'
LDES='Transfer privati dall’aeroporto di Antalya a Lara, Belek, Kemer, Side, Alanya, Kaş e altre località: 48 zone con distanza, durata e prezzo per veicolo.'
LGRUP={'Antalya City Centre and Surroundings':'Antalya – centro e dintorni','Belek and Serik':'Belek e Serik','Kemer and Surroundings':'Kemer e dintorni','Taurus Mountains and Highland Towns':'Località dei monti Tauri',
 'Side and Manavgat':'Side e Manavgat','Alanya and Surroundings':'Alanya e dintorni','Lycian Coast – from Olympos to Kaş':'Costa licia – da Olympos a Kaş'}
LAD='Transfer dall’aeroporto di Antalya'; LH1='Transfer popolari dall’aeroporto di Antalya'
LLEAD='Transfer privati tra l’aeroporto di Antalya (AYT) e 48 zone, da Lara ad Alanya e da Kemer a Kaş. Scegli una località per vedere distanza, durata stimata, prezzi e hotel.'
LMETIN='''<h2>Da cosa dipende il prezzo di un transfer?</h2>
<p>Calcoliamo il prezzo in base alla distanza reale tra l’aeroporto e il tuo indirizzo. Sulle strade tortuose verso Kemer e in montagna si aggiunge un piccolo supplemento in base alla distanza, già compreso nei prezzi indicati. I prezzi nelle schede valgono fino al centro della località, separatamente per 1–3 e 4–6 passeggeri; i gruppi di 7–11 persone viaggiano su un Mercedes Sprinter. Dall’aeroporto all’hotel o dall’hotel all’aeroporto paghi lo stesso prezzo.</p>
<p>L’andata e ritorno comprende due transfer distinti, che paghi all’autista, ognuno il giorno stesso. Se il volo è in ritardo, l’attesa è gratuita.</p>
<h2>Come vedo il prezzo per il mio indirizzo?</h2>
<p>Nei campi «Da (luogo di partenza)» e «A (destinazione)» del modulo scrivi l’aeroporto e il nome dell’hotel, del residence o del quartiere, poi scegli dall’elenco; il prezzo esatto compare subito. Puoi vedere anche il prezzo di un viaggio tra due località, per esempio da Lara a Kemer. Se il tuo indirizzo non è nell’elenco, scrivi il nome della via, del quartiere o del villaggio.</p>
<p>Durate e distanze sono indicative e dipendono dal traffico, dalla stagione e dal meteo.</p>'''
