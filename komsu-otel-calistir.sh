#!/bin/bash
# Fethiye, Oludeniz, Gocek, Faralya / Kabak otelleri rezervasyon formunun aramasinda (site + /app/; sahibin istegi 2026-12-25).
# Ayrinti: komsu-otel/uygula.php basligi. HER deploy'da calisir, idempotent. form-js-calistir.sh'tan ONCE olmali: app.js?v= anahtarini
# form-js ve panel-saat "anahtar" adimlari panel-saat/md5.txt'e gore yazar. Fiyat tablosu, PHP ve paneller DEGISMEZ.
# Yedek ~/yedek-komsu-otel-TARIH/. Gunluk ~/blog-menu-gunluk.txt. Geri alma: yedekteki assets/app.js, app/app.js, app/sw.js yerine konur ve
# .cpanel.yml'deki bu adim kapatilir. Her durumda cikis 0.
export LC_ALL=C
LOG="$HOME/blog-menu-gunluk.txt"
say() { echo "komsu-otel: $1"; echo "$(date '+%F %T') komsu-otel: $1" >> "$LOG" 2>/dev/null; }
cd "$(dirname "$0")" || exit 0
PHP=""; for p in "$(command -v php 2>/dev/null)" /usr/local/bin/php /usr/bin/php $(ls -d /opt/cpanel/ea-php*/root/usr/bin/php 2>/dev/null | sort -r); do
  [ -n "$p" ] && [ -x "$p" ] && "$p" -r 'exit(0);' >/dev/null 2>&1 && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { say "HATA: php komutu bulunamadi; dokunulmadi"; exit 0; }
PUB="$HOME/public_html"; [ -d "$PUB" ] || { say "HATA: public_html yok"; exit 0; }
BAK="$HOME/yedek-komsu-otel-$(date +%Y%m%d-%H%M%S)"
out=$("$PHP" komsu-otel/uygula.php "$PUB" "$BAK" 2>&1); rc=$?
if [ "$rc" = 0 ] && [ "$out" = "form dosyalari zaten yeni" ]; then echo "komsu-otel: $out"; else say "$out (kod $rc)"; fi
exit 0
