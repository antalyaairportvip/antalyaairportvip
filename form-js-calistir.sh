#!/bin/bash
# Rezervasyon formu JS duzeltmesi (2026-12-22): canli assets/app.js ve app/app.js -> tema/form-js/app.js ve tema/form-js/app-app.js.
# Form alanlarinin id/name degerleri ve rezervasyon.php'ye giden POST verisi DEGISMEZ; PHP dosyalari, paneller, .htaccess DEGISMEZ; yeni yonlendirme YOK.
#  - Yama (bir kez): iki canli dosyanin md5'i de tema/form-js/md5.txt'teki CANLI md5 ise ikisi birden degisir + app/sw.js SHELL +1.
#    Biri bile farkliysa HICBIRINE dokunulmaz, gunluge HATA yazilir, isaret konmaz.
#  - Anahtar (HER deploy'da): sayfalardaki assets/app.js?v= -> yeni app.js md5'inin ilk 10 hanesi, yalniz diskteki app.js yeni md5'teyse
#    (degilse geri 20261221a). .cpanel.yml'de tema-calistir.sh'tan (ve tum app.js?v= halkalarindan) SONRA calisir. Her durumda cikis 0.
# Isaret ~/.form-js-20261222-eklendi (tekrar icin silinir). Yedek ~/yedek-form-js-TARIH/<goreli yol>. Gunluk ~/blog-menu-gunluk.txt ("form-js:" satirlari).
# Geri alma: .cpanel.yml'den bu satiri kaldirin, ~/yedek-form-js-TARIH altindaki assets/app.js, app/app.js, app/sw.js dosyalarini yerine koyun
# (sw.js'i geri koyduktan sonra SHELL'i bir artirin); sayfa anahtarlari sonraki deploy'da mobil-calistir.sh ile 20261221a'da kalir.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.form-js-20261222-eklendi"
say() { echo "form-js: $1"; echo "$(date '+%F %T') form-js: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
find "$PUB" -name '*.formjs-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-form-js-$(date +%Y%m%d-%H%M%S)"
if [ -f "$MARK" ]; then echo "form-js: yama zaten yapildi, atlandi."
else
  out=$("$PHP" tema/form-js/uygula.php yama "$PUB" "$BAK" 2>&1); rc=$?
  say "$out (kod $rc)"
  if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
fi
out=$("$PHP" tema/form-js/uygula.php anahtar "$PUB" "$BAK" 2>&1); rc=$?
case "$out" in "anahtar: degisen sayfa 0,"*) echo "form-js: $out" ;; *) say "$out (kod $rc)" ;; esac
rmdir "$BAK" 2>/dev/null
exit 0
