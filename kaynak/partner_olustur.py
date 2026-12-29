# -*- coding: utf-8 -*-
"""Acenta Partner + Surucu Partner basvuru sayfalari (4 dil, 8 sayfa) ureticisi (sahibin istegi 2026-12-24).

Kullanim (depo kokunden):  python3 kaynak/partner_olustur.py
Uretilenler: acenta-partner.html, surucu-partner.html, en/agency-partner.html, en/driver-partner.html,
             de/agentur-partner.html, de/fahrer-partner.html, ru/agentstvo-partner.html, ru/voditel-partner.html
Adresler/etiketler: partner/tablo.json (partner/uygula.php ile ortak). Ust bant, menu, alt bilgi, cerez seridi, yuzen dugmeler ve
?v= anahtarlari otel sayfalari gibi o dilin oteller ana sayfasindan (blog/oteller/index.html ...) alinir -> sitedeki son hal ile ayni.
Form /partner-basvuru.php'ye fetch (multipart) ile gonderilir; sayfa yonlendirmesi yok. Uydurma veri yok: komisyon/oran, tarih, sayi yazilmaz;
calisma kosullari onaydan sonra paylasilir. Cikti her calistirmada bayt bayt aynidir.
"""
import html, json, os, re
from urllib.parse import quote

KOK = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SITE = 'https://antalyaairportvip.com'
DILLER = ('tr', 'en', 'de', 'ru')
LOC = {'tr': 'tr_TR', 'en': 'en_GB', 'de': 'de_DE', 'ru': 'ru_RU'}
LP = {'tr': 'blog/oteller/', 'en': 'en/blog/hotels/', 'de': 'de/blog/hotels/', 'ru': 'ru/blog/oteli/'}
ANA = {'tr': '/', 'en': '/en/', 'de': '/de/', 'ru': '/ru/'}
GIZ = {'tr': '/gizlilik-ve-cerez-politikasi.html', 'en': '/en/privacy-policy.html', 'de': '/de/datenschutz.html', 'ru': '/ru/konfidencialnost.html'}
TB = json.load(open(os.path.join(KOK, 'partner/tablo.json'), encoding='utf-8'))
TARIH = TB['lastmod']
DEGISTI = {'acenta': '2026-12-29', 'surucu': '2026-12-29'}  # sayfa metni degisti: basvuruda belgeler (acentada TÜRSAB no da) istege bagli (sahibin istegi)
WA = '905433442072'
esc = lambda s: html.escape(s, True)


def oku(p):
    with open(os.path.join(KOK, p), encoding='utf-8') as f:
        return f.read()


# ---------------- iskelet (otel_olustur.py ile ayni yontem)
ISK = {}
for d in DILLER:
    s = oku(LP[d] + 'index.html')
    head = s[:s.index('</head>')]
    ikon = re.search(r'\n(<link rel="icon".*?)\n', head).group(1)
    css = re.search(r'\n(<link rel="preload".*?yd\.css[^>]*>)', head).group(1)
    ust = s[s.index('<body>'):s.index('<nav class="y-bc"')].replace(' aria-current="page"', '').replace(' class="on">', '>')
    bc_aria = re.search(r'<nav class="y-bc" aria-label="([^"]*)"', s).group(1)
    alt = s[s.index('</main>'):]
    a = TB['alt'][d]
    o = '<a href="/app/">%s</a></div>' % a['app']
    n = '<a href="/app/">%s</a><a href="%s">%s</a><a href="%s">%s</a></div>' % (a['app'], a['acenta'][0], a['acenta'][1], a['surucu'][0], a['surucu'][1])
    if n not in alt:  # depo henuz yamanmadiysa (partner/uygula.php depo) burada eklenir
        assert alt.count(o) == 1, d
        alt = alt.replace(o, n)
    assert alt.count(n) == 1, d
    ISK[d] = dict(ikon=ikon, css=css, ust=ust, bc_aria=bc_aria, alt=alt)

WA_SVG = re.search(r'(<svg viewBox="0 0 24 24"><path fill="currentColor" d="M12 2a10[^"]*"/></svg>)', oku('blog/oteller/index.html'))
WA_SVG = WA_SVG.group(1) if WA_SVG else ''

# ---------------- metinler
ORTAK = {
 'tr': dict(home='Ana Sayfa', zor='* ile işaretli alanlar zorunludur.', gonder='Başvuruyu gönder', wa='WhatsApp’tan yazın', forma='Başvuru formuna git',
            nasil='Nasıl çalışır?', iste='Sizden istediklerimiz', neden='Neden Antalya Airport VIP?', form='Başvuru formu', sss='SIKÇA SORULAN SORULAR',
            soru='Sorunuz mu var?', soru_p='Başvuru öncesinde ya da sonrasında aklınıza takılanları WhatsApp’tan sorabilirsiniz.',
            giz='Gönderdiğiniz bilgi ve belgeler başvurunuzu değerlendirmek ve başvurunuz onaylanırsa iş ortaklığını yürütmek için kullanılır; yasal yükümlülükler gereği gerekli süre boyunca saklanır. Sorularınız için:', giz2='. Ayrıntılar:', giz_a='Gizlilik ve Çerez Politikası',
            noscript='Formu göndermek için tarayıcınızda JavaScript açık olmalıdır. Dilerseniz başvurunuzu WhatsApp’tan da iletebilirsiniz.',
            dosya_ipucu='PDF (en fazla 8 MB) ya da fotoğraf', sec='Seçiniz', tel_ph='+90 5xx xxx xx xx', yetki_bas='Belgeler',
            iletisim='İletişim', eposta='E-posta', telefon='Telefon / WhatsApp', sehir='Şehir', mesaj='Mesajınız', web='Web sitesi',
            neden_l=['7/24 hizmet; havalimanında isimle karşılama ve uçuş takibi', 'Mercedes Vito ve Mercedes Sprinter araçlar', 'Kişi başı değil, araç başı şeffaf fiyat', 'TÜRSAB No 13848 belgeli acente']),
 'en': dict(home='Home', zor='Fields marked * are required.', gonder='Send application', wa='Message us on WhatsApp', forma='Go to the application form',
            nasil='How it works', iste='What we ask for', neden='Why Antalya Airport VIP?', form='Application form', sss='FREQUENTLY ASKED QUESTIONS',
            soru='Any questions?', soru_p='Ask us anything on WhatsApp, before or after you apply.',
            giz='The information and documents you send are used to assess your application and, if it is approved, to run the partnership; they are kept for as long as the law requires. Questions:', giz2='. Details:', giz_a='Privacy and Cookie Policy',
            noscript='JavaScript must be enabled in your browser to send the form. You can also apply via WhatsApp.',
            dosya_ipucu='PDF (max. 8 MB) or photo', sec='Please select', tel_ph='+44 7xxx xxxxxx', yetki_bas='Documents',
            iletisim='Contact', eposta='E-mail', telefon='Phone / WhatsApp', sehir='City', mesaj='Your message', web='Website',
            neden_l=['24/7 service with meet & greet and flight tracking at the airport', 'Mercedes Vito and Mercedes Sprinter vehicles', 'Transparent price per vehicle, not per person', 'Licensed agency, TÜRSAB No 13848']),
 'de': dict(home='Startseite', zor='Mit * markierte Felder sind Pflichtfelder.', gonder='Bewerbung senden', wa='Per WhatsApp schreiben', forma='Zum Bewerbungsformular',
            nasil='So funktioniert es', iste='Was wir benötigen', neden='Warum Antalya Airport VIP?', form='Bewerbungsformular', sss='HÄUFIG GESTELLTE FRAGEN',
            soru='Haben Sie Fragen?', soru_p='Fragen vor oder nach der Bewerbung beantworten wir gern per WhatsApp.',
            giz='Ihre Angaben und Unterlagen werden zur Prüfung Ihrer Bewerbung und – bei Freigabe – für die Zusammenarbeit verwendet und so lange aufbewahrt, wie es gesetzlich vorgeschrieben ist. Fragen:', giz2='. Details:', giz_a='Datenschutz- und Cookie-Richtlinie',
            noscript='Zum Absenden des Formulars muss JavaScript im Browser aktiviert sein. Sie können sich auch per WhatsApp bewerben.',
            dosya_ipucu='PDF (max. 8 MB) oder Foto', sec='Bitte wählen', tel_ph='+49 15x xxxxxxxx', yetki_bas='Unterlagen',
            iletisim='Kontakt', eposta='E-Mail', telefon='Telefon / WhatsApp', sehir='Stadt', mesaj='Ihre Nachricht', web='Website',
            neden_l=['Service rund um die Uhr, Empfang mit Namensschild und Flugverfolgung', 'Fahrzeuge Mercedes Vito und Mercedes Sprinter', 'Transparenter Preis pro Fahrzeug, nicht pro Person', 'Lizenzierte Agentur, TÜRSAB-Nr. 13848']),
 'ru': dict(home='Главная', zor='Поля, отмеченные *, обязательны.', gonder='Отправить заявку', wa='Написать в WhatsApp', forma='Перейти к форме заявки',
            nasil='Как это работает', iste='Что нужно от вас', neden='Почему Antalya Airport VIP?', form='Форма заявки', sss='ЧАСТЫЕ ВОПРОСЫ',
            soru='Есть вопросы?', soru_p='Задайте их в WhatsApp — до или после подачи заявки.',
            giz='Ваши данные и документы используются для рассмотрения заявки, а в случае одобрения — для сотрудничества; они хранятся в течение срока, установленного законом. Вопросы:', giz2='. Подробнее:', giz_a='Политика конфиденциальности и cookie',
            noscript='Для отправки формы в браузере должен быть включён JavaScript. Заявку также можно отправить через WhatsApp.',
            dosya_ipucu='PDF (до 8 МБ) или фото', sec='Выберите', tel_ph='+7 9xx xxx-xx-xx', yetki_bas='Документы',
            iletisim='Контакты', eposta='E-mail', telefon='Телефон / WhatsApp', sehir='Город', mesaj='Ваше сообщение', web='Сайт',
            neden_l=['Работаем 24/7: встреча с табличкой в аэропорту и отслеживание рейса', 'Автомобили Mercedes Vito и Mercedes Sprinter', 'Прозрачная цена за автомобиль, а не за человека', 'Лицензированное агентство, TÜRSAB № 13848']),
}

