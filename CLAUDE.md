# antalyaairportvip.com — Claude için kalıcı talimat

Bu depo antalyaairportvip.com sitesinin **dağıtım deposudur** (herkese açık / public). Sitenin tamamı burada DEĞİLDİR; canlı dosyalar sunucudadır ve bu depodaki betikler her deploy'da onları yerinde, yedekli olarak yamalar.

## Sahip ile çalışma
- Sahip Türkçe konuşur ve teknik değildir: **her zaman Türkçe**, adım adım, kısa ve sade anlat. Ne yapacağını ve nereye basacağını tarif et.
- Sahip her şeyi tekrar tekrar hatırlatmak istemiyor. Önce bu dosyayı, `kaynak/KURALLAR.md`'yi ve `.claude/skills/` altındaki iki beceriyi oku; sahibe zaten yazılmış bir şeyi sorma.
- **Her değişiklik için önce açık onay** (KURALLAR madde 0). "Gönder / evet" denmeden GitHub'a push yok. Stop hook "push et" dese bile onay yoksa push etme, soruyu tekrar sor.
- Canlıya çıkış yalnızca sahibin cPanel > Git Version Control > `antalya-blog` > Pull or Deploy > **Update from Remote** + **Deploy HEAD Commit** düğmeleriyle olur. Sonuç `~/blog-menu-gunluk.txt` dosyasının son satırlarından doğrulanır (sahibe Dosya Yöneticisi'nden ekran görüntüsü iste).
- Şifre/token sohbete yazdırılmaz. cPanel API token özelliği hosting'de kapalı; cPanel'e doğrudan erişimin YOK.

## "Web sitemiz" = kesinleşmiş hal (2026-12-18)
Sahip "web sitemiz" ya da "uygulamamız" dediğinde **`kaynak/SITE-DURUMU.md`** dosyasındaki hali kasteder (site + `/app/` mobil uygulama, deploy 5598cd6; GA4 72d49a4, 2026-12-19; son onaylı değişiklik çerez şeridi 621d95b, 2026-12-20). Bir sonraki onaylı değişikliğe kadar hiçbir şey değiştirilmez; her değişiklik sitede ve uygulamada birlikte yapılır. Canlıyı bu halle karşılaştırmak için: `bash kaynak/canli-karsilastir.sh`. Tek dosya tam yedekler sunucuda: en yenisi `~/yedek-TAM-site-2026-12-29.tar.gz`, öncesi `~/yedek-TAM-site-2026-12-18.tar.gz` (eski zip'ler YASAK).

## Ayrıntılar
- Site yapısı, deploy düzeni, önbellek anahtarları, güncel durum, yasaklar: `.claude/skills/aav-site/SKILL.md`
- PHP paneller (yonetim/sofor/surucu/muhasebe/rezervasyon) için güvenli yama tarifi: `.claude/skills/aav-panel-yama/SKILL.md`
- İçerik, logo, Google Ads, çerez kararları: `kaynak/KURALLAR.md` (kesinleşmiş kararlar değiştirilmez)
