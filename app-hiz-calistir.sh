#!/bin/bash
# Uygulama hız yamasını (app-hiz-ekle.sh v1) YALNIZCA BİR KEZ çalıştırır. İşaret $HOME/.app-hiz-eklendi YALNIZCA betik 0 döner VE
# aşağıdaki bağımsız denetim (diskteki dosyalarda grep) geçerse konur; aksi hâlde sonraki deploy'da yeniden denenir (betik idempotent).
# Her durumda çıkış 0 (deploy kırılmaz). Tekrar çalıştırmak için: $HOME/.app-hiz-eklendi dosyasını silin. Günlük: $HOME/blog-menu-gunluk.txt
MARK="$HOME/.app-hiz-eklendi"
PUB="$HOME/public_html"
LOG="$HOME/blog-menu-gunluk.txt"
if [ -f "$MARK" ]; then echo "App hiz yamasi zaten yapildi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./app-hiz-ekle.sh "$PUB"; rc=$?
A="$PUB/app"; ok=1
grep -q 'picture{display:contents}' "$A/style.css" 2>/dev/null || ok=0
grep -q 'data-t="hs">Özel araçla' "$A/index.html" 2>/dev/null || ok=0
grep -q '<script src="app.js" defer blocking="render"></script>' "$A/index.html" 2>/dev/null || ok=0
grep -q 'srcset="img/logo-300.avif"' "$A/index.html" 2>/dev/null || ok=0
grep -q '"img/logo-s-90.webp"' "$A/sw.js" 2>/dev/null || ok=0
for f in logo-300.avif logo-300.webp tursab-290.webp logo-s-90.webp; do [ -s "$A/img/$f" ] || ok=0; done
if [ "$rc" -eq 0 ] && [ "$ok" -eq 1 ]; then
  date > "$MARK"; m="isaret kondu ($MARK)"
else
  m="isaret KONMADI (betik kodu $rc, bagimsiz denetim $ok) - sonraki deploy'da yeniden denenecek"
fi
echo "$(date '+%F %T') app-hiz-calistir v1: $m" >> "$LOG" 2>/dev/null; echo "app-hiz-calistir v1: $m"
exit 0