MSG = {
 'tr': dict(hazir='Fotoğraflar hazırlanıyor…', heic='Bu fotoğraf okunamadı: {l}. Lütfen JPG ya da PNG bir fotoğraf seçin (ya da belgenin ekran görüntüsünü yükleyin).', pdfbuyuk='PDF dosyası çok büyük: {l}. Lütfen bunun yerine belgenin telefonla çekilmiş bir fotoğrafını yükleyin.', mesgul='Şu anda başvuru alamıyoruz. Lütfen biraz sonra tekrar deneyin ya da bize WhatsApp’tan yazın.', gonder='Gönderiliyor… Lütfen sayfayı kapatmayın.', ok='Teşekkürler! Başvurunuz alındı (No: {id}). Bilgilerinizi ve belgelerinizi inceledikten sonra sizinle telefon veya e-posta ile iletişime geçeceğiz.',
            ok0='Teşekkürler! Başvurunuz alındı.', eksik='Lütfen işaretli alanları doldurun: {l}', eposta='E-posta adresi geçersiz.', tel='Telefon numarası geçersiz (ülke koduyla yazın).',
            gecersiz='Lütfen şu alanları kontrol edin: {l}', uzun='Bu alanlardaki metin çok uzun: {l}', az='Araç fotoğrafı en az 2 adet olmalı (dış ve iç).', cok='En fazla 6 araç fotoğrafı yükleyebilirsiniz.',
            tur='Yalnızca PDF ya da JPG, PNG, WEBP fotoğraf yükleyebilirsiniz: {l}', buyuk='Dosya çok büyük (PDF en fazla 8 MB): {l}', yukleme='Dosya yüklenemedi, lütfen tekrar seçin: {l}',
            toplam='Dosyaların toplam boyutu çok büyük. Daha az ya da daha küçük dosya seçin; dilerseniz belgeleri WhatsApp’tan gönderin.',
            hizli='Lütfen birkaç saniye bekleyip yeniden gönderin.', belirtec='Sayfanın süresi doldu. Lütfen sayfayı yenileyip yeniden gönderin.',
            limit='Kısa sürede çok fazla başvuru gönderildi. Lütfen daha sonra tekrar deneyin ya da bize WhatsApp’tan yazın.',
            ag='Başvuru gönderilemedi. İnternet bağlantınızı kontrol edip tekrar deneyin ya da bize WhatsApp’tan yazın.', arac='Araç'),
 'en': dict(hazir='Preparing photos…', heic='This photo could not be read: {l}. Please choose a JPG or PNG photo (or upload a screenshot of the document).', pdfbuyuk='The PDF is too large: {l}. Please upload a photo of the document taken with your phone instead.', mesgul='We cannot accept applications right now. Please try again later or message us on WhatsApp.', gonder='Sending… Please do not close the page.', ok='Thank you! Your application has been received (No: {id}). We will review your details and documents and contact you by phone or e-mail.',
            ok0='Thank you! Your application has been received.', eksik='Please fill in the highlighted fields: {l}', eposta='The e-mail address is not valid.', tel='The phone number is not valid (please include the country code).',
            gecersiz='Please check these fields: {l}', uzun='The text in these fields is too long: {l}', az='Please upload at least 2 vehicle photos (outside and inside).', cok='You can upload up to 6 vehicle photos.',
            tur='Only PDF or JPG, PNG, WEBP photos can be uploaded: {l}', buyuk='The file is too large (PDF max. 8 MB): {l}', yukleme='The file could not be uploaded, please select it again: {l}',
            toplam='The files are too large in total. Please choose fewer or smaller files, or send the documents via WhatsApp.',
            hizli='Please wait a few seconds and send again.', belirtec='The page has expired. Please reload the page and send again.',
            limit='Too many applications were sent in a short time. Please try again later or message us on WhatsApp.',
            ag='The application could not be sent. Please check your internet connection and try again, or message us on WhatsApp.', arac='Vehicle'),
 'de': dict(hazir='Fotos werden vorbereitet…', heic='Dieses Foto konnte nicht gelesen werden: {l}. Bitte wählen Sie ein JPG- oder PNG-Foto (oder laden Sie einen Screenshot des Dokuments hoch).', pdfbuyuk='Die PDF-Datei ist zu groß: {l}. Bitte laden Sie stattdessen ein mit dem Handy aufgenommenes Foto des Dokuments hoch.', mesgul='Wir können gerade keine Bewerbungen annehmen. Bitte versuchen Sie es später erneut oder schreiben Sie uns per WhatsApp.', gonder='Wird gesendet… Bitte schließen Sie die Seite nicht.', ok='Vielen Dank! Ihre Bewerbung ist eingegangen (Nr.: {id}). Wir prüfen Ihre Angaben und Unterlagen und melden uns telefonisch oder per E-Mail.',
            ok0='Vielen Dank! Ihre Bewerbung ist eingegangen.', eksik='Bitte füllen Sie die markierten Felder aus: {l}', eposta='Die E-Mail-Adresse ist ungültig.', tel='Die Telefonnummer ist ungültig (bitte mit Ländervorwahl).',
            gecersiz='Bitte prüfen Sie diese Felder: {l}', uzun='Der Text in diesen Feldern ist zu lang: {l}', az='Bitte laden Sie mindestens 2 Fahrzeugfotos hoch (außen und innen).', cok='Sie können höchstens 6 Fahrzeugfotos hochladen.',
            tur='Nur PDF oder Fotos im Format JPG, PNG, WEBP sind möglich: {l}', buyuk='Die Datei ist zu groß (PDF max. 8 MB): {l}', yukleme='Die Datei konnte nicht hochgeladen werden, bitte erneut auswählen: {l}',
            toplam='Die Dateien sind insgesamt zu groß. Bitte wählen Sie weniger oder kleinere Dateien oder senden Sie die Unterlagen per WhatsApp.',
            hizli='Bitte warten Sie einige Sekunden und senden Sie erneut.', belirtec='Die Seite ist abgelaufen. Bitte laden Sie die Seite neu und senden Sie erneut.',
            limit='In kurzer Zeit wurden zu viele Bewerbungen gesendet. Bitte versuchen Sie es später erneut oder schreiben Sie uns per WhatsApp.',
            ag='Die Bewerbung konnte nicht gesendet werden. Bitte prüfen Sie Ihre Internetverbindung und versuchen Sie es erneut oder schreiben Sie uns per WhatsApp.', arac='Fahrzeug'),
 'ru': dict(hazir='Подготавливаем фото…', heic='Не удалось прочитать фото: {l}. Выберите фото в формате JPG или PNG (или загрузите скриншот документа).', pdfbuyuk='PDF-файл слишком большой: {l}. Загрузите вместо него фото документа, сделанное телефоном.', mesgul='Сейчас мы не можем принять заявку. Попробуйте позже или напишите нам в WhatsApp.', gonder='Отправляем… Пожалуйста, не закрывайте страницу.', ok='Спасибо! Ваша заявка получена (№ {id}). Мы проверим данные и документы и свяжемся с вами по телефону или электронной почте.',
            ok0='Спасибо! Ваша заявка получена.', eksik='Пожалуйста, заполните отмеченные поля: {l}', eposta='Неверный адрес электронной почты.', tel='Неверный номер телефона (укажите код страны).',
            gecersiz='Пожалуйста, проверьте поля: {l}', uzun='Слишком длинный текст в полях: {l}', az='Загрузите не менее 2 фото автомобиля (снаружи и внутри).', cok='Можно загрузить не более 6 фото автомобиля.',
            tur='Можно загружать только PDF или фото JPG, PNG, WEBP: {l}', buyuk='Файл слишком большой (PDF до 8 МБ): {l}', yukleme='Не удалось загрузить файл, выберите его ещё раз: {l}',
            toplam='Общий размер файлов слишком большой. Выберите меньше файлов или файлы меньшего размера либо отправьте документы через WhatsApp.',
            hizli='Подождите несколько секунд и отправьте снова.', belirtec='Срок действия страницы истёк. Обновите страницу и отправьте снова.',
            limit='За короткое время отправлено слишком много заявок. Попробуйте позже или напишите нам в WhatsApp.',
            ag='Не удалось отправить заявку. Проверьте подключение к интернету и попробуйте снова или напишите нам в WhatsApp.', arac='Автомобиль'),
}

