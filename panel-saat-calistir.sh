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
#  1) PHP iki BAGIMSIZ grupta, her grup kendi icinde HEPSI YA DA HICBIRI (grup() asagida): "firma" (rezervasyon firma metni + sofor basligi;
#     eski ticari unvan hicbir yerde gorunmez, saat grubu tutmasa da uygulanir) ve "saat" (rezervasyon, aav-ortak, yonetim, surucu).
#     Her dosya once gecici dosyada (public_html DISINDA ~/.panel-saat-yeni.GRUP.AD.PID) yamanir + "php -l"; gruptan biri bile tutmazsa
#     (beklenen metin TAM 1 kez degil, php -l hatasi, dosya yok) o gruptaki HICBIR dosyaya dokunulmaz, gunluge HATA. Hepsi hazirsa once
#     yedek (~/yedek-panel-saat-TARIH/GRUP/AD.php), sonra yerine konur, yerinde cksum + "php -l"; biri basarisiz olursa grubun HEPSI geri konur.
#     Isaretler ~/.panel-saat-AD-eklendi (saat) ve ~/.panel-saat-firma-AD-eklendi (firma), grup tamam dogrulaninca.
#  2) On yuz (assets/app.js, app/app.js, app/sw.js SHELL +1): YALNIZ saat grubunun dort dosyasi da yamali dogrulandiysa (yeni form bos saat gonderebilir,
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
rm -f "$HOME"/.panel-saat-yeni.* 2>/dev/null
# ---- 0) "erken" cagri (.cpanel.yml'de sayfalar kopyalanmadan ONCE): depodaki otel sayfalari yeni app.js anahtariyla gelir; on yuz o kopyadan
# once canliya alinirsa yeni anahtar hicbir an eski app.js'e isaret etmez (app.js 1 yil immutable onbellek). YALNIZ hersey hazirsa calisir:
# on yuz isareti yok, form-js + panel-pb + yonetim-mesaj isaretleri var, iki app.js de form-js halinde (panel-saat/md5.txt canli md5) ve saat
# grubunun dort PHP dosyasi ya yamali ya da kuru denemede yamanabilir + php -l temiz. Degilse sessizce cikar; is sonraki (normal) cagriya kalir.
if [ "$1" = erken ]; then
  hazir=1; [ -f "$HOME/.panel-saat-on-eklendi" ] && hazir=0
  for m in .form-js-20261222-eklendi .panel-pb-rezervasyon-eklendi .panel-pb-sofor-eklendi .panel-pb-yonetim-eklendi .yonetim-mesaj-eklendi; do [ -f "$HOME/$m" ] || hazir=0; done
  if [ "$hazir" = 1 ]; then
    while read -r yol canli yeni dosya; do [ -n "$yol" ] || continue; h=$(md5sum < "$PUB/$yol" 2>/dev/null | cut -c1-32); [ "$h" = "$canli" ] || hazir=0; done < panel-saat/md5.txt
  fi
  if [ "$hazir" = 1 ]; then for AD in rezervasyon aav-ortak yonetim surucu; do T="$HOME/.panel-saat-yeni.erken.$AD.$$"
    "$PHP" panel-pb/degistir.php "panel-saat/$AD.kural.php" "$PUB/$AD.php" "$T" >/dev/null 2>&1; rc=$?
    if [ $rc -eq 0 ]; then "$PHP" -l "$T" >/dev/null 2>&1 || hazir=0; elif [ $rc -ne 1 ]; then hazir=0; fi; rm -f "$T"; done; fi
  if [ "$hazir" = 0 ]; then echo "panel-saat (erken): kosullar yok ya da zaten yapildi; normal adima birakildi."; exit 0; fi
  rm -f "$HOME/.form-js-yazilan"; say "erken: on yuz, sayfalar kopyalanmadan once yapiliyor"
fi

