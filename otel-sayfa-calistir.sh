#!/bin/bash
# Otel tanitim sayfalari (sahibin istegi 2026-12-23): 1867 otel x 4 dil sayfa + bolge listelerinde otel adlari baglanti + 8 yeni bolge listesi (4 dil).
# Sayfalar depodan (blog/oteller, en/blog/hotels, de/blog/hotels, ru/blog/oteli) .cpanel.yml'deki blog cp satirlariyla gelir; uretici kaynak/otel_olustur.py.
# Bu betik YALNIZ canli sitemap.xml (yeni listeler + degisen listelerin lastmod'u) ve robots.txt'ye "Sitemap: .../sitemap-oteller.xml" satirini ekler.
# Ayrinti: tema/otel-sayfa/uygula.php basligi. app.js/data.js, form, PHP, paneller, .htaccess DEGISMEZ.
# .cpanel.yml'de sosyal-ikon-calistir.sh'tan SONRA. Bir kez: isaret ~/.otel-sayfa-20261223-eklendi (yalniz hatasiz bitince konur).
# Yedek ~/yedek-otel-sayfa-TARIH/. Gunluk ~/blog-menu-gunluk.txt ("otel-sayfa:" satirlari). Her durumda cikis 0.
# Geri alma: ~/yedek-otel-sayfa-TARIH altindaki sitemap.xml ve robots.txt'yi yerine koyun.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.otel-sayfa-20261223-eklendi"
say() { echo "otel-sayfa: $1"; echo "$(date '+%F %T') otel-sayfa: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
if [ -f "$MARK" ]; then say "zaten yapildi, atlandi."; exit 0; fi
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
[ -f tema/otel-sayfa/uygula.php ] && [ -f tema/otel-sayfa/tablo.json ] || { say "HATA: tema/otel-sayfa/uygula.php ya da tablo.json yok; dokunulmadi"; exit 0; }
rm -f "$PUB/sitemap.xml.otelsayfa-yeni."* "$PUB/robots.txt.otelsayfa-yeni."* 2>/dev/null
BAK="$HOME/yedek-otel-sayfa-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" tema/otel-sayfa/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
say "$out (kod $rc)"
if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
rmdir "$BAK" 2>/dev/null
exit 0
