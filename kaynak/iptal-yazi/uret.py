#!/usr/bin/env python3
"""'Ucretsiz iptal' yerine iptal sayfasindaki kurallar (sahibin istegi 2026-12-28). Cikti: iptal-yazi/tablo.json = [[eski, yeni, sayfada baglantili yeni], ...] (uzun olan once).
Kurallar /iptal-ve-iade-politikasi.html ile AYNI: 24 saat ve oncesi tam iade, 24 saatten az %50, 4 saatten az / gelmeme iade yok. Kural degisirse K ve H birlikte degisir."""
import json
K={ # tam kural
'tr':"Transfer saatinden en az 24 saat önce yapılan iptallerde ödenen ücretin tamamı, 24 saatten az kala yapılan iptallerde %50’si iade edilir. 4 saatten az kala yapılan iptallerde ya da yolcunun gelmemesi durumunda iade yapılmaz.",
'en':"If you cancel at least 24 hours before the transfer, the amount paid is refunded in full; with less than 24 hours left, 50% is refunded. There is no refund if you cancel less than 4 hours before the transfer or do not show up.",
'de':"Bei einer Stornierung mindestens 24 Stunden vor dem Transfer erstatten wir den gezahlten Betrag vollständig, bei weniger als 24 Stunden 50 %. Bei einer Stornierung weniger als 4 Stunden vorher oder bei Nichterscheinen gibt es keine Erstattung.",
'ru':"При отмене не менее чем за 24 часа до трансфера уплаченная сумма возвращается полностью, менее чем за 24 часа — 50 %. При отмене менее чем за 4 часа или при неявке пассажира возврат не производится.",
'pl':"Przy anulowaniu co najmniej 24 godziny przed transferem zwracamy całą wpłaconą kwotę, a gdy zostało mniej niż 24 godziny – 50%. Przy anulowaniu mniej niż 4 godziny przed transferem lub w razie niestawienia się zwrotu nie ma.",
'nl':"Annuleert u minstens 24 uur voor de transfer, dan krijgt u het betaalde bedrag volledig terug; bij minder dan 24 uur 50%. Bij annulering minder dan 4 uur van tevoren of als u niet komt opdagen, is er geen terugbetaling.",
'uk':"Якщо скасувати щонайменше за 24 години до трансферу, сплачена сума повертається повністю, менш ніж за 24 години — 50 %. При скасуванні менш ніж за 4 години або неявці кошти не повертаються.",
'fr':"Pour une annulation au moins 24 heures avant le transfert, le montant payé est remboursé en totalité ; à moins de 24 heures, 50 % est remboursé. À moins de 4 heures ou en cas d’absence, il n’y a pas de remboursement.",
'cs':"Při zrušení nejméně 24 hodin před transferem vracíme celou zaplacenou částku, při zrušení méně než 24 hodin předem 50 %. Při zrušení méně než 4 hodiny předem nebo pokud nedorazíte, se peníze nevracejí.",
'ar':"عند الإلغاء قبل موعد النقل بـ24 ساعة على الأقل يُعاد المبلغ المدفوع كاملاً، وعند الإلغاء قبل أقل من 24 ساعة يُعاد 50% منه. ولا يُعاد أي مبلغ عند الإلغاء قبل أقل من 4 ساعات أو عند عدم الحضور."}
H={ # otel sayfalari: kisa cumle, {} baglanti
'tr':("İptallerde 24 saat ve 4 saat kuralı geçerlidir; ayrıntılar {} sayfasındadır.","İptal ve İade Politikası","/iptal-ve-iade-politikasi.html"),
'en':("Our 24-hour and 4-hour rules apply to cancellations; see the {} for details.","cancellation policy","/en/cancellation-policy.html"),
'de':("Für Stornierungen gelten unsere 24-Stunden- und 4-Stunden-Regeln; Einzelheiten stehen in den {}.","Stornierungsbedingungen","/de/stornierungsbedingungen.html"),
'ru':("При отмене действуют правила 24 и 4 часов; подробности — на странице «{}».","Отмена и возврат","/ru/otmena-i-vozvrat.html")}
T=[]
def e(a,b,c=None): T.append([a,b,c or b])
# 1) ust serit: madde kalkar, vurgu karsilamaya gecer
for a,b in (('Ücretsiz karşılama','Ücretsiz iptal'),('Free meet & greet','Free cancellation'),('Free meet &amp; greet','Free cancellation'),('Kostenloser Empfang','Kostenlose Stornierung'),('Бесплатная встреча','Бесплатная отмена'),('Bezpłatne powitanie','Bezpłatne anulowanie')):
    e(f'{a} • <b>{b}</b>',f'<b>{a}</b>')