ACENTA = {
 'tr': dict(
  title='Acenta Partner – Transfer İş Ortaklığı | Antalya Airport VIP',
  desc='Seyahat acentaları için Antalya Havalimanı VIP transfer iş ortaklığı. Formu doldurup online başvurun; onaydan sonra koşulları paylaşalım.',
  bc='Acenta Partner', h1='Acenta Partner: Transfer Acentası İş Ortaklığı',
  lead='Misafirlerine Antalya Havalimanı ile otel, villa veya ev arasında özel araçla VIP transfer sunmak isteyen seyahat acentaları ve tur operatörleriyle iş ortaklığı kuruyoruz. Başvurunuzu bu sayfadan gönderin; bilgilerinizi inceledikten sonra sizinle iletişime geçelim.',
  adim=[('Başvuru', 'Formu doldurup gönderin. Başvururken belge yüklemeniz gerekmez.'), ('İnceleme', 'Firma bilgilerinizi inceleriz; gerekirse sizi arayıp eksikleri sorarız.'),
        ('Onay', 'Başvurunuz onaylanınca çalışma koşullarını paylaşır, gerekli belgeleri sizden isteriz.'), ('Çalışmaya başlama', 'Misafirlerinizin transfer taleplerini bize iletirsiniz; karşılama ve yolculuk bizden.')],
  iste=['Firma unvanı, ülke ve şehir', 'Yetkili kişinin adı, telefonu ve e-posta adresi', 'Aylık tahmini transfer sayınız (yaklaşık, isteğe bağlı)', 'TÜRSAB belgesi ya da ülkenizdeki acenta lisansı ve vergi levhası: başvururken isteğe bağlı, onaydan sonra sizden isteriz'],
  sss=[('Kimler Acenta Partner olabilir?', 'TÜRSAB belgesi olan seyahat acentaları ile yurt dışında lisanslı olarak çalışan acentalar ve tur operatörleri başvurabilir.'),
       ('Çalışma koşulları ne zaman paylaşılır?', 'Çalışma koşulları, başvurunuz onaylandıktan sonra sizinle paylaşılır.'),
       ('Başvurum nasıl değerlendirilir?', 'Başvuruları geliş sırasına göre inceliyoruz. Bilgilerinizi kontrol ettikten sonra sizinle telefon veya e-posta ile iletişime geçiyoruz.'),
       ('Belgelerim güvende mi?', 'Yüklediğiniz belgeler herkese açık bir yerde saklanmaz. Başvurunuzu değerlendirmek ve onaylanırsa iş ortaklığını yürütmek için kullanılır, yasal yükümlülükler gereği gerekli süre boyunca saklanır. Sorularınız için info@antalyaairportvip.com adresine yazabilirsiniz.')],
  wa_metin='Merhaba, Acenta Partner başvurusu hakkında bilgi almak istiyorum.', foto_alt='Antalya Havalimanı VIP transfer – isim tabelasıyla aile karşılama',
  f=dict(firma='Firma unvanı', marka='Ticari / marka adı', ulke='Ülke', sehir='Şehir', belge_no='TÜRSAB belge no (yurt dışı için acenta lisans no)', vergi='Vergi dairesi / vergi no',
         yetkili='Yetkili ad soyad', aylik='Aylık tahmini transfer sayısı', f_belge='TÜRSAB belgesi / acenta lisansı (isteğe bağlı)', f_vergi='Vergi levhası (isteğe bağlı)',
         belge_not='Belgeleri şimdi yüklemek zorunda değilsiniz; başvurunuz onaylandıktan sonra sizden isteriz.', ok='Teşekkürler! Başvurunuz alındı (No: {id}). Bilgilerinizi inceledikten sonra sizinle telefon veya e-posta ile iletişime geçeceğiz.',
         g1='Firma bilgileri', g2='Yetkili kişi', g3='Ek bilgiler'),
 ),
 'en': dict(
  title='Agency Partner – Transfer Partnership | Antalya Airport VIP',
  desc='Antalya Airport VIP transfer partnership for travel agencies and tour operators. Fill in the form to apply online; we share terms after approval.',
  bc='Agency Partner', h1='Agency Partner: Transfer Partnership for Travel Agencies',
  lead='We partner with travel agencies and tour operators who want to offer their guests private VIP transfers between Antalya Airport and hotels, villas or homes. Send your application on this page; we will review your details and then get in touch.',
  adim=[('Application', 'Fill in the form and send it. You do not need to upload any documents when you apply.'), ('Review', 'We check your company details and may call you if anything is missing.'),
        ('Approval', 'Once approved, we share the working terms with you and ask for the documents we need.'), ('Getting started', 'You pass your guests’ transfer requests to us; we take care of the meeting and the ride.')],
  iste=['Company name, country and city', 'Name, phone and e-mail of the contact person', 'Your estimated number of transfers per month (optional)', 'TÜRSAB certificate or your national travel agency licence, and tax certificate: optional when you apply, we ask for them after approval'],
  sss=[('Who can become an Agency Partner?', 'Travel agencies with a TÜRSAB certificate, as well as licensed agencies and tour operators abroad, can apply.'),
       ('When are the working terms shared?', 'The working terms are shared with you after your application has been approved.'),
       ('How is my application assessed?', 'We review applications in the order they arrive. After checking your details we contact you by phone or e-mail.'),
       ('Are my documents safe?', 'The documents you upload are not stored anywhere public. They are used to assess your application and, if it is approved, to run the partnership, and they are kept for as long as the law requires. For questions, write to info@antalyaairportvip.com.')],
  wa_metin='Hello, I would like information about the Agency Partner application.', foto_alt='Antalya Airport VIP transfer – family welcomed with a name sign',
  f=dict(firma='Company name', marka='Trade / brand name', ulke='Country', sehir='City', belge_no='TÜRSAB certificate no. (or agency licence no.)', vergi='Tax office / tax no.',
         yetkili='Contact person (full name)', aylik='Estimated transfers per month', f_belge='TÜRSAB certificate / agency licence (optional)', f_vergi='Tax certificate (optional)',
         belge_not='You do not have to upload documents now; we will ask you for them after your application has been approved.', ok='Thank you! Your application has been received (No: {id}). We will review your details and contact you by phone or e-mail.',
         g1='Company details', g2='Contact person', g3='Additional information'),
 ),
 'de': dict(
  title='Agentur-Partner für Reisebüros | Antalya Airport VIP',
  desc='VIP-Transfer-Partnerschaft am Flughafen Antalya für Reisebüros und Reiseveranstalter. Formular ausfüllen und online bewerben; Konditionen nach Freigabe.',
  bc='Agentur-Partner', h1='Agentur-Partner: Transfer-Partnerschaft für Reisebüros',
  lead='Wir arbeiten mit Reisebüros und Reiseveranstaltern zusammen, die ihren Gästen private VIP-Transfers zwischen dem Flughafen Antalya und Hotels, Villen oder Wohnungen anbieten möchten. Senden Sie Ihre Bewerbung über diese Seite; nach Prüfung Ihrer Angaben melden wir uns.',
  adim=[('Bewerbung', 'Füllen Sie das Formular aus und senden Sie es ab. Unterlagen müssen Sie bei der Bewerbung nicht hochladen.'), ('Prüfung', 'Wir prüfen Ihre Firmendaten und rufen bei Bedarf an.'),
        ('Freigabe', 'Nach der Freigabe teilen wir Ihnen die Konditionen der Zusammenarbeit mit und bitten Sie um die nötigen Unterlagen.'), ('Start der Zusammenarbeit', 'Sie geben uns die Transferwünsche Ihrer Gäste weiter; Empfang und Fahrt übernehmen wir.')],
  iste=['Firmenname, Land und Stadt', 'Name, Telefon und E-Mail der Ansprechperson', 'Geschätzte Anzahl Transfers pro Monat (optional)', 'TÜRSAB-Zertifikat oder Ihre nationale Reisebürolizenz sowie Steuerbescheinigung: bei der Bewerbung optional, wir bitten Sie nach der Freigabe darum'],
  sss=[('Wer kann Agentur-Partner werden?', 'Reisebüros mit TÜRSAB-Zertifikat sowie lizenzierte Agenturen und Reiseveranstalter im Ausland können sich bewerben.'),
       ('Wann erfahre ich die Konditionen?', 'Die Konditionen der Zusammenarbeit teilen wir Ihnen nach der Freigabe Ihrer Bewerbung mit.'),
       ('Wie wird meine Bewerbung geprüft?', 'Wir prüfen Bewerbungen in der Reihenfolge des Eingangs. Nach der Prüfung Ihrer Angaben melden wir uns telefonisch oder per E-Mail.'),
       ('Sind meine Unterlagen sicher?', 'Hochgeladene Unterlagen werden nicht öffentlich gespeichert. Sie dienen der Prüfung Ihrer Bewerbung und – bei Freigabe – der Zusammenarbeit und werden so lange aufbewahrt, wie es gesetzlich vorgeschrieben ist. Fragen richten Sie bitte an info@antalyaairportvip.com.')],
  wa_metin='Hallo, ich möchte Informationen zur Bewerbung als Agentur-Partner.', foto_alt='VIP-Transfer Flughafen Antalya – Empfang einer Familie mit Namensschild',
  f=dict(firma='Firmenname', marka='Handels- / Markenname', ulke='Land', sehir='Stadt', belge_no='TÜRSAB-Nr. (oder Lizenznummer der Agentur)', vergi='Finanzamt / Steuernummer',
         yetkili='Ansprechperson (Vor- und Nachname)', aylik='Geschätzte Transfers pro Monat', f_belge='TÜRSAB-Zertifikat / Reisebürolizenz (optional)', f_vergi='Steuerbescheinigung (optional)',
         belge_not='Sie müssen jetzt keine Unterlagen hochladen; wir bitten Sie nach der Freigabe Ihrer Bewerbung darum.', ok='Vielen Dank! Ihre Bewerbung ist eingegangen (Nr.: {id}). Wir prüfen Ihre Angaben und melden uns telefonisch oder per E-Mail.',
         g1='Firmendaten', g2='Ansprechperson', g3='Weitere Angaben'),
 ),
 'ru': dict(
  title='Партнёрам-агентствам – трансферы | Antalya Airport VIP',
  desc='Сотрудничество по VIP-трансферам из аэропорта Анталии для турагентств и туроператоров. Подайте заявку онлайн; условия сообщим после одобрения.',
  bc='Партнёрам-агентствам', h1='Партнёрам-агентствам: сотрудничество по трансферам',
  lead='Мы сотрудничаем с турагентствами и туроператорами, которые хотят предлагать своим гостям индивидуальные VIP-трансферы между аэропортом Анталии и отелями, виллами или домами. Отправьте заявку на этой странице — мы проверим данные и свяжемся с вами.',
  adim=[('Заявка', 'Заполните и отправьте форму. Загружать документы при подаче заявки не нужно.'), ('Проверка', 'Мы проверяем данные компании и при необходимости звоним вам.'),
        ('Одобрение', 'После одобрения мы сообщаем условия сотрудничества и просим прислать нужные документы.'), ('Начало работы', 'Вы передаёте нам заявки ваших гостей на трансфер, а встречу и поездку мы берём на себя.')],
  iste=['Название компании, страна и город', 'Имя, телефон и e-mail контактного лица', 'Ориентировочное количество трансферов в месяц (по желанию)', 'Сертификат TÜRSAB или лицензия турагентства вашей страны и налоговое свидетельство: при подаче заявки по желанию, мы попросим их после одобрения'],
  sss=[('Кто может стать партнёром?', 'Подать заявку могут турагентства с сертификатом TÜRSAB, а также лицензированные агентства и туроператоры из других стран.'),
       ('Когда сообщаются условия сотрудничества?', 'Условия сотрудничества сообщаются после одобрения заявки.'),
       ('Как рассматривается заявка?', 'Мы рассматриваем заявки в порядке поступления. После проверки данных связываемся с вами по телефону или электронной почте.'),
       ('Безопасны ли мои документы?', 'Загруженные документы не хранятся в открытом доступе. Они используются для рассмотрения заявки, а в случае одобрения — для сотрудничества, и хранятся в течение срока, установленного законом. Вопросы можно задать по адресу info@antalyaairportvip.com.')],
  wa_metin='Здравствуйте, хочу узнать о сотрудничестве для агентств.', foto_alt='VIP-трансфер из аэропорта Анталии – встреча семьи с табличкой',
  f=dict(firma='Название компании', marka='Торговая марка', ulke='Страна', sehir='Город', belge_no='Номер TÜRSAB (или номер лицензии агентства)', vergi='Налоговая инспекция / ИНН',
         yetkili='Контактное лицо (имя и фамилия)', aylik='Трансферов в месяц (примерно)', f_belge='Сертификат TÜRSAB / лицензия агентства (по желанию)', f_vergi='Налоговое свидетельство (по желанию)',
         belge_not='Загружать документы сейчас не обязательно: мы попросим их после одобрения заявки.', ok='Спасибо! Ваша заявка получена (№ {id}). Мы проверим данные и свяжемся с вами по телефону или электронной почте.',
         g1='Данные компании', g2='Контактное лицо', g3='Дополнительно'),
 ),
}

