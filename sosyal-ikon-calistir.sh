#!/bin/bash
# Instagram ve Facebook ikonlari orijinal marka gorunumunde (Facebook mavi daire + beyaz f, Instagram resmi gradyan + beyaz simge) +
# alt bilgi TURSAB logosu yanindaki D2 logosu boyunda (88x40) + uygulamanin Telegram baglantisi sitedekiyle ayni https://t.me/Antalyaairportvip
# (sahibin istekleri 2026-12-23). Ayrinti: tema/sosyal-ikon/uygula.php basligi.
#  - Ic sayfalar: kurallar depodaki yd/tema.css ve yd/yd.css'te; depodaki sayfalar (blog, turlar, hakkimizda alt sayfalari) depoda guncel (.cpanel.yml her deploy'da kopyalar).
#  - Yama (bir kez): tum sayfalarda alt bilgi TURSAB <img> 130x59 -> 88x40 (TAM 1 kez), 4 ana sayfanin satir ici stili,
#    /app/ (index.html simgeler + Telegram, style.css, sw.js SHELL +1; ucu birden ya hicbiri).
#    Isaret ~/.sosyal-ikon-20261223-eklendi yalniz hatasiz bitince konur; HATA varsa sonraki deploy yeniden dener, degismis dosyalar "zaten" sayilir.
#  - Anahtar (HER deploy'da, idempotent): sayfalardaki /yd/tema.css?v= ve /yd/yd.css?v= -> diskteki dosyanin md5'inin ilk 8 hanesi
#    (depodaki sayfalar her deploy'da cp ile eski anahtarla gelir; yd/ dosyalari 1 yil onbellekte kalir).
# Form, app.js/data.js (ve ?v=), app/app.js, POST, PHP, paneller, favicon DEGISMEZ. .cpanel.yml'de gorsel-ad-calistir.sh'tan SONRA calisir. Her durumda cikis 0.
# Yedek ~/yedek-sosyal-ikon-TARIH/<goreli yol>. Gunluk ~/blog-menu-gunluk.txt ("sosyal-ikon:" satirlari).
# Geri alma: .cpanel.yml'den bu satiri kaldirin, yd/tema.css ve yd/yd.css'i onceki commit'e dondurun, ~/yedek-sosyal-ikon-TARIH altindaki
# 4 ana sayfa ve app/ dosyalarini yerine koyun (app/sw.js geri konduysa SHELL'i bir artirin); sayfa anahtarlari icin bu betigin anahtar kismi bir kez daha calismali.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.sosyal-ikon-20261223-eklendi"
say() { echo "sosyal-ikon: $1"; echo "$(date '+%F %T') sosyal-ikon: $1" >> "$LOG" 2>/dev/null; }
yazdir() { printf '%s\n' "$1" | while IFS= read -r l; do [ -n "$l" ] && say "$l"; done; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
[ -f tema/sosyal-ikon/uygula.php ] || { say "HATA: tema/sosyal-ikon/uygula.php yok; dokunulmadi"; exit 0; }
find "$PUB" -name '*.sosyal-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-sosyal-ikon-$(date +%Y%m%d-%H%M%S)"
if [ -f "$MARK" ]; then say "yama zaten yapildi, atlandi."
else
  out=$("$PHP" tema/sosyal-ikon/uygula.php yama "$PUB" "$BAK" 2>&1); rc=$?
  yazdir "$out (kod $rc)"
  if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
fi
out=$("$PHP" tema/sosyal-ikon/uygula.php anahtar "$PUB" "$BAK" 2>&1); rc=$?
case "$out" in "anahtar: degisen sayfa 0,"*) if [ "$rc" = 0 ]; then echo "sosyal-ikon: $out"; else yazdir "$out (kod $rc)"; fi ;; *) yazdir "$out (kod $rc)" ;; esac
rmdir "$BAK" 2>/dev/null
exit 0
