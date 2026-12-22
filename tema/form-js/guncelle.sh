#!/bin/bash
# Depoda (yerelde) calisir, sunucuda DEGIL: taslak JS dosyalarini tema/form-js/ altina kopyalar ve md5.txt'yi yeniden uretir.
# Kullanim: bash tema/form-js/guncelle.sh TASLAK_DIZINI CANLI_KOPYA_DIZINI
#   TASLAK_DIZINI      : yeni app.js (-> assets/app.js) ve app-app.js (-> app/app.js)
#   CANLI_KOPYA_DIZINI : canlidan alinmis app.js ve app-app.js (md5 karsilastirmasi icin; canlida ne varsa o)
# md5.txt: "<canli yol> <canli md5> <yeni md5> <depo dosyasi>". Sayfa anahtari (?v=) yeni app.js md5'inin ilk 10 hanesidir; ayrica bir yere yazilmaz.
export LC_ALL=C
cd "$(dirname "$0")" || exit 1
T="$1"; C="$2"
[ -n "$T" ] && [ -n "$C" ] || { echo "kullanim: bash tema/form-js/guncelle.sh TASLAK_DIZINI CANLI_KOPYA_DIZINI"; exit 1; }
for f in "$T/app.js" "$T/app-app.js" "$C/app.js" "$C/app-app.js"; do [ -s "$f" ] || { echo "HATA: $f yok ya da bos"; exit 1; }; done
if command -v node >/dev/null 2>&1; then
  for f in "$T/app.js" "$T/app-app.js"; do node --check "$f" || { echo "HATA: $f sozdizimi hatali; kopyalanmadi"; exit 1; }; done
fi
m() { md5sum "$1" | cut -d' ' -f1; }
[ "$(m "$T/app.js")" != "$(m "$C/app.js")" ] || { echo "HATA: taslak app.js canli ile ayni"; exit 1; }
[ "$(m "$T/app-app.js")" != "$(m "$C/app-app.js")" ] || { echo "HATA: taslak app-app.js canli ile ayni"; exit 1; }
cp "$T/app.js" app.js.yeni.$$ && mv app.js.yeni.$$ app.js || exit 1
cp "$T/app-app.js" app-app.js.yeni.$$ && mv app-app.js.yeni.$$ app-app.js || exit 1
printf 'assets/app.js %s %s app.js\napp/app.js %s %s app-app.js\n' "$(m "$C/app.js")" "$(m app.js)" "$(m "$C/app-app.js")" "$(m app-app.js)" > md5.txt.yeni.$$ && mv md5.txt.yeni.$$ md5.txt || exit 1
cat md5.txt
echo "sayfa anahtari: assets/app.js?v=$(m app.js | cut -c1-10)"