SURUCU = {
 'tr': dict(
  title='Sürücü Partner – VIP Transfer Sürücüsü | Antalya Airport VIP',
  desc='Antalya’da VIP transfer sürücü iş ortağımız olun. Araç sahibi şahıs ve firmalar online başvurur; koşullar ve belgeler onaydan sonra konuşulur.',
  bc='Sürücü Partner', h1='Sürücü Partner: Antalya VIP Transfer Sürücü İş Ortağı',
  lead='Antalya’da kendi aracıyla yolcu taşıyan sürücüler ve araç tedarikçisi firmalarla çalışıyoruz. Kendinizin ve aracınızın bilgilerini bu sayfadan gönderin; incelemeden sonra sizinle iletişime geçelim.',
  adim=[('Başvuru', 'Formu doldurup gönderin. Başvururken belge yüklemeniz gerekmez.'), ('İnceleme', 'Bilgilerinizi ve aracınızı inceleriz; gerekirse sizi arayıp eksikleri sorarız.'),
        ('Onay', 'Başvurunuz onaylanınca çalışma koşullarını paylaşır, gerekli belgeleri sizden isteriz.'), ('Çalışmaya başlama', 'Onaylanan iş ortaklarımıza transfer işlerini iletmeye başlarız.')],
  iste=['Ad soyad, telefon, e-posta adresi ve şehir', 'Araçlarınızın markası, modeli, yılı, koltuk sayısı ve plakası', 'Araç ruhsatı, ehliyet, SRC belgesi ve sigortalar (zorunlu trafik, koltuk ferdi kaza): başvururken isteğe bağlı, onaydan sonra sizden isteriz', 'D2 yetki belgesi ve psikoteknik belgesi: varsa, isteğe bağlı', 'Aracın dış ve iç fotoğrafları: isteğe bağlı, en fazla 6'],
  sss=[('Hangi araçlarla başvurabilirim?', 'Yolcu taşımaya uygun binek, minivan (ör. Mercedes Vito) ve minibüs (ör. Mercedes Sprinter) sınıfı araçlarla başvurabilirsiniz. Uygunluk, belgelere ve aracın durumuna bakılarak belirlenir.'),
       ('Şahıs olarak başvurabilir miyim?', 'Evet. Başvuru tipinde “Şahıs”ı seçerek kendi adınıza, “Şirket”i seçerek firmanız adına başvurabilirsiniz.'),
       ('Çalışma koşulları ne zaman paylaşılır?', 'Çalışma koşulları, başvurunuz onaylandıktan sonra sizinle paylaşılır.'),
       ('Başvururken belge yüklemem gerekiyor mu?', 'Hayır. Belgeleriniz hazırsa forma ekleyebilirsiniz; değilse ruhsat, ehliyet, SRC ve sigorta belgelerini başvurunuz onaylandıktan sonra isteriz. D2 ve psikoteknik belgesi varsa onları da o zaman gönderirsiniz.'),
       ('Belgelerim güvende mi?', 'Yüklediğiniz belgeler herkese açık bir yerde saklanmaz. Başvurunuzu değerlendirmek ve onaylanırsa iş ortaklığını yürütmek için kullanılır, yasal yükümlülükler gereği gerekli süre boyunca saklanır. Sorularınız için info@antalyaairportvip.com adresine yazabilirsiniz.')],
  wa_metin='Merhaba, Sürücü Partner başvurusu hakkında bilgi almak istiyorum.', foto_alt='Antalya Kaleiçi’nde Mercedes Vito ile VIP transfer',
  f=dict(basvuru_tipi='Başvuru tipi', sahis='Şahıs', sirket='Şirket', ad='Ad soyad', firma='Firma unvanı', bolge='Hizmet bölgeleri', arac_sayi='Araç sayısı',
         araclar='Araçlarınız', marka='Marka-model', yil='Model yılı', koltuk='Koltuk sayısı', plaka='Plaka', ekle='+ Araç ekle', sil='Bu aracı kaldır',
         deneyim='Deneyim (yıl)', diller='Bildiği diller', diller_ph='ör. Türkçe, İngilizce, Rusça',
         f_ruhsat='Araç ruhsatı', f_ehliyet='Sürücü belgesi (ehliyet)', f_src='SRC belgesi', f_sigorta='Zorunlu trafik + koltuk ferdi kaza sigortası',
         f_d2='D2 yetki belgesi (varsa)', f_psiko='Psikoteknik belgesi (varsa, isteğe bağlı)', f_foto='Araç fotoğrafları (dış ve iç; en fazla 6)',
         g1='Başvuran', g2='Hizmet ve araçlar', g3='Ek bilgiler', belge_not='Belgeleri şimdi yüklemek zorunda değilsiniz; başvurunuz onaylandıktan sonra sizden isteriz.', ok='Teşekkürler! Başvurunuz alındı (No: {id}). Bilgilerinizi inceledikten sonra sizinle telefon veya e-posta ile iletişime geçeceğiz.',
         foto_ipucu='Telefonla çekilmiş fotoğraflar gönderilmeden önce otomatik küçültülür.'),
  bolge=['Antalya merkez', 'Lara-Kundu', 'Konyaaltı', 'Belek', 'Side-Manavgat', 'Alanya', 'Kemer', 'Kaş-Kalkan', 'Diğer'],
 ),
 'en': dict(
  title='Driver Partner – VIP Transfer Drivers | Antalya Airport VIP',
  desc='Become a VIP transfer driver partner in Antalya. Vehicle owners and companies apply online; terms are shared and documents requested after approval.',
  bc='Driver Partner', h1='Driver Partner: VIP Transfer Driver Partnership in Antalya',
  lead='We work with drivers who carry passengers in their own vehicles in Antalya and with vehicle supplier companies. Send us your details and those of your vehicle on this page; we will get in touch after reviewing them.',
  adim=[('Application', 'Fill in the form and send it. You do not need to upload any documents when you apply.'), ('Review', 'We review your details and your vehicle and may call you if anything is missing.'),
        ('Approval', 'Once approved, we share the working terms with you and ask for the documents we need.'), ('Getting started', 'We start passing transfer jobs to our approved partners.')],
  iste=['Full name, phone, e-mail address and city', 'Make, model, year, number of seats and licence plate of your vehicles', 'Vehicle registration certificate, driving licence, SRC certificate (Turkish professional driver certificate) and insurance (compulsory traffic, passenger seat accident): optional when you apply, we ask for them after approval', 'D2 authorisation certificate and psychotechnical certificate: if any, optional', 'Photos of the vehicle, outside and inside: optional, up to 6'],
  sss=[('Which vehicles can I apply with?', 'Cars, minivans (e.g. Mercedes Vito) and minibuses (e.g. Mercedes Sprinter) suitable for carrying passengers. Suitability is decided after reviewing the documents and the condition of the vehicle.'),
       ('Can I apply as an individual?', 'Yes. Choose “Individual” to apply in your own name or “Company” to apply on behalf of your company.'),
       ('When are the working terms shared?', 'The working terms are shared with you after your application has been approved.'),
       ('Do I have to upload documents when I apply?', 'No. You can add them to the form if you have them ready; otherwise we ask for the registration, licence, SRC and insurance documents after your application has been approved. If you have a D2 or psychotechnical certificate, you can send it then as well.'),
       ('Are my documents safe?', 'The documents you upload are not stored anywhere public. They are used to assess your application and, if it is approved, to run the partnership, and they are kept for as long as the law requires. For questions, write to info@antalyaairportvip.com.')],
  wa_metin='Hello, I would like information about the Driver Partner application.', foto_alt='VIP transfer with a Mercedes Vito in Kaleiçi, Antalya',
  f=dict(basvuru_tipi='Application type', sahis='Individual', sirket='Company', ad='Full name', firma='Company name', bolge='Service areas', arac_sayi='Number of vehicles',
         araclar='Your vehicles', marka='Make and model', yil='Model year', koltuk='Number of seats', plaka='Licence plate', ekle='+ Add vehicle', sil='Remove this vehicle',
         deneyim='Experience (years)', diller='Languages spoken', diller_ph='e.g. Turkish, English, Russian',
         f_ruhsat='Vehicle registration certificate', f_ehliyet='Driving licence', f_src='SRC certificate', f_sigorta='Traffic + passenger seat accident insurance',
         f_d2='D2 authorisation certificate (if any)', f_psiko='Psychotechnical certificate (if any, optional)', f_foto='Vehicle photos (outside and inside; up to 6)',
         g1='Applicant', g2='Service and vehicles', g3='Additional information', belge_not='You do not have to upload documents now; we will ask you for them after your application has been approved.', ok='Thank you! Your application has been received (No: {id}). We will review your details and contact you by phone or e-mail.',
         foto_ipucu='Photos taken with your phone are reduced in size automatically before sending.'),
  bolge=['Antalya city centre', 'Lara-Kundu', 'Konyaaltı', 'Belek', 'Side-Manavgat', 'Alanya', 'Kemer', 'Kaş-Kalkan', 'Other'],
 ),
 'de': dict(
  title='Fahrer-Partner – VIP-Transfer-Fahrer | Antalya Airport VIP',
  desc='Werden Sie VIP-Transfer-Fahrer-Partner in Antalya. Fahrzeughalter und Firmen bewerben sich online; Konditionen und Unterlagen nach der Freigabe.',
  bc='Fahrer-Partner', h1='Fahrer-Partner: VIP-Transfer-Fahrer in Antalya',
  lead='Wir arbeiten mit Fahrern, die in Antalya mit eigenem Fahrzeug Fahrgäste befördern, und mit Fahrzeuganbietern zusammen. Senden Sie uns Ihre Angaben und die Ihres Fahrzeugs über diese Seite; nach der Prüfung melden wir uns.',
  adim=[('Bewerbung', 'Füllen Sie das Formular aus und senden Sie es ab. Unterlagen müssen Sie bei der Bewerbung nicht hochladen.'), ('Prüfung', 'Wir prüfen Ihre Angaben und Ihr Fahrzeug und rufen bei Bedarf an.'),
        ('Freigabe', 'Nach der Freigabe teilen wir Ihnen die Konditionen der Zusammenarbeit mit und bitten Sie um die nötigen Unterlagen.'), ('Start der Zusammenarbeit', 'Freigegebene Partner erhalten von uns Transferaufträge.')],
  iste=['Vor- und Nachname, Telefon, E-Mail-Adresse und Stadt', 'Marke, Modell, Baujahr, Sitzplätze und Kennzeichen Ihrer Fahrzeuge', 'Fahrzeugschein, Führerschein, SRC-Bescheinigung (türkischer Berufskraftfahrer-Nachweis) und Versicherungen (Kfz-Pflichtversicherung, Insassen-Unfallversicherung): bei der Bewerbung optional, wir bitten Sie nach der Freigabe darum', 'D2-Genehmigung und psychotechnisches Gutachten: falls vorhanden, optional', 'Fotos des Fahrzeugs, außen und innen: optional, bis zu 6'],
  sss=[('Mit welchen Fahrzeugen kann ich mich bewerben?', 'Mit Pkw, Minivans (z. B. Mercedes Vito) und Kleinbussen (z. B. Mercedes Sprinter), die zur Personenbeförderung geeignet sind. Über die Eignung entscheiden wir nach Prüfung der Unterlagen und des Fahrzeugzustands.'),
       ('Kann ich mich als Privatperson bewerben?', 'Ja. Wählen Sie „Privatperson“ für eine Bewerbung im eigenen Namen oder „Firma“ für Ihr Unternehmen.'),
       ('Wann erfahre ich die Konditionen?', 'Die Konditionen der Zusammenarbeit teilen wir Ihnen nach der Freigabe Ihrer Bewerbung mit.'),
       ('Muss ich bei der Bewerbung Unterlagen hochladen?', 'Nein. Wenn Ihre Unterlagen bereitliegen, können Sie sie dem Formular beifügen; sonst bitten wir Sie nach der Freigabe um Fahrzeugschein, Führerschein, SRC und Versicherungsnachweise. D2-Genehmigung und psychotechnisches Gutachten können Sie, falls vorhanden, ebenfalls dann senden.'),
       ('Sind meine Unterlagen sicher?', 'Hochgeladene Unterlagen werden nicht öffentlich gespeichert. Sie dienen der Prüfung Ihrer Bewerbung und – bei Freigabe – der Zusammenarbeit und werden so lange aufbewahrt, wie es gesetzlich vorgeschrieben ist. Fragen richten Sie bitte an info@antalyaairportvip.com.')],
  wa_metin='Hallo, ich möchte Informationen zur Bewerbung als Fahrer-Partner.', foto_alt='VIP-Transfer mit Mercedes Vito in der Altstadt Kaleiçi, Antalya',
  f=dict(basvuru_tipi='Art der Bewerbung', sahis='Privatperson', sirket='Firma', ad='Vor- und Nachname', firma='Firmenname', bolge='Einsatzgebiete', arac_sayi='Anzahl Fahrzeuge',
         araclar='Ihre Fahrzeuge', marka='Marke und Modell', yil='Baujahr', koltuk='Anzahl Sitzplätze', plaka='Kennzeichen', ekle='+ Fahrzeug hinzufügen', sil='Dieses Fahrzeug entfernen',
         deneyim='Erfahrung (Jahre)', diller='Sprachkenntnisse', diller_ph='z. B. Türkisch, Englisch, Russisch',
         f_ruhsat='Fahrzeugschein', f_ehliyet='Führerschein', f_src='SRC-Bescheinigung', f_sigorta='Kfz-Pflicht- + Insassen-Unfallversicherung',
         f_d2='D2-Genehmigung (falls vorhanden)', f_psiko='Psychotechnisches Gutachten (falls vorhanden, freiwillig)', f_foto='Fahrzeugfotos (außen und innen; bis zu 6)',
         g1='Bewerber', g2='Einsatz und Fahrzeuge', g3='Weitere Angaben', belge_not='Sie müssen jetzt keine Unterlagen hochladen; wir bitten Sie nach der Freigabe Ihrer Bewerbung darum.', ok='Vielen Dank! Ihre Bewerbung ist eingegangen (Nr.: {id}). Wir prüfen Ihre Angaben und melden uns telefonisch oder per E-Mail.',
         foto_ipucu='Mit dem Handy aufgenommene Fotos werden vor dem Senden automatisch verkleinert.'),
  bolge=['Stadtzentrum Antalya', 'Lara-Kundu', 'Konyaaltı', 'Belek', 'Side-Manavgat', 'Alanya', 'Kemer', 'Kaş-Kalkan', 'Sonstige'],
 ),
 'ru': dict(
  title='Партнёрам-водителям – VIP-трансферы | Antalya Airport VIP',
  desc='Станьте партнёром-водителем VIP-трансферов в Анталии. Владельцы авто и компании подают заявку онлайн; условия и документы — после одобрения.',
  bc='Партнёрам-водителям', h1='Партнёрам-водителям: VIP-трансферы в Анталии',
  lead='Мы сотрудничаем с водителями, которые перевозят пассажиров на собственных автомобилях в Анталии, и с компаниями — поставщиками автомобилей. Отправьте данные о себе и об автомобиле на этой странице — после проверки мы свяжемся с вами.',
  adim=[('Заявка', 'Заполните и отправьте форму. Загружать документы при подаче заявки не нужно.'), ('Проверка', 'Мы проверяем данные и автомобиль и при необходимости звоним вам.'),
        ('Одобрение', 'После одобрения мы сообщаем условия сотрудничества и просим прислать нужные документы.'), ('Начало работы', 'Одобренным партнёрам мы начинаем передавать заказы на трансфер.')],
  iste=['Имя и фамилия, телефон, e-mail и город', 'Марка, модель, год выпуска, число мест и госномер ваших автомобилей', 'Свидетельство о регистрации автомобиля, водительское удостоверение, сертификат SRC (турецкий сертификат профессионального водителя) и страховки (ОСАГО – zorunlu trafik sigortası, страховка пассажиров от несчастного случая): при подаче заявки по желанию, мы попросим их после одобрения', 'Разрешение D2 и психотехническое заключение: если есть, по желанию', 'Фото автомобиля снаружи и внутри: по желанию, до 6'],
  sss=[('С какими автомобилями можно подать заявку?', 'С легковыми автомобилями, минивэнами (например, Mercedes Vito) и микроавтобусами (например, Mercedes Sprinter), пригодными для перевозки пассажиров. Решение принимается после проверки документов и состояния автомобиля.'),
       ('Можно ли подать заявку как частное лицо?', 'Да. Выберите «Частное лицо», чтобы подать заявку от своего имени, или «Компания» — от имени компании.'),
       ('Когда сообщаются условия сотрудничества?', 'Условия сотрудничества сообщаются после одобрения заявки.'),
       ('Нужно ли загружать документы при подаче заявки?', 'Нет. Если документы под рукой, их можно приложить к форме; если нет, мы попросим свидетельство о регистрации, права, SRC и страховки после одобрения заявки. Разрешение D2 и психотехническое заключение, если они есть, можно прислать тогда же.'),
       ('Безопасны ли мои документы?', 'Загруженные документы не хранятся в открытом доступе. Они используются для рассмотрения заявки, а в случае одобрения — для сотрудничества, и хранятся в течение срока, установленного законом. Вопросы можно задать по адресу info@antalyaairportvip.com.')],
  wa_metin='Здравствуйте, хочу узнать о сотрудничестве для водителей.', foto_alt='VIP-трансфер на Mercedes Vito в старом городе Калеичи, Анталия',
  f=dict(basvuru_tipi='Тип заявки', sahis='Частное лицо', sirket='Компания', ad='Имя и фамилия', firma='Название компании', bolge='Районы работы', arac_sayi='Количество автомобилей',
         araclar='Ваши автомобили', marka='Марка и модель', yil='Год выпуска', koltuk='Количество мест', plaka='Госномер', ekle='+ Добавить автомобиль', sil='Удалить этот автомобиль',
         deneyim='Стаж (лет)', diller='Языки', diller_ph='например, турецкий, английский, русский',
         f_ruhsat='Свидетельство о регистрации', f_ehliyet='Водительское удостоверение', f_src='Сертификат SRC', f_sigorta='ОСАГО + страховка пассажиров',
         f_d2='Разрешение D2 (если есть)', f_psiko='Психотехническое заключение (если есть, по желанию)', f_foto='Фото автомобиля (снаружи и внутри; до 6)',
         g1='Заявитель', g2='Районы и автомобили', g3='Дополнительно', belge_not='Загружать документы сейчас не обязательно: мы попросим их после одобрения заявки.', ok='Спасибо! Ваша заявка получена (№ {id}). Мы проверим данные и свяжемся с вами по телефону или электронной почте.',
         foto_ipucu='Фото с телефона автоматически уменьшаются перед отправкой.'),
  bolge=['Центр Анталии', 'Лара-Кунду', 'Коньяалты', 'Белек', 'Сиде-Манавгат', 'Аланья', 'Кемер', 'Каш-Калкан', 'Другое'],
 ),
}
BOLGE_V = ['merkez', 'lara-kundu', 'konyaalti', 'belek', 'side-manavgat', 'alanya', 'kemer', 'kas-kalkan', 'diger']
AYLIK = ['1-10', '11-50', '51-200', '200+']
AYLIK_G = {'1-10': '1–10', '11-50': '11–50', '51-200': '51–200', '200+': '200+'}
GORSEL = {'acenta': ('/yd/img/antalya-havalimani-vip-transfer-aile-karsilama', 640, 352, 1200, 661),
          'surucu': ('/yd/img/antalya-kaleici-mercedes-vito-vip-transfer', 640, 352, 1200, 661)}

