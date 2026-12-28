/* Ek dil sayfaları (/pl/ …): app.js'ten SONRA yüklenir. app.js ve data.js değişmez; TR/EN/DE/RU sayfaları bu dosyayı yüklemez.
   window.EKDIL = {kod, ulke, para, ucus, hava} + isteğe bağlı {yer, ulkeAd} o dilin metin dosyasında (assets/dil/<kod>.js) tanımlanır. */
(function(){var D=window.EKDIL,W=window;if(!D||!W.T||!T[D.kod]||L!==D.kod)return;
FT[D.kod]=D.ucus;                                   // havalimanına giderken "uçuş saati" etiketi
if(D.yer)D.yer.forEach(function(r){TAKMA0.push(r)}); // Kiril yazılan yer adları: "Сіде" → Side
if(D.ulkeAd)D.ulkeAd.forEach(function(x){ULKE.push(x)});
if(D.hava)TAKMA0.push([HAVA,D.hava]);               // "lotnisko" gibi yazımlar → Antalya Havalimanı
var u=document.getElementById("tkod");if(u&&D.ulke&&CC[D.ulke])u.value=D.ulke;
var c="";try{c=localStorage.getItem("aav.cur")||""}catch(e){}
if(!c&&D.para){CUR=D.para;curSync();hesap();if(!document.getElementById("curo")&&!KUR)kurAl()} // ziyaretçi önceden seçtiyse onun seçimi kalır
/* Sunucu panel dilini tr/en/de/ru, belge dilini "bdil" ile alır (mobil uygulamanın gönderdiği biçimin aynısı) */
var f0=W.fetch;if(f0)W.fetch=function(a,o){try{if(typeof a==="string"&&a.indexOf("/rezervasyon.php")===0&&o&&typeof o.body==="string"){
  var b=JSON.parse(o.body);if(b.lang===D.kod){b.lang="en";b.bdil=D.kod;o=Object.assign({},o,{body:JSON.stringify(b)})}}}catch(e){}
  return f0.call(W,a,o)}})();
