/* Antalya Airport VIP – Acenta Partner uygulamasi. Sunucu: /acenta-api.php (oturum cerezi AAVPA, httponly). Yer arama ve site fiyati: /harita.php (sitenin herkese acik API'si).
   Fiyat sunucuda yeniden hesaplanir; farkliysa kayit yapilmaz ve yeni fiyat gosterilir. Tarayicida yalniz dil secimi saklanir. */
(function () {
  "use strict";
  var API = "/acenta-api.php", HM = "/harita.php";
  var T = {
    tr: {baslik:"Acenta Partner",dil:"Dil",giris:"Giriş",girisAc:"Antalya Airport VIP’in size gönderdiği kullanıcı adı ve şifreyle giriş yapın.",kul:"Kullanıcı adı",sifre:"Şifre",girisYap:"Giriş yap",
      yeni:"Yeni rezervasyon",nereden:"Nereden",nereye:"Nereye",havalimani:"Havalimanı",degis:"⇅ Yönü değiştir",tarih:"Tarih",saatAl:"Alınış saati",saatInis:"Uçak iniş saati",saatKalkis:"Uçuş kalkış saati",ucusKalkis:"Uçuş kalkış saati (isteğe bağlı)",ucusNo:"Uçuş numarası",
      kisi:"Kişi sayısı",bebek:"Bebek koltuğu",gd:"Gidiş-dönüş (dönüş transferi de ekle)",dTarih:"Dönüş tarihi",dAlis:"Dönüşte alınış saati (isteğe bağlı)",bebek2:"Dönüşte bebek koltuğu",misafir:"Misafir",ad:"Ad soyad",tel:"Telefon (ülke koduyla)",tel2:"İkinci irtibat numarası (isteğe bağlı)",eposta:"E-posta (isteğe bağlı)",mDil:"Misafirin dili",
      adres:"Otel / adres notu (isteğe bağlı)",aref:"Sizin referans numaranız (isteğe bağlı)",not:"Not (isteğe bağlı)",odeme:"Ödeme",cari:"Cari hesap",cariAc:"İndirimli fiyat hesabınıza borç yazılır; araçta ödeme alınmaz.",arac:"Araçta ödeme",aracAc:"Misafir ödemeyi araçta sürücüye yapar.",
      gonder:"Rezervasyonu gönder",tamam:"Rezervasyon alındı",tamamAc:"Rezervasyon Antalya Airport VIP’e iletildi. Durumunu ve atanan sürücüyü “Rezervasyonlarım” bölümünden izleyebilirsiniz.",yeniBir:"Yeni rezervasyon",
      liste:"Rezervasyonlarım",yenile:"Yenile",hesap:"Hesabım",bakAc:"Eksi bakiye: bize borcunuz; artı bakiye: alacağınız. İptal edilen transferler hesaba yansımaz.",bas:"Başlangıç",bit:"Bitiş",goster:"Göster",pdf:"Ekstre (PDF)",
      yeniK:"Yeni",listeK:"Rezervasyonlar",hesapK:"Hesabım",cikis:"Çıkış",ara:"En az 2 harf yazıp listeden seçin",secildi:"Seçildi: ",sonucYok:"Sonuç yok",
      arac1:"Araç: Mercedes Vito (1–6 kişi)",arac2:"Araç: Mercedes Sprinter (7–11 kişi)",arac3:"Araç: Midibüs (12–20 kişi)",pbL:"Ödeme para birimi",kurN:"Kur: 1 %c = %k TL · dövizde her transfer 5’in katına yukarı yuvarlanır (sitedeki gibi).",kurYok:"Güncel kur alınamadı; şimdilik yalnız TL seçilebilir.",kur_yok:"Güncel kur alınamadı. Lütfen TL seçin ya da biraz sonra tekrar deneyin.",fiyatSor:"Midibüs: fiyat sorunuz. Rezervasyon gönderilir; fiyatı Antalya Airport VIP belirler ve hesabınıza o zaman yazılır.",fBek:"Fiyat bekleniyor",siteF:"Site fiyatı",indirim:"İndirim",acentaF:"Sizin fiyatınız",gidis:"gidiş",donus:"dönüş",toplam:"toplam",
      cariNot:"Hesabınıza borç yazılacak: ",aracNot1:"Misafir araçta öder: ",aracNot2:" · Hesabınıza alacak: ",fiyatYok:"Bu güzergâh için fiyat hesaplanamadı. Lütfen bizimle iletişime geçin.",fiyatBek:"Fiyat hesaplanıyor…",
      e_nokta:"Nereden ve nereye için listeden bir yer seçin.",e_ayni:"Nereden ve nereye aynı olamaz.",e_pax:"Kişi sayısını kontrol edin.",e_odeme:"Ödeme türünü seçin.",e_name:"Misafirin adını yazın.",e_tel:"Telefonu ülke koduyla yazın (ör. +49…).",
      e_email:"E-posta geçersiz.",e_date:"Tarih ve saati kontrol edin: alınış en az %d saat sonra olmalı.",e_ftime:"Uçuş saati geçersiz.",e_rdate:"Dönüş tarih ve saatini kontrol edin.",e_rpick:"Dönüş alınış saati geçersiz.",e_flight:"Uçuş numarasını yazın.",
      fiyatDegisti:"Fiyat güncellendi. Lütfen yeni fiyatı kontrol edip tekrar gönderin.",fiyat_yok:"Bu güzergâh için fiyat hesaplanamadı.",limit:"Çok fazla istek. Biraz sonra tekrar deneyin.",ag:"Bağlantı hatası. İnternetinizi kontrol edip tekrar deneyin.",
      girisHata:"Kullanıcı adı veya şifre hatalı.",kilit:"Çok fazla hatalı deneme. %d dakika sonra tekrar deneyin.",oturum:"Oturumunuz kapandı. Lütfen tekrar giriş yapın.",gonderiliyor:"Gönderiliyor…",
      d_bekliyor:"Alındı",d_atandi:"Sürücü atandı",d_gonderildi:"Sürücü atandı",d_alindi:"Misafir alındı",d_tamam:"Tamamlandı",d_iptal:"İptal edildi",talep:"İptal talebi gönderildi",
      surucu:"Sürücü: ",plaka:"Plaka: ",kisiK:" kişi",iptalTalep:"İptal talebi gönder",iptalSor:"Bu transfer için iptal talebi gönderilsin mi?",iptalNeden:"İptal nedeni (isteğe bağlı):",iptalOk:"İptal talebiniz iletildi.",
      listeBos:"Henüz rezervasyon yok.",hareketBos:"Bu dönemde hareket yok.",borc:"Borç",alacak:"Alacak",bakiye:"Bakiye",bakSifir:"Bakiye: 0",refNo:"Ref: ",odemeCari:"Cari",odemeArac:"Araçta ödeme",
      cikisOk:"Çıkış yapıldı.",mesafe:"Mesafe"},
    en: {baslik:"Agency Partner",dil:"Language",giris:"Sign in",girisAc:"Sign in with the username and password Antalya Airport VIP sent you.",kul:"Username",sifre:"Password",girisYap:"Sign in",
      yeni:"New booking",nereden:"From",nereye:"To",havalimani:"Airport",degis:"⇅ Swap direction",tarih:"Date",saatAl:"Pick-up time",saatInis:"Flight landing time",saatKalkis:"Flight departure time",ucusKalkis:"Flight departure time (optional)",ucusNo:"Flight number",
      kisi:"Passengers",bebek:"Baby seat",gd:"Return trip (add the return transfer)",dTarih:"Return date",dAlis:"Return pick-up time (optional)",bebek2:"Baby seat on return",misafir:"Guest",ad:"Full name",tel:"Phone (with country code)",tel2:"Second contact number (optional)",eposta:"E-mail (optional)",mDil:"Guest language",
      adres:"Hotel / address note (optional)",aref:"Your reference number (optional)",not:"Note (optional)",odeme:"Payment",cari:"On account",cariAc:"The discounted price is debited to your account; no payment in the vehicle.",arac:"Pay in vehicle",aracAc:"The guest pays the driver in the vehicle.",
      gonder:"Send booking",tamam:"Booking received",tamamAc:"The booking was sent to Antalya Airport VIP. Follow its status and the assigned driver under “My bookings”.",yeniBir:"New booking",
      liste:"My bookings",yenile:"Refresh",hesap:"My account",bakAc:"Negative balance: you owe us; positive balance: we owe you. Cancelled transfers are not included.",bas:"From",bit:"To",goster:"Show",pdf:"Statement (PDF)",
      yeniK:"New",listeK:"Bookings",hesapK:"Account",cikis:"Sign out",ara:"Type at least 2 letters and pick from the list",secildi:"Selected: ",sonucYok:"No results",
      arac1:"Vehicle: Mercedes Vito (1–6 passengers)",arac2:"Vehicle: Mercedes Sprinter (7–11 passengers)",arac3:"Vehicle: Midibus (12–20 passengers)",pbL:"Payment currency",kurN:"Rate: 1 %c = %k TL · in foreign currency each transfer is rounded up to a multiple of 5 (as on the website).",kurYok:"No current exchange rate; only TL can be selected for now.",kur_yok:"No current exchange rate. Please choose TL or try again later.",fiyatSor:"Midibus: price on request. The booking is sent; Antalya Airport VIP sets the price and it is booked to your account then.",fBek:"Price to be confirmed",siteF:"Website price",indirim:"Discount",acentaF:"Your price",gidis:"outbound",donus:"return",toplam:"total",
      cariNot:"Debited to your account: ",aracNot1:"Guest pays in vehicle: ",aracNot2:" · Credited to you: ",fiyatYok:"No price could be calculated for this route. Please contact us.",fiyatBek:"Calculating price…",
      e_nokta:"Pick a place from the list for From and To.",e_ayni:"From and To cannot be the same.",e_pax:"Check the number of passengers.",e_odeme:"Choose a payment type.",e_name:"Enter the guest’s name.",e_tel:"Enter the phone with country code (e.g. +49…).",
      e_email:"Invalid e-mail.",e_date:"Check date and time: pick-up must be at least %d hours from now.",e_ftime:"Invalid flight time.",e_rdate:"Check the return date and time.",e_rpick:"Invalid return pick-up time.",e_flight:"Enter the flight number.",
      fiyatDegisti:"The price was updated. Please check the new price and send again.",fiyat_yok:"No price could be calculated for this route.",limit:"Too many requests. Please try again later.",ag:"Connection error. Check your internet and try again.",
      girisHata:"Wrong username or password.",kilit:"Too many failed attempts. Try again in %d minutes.",oturum:"Your session ended. Please sign in again.",gonderiliyor:"Sending…",
      d_bekliyor:"Received",d_atandi:"Driver assigned",d_gonderildi:"Driver assigned",d_alindi:"Guest picked up",d_tamam:"Completed",d_iptal:"Cancelled",talep:"Cancellation requested",
      surucu:"Driver: ",plaka:"Plate: ",kisiK:" pax",iptalTalep:"Request cancellation",iptalSor:"Send a cancellation request for this transfer?",iptalNeden:"Reason (optional):",iptalOk:"Your cancellation request was sent.",
      listeBos:"No bookings yet.",hareketBos:"No transactions in this period.",borc:"Debit",alacak:"Credit",bakiye:"Balance",bakSifir:"Balance: 0",refNo:"Ref: ",odemeCari:"On account",odemeArac:"Pay in vehicle",
      cikisOk:"Signed out.",mesafe:"Distance"},
    de: {baslik:"Agentur-Partner",dil:"Sprache",giris:"Anmelden",girisAc:"Melden Sie sich mit dem Benutzernamen und Passwort an, die Antalya Airport VIP Ihnen gesendet hat.",kul:"Benutzername",sifre:"Passwort",girisYap:"Anmelden",
      yeni:"Neue Buchung",nereden:"Von",nereye:"Nach",havalimani:"Flughafen",degis:"⇅ Richtung tauschen",tarih:"Datum",saatAl:"Abholzeit",saatInis:"Landezeit",saatKalkis:"Abflugzeit",ucusKalkis:"Abflugzeit (optional)",ucusNo:"Flugnummer",
      kisi:"Personen",bebek:"Babysitz",gd:"Hin- und Rückfahrt (Rücktransfer hinzufügen)",dTarih:"Rückfahrdatum",dAlis:"Abholzeit Rückfahrt (optional)",bebek2:"Babysitz Rückfahrt",misafir:"Gast",ad:"Vor- und Nachname",tel:"Telefon (mit Ländervorwahl)",tel2:"Zweite Kontaktnummer (optional)",eposta:"E-Mail (optional)",mDil:"Sprache des Gastes",
      adres:"Hotel / Adresshinweis (optional)",aref:"Ihre Referenznummer (optional)",not:"Notiz (optional)",odeme:"Zahlung",cari:"Auf Rechnung",cariAc:"Der rabattierte Preis wird Ihrem Konto belastet; keine Zahlung im Fahrzeug.",arac:"Zahlung im Fahrzeug",aracAc:"Der Gast zahlt im Fahrzeug beim Fahrer.",
      gonder:"Buchung senden",tamam:"Buchung eingegangen",tamamAc:"Die Buchung wurde an Antalya Airport VIP gesendet. Status und zugewiesenen Fahrer sehen Sie unter „Meine Buchungen“.",yeniBir:"Neue Buchung",
      liste:"Meine Buchungen",yenile:"Aktualisieren",hesap:"Mein Konto",bakAc:"Negativer Saldo: Sie schulden uns; positiver Saldo: wir schulden Ihnen. Stornierte Transfers sind nicht enthalten.",bas:"Von",bit:"Bis",goster:"Anzeigen",pdf:"Kontoauszug (PDF)",
      yeniK:"Neu",listeK:"Buchungen",hesapK:"Konto",cikis:"Abmelden",ara:"Mindestens 2 Buchstaben eingeben und aus der Liste wählen",secildi:"Gewählt: ",sonucYok:"Keine Treffer",
      arac1:"Fahrzeug: Mercedes Vito (1–6 Personen)",arac2:"Fahrzeug: Mercedes Sprinter (7–11 Personen)",arac3:"Fahrzeug: Midibus (12–20 Personen)",pbL:"Zahlungswährung",kurN:"Kurs: 1 %c = %k TL · in Fremdwährung wird jeder Transfer auf ein Vielfaches von 5 aufgerundet (wie auf der Website).",kurYok:"Kein aktueller Wechselkurs; vorerst nur TL wählbar.",kur_yok:"Kein aktueller Wechselkurs. Bitte TL wählen oder später erneut versuchen.",fiyatSor:"Midibus: Preis auf Anfrage. Die Buchung wird gesendet; Antalya Airport VIP legt den Preis fest, erst dann wird er Ihrem Konto gebucht.",fBek:"Preis folgt",siteF:"Webpreis",indirim:"Rabatt",acentaF:"Ihr Preis",gidis:"Hinfahrt",donus:"Rückfahrt",toplam:"gesamt",
      cariNot:"Ihrem Konto belastet: ",aracNot1:"Gast zahlt im Fahrzeug: ",aracNot2:" · Ihnen gutgeschrieben: ",fiyatYok:"Für diese Strecke konnte kein Preis berechnet werden. Bitte kontaktieren Sie uns.",fiyatBek:"Preis wird berechnet…",
      e_nokta:"Wählen Sie für Von und Nach einen Ort aus der Liste.",e_ayni:"Von und Nach dürfen nicht gleich sein.",e_pax:"Personenzahl prüfen.",e_odeme:"Zahlungsart wählen.",e_name:"Namen des Gastes eingeben.",e_tel:"Telefon mit Ländervorwahl eingeben (z. B. +49…).",
      e_email:"Ungültige E-Mail.",e_date:"Datum und Uhrzeit prüfen: Abholung frühestens in %d Stunden.",e_ftime:"Ungültige Flugzeit.",e_rdate:"Rückfahrdatum und -zeit prüfen.",e_rpick:"Ungültige Abholzeit Rückfahrt.",e_flight:"Flugnummer eingeben.",
      fiyatDegisti:"Der Preis wurde aktualisiert. Bitte prüfen und erneut senden.",fiyat_yok:"Für diese Strecke konnte kein Preis berechnet werden.",limit:"Zu viele Anfragen. Bitte später erneut versuchen.",ag:"Verbindungsfehler. Internet prüfen und erneut versuchen.",
      girisHata:"Benutzername oder Passwort falsch.",kilit:"Zu viele Fehlversuche. In %d Minuten erneut versuchen.",oturum:"Ihre Sitzung ist abgelaufen. Bitte erneut anmelden.",gonderiliyor:"Wird gesendet…",
      d_bekliyor:"Eingegangen",d_atandi:"Fahrer zugewiesen",d_gonderildi:"Fahrer zugewiesen",d_alindi:"Gast abgeholt",d_tamam:"Abgeschlossen",d_iptal:"Storniert",talep:"Stornierung angefragt",
      surucu:"Fahrer: ",plaka:"Kennzeichen: ",kisiK:" Pers.",iptalTalep:"Stornierung anfragen",iptalSor:"Stornierungsanfrage für diesen Transfer senden?",iptalNeden:"Grund (optional):",iptalOk:"Ihre Stornierungsanfrage wurde gesendet.",
      listeBos:"Noch keine Buchungen.",hareketBos:"Keine Buchungen in diesem Zeitraum.",borc:"Soll",alacak:"Haben",bakiye:"Saldo",bakSifir:"Saldo: 0",refNo:"Ref: ",odemeCari:"Auf Rechnung",odemeArac:"Zahlung im Fahrzeug",
      cikisOk:"Abgemeldet.",mesafe:"Entfernung"},
    ru: {baslik:"Агентство-партнёр",dil:"Язык",giris:"Вход",girisAc:"Войдите с логином и паролем, которые прислал Antalya Airport VIP.",kul:"Логин",sifre:"Пароль",girisYap:"Войти",
      yeni:"Новая бронь",nereden:"Откуда",nereye:"Куда",havalimani:"Аэропорт",degis:"⇅ Поменять направление",tarih:"Дата",saatAl:"Время подачи",saatInis:"Время посадки самолёта",saatKalkis:"Время вылета",ucusKalkis:"Время вылета (необязательно)",ucusNo:"Номер рейса",
      kisi:"Пассажиров",bebek:"Детское кресло",gd:"Туда и обратно (добавить обратный трансфер)",dTarih:"Дата обратного трансфера",dAlis:"Время подачи обратно (необязательно)",bebek2:"Детское кресло обратно",misafir:"Гость",ad:"Имя и фамилия",tel:"Телефон (с кодом страны)",tel2:"Второй контактный номер (необязательно)",eposta:"E-mail (необязательно)",mDil:"Язык гостя",
      adres:"Отель / адрес (необязательно)",aref:"Ваш номер брони (необязательно)",not:"Примечание (необязательно)",odeme:"Оплата",cari:"По счёту",cariAc:"Цена со скидкой записывается в долг на ваш счёт; оплаты в машине нет.",arac:"Оплата в машине",aracAc:"Гость платит водителю в машине.",
      gonder:"Отправить бронь",tamam:"Бронь получена",tamamAc:"Бронь отправлена в Antalya Airport VIP. Статус и назначенного водителя смотрите в разделе «Мои брони».",yeniBir:"Новая бронь",
      liste:"Мои брони",yenile:"Обновить",hesap:"Мой счёт",bakAc:"Минус: вы должны нам; плюс: мы должны вам. Отменённые трансферы не учитываются.",bas:"С",bit:"По",goster:"Показать",pdf:"Выписка (PDF)",
      yeniK:"Новая",listeK:"Брони",hesapK:"Счёт",cikis:"Выйти",ara:"Введите минимум 2 буквы и выберите из списка",secildi:"Выбрано: ",sonucYok:"Ничего не найдено",
      arac1:"Машина: Mercedes Vito (1–6 пассажиров)",arac2:"Машина: Mercedes Sprinter (7–11 пассажиров)",arac3:"Машина: Микроавтобус (12–20 пассажиров)",pbL:"Валюта оплаты",kurN:"Курс: 1 %c = %k TL · в валюте каждый трансфер округляется вверх до кратного 5 (как на сайте).",kurYok:"Нет актуального курса; пока можно выбрать только TL.",kur_yok:"Нет актуального курса. Выберите TL или попробуйте позже.",fiyatSor:"Микроавтобус: цена по запросу. Бронь отправляется; Antalya Airport VIP назначит цену, и тогда она будет записана на ваш счёт.",fBek:"Цена уточняется",siteF:"Цена сайта",indirim:"Скидка",acentaF:"Ваша цена",gidis:"туда",donus:"обратно",toplam:"итого",
      cariNot:"В долг на ваш счёт: ",aracNot1:"Гость платит в машине: ",aracNot2:" · Вам зачисляется: ",fiyatYok:"Не удалось рассчитать цену для этого маршрута. Свяжитесь с нами.",fiyatBek:"Расчёт цены…",
      e_nokta:"Выберите места «Откуда» и «Куда» из списка.",e_ayni:"«Откуда» и «Куда» не могут совпадать.",e_pax:"Проверьте число пассажиров.",e_odeme:"Выберите способ оплаты.",e_name:"Введите имя гостя.",e_tel:"Введите телефон с кодом страны (напр. +7…).",
      e_email:"Неверный e-mail.",e_date:"Проверьте дату и время: подача не ранее чем через %d ч.",e_ftime:"Неверное время рейса.",e_rdate:"Проверьте дату и время обратного трансфера.",e_rpick:"Неверное время подачи обратно.",e_flight:"Введите номер рейса.",
      fiyatDegisti:"Цена обновилась. Проверьте новую цену и отправьте снова.",fiyat_yok:"Не удалось рассчитать цену для этого маршрута.",limit:"Слишком много запросов. Попробуйте позже.",ag:"Ошибка соединения. Проверьте интернет и попробуйте снова.",
      girisHata:"Неверный логин или пароль.",kilit:"Слишком много неудачных попыток. Попробуйте через %d мин.",oturum:"Сеанс завершён. Войдите снова.",gonderiliyor:"Отправка…",
      d_bekliyor:"Получено",d_atandi:"Водитель назначен",d_gonderildi:"Водитель назначен",d_alindi:"Гость встречен",d_tamam:"Завершено",d_iptal:"Отменено",talep:"Запрошена отмена",
      surucu:"Водитель: ",plaka:"Номер: ",kisiK:" чел.",iptalTalep:"Запросить отмену",iptalSor:"Отправить запрос на отмену этого трансфера?",iptalNeden:"Причина (необязательно):",iptalOk:"Запрос на отмену отправлен.",
      listeBos:"Броней пока нет.",hareketBos:"За этот период операций нет.",borc:"Дебет",alacak:"Кредит",bakiye:"Сальдо",bakSifir:"Сальдо: 0",refNo:"Ref: ",odemeCari:"По счёту",odemeArac:"Оплата в машине",
      cikisOk:"Вы вышли.",mesafe:"Расстояние"}
  };
  var T2 = { // sozlesme, cari bakiye, indirim secimi, giris bilgisi degistirme, voucher, degisiklik talebi, gec iptal / no-show
    tr: {soz:"Sözleşme",sozAc:"Devam etmek için Antalya Airport VIP partner koşullarını okuyup kabul edin.",kabul:"Kabul ediyorum",sozOk:"Teşekkürler, kabulünüz kaydedildi.",sozSurum:"Sürüm ",
      cariK:"Cari bakiyeniz: ",
      indSor:"İndirimi nasıl kullanmak istersiniz?",indM:"İndirimi misafire ver",indMAc:"Misafir araçta indirimli fiyatı öder; hesabınıza ayrıca pay yazılmaz.",indA:"Komisyon olarak hesabıma yaz",indAAc:"Misafir araçta indirimsiz site fiyatını öder; transfer tamamlanıp ödeme alındığında indirim tutarı hesabınıza alacak yazılır (misafir gelmezse yazılmaz).",lM:"indirim misafire",lA:"komisyon hesabınıza",
      gbT:"Kullanıcı adı ve şifre değiştir",gbAc:"Yalnız değiştirmek istediğinizi doldurun. Şu anki şifrenizi unuttuysanız Antalya Airport VIP’ten yeni şifre isteyin.",gbSu:"Şu anki kullanıcı adınız: ",gbKul:"Yeni kullanıcı adı (isteğe bağlı)",gbSif:"Yeni şifre (isteğe bağlı, en az 8 karakter)",gbEski:"Şu anki şifreniz",gbGoster:"Şifreleri göster",gbKaydet:"Kaydet",gbOk:"Giriş bilgileriniz değişti. Bundan sonra yeni bilgilerle giriş yapın.",gb_eski:"Şu anki şifreniz hatalı.",gb_kul:"Kullanıcı adı en az 3 karakter olmalı; yalnız küçük harf (a–z), rakam, nokta ve tire kullanın.",gb_kulvar:"Bu kullanıcı adı kullanılıyor. Başka bir ad yazın.",gb_sifre:"Yeni şifre en az 8 karakter olmalı.",gb_bos:"Yeni kullanıcı adı ya da yeni şifre yazın.",
      gecIptal:"Geç iptal – ücret iade edilmez",noshow:"Misafir gelmedi (no-show)",
      gecUyari:"Alınışa %d saatten az kaldı: geç iptalde cari ücret iade edilmez.",voucher:"Voucher (PDF)",degTalep:"Değişiklik talebi",degAc:"Yalnız değişmesini istediğiniz alanları doldurun. Antalya Airport VIP değişikliği yapınca talep “işlendi” olur.",
      degGonder:"Talebi gönder",degOk:"Değişiklik talebiniz iletildi.",degBos:"En az bir alanı doldurun.",degBek:"Değişiklik talebi: bekliyor",degIs:"Değişiklik talebi: işlendi",
      yTarih:"Yeni tarih",ySaat:"Yeni saat",yUcus:"Yeni uçuş numarası",yKisi:"Yeni kişi sayısı",yNot:"Not",zaten:"Bu kayıt için bekleyen bir talep var.",durumH:"Bu kayıt için artık talep gönderilemez."},
    en: {soz:"Agreement",sozAc:"To continue, please read and accept the Antalya Airport VIP partner terms.",kabul:"I accept",sozOk:"Thank you, your acceptance was recorded.",sozSurum:"Version ",
      cariK:"Account balance: ",
      indSor:"How would you like to use the discount?",indM:"Give the discount to the guest",indMAc:"The guest pays the discounted price in the vehicle; nothing is credited to your account.",indA:"Credit it to my account as commission",indAAc:"The guest pays the full website price in the vehicle; once the transfer is completed and paid, the discount amount is credited to your account (not for no-shows).",lM:"discount to guest",lA:"commission to you",
      gbT:"Change username and password",gbAc:"Fill in only what you want to change. If you have forgotten your current password, ask Antalya Airport VIP for a new one.",gbSu:"Your current username: ",gbKul:"New username (optional)",gbSif:"New password (optional, at least 8 characters)",gbEski:"Your current password",gbGoster:"Show passwords",gbKaydet:"Save",gbOk:"Your login details have been changed. Please use the new details from now on.",gb_eski:"Your current password is not correct.",gb_kul:"The username needs at least 3 characters; use only lowercase letters (a–z), digits, dots and hyphens.",gb_kulvar:"This username is already taken. Please choose another one.",gb_sifre:"The new password needs at least 8 characters.",gb_bos:"Enter a new username or a new password.",
      gecIptal:"Late cancellation – not refunded",noshow:"Guest did not show up (no-show)",
      gecUyari:"Less than %d hours before pick-up: for a late cancellation the on-account price is not refunded.",voucher:"Voucher (PDF)",degTalep:"Change request",degAc:"Fill in only the fields you want to change. When Antalya Airport VIP has made the change, the request is marked “done”.",
      degGonder:"Send request",degOk:"Your change request was sent.",degBos:"Fill in at least one field.",degBek:"Change request: pending",degIs:"Change request: done",
      yTarih:"New date",ySaat:"New time",yUcus:"New flight number",yKisi:"New number of passengers",yNot:"Note",zaten:"There is already a pending request for this booking.",durumH:"No more requests can be sent for this booking."},
    de: {soz:"Vereinbarung",sozAc:"Bitte lesen und akzeptieren Sie die Partnerbedingungen von Antalya Airport VIP, um fortzufahren.",kabul:"Ich akzeptiere",sozOk:"Danke, Ihre Zustimmung wurde gespeichert.",sozSurum:"Version ",
      cariK:"Ihr Kontostand: ",
      indSor:"Wie möchten Sie den Rabatt verwenden?",indM:"Rabatt an den Gast weitergeben",indMAc:"Der Gast zahlt im Fahrzeug den rabattierten Preis; Ihrem Konto wird nichts gutgeschrieben.",indA:"Als Provision meinem Konto gutschreiben",indAAc:"Der Gast zahlt im Fahrzeug den vollen Webpreis; nach abgeschlossener und bezahlter Fahrt wird der Rabattbetrag Ihrem Konto gutgeschrieben (nicht bei Nichterscheinen).",lM:"Rabatt an den Gast",lA:"Provision für Sie",
      gbT:"Benutzernamen und Passwort ändern",gbAc:"Füllen Sie nur aus, was Sie ändern möchten. Wenn Sie Ihr aktuelles Passwort vergessen haben, fordern Sie bei Antalya Airport VIP ein neues an.",gbSu:"Ihr aktueller Benutzername: ",gbKul:"Neuer Benutzername (optional)",gbSif:"Neues Passwort (optional, mindestens 8 Zeichen)",gbEski:"Ihr aktuelles Passwort",gbGoster:"Passwörter anzeigen",gbKaydet:"Speichern",gbOk:"Ihre Zugangsdaten wurden geändert. Bitte melden Sie sich ab jetzt mit den neuen Daten an.",gb_eski:"Ihr aktuelles Passwort ist nicht richtig.",gb_kul:"Der Benutzername braucht mindestens 3 Zeichen; nur Kleinbuchstaben (a–z), Ziffern, Punkt und Bindestrich.",gb_kulvar:"Dieser Benutzername ist bereits vergeben. Bitte wählen Sie einen anderen.",gb_sifre:"Das neue Passwort braucht mindestens 8 Zeichen.",gb_bos:"Geben Sie einen neuen Benutzernamen oder ein neues Passwort ein.",
      gecIptal:"Späte Stornierung – keine Erstattung",noshow:"Gast nicht erschienen (No-Show)",
      gecUyari:"Weniger als %d Stunden vor der Abholung: bei später Stornierung wird der Preis auf Rechnung nicht erstattet.",voucher:"Voucher (PDF)",degTalep:"Änderungswunsch",degAc:"Füllen Sie nur die Felder aus, die geändert werden sollen. Nach der Änderung durch Antalya Airport VIP wird der Wunsch als „erledigt“ markiert.",
      degGonder:"Wunsch senden",degOk:"Ihr Änderungswunsch wurde gesendet.",degBos:"Mindestens ein Feld ausfüllen.",degBek:"Änderungswunsch: offen",degIs:"Änderungswunsch: erledigt",
      yTarih:"Neues Datum",ySaat:"Neue Uhrzeit",yUcus:"Neue Flugnummer",yKisi:"Neue Personenzahl",yNot:"Notiz",zaten:"Für diese Buchung gibt es bereits einen offenen Wunsch.",durumH:"Für diese Buchung können keine Wünsche mehr gesendet werden."},
    ru: {soz:"Соглашение",sozAc:"Чтобы продолжить, прочитайте и примите условия партнёрства Antalya Airport VIP.",kabul:"Принимаю",sozOk:"Спасибо, ваше согласие сохранено.",sozSurum:"Версия ",
      cariK:"Баланс вашего счёта: ",
      indSor:"Как вы хотите использовать скидку?",indM:"Отдать скидку гостю",indMAc:"Гость платит в машине цену со скидкой; на ваш счёт ничего не зачисляется.",indA:"Зачислить на мой счёт как комиссию",indAAc:"Гость платит в машине полную цену сайта; после выполненного и оплаченного трансфера сумма скидки зачисляется на ваш счёт (при неявке гостя не зачисляется).",lM:"скидка гостю",lA:"комиссия вам",
      gbT:"Изменить логин и пароль",gbAc:"Заполните только то, что хотите изменить. Если вы забыли текущий пароль, запросите новый у Antalya Airport VIP.",gbSu:"Ваш текущий логин: ",gbKul:"Новый логин (необязательно)",gbSif:"Новый пароль (необязательно, не менее 8 символов)",gbEski:"Ваш текущий пароль",gbGoster:"Показать пароли",gbKaydet:"Сохранить",gbOk:"Данные для входа изменены. Теперь входите с новыми данными.",gb_eski:"Текущий пароль указан неверно.",gb_kul:"Логин должен содержать не менее 3 символов: только строчные латинские буквы (a–z), цифры, точка и дефис.",gb_kulvar:"Этот логин уже занят. Выберите другой.",gb_sifre:"Новый пароль должен содержать не менее 8 символов.",gb_bos:"Введите новый логин или новый пароль.",
      gecIptal:"Поздняя отмена – без возврата",noshow:"Гость не явился (no-show)",
      gecUyari:"До подачи меньше %d ч: при поздней отмене стоимость по счёту не возвращается.",voucher:"Ваучер (PDF)",degTalep:"Запрос на изменение",degAc:"Заполните только поля, которые нужно изменить. Когда Antalya Airport VIP внесёт изменение, запрос будет отмечен как «выполнен».",
      degGonder:"Отправить запрос",degOk:"Запрос на изменение отправлен.",degBos:"Заполните хотя бы одно поле.",degBek:"Запрос на изменение: ожидает",degIs:"Запрос на изменение: выполнен",
      yTarih:"Новая дата",ySaat:"Новое время",yUcus:"Новый номер рейса",yKisi:"Новое число пассажиров",yNot:"Примечание",zaten:"По этой брони уже есть ожидающий запрос.",durumH:"По этой брони больше нельзя отправлять запросы."}
  };
  Object.keys(T2).forEach(function (d) { Object.keys(T2[d]).forEach(function (k) { T[d][k] = T2[d][k]; }); });
  T.tr.hvAd = "Antalya Havalimanı (AYT)"; T.en.hvAd = "Antalya Airport (AYT)"; T.de.hvAd = "Flughafen Antalya (AYT)"; T.ru.hvAd = "Аэропорт Анталии (AYT)";
  function yerAd(s) { return s === T.tr.hvAd ? t("hvAd") : s; } // kayitta havalimani hep Turkce adiyla durur
  var EKD = window.AAV_ACENTA_DIL || {}; Object.keys(EKD).forEach(function (d) { T[d] = EKD[d]; }); // sitenin yeni dilleri (diller.js)
  var BOSLUK = {ru: 1, pl: 1, uk: 1, cs: 1, fr: 1, lt: 1, sv: 1, hu: 1}; // binlik ayraci bosluk olan diller
  var KUR = null, PBE = "", KURT = "", SYM = {TRY: "TL", EUR: "€", USD: "$", GBP: "£"}, MINDK = 120, DOTO = false, D = "tr", CSRF = "", ORAN = 0, AYAR = null, CARI = {}, GECS = 12, SOZ = null, KULAD = "";
  var P = {A: null, B: null}, FY = null, FYK = "";
  function $(i) { return document.getElementById(i); }
  function t(k) { return (T[D] && T[D][k]) || T.tr[k] || k; }
  function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt !== undefined && txt !== null) e.textContent = String(txt); return e; }
  function para(n, pb) { var s = (Math.round(Number(n) * 100) / 100).toFixed(2), p = s.split("."), ng = p[0].charAt(0) === "-", i = (ng ? p[0].slice(1) : p[0]).replace(/\B(?=(\d{3})+(?!\d))/g, D === "en" ? "," : (BOSLUK[D] ? " " : ".")); return (ng ? "-" : "") + i + (D === "en" ? "." : ",") + p[1] + " " + (SYM[pb || "TRY"] || pb); }
  function tarih(s) { var p = String(s || "").split("-"); return p.length === 3 ? p[2] + "." + p[1] + "." + p[0] : String(s || ""); }
  function iki(n) { return (n < 10 ? "0" : "") + n; }
  function bugun() { var n = new Date(); return n.getFullYear() + "-" + iki(n.getMonth() + 1) + "-" + iki(n.getDate()); }
  function mesaj(m, hata) { var e = $("mesaj"); if (!m) { e.hidden = true; e.textContent = ""; return; } e.textContent = m; e.className = "mesaj" + (hata ? " hata" : ""); e.hidden = false; try { window.scrollTo(0, 0); } catch (x) {} }
  function uygula() {
    document.documentElement.lang = D;
    [].forEach.call(document.querySelectorAll("[data-t]"), function (e) { e.textContent = t(e.getAttribute("data-t")); });
    $("nA").placeholder = t("ara"); $("nB").placeholder = t("ara"); $("dil").value = D;
    saatEtiket(); aracYaz(); kurYaz(); fiyatYaz(); kulYaz();
  }
  function api(islem, veri, q) {
    var o = {credentials: "same-origin", cache: "no-store", headers: {"Accept": "application/json"}};
    var url = API + "?islem=" + encodeURIComponent(islem) + (q ? "&" + q : "");
    if (veri) { var f = new URLSearchParams(); f.append("islem", islem); f.append("c", CSRF); Object.keys(veri).forEach(function (k) { f.append(k, veri[k] === null || veri[k] === undefined ? "" : String(veri[k])); }); o.method = "POST"; o.body = f; url = API; }
    return fetch(url, o).then(function (r) { return r.json().catch(function () { return {ok: false, hata: "ag"}; }).then(function (j) { if (j.csrf) CSRF = j.csrf; if (j.hata === "oturum") girisGoster(t("oturum")); if (j.hata === "sozlesme") sozGoster(); return j; }); });
  }
  // ---------------------------------------------------------------- ekranlar
  var EK = ["ekGiris", "ekSoz", "ekYeni", "ekTamam", "ekListe", "ekHesap"];
  function ekran(id) {
    EK.forEach(function (e) { $(e).hidden = e !== id; });
    $("altNav").hidden = id === "ekGiris" || id === "ekSoz";
    [].forEach.call(document.querySelectorAll("nav.alt [data-ek]"), function (b) { var k = b.getAttribute("data-ek"); if (k === id || (id === "ekTamam" && k === "ekYeni")) b.setAttribute("aria-current", "page"); else b.removeAttribute("aria-current"); });
    if (id === "ekListe") listeYukle(); if (id === "ekHesap") hesapYukle();
    window.scrollTo(0, 0);
  }
  function girisGoster(m) { $("hesapAd").textContent = ""; ekran("ekGiris"); if (m) mesaj(m, true); }
  function cariAl(L) { CARI = {}; (L || []).forEach(function (c) { CARI[c.pb] = +c.tutar || 0; }); }
  function girdi(j) { ORAN = +j.oran || 0; if (+j.en_az_dk >= 0) MINDK = +j.en_az_dk; if (+j.gec_iptal_saat > 0) GECS = +j.gec_iptal_saat; cariAl(j.cari); $("hesapAd").textContent = j.hesap ? j.hesap.ad : ""; kulYaz(j.hesap ? j.hesap.kullanici : ""); mesaj("");
    if (j.sozlesme) { sozGoster(); return; } ekran("ekYeni"); fiyatYaz(); }
  // ---------------------------------------------------------------- sozlesme (yayindaki surum kabul edilmeden diger islemler kapali)
  function sozGoster() {
    ekran("ekSoz"); $("sozMetin").textContent = ""; $("sozKabul").disabled = true;
    api("sozlesme", null, "dil=" + D).then(function (j) {
      if (!j.ok) return; SOZ = j;
      if (!j.gerekli) { ekran("ekYeni"); fiyatYaz(); return; }
      $("sozMetin").textContent = j.metin; $("sozSurum").textContent = t("sozSurum") + j.surum; $("sozKabul").disabled = false;
    }).catch(function () { mesaj(t("ag"), true); });
  }
  function sozKabul() {
    if (!SOZ) return; var b = $("sozKabul"); b.disabled = true;
    api("sozlesme_kabul", {surum: SOZ.surum}).then(function (j) {
      if (j.ok) { mesaj(t("sozOk")); ekran("ekYeni"); fiyatYaz(); return; }
      if (j.hata === "surum") { sozGoster(); return; } b.disabled = false; if (j.hata !== "oturum") mesaj(t("ag"), true);
    }).catch(function () { b.disabled = false; mesaj(t("ag"), true); });
  }
  // ---------------------------------------------------------------- yer arama (harita.php)
  var zam = {}, YER = window.AAV_ACENTA_YER || {h: [], y: {}};
  function nm(s) { s = String(s || "").replace(/İ/g, "i").replace(/I/g, "ı").toLowerCase().replace(/ı/g, "i"); return (s.normalize ? s.normalize("NFD").replace(/[\u0300-\u036f]/g, "") : s).replace(/[’`]/g, "'").replace(/\s+/g, " ").trim(); }
  function havaMi(q) { var x = nm(q); return x.length > 3 && YER.h.some(function (h) { return h.indexOf(x) === 0; }); } // "letiš", "aéroport d'antalya", "аэропорт"
  function takma(q) { // yabanci yazimla yazilan yer adi -> haritadaki ad ("Белек" -> Belek); yoksa yazilan aynen aranir
    var x = nm(q), k; if (YER.y[x]) return YER.y[x];
    if (x.length > 2 && /[\u0400-\u04ff]/.test(x)) for (k in YER.y) if (k.indexOf(x) === 0) return YER.y[k];
    var w = x.split(" "), n = 0; if (w.length < 2) return q;
    w = w.map(function (a) { if (YER.y[a]) { n++; return YER.y[a]; } return a; }); return n ? w.join(" ") : q;
  }
  function oneri(k) {
    var inp = $("n" + k), ul = $("n" + k + "o"), q = inp.value.trim();
    P[k] = null; secYaz(k); saatEtiket(); fiyatAl();
    clearTimeout(zam[k]); ul.textContent = "";
    if (q.length < 2) return;
    zam[k] = setTimeout(function () {
      fetch(HM + "?islem=ara&q=" + encodeURIComponent(takma(q)), {credentials: "omit"}).then(function (r) { return r.json(); }).then(function (j) {
        ul.textContent = ""; if (inp.value.trim() !== q) return;
        var s = (j && j.s) || [];
        if (hv() && havaMi(q)) s = [{id: hv(), ad: t("hvAd")}].concat(s.filter(function (y) { return String(y.id) !== hv(); }));
        if (!s.length) { ul.appendChild(el("li", "yok", t("sonucYok"))); return; }
        s.slice(0, 8).forEach(function (y) {
          var li = el("li"), b = el("button"), ek = [y.mahalle, y.ilce].filter(Boolean).join(", "); b.type = "button";
          b.appendChild(document.createTextNode(y.ad + " ")); b.appendChild(el("small", "", ek));
          b.addEventListener("click", function () { sec(k, {id: String(y.id), ad: y.ad + (ek ? " (" + ek + ")" : "")}); });
          li.appendChild(b); ul.appendChild(li);
        });
      }).catch(function () {});
    }, 250);
  }
  function sec(k, y) { P[k] = y; $("n" + k).value = y.ad; $("n" + k + "o").textContent = ""; secYaz(k); saatEtiket(); fiyatAl(); }
  function secYaz(k) { $("n" + k + "s").textContent = P[k] ? t("secildi") + P[k].ad : ""; }
  function hv() { return AYAR && AYAR.havalimani ? String(AYAR.havalimani) : ""; }
  function aH() { return !!(P.A && P.A.id === hv()); }
  function bH() { return !!(P.B && P.B.id === hv()); }
  function saatEtiket() {
    $("lTime").textContent = t(aH() ? "saatInis" : "saatAl");
    $("kFtime").hidden = !(bH() && !aH()); $("kFlight").hidden = !(aH() || bH());
    $("lRtime").textContent = t(aH() ? "saatKalkis" : (bH() ? "saatInis" : "saatAl"));
    $("kRpick").hidden = !($("rGd").checked && aH());
  }
  // ---------------------------------------------------------------- fiyat
  function pax() { return +$("rPax").value || 1; }
  var VEH = {vito: [1, 6], sprinter: [7, 11], midi: [12, 20]}; // sitedeki arac listesi (assets/app.js)
  function veh() { var n = pax(); return n > 11 ? "midi" : (n > 6 ? "sprinter" : "vito"); }
  function aracYaz() { $("aracAd").textContent = t({vito: "arac1", sprinter: "arac2", midi: "arac3"}[veh()]); }
  function bebekU(n) { var e = AYAR && AYAR.ekstra && AYAR.ekstra.baby; if (!e || !n) return 0; return Math.max(0, n - (+e[1] || 0)) * (+e[0] || 0); }
  function r2(n) { return Math.round(n * 100) / 100; }
  function hesapla() {
    if (!FY || !FY.ok || veh() === "midi") return null;
    var base = veh() === "sprinter" ? FY.psp : (pax() > 3 ? FY.p46 : FY.p13); if (base === null || base === undefined || isNaN(+base)) return null; base = +base;
    if (!AYAR && (+$("rBaby").value || ($("rGd").checked && +$("rBaby2").value))) return null;
    var gd = $("rGd").checked, l1 = r2(base + bebekU(+$("rBaby").value)), l2 = gd ? r2(base + bebekU(+$("rBaby2").value)) : null;
    var pb = pbSec(), fx = function (l) { return pb === "TRY" ? l : Math.ceil(l / KUR[pb] / 5 - 1e-9) * 5; }; // sitedeki gibi: her transfer ayri, 5'in katina yukari
    l1 = fx(l1); l2 = l2 === null ? null : fx(l2);
    var ac = function (l) { var v = l * (100 - ORAN) / 100; return pb === "TRY" ? Math.round(v * 100) / 100 : Math.round(v); }; // TL kurus; dovizde tam birim
    return {l1: l1, l2: l2, a1: ac(l1), a2: l2 === null ? null : ac(l2), pb: pb};
  }
  function pbSec() { var v = $("rPb").value; return v !== "TRY" && KUR && KUR[v] > 0 ? v : "TRY"; }
  function pbIlk() { // once acentanin kendi secimi; yoksa telefonun dili: ru USD, tr TL, diger EUR (site ve /app/ ile ayni kural)
    var s = PBE; if (!s) { try { s = localStorage.getItem("aav_acenta_pb"); } catch (x) {} } if (s && SYM[s]) return s;
    var n = String((navigator.languages && navigator.languages[0]) || navigator.language || "tr").toLowerCase().split(/[-_]/)[0]; return n === "ru" ? "USD" : n === "tr" ? "TRY" : "EUR";
  }
  function pbKoy() { if (KUR) $("rPb").value = pbIlk(); }
  function kurYaz() {
    var e = $("kurNot"), v = $("rPb").value; [].forEach.call($("rPb").options, function (o) { o.disabled = o.value !== "TRY" && !KUR; });
    if (!KUR && v !== "TRY") $("rPb").value = "TRY";
    e.textContent = !KUR ? t("kurYok") : (pbSec() === "TRY" ? "" : t("kurN").replace("%c", pbSec()).replace("%k", String(Math.round(KUR[pbSec()] * 100) / 100).replace(".", D === "en" ? "." : ",")));
  }
  function fiyatAl() {
    if (!P.A || !P.B || P.A.id === P.B.id) { FY = null; FYK = ""; fiyatYaz(); return; }
    var k = P.A.id + "|" + P.B.id; if (k === FYK && FY) { fiyatYaz(); return; }
    FYK = k; FY = null; fiyatYaz();
    fetch(HM + "?islem=fiyat&a=" + encodeURIComponent(P.A.id) + "&b=" + encodeURIComponent(P.B.id), {credentials: "omit"}).then(function (r) { return r.json(); })
      .then(function (j) { if (FYK !== k) return; FY = j && j.ok ? j : {ok: false}; fiyatYaz(); }).catch(function () { if (FYK === k) { FY = {ok: false}; fiyatYaz(); } });
  }
  function odSec() { return (document.querySelector("input[name=odeme]:checked") || {}).value; }
  function indSec() { return ORAN > 0 && odSec() === "arac" ? (document.querySelector("input[name=ind]:checked") || {}).value || "acenta" : "acenta"; } // aracta odemede indirim: misafir | acenta
  function cariYaz() { // cari bakiye (secili para birimi; eksi olabilir, sinir yok) + aracta odemede indirim secimi
    var pb = veh() === "midi" ? "TRY" : pbSec(), c = odSec() === "cari"; $("cariNot").textContent = c ? t("cariK") + para(+(CARI[pb] || 0), pb) : ""; $("kInd").hidden = c || !(ORAN > 0);
  }
  function fiyatYaz() {
    var f = $("fiyat"); f.textContent = ""; cariYaz(); if (!P.A || !P.B) return;
    if (FY === null) { f.textContent = t("fiyatBek"); return; }
    if (veh() === "midi") { f.textContent = t("fiyatSor"); return; }
    var h = hesapla(); if (!h) { f.textContent = t("fiyatYok"); return; }
    var tb = el("table"), sat = function (a, b, cls) { var tr = el("tr", cls || ""); tr.appendChild(el("td", "", a)); tr.appendChild(el("td", "", b)); tb.appendChild(tr); };
    var gd = h.l2 !== null, site = r2(h.l1 + (gd ? h.l2 : 0)), ac = r2(h.a1 + (gd ? h.a2 : 0));
    if (FY.km) sat(t("mesafe"), String(FY.km).replace(".", D === "en" ? "." : ",") + " km");
    sat(t("siteF") + (gd ? " (" + t("gidis") + " + " + t("donus") + ")" : ""), gd ? para(h.l1, h.pb) + " + " + para(h.l2, h.pb) : para(h.l1, h.pb));
    if (ORAN > 0) sat(t("indirim"), D === "tr" ? "%" + String(ORAN).replace(".", ",") : String(ORAN).replace(".", D === "en" ? "." : ",") + (D === "en" ? "%" : " %"));
    sat(t("acentaF") + (gd ? " (" + t("toplam") + ")" : ""), para(ac, h.pb), "top");
    f.appendChild(tb);
    f.appendChild(el("p", "", odSec() !== "arac" ? t("cariNot") + para(ac, h.pb) : indSec() === "misafir" ? t("aracNot1") + para(ac, h.pb) : t("aracNot1") + para(site, h.pb) + (ORAN > 0 ? t("aracNot2") + para(r2(site - ac), h.pb) : "")));
  }
  // ---------------------------------------------------------------- rezervasyon gönder
  function rezGonder(e) {
    e.preventDefault(); mesaj("");
    var h = hesapla(), gd = $("rGd").checked;
    if (!P.A || !P.B) return mesaj(t("e_nokta"), true);
    if (P.A.id === P.B.id) return mesaj(t("e_ayni"), true);
    var mid = veh() === "midi"; if (!h && !mid) return mesaj(t("fiyatYok"), true);
    var v = {a: P.A.id, b: P.B.id, veh: veh(), pax: pax(), gd: gd ? "1" : "0", date: $("rDate").value, time: $("rTime").value, ftime: $("kFtime").hidden ? "" : $("rFtime").value,
      flight: $("kFlight").hidden ? "" : $("rFlight").value.trim(), rdate: gd ? $("rRdate").value : "", rtime: gd ? $("rRtime").value : "", rpick: gd && !$("kRpick").hidden ? $("rRpick").value : "",
      baby: $("rBaby").value, baby2: gd ? $("rBaby2").value : "0", name: $("rName").value.trim(), tel: $("rTel").value.trim(), tel2: $("rTel2").value.trim(), email: $("rEmail").value.trim(), gdil: $("rGdil").value,
      adr: $("rAdr").value.trim(), aref: $("rAref").value.trim(), not: $("rNot").value.trim(), odeme: odSec(), ind: indSec(), pb: mid ? "TRY" : h.pb, l1: mid ? "" : h.l1, l2: gd && !mid ? h.l2 : ""};
    if (v.name.length < 2) return mesaj(t("e_name"), true);
    if (!/^\+\d{8,15}$/.test(v.tel.replace(/[\s()\-]/g, ""))) return mesaj(t("e_tel"), true);
    if (v.tel2 && !/^\+\d{8,15}$/.test(v.tel2.replace(/[\s()\-]/g, ""))) return mesaj(eTel2(), true);
    if (!v.date || !v.time || v.date < bugun() || new Date(v.date + "T" + v.time + ":00").getTime() < Date.now() + MINDK * 60000) return mesaj(eDate(), true);
    if (!$("kFlight").hidden && v.flight.length < 3) return mesaj(t("e_flight"), true);
    if (gd && (!v.rdate || !v.rtime || v.rdate < v.date)) return mesaj(t("e_rdate"), true);
    var b = $("gonder"); b.disabled = true; b.textContent = t("gonderiliyor");
    api("rez", v).then(function (j) {
      b.disabled = false; b.textContent = t("gonder");
      if (j.cari) cariAl(j.cari);
      if (j.ok) { $("tamamRef").textContent = j.ref; formTemizle(); ekran("ekTamam"); return; }
      if (j.hata === "fiyat_degisti") { if (j.kur && j.pb && j.pb !== "TRY" && KUR) KUR[j.pb] = +j.kur; FYK = ""; fiyatAl(); return mesaj(t("fiyatDegisti"), true); }
      if (j.hata === "alan" && j.alanlar) { var ak = Object.keys(j.alanlar)[0]; return mesaj(ak === "date" ? eDate() : ak === "tel2" ? eTel2() : t("e_" + ak), true); }
      if (j.hata !== "oturum" && j.hata !== "sozlesme") mesaj(t({limit: "limit", fiyat_yok: "fiyat_yok", kur_yok: "kur_yok"}[j.hata] || "ag"), true);
    }).catch(function () { b.disabled = false; b.textContent = t("gonder"); mesaj(t("ag"), true); });
  }
  function eTel2() { return t("tel2").replace(/ \(.*/, "") + ": " + t("e_tel"); }
  function eDate() { return t("e_date").replace("%d", String(Math.round(MINDK / 6) / 10).replace(".", D === "en" ? "." : ",")); }
  function formTemizle() { $("fRez").reset(); P.A = P.B = null; FY = null; FYK = ""; secYaz("A"); secYaz("B"); $("kDonus").hidden = true; saatEtiket(); aracYaz(); pbKoy(); kurYaz(); fiyatYaz(); }
  // ---------------------------------------------------------------- listeler
  function listeYukle() {
    var ul = $("liste"); ul.textContent = "";
    api("liste").then(function (j) {
      ul.textContent = ""; if (!j.ok) return;
      if (!j.liste.length) { ul.appendChild(el("li", "bos", t("listeBos"))); return; }
      j.liste.forEach(function (x) {
        var li = el("li"), u = el("div", "u");
        u.appendChild(el("span", "ref", x.ref + (x.ayak_toplam > 1 ? " (" + x.ayak + "/" + x.ayak_toplam + ")" : "")));
        u.appendChild(el("span", "rz " + x.durum, t("d_" + x.durum))); li.appendChild(u);
        li.appendChild(el("p", "", tarih(x.tarih) + (x.saat ? " · " + x.saat : "") + (x.ucus_no ? " · " + x.ucus_no : "")));
        li.appendChild(el("p", "k", yerAd(x.nereden) + " → " + yerAd(x.nereye)));
        li.appendChild(el("p", "k", x.misafir + " · " + x.kisi + t("kisiK") + " · " + x.arac + (x.aref ? " · " + t("refNo") + x.aref : "")));
        li.appendChild(el("p", "k", (x.odeme === "cari" ? t("odemeCari") : t("odemeArac") + (x.indirim_kime ? " (" + t(x.indirim_kime === "misafir" ? "lM" : "lA") + ")" : "")) + " · " + (x.fiyat_bekliyor ? t("fBek") : t("siteF") + " " + para(x.site_fiyat, x.pb) + " · " + t("acentaF") + " " + para(x.acenta_fiyat, x.pb))));
        if (x.odeme === "arac" && !x.fiyat_bekliyor && x.misafir_fiyat > 0) li.appendChild(el("p", "k", t("aracNot1") + para(x.misafir_fiyat, x.pb)));
        if (x.surucu) li.appendChild(el("p", "surucu", t("surucu") + x.surucu + (x.plaka ? " · " + t("plaka") + x.plaka : "")));
        if (x.iptal_talep && x.durum !== "iptal") { var pp = el("p"); pp.appendChild(el("span", "rz talep", t("talep"))); li.appendChild(pp); }
        if (x.gec_iptal || x.noshow) { var pg = el("p"); if (x.gec_iptal) pg.appendChild(el("span", "rz talep", t("gecIptal"))); if (x.noshow) pg.appendChild(el("span", "rz talep", t("noshow"))); li.appendChild(pg); }
        (x.degisiklik || []).forEach(function (d) { var pd = el("p", "k"); pd.appendChild(el("span", "rz " + (d.durum === "islendi" ? "tamam" : "talep"), t(d.durum === "islendi" ? "degIs" : "degBek"))); pd.appendChild(document.createTextNode(" " + degOzet(d.istek))); li.appendChild(pd); });
        var dg = el("div", "dg");
        if (x.voucher_ok) { var va = el("a", "bt ik kucuk", t("voucher")); va.href = API + "?islem=voucher&id=" + encodeURIComponent(x.id) + "&dil=" + encodeURIComponent(x.gdil || D); va.target = "_blank"; va.rel = "noopener"; dg.appendChild(va); }
        if (dg.childNodes.length) li.appendChild(dg);
        if (x.degisiklik_ok) li.appendChild(degForm(x));
        if (x.iptal_ok) {
          var b = el("button", "bt kirmizi kucuk", t("iptalTalep")); b.type = "button";
          b.addEventListener("click", function () {
            if (!window.confirm((x.gec_yakin && x.odeme === "cari" ? t("gecUyari").replace("%d", GECS) + "\n\n" : "") + t("iptalSor"))) return; var n = window.prompt(t("iptalNeden"), "") || "";
            b.disabled = true;
            api("iptal", {id: x.id, neden: n.slice(0, 200)}).then(function (r) { if (r.ok) { mesaj(t("iptalOk")); listeYukle(); } else { b.disabled = false; if (r.hata !== "oturum") mesaj(t("ag"), true); } });
          });
          li.appendChild(b);
        }
        ul.appendChild(li);
      });
    }).catch(function () { mesaj(t("ag"), true); });
  }
  function degOzet(i) { var o = []; i = i || {}; if (i.date) o.push(tarih(i.date)); if (i.time) o.push(i.time); if (i.flight) o.push(i.flight); if (i.pax) o.push(i.pax + t("kisiK")); if (i.not) o.push(i.not); return o.join(" · "); }
  var DGN = 0;
  function degForm(x) { // degisiklik talebi: tarih / saat / ucus / kisi / not (yalniz doldurulan alanlar)
    var n = ++DGN, d = el("details", "deg"), sm = el("summary", "bt ik kucuk", t("degTalep")), f = el("form"); f.noValidate = true;
    d.appendChild(sm); f.appendChild(el("p", "ac", t("degAc")));
    var alan = function (id, et, tip, ek) { var l = el("label", "", t(et)); l.htmlFor = "dg" + n + id; var i = el(tip === "textarea" ? "textarea" : "input"); i.id = "dg" + n + id; if (tip !== "textarea") i.type = tip; Object.keys(ek || {}).forEach(function (k) { i.setAttribute(k, ek[k]); }); f.appendChild(l); f.appendChild(i); return i; };
    var iD = alan("d", "yTarih", "date", {min: bugun()}), iS = alan("s", "ySaat", "time"), iU = alan("u", "yUcus", "text", {maxlength: "20"}), iK = alan("k", "yKisi", "number", {min: "1", max: "20", inputmode: "numeric"}), iN = alan("n", "yNot", "textarea", {maxlength: "300", rows: "2"});
    var b = el("button", "bt tam", t("degGonder")); b.type = "submit"; f.appendChild(b);
    f.addEventListener("submit", function (e) {
      e.preventDefault(); var v = {id: x.id, date: iD.value, time: iS.value, flight: iU.value.trim(), pax: iK.value, not: iN.value.trim()};
      if (!v.date && !v.time && !v.flight && !v.pax && !v.not) return mesaj(t("degBos"), true);
      b.disabled = true;
      api("degisiklik", v).then(function (r) { b.disabled = false; if (r.ok) { mesaj(t("degOk")); listeYukle(); return; } if (r.hata === "alan" && r.alanlar) { var ak = Object.keys(r.alanlar)[0]; return mesaj(t({date: "e_date", time: "e_date", flight: "e_flight", pax: "e_pax"}[ak] || "ag").replace("%d", String(Math.round(MINDK / 6) / 10)), true); }
        if (r.hata !== "oturum" && r.hata !== "sozlesme") mesaj(t({zaten: "zaten", durum: "durumH", bos: "degBos", limit: "limit"}[r.hata] || "ag"), true); }).catch(function () { b.disabled = false; mesaj(t("ag"), true); });
    });
    d.appendChild(f); return d;
  }
  function donemQ() { var a = $("hBas").value, b = $("hBit").value; return (a ? "bas=" + a + "&" : "") + (b ? "bit=" + b + "&" : "") + "dil=" + D; }
  function hesapYukle() {
    $("pdf").href = API + "?islem=pdf&" + donemQ();
    var bk = $("bakiye"), ul = $("hareket"); bk.textContent = ""; ul.textContent = "";
    api("hesap", null, donemQ()).then(function (j) {
      if (!j.ok) return; if (j.cari) cariAl(j.cari);
      if (!j.bakiye.length) bk.appendChild(el("div", "", t("bakSifir")));
      j.bakiye.forEach(function (b) { var d = el("div"); d.appendChild(document.createTextNode(t("bakiye") + " (" + b.pb + ")")); d.appendChild(el("b", b.tutar < 0 ? "eksi" : "arti", b.metin)); bk.appendChild(d); });
      if (!j.hareketler.length) { ul.appendChild(el("li", "bos", t("hareketBos"))); return; }
      j.hareketler.forEach(function (x) {
        var li = el("li"), u = el("div", "u");
        u.appendChild(el("span", "", tarih(x.tarih) + (x.ref ? " · " + x.ref : ""))); u.appendChild(el("b", x.tur === "borc" ? "eksi" : "arti", (x.tur === "borc" ? t("borc") : t("alacak")) + " " + x.metin));
        li.appendChild(u); li.appendChild(el("p", "k", x.aciklama)); ul.appendChild(li);
      });
    }).catch(function () { mesaj(t("ag"), true); });
  }
  // ---------------------------------------------------------------- giriş bilgisi (kullanıcı adı / şifre) değiştir
  function kulYaz(k) { if (k !== undefined) KULAD = k || ""; $("gbSu").textContent = KULAD ? t("gbSu") + KULAD : ""; }
  function gbTip() { var g = $("gbG").checked ? "text" : "password"; $("gbS").type = g; $("gbE").type = g; }
  function gbTemizle() { $("fGb").reset(); gbTip(); $("gbD").open = false; }
  function gbGonder(e) {
    e.preventDefault(); mesaj("");
    var k = $("gbK").value.trim(), s = $("gbS").value.trim(), x = $("gbE").value, b = $("gbB");
    if (!k && !s) return mesaj(t("gb_bos"), true);
    if (s && s.length < 8) return mesaj(t("gb_sifre"), true);
    if (!x) return mesaj(t("gb_eski"), true);
    b.disabled = true;
    api("giris_degis", {kul: k, yeni: s, eski: x}).then(function (j) {
      b.disabled = false;
      if (j.ok) { kulYaz(j.kullanici); gbTemizle(); mesaj(t("gbOk")); return; }
      if (j.hata === "oturum" || j.hata === "sozlesme") return;
      mesaj(j.hata === "kilit" ? t("kilit").replace("%d", j.dk || 15) : t({eski: "gb_eski", kul: "gb_kul", kulvar: "gb_kulvar", sifre: "gb_sifre", bos: "gb_bos"}[j.hata] || "ag"), true);
    }).catch(function () { b.disabled = false; mesaj(t("ag"), true); });
  }
  // ---------------------------------------------------------------- başlat
  function baslat() {
    try { var s = localStorage.getItem("aav_acenta_dil"); if (T[s]) D = s; else { var n = (navigator.language || "").slice(0, 2).toLowerCase(); if (T[n]) D = n; else DOTO = true; } } catch (x) { DOTO = true; }
    var ps = $("rPax"); for (var i = 1; i <= 20; i++) { var o = el("option", "", i); o.value = String(i); ps.appendChild(o); }
    uygula();
    $("dil").addEventListener("change", function () { D = this.value; try { localStorage.setItem("aav_acenta_dil", D); } catch (x) {} uygula(); if (!$("ekListe").hidden) listeYukle(); if (!$("ekHesap").hidden) hesapYukle(); if (!$("ekSoz").hidden) sozGoster(); });
    $("fGiris").addEventListener("submit", function (e) {
      e.preventDefault(); mesaj("");
      var u = $("gU").value.trim(), p = $("gP").value; if (!u || !p) return mesaj(t("girisHata"), true);
      api("giris", {u: u, p: p}).then(function (j) {
        if (j.ok) { $("gP").value = ""; if (DOTO && j.hesap && T[j.hesap.dil] && j.hesap.dil !== D) { D = j.hesap.dil; uygula(); } girdi(j); return; } // tarayici dili desteklenmiyorsa hesabin dili
        mesaj(j.hata === "kilit" ? t("kilit").replace("%d", j.dk || 15) : (j.hata === "giris" ? t("girisHata") : t("ag")), true);
      }).catch(function () { mesaj(t("ag"), true); });
    });
    ["A", "B"].forEach(function (k) { $("n" + k).addEventListener("input", function () { oneri(k); }); });
    [].forEach.call(document.querySelectorAll("[data-hv]"), function (b) { b.addEventListener("click", function () { if (hv()) sec(b.getAttribute("data-hv"), {id: hv(), ad: t("hvAd")}); }); });
    $("degis").addEventListener("click", function () { var a = P.A; P.A = P.B; P.B = a; $("nA").value = P.A ? P.A.ad : ""; $("nB").value = P.B ? P.B.ad : ""; secYaz("A"); secYaz("B"); saatEtiket(); fiyatAl(); });
    $("rGd").addEventListener("change", function () { $("kDonus").hidden = !this.checked; saatEtiket(); fiyatYaz(); });
    ["rPax", "rBaby", "rBaby2"].forEach(function (i) { $(i).addEventListener("change", function () { aracYaz(); fiyatYaz(); }); });
    [].forEach.call(document.querySelectorAll("input[name=odeme],input[name=ind]"), function (r) { r.addEventListener("change", fiyatYaz); });
    $("rPb").addEventListener("change", function () { PBE = this.value; try { localStorage.setItem("aav_acenta_pb", PBE); } catch (x) {} kurYaz(); fiyatYaz(); });
    fetch(HM + "?islem=kur", {credentials: "omit"}).then(function (r) { return r.json(); }).then(function (j) { if (j && j.ok && j.kur && j.kur.EUR > 0 && j.kur.USD > 0 && j.kur.GBP > 0) { KUR = {TRY: 1, EUR: +j.kur.EUR, USD: +j.kur.USD, GBP: +j.kur.GBP}; KURT = j.tarih || ""; pbKoy(); } kurYaz(); fiyatYaz(); }).catch(function () { kurYaz(); });
    $("rDate").min = bugun(); $("rRdate").min = bugun();
    $("fRez").addEventListener("submit", rezGonder);
    $("sozKabul").addEventListener("click", sozKabul);
    $("yeniBir").addEventListener("click", function () { ekran("ekYeni"); });
    $("yenile").addEventListener("click", listeYukle);
    $("fGb").addEventListener("submit", gbGonder); $("gbG").addEventListener("change", gbTip);
    $("fDonem").addEventListener("submit", function (e) { e.preventDefault(); hesapYukle(); });
    [].forEach.call(document.querySelectorAll("nav.alt [data-ek]"), function (b) { b.addEventListener("click", function () { mesaj(""); ekran(b.getAttribute("data-ek")); }); });
    $("cikis").addEventListener("click", function () { api("cikis", {}).then(function () { api("durum").then(function () { girisGoster(); mesaj(t("cikisOk")); }); }); });
    fetch(HM + "?islem=ayar", {credentials: "omit"}).then(function (r) { return r.json(); }).then(function (j) { if (j && j.ok) { AYAR = j; saatEtiket(); fiyatYaz(); } }).catch(function () {});
    api("durum").then(function (j) { if (j.ok && j.giris) girdi(j); else girisGoster(); }).catch(function () { girisGoster(t("ag")); });
    if ("serviceWorker" in navigator) navigator.serviceWorker.register("/acenta-app/sw.js", {scope: "/acenta-app/"}).catch(function () {});
  }
  baslat();
})();
