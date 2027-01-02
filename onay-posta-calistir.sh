#!/bin/bash
# Onay e-postasi (sahibin istegi 2027-01-02): panelde ve VIP uygulamasinda "Onay"a basinca WhatsApp metni + PDF belge misafirin kayitli e-postasina da gider; yaninda durumu gosteren "E-posta" dugmesi.
#  0) public_html/aav-posta.php: canli rezervasyon.php'den cikarilir (onay-posta/cikar.php; HER deploy'da, rezervasyon.php yalniz OKUNUR). Deneme belgesi uretilir, POSTA GONDERILMEZ. Gecmezse eskisi kalir.
#  1) public_html/aav-onay-posta.php (her deploy'da; php -l temizse ve degistiyse). Ikisi yerinde degilse yonetim.php'ye dokunulmaz.
#  2) yonetim.php: onay-posta/yonetim.kural.php, bir kez (isaret ~/.onay-posta-eklendi), yedek ~/yedek-onay-posta-TARIH. Beklenen metin TAM 1 kez bulunmazsa DOKUNULMAZ.
# Kayda yalniz onay_posta* alanlari yazilir; tutar, odeme, muhasebe, Excel, form, fiyat DEGISMEZ. Her durumda cikis 0. Gunluk ~/blog-menu-gunluk.txt ("onay-posta:").
# Geri alma: yedekteki yonetim.php'yi public_html'e koyun (isareti silmeyin); VIP uygulamasi icin public_html/aav-onay-posta.php'yi de silin ve bu satiri .cpanel.yml'den kaldirin.
# panel-donus'tan SONRA, vip-mesaj'dan ONCE calisir.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "onay-posta: $1"; echo "$(date '+%F %T') onay-posta: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
for f in panel-partner/degistir.php aav-onay-posta.php onay-posta/cikar.php onay-posta/yonetim.kural.php; do [ -f "$f" ] || { say "HATA: $f yok; dokunulmadi"; exit 0; }; done
PUB="$HOME/public_html"; BAK="$HOME/yedek-onay-posta-$(date +%Y%m%d-%H%M%S)-$$"; rm -f "$HOME"/.onay-posta-yeni.* 2>/dev/null
koy() { # $1 = hazir gecici dosya, $2 = public_html'deki ad; degistiyse yedekleyip koyar
  local F="$PUB/$2" sum; if [ -f "$F" ] && cmp -s "$1" "$F"; then rm -f "$1"; return 0; fi
  if [ -f "$F" ]; then mkdir -p "$BAK" && cp -p "$F" "$BAK/$2" || { rm -f "$1"; say "HATA: $2 yedegi alinamadi; dokunulmadi"; return 1; }; fi
  chmod 644 "$1"; sum=$(cksum < "$1"); if mv -f "$1" "$F" && [ "$(cksum < "$F")" = "$sum" ]; then say "$2 kondu"; return 0; fi
  rm -f "$1"; [ -f "$BAK/$2" ] && cp -p "$BAK/$2" "$F"; say "HATA: $2 yerine konamadi"; return 1; }
"$PHP" -l aav-onay-posta.php >/dev/null 2>&1 || { say "HATA: aav-onay-posta.php php -l gecmedi; dokunulmadi"; exit 0; }
T="$HOME/.onay-posta-yeni.p$$.php"; tamam=1
if out=$("$PHP" onay-posta/cikar.php "$PUB/rezervasyon.php" "$T" 2>&1) && [ -s "$T" ] && out=$("$PHP" -l "$T" 2>&1) && out=$("$PHP" onay-posta/cikar.php dene "$PUB" "$T" 2>&1); then koy "$T" aav-posta.php || tamam=0
else rm -f "$T"; say "HATA: aav-posta.php hazirlanamadi ($(printf '%s' "$out" | tr '\n' ' ' | head -c 300)); eskisi kaldi"; fi
[ $tamam = 1 ] && [ -f "$PUB/aav-posta.php" ] || { say "aav-posta.php yok; panele dokunulmadi"; exit 0; }
T="$HOME/.onay-posta-yeni.k$$.php"; cp aav-onay-posta.php "$T" && cmp -s aav-onay-posta.php "$T" && koy "$T" aav-onay-posta.php || { say "panele dokunulmadi"; exit 0; }
MARK="$HOME/.onay-posta-eklendi"; F="$PUB/yonetim.php"
if [ -f "$MARK" ]; then echo "onay-posta: yonetim.php zaten yapildi, atlandi."
  grep -q 'aav-onay-posta.php' "$F" 2>/dev/null || say "UYARI: canli yonetim.php'de onay-posta yamasi yok (geri alinmis); dokunulmadi"; exit 0; fi
[ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: yonetim.php yok/yazilamiyor; dokunulmadi"; exit 0; }
"$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut yonetim.php php -l hatasi veriyor; dokunulmadi"; exit 0; }
T="$HOME/.onay-posta-yeni.y$$"; out=$("$PHP" panel-partner/degistir.php onay-posta/yonetim.kural.php "$F" "$T" 2>&1); rc=$?
if [ $rc -eq 1 ]; then date > "$MARK"; say "yonetim.php zaten yamali; isaret kondu"; rm -f "$T"; exit 0; fi
[ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; say "HATA: yonetim.php yamasi uygulanamadi ($out); dokunulmadi"; exit 0; }
"$PHP" -l "$T" >/dev/null 2>&1 || { rm -f "$T"; say "HATA: yeni yonetim.php php -l gecmedi; dokunulmadi"; exit 0; }
mkdir -p "$BAK" && cp -p "$F" "$BAK/yonetim.php" && cmp -s "$F" "$BAK/yonetim.php" || { rm -f "$T"; say "HATA: yonetim.php yedegi alinamadi; dokunulmadi"; exit 0; }
chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then
  rm -f "$T"; date > "$MARK"; say "tamam: yonetim.php yamalandi; php -l temiz (yedek: $BAK/yonetim.php)"; exit 0; fi
cp -p "$BAK/yonetim.php" "$F"; rm -f "$T"; say "HATA: yerine koyma dogrulanamadi; yedek geri kondu"
exit 0
