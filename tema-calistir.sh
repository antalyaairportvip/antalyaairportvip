#!/bin/bash
# Yeni duzen temasi (sahibin onayi 2026-12-22: "Tum site birden", "/app/ da yeni renklere ve yeni logoya gecsin").
# Yalniz GORUNUM: rezervasyon formunun alanlari, id/name/option degerleri, app.js/data.js, fiyat hesabi, gonderim (rezervasyon.php),
# PHP dosyalari ve paneller (yonetim, muhasebe ...) DEGISMEZ; adresler, title/description/canonical/hreflang/JSON-LD ve metinler ayni kalir.
#  - Ic sayfalar: eski ust bant/baslik, alt bilgi ve yuzen dugmeler -> yeni duzen (altin logo, "VIP Antalya Transferleri" menusu, telefon dugmesi),
#    stil /yd/tema.css (yd/ kopyasiyla gelir), formdaki arac resimleri yeni resimler. Her capa TAM 1 kez; tutmayan sayfaya dokunulmaz.
#  - 4 ana sayfa: tema/ana/DIL.html (onizlemedeki duzen; H1, giris, SEO metni, SSS, form ve bas kisim canlidan birebir), yalniz canli md5 tutarsa.
#  - /app/: renkler + yeni altin logo (app/style.css sonuna tema/app/app.css, index.html'de 2 logo, sw.js SHELL +1). Favicon/ikonlar degismez.
# Blog ve tur sayfalari depodan zaten yeni duzende gelir (kaynak/blog_olustur.py, tur_olustur.py, sablon/pop-*.html).
# Bir kez calisir (isaret ~/.tema-20261222-eklendi; tekrar icin silinir). .cpanel.yml'de hiz-calistir.sh'tan SONRA calisir. Her durumda cikis 0.
# Yedek ~/yedek-tema-TARIH/<goreli yol>. Gunluk ~/blog-menu-gunluk.txt ("tema:" satirlari).
# Geri alma: .cpanel.yml'den bu satiri kaldirin, ~/yedek-tema-TARIH altindaki dosyalari yerine koyun (app/sw.js'i geri koyduktan sonra SHELL'i bir artirin).
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"; MARK="$HOME/.tema-20261222-eklendi"
say() { echo "tema: $1"; echo "$(date '+%F %T') tema: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
if [ -f "$MARK" ]; then say "zaten yapildi, atlandi."; exit 0; fi
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
find "$PUB" -name '*.tema-yeni.*' -type f -delete 2>/dev/null
BAK="$HOME/yedek-tema-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" tema/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
say "$out (kod $rc)"
if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
rmdir "$BAK" 2>/dev/null
exit 0