STIL = ('<style id="partner-st">.p-hero.o2 .tx{display:flex;flex-direction:column;justify-content:center}.p-steps li b{display:block;color:var(--t3);margin-bottom:2px}'
        '.p-ul{margin:0;padding-left:20px;line-height:1.7}.pf fieldset{border:1px solid var(--cc);border-radius:12px;padding:6px 14px 14px;margin:0 0 16px;min-width:0}'
        '.pf legend{color:var(--t3);font-weight:700;font-size:17px;padding:0 6px}.pf label,.pf .lb{display:block;font-weight:600;margin:12px 0 5px;color:var(--t1)}'
        '.pf .req{color:var(--t6)}.pf input:not([type=checkbox]):not([type=radio]),.pf select,.pf textarea{display:block;width:100%;min-height:48px;padding:10px 12px;'
        'border:1px solid #C7A368;border-radius:10px;background:#fff;color:#2A0F45;font:16px Barlow,"Barlow Fallback",system-ui,sans-serif}'
        '.pf textarea{min-height:110px;resize:vertical}.pf input[type=file]{background:rgba(255,255,255,.1);color:var(--t1);padding:10px}'
        '.pf input:focus-visible,.pf select:focus-visible,.pf textarea:focus-visible{outline:3px solid #F2D58C;outline-offset:2px}'
        '.pf [aria-invalid=true]{border:2px solid #FF9E94!important;box-shadow:0 0 0 2px #7A1A12}.pf .g2{display:grid;grid-template-columns:1fr;gap:0 16px}'
        '@media(min-width:700px){.pf .g2{grid-template-columns:1fr 1fr}}.pf .ip{font-size:14px;color:var(--t4);margin:5px 0 0}'
        '.pf .bl{display:grid;grid-template-columns:1fr;gap:4px}@media(min-width:560px){.pf .bl{grid-template-columns:1fr 1fr}}@media(min-width:900px){.pf .bl{grid-template-columns:1fr 1fr 1fr}}'
        '.pf .bl label,.pf .rd label{display:flex;align-items:center;gap:10px;min-height:44px;margin:0;font-weight:500}.pf .bl input,.pf .rd input{width:22px;height:22px;flex:none;accent-color:#C7A368}'
        '.pf .rd{display:flex;gap:6px 22px;flex-wrap:wrap}.pf .ar{border-style:dashed}.pf .ar .g2{grid-template-columns:1fr 1fr}'
        '.pf .y-btn{min-height:50px;justify-content:center;cursor:pointer;font-size:16px}.pf .y-btn.ol{background:transparent;color:var(--t1);border:1px solid var(--cc)}'
        '.pf .gn{width:100%;margin-top:6px}@media(min-width:700px){.pf .gn{width:auto;min-width:280px}}.pf .gn[disabled]{opacity:.65;cursor:wait}'
        '.pf-hp{display:none!important}.pf-m{border-radius:12px;padding:14px 16px;margin:0 0 14px;font-weight:600;line-height:1.5}.pf-m:empty{display:none}'
        '.pf-m.ok{background:#E6F6EA;color:#12401F}.pf-m.er{background:#FDE8E6;color:#6B1209}.pf-m.bk{background:#F5E3B5;color:#2A0F45}.pf-giz{font-size:14px;color:var(--t4);margin:12px 0 0}'
        '.pf-giz a,.p-sec a.al{color:var(--t6)}</style>')

