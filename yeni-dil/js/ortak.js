/* Ek dil sayfaları (/pl/ …): app.js'ten SONRA yüklenir. app.js ve data.js değişmez; TR/EN/DE/RU sayfaları bu dosyayı yüklemez.
   window.EKDIL = {kod, ulke, para, ucus, hava} + isteğe bağlı {yer, ulkeAd, havaRe, merkezRe} o dilin metin dosyasında (assets/dil/<kod>.js) tanımlanır. */
(function(){var D=window.EKDIL,W=window;if(!D||!W.T||!T[D.kod]||L!==D.kod)return;
FT[D.kod]=D.ucus;                                   // havalimanına giderken "uçuş saati" etiketi
if(D.yer)D.yer.forEach(function(r){TAKMA0.push(r)}); // Kiril yazılan yer adları: "Сіде" → Side
if(D.ulkeAd)D.ulkeAd.forEach(function(x){ULKE.push(x)});
if(D.hava)TAKMA0.push([HAVA,D.hava]);               // "lotnisko" gibi yazımlar → Antalya Havalimanı
if(D.havaRe&&W.temiz){var t0=W.temiz;W.temiz=function(q){var s=nm(q).replace(/\s+/g," ").trim(); // havalimanı iki kelimeyse (Litvanca "Antalijos oro uostas"): yanında başka yer adı yoksa Antalya Havalimanı
  if(D.havaRe.test(s)&&s.replace(D.havaRe," ").split(/[\s,()]+/).every(function(x){return!x||x==="ayt"||ulkeMi(x)||ANTW.indexOf(nm(takma(x)||x))>=0}))return{t:HAVA,il:"",k:0};
  return t0(q)}}
if(D.merkezRe&&W.temiz){var t1=W.temiz;W.temiz=function(q){var s=nm(q).replace(/\s+/g," ").trim(),m=D.merkezRe.exec(s); // "centro di Antalya", "Antalya centro" → "Antalya centrum" (harita servisi yalnız şehri verir); "Kemer centro" → "Kemer merkez" (bölge tablosu; Kaş'taki Kemer köyü değil)
  return m&&m[1]!==s?m[1]==="antalya"?{t:"antalya centrum",il:"",k:0}:t1(m[1]+" merkez"):t1(q)}}
var u=document.getElementById("tkod");if(u&&D.ulke&&CC[D.ulke])u.value=D.ulke;
var c="";try{c=localStorage.getItem("aav.cur")||""}catch(e){}
if(!c&&D.para){CUR=D.para;curSync();hesap();if(!document.getElementById("curo")&&!KUR)kurAl()} // ziyaretçi önceden seçtiyse onun seçimi kalır
/* Sunucu panel dilini tr/en/de/ru, belge dilini "bdil" ile alır (mobil uygulamanın gönderdiği biçimin aynısı) */
var f0=W.fetch;if(f0)W.fetch=function(a,o){try{if(typeof a==="string"&&a.indexOf("/rezervasyon.php")===0&&o&&typeof o.body==="string"){
  var b=JSON.parse(o.body);if(b.lang===D.kod){b.lang="en";b.bdil=D.kod;o=Object.assign({},o,{body:JSON.stringify(b)})}}}catch(e){}
  return f0.call(W,a,o)}})();
