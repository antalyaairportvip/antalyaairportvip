#!/bin/bash
# Masaüstü başlık CLS yamasını (cls-baslik-ekle.sh v2) YALNIZCA BİR KEZ çalıştırır. İşaret $HOME/.cls-baslik-eklendi YALNIZCA betik 0 döner VE
# aşağıdaki bağımsız denetim (diskteki dosyalarda grep) geçerse konur; aksi hâlde sonraki deploy'da yeniden denenir (betik idempotent).
# ?v= sürümünü bu sarmalayıcı DEĞİL, her deploy'da çalışan stil-surum.sh ayarlar. Her durumda çıkış 0 (deploy kırılmaz).
# Tekrar çalıştırmak için: $HOME/.cls-baslik-eklendi dosyasını silin. Günlük: $HOME/blog-menu-gunluk.txt
# Geri alma: ~/yedek-cls-baslik-TARIH altındaki dosyaları aynı yollara geri kopyalayın (stil-surum.sh sonraki deploy'da ?v='yi kendiliğinden eskiye döndürür).
MARK="$HOME/.cls-baslik-eklendi"
PUB="$HOME/public_html"
LOG="$HOME/blog-menu-gunluk.txt"
C1='@media(min-width:1024px){#hdr .bar{flex-wrap:nowrap}#hdr .brand,#hdr .tools{flex:none}#hdr .nav{min-width:0}#hdr .nav>a,#hdr .dd,#hdr .ddb{flex:0 1 auto;min-width:0}#hdr .dd{display:flex}#hdr .nav>a,#hdr .ddb{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding:8px 6px}}'
C2='@media(min-width:1024px){html[lang=ru] #hdr .bar{gap:6px}html[lang=ru] #hdr .nav{gap:0}html[lang=ru] #hdr .nav>a,html[lang=ru] #hdr .ddb{font-size:14px;padding:8px 4px}}'
if [ -f "$MARK" ]; then echo "CLS baslik yamasi zaten yapildi, atlandi."; exit 0; fi
cd "$(dirname "$0")" || exit 0
/bin/bash ./cls-baslik-ekle.sh "$PUB"; rc=$?
ok=1
for f in assets/style.css index.html en/index.html de/index.html ru/index.html; do
  grep -q 'cls-baslik v2' "$PUB/$f" 2>/dev/null && grep -qF -- "$C1" "$PUB/$f" 2>/dev/null && grep -qF -- "$C2" "$PUB/$f" 2>/dev/null || ok=0
done
if [ "$rc" -eq 0 ] && [ "$ok" -eq 1 ]; then
  date > "$MARK"; m="isaret kondu ($MARK)"
else
  m="isaret KONMADI (betik kodu $rc, bagimsiz denetim $ok) - sonraki deploy'da yeniden denenecek"
fi
echo "$(date '+%F %T') cls-baslik-calistir v2: $m" >> "$LOG" 2>/dev/null; echo "cls-baslik-calistir v2: $m"
exit 0