JS = r'''(function(){var d=document,f=d.getElementById("pf");if(!f||!window.fetch||!window.FormData||!window.Promise)return;var M=JSON.parse(d.getElementById("pf-msg").textContent),m=d.getElementById("pf-m"),b=f.querySelector(".gn"),tp=null;
function yaz(t,c){m.className="pf-m "+c;m.textContent=t;m.focus()}
function bel(){if(!tp)tp=fetch("/partner-basvuru.php?islem=belirtec",{credentials:"same-origin",cache:"no-store"}).then(function(r){return r.json()}).then(function(j){if(j&&j.ok)return j;tp=null;return null}).catch(function(){tp=null;return null});return tp}
f.addEventListener("focusin",bel,{once:true});
function et(id){var l=d.querySelector('label[for="'+id+'"]')||d.querySelector('[data-for="'+id+'"]');return l?l.textContent.replace(/\s*\*\s*$/,"").trim():id}
function elm(k){var p=k.split("."),id="pf-"+p[0]+(p.length>1?"-"+p[1]:"");return d.getElementById(id)}
function isaret(H){[].forEach.call(f.querySelectorAll("[aria-invalid]"),function(x){x.removeAttribute("aria-invalid")});var g={},ilk=null;
for(var k in H){var e=elm(k);if(!e)continue;e.setAttribute("aria-invalid","true");if(!ilk)ilk=e;var c=H[k];(g[c]=g[c]||[]).push(et(e.id))}
var s=[];["eksik","eposta","tel","gecersiz","uzun","az","cok","tur","buyuk","pdfbuyuk","heic","yukleme"].forEach(function(c){if(g[c])s.push((M[c]||M.gecersiz).replace("{l}",g[c].join(", ")))});
yaz(s.join(" ")||M.ag,"er");if(ilk)try{ilk.focus({preventScroll:true})}catch(x){}}
var tip=f.querySelectorAll('input[name="basvuru_tipi"]'),fw=d.getElementById("pf-firma-w");function tipf(){if(!fw)return;var s=f.querySelector('input[name="basvuru_tipi"]:checked'),o=s&&s.value==="sirket";fw.hidden=!o;d.getElementById("pf-firma").required=o}
[].forEach.call(tip,function(x){x.addEventListener("change",tipf)});tipf();
var ac=d.getElementById("pf-araclar"),at=d.getElementById("pf-arac-t"),ae=d.getElementById("pf-arac-ekle");
function anum(){var r=ac.querySelectorAll(".ar");[].forEach.call(r,function(x,i){x.querySelector("legend").textContent=M.arac+" "+(i+1);[].forEach.call(x.querySelectorAll("[data-k]"),function(e){e.id="pf-a_"+e.getAttribute("data-k")+"-"+i});[].forEach.call(x.querySelectorAll("label"),function(l){var k=l.getAttribute("data-l");if(k)l.htmlFor="pf-a_"+k+"-"+i})});ae.hidden=r.length>=5}
if(ac&&at&&ae){ae.addEventListener("click",function(){if(ac.querySelectorAll(".ar").length>=5)return;var n=d.importNode(at.content,true);ac.appendChild(n);anum();var y=ac.querySelectorAll(".ar");y[y.length-1].querySelector("input").focus()});
ac.addEventListener("click",function(e){var x=e.target.closest&&e.target.closest(".ar-sil");if(x){x.closest(".ar").remove();anum();ae.focus()}});anum()}
var YER=/^image\/(jpeg|png|webp)$/i,ADIM=[[1600,.82],[1280,.75],[1024,.7],[800,.62],[640,.55]];
function coz(fl){return new Promise(function(ok){if(!window.URL||!URL.createObjectURL){ok(null);return}var u=URL.createObjectURL(fl),im=new Image();im.onload=function(){ok([im,u])};im.onerror=function(){URL.revokeObjectURL(u);ok(null)};im.src=u})}
function ciz(im,k,q){return new Promise(function(ok){var w=im.naturalWidth,h=im.naturalHeight,s=Math.min(1,k/Math.max(w,h)),c=d.createElement("canvas");c.width=Math.max(1,Math.round(w*s));c.height=Math.max(1,Math.round(h*s));var x=c.getContext("2d");x.fillStyle="#fff";x.fillRect(0,0,c.width,c.height);x.drawImage(im,0,0,c.width,c.height);if(!c.toBlob){ok(null);return}c.toBlob(function(z){ok(z)},"image/jpeg",q)})}
function foto(fl,sin){var yer=YER.test(fl.type)||(!fl.type&&/\.(jpe?g|png|webp)$/i.test(fl.name));return coz(fl).then(function(r){
if(!r)return yer&&fl.size<=sin?[fl,fl.name]:{kod:yer?"buyuk":"heic"};
var im=r[0],u=r[1],i=0,ad=(fl.name||"foto").replace(/\.[^.]*$/,"")+".jpg";
if(yer&&fl.size<=Math.min(sin,700000)&&Math.max(im.naturalWidth,im.naturalHeight)<=1600){URL.revokeObjectURL(u);return[fl,fl.name]}
function dene(){if(i>=ADIM.length){URL.revokeObjectURL(u);return{kod:"buyuk"}}var a=ADIM[i++];return ciz(im,a[0],a[1]).then(function(z){if(z&&z.size<=sin){URL.revokeObjectURL(u);return[z,ad]}if(!z){URL.revokeObjectURL(u);return yer&&fl.size<=sin?[fl,fl.name]:{kod:"heic"}}return dene()})}
return dene()})}
f.addEventListener("submit",function(e){e.preventDefault();if(b.disabled)return;var H={},ky=function(x){return x.id.replace(/^pf-/,"").replace(/-(\d+)$/,".$1")};
[].forEach.call(f.querySelectorAll("input,select,textarea"),function(x){if(!x.name||x.type==="file"||x.closest(".pf-hp")||x.closest("[hidden]"))return;var v=(x.value||"").trim();
if(x.required&&!v&&x.type!=="radio"&&x.type!=="checkbox")H[ky(x)]="eksik";else if(v&&x.type==="email"&&x.validity&&x.validity.typeMismatch)H[ky(x)]="eposta";else if(v&&x.validity&&!x.validity.valid)H[ky(x)]="gecersiz"});
var rt=f.querySelector('input[name="basvuru_tipi"]');if(rt&&!f.querySelector('input[name="basvuru_tipi"]:checked'))H.basvuru_tipi="eksik";
var fis=[].slice.call(f.querySelectorAll('input[type="file"]'));fis.forEach(function(x){var n=x.files?x.files.length:0,mn=+x.getAttribute("data-min")||0,mx=+x.getAttribute("data-max")||1,k=ky(x);
if(n<mn)H[k]=n?"az":"eksik";else if(n>mx)H[k]="cok";else[].forEach.call(x.files,function(z){if(!/^(image\/|application\/pdf$)/i.test(z.type)&&!/\.(jpe?g|png|webp|pdf|heic|heif|avif)$/i.test(z.name))H[k]="tur"})});
if(Object.keys(H).length){isaret(H);return}
b.disabled=true;yaz(M.hazir,"bk");
bel().then(function(t){if(!t)throw{kod:"ag"};var post=t.post||1e12,ds=t.dosya||1e12,L=[],pdfT=0,nF=0,H2={};
fis.forEach(function(x){[].forEach.call(x.files,function(z){var pdf=/pdf$/i.test(z.type)||/\.pdf$/i.test(z.name),cap=Math.min(ds,pdf?8388608:10485760);if(pdf){if(z.size>cap)H2[ky(x)]="pdfbuyuk";pdfT+=z.size}else nF++;L.push([x,z,pdf,cap])})});
if(Object.keys(H2).length)throw{H:H2};if(t.adet&&L.length>t.adet)throw{kod:"toplam"};
var bt=nF?Math.floor((post*.92-pdfT-40000)/nF):0;if(nF&&bt<80000)throw{kod:"toplam"};
return Promise.all(L.map(function(q){if(q[2])return[q[0].name,q[1],q[1].name];return foto(q[1],Math.min(q[3],bt)).then(function(r){if(r&&r.kod){var o={};o[ky(q[0])]=r.kod;throw{H:o}}return[q[0].name,r[0],r[1]]})})).then(function(R){
var fd=new FormData();[].forEach.call(f.elements,function(x){if(!x.name||x.type==="file"||x.disabled||x.closest("[hidden]")&&!x.closest(".pf-hp"))return;if((x.type==="checkbox"||x.type==="radio")&&!x.checked)return;fd.append(x.name,x.value)});
R.forEach(function(r){fd.append(r[0],r[1],r[2])});fd.append("bt",t.t);fd.append("bs",t.s);
var bek=Math.max(0,3200-(Date.now()/1000-t.t)*1000);return new Promise(function(ok){setTimeout(function(){ok(fd)},bek)})})}).then(function(fd){yaz(M.gonder,"bk");
return fetch("/partner-basvuru.php",{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json().catch(function(){throw{kod:r.status===413?"toplam":"ag"}})})}).then(function(j){
if(j&&j.ok){f.hidden=true;yaz(j.id?M.ok.replace("{id}",j.id):M.ok0,"ok");return}var k=j&&j.kod||"ag";if(k==="belirtec")tp=null;
if(j&&j.hatalar&&Object.keys(j.hatalar).length)isaret(j.hatalar);else yaz(M[k]||M.ag,"er");b.disabled=false}).catch(function(x){if(x&&x.H)isaret(x.H);else yaz(M[x&&x.kod]||M.ag,"er");b.disabled=false})})})();'''


