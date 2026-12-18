/* ga4 (sahibin istegi 2026-12-19): Google Analytics 4 olcumu (ADS.ga, data.js). Yukaridaki cerez-v2 bloklarina DOKUNMAZ, onlari sarar.
   "Kabul et" -> analytics_storage granted (_ga cerezleri). "Reddet" / secim yok -> denied: Analytics cerezi yazilmaz, yalnizca cerezsiz sinyal gider.
   Rezervasyon, WhatsApp, Telegram, e-posta ve telefon tiklamalari GA4'e de olay olarak gider (rezervasyon, whatsapp, telegram, eposta, telefon). */
if(ADS.ga){(function(L,G,E){
  adsLoad=function(g0){var y=!adsLd;L(g0);if(y&&adsLd){gtag("consent","update",{analytics_storage:g0?"granted":"denied"});gtag("config",ADS.ga)}};
  adsGrant=function(g){G(g);if(adsLd)gtag("consent","update",{analytics_storage:g?"granted":"denied"})};
  adsEv=function(k,x){E(k,x);var n={book:"rezervasyon",wa:"whatsapp",tg:"telegram",mail:"eposta",tel:"telefon"}[k];
    if(adsLd&&n){var o={send_to:ADS.ga};if(x&&x.value){o.value=x.value;o.currency=x.currency||"TRY"}try{gtag("event",n,o)}catch(e){}}}
})(adsLoad,adsGrant,adsEv)}
