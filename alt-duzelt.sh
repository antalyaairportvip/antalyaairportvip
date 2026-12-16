#!/bin/bash
# Araç kartı görsellerindeki doldurulmamış şablon alt metinlerini (alt="@@VA0@@" / @@VA1@@ / @@VA2@@)
# hemen sonraki </span><b>METİN</b> metniyle değiştirir. Yedek alır, atomik yazar, izinleri korur, idempotenttir.
# Kullanım: alt-duzelt.sh <site_kökü>   Çıkış kodu: 0 = en az 1 dosya değişti, 2 = hiçbiri değişmedi
ROOT="${1:?site kökü gerekli}"
LOG="$HOME/blog-menu-gunluk.txt"
STAMP=$(date +%Y%m%d-%H%M%S)
BAK="$HOME/yedek-alt-$STAMP"
PL="$HOME/.alt-duzelt.$$.pl"
LIST="$HOME/.alt-duzelt-liste.$$"
CNT="$HOME/.alt-duzelt-sayi"
trap 'rm -f "$PL" "$LIST"' EXIT
cat > "$PL" <<'EOP'
use strict; use warnings;
use File::Path qw(make_path); use File::Basename qw(dirname); use File::Copy qw(copy);
my ($f, $rel, $bak) = @ARGV;
open(my $in, '<:raw', $f) or exit 5; local $/; my $s = <$in>; close $in;
exit 3 unless $s =~ /\@\@VA\d\@\@/;
my $n = 0;
$s =~ s{(<img\b[^>]*?\balt=")\@\@VA\d\@\@("[^>]*>\s*</span>\s*<b\b[^>]*>)([^<]*)(</b>)}{
  my ($a,$b,$t,$c) = ($1,$2,$3,$4); my $orig = $t;
  $t =~ s/^\s+|\s+$//g;
  if ($t eq '' or $t =~ /\@\@/) { "$a\@\@VA0\@\@$b$orig$c" }       # boş/şablon metin: dokunma, kalıntı olarak yakalanır
  else { $t =~ s/"/&quot;/g; $n++; "$a$t$b$orig$c" }
}gse;
exit 4 if $n == 0 or $s =~ /\@\@VA\d\@\@/;                       # eşleşmedi veya kalıntı var: dosyaya DOKUNMA
my @st = stat($f) or exit 5;
my $bp = "$bak/$rel"; make_path(dirname($bp));
copy($f, $bp) or exit 6;
utime($st[8], $st[9], $bp); chmod($st[2] & 07777, $bp);
my $tmp = "$f.yeni";
open(my $out, '>:raw', $tmp) or exit 7;
print {$out} $s or exit 7; close($out) or exit 7;
chmod($st[2] & 07777, $tmp);
-s $tmp or do { unlink $tmp; exit 7 };
rename($tmp, $f) or do { unlink $tmp; exit 7 };
print "$n\n"; exit 0;
EOP
{
echo "=== ALT $STAMP ROOT=$ROOT perl: $(command -v perl || echo YOK)"
total=0; had=0; changed=0; skipped=0
find -L "$ROOT" -name '*.html' -type f -not -path '*/yedek-*' > "$LIST"
while IFS= read -r f; do
  total=$((total+1))
  grep -q '@@VA[0-9]@@' "$f" 2>/dev/null || continue
  had=$((had+1))
  rel="${f#$ROOT/}"
  perl "$PL" "$f" "$rel" "$BAK" > /dev/null; rc=$?
  if [ $rc -eq 0 ]; then changed=$((changed+1)); else skipped=$((skipped+1)); echo "ATLANDI (kod $rc: 4=eslesme yok/kalinti, 5-7=okuma/yazma hatasi): $f"; fi
done < "$LIST"
echo "bakilan html: $total, placeholder iceren: $had, degisen: $changed, atlanan: $skipped, yedek: $( [ $changed -gt 0 ] && echo $BAK || echo yok)"
echo "$changed" > "$CNT"
} >> "$LOG" 2>&1
tail -n 3 "$LOG"
[ "$(cat "$CNT" 2>/dev/null)" -gt 0 ] 2>/dev/null && exit 0 || exit 2
