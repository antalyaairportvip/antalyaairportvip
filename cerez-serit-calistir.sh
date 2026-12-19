#!/bin/bash
# Cerez seridi (sahibin istegi 2026-12-19): cerez penceresi telefonda ve bilgisayarda ince bir serit olur; WhatsApp/Telegram/Ara/Uygulama dugmeleri
# seridin ustune kayar, hicbiri kapanmaz. "Kabul et" ve "Reddet" ayni boyda kalir. Izin mantigi (cerez-v2, ga4), data.js, sayfa metinleri ve
# mobil uygulama (/app/ - kendi cerez bandi yok) DEGISMEZ.
#  - assets/app.js: cerez-serit/blok.js dosyanin sonuna bir kez eklenir (onceki bloklar bayt bayt ayni kalir).
#  - Site sayfalari: app.js?v=20261219a -> 20261220a (yalniz app.js'te ga4 + cerez-serit dogrulanmissa; degilse geri alinir).
# HER deploy'da, ga4-calistir.sh'tan SONRA calisir (depodan kopyalanan blog/tur sayfalari once zincirden 20261219a'ya gelir). Idempotent.
# Is cerez-serit/uygula.php'de. Gecici dosya ~/.cerez-serit-yeni.PID (public_html DISI). Yedek ~/yedek-cerez-serit-TARIH/<goreli yol>. Her durumda cikis 0.
# Gunluk: ~/blog-menu-gunluk.txt ("cerez-serit:" satiri)
# Geri alma: .cpanel.yml'den cerez-serit satirini kaldirin ve ~/yedek-cerez-serit-TARIH/assets/app.js dosyasini public_html/assets/app.js yerine koyun
# (sayfalar bir sonraki deploy'da kendiliginden 20261219a'ya doner).
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "cerez-serit: $1"; echo "$(date '+%F %T') cerez-serit: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="${CSR_PUB:-$HOME/public_html}"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
BAK="$HOME/yedek-cerez-serit-$(date +%Y%m%d-%H%M%S)"; T="$HOME/.cerez-serit-yeni.$$"
out=$("$PHP" cerez-serit/uygula.php "$PUB" "$BAK" "$T" 2>&1); rc=$?
rm -f "$T"; rmdir "$BAK" 2>/dev/null
say "$out (kod $rc)"
exit 0
