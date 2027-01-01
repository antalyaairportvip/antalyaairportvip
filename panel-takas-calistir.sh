#!/bin/bash
# Is takasi (sahibin istegi 2027-01-01): bir is ortagiyla para yerine IS sayilir ("bir Side'ye bir Side"). Yonetim panelinde yeni sayfa ?a=takas; kiminle oldugu orada secilir.
#  0) aav-takas.php (yeni kutuphane) -> public_html (her deploy'da; php -l temizse ve degistiyse). aav-cari.php'nin takas eki panel-cari-calistir.sh ile gider.
#  1) yonetim.php: panel-takas/yonetim.kural.php (sayfa, menu; takas islerinde muhasebeye ve Excel'e yalniz BIZE gelen para girer; verilen isler Hesaplar'a girmez; transfer formunda isi veren acenta ustte, listeden secilir)
#  2) sofor.php: takasla verilen iste "hesaba gonderin" + IBAN notu cikmaz. YALNIZ 1) canlida ise.
#  + aav-kopru.php, kopru-yukle.php, kopru.php: ortagin paneliyle kopru (isler, durumlar, sayilar). Dakikalik isi isler-zamanli.php yapar (mevcut Cron); ayar aav-veri/kopru-ayar.json.
# Takas ayari yapilmadikca tutarlar, Excel ve surucu sayfasi AYNEN kalir. Dosya basina bir kez; isaret ~/.panel-takas-AD-eklendi, yedek ~/yedek-panel-takas-TARIH/AD.php.
# Beklenen metin TAM 1 kez bulunmazsa DOKUNULMAZ. Her durumda cikis 0. Gunluk ~/blog-menu-gunluk.txt.
# Geri alma (bu sirayla): 0) panelde Is Takasi > Kopru > "Kopruyu kapat" (yoksa Cron esitlemeyi surdurur; eski surume donulurse public_html/kopru.php de silinir) 1) panelde Is Takasi > Takas ayari > "Takasi kapat" (muhasebe eski hesabina doner) 2) yedekteki yonetim.php ve sofor.php'yi public_html/ altina geri koyun (isaretleri silmeyin).
#   aav-takas.php SILINMEZ; eski aav-cari.php TEK BASINA geri konmaz (once yonetim.php). panel-cari ve panel-google'dan SONRA, vip-mesaj'dan ONCE calisir.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "panel-takas: $1"; echo "$(date '+%F %T') panel-takas: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
for f in panel-partner/degistir.php aav-takas.php aav-kopru.php kopru-yukle.php kopru.php panel-takas/yonetim.kural.php panel-takas/sofor.kural.php; do [ -f "$f" ] || { say "HATA: $f yok; dokunulmadi"; exit 0; }; done
BAK="$HOME/yedek-panel-takas-$(date +%Y%m%d-%H%M%S)-$$"
yama() { # $1 = dosya adi; donus 0 = canlida yamali
  local AD="$1" MARK="$HOME/.panel-takas-$1-eklendi" F="$HOME/public_html/$1.php" K="panel-takas/$1.kural.php" T out rc lint sum
  if [ -f "$MARK" ]; then echo "panel-takas $AD zaten yapildi, atlandi."
    grep -q atk_yapanOrtak "$F" 2>/dev/null || say "UYARI: canli $AD.php'de guncel takas yamasi yok (geri alinmis ya da eski surum yamali); dokunulmadi"; return 0; fi
  [ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { say "HATA: $F yok/okunamiyor/yazilamiyor/symlink; dokunulmadi"; return 1; }
  "$PHP" -l "$F" >/dev/null 2>&1 || { say "HATA: mevcut $AD.php zaten php -l hatasi veriyor; dokunulmadi"; return 1; }
  rm -f "$HOME/.panel-takas-yeni.$AD."* 2>/dev/null; T="$HOME/.panel-takas-yeni.$AD.$$"
  out=$("$PHP" panel-partner/degistir.php "$K" "$F" "$T" 2>&1); rc=$?
  if [ $rc -eq 1 ]; then date > "$MARK"; say "$AD zaten yamali; isaret kondu"; rm -f "$T"; return 0; fi
  [ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; say "HATA: $AD yamasi uygulanamadi ($out); dokunulmadi"; return 1; }
  lint=$("$PHP" -l "$T" 2>&1) || { rm -f "$T"; say "HATA: yeni $AD.php php -l gecmedi ($lint); dokunulmadi"; return 1; }
  mkdir -p "$BAK" && cp -p "$F" "$BAK/$AD.php" && cmp -s "$F" "$BAK/$AD.php" || { rm -f "$T"; say "HATA: $AD yedegi alinamadi; dokunulmadi"; return 1; }
  chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
  if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then
    rm -f "$T"; date > "$MARK"; say "tamam: $AD.php yamalandi; php -l temiz (yedek: $BAK/$AD.php)"; return 0; fi
  cp -p "$BAK/$AD.php" "$F"; rm -f "$T"; say "HATA: $AD yerine koyma dogrulanamadi; yedek geri kondu"; return 1
}
kitaplik() { # $1 = dosya (aav-takas.php, kopru dosyalari); donus 0 = canlida guncel
  local L="$1" F="$HOME/public_html/$1" T="$HOME/.panel-takas-yeni.lib.$$"
  if [ -f "$F" ] && cmp -s "$L" "$F"; then return 0; fi
  "$PHP" -l "$L" >/dev/null 2>&1 || { say "HATA: $L php -l gecmedi; dokunulmadi"; return 1; }
  if [ -f "$F" ]; then mkdir -p "$BAK" && cp -p "$F" "$BAK/$L" || { say "HATA: $L yedegi alinamadi; dokunulmadi"; return 1; }; fi
  if cp "$L" "$T" && cmp -s "$L" "$T" && chmod 644 "$T" && mv -f "$T" "$F" && cmp -s "$L" "$F"; then say "$L kondu"; return 0; fi
  rm -f "$T"; [ -f "$BAK/$L" ] && ! cmp -s "$BAK/$L" "$F" && cp -p "$BAK/$L" "$F"; say "HATA: $L kopyalanamadi"; return 1
}
[ -f "$HOME/public_html/aav-cari.php" ] && cmp -s aav-cari.php "$HOME/public_html/aav-cari.php" || { say "aav-cari.php canlida guncel degil (once panel-cari); dokunulmadi"; exit 0; }
kitaplik aav-takas.php || { say "yonetim.php ve sofor.php'ye dokunulmadi"; exit 0; }
# Kopru (iki ortagin paneli baglanir): aav-takas.php'den SONRA ve bu sirayla; panelden kod ile kurulmadikca hicbir sey yapmaz
kitaplik aav-kopru.php && kitaplik kopru-yukle.php && kitaplik kopru.php || say "HATA: kopru dosyalari tam konamadi (takas calisir, kopru calismaz)"
if yama yonetim; then yama sofor; else say "yonetim.php yamalanmadigi icin sofor.php'ye dokunulmadi"; fi
exit 0