def alan(id_, lab, tag='input', req=False, typ='text', ek='', ipucu='', icerik=''):
    r = ' <span class="req" aria-hidden="true">*</span>' if req else ''
    a = ' required' if req else ''
    ip = '<p class="ip" id="%s-ip">%s</p>' % (id_, esc(ipucu)) if ipucu else ''
    db = ' aria-describedby="%s-ip"' % id_ if ipucu else ''
    nm = id_[3:]
    if tag == 'input':
        el = '<input id="%s" name="%s" type="%s"%s%s%s>' % (id_, nm, typ, a, db, ek)
    elif tag == 'textarea':
        el = '<textarea id="%s" name="%s"%s%s%s></textarea>' % (id_, nm, a, db, ek)
    else:
        el = '<select id="%s" name="%s"%s%s%s>%s</select>' % (id_, nm, a, db, ek, icerik)
    return '<div><label for="%s">%s%s</label>%s%s</div>' % (id_, esc(lab), r, el, ip)


def dosya(id_, lab, req, ipucu, mn=1, mx=1, coklu=False, sadece_foto=False):
    acc = 'image/*' if sadece_foto else 'image/*,application/pdf'  # HEIC vb. tarayicida JPEG'e cevrilir (asagidaki JS)
    nm = id_[3:] + ('[]' if coklu else '')
    r = ' <span class="req" aria-hidden="true">*</span>' if req else ''
    return ('<div><label for="%s">%s%s</label><input id="%s" name="%s" type="file" accept="%s"%s%s data-min="%d" data-max="%d" aria-describedby="%s-ip">'
            '<p class="ip" id="%s-ip">%s</p></div>' % (id_, esc(lab), r, id_, nm, acc, ' multiple' if coklu else '', ' required' if req else '',
                                                     mn if req else 0, mx, id_, id_, esc(ipucu)))


def arac_satir(L, i, sablon=False):
    f = L['f']
    n = '__N__' if sablon else str(i)
    def g(k, lab, typ, ek):
        return ('<div><label for="pf-a_%s-%s" data-l="%s">%s <span class="req" aria-hidden="true">*</span></label>'
                '<input id="pf-a_%s-%s" data-k="%s" name="a_%s[]" type="%s" required%s></div>' % (k, n, k, esc(lab), k, n, k, k, typ, ek))
    sil = '' if (i == 0 and not sablon) else '<button type="button" class="y-btn ol ar-sil">%s</button>' % esc(f['sil'])
    return ('<fieldset class="ar"><legend>%s %d</legend><div class="g2">%s%s%s%s</div>%s</fieldset>'
            % (esc(MSG[L['_d']]['arac']), i + 1, g('marka', f['marka'], 'text', ' maxlength="80" autocomplete="off"'),
               g('yil', f['yil'], 'number', ' inputmode="numeric" min="1980" max="2027"'),
               g('koltuk', f['koltuk'], 'number', ' inputmode="numeric" min="1" max="60"'),
               g('plaka', f['plaka'], 'text', ' maxlength="12" autocomplete="off" autocapitalize="characters"'), sil))


def form(d, tip, L):
    O = ORTAK[d]; f = L['f']
    s = ['<form class="pf" id="pf" novalidate>', '<p class="ip" style="margin:0 0 12px">%s</p>' % esc(O['zor']),
         '<input type="hidden" name="tip" value="%s"><input type="hidden" name="dil" value="%s">' % (tip, d),
         '<div class="pf-hp" aria-hidden="true"><label for="pf-hp">Website 2</label><input id="pf-hp" name="hp_web" type="text" tabindex="-1" autocomplete="off"></div>']
    tel = lambda: alan('pf-tel', O['telefon'], req=True, typ='tel', ek=' maxlength="24" autocomplete="tel" inputmode="tel" placeholder="%s"' % O['tel_ph'])
    ep = lambda: alan('pf-eposta', O['eposta'], req=True, typ='email', ek=' maxlength="120" autocomplete="email" inputmode="email"')
    if tip == 'acenta':
        ay = '<option value="">%s</option>' % esc(O['sec']) + ''.join('<option value="%s">%s</option>' % (v, AYLIK_G[v]) for v in AYLIK)
        s.append('<fieldset><legend>%s</legend><div class="g2">%s%s%s%s%s%s</div></fieldset>' % (esc(f['g1']),
                 alan('pf-firma', f['firma'], req=True, ek=' maxlength="120" autocomplete="organization"'), alan('pf-marka', f['marka'], ek=' maxlength="120"'),
                 alan('pf-ulke', f['ulke'], req=True, ek=' maxlength="60" autocomplete="country-name"'), alan('pf-sehir', f['sehir'], req=True, ek=' maxlength="60" autocomplete="address-level2"'),
                 alan('pf-belge_no', f['belge_no'], ek=' maxlength="40" autocomplete="off"'), alan('pf-vergi', f['vergi'], ek=' maxlength="80" autocomplete="off"')))
        s.append('<fieldset><legend>%s</legend><div class="g2">%s%s%s%s</div></fieldset>' % (esc(f['g2']),
                 alan('pf-yetkili', f['yetkili'], req=True, ek=' maxlength="80" autocomplete="name"'), tel(), ep(),
                 alan('pf-web', O['web'], ek=' maxlength="160" autocomplete="url" inputmode="url" placeholder="https://"')))
        s.append('<fieldset><legend>%s</legend>%s%s</fieldset>' % (esc(f['g3']), alan('pf-aylik', f['aylik'], tag='select', icerik=ay),
                 alan('pf-mesaj', O['mesaj'], tag='textarea', ek=' maxlength="2000" rows="4"')))
        s.append('<fieldset><legend>%s</legend><p class="ip">%s</p>%s%s</fieldset>' % (esc(O['yetki_bas']), esc(f['belge_not']), dosya('pf-f_belge', f['f_belge'], False, O['dosya_ipucu']),
                 dosya('pf-f_vergi', f['f_vergi'], False, O['dosya_ipucu'])))
    else:
        rd = ('<div class="lb" id="pf-basvuru_tipi-l" data-for="pf-basvuru_tipi">%s <span class="req" aria-hidden="true">*</span></div>'
              '<div class="rd" role="radiogroup" aria-labelledby="pf-basvuru_tipi-l" id="pf-basvuru_tipi"><label><input type="radio" name="basvuru_tipi" value="sahis" checked> %s</label>'
              '<label><input type="radio" name="basvuru_tipi" value="sirket"> %s</label></div>' % (esc(f['basvuru_tipi']), esc(f['sahis']), esc(f['sirket'])))
        s.append('<fieldset><legend>%s</legend>%s<div class="g2">%s<div id="pf-firma-w" hidden>%s</div>%s%s%s</div></fieldset>' % (esc(f['g1']), rd,
                 alan('pf-ad', f['ad'], req=True, ek=' maxlength="80" autocomplete="name"'),
                 alan('pf-firma', f['firma'], ek=' maxlength="120" autocomplete="organization"').replace('</label>', ' <span class="req" aria-hidden="true">*</span></label>', 1),
                 tel(), ep(), alan('pf-sehir', O['sehir'], req=True, ek=' maxlength="60" autocomplete="address-level2"')))
        ck = ''.join('<label><input type="checkbox" name="bolge[]" value="%s"> %s</label>' % (v, esc(t)) for v, t in zip(BOLGE_V, L['bolge']))
        s.append('<fieldset><legend>%s</legend><div class="lb" id="pf-bolge-l">%s</div><div class="bl" role="group" aria-labelledby="pf-bolge-l">%s</div>'
                 '<div class="g2">%s</div><div class="lb">%s</div><div id="pf-araclar">%s</div>'
                 '<template id="pf-arac-t">%s</template><button type="button" class="y-btn ol" id="pf-arac-ekle">%s</button></fieldset>'
                 % (esc(f['g2']), esc(f['bolge']), ck,
                    alan('pf-arac_sayi', f['arac_sayi'], req=True, typ='number', ek=' inputmode="numeric" min="1" max="999"'),
                    esc(f['araclar']), arac_satir(L, 0), arac_satir(L, 0, True), esc(f['ekle'])))
        s.append('<fieldset><legend>%s</legend><div class="g2">%s%s</div>%s</fieldset>' % (esc(f['g3']),
                 alan('pf-deneyim', f['deneyim'], typ='number', ek=' inputmode="numeric" min="0" max="70"'),
                 alan('pf-diller', f['diller'], ek=' maxlength="120" placeholder="%s"' % esc(f['diller_ph'])),
                 alan('pf-mesaj', O['mesaj'], tag='textarea', ek=' maxlength="2000" rows="4"')))
        s.append('<fieldset><legend>%s</legend><p class="ip">%s</p>%s%s%s%s%s%s%s</fieldset>' % (esc(O['yetki_bas']), esc(f['belge_not']),
                 dosya('pf-f_ruhsat', f['f_ruhsat'], False, O['dosya_ipucu']), dosya('pf-f_ehliyet', f['f_ehliyet'], False, O['dosya_ipucu']),
                 dosya('pf-f_src', f['f_src'], False, O['dosya_ipucu']), dosya('pf-f_sigorta', f['f_sigorta'], False, O['dosya_ipucu']),
                 dosya('pf-f_d2', f['f_d2'], False, O['dosya_ipucu']), dosya('pf-f_psiko', f['f_psiko'], False, O['dosya_ipucu']),
                 dosya('pf-f_foto', f['f_foto'], False, f['foto_ipucu'], 0, 6, True, True)))
    s.append('<button type="submit" class="y-btn gn">%s</button>' % esc(O['gonder']))
    s.append('<p class="pf-giz">%s <a href="mailto:info@antalyaairportvip.com">info@antalyaairportvip.com</a>%s <a href="%s">%s</a></p></form>' % (esc(O['giz']), esc(O['giz2']), GIZ[d], esc(O['giz_a'])))
    return ''.join(s)