# ---- 1) PHP yamalari: IKI BAGIMSIZ grup, her grup kendi icinde hepsi ya da hicbiri (yedek $BAK/<grup>/AD.php, gecici dosya, php -l, tam sayim)
#  firma: rezervasyon.php firma metni + voucher/PDF/e-posta satirlari (panel-saat/rezervasyon-firma.kural.php) ve sofor.php ust baslik
#         (panel-saat/sofor.kural.php): eski ticari unvan HICBIR yerde gorunmez (sahibin mutlak kurali); saat grubu tutmasa da uygulanir.
#  saat : rezervasyon, aav-ortak, yonetim, surucu (panel-saat/AD.kural.php). On yuz YALNIZ bu grup tamamsa.
# Iki grubun metinleri cakismaz: hangi sirayla uygulanirsa uygulansin sonuc ayni; her grup her halde (once/sonra/yarim) dogru calisir.
# grup AD "dosya:kural ..." ; donus: GRUP_TAMAM=1 (gruptaki her dosya yamali dogrulandi) ya da 0
grup() {
  G="$1"; L="$2"; hepsi=1
  for x in $L; do AD=${x%%:*}; M="$HOME/.panel-saat-$G-$AD-eklendi"; [ "$G" = saat ] && M="$HOME/.panel-saat-$AD-eklendi"; [ -f "$M" ] || hepsi=0; done
  if [ "$hepsi" = 1 ]; then echo "panel-saat: PHP $G yamasi zaten yapildi, atlandi."
  else
    hata=""; yaz=""; zaten=""
    for x in $L; do AD=${x%%:*}; KD=${x#*:}
      F="$PUB/$AD.php"; K="panel-saat/$KD.kural.php"; T="$HOME/.panel-saat-yeni.$G.$AD.$$"
      [ -f "$F" ] && [ ! -L "$F" ] && [ -r "$F" ] && [ -w "$F" ] || { hata="$hata | $AD.php yok/okunamiyor/yazilamiyor/symlink"; continue; }
      "$PHP" -l "$F" >/dev/null 2>&1 || { hata="$hata | mevcut $AD.php php -l hatasi veriyor"; continue; }
      out=$("$PHP" panel-pb/degistir.php "$K" "$F" "$T" 2>&1); rc=$?
      if [ $rc -eq 1 ]; then rm -f "$T"; zaten="$zaten $AD"; continue; fi
      [ $rc -eq 0 ] && [ -s "$T" ] || { rm -f "$T"; hata="$hata | $AD: $out"; continue; }
      lint=$("$PHP" -l "$T" 2>&1) || { rm -f "$T"; hata="$hata | yeni $AD.php php -l gecmedi ($lint)"; continue; }
      yaz="$yaz $AD"
    done
    if [ -n "$hata" ]; then
      rm -f "$HOME"/.panel-saat-yeni.$G.* 2>/dev/null; say "HATA: PHP $G yamasi uygulanamadi, bu gruptaki HICBIR dosyaya dokunulmadi$hata"
    elif [ -n "$yaz" ]; then
      ok=1; B="$BAK/$G"
      for AD in $yaz; do F="$PUB/$AD.php"
        mkdir -p "$B" && cp -p "$F" "$B/$AD.php" && cmp -s "$F" "$B/$AD.php" || { ok=0; break; }; done
      if [ "$ok" = 0 ]; then rm -f "$HOME"/.panel-saat-yeni.$G.* 2>/dev/null; say "HATA: $G yedegi alinamadi; bu gruptaki HICBIR dosyaya dokunulmadi"
      else
        for AD in $yaz; do F="$PUB/$AD.php"; T="$HOME/.panel-saat-yeni.$G.$AD.$$"
          chmod "$(stat -c %a "$F")" "$T" 2>/dev/null; sum=$(cksum < "$T")
          if { mv -f "$T" "$F" || cp "$T" "$F"; } && [ "$(cksum < "$F")" = "$sum" ] && "$PHP" -l "$F" >/dev/null 2>&1; then continue; fi
          ok=0; break
        done
        if [ "$ok" = 0 ]; then
          for AD in $yaz; do cp -p "$B/$AD.php" "$PUB/$AD.php"; done; rm -f "$HOME"/.panel-saat-yeni.$G.* 2>/dev/null
          say "HATA: $G yerine koyma dogrulanamadi; gruptaki TUM dosyalar yedekten geri kondu ($B)"
        else say "tamam: PHP $G yamalandi:$yaz${zaten:+ (zaten yamali:$zaten)}; php -l temiz (yedek: $B)"; fi
      fi
    fi
  fi
  # gruptaki her dosya yamali mi? (degistir.php cikis 1 = tum yeni metinler tam 1 kez var; hicbir sey yazmaz)
  GRUP_TAMAM=1
  for x in $L; do AD=${x%%:*}; KD=${x#*:}; T="$HOME/.panel-saat-yeni.kontrol.$$"
    "$PHP" panel-pb/degistir.php "panel-saat/$KD.kural.php" "$PUB/$AD.php" "$T" >/dev/null 2>&1; rc=$?; rm -f "$T"
    [ $rc -eq 1 ] || GRUP_TAMAM=0
  done
  if [ "$GRUP_TAMAM" = 1 ]; then for x in $L; do AD=${x%%:*}; M="$HOME/.panel-saat-$G-$AD-eklendi"; [ "$G" = saat ] && M="$HOME/.panel-saat-$AD-eklendi"; [ -f "$M" ] || date > "$M"; done; fi
}
grup firma "rezervasyon:rezervasyon-firma sofor:sofor"
grup saat "rezervasyon:rezervasyon aav-ortak:aav-ortak yonetim:yonetim surucu:surucu"
tamam=$GRUP_TAMAM

# ---- 2) on yuz (yalniz PHP tamamsa; bir kez)
MARK="$HOME/.panel-saat-on-eklendi"
if [ -f "$MARK" ]; then echo "panel-saat: on yuz zaten yapildi, atlandi."
elif [ "$tamam" != 1 ]; then say "HATA: PHP saat dosyalari yamali degil; form (app.js) DEGISTIRILMEDI"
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
