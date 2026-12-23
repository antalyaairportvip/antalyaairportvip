#!/bin/bash
# Runs the HTML "check for a fresh copy" block (html-onbellek-ekle.sh) ONLY ONCE. The $HOME/.html-onbellek-eklendi mark is set
# ONLY when the script returns 0 AND the block (BEGIN/END + the rule) can be seen in .htaccess on disk. Always exits 0 (never breaks the deploy).
# To run again: delete $HOME/.html-onbellek-eklendi (if the block is already there, the script does not touch the file).
export LC_ALL=C
MARK="$HOME/.html-onbellek-eklendi"
HT="$HOME/public_html/.htaccess"
LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "html-onbellek zaten ayarli, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./html-onbellek-ekle.sh "$HOME/public_html"; rc=$?
ok=1
grep -qF '# BEGIN html-onbellek' "$HT" 2>/dev/null || ok=0
grep -qF 'Header set Cache-Control "no-cache"' "$HT" 2>/dev/null || ok=0
grep -qF '# END html-onbellek' "$HT" 2>/dev/null || ok=0
if [ "$rc" -eq 0 ] && [ "$ok" -eq 1 ]; then date > "$MARK"; m="isaret kondu ($MARK)"
else m="HATA: isaret KONMADI (betik kodu $rc, bagimsiz denetim $ok) - sonraki deploy'da yeniden denenecek"; fi
echo "$(date '+%F %T') html-onbellek-calistir: $m" >> "$LOG" 2>/dev/null; echo "html-onbellek-calistir: $m"
exit 0
