# tema/form-js — rezervasyon formu JS dosyalari

Canli `assets/app.js` ve `app/app.js` deploy'da `form-js-calistir.sh` ile bu klasordeki `app.js` ve `app-app.js` ile degisir
(ya ikisi birden ya hicbiri; yalniz canli md5 `md5.txt`'tekiyle ayniysa; bir kez, yedekli). Ayrintilar `uygula.php` basinda.

## Taslak JS degisince (deploy'dan ONCE) tek komut

```
bash tema/form-js/guncelle.sh /tmp/claude-0/s/877692135603/scratchpad/finike/is2 /tmp/claude-0/s/877692135603/scratchpad/finike
```

1. arguman: yeni `app.js` + `app-app.js` (taslak). 2. arguman: canlidan alinmis `app.js` + `app-app.js`.
Komut iki dosyayi buraya kopyalar (`node --check` ile), `md5.txt`'yi yeniden uretir ve yeni sayfa anahtarini yazar
(`assets/app.js?v=` = yeni app.js md5'inin ilk 10 hanesi; baska dosyada elle degistirilecek bir sey YOK). Sonra commit.

Not: Canlida yama bir kez yapildiktan sonra (isaret `~/.form-js-20261222-eklendi`) bu klasoru guncellemek canliyi DEGISTIRMEZ;
yeni bir degisiklik icin yeni bir adim gerekir.