# 2) otel sayfalari
for l,a in (('tr','Rezervasyonunuzu ücretsiz iptal edebilirsiniz.'),('en','You can cancel your booking free of charge.'),('de','Ihre Buchung können Sie kostenlos stornieren.'),('ru','Бронирование можно отменить бесплатно.')):
    m,ad,u=H[l]; e(a,m.format(ad),m.format(f'<a href="{u}">{ad}</a>'))
# 3) bolge sayfalari
e('İptal de ücretsizdir; değişiklik ya da iptali',K['tr']+' Değişiklik ya da iptali')
e('Cancellation is free as well; please let us know',K['en']+' Please let us know')
e('Auch die Stornierung ist kostenlos; bitte teilen',K['de']+' Bitte teilen')
e('Отмена тоже бесплатна; пожалуйста, сообщите',K['ru']+' Пожалуйста, сообщите')
e('Anulowanie też jest bezpłatne; o zmianie',K['pl']+' O zmianie')
# 4) sorular ve Hakkimizda
for l,x in {'tr':['İptal ücretsizdir; önceden ödeme alınmadığı için ücret kesintisi de yoktur.','Hayır, iptal ücretsizdir. Ön ödeme alınmadığı için kesinti de yoktur.','İptal ücretsizdir. Önceden ödeme alınmadığı için kesinti de yoktur.','İptal ücretsizdir.'],
 'en':['Cancellation is free, and since there is no prepayment nothing is deducted.','No, cancellation is free. As there is no prepayment, nothing is deducted.','Cancellation is free, and since nothing is paid in advance, nothing is deducted.','Cancellation is free.'],
 'de':['Die Stornierung ist kostenlos; da keine Vorauszahlung erfolgt, wird auch nichts einbehalten.','Nein, die Stornierung ist kostenlos. Da es keine Vorauszahlung gibt, wird nichts einbehalten.','Die Stornierung ist kostenlos. Da nichts im Voraus bezahlt wird, wird auch nichts einbehalten.','Die Stornierung ist kostenlos.'],
 'ru':['Отмена бесплатна, а так как предоплаты нет, ничего не удерживается.','Нет, отмена бесплатная. Предоплаты нет, поэтому ничего не удерживается.','Отмена бесплатная: так как предоплаты нет, ничего не удерживается.','Отмена бесплатная.'],
 'pl':['Anulowanie jest bezpłatne, a ponieważ nie pobieramy przedpłaty, nic nie tracisz.','Anulowanie jest bezpłatne, a ponieważ nie ma przedpłaty, nic nie potrącamy.'],
 'nl':['Annuleren is gratis en omdat er geen vooruitbetaling is, wordt er niets ingehouden.'],'uk':['Скасування безкоштовне, а оскільки передоплати немає, нічого не утримується.'],
 'fr':['L’annulation est gratuite et, sans prépaiement, rien n’est retenu.'],'cs':['Zrušení je zdarma a protože se nic neplatí předem, nic se nestrhává.'],'ar':['الإلغاء مجاني، ولأنه لا يوجد دفع مسبق فلا يُخصم أي مبلغ.']}.items():
    for a in x: e(a,K[l])
e('iletin; iptal ücretsizdir, yine de planınız değiştiğinde bize olabildiğince erken haber verin.','iletin ve planınız değiştiğinde bize olabildiğince erken haber verin.')
e('on WhatsApp; cancellation is free, but please tell us as early as possible when your plans change.','on WhatsApp, and please tell us as early as possible when your plans change.')
e('per WhatsApp; die Stornierung ist kostenlos, bitte informieren Sie uns trotzdem so früh wie möglich.','per WhatsApp; bitte informieren Sie uns so früh wie möglich.')
e('в WhatsApp; отмена бесплатна, но, пожалуйста, сообщайте о новых планах как можно раньше.','в WhatsApp; пожалуйста, сообщайте о новых планах как можно раньше.')
T.sort(key=lambda x:-len(x[0]))
if __name__=='__main__':
    import os; B=os.path.dirname(os.path.abspath(__file__)); open(B+'/../../iptal-yazi/tablo.json','w',encoding='utf-8').write(json.dumps(T,ensure_ascii=False,indent=0)+'\n'); print(len(T))
