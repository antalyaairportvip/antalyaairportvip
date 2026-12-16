#!/bin/bash
# /tr -> / 301 yonlendirmesini (tr-yonlendir-ekle.sh) YALNIZCA BIR KEZ ekler. Isaret $HOME/.tr-yonlendir-eklendi YALNIZCA betik 0 doner VE
# .htaccess'te blok (BEGIN/END + iki kural) diskte gorulurse konur. Her durumda cikis 0 (deploy kirilmaz).
# Tekrar icin: $HOME/.tr-yonlendir-eklendi dosyasini silin (blok zaten varsa betik dosyaya dokunmaz).
MARK="$HOME/.tr-yonlendir-eklendi"
HT="$HOME/public_html/.htaccess"
LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "/tr yonlendirmesi zaten ayarli, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./tr-yonlendir-ekle.sh "$HOME/public_html"; rc=$?
ok=1
grep -qF '# BEGIN tr-yonlendir' "$HT" 2>/dev/null || ok=0
grep -qF 'RewriteRule ^tr/?$ / [R=301,L,NC]' "$HT" 2>/dev/null || ok=0
grep -qF '# END tr-yonlendir' "$HT" 2>/dev/null || ok=0
if [ "$rc" -eq 0 ] && [ "$ok" -eq 1 ]; then date > "$MARK"; m="isaret kondu ($MARK)"
else m="isaret KONMADI (betik kodu $rc, bagimsiz denetim $ok) - sonraki deploy'da yeniden denenecek"; fi
echo "$(date '+%F %T') tr-yonlendir-calistir: $m" >> "$LOG" 2>/dev/null; echo "tr-yonlendir-calistir: $m"
exit 0