def sayfa(d, tip):
    L = dict((ACENTA if tip == 'acenta' else SURUCU)[d]); L['_d'] = d
    O = ORTAK[d]
    urls = {x: TB['alt'][x][tip][0] for x in DILLER}
    url = SITE + urls[d]
    assert len(L['desc']) <= 155, (d, tip, len(L['desc']))
    assert len(L['title']) <= 60, (d, tip, len(L['title']))
    alts = ''.join('<link rel="alternate" hreflang="%s" href="%s">' % (x, SITE + urls[x]) for x in DILLER)
    alts += '<link rel="alternate" hreflang="x-default" href="%s">' % (SITE + urls['tr'])
    g = GORSEL[tip]
    og = SITE + g[0] + '-1200.webp'
    firma = {'@type': 'TravelAgency', '@id': SITE + '/#firma', 'name': 'Antalya Airport VIP', 'url': SITE + '/', 'telephone': '+905433442072',
             'email': 'info@antalyaairportvip.com', 'address': {'@type': 'PostalAddress', 'addressLocality': 'Muratpaşa', 'addressRegion': 'Antalya', 'addressCountry': 'TR'}}
    jl = [{'@context': 'https://schema.org', '@type': 'BreadcrumbList', 'itemListElement': [
              {'@type': 'ListItem', 'position': 1, 'name': O['home'], 'item': SITE + ANA[d]}, {'@type': 'ListItem', 'position': 2, 'name': L['bc'], 'item': url}]},
          {'@context': 'https://schema.org', '@type': 'WebPage', '@id': url, 'url': url, 'name': L['title'], 'description': L['desc'], 'inLanguage': d,
           'dateModified': DEGISTI.get(tip, TARIH), 'isPartOf': {'@type': 'WebSite', 'name': 'Antalya Airport VIP', 'url': SITE + '/'}, 'publisher': firma},
          {'@context': 'https://schema.org', '@type': 'FAQPage', 'mainEntity': [
              {'@type': 'Question', 'name': q, 'acceptedAnswer': {'@type': 'Answer', 'text': a}} for q, a in L['sss']]}]
    ld = ''.join('<script type="application/ld+json">%s</script>' % json.dumps(j, ensure_ascii=False, separators=(',', ':')) for j in jl)
    t, ds = esc(L['title']), esc(L['desc'])
    head = ('<!DOCTYPE html>\n<html lang="%s"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">\n'
            '<title>%s</title>\n<meta name="description" content="%s">\n<link rel="canonical" href="%s">\n%s\n'
            '<meta name="robots" content="index,follow,max-image-preview:large">\n<meta name="theme-color" content="#542A7D">\n'
            '<meta property="og:type" content="website"><meta property="og:site_name" content="Antalya Airport VIP"><meta property="og:locale" content="%s">'
            '<meta property="og:title" content="%s"><meta property="og:description" content="%s"><meta property="og:url" content="%s">'
            '<meta property="og:image" content="%s"><meta name="twitter:card" content="summary_large_image">\n%s\n%s%s\n%s\n</head>\n'
            % (d, t, ds, url, alts, LOC[d], t, ds, url, og, ISK[d]['ikon'], ISK[d]['css'], STIL, ld))
    ust = re.sub(r'(data-l="(tr|en|de|ru)" href=")[^"]*', lambda m: m.group(1) + urls[m.group(2)], ISK[d]['ust'])
    bc = '<nav class="y-bc" aria-label="%s"><ol><li><a href="%s">%s</a></li><li aria-current="page">%s</li></ol></nav>\n' % (ISK[d]['bc_aria'], ANA[d], esc(O['home']), esc(L['bc']))
    wa = 'https://wa.me/%s?text=%s' % (WA, quote(L['wa_metin']))
    wab = '<a class="y-btn ol" href="%s" target="_blank" rel="noopener">%s %s</a>' % (esc(wa), WA_SVG, esc(O['wa']))
    pic = ('<picture><img src="%s-%d.webp" srcset="%s-%d.webp %dw, %s-%d.webp %dw" sizes="(max-width:860px) 100vw, 540px" width="%d" height="%d" alt="%s" fetchpriority="high" decoding="async"></picture>'
           % (g[0], g[3], g[0], g[1], g[1], g[0], g[3], g[3], g[3], g[4], esc(L['foto_alt'])))
    govde = ('<div class="p-wrap"><section class="p-hero o2"><div class="tx"><h1>%s</h1><p class="lead">%s</p><div class="p-cta"><a class="y-btn" href="#basvuru">%s</a>%s</div></div>%s</section>'
             % (esc(L['h1']), esc(L['lead']), esc(O['forma']), wab, pic))
    govde += '<section class="p-sec"><h2>%s</h2><ol class="p-steps">%s</ol></section>' % (esc(O['nasil']), ''.join('<li><b>%s</b>%s</li>' % (esc(a), esc(b)) for a, b in L['adim']))
    govde += '<section class="p-sec"><h2>%s</h2><ul class="p-ul">%s</ul></section>' % (esc(O['iste']), ''.join('<li>%s</li>' % esc(x) for x in L['iste']))
    govde += '<section class="p-sec"><h2>%s</h2><ul class="p-ul">%s</ul></section>' % (esc(O['neden']), ''.join('<li>%s</li>' % esc(x) for x in O['neden_l']))
    govde += ('<section class="p-sec" id="basvuru" aria-labelledby="basvuru-b"><h2 id="basvuru-b">%s</h2><div class="pf-m" id="pf-m" role="status" aria-live="polite" tabindex="-1"></div>'
              '<noscript><p class="pf-m er">%s</p></noscript>%s<script type="application/json" id="pf-msg">%s</script></section>'
              % (esc(O['form']), esc(O['noscript']), form(d, tip, L), json.dumps(dict(MSG[d], ok=L['f'].get('ok', MSG[d]['ok'])), ensure_ascii=False).replace('</', '<\\/')))
    govde += ('<section class="p-faq" aria-labelledby="sss-b"><h2 class="y-h" id="sss-b"><span>%s</span></h2>%s</section>'
              % (esc(O['sss']), ''.join('<details class="fq" open><summary>%s</summary><p>%s</p></details>' % (esc(q), esc(a)) for q, a in L['sss'])))
    govde += '<section class="p-sec" style="text-align:center"><h2>%s</h2><p>%s</p><div class="p-cta" style="justify-content:center">%s</div></section></div>' % (esc(O['soru']), esc(O['soru_p']), wab)
    s = head + ust + bc + '<main id="main">\n' + govde + '\n<script>' + JS + '</script>\n' + ISK[d]['alt']
    if d in ('de', 'ru'):
        s = s.replace('>TÜRSAB No 13848<', '>%s<' % {'de': 'TÜRSAB-Nr. 13848', 'ru': 'TÜRSAB № 13848'}[d])
    return urls[d].lstrip('/'), s


def main():
    for tip in ('acenta', 'surucu'):
        for d in DILLER:
            p, s = sayfa(d, tip)
            f = os.path.join(KOK, p)
            eski = open(f, encoding='utf-8').read() if os.path.exists(f) else None
            if eski != s:
                with open(f, 'w', encoding='utf-8', newline='\n') as g:
                    g.write(s)
            print('%-28s %6d B%s' % (p, len(s.encode()), '' if eski != s else ' (ayni)'))


if __name__ == '__main__':
    main()
