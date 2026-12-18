#!/bin/bash
# TURSAB Dijital Dogrulama logosu + alt bilgi (sahibin istegi 2026-12-18):
#  - Logonun baglantisi TURSAB talimatindaki adres: https://www.tursab.org.tr/tr/ddsv (referrerpolicy="origin"; uygulamadaki no-referrer bunu artik engellemez)
#  - Turkce sayfalarda Turkce logo (img/tursab-dds-tr*), EN/DE/RU sayfalarda Ingilizce logo (img/tursab-dds-en*; eski tursab-dogrulama/tursab.png artik kullanilmaz); uygulamada dile gore
#  - Alt bilgi Iletisim: WhatsApp altina info@antalyaairportvip.com + Antalya Havalimani Google Haritalar gommesi
#  - Ust bilgi ve alt bilgide "Adinden Turizm" kaldirildi, yalniz TURSAB No (uygulamada app/i18n.js ft, tum diller)
#  - En alta telif satiri (tasarim ve tum haklar Davut Sahin'e aittir), 4 dil
#  - Uygulama: app/index.html (+ CSP'ye yalniz Google Haritalar frame izni), app/style.css, app/sw.js v15->v16
# Is tursab-dds/uygula.php'de: her dosya ayri, eski metin TAM 1 kez yoksa dosyaya dokunulmaz, yeni hali varsa atlanir (her deploy'da guvenle calisir).
# Gecici dosya ~/.tursab-dds-yeni.PID (public_html DISI). Yedek ~/yedek-tursab-dds-TARIH/<goreli yol>. Her durumda cikis 0. Gunluk: ~/blog-menu-gunluk.txt
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "tursab-dds: $1"; echo "$(date '+%F %T') tursab-dds: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
[ -d "$HOME/public_html" ] || { say "HATA: public_html yok"; exit 0; }
BAK="$HOME/yedek-tursab-dds-$(date +%Y%m%d-%H%M%S)"; T="$HOME/.tursab-dds-yeni.$$"
out=$("$PHP" tursab-dds/uygula.php "$HOME/public_html" "$BAK" "$T" 2>&1); rc=$?
rm -f "$T"; rmdir "$BAK" 2>/dev/null
case "$out" in "degisen 0,"*) echo "tursab-dds: $out" ;; *) say "$out (kod $rc)" ;; esac
exit 0
