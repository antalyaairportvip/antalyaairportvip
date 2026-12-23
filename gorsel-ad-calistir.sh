#!/bin/bash
# Resimlere anahtar kelimeli dosya adlari ("antalya-havalimani-lara-vip-transfer" gibi) + Google'da bulunabilir alt metinleri (sahibin istegi 2026-12-23).
# Ayrinti: tema/gorsel-ad/uygula.php basligi; eslesme listesi tema/gorsel-ad/eslesme.tsv (eski ad, yeni ad, alt TR/EN/DE/RU).
# Yeni adli resimler depodan (yd/img, img/blog, img/turlar, img/afis) .cpanel.yml kopyalariyla gelir; yalniz canlida olan img/slide-1* bu betikte
# yeni adla KOPYALANIR (cp). Eski dosyalar SILINMEZ, yonlendirme YOK. Sayfalarda src/srcset/preload/og:image/twitter:image/JSON-LD adresleri ve
# bos/genel alt metinleri degisir; ?v= anahtarlari, hreflang, canonical, robots, app.js/data.js, form, PHP ve paneller DEGISMEZ.
# robots.txt'ye "Sitemap: https://antalyaairportvip.com/sitemap-gorseller.xml" satiri eklenir (sitemap.xml DEGISMEZ).
# .cpanel.yml'de ad-kart-calistir.sh'tan SONRA calisir. Bir kez: isaret ~/.gorsel-ad-20261223-eklendi (yalniz hatasiz bitince konur;
# HATA varsa sonraki deploy yeniden dener, degismis dosyalar "zaten" sayilir). Yedek ~/yedek-gorsel-ad-TARIH/<goreli yol>.
# Gunluk ~/blog-menu-gunluk.txt ("gorsel-ad:" satirlari). Her durumda cikis 0.
# Geri alma: .cpanel.yml'den bu satiri kaldirin, ~/yedek-gorsel-ad-TARIH altindaki dosyalari yerine koyun (eski resimler zaten yerinde).
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.gorsel-ad-20261223-eklendi"
say() { echo "gorsel-ad: $1"; echo "$(date '+%F %T') gorsel-ad: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
if [ -f "$MARK" ]; then say "zaten yapildi, atlandi."; exit 0; fi
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
[ -f tema/gorsel-ad/uygula.php ] && [ -f tema/gorsel-ad/tablo.json ] || { say "HATA: tema/gorsel-ad/uygula.php ya da tablo.json yok; dokunulmadi"; exit 0; }
find "$PUB" -name '*.gorselad-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-gorsel-ad-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" tema/gorsel-ad/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
say "$out (kod $rc)"
if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
rmdir "$BAK" 2>/dev/null
exit 0
