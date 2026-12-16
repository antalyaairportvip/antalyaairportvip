#!/bin/bash
# v2 - Araç kartı görsellerindeki doldurulmamış şablon alt metinlerini (alt="@@VA0@@" / @@VA1@@ / @@VA2@@)
# hemen sonraki </span><b>METİN</b> metniyle değiştirir (METİN kırpılır, " -> &quot;; boş ya da @@ içeren METİN'e dokunulmaz).
# v1'den farkı: $HOME'a .pl betiği YAZMAZ, iş here-document'e bağlı değil (yalnızca tanı satırında sınanır; v1'de betik dosyası boş kalınca perl 0 dönüp
# "değişti" sayılıyordu). Perl programı komut satırında (-e) verilir; yedek bash mkdir -p + cp -p ile alınır;
# yeni içerik "<dosya>.alt-yeni.PID" dosyasına yazılır ve doğrulanır; ancak o zaman yedek alınır ve mv ile yerine konur.
# Bir dosya ancak şu denetimlerin HEPSİ geçerse "değişti" sayılır: yedek var ve orijinalle aynı; yeni dosya boş değil;
# @@VA kalmadı; satır ve CR sayısı aynı; alt="..." değerleri dışında bayt bayt aynı; mv sonrası diskteki dosya yeni içerik.
# Kullanım: alt-duzelt.sh <site_kökü>
# Çıkış kodu: 0 = son taramada ROOT altında @@VA içeren .html kalmadı; 2 = kaldı / hata var; 3 = ön test başarısız (hiçbir dosyaya dokunulmadı)
ROOT="${1:?site kökü gerekli}"; ROOT="${ROOT%/}"
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-alt-$STAMP"
LIST="$HOME/.alt-duzelt-liste.$$"
TST="$HOME/.alt-duzelt-ontest.$$.html"
trap 'rm -f "$LIST" "$TST" "$TST.out" "$TST.bek"' EXIT
rm -f "$HOME/.alt-duzelt-v2-sonuc"

