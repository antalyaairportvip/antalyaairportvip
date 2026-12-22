#!/bin/bash
# Mobil duzen duzeltmeleri (sahibin onayi 2026-12-21; denetim raporu maddeleri 1-7). Yalniz GORUNUM: rezervasyon formunun alanlari, id/name, sirasi,
# JS mantigi, fiyat hesabi, gonderim, PHP dosyalari ve paneller (yonetim, muhasebe, sofor...) DEGISMEZ. Masaustu (>=1024px) gorunumu ayni kalir.
#  - assets/style.css sonuna + 4 dil ana sayfasinin satir ici <style>'ina ayni blok (mobil/site.css): acik menu alt cubugun/cerez seridinin
#    arkasinda kalmaz ve tek kaydirma alani olur; alt cubuk yazilari kesilmez; dokunma alanlari buyur; <=359px marka kucuk, baslik tek satir;
#    #rezervasyon capasi baslik altinda kalmaz; formda <=400px tek sutun, onay kutulari ve "Yonu degistir" 44px.
#  - assets/app.js sonuna mobil/blok.js: Rusca cerez seridi 320px'te tasmaz, politika baglantisi 32px (izin mantigi DEGISMEZ).
#  - assets/app.js: tarayici/cihaz diline gore OTOMATIK dil yonlendirmesi kaldirilir (sahibin onayi; mobil/dil-eski.txt -> mobil/dil-yeni.txt, tam 1 eslesme).
#    Ziyaretci actigi adreste kalir; ?lang= baglantilari ve dil dugmeleri ayni calisir. dil-oto-surum.sh bu hali de dogru kabul eder.
#  - /app/: app/style.css sonuna mobil/app.css (<=400px tarih/saat alt alta, WhatsApp/Telegram alt cubuk olur; <=360px marka "VIP" sigar;
#    telefonda kurulum penceresi sayfayi kilitlemez - acilma mantigi ayni) + app/sw.js SHELL +1 (v16/v17/... ne bulursa +1).
#  - HER deploy'da (anahtar adimi): satir ici "sayfa yenilenince ana sayfa ..." betigine tek satir eklenir (sahibin karari): yenileyince ziyaretci
#    AYNI sayfada kalir (blog yazisi dahil); yalniz klasor ana sayfalari (/, /en/, /blog/ ...) eskisi gibi en ustten acilir. Ek varsa atlanir.
# Bir kez calisir (isaret ~/.mobil-20261221-eklendi; tekrar icin silinir). Onbellek anahtari ise HER deploy'da ayarlanir (depodan gelen sayfalar eski
# anahtarla gelir): style.css?v=20261216a -> 20261221a, app.js?v=20261220a -> 20261221a, yalniz bloklar (app.js'te dil kaldirma dahil) diskte
# dogrulanmissa; degilse geri alinir.
# .cpanel.yml'de app-oteller-calistir.sh'tan (ve stil-surum.sh, cerez-serit-calistir.sh'tan) SONRA calisir. Her durumda cikis 0.
# Yedek ~/yedek-mobil-TARIH/<goreli yol>. Gunluk ~/blog-menu-gunluk.txt ("mobil:" satirlari).
# Geri alma: .cpanel.yml'den bu satiri kaldirin, ~/yedek-mobil-TARIH altindaki assets/style.css, assets/app.js, 4 ana sayfa, app/style.css ve
# app/sw.js dosyalarini yerine koyun (sw.js'i geri koyduktan sonra SHELL'i bir artirin); sayfa anahtarlari sonraki deploy'da kendiliginden geri doner.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.mobil-20261221-eklendi"
say() { echo "mobil: $1"; echo "$(date '+%F %T') mobil: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
find "$PUB" -name '*.mobil-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-mobil-$(date +%Y%m%d-%H%M%S)"
if [ -f "$MARK" ]; then echo "mobil: yama zaten yapildi, atlandi."
else
  out=$("$PHP" mobil/uygula.php yama "$PUB" "$BAK" 2>&1); rc=$?
  say "$out (kod $rc)"
  if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
fi
out=$("$PHP" mobil/uygula.php anahtar "$PUB" "$BAK" 2>&1); rc=$?
case "$out" in "anahtar: degisen sayfa 0,"*) echo "mobil: $out" ;; *) say "$out (kod $rc)" ;; esac
rmdir "$BAK" 2>/dev/null
exit 0
