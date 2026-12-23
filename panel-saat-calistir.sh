#!/bin/bash
# Rezervasyon formu + paneller "havalimanina giderken saatler" (form-saat, sahibin istekleri 2026-12-23):
#  - Form (site + /app/): nereye havalimani ise saat hucresi ikiye bolunur: solda Alinis saati, sagda Ucus saati (yeni POST alani "ftime");
#    havalimanina giden yonlerde (tek yon ve gidis-donusun donusu) alinis ve ucus saati ISTEGE BAGLI. Havalimanindan gelen yonde inis saati yine zorunlu.
#  - rezervasyon.php: bos saatleri yalniz bu durumlarda kabul eder; voucher/PDF/e-postada ucus kalkis saati ayri satir (panel-saat/rezervasyon.kural.php)
#  - aav-ortak.php: 1. transfer havalimanina gidiyorsa kayittaki ucus_saat = ftime (panel-saat/aav-ortak.kural.php)
#  - yonetim.php: WhatsApp "Onay" mesajinda bilgi satirlarinin onunde ikon (ucak, saat ...) (panel-saat/yonetim.kural.php)
#  - surucu.php: surucu kartinda "Ucus saati" satiri; sofor.php: ust baslikta yalniz "TURSAB No: 13848" (panel-saat/surucu|sofor.kural.php)
# Fiyat hesabi, muhasebe, tahsil/hakedis, kayit alanlari (ucus_saat disinda) DEGISMEZ. muhasebe.php'ye DOKUNULMAZ.
# SIRA VE GUVENLIK:
#  1) Bes PHP dosyasi HEPSI YA DA HICBIRI: her biri once gecici dosyada (public_html DISINDA ~/.panel-saat-yeni.AD.PID) yamanir + "php -l";
#     biri bile tutmazsa (beklenen metin TAM 1 kez degil, php -l hatasi, dosya yok) HICBIRINE dokunulmaz, gunluge HATA. Hepsi hazirsa once hepsinin
#     yedegi (~/yedek-panel-saat-TARIH/AD.php), sonra yerine konur, yerinde cksum + "php -l"; biri basarisiz olursa HEPSI yedekten geri konur.
#     Dosya basina isaret ~/.panel-saat-AD-eklendi (yalniz bes dosya da yamali dogrulaninca konur).
#  2) On yuz (assets/app.js, app/app.js, app/sw.js SHELL +1): YALNIZ bes PHP dosyasi da yamali dogrulandiysa (yeni form bos saat gonderebilir,
#     yamasiz sunucu reddederdi). panel-saat/uygula.php yama: iki JS de form-js halinde (md5) degilse dokunulmaz. Bir kez: ~/.panel-saat-on-eklendi.
#  3) HER deploy'da: sayfalardaki assets/app.js?v= -> yeni app.js md5'inin ilk 10 hanesi (diskte dogrulanmissa; degilse geri). form-js'ten SONRA.
# Her durumda cikis 0. Gunluk ~/blog-menu-gunluk.txt ("panel-saat:" satirlari).
# Geri alma: ~/yedek-panel-saat-TARIH/ altindaki AD.php dosyalarini public_html/ altina, assets/app.js, app/app.js, app/sw.js dosyalarini yerine koyun
# (sw.js'i geri koyduktan sonra SHELL'i bir artirin); isaretleri silmeyin (silinirse yama tekrar denenir).
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "panel-saat: $1"; echo "$(date '+%F %T') panel-saat: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"
[ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
BAK="$HOME/yedek-panel-saat-$(date +%Y%m%d-%H%M%S)"
LISTE="rezervasyon aav-ortak yonetim surucu sofor"
rm -f "$HOME"/.panel-saat-yeni.* 2>/dev/null

# ---- 1) PHP: hepsi ya da hicbiri
hepsi=1; for AD in $LISTE; do [ -f "$HOME/.panel-saat-$AD-eklendi" ] || hepsi=0; done
if [ "$hepsi" = 1 ]; then echo "panel-saat: PHP yamasi zaten yapildi, atlandi."
else
  hata=""; yaz=""; zaten=""
  for AD in $LISTE; do
    F="$PUB/$AD.php"; K="panel-saat/$AD.kural.php"; T="$HOME/.panel-saat-yeni.$AD.$$"
    [ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { hata="$hata | $AD.php yok/okunamiyor/yazilamiyor/symlink"; continue; }
    "$PHP" -l "$F" >/dev/null 2>&1 || { hata="$hata | mevcut $AD.php php -l hatasi veriyor"; continue; }
    out=$("$PHP" panel-pb/degistir.php "$K" "$F" "$T" 2>&1); rc=$?
    if [ $rc -eq 1 ]; then rm -f "$T"; zaten="$zaten $AD"; continue; fi
    [ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; hata="$hata | $AD: $out"; continue; }
    lint=$("$PHP" -l "$T" 2>&1) || { rm -f "$T"; hata="$hata | yeni $AD.php php -l gecmedi ($lint)"; continue; }
    yaz="$yaz $AD"
  done
  if [ -n "$hata" ]; then
    rm -f "$HOME"/.panel-saat-yeni.* 2>/dev/null; say "HATA: PHP yamasi uygulanamadi, HICBIR dosyaya dokunulmadi$hata"
  elif [ -n "$yaz" ]; then
    ok=1
    for AD in $yaz; do F="$PUB/$AD.php"
      mkdir -p "$BAK" && cp -p "$F" "$BAK/$AD.php" && cmp -s "$F" "$BAK/$AD.php" || { ok=0; break; }; done
    if [ "$ok" = 0 ]; then rm -f "$HOME"/.panel-saat-yeni.* 2>/dev/null; say "HATA: yedek alinamadi; HICBIR dosyaya dokunulmadi"
    else
      for AD in $yaz; do F="$PUB/$AD.php"; T="$HOME/.panel-saat-yeni.$AD.$$"
        chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
        if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then continue; fi
        ok=0; break
      done
      if [ "$ok" = 0 ]; then
        for AD in $yaz; do cp -p "$BAK/$AD.php" "$PUB/$AD.php"; done; rm -f "$HOME"/.panel-saat-yeni.* 2>/dev/null
        say "HATA: yerine koyma dogrulanamadi; TUM dosyalar yedekten geri kondu ($BAK)"
      else say "tamam: PHP yamalandi:$yaz${zaten:+ (zaten yamali:$zaten)}; php -l temiz (yedek: $BAK)"; fi
    fi
  fi
fi
# bes dosya da yamali mi? (degistir.php cikis 1 = tum yeni metinler tam 1 kez var; hicbir sey yazmaz)
tamam=1
for AD in $LISTE; do T="$HOME/.panel-saat-yeni.kontrol.$$"
  "$PHP" panel-pb/degistir.php "panel-saat/$AD.kural.php" "$PUB/$AD.php" "$T" >/dev/null 2>&1; rc=$?; rm -f "$T"
  [ $rc -eq 1 ] || tamam=0
done
if [ "$tamam" = 1 ]; then for AD in $LISTE; do M="$HOME/.panel-saat-$AD-eklendi"; [ -f "$M" ] || date > "$M"; done; fi

# ---- 2) on yuz (yalniz PHP tamamsa; bir kez)
MARK="$HOME/.panel-saat-on-eklendi"
if [ -f "$MARK" ]; then echo "panel-saat: on yuz zaten yapildi, atlandi."
elif [ "$tamam" != 1 ]; then say "HATA: PHP dosyalari yamali degil; form (app.js) DEGISTIRILMEDI"
else
  find "$PUB/assets" "$PUB/app" -maxdepth 1 -name '*.saat-yeni.*' -type f -delete 2>/dev/null
  out=$("$PHP" panel-saat/uygula.php yama "$PUB" "$BAK" 2>&1); rc=$?
  say "$out (kod $rc)"
  if [ "$rc" = 0 ]; then date > "$MARK"; say "isaret kondu ($MARK)"; fi
fi
# ---- 3) anahtar (HER deploy'da)
out=$("$PHP" panel-saat/uygula.php anahtar "$PUB" "$BAK" 2>&1); rc=$?
case "$out" in "anahtar: degisen sayfa 0,"*) echo "panel-saat: $out" ;; *) say "$out (kod $rc)" ;; esac
rmdir "$BAK" 2>/dev/null
exit 0
