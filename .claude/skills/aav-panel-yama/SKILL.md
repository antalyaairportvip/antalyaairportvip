---
name: aav-panel-yama
description: antalyaairportvip.com PHP dosyalarında (yonetim.php, sofor.php, surucu.php, muhasebe, rezervasyon.php, aav-*.php) değişiklik gerektiğinde kullan. Canlı dosyayı nasıl alacağın, doğrulamalı yama kuralı yazma, deneme ve deploy adımları.
---

# PHP panel yaması — güvenli tarif

PHP dosyaları bu depoda YOK ve sunucuya doğrudan erişim yok. Değişiklik, deploy sırasında çalışan **doğrulamalı metin değiştirme** ile yapılır.

## 1. Canlı dosyayı al
- Sahibe yaz: "cPanel > Dosya Yöneticisi > public_html > `<dosya>.php` seç > üstteki İndir; buraya gönder." `mail-ayar.php` İSTEME.
- Elindeki kopya canlı mı? Şüphe varsa (eski zip) yeniden iste. Gelen dosyaları scratchpad'de ayrı klasöre koy; public depoya koyma.

## 2. Kural dosyası yaz
Örnek: `panel-pb/` (2026-12-18). Yeni iş için yeni klasör aç (ör. `panel-xyz/`), `panel-pb/degistir.php`'yi kopyala ya da doğrudan kullan.
- `<klasör>/<dosya>.kural.php` → `return array(array('eski' => ..., 'yeni' => ...), ...);` (nowdoc `<<<'A'` kullan).
- Her `eski` canlı dosyada **tam 1 kez** geçmeli; yoksa `degistir.php` çıkış 3 verir ve dosyaya dokunulmaz. Tüm `yeni` metinler zaten varsa çıkış 1 = "zaten yamalı".
- `yeni`, `eski`'yi içerebilir (satır eklemek için). Değişikliği en küçük tut; hesap mantığına değil gösterime dokun.
- Yorumlar Türkçe, kısa; dosyada "neden" belli olsun.

## 3. Dene (zorunlu)
```bash
php <klasör>/degistir.php <klasör>/X.kural.php canli/X.php /tmp/.../X-yeni.php   # 0 beklenir
php -l /tmp/.../X-yeni.php
php <klasör>/degistir.php <klasör>/X.kural.php /tmp/.../X-yeni.php /tmp/x2.php     # 1 beklenir
```
- Bozuk girdi testi (bir `eski`'yi boz) → 3 ve çıktı yok.
- İşlev testi: ilgili fonksiyonları `awk` ile ayıklayıp sahte veriyle çalıştır, önce/sonra çıktısını karşılaştır (TL ve EUR/USD/GBP için ayrı ayrı). Örnek: `rezervasyon.php` için `bolumler()` / `ozetSatirlari()`; `yonetim.php` için `ym_waMetin` içindeki satırlar.

## 4. Çalıştırıcı + deploy
- `panel-pb-calistir.sh` kalıbını kopyala: php ikilisini bulur (`/usr/local/bin/php`, `/opt/cpanel/ea-php*`), önce/sonra `php -l`, geçici dosya `~/.ad-yeni.AD.PID`, yedek `~/yedek-ad-TARİH/AD.php`, izin korunur, dosya başına işaret `~/.ad-AD-eklendi`, günlük `~/blog-menu-gunluk.txt`, her durumda `exit 0`.
- Sahte HOME ile iki kez çalıştır: `HOME=/tmp/sahte bash X-calistir.sh` (ilki "tamam", ikincisi "zaten yapıldı").
- `.cpanel.yml` sonuna yorum + `- /bin/bash X-calistir.sh`; `python3 -c "import yaml; yaml.safe_load(open('.cpanel.yml'))"`.
- Sahibe Türkçe tablo ile önce/sonra göster, **onay al**, sonra commit + push. Sahip Deploy'a basınca günlükte `tamam: X.php yamalandi` satırlarını iste.

## 5. Veri modeli kısa notu (transfer JSON, `aav-veri/transfer/<token>.json`)
`tahsil` + `tahsil_pb` (misafirin ödeyeceği, döviz olabilir), `hakedis` + `hakedis_pb`, `yol_tutar` / `ek_detay[].tutar` / `rez_toplam` / `rez_ek` (sitede TL hesaplanan değerler), `durum` (bekliyor/atandi/gonderildi/alindi/tamam/iptal), `surucu_odeme` (alindi/yok), `hesap_goruldu`, `ayak` / `ayak_toplam`, `ref` (REZ5xxxx), `dil`, `kaynak` (site/manuel), `konum_notu` (döviz kuru notu burada).
