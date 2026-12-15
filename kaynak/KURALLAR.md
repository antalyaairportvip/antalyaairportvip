# antalyaairportvip.com – Blog / içerik üretim kuralları (stil dosyası)

Bu dosya, sitenin sahibi tarafından verilen kalıcı kuralları içerir. Claude her yeni hazırlıkta önce bunu okur.

1. **Mevcut sayfalara dokunulmaz.** Sahibinin düzenlediği hiçbir mevcut sayfa, menü, altbilgi, `sitemap.xml`, CSS veya JS dosyası değiştirilmez. Yalnızca YENİ dosya üretilir. Mevcut dosyalarda gerekli bir değişiklik varsa (menüye link, sitemap satırı vb.) değiştirilmez; sahibine kopyalanacak hazır kod/satır olarak verilir.
2. **Her yeni hazırlık Blog bölümüne eklenir.** Başka bir talimat gelmedikçe Claude'un hazırladığı tüm yazı, rehber, tablo ve bölümler `/blog/` altında yayımlanır.
3. **Görünüm:** Blog sayfaları, sitenin "Popüler Transferler" ve "Hakkımızda" sayfalarıyla aynı şablonu (başlık, menü, stil, altbilgi) kullanır. Yeni stil dosyası eklenmez; sitenin `/assets/style.css` dosyası kullanılır, gereken ek stil sayfanın içine gömülür.
4. **Yapı:** `/blog/` bir ana sayfadır. Kategoriler **açılır pencereler** (accordion, `<details>`) olarak sıralanır; her kategorinin altında yazılar ayrı başlık olarak listelenir. Her yazı kendi sayfasına (`/blog/<yazi-adi>.html`) sahiptir ve kendi kategorisine bağlıdır.
5. **Kategoriler:** Örnek: "Ulaşım", "Nasıl Gidilir". Yeni bölümler istenirse yeni kategori açılır; var olan kategoriler korunur. Boş kategori gösterilmez.
6. **Yeni yazı ekleme:** `yazilar.json` dosyasına bir kayıt eklenir, gövde `govde/` klasörüne konur, `python3 blog_olustur.py` ile `cikti/` klasöründeki tüm blog dosyaları yeniden üretilir.
7. **Dil:** Varsayılan Türkçe. EN/DE/RU sürümleri istenirse aynı yapıda ayrı dil klasörlerinde (`/en/blog/` vb.) hazırlanır.
8. **Yayın:** Sahibin hosting'ine Claude erişemez. Dosyalar `cikti/` klasöründe ve bir zip olarak hazırlanır, yüklemeyi sahibi yapar. Hosting şifresi sohbete yazılmaz.
9. **İçerik dürüstlüğü:** Uydurma veri, sahte yorum, sahte haber yok. Kaynağı belli olmayan rakam yazılmaz; OpenStreetMap verisi kullanılıyorsa ODbL atfı verilir.