# Perl programı: tüm dosyayı tek kayıt olarak okur (-0777), bayt olarak işler (UTF-8 ve CRLF olduğu gibi kalır), stdout'a yazar.
PROG='my $s = $_;
$s =~ s{(<img\b[^>]*?\balt=")(\@\@VA[0-9]\@\@)("[^>]*>[ \t\r\n]*</span>[ \t\r\n]*<b\b[^>]*>)([^<]*)(</b>)}{
  my ($p, $ph, $q, $t, $e) = ($1, $2, $3, $4, $5); my $v = $t;
  $v =~ s/^[ \t\r\n]+//; $v =~ s/[ \t\r\n]+$//;
  if ($v eq "" or $v =~ /\@\@/) { $p.$ph.$q.$t.$e } else { $v =~ s/"/&quot;/g; $p.$v.$q.$t.$e }
}gse;
print $s;'

same() { if command -v cmp >/dev/null 2>&1; then cmp -s "$1" "$2"; else [ "$(cksum < "$1")" = "$(cksum < "$2")" ]; fi; }
nolalt() { sed 's/alt="[^"]*"/alt=""/g' "$1" | cksum; }   # alt değerleri silinmiş içeriğin özeti (perl'den bağımsız)
info() { stat -L -c 'mtime=%y inode=%i boyut=%s izin=%a sahip=%U' "$1" 2>&1; }

{
echo "=== ALT v2 $STAMP ROOT=$ROOT"
echo "tani: kullanici=$(id -un 2>&1) uid=$(id -u 2>&1) HOME=$HOME bash=$BASH_VERSION perl=$(command -v perl || echo YOK) ($(perl -e 'print $^V' 2>&1)) $(perl -v 2>&1 | sed -n '/This is perl/{p;q}')"
echo "tani: ROOT stat -L: $(stat -L -c 'inode=%i aygit=%d sahip=%U izin=%a tur=%F' "$ROOT" 2>&1); gercek yol: $(readlink -f "$ROOT" 2>&1)"
echo "tani: TMPDIR=${TMPDIR:-yok}; /tmp yazilabilir: $([ -w /tmp ] && echo evet || echo HAYIR); /dev/fd: $([ -d /dev/fd ] && echo var || echo YOK); HOME yazilabilir: $([ -w "$HOME" ] && echo evet || echo HAYIR)"

# --- Ön test: perl programı küçük bir örnekte beklenen sonucu veriyor mu? Vermiyorsa hiçbir dosyaya dokunma.
printf '<img src="/a.webp" alt="@@VA0@@" loading="lazy"></span><b>  Mercedes "Vito" \xc5\x9e </b><small>x</small>\r\n<img alt="@@VA1@@"></span>\n<b class="k">\xd0\x9c\xd0\xb8\xd0\xbd\xd0\xb8</b>\n<img alt="@@VA2@@"></span><b> </b>\n' > "$TST"
printf '<img src="/a.webp" alt="Mercedes &quot;Vito&quot; \xc5\x9e" loading="lazy"></span><b>  Mercedes "Vito" \xc5\x9e </b><small>x</small>\r\n<img alt="\xd0\x9c\xd0\xb8\xd0\xbd\xd0\xb8"></span>\n<b class="k">\xd0\x9c\xd0\xb8\xd0\xbd\xd0\xb8</b>\n<img alt="@@VA2@@"></span><b> </b>\n' > "$TST.bek"
perl -0777 -ne "$PROG" "$TST" > "$TST.out" 2>&1 < /dev/null; trc=$?
if [ $trc -ne 0 ] || ! same "$TST.out" "$TST.bek"; then
  echo "HATA: perl on testi BASARISIZ (kod $trc, cikti boyutu $(wc -c < "$TST.out" 2>/dev/null)); hicbir dosyaya dokunulmadi"
  head -c 300 "$TST.out" 2>/dev/null; echo
  echo 3 > "$HOME/.alt-duzelt-v2-sonuc"
else
  echo "tani: perl on testi: gecti"
  echo 0 > "$HOME/.alt-duzelt-v2-sonuc"
fi

total=0; had=0; changed=0; failed=0; first=1
if [ "$(cat "$HOME/.alt-duzelt-v2-sonuc" 2>/dev/null)" = "0" ]; then
find -L "$ROOT" -name '*.html' -type f -not -path '*/yedek-*' > "$LIST"
while IFS= read -r f; do
  total=$((total+1))
  if [ -L "$f" ]; then failed=$((failed+1)); echo "HATA (symlink, dokunulmadi): $f"; continue; fi
  if [ ! -r "$f" ]; then failed=$((failed+1)); echo "HATA (okunamiyor): $f"; continue; fi
  grep -q '@@VA[0-9]@@' "$f" 2>/dev/null || continue
  had=$((had+1))
  rel="${f#"$ROOT"/}"; b="$BAK/$rel"; T="$f.alt-yeni.$$"; why=""
  [ $first -eq 1 ] && echo "tani: ilk dosya ONCE: $rel $(info "$f")"
  perl -0777 -ne "$PROG" "$f" > "$T" < /dev/null; prc=$?
  if [ $prc -ne 0 ]; then why="perl kod $prc"
  elif [ ! -s "$T" ]; then why="perl ciktisi BOS"
  elif grep -q '@@VA[0-9]@@' "$T"; then why="placeholder kaldi (bos/@@ metin ya da eslesmeyen kalip: $(grep -o '@@VA[0-9]@@' "$T" | wc -l) adet)"
  elif [ "$(wc -l < "$T")" != "$(wc -l < "$f")" ]; then why="satir sayisi degisti"
  elif [ "$(tr -cd '\r' < "$T" | wc -c)" != "$(tr -cd '\r' < "$f" | wc -c)" ]; then why="CR sayisi degisti"
  elif [ "$(nolalt "$T")" != "$(nolalt "$f")" ]; then why="alt degerleri disinda fark var"
  elif ! { mkdir -p "$(dirname "$b")" && cp -p "$f" "$b" && same "$f" "$b"; }; then why="yedek alinamadi/dogrulanamadi ($b)"
  else
    sum=$(cksum < "$T"); chmod "$(stat -L -c %a "$f")" "$T" 2>/dev/null
    if ! mv -f "$T" "$f"; then why="mv basarisiz"
    elif [ ! -s "$f" ]; then why="mv sonrasi dosya BOS (yedekten geri konuyor)"; cp -p "$b" "$f"
    elif grep -q '@@VA[0-9]@@' "$f"; then why="mv sonrasi diskte hala placeholder var"
    elif [ "$(cksum < "$f")" != "$sum" ]; then why="mv sonrasi diskteki icerik beklenenden farkli"
    elif ! [ -s "$b" ]; then why="yedek mv sonrasi kayboldu"
    fi
  fi
  rm -f "$T"
  if [ -z "$why" ]; then
    changed=$((changed+1))
    [ $first -eq 1 ] && { echo "tani: ilk dosya SONRA: $rel $(info "$f")"; first=0; }
  else
    failed=$((failed+1)); echo "HATA ($why): $f"
  fi
done < "$LIST"
fi

left=$(find -L "$ROOT" -name '*.html' -type f -not -path '*/yedek-*' -exec grep -l '@@VA[0-9]@@' {} + 2>/dev/null | wc -l)
if [ -d "$BAK" ]; then bk="var, $(find "$BAK" -type f | wc -l) dosya"; else bk="YOK"; fi
echo "bakilan html: $total, placeholder iceren: $had, degisen (dogrulanmis): $changed, hata: $failed, yedek: $BAK ($bk)"
echo "SON DOGRULAMA: ROOT altinda @@VA iceren html kalan: $left"
[ "$left" -gt 0 ] && find -L "$ROOT" -name '*.html' -type f -not -path '*/yedek-*' -exec grep -l '@@VA[0-9]@@' {} + 2>/dev/null | head -n 5 | sed 's/^/  kalan: /'
if [ "$(cat "$HOME/.alt-duzelt-v2-sonuc" 2>/dev/null)" = "0" ]; then
  if [ "$left" -eq 0 ] && [ "$total" -gt 0 ] && [ "$failed" -eq 0 ]; then echo 0; else echo 2; fi > "$HOME/.alt-duzelt-v2-sonuc"
fi
} >> "$LOG" 2>&1
grep -E '^(=== ALT v2|bakilan html|SON DOGRULAMA|HATA: perl)' "$LOG" | tail -n 3
r=$(cat "$HOME/.alt-duzelt-v2-sonuc" 2>/dev/null); case "$r" in 0|2|3) exit "$r";; *) exit 2;; esac
