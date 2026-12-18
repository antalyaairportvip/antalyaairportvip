#!/bin/bash
# Google Analytics 4 (sahibin istegi 2026-12-19; olcum kimligi G-2TH6YSXYTF; mobil uygulamaya /app/ DOKUNULMAZ - sahibin karari):
#  - assets/data.js: ADS.ga + cerez penceresi cumlesi 4 dilde "Google Ads, Google Analytics"
#  - assets/app.js: ga4/blok.js eklenir (cerez-v2 bloklari bayt bayt ayni kalir). "Kabul et" -> Analytics cerezleri acik;
#    "Reddet"/secim yok -> Analytics cerezi YOK, yalnizca cerezsiz sinyal. Rezervasyon/WhatsApp/Telegram/e-posta/telefon tiklamalari GA4'e de olay olarak gider.
#  - Site sayfalari: cerez penceresi cumlesi, gizlilik politikasina tek Analytics paragrafi (4 dil),
#    app.js?v=20261217c -> 20261219a ve data.js?v=20261217a -> 20261219a (yalniz app.js ve data.js dogrulanmissa; degilse geri alinir).
# HER deploy'da, dil-oto-surum.sh'tan SONRA calisir (depodan kopyalanan blog/tur sayfalari once zincirden 20261217c'ye gelir). Idempotent.
# Is ga4/uygula.php'de. Gecici dosya ~/.ga4-yeni.PID (public_html DISI). Yedek ~/yedek-ga4-TARIH/<goreli yol>. Her durumda cikis 0. Gunluk: ~/blog-menu-gunluk.txt
# Geri alma: ~/yedek-ga4-TARIH altindaki dosyalari public_html'deki yerlerine koyun ve .cpanel.yml'den ga4 satirini kaldirin.
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "ga4: $1"; echo "$(date '+%F %T') ga4: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="${GA4_PUB:-$HOME/public_html}"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
BAK="$HOME/yedek-ga4-$(date +%Y%m%d-%H%M%S)"; T="$HOME/.ga4-yeni.$$"
out=$("$PHP" ga4/uygula.php "$PUB" "$BAK" "$T" 2>&1); rc=$?
rm -f "$T"; rmdir "$BAK" 2>/dev/null
say "$out (kod $rc)"
exit 0
