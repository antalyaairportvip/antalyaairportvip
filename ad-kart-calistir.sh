#!/bin/bash
# "Adinden Turizm" gizli etiketten (JSON-LD alternateName, app/index.html claude:search) de kalkar, Hakkimizda (4 dil) arac fotografi yatay slide-1 olur + ana sayfa bolge kartlari
# iki satir: bolge adi ustte, "VIP Transfer" altta + 16 bolge sayfasinda bolge afisi img/afis/ (sahibin onayi 2026-12-23). Ayrinti: tema/ad-kart/uygula.php basligi.
# Form, app.js/data.js, ?v= anahtarlari, POST, yonlendirmeler, hreflang, favicon, PHP ve paneller DEGISMEZ.
# .cpanel.yml'de form-js-calistir.sh'tan SONRA calisir. Bir kez: isaret ~/.ad-kart-20261223-eklendi (yalniz hatasiz bitince konur;
# HATA varsa sonraki deploy yeniden dener, degismis dosyalar "zaten" sayilir). Yedek ~/yedek-ad-kart-TARIH/<goreli yol>.
# Gunluk ~/blog-menu-gunluk.txt ("ad-kart:" satirlari). Her durumda cikis 0.
# Geri alma: .cpanel.yml'den bu satiri kaldirin, ~/yedek-ad-kart-TARIH altindaki dosyalari yerine koyun (app/sw.js geri konduysa SHELL'i bir artirin).
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.ad-kart-20261223-eklendi"
say() { echo "ad-kart: $1"; echo "$(date '+%F %T') ad-kart: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
if [ -f "$MARK" ]; then say "zaten yapildi, atlandi."; exit 0; fi
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
[ -f tema/ad-kart/uygula.php ] || { say "HATA: tema/ad-kart/uygula.php yok; dokunulmadi"; exit 0; }
find "$PUB" -name '*.adkart-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-ad-kart-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" tema/ad-kart/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
say "$out (kod $rc)"
if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
rmdir "$BAK" 2>/dev/null
exit 0
