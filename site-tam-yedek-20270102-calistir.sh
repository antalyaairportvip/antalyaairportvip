#!/bin/bash
# "Web sitemiz" TAM YEDEK 2027-01-02 (sahibin istegi: "tum yapilan islemleri yedekleyelim"): 2026-12-29 yedeginden sonrasi da dahil (EFT / dis acentalar, Is Takasi, kopru, Donus ekle, Arac hazir, Onay e-postasi).
# Icerik: public_html'in tamami (sayfalar, uygulamalar, TUM PHP panelleri), aav-veri (kayitlar, ayarlar), aav-analiz, aav-partner-gizli (partner belgeleri ve ayarlari; oncekilerde yoktu), kaynak/SITE-DURUMU.md.
# Cikti: ~/yedek-TAM-site-2027-01-02.tar.gz (chmod 600, public_html DISINDA, internetten erisilemez). Icinde sifre/IBAN/musteri bilgisi VAR: yalniz sahipte durur, e-postayla gonderilmez, GitHub'a konmaz.
# Eski tam yedeklere DOKUNMAZ. Tek sefer: isaret ~/.site-tam-yedek-20270102-eklendi. Boyut siniri 1500 MB. Her durumda cikis 0. Gunluk ~/blog-menu-gunluk.txt ("site-tam-yedek-3:"). Deploy'un EN SON adimi olmali.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.site-tam-yedek-20270102-eklendi"; OUT="$HOME/yedek-TAM-site-2027-01-02.tar.gz"
say() { echo "site-tam-yedek-3: $1"; echo "$(date '+%F %T') site-tam-yedek-3: $1" >> "$LOG" 2>/dev/null; }
if [ -f "$MARK" ]; then echo "site-tam-yedek-3 zaten alindi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
[ -d "$HOME/public_html" ] && [ -f kaynak/SITE-DURUMU.md ] || { say "HATA: public_html ya da kaynak/SITE-DURUMU.md yok"; exit 0; }
command -v tar >/dev/null 2>&1 || { say "HATA: tar yok"; exit 0; }
EK=""; for d in aav-veri aav-analiz aav-partner-gizli; do [ -d "$HOME/$d" ] && EK="$EK $d"; done
KB=$(cd "$HOME" && du -sk public_html $EK 2>/dev/null | awk '{s+=$1} END {print s+0}')
[ "$KB" -gt 0 ] && [ "$KB" -lt 1536000 ] || { say "HATA: boyut $KB KB (sinir 1500 MB); yedek alinmadi"; exit 0; }
T="$OUT.yapiliyor.$$"; rm -f "$OUT".yapiliyor.* 2>/dev/null
# tar 1 = "okunurken degisti / silindi" (kopru ve sayac her dakika yazar): yedek gecerlidir; 2 ve ustu gercek hata
tar -czf "$T" --exclude='*.tar.gz' --exclude='*.zip' --exclude='error_log' -C "$HOME" public_html $EK -C "$PWD" kaynak/SITE-DURUMU.md 2>"$T.hata"; rc=$?
if [ $rc -gt 1 ]; then
  say "HATA: tar basarisiz ($(head -c 300 "$T.hata" | tr '\n' ' ')); yedek alinmadi"; rm -f "$T" "$T.hata"; exit 0; fi
rm -f "$T.hata"
L="$T.liste"; tar -tzf "$T" > "$L" 2>/dev/null; N=$(wc -l < "$L")
for z in public_html/index.html public_html/yonetim.php public_html/rezervasyon.php public_html/app/index.html public_html/assets/style.css \
         public_html/pl/index.html public_html/it/index.html public_html/acenta-app/index.html public_html/muhasebe.php public_html/surucu.php public_html/sofor.php public_html/isler.php public_html/aav-ortak.php \
         public_html/aav-analiz.php public_html/aav-takas.php public_html/aav-kopru.php public_html/aav-donus.php public_html/aav-onay-posta.php kaynak/SITE-DURUMU.md; do
  grep -qxF "$z" "$L" || { say "HATA: yedekte $z yok; yedek silindi"; rm -f "$T" "$L"; exit 0; }; done
case " $EK " in *" aav-veri "*) grep -q '^aav-veri/' "$L" || { say "HATA: yedekte aav-veri bos; yedek silindi"; rm -f "$T" "$L"; exit 0; } ;; esac
rm -f "$L"
chmod 600 "$T"; mv -f "$T" "$OUT" || { rm -f "$T"; say "HATA: yedek yerine konamadi"; exit 0; }
date > "$MARK"; say "tamam: $OUT ($N dosya, $(du -k "$OUT" | cut -f1) KB; veri:${EK:- yok}). Dosya Yoneticisi > ana klasor > Indir."
exit 0
