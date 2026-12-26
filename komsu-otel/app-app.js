/* Antalya Airport VIP – mobil rezervasyon uygulaması.
   Fiyat, yer arama ve rezervasyon sitenin kendi servislerinden gelir (aynı alan adı):
   /harita.php (ara, fiyat, ayar, liste) ve /rezervasyon.php. Bu dosyada şifre ya da fiyat tablosu YOKTUR;
   sitede bir fiyat ya da tarife değişince uygulama otomatik aynısını gösterir. */
window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();window.__dp=e});
(function(){"use strict";
var $=function(i){return document.getElementById(i)};
var T=window.AAV_T,LG=window.AAV_LANGS,HM="/harita.php",RZ="/rezervasyon.php";
var POP=[["Lara","Lara|Mevki|Muratpaşa"],["Kundu","Kundu|Köy|Aksu"],["Konyaaltı","Konyaaltı|İlçe merkezi / kasaba|Konyaaltı"],["Şehir İçi","Muratpaşa|İlçe merkezi / kasaba|Muratpaşa"],["Belek","Belek|Semt|Serik"],["Boğazkent","Boğazkent|Köy|Serik"],["Beldibi","Beldibi|Köy|Kemer"],["Göynük","Göynük|Köy|Kemer"],["Kemer","Kemer|İlçe merkezi / kasaba|Kemer"],["Kiriş","Kiriş|Köy|Kemer"],["Çamyuva","Çamyuva|Köy|Kemer"],["Tekirova","Tekirova|Köy|Kemer"],["Çolaklı","Çolaklı|Köy|Manavgat"],["Side","Side|Köy|Manavgat"],["Manavgat","Manavgat|İlçe merkezi / kasaba|Manavgat"],["Sorgun","Sorgun|Semt|Manavgat"],["Titreyen Göl","Titreyengöl Mevkii|Cadde / yol|Manavgat"],["Kızılağaç","Kızılağaç|Köy|Manavgat"],["Kızılot","Kızılot|Köy|Manavgat"],["Okurcalar","Okurcalar|Köy|Alanya"],["Avsallar","Avsallar|Semt|Alanya"],["Türkler","Türkler|Semt|Alanya"],["Konaklı","Konaklı|Semt|Alanya"],["Alanya","Alanya|İlçe merkezi / kasaba|Alanya"],["Mahmutlar","Mahmutlar|Köy|Alanya"]];
var CURS=["TRY","EUR","USD","GBP"],SYM={TRY:"₺",EUR:"€",USD:"$",GBP:"£"};
var SRV={tr:1,en:1,de:1,ru:1};           /* rezervasyon.php'nin belge dili; diğer diller İngilizce belge alır */
var L="en",CUR="TRY",S={nf:null,nt:null},EX={baby:[200,1],beer:[250,0],redbull:[200,0],flower:[1000,0],champ:[2500,0]},X={baby:0,beer:0,redbull:0,flower:0,champ:0,baby2:0},RT=null,RD="",UZ=[],FY={},BRD={},ref="",busy=false,okShown=false;
function esc(s){return String(s).replace(/[&<>"']/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]})}
function t(k){return(T[L]&&T[L][k])||T.en[k]||""}
function loc(){for(var i=0;i<LG.length;i++)if(LG[i].c===L)return LG[i].l;return"en-GB"}
function ls(k,v){try{if(v===undefined)return localStorage.getItem(k);localStorage.setItem(k,v)}catch(e){return null}}

/* ---------- para birimi ----------
   Taban fiyat TL. Kur sitenin sunucusundan gelir (harita.php?islem=kur: TCMB), siteyle aynıdır. EUR/USD/GBP tutarı her transfer için
   5'in üst katına yuvarlanır (35, 40, 45…); toplam yuvarlanmış transferlerin toplamıdır. Sunucu da aynı hesabı yapar. */
function grp(n){return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g,".")}
function fxOn(){return CUR!=="TRY"&&!!RT&&RT[CUR]>0}
function fxr(tl){return Math.ceil(tl/RT[CUR]/5-1e-9)*5}
function pf(x){return SYM[CUR]+grp(x)}
function tlf(n){return grp(n)+" TL"}
function money(tl){return fxOn()?pf(fxr(tl)):tlf(tl)}
function moneyT(l1,l2){return fxOn()?pf(fxr(l1)+fxr(l2||0)):tlf(l1+(l2||0))}
function rateOk(r){return r&&r.EUR>0&&r.USD>0&&r.GBP>0}
function getRates(){return fetch(HM+"?islem=kur").then(function(x){return x.json()}).then(function(j){
    if(j&&j.ok&&rateOk(j.kur)){RT={EUR:+j.kur.EUR,USD:+j.kur.USD,GBP:+j.kur.GBP};RD=j.tarih||"";KS=""}else throw 0})
   .catch(function(){return rateBackup()}).then(function(){curUI();render();board()})}
/* sunucu kur veremezse herkese açık kur servislerinden doğrulanır (TL'de kalınmaz); rezervasyonda kur sunucuya "pk" olarak bildirilir */
var KS="";
function rateBackup(){var K=[["https://open.er-api.com/v6/latest/TRY",function(j){return j&&j.rates}],["https://api.frankfurter.dev/v1/latest?base=TRY&symbols=EUR,USD,GBP",function(j){return j&&j.rates}],
  ["https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/try.json",function(j){var q=j&&j.try;return q&&{EUR:q.eur,USD:q.usd,GBP:q.gbp}}],
  ["https://latest.currency-api.pages.dev/v1/currencies/try.json",function(j){var q=j&&j.try;return q&&{EUR:q.eur,USD:q.usd,GBP:q.gbp}}]];
  function go(i){if(i>=K.length)return Promise.resolve();
    return fetch(K[i][0]).then(function(x){return x.json()}).then(function(j){var q=K[i][1](j);
      if(q&&q.EUR>0.0005&&q.USD>0.0005&&q.GBP>0.0005&&q.EUR<1&&q.USD<1&&q.GBP<1){RT={EUR:1/q.EUR,USD:1/q.USD,GBP:1/q.GBP};KS="istemci"}else return go(i+1)}).catch(function(){return go(i+1)})}
  return go(0)}
function curUI(){var h="";CURS.forEach(function(c){var dis=c!=="TRY"&&!(RT&&RT[c]);
  h+='<label><input type="radio" name="cur" value="'+c+'"'+(c===((RT||CUR==="TRY")?CUR:"TRY")?" checked":"")+(dis?" disabled":"")+'><span>'+c+"<small>"+SYM[c]+"</small></span></label>"});
  $("curopts").innerHTML=h;
}

/* ---------- dil ---------- */
function detect(){var s=ls("aav.lang");if(s&&T[s])return s;var a=navigator.languages&&navigator.languages.length?navigator.languages:[navigator.language||"en"];
  for(var i=0;i<a.length;i++){var c=String(a[i]).toLowerCase().split("-")[0];if(T[c])return c}return"en"}
function setLang(c,save){if(!T[c])c="en";L=c;if(save)ls("aav.lang",c);
  var d=document.documentElement,m=LG.filter(function(x){return x.c===c})[0];d.lang=c;d.dir=m&&m.rtl?"rtl":"ltr";
  [].forEach.call(document.querySelectorAll("[data-t]"),function(e){var v=t(e.getAttribute("data-t"));if(v)e.textContent=v});
  [].forEach.call(document.querySelectorAll("[data-ph]"),function(e){e.placeholder=t(e.getAttribute("data-ph"))});
  $("lgt").textContent="Language";$("lgh").textContent="Language";$("lgc").textContent=c.toUpperCase();
  $("swp").setAttribute("aria-label",t("sw"));
  ["nf","nt"].forEach(function(k){if(S[k]&&S[k].ayt){S[k].lab=t("ayt");$(k).value=t("ayt")}});
  pax();oth();menu();xBuild();timeFill();telKod();curUI();lgList();dyn();render();board();if(insK&&insN)insN.textContent=t(insK);if(okShown)okFill()}
function lgList(){$("lgl").innerHTML=LG.map(function(x){return'<li><button type="button" data-c="'+x.c+'"'+(x.c===L?' aria-current="true"':"")+' lang="'+x.c+'">'+esc(x.n)+(x.c===L?" ✓":"")+"</button></li>"}).join("")}
var SITE="https://antalyaairportvip.com",PG={tr:["/populer-transferler.html","/hakkimizda.html","/iptal-ve-iade-politikasi.html","/iletisim.html","/blog/","/turlar/","/blog/oteller/","/acenta-partner.html","/surucu-partner.html"],en:["/en/popular-transfers.html","/en/about-us.html","/en/cancellation-policy.html","/en/contact.html","/en/blog/","/en/tours/","/en/blog/hotels/","/en/agency-partner.html","/en/driver-partner.html"],de:["/de/beliebte-transfers.html","/de/ueber-uns.html","/de/stornierungsbedingungen.html","/de/kontakt.html","/de/blog/","/de/touren/","/de/blog/hotels/","/de/agentur-partner.html","/de/fahrer-partner.html"],ru:["/ru/populyarnye-transfery.html","/ru/o-nas.html","/ru/otmena-i-vozvrat.html","/ru/kontakty.html","/ru/blog/","/ru/tury/","/ru/blog/oteli/","/ru/agentstvo-partner.html","/ru/voditel-partner.html"]};
function menu(){var p=PG[L]||PG.en;$("mnl").innerHTML=p.map(function(u,i){return'<li><a href="'+SITE+u+'" target="_blank" rel="noopener">'+esc(t("mn"+(i+1)))+"</a></li>"}).join("");[].forEach.call(document.querySelectorAll("#ptn a[data-pg]"),function(a){var u=p[+a.getAttribute("data-pg")];if(u)a.href=SITE+u})}
function lgOpen(){dOpen("lgd","#lgl [aria-current],#lgl button")}
function lgClose(){dClose()}

/* ---------- form yardımcıları ---------- */
function today(){var d=new Date();return d.getFullYear()+"-"+("0"+(d.getMonth()+1)).slice(-2)+"-"+("0"+d.getDate()).slice(-2)}
function pax(){var s=$("kisi"),v=+s.value||1,h="";for(var i=1;i<=20;i++)h+='<option value="'+i+'"'+(i===v?" selected":"")+">"+i+"</option>";s.innerHTML=h;veh()}
function vcode(){var n=+$("kisi").value||1;return n<=6?"vito":n<=11?"sprinter":"midi"}
function veh(){var c=vcode();$("arac").value=t(c==="vito"?"v1":c==="sprinter"?"v2":"v3")}
function airport(){return!!((S.nf&&S.nf.ayt)||(S.nt&&S.nt.ayt))}
function dyn(){var a=airport(),g=$("gd").checked;$("flw").hidden=!a;$("rd").hidden=!g;xUpd();
  $("ls").textContent=t(S.nf&&S.nf.ayt?"t1":"t2");ftSet()}
function wn(raw){var s=String(raw).trim(),d=s.replace(/\D/g,"");if(!d)return"";
  if(s.charAt(0)==="+")return d;if(d.slice(0,2)==="00")return d.slice(2);
  if(d.length===11&&d.charAt(0)==="0"&&d.charAt(1)==="5")return"90"+d.slice(1);
  if(d.length===10&&d.charAt(0)==="5")return"90"+d;return d}
function telOk(n){return/^[1-9]\d{9,14}$/.test(n)}
function xcost(k,n){var e=EX[k==="baby2"?"baby":k]||[0,0];return Math.max(0,n-(+e[1]||0))*(+e[0]||0)}
function ex1(){var a=0;["baby","beer","redbull","flower","champ"].forEach(function(k){a+=xcost(k,X[k])});return a}
function ex2(){return $("gd").checked?xcost("baby2",X.baby2):0}

/* ---------- Antalya dışı yerler (Fethiye, Bodrum, İzmir…): sitenin fiyat listesi (harita.php?islem=uzak) ---------- */
function nm(s){s=String(s||"").replace(/İ/g,"i").replace(/I/g,"ı").toLowerCase().replace(/ı/g,"i");return s.normalize?s.normalize("NFD").replace(/[\u0300-\u036f]/g,""):s}
function uzak(){fetch(HM+"?islem=uzak").then(function(r){return r.json()}).then(function(j){if(j&&j.ok&&j.u&&j.u.length>3){UZ=j.u;FY={};render()}}).catch(function(){})}
function uzAra(q){var n=nm(q).replace(/\s+/g," ").trim(),o=[];if(n.length<2)return o;
  UZ.forEach(function(r){var ad=r[1]||r[0],a=nm(ad);if(a.indexOf(n)!==0&&nm(r[0]).indexOf(n)!==0&&a.indexOf(" "+n)<0)return;
    var lab=r[1]?r[1]+" ("+r[0]+")":r[0];o.push({id:"x:"+nm(lab),lab:lab,ad:lab,alt:"≈ "+r[2]+" km",disi:1,uz:r})});
  return o.slice(0,6)}
function uzq(){if(!S.nf||!S.nt||!!S.nf.disi===!!S.nt.disi)return undefined;var kp=S.nf.disi?S.nf:S.nt,r=kp.uz||(kp.uz=koUz(kp));if(!r)return null;
  var c=vcode();return{km:r[2],dk:"",uz:1,tutar:c==="midi"?null:c==="sprinter"?r[5]:((+$("kisi").value||1)>3?r[4]:r[3])}}

/* il adları ve il dışı kuralı: sitedeki assets/app.js ile aynı */
var ILLER=["adana","adiyaman","afyonkarahisar","afyon","agri","aksaray","amasya","ankara","ardahan","artvin","aydin","balikesir","bartin","batman","bayburt","bilecik","bingol","bitlis","bolu","burdur","bursa","canakkale","cankiri","corum","denizli","diyarbakir","duzce","edirne","elazig","erzincan","erzurum","eskisehir","gaziantep","giresun","gumushane","hakkari","hatay","igdir","isparta","istanbul","izmir","kahramanmaras","karabuk","karaman","kars","kastamonu","kayseri","kilis","kirikkale","kirklareli","kirsehir","kocaeli","konya","kutahya","malatya","manisa","mardin","mersin","mugla","mus","nevsehir","nigde","ordu","osmaniye","rize","sakarya","samsun","sanliurfa","siirt","sinop","sirnak","sivas","tekirdag","tokat","trabzon","tunceli","usak","van","yalova","yozgat","zonguldak","antep","urfa","maras","izmit","adapazari","kapadokya","cappadocia"];
var ILK=["van","mus","ordu","aydin","bolu","tokat","kars","rize","sinop","batman","bartin","siirt","igdir","kilis"];
function ilDisi(v){
  var t=nm(v);if(/antalya|\u0430\u043d\u0442\u0430\u043b/.test(t))return false;t=nm(disTemiz(v));
  var seg=t.split(/[,\/]/).map(function(x){return x.replace(/[^a-z0-9 ]/g," ").replace(/\s+/g," ").trim().replace(/ (merkez|center|centre|zentrum)$/,"")}).filter(Boolean),i;
  for(i=0;i<seg.length;i++)if(ILLER.indexOf(seg[i])>=0)return true;
  var w=(seg[seg.length-1]||"").split(" "),son=w[w.length-1];
  return w.length>1&&ILLER.indexOf(son)>=0&&ILK.indexOf(son)<0}
var MRZ={denizli:["merkezefendi"],konya:["selcuklu","meram","karatay"],aydin:["efeler"],mugla:["mentese"],eskisehir:["odunpazari","tepebasi"],manisa:["sehzadeler","yunusemre"],
  izmir:["balcova","bayrakli","bornova","buca","cigli","gaziemir","guzelbahce","karabaglar","karsiyaka","konak","narlidere"],mersin:["akdeniz","mezitli","toroslar","yenisehir"]};
function uzBul(il,yr){var a=nm(il||""),b=nm(yr||""),i;if(b==="merkez"||(MRZ[a]&&MRZ[a].indexOf(b)>=0))b="";for(i=0;i<UZ.length;i++)if(nm(UZ[i][0])===a&&nm(UZ[i][1])===b)return UZ[i];return null}
function uzMetin(v){var p=disTemiz(v).split(/\s*[,\/]\s*/).filter(Boolean),i,a=null,n=0;
  if(p.length>=2&&(a=uzBul(p[p.length-1],p[0])))return a;if(p.length!==1)return null;
  var q=nm(p[0]).replace(/\s+/g," ").trim();for(i=0;i<UZ.length;i++)if(nm(UZ[i][1])===q||(!UZ[i][1]&&nm(UZ[i][0])===q)){a=UZ[i];n++}
  return n===1?a:null}
/* ---------- yazılan yeri sadeleştirme (2026-12-22, sitedeki assets/app.js ile aynı kurallar) ----------
   Misafir yerin yanına il / ülke / posta kodu / "merkez" / ilçe yazarsa ("Finike Antalya", "Kaş, Antalya, Türkiye", "Antalya/Kaş",
   "Side Manavgat", "Belek Serik Antalya", "Kemer merkez") arama yerin adıyla yapılır: sonuç düz "Finike" yazılmış gibi çıkar.
   Kalan metin bilinen bir bölge / ilçe değilse (otel adı, adres) önce yazılanın tamamı aranır; sonuçlardan birinin adı yazılanı
   içeriyorsa o kullanılır ("DoubleTree by Hilton Antalya-Kemer", "Antalya Havalimanı" eskisi gibi), yoksa sadeleştirilmiş metin denenir. */
var ULKE=["turkiye","turkey","turkei","turquie","turchia","turcja","turkije","\u0442\u0443\u0440\u0446\u0438\u044f"],
  ANTW=["antalya","\u0430\u043d\u0442\u0430\u043b\u044c\u044f","\u0430\u043d\u0442\u0430\u043b\u0438\u044f","\u0430\u043d\u0442\u0430\u043b\u0438\u0438"],
  ANEK=["ili","il","province","provinz","oblast","\u043e\u0431\u043b\u0430\u0441\u0442\u044c"],
  YEK=["merkez","merkezi","center","centre","city","zentrum","stadt","centrum","ilcesi","ilce","district","bezirk","bolgesi","region","\u0446\u0435\u043d\u0442\u0440"],
  KAY={},REC={},ILCE=["Akseki","Aksu","Alanya","Demre","D\u00f6\u015femealt\u0131","Elmal\u0131","Finike","Gazipa\u015fa","G\u00fcndo\u011fmu\u015f","\u0130brad\u0131","Ka\u015f","Kemer","Kepez","Konyaalt\u0131","Korkuteli","Kumluca","Manavgat","Muratpa\u015fa","Serik"],BLG=null;
/* bilinen Antalya yerleri: sitenin 48 bölgesi [ad, harita kaydı, ilçe] (assets/data.js, 2026-12-22) + 19 ilçe; anahtar sade yazım, değer asıl yazım */
function blg(){if(BLG)return BLG;var b={};function ek(x){x=String(x||"").trim();if(x&&!b[nm(x)])b[nm(x)]=x}
  [["Lara","Lara","Muratpaşa"],["Kundu","Kundu","Aksu"],["Konyaaltı","Konyaaltı","Konyaaltı"],["Şehir İçi","Muratpaşa","Muratpaşa"],["Belek","Belek","Serik"],["Boğazkent","Boğazkent","Serik"],["Beldibi","Beldibi","Kemer"],["Göynük","Göynük","Kemer"],["Kemer","Kemer","Kemer"],["Kiriş","Kiriş","Kemer"],["Çamyuva","Çamyuva","Kemer"],["Tekirova","Tekirova","Kemer"],["Çolaklı","Çolaklı","Manavgat"],["Side","Side","Manavgat"],["Manavgat","Manavgat","Manavgat"],["Sorgun","Sorgun","Manavgat"],["Titreyen Göl","Titreyengöl Mevkii","Manavgat"],["Kızılağaç","Kızılağaç","Manavgat"],["Kızılot","Kızılot","Manavgat"],["Okurcalar","Okurcalar","Alanya"],["Avsallar","Avsallar","Alanya"],["Türkler","Türkler","Alanya"],["Konaklı","Konaklı","Alanya"],["Alanya","Alanya","Alanya"],["Mahmutlar","Mahmutlar","Alanya"],["Kemerağzı","Kemerağzı","Aksu"],["Kepez","Kepez","Kepez"],["Aksu","Aksu","Aksu"],["Döşemealtı","Döşemealtı","Döşemealtı"],["Serik","Serik","Serik"],["Çıralı","Çıralı","Kemer"],["Evrenseki","Evrenseki","Manavgat"],["Kumköy","Kumköy","Manavgat"],["Ilıca","Ilıca","Manavgat"],["Cikcilli","Cikcilli","Alanya"],["Oba","Oba","Alanya"],["Tosmur","Tosmur","Alanya"],["Kestel","Kestel","Alanya"],["Olimpos","Olimpos","Kumluca"],["Adrasan","Adrasan","Kumluca"],["Kumluca","Kumluca","Kumluca"],["Finike","Finike","Finike"],["Demre","Demre","Demre"],["Kaş","Kaş","Kaş"],["Kalkan","Kalkan","Kaş"],["Korkuteli","Korkuteli","Korkuteli"],["Elmalı","Elmalı","Elmalı"],["Akseki","Akseki","Akseki"]].forEach(function(r){bkay(r[0],r[1],r[2]);ek(r[0]);ek(r[1])});ILCE.forEach(ek);return BLG=b}
function bkay(ad,yer,ilce){if(yer&&nm(yer)!==nm(ad))KAY[nm(ad)]=yer;if(yer&&ilce)REC[nm(ad)]=REC[nm(yer)]=[nm(yer),nm(ilce)]}
/* bölge adı yazıldıysa (ör. "Beldibi", "Kızılağaç", "Ilıca") o bölgenin harita kaydı (Beldibi / Kemer) listede ilk sıraya alınır */
function bir(a,s){blg();var r=REC[nm(String(s||"").replace(/\s+/g," ").trim())],i;if(!r)return a;
  for(i=0;i<a.length;i++)if(nm(a[i].ad)===r[0]&&nm(a[i].ilce)===r[1])break;
  return i>0&&i<a.length?[a[i]].concat(a.slice(0,i),a.slice(i+1)):a}
/* bölge adı haritada aranınca bulunamazsa kendi harita kaydıyla aranır: "Şehir İçi" → "Muratpaşa" */
function kayit(s){blg();return KAY[nm(String(s||"").replace(/\s+/g," ").trim())]||""}
function ulkeMi(z){return ULKE.indexOf(z)>=0}
/* yaygın Rusça / Latin yazımlar → kendi kayıtlarımız (2026-12-22): "Кемер" → "Kemer", "Аланья, Турция" → "Alanya", "Alania" → "Alanya" */
var TAKMA0=[["Lara","\u041b\u0430\u0440\u0430"],["Kundu","\u041a\u0443\u043d\u0434\u0443"],["Konyaalt\u0131","\u041a\u043e\u043d\u044c\u044f\u0430\u043b\u0442\u044b|\u041a\u043e\u043d\u044a\u044f\u0430\u043b\u0442\u044b"],
  ["Belek","\u0411\u0435\u043b\u0435\u043a"],["Bo\u011fazkent","\u0411\u043e\u0433\u0430\u0437\u043a\u0435\u043d\u0442"],["Beldibi","\u0411\u0435\u043b\u044c\u0434\u0438\u0431\u0438"],["G\u00f6yn\u00fck","\u0413\u0451\u0439\u043d\u044e\u043a|\u0413\u0435\u0439\u043d\u044e\u043a"],
  ["Kemer","\u041a\u0435\u043c\u0435\u0440"],["Kiri\u015f","\u041a\u0438\u0440\u0438\u0448"],["\u00c7amyuva","\u0427\u0430\u043c\u044c\u044e\u0432\u0430"],["Tekirova","\u0422\u0435\u043a\u0438\u0440\u043e\u0432\u0430"],["\u00c7olakl\u0131","\u0427\u043e\u043b\u0430\u043a\u043b\u044b"],
  ["Side","\u0421\u0438\u0434\u0435"],["Manavgat","\u041c\u0430\u043d\u0430\u0432\u0433\u0430\u0442"],["Sorgun","\u0421\u043e\u0440\u0433\u0443\u043d"],["Titreyen G\u00f6l","\u0422\u0438\u0442\u0440\u0435\u0439\u0435\u043d\u0433\u0451\u043b\u044c|\u0422\u0438\u0442\u0440\u0435\u0435\u043d\u0433\u0451\u043b\u044c"],
  ["K\u0131z\u0131la\u011fa\u00e7","\u041a\u044b\u0437\u044b\u043b\u0430\u0433\u0430\u0447"],["K\u0131z\u0131lot","\u041a\u044b\u0437\u044b\u043b\u043e\u0442"],["Okurcalar","\u041e\u043a\u0443\u0440\u0434\u0436\u0430\u043b\u0430\u0440"],["Avsallar","\u0410\u0432\u0441\u0430\u043b\u043b\u0430\u0440"],
  ["T\u00fcrkler","\u0422\u044e\u0440\u043a\u043b\u0435\u0440"],["Konakl\u0131","\u041a\u043e\u043d\u0430\u043a\u043b\u044b"],["Alanya","\u0410\u043b\u0430\u043d\u044c\u044f|\u0410\u043b\u0430\u043d\u0438\u044f|Alania"],["Mahmutlar","\u041c\u0430\u0445\u043c\u0443\u0442\u043b\u0430\u0440"],
  ["Kemera\u011fz\u0131","\u041a\u0435\u043c\u0435\u0440\u0430\u0433\u0437\u044b"],["Kepez","\u041a\u0435\u043f\u0435\u0437"],["Aksu","\u0410\u043a\u0441\u0443"],["D\u00f6\u015femealt\u0131","\u0414\u0451\u0448\u0435\u043c\u0435\u0430\u043b\u0442\u044b"],["Serik","\u0421\u0435\u0440\u0438\u043a"],
  ["\u00c7\u0131ral\u0131","\u0427\u0438\u0440\u0430\u043b\u044b|\u0427\u044b\u0440\u0430\u043b\u044b"],["Evrenseki","\u042d\u0432\u0440\u0435\u043d\u0441\u0435\u043a\u0438"],["Kumk\u00f6y","\u041a\u0443\u043c\u043a\u0451\u0439"],["Cikcilli","\u0414\u0436\u0438\u043a\u0434\u0436\u0438\u043b\u043b\u0438"],
  ["Oba","\u041e\u0431\u0430"],["Tosmur","\u0422\u043e\u0441\u043c\u0443\u0440"],["Kestel","\u041a\u0435\u0441\u0442\u0435\u043b\u044c"],["Olimpos","\u041e\u043b\u0438\u043c\u043f\u043e\u0441|Olympos"],["Adrasan","\u0410\u0434\u0440\u0430\u0441\u0430\u043d"],
  ["Kumluca","\u041a\u0443\u043c\u043b\u0443\u0434\u0436\u0430"],["Finike","\u0424\u0438\u043d\u0438\u043a\u0435"],["Demre","\u0414\u0435\u043c\u0440\u0435"],["Ka\u015f","\u041a\u0430\u0448"],["Kalkan","\u041a\u0430\u043b\u043a\u0430\u043d"],
  ["Korkuteli","\u041a\u043e\u0440\u043a\u0443\u0442\u0435\u043b\u0438"],["Elmal\u0131","\u042d\u043b\u043c\u0430\u043b\u044b"],["Akseki","\u0410\u043a\u0441\u0435\u043a\u0438"],["Gazipa\u015fa","\u0413\u0430\u0437\u0438\u043f\u0430\u0448\u0430"],
  ["G\u00fcndo\u011fmu\u015f","\u0413\u044e\u043d\u0434\u043e\u0433\u043c\u0443\u0448"],["\u0130brad\u0131","\u0418\u0431\u0440\u0430\u0434\u0438"],["Muratpa\u015fa","\u041c\u0443\u0440\u0430\u0442\u043f\u0430\u0448\u0430"],
  ["Antalya","\u0410\u043d\u0442\u0430\u043b\u044c\u044f|\u0410\u043d\u0442\u0430\u043b\u0438\u044f|\u0410\u043d\u0442\u0430\u043b\u0438\u0438|\u0410\u043d\u0442\u0430\u043b\u044c\u0435"]],TAKMA=null,
  HAVW=["airport","flughafen","havalimani","havaalani","\u0430\u044d\u0440\u043e\u043f\u043e\u0440\u0442","\u0430\u044d\u0440\u043e\u043f\u043e\u0440\u0442\u0430","aeroport","aeropuerto","aeroporto","luchthaven","lotnisko"],HAVA="Antalya Havaliman\u0131";
function takma(x){if(!TAKMA){TAKMA={};TAKMA0.forEach(function(r){r[1].split("|").forEach(function(y){TAKMA[nm(y)]=r[0]})})}return TAKMA[x]||""}
/* harf yanlışı: "Bellek" → "Belek", "Mahmutlarr" → "Mahmutlar". Yalnız bölge / ilçe adları, en az 5 harf, tek harf fark (ekleme / silme / değişme)
   ve tek aday varsa; haritada hiçbir sonuç çıkmadığında denenir (otel adlarına uygulanmaz) */
function fark1(a,b){if(a===b)return 0;var m=a.length,n=b.length,i,j,d=[],x;if(Math.abs(m-n)>1)return 2; // yan yana iki harfin yer değişmesi de 1 sayılır ("Kemre": Kemer de Demre de 1 → belirsiz, eşleşmez)
  for(i=0;i<=m;i++){d[i]=[i];for(j=1;j<=n;j++)d[i][j]=i?0:j}
  for(i=1;i<=m;i++)for(j=1;j<=n;j++){x=Math.min(d[i-1][j]+1,d[i][j-1]+1,d[i-1][j-1]+(a[i-1]===b[j-1]?0:1));
    if(i>1&&j>1&&a[i-1]===b[j-2]&&a[i-2]===b[j-1])x=Math.min(x,d[i-2][j-2]+1);d[i][j]=x}
  return Math.min(d[m][n],2)}
function yakin(s){var x=nm(String(s||"")).replace(/[^a-z\u0430-\u044f ]+/g," ").replace(/\s+/g," ").trim(),B=blg(),k,bul=[];
  if(x.replace(/ /g,"").length<5||B[x])return"";
  for(k in B)if(k.replace(/ /g,"").length>=5&&fark1(x,k)===1&&bul.indexOf(B[k])<0)bul.push(B[k]);
  return bul.length===1?bul[0]:""}
/* null: değişiklik yok; {t: aranacak metin, il: ilçe (sıralama için), k: 1 = bilinen yer} */
function temiz(q){
  var s=String(q||"").replace(/\s+/g," ").trim(),a=s.split(/([\s,\/()\-\u2013]+)/),w=[],sp=[],i,deg=0,bas=null,B=blg(),IL=ILCE.map(nm);
  for(i=0;i<a.length;i+=2)if(a[i]){w.push(a[i]);sp.push(a[i+1]||"")}
  var n=w.map(function(x){return nm(x).replace(/\.$/,"")});
  for(i=0;i<n.length;i++){var ta=takma(n[i]);if(ta){w[i]=ta;n[i]=nm(ta);deg=1}}       // "Кемер" → "Kemer"
  var hv=n.filter(function(x){return HAVW.indexOf(x)>=0}).length,ad=n.filter(function(x){return ANTW.indexOf(x)>=0}).length;
  if(hv===1&&ad===1&&n.every(function(x){return HAVW.indexOf(x)>=0||ANTW.indexOf(x)>=0||ulkeMi(x)})&&nm(s)!==nm(HAVA))   // "Анталья аэропорт", "Flughafen Antalya"
    return{t:HAVA,il:"",k:/[\u0400-\u04ff]/.test(s)?1:0};
  function at(k){w.splice(k,1);n.splice(k,1);sp.splice(k,1);deg=1}
  function son(){return n[n.length-1]}
  function var1(x){return!!B[x.join(" ")]}
  for(;;){                                                                       // sondan: ülke, 07xxx posta kodu, "Antalya (ili)"
    if(n.length>1&&(ulkeMi(son())||/^07\d{3}$/.test(son())||ANTW.indexOf(son())>=0)){at(n.length-1);continue}
    if(n.length>2&&ANEK.indexOf(son())>=0&&ANTW.indexOf(n[n.length-2])>=0){at(n.length-1);at(n.length-1);continue}
    break}
  while(n.length>1&&(ulkeMi(n[0])||/^07\d{3}$/.test(n[0])))at(0);
  if(n.length>1&&ANTW.indexOf(n[0])>=0){var c=n.length>2&&ANEK.indexOf(n[1])>=0?2:1;   // baştaki "Antalya": yalnız güvenliyse
    bas={w:w.slice(0,c),sp:sp.slice(0,c),ayr:/[^\s]/.test(sp[c-1])};for(i=0;i<c;i++)at(0)}
  if(n.length>1&&YEK.indexOf(son())>=0&&var1(n.slice(0,-1)))at(n.length-1);       // "Kemer merkez"
  var il="";
  if(n.length>1&&IL.indexOf(son())>=0&&var1(n.slice(0,-1))){il=son();at(n.length-1)}   // "Side Manavgat"
  else if(n.length>1&&IL.indexOf(n[0])>=0&&var1(n.slice(1))){il=n[0];at(0)}        // "Manavgat Side"
  if(!deg)return null;
  var k=B[n.join(" ")];if(k)return{t:k,il:il,k:1};
  if(bas&&!bas.ayr){w=bas.w.concat(w);sp=bas.sp.concat(sp)}                         // "Antalya Havalimanı" olduğu gibi
  var t=w.map(function(x,i){return i<w.length-1?x+sp[i]:x}).join("");
  return nm(t)===nm(s)?null:{t:t,il:"",k:0}}
/* sonuçlardan birinin adı yazılanı (kelime olarak) içeriyor mu */
function sade(x){return" "+nm(x).replace(/[^a-z0-9\u0430-\u044f]+/g," ").trim()+" "}
function icer(a,q){var p=sade(q);return(a||[]).some(function(x){return sade(x.ad).indexOf(p)>=0})}
/* "Ilıca Manavgat": yazılan ilçedeki sonuçlar öne */
function sirala(a,il){if(!il)return a;var x=[],y=[];a.forEach(function(r){(nm(r.ilce)===il?x:y).push(r)});return x.concat(y)}
/* il dışı metin: baştaki / sondaki ülke adı ve posta kodu atılır; boşlukla yazılmış "Fethiye Muğla" / "Muğla Fethiye" → "Fethiye, Muğla"
   (ilk kelime il ise yalnızca devamı o ilin bilinen bir ilçesi / yeriyse: "Konya Caddesi No:5 Muratpaşa" değişmez) */
/* il → bilinen ilçeler (sitedeki assets/iller.js, 2026-12-22) */
var ILV0=[["Afyonkarahisar",["Sandıklı","Dinar"]],["Ankara",["Çankaya","Keçiören","Yenimahalle","Altındağ"]],["Aydın",["Efeler","Kuşadası","Didim","Söke","Nazilli"]],["Burdur",["Bucak","Gölhisar"]],["Denizli",["Merkezefendi","Pamukkale","Çivril","Tavas"]],["Eskişehir",["Odunpazarı","Tepebaşı"]],["Isparta",["Eğirdir","Yalvaç","Şarkikaraağaç"]],["Mersin",["Akdeniz","Mezitli","Toroslar","Yenişehir","Silifke","Tarsus","Erdemli","Anamur"]],["İstanbul",["Kadıköy","Beşiktaş","Fatih","Beyoğlu","Şişli","Üsküdar","Bakırköy","Sarıyer"]],["İzmir",["Konak","Karşıyaka","Bornova","Buca","Bayraklı","Çiğli","Gaziemir","Karabağlar","Balçova","Narlıdere","Güzelbahçe","Selçuk","Çeşme","Urla"]],["Konya",["Selçuklu","Meram","Karatay","Beyşehir","Akşehir"]],["Kütahya",["Tavşanlı","Simav"]],["Manisa",["Şehzadeler","Yunusemre","Akhisar","Turgutlu"]],["Muğla",["Menteşe","Bodrum","Fethiye","Marmaris","Milas","Dalaman","Datça","Köyceğiz","Ortaca","Ula","Seydikemer"]],["Nevşehir",["Ürgüp","Avanos"]]];
function yerVar(il,y){var a=nm(il),b=nm(y).trim(),i;if(!b)return false;if(MRZ[a]&&MRZ[a].indexOf(b)>=0)return true;
  for(i=0;i<UZ.length;i++)if(nm(UZ[i][0])===a&&nm(UZ[i][1])===b)return true;
  for(i=0;i<ILV0.length;i++)if(nm(ILV0[i][0])===a&&ILV0[i][1].some(function(x){return nm(x)===b}))return true;
  return false}
function disTemiz(v){
  var p=String(v||"").split(/\s*[,\/]\s*/).map(function(x){var w=x.trim().split(/\s+/);
    function u(y){var z=nm(y).replace(/\.$/,"");return ulkeMi(z)||/^\d{5}$/.test(z)}
    while(w.length&&u(w[w.length-1]))w.pop();while(w.length&&u(w[0]))w.shift();return w.join(" ")}).filter(Boolean);
  if(p.length===1){var w=p[0].split(" "),a=nm(w[w.length-1]),b=nm(w[0]),r1=w.slice(0,-1).join(" "),r2=w.slice(1).join(" ");
    if(w.length>1&&ILLER.indexOf(a)>=0&&(ILK.indexOf(a)<0||yerVar(a,r1)))p=[r1,w[w.length-1]];
    else if(w.length>1&&ILLER.indexOf(b)>=0&&yerVar(b,r2))p=[r2,w[0]]}
  return p.join(", ")}
/* kendi sonuçlarımızda yazılan (ya da ülke adı atılmış hali) birebir var mı */
function adVar(own,q){var a=nm(q),b=nm(disTemiz(q));return own.some(function(x){var c=nm(x.ad);return c===a||c===b})}
/* "İstanbul Beylikdüzü": ilk kelime il adı, devamı sokak / numara / Antalya yeri değil (yalnızca kendi verimizde sonuç yoksa kullanılır) */
var SOKK=/^(cad|cadde|caddesi|cd|sok|sokak|sokagi|sk|bulvar|bulvari|blv|bulv|mah|mahalle|mahallesi|mh|no|yolu|yol|kebap|kebab|kebapcisi|otel|hotel|palas|apart|pansiyon|restoran|restaurant|lokanta|lokantasi|cafe|kafe|pide|pidecisi|firin|market|sitesi|site|evleri|carsisi|pasaji|apt|han|hani|plaza|avm)$/;
function ilBas(v){var t=nm(disTemiz(v)).replace(/[^a-z0-9 ]/g," ").replace(/\s+/g," ").trim(),w=t.split(" "),B=blg();
  if(/antalya|\u0430\u043d\u0442\u0430\u043b/.test(nm(v))||/\d/.test(t)||w.length<2||w.length>4||ILLER.indexOf(w[0])<0||ILK.indexOf(w[0])>=0)return false;
  return!w.some(function(x,i){return i&&(SOKK.test(x)||!!B[x])})}
/* elle yazılan, listede olmayan yer (il dışı ya da hiçbir yerde bulunamayan): fiyat yerine "Fiyat sorunuz" */
function serbest(q){q=String(q).replace(/\s+/g," ").trim();return{id:"x:"+nm(q),lab:q,ad:q,alt:t("qt"),disi:1,uz:null}}
function uzSat(r){var lab=r[1]?r[1]+" ("+r[0]+")":r[0];return{id:"x:"+nm(lab),lab:lab,ad:lab,alt:"≈ "+r[2]+" km",disi:1,uz:r}}
/* sitedeki gibi sadeleştirilmiş arama: "Finike Antalya" → "Finike" */
function araS(q){var c=temiz(q);
  /* yalnız başarılı yanıt ({ok:1, s:[...]}) sonuç sayılır; hata / limit yanıtı hata olarak döner ("Fiyat sorunuz" satırı çıkmaz) */
  function al(x){return fetch(HM+"?islem=ara&q="+encodeURIComponent(x)).then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){if(!j||!j.ok||!Array.isArray(j.s))throw 0;return j.s})}
  function bol(x){var y=kayit(x);return y?al(y):Promise.resolve([])}
  function son(p){return p.then(function(a){var f=a.length?"":yakin(c?c.t:q);return f?al(f).then(function(b){return b.length?bir(b,f):b}):a})} /* harf yanlışı: "Bellek" → "Belek" */
  if(!c)return son(al(q).then(function(a){return a.length?bir(a,q):bol(q)}));
  if(c.k)return son(al(c.t).then(function(a){return a.length?(c.il?sirala(a,c.il):bir(a,c.t)):bol(c.t).then(function(b){return b.length?sirala(b,c.il):al(q)})}));
  return son(al(q).then(function(a){return icer(a,q)?a:al(c.t).then(function(b){return b.length?b:yakin(c.t)?[]:a})}))}
/* ---------- yer arama (sitenin harita servisi) ---------- */
function ayt(){return{id:"ayt",lab:t("ayt"),alt:"AYT",ayt:1}}
function cevir(a,q){var o=[],v1=false,gor={};
  (a||[]).forEach(function(x){
    if(x.tur==="Havalimanı"&&/antalya/i.test(x.ad)){if(!v1){v1=true;o.unshift(ayt())}return}
    var e=[];if(x.mahalle&&x.mahalle!==x.ad)e.push(x.mahalle);if(x.ilce&&x.ilce!==x.ad&&x.ilce!==x.mahalle)e.push(x.ilce);
    var alt=(e.length?e.join(", ")+" / ":"")+"Antalya",k=x.ad+"|"+alt;if(gor[k])return;gor[k]=1;
    o.push({id:String(x.id),lab:x.ad+(e.length?" ("+e.join(", ")+")":""),ad:x.ad,alt:alt})});
  if(!v1&&/^(ayt|hava|airp|flug|аэро|аеро|lotn|luch|aérop|letiš)/i.test(q))o.unshift(ayt());
  return o}
/* ---------- Fethiye, Ölüdeniz, Göcek, Faralya konaklama yerleri (2026-12-25) ----------
   Liste: /assets/komsu-otel.js (arama kutusuna ilk dokunuşta yüklenir; haftada bir tazelenir). Bu oteller Antalya ili DIŞIDIR:
   fiyat, sabit fiyat listesindeki (uzak-fiyatlar.json) bölge satırından gelir. Faralya / Kabak listede olmadığı için "Fiyat sorunuz". */
var KO=null,KOY=0,KOCB=[],KOB=["Fethiye","\u00d6l\u00fcdeniz","G\u00f6cek",""],KOG=/^(otel|oteli|oteller|otelleri|hotel|hotels|resort|the|ve|and|de|da|mugla|turkiye|turkey|turkei|turtsiya)$/;
function koS(x){return nm(x).replace(/[^a-z0-9]+/g," ").trim()}
function koYukle(cb){if(KO){if(cb)cb();return}if(cb)KOCB.push(cb);if(KOY)return;KOY=1;
  var sc=document.createElement("script");sc.src="/assets/komsu-otel.js?h="+Math.floor(Date.now()/6048e5);sc.async=true;
  function bit(){var c=KOCB;KOCB=[];c.forEach(function(f){f()})}
  sc.onload=function(){KO=(window.TR_KO||[]).map(function(x){var b=x[1],y=b===2?"G\u00f6cek":(x[2]?x[2]+", ":"")+(b===1?"\u00d6l\u00fcdeniz":"Fethiye");
    return{ad:x[0],yer:y+" / Mu\u011fla",b:b,ll:x[3]+","+x[4],n:koS(x[0]),o:x[5]?0:1,w:koS(x[0]+" "+(x[5]||"")).split(" "),p:koS(b===3?y.replace("Fethiye",""):y).split(" ")}});bit()};
  sc.onerror=function(){KOY=0;bit()};document.head.appendChild(sc)}
function koSatir(o){var lab=o.ad+" ("+o.yer+")",u=KOB[o.b]?uzBul("Mu\u011fla",KOB[o.b]):null;
  return{id:"x:ko:"+nm(lab),ad:o.ad,lab:lab,alt:o.yer,disi:1,ll:o.ll,g:o.ad+", "+o.yer.replace(" / ",", "),uz:u}}
/* seçilen otelin bölge fiyatı (fiyat listesi otelden sonra yüklendiyse) */
function koUz(p){if(!p||!KO||String(p.id).indexOf("x:ko:")!==0)return null;for(var i=0;i<KO.length;i++)if("x:ko:"+nm(KO[i].ad+" ("+KO[i].yer+")")===p.id)return KOB[KO[i].b]?uzBul("Mu\u011fla",KOB[KO[i].b]):null;return null}
/* ad: yazılan kelimelerden en az biri otelin adında (hepsi ad + yer içinde). Yalnız bölge adı yazıldıysa ("Ölüdeniz otel"):
   yer = o bölgenin otelleri, b = bölge (0 Fethiye 1 Ölüdeniz 2 Göcek 3 Faralya / Kabak), ad boş kalır */
function koAra(q){var r={ad:[],yer:[],b:-1,w:[]},t=koS(q);if(!KO||t.replace(/ /g,"").length<3||/antalya/.test(t))return r;
  var w=t.split(" ").filter(function(x){return x&&!KOG.test(x)}),s=w.join(" ");if(!w.length)return r;r.w=w;
  function var_(d,x){return d.some(function(y){return y.indexOf(x)===0})}
  var y=w.filter(function(x){return x!=="fethiye"}),z=y.length?KO.filter(function(o){return y.every(function(x){return o.p.indexOf(x)>=0})}):KO.filter(function(o){return o.b===0});
  if(z.length)r.b=z[0].b;
  (z.length?z:KO).forEach(function(o){if(z.length){r.yer.push([o.o,o.n.length,o]);return}
    var a=0;for(var i=0;i<w.length;i++){if(var_(o.w,w[i]))a++;else if(!var_(o.p,w[i])&&w[i]!=="fethiye")return}
    if(a)r.ad.push([o.n===t?0:o.n.indexOf(t)===0||o.n.indexOf(s)===0?1:a===w.length?2:3,o.n.length,o])});
  function sr(d){return d.sort(function(x,y){return x[0]-y[0]||x[1]-y[1]}).map(function(x){return x[2]})}
  r.ad=sr(r.ad).slice(0,6);r.yer=sr(r.yer).slice(0,8);return r}
/* bölge adı yazıldı ve kendi (Antalya) sonuçlarımızda o kelime tam olarak yok: bölge satırı öne geçer */
function koYer(own,K){return K.b>=0&&!own.some(function(x){var d=koS(x.lab).split(" ");return K.w.every(function(y){return d.indexOf(y)>=0})})}
/* kendi (Antalya) sonuçlarımız yazılanı içermiyorsa (ör. harf yanlışı araması) Fethiye tarafındaki otel öne geçer; içeriyorsa sıra eskisi gibi */
function koOn(own,K,q){if(!K.ad.length)return false;var w=koS(q).split(" ").filter(function(x){return x&&!KOG.test(x)});
  return!own.some(function(x){if(x.ayt)return false;var d=koS(x.lab).split(" ");return w.every(function(y){return d.some(function(z){return z.indexOf(y)===0})})})}
/* liste gelmeden yazılırsa en çok 1,5 sn beklenir; gelmezse arama eskisi gibi sürer */
function koHaz(){return KO?Promise.resolve():new Promise(function(f){koYukle(f);setTimeout(f,1500)})}
function search(q){return koHaz().then(function(){return ara0(q)})}
function ara0(q){var u=uzAra(q),nq=nm(q).trim(),ex=u.filter(function(x){return nm(x.uz[1]||x.uz[0])===nq});
  var d=ilDisi(q),r=d?uzMetin(q):null; /* "Fethiye Muğla", "Muğla Fethiye", "Burdur Türkiye" → tablo satırı; tabloda olmayan il dışı ("Kadıköy İstanbul") → "Fiyat sorunuz" */
  if(r){var h=uzSat(r);ex=[h].concat(ex.filter(function(x){return x.id!==h.id}))}
  var K=koAra(q),ka=K.ad.map(koSatir),ky=K.yer.map(koSatir),kb=ex.length?-1:K.b;
  if(d&&!ex.length&&!ka.length&&!ky.length)ex=[serbest(q)];
  function ayri(x){return!ex.some(function(y){return y.id===x.id})}
  u=ex.concat(u.filter(ayri));return araS(q).then(function(a){var own=cevir(a,q),x1=ex.length,kf=x1||koOn(own,K,q),kz=kb>=0&&koYer(own,K);if(kz){kz=KOB[kb]?uzBul("Mu\u011fla",KOB[kb]):null;ex=[kz?uzSat(kz):serbest(q)];x1=1}
    var o=ex.concat(kf?ka:[],x1?ky.slice(0,5):[],own,kf?[]:ka,u.filter(ayri),x1?[]:ky);
    if(!o.length&&String(q).replace(/\s+/g,"").length>=3)o=[serbest(q)]; /* hiçbir yerde yok: "Fiyat sorunuz" */
    return o}).catch(function(){if(u.length)return u;throw 0})}
function ac(k){var inp=$(k),ul=$(k+"l"),res=[],act=-1,seq=0,tm=0,prev=null,down=false,moved=false,sy=0;
  function hide(){ul.hidden=true;inp.setAttribute("aria-expanded","false");inp.removeAttribute("aria-activedescendant");act=-1}
  function show(){if(!res.length){hide();return}
    ul.innerHTML=res.map(function(h,i){return'<li role="option" id="'+k+"o"+i+'" data-i="'+i+'" aria-selected="false"'+(h.ayt?' class="ayt"':"")+"><span>"+esc(h.ayt?h.lab:h.ad)+"</span>"+(h.alt?"<small>"+esc(h.alt)+"</small>":"")+"</li>"}).join("");
    ul.hidden=false;inp.setAttribute("aria-expanded","true");act=-1}
  function mark(){[].forEach.call(ul.children,function(li,i){li.setAttribute("aria-selected",i===act)});if(act>=0){inp.setAttribute("aria-activedescendant",k+"o"+act);ul.children[act].scrollIntoView({block:"nearest"})}}
  function pick(h){hide();prev=null;S[k]={id:h.id,lab:h.lab,ayt:h.ayt?1:0,disi:h.disi?1:0,uz:h.uz||null};inp.value=h.lab;mark(k,false);$("onote").hidden=true;dyn();render();if(document.activeElement===inp)inp.blur()}
  inp.addEventListener("input",function(){prev=null;mark(k,false);S[k]=null;dyn();render();clearTimeout(tm);var q=inp.value.trim();
    if(q.length<2){res=q?[]:[ayt()];show();return}
    var my=++seq;tm=setTimeout(function(){search(q).then(function(a){if(my!==seq)return;res=a;show();$("onote").hidden=!!a.length;if(!a.length){$("onote").textContent=t("nof");$("onote").hidden=false}}).catch(function(){})},220)});
  inp.addEventListener("focus",function(){koYukle();
    /* seçili yer varsa tek dokunuşta alan boşalır (silmek gerekmez); yazmadan çıkılırsa eski değer geri gelir */
    if(S[k]&&inp.value){prev=inp.value;inp.value=""}
    if(!inp.value.trim()){res=[ayt()];show()}
    setTimeout(function(){try{inp.scrollIntoView({block:"start",behavior:"smooth"})}catch(e){}},250)});
  inp.addEventListener("blur",function(){setTimeout(function(){if(down||document.activeElement===inp)return;hide();if(prev!==null&&!inp.value.trim()&&S[k]){inp.value=prev}prev=null},200)});
  inp.addEventListener("keydown",function(e){
    if(e.key==="ArrowDown"&&res.length){e.preventDefault();if(ul.hidden)show();act=Math.min(res.length-1,act+1);mark()}
    else if(e.key==="ArrowUp"&&res.length){e.preventDefault();act=Math.max(0,act-1);mark()}
    else if(e.key==="Enter"&&!ul.hidden&&res.length){e.preventDefault();pick(res[act>=0?act:0])}
    else if(e.key==="Escape")hide()});
  /* liste yukarı-aşağı kaydırılabilir: dokunma kaydırma sayılırsa seçim yapılmaz, yalnızca kısa dokunuş seçer */
  ul.addEventListener("pointerdown",function(e){down=true;moved=false;sy=e.clientY;if(e.pointerType==="mouse")e.preventDefault()});
  ul.addEventListener("pointermove",function(e){if(down&&Math.abs(e.clientY-sy)>8)moved=true});
  ul.addEventListener("pointercancel",function(){down=false});
  ul.addEventListener("pointerup",function(e){var was=down&&!moved;down=false;if(!was)return;var li=e.target.closest("li");if(li)pick(res[+li.getAttribute("data-i")])})}
function resolve(k){if(S[k])return Promise.resolve(true);var q=$(k).value.trim();if(q.length<2)return Promise.resolve(false);
  return search(q).then(function(a){if(a.length&&$(k).value.trim()===q){S[k]={id:a[0].id,lab:a[0].lab,ayt:a[0].ayt?1:0,disi:a[0].disi?1:0,uz:a[0].uz||null};$(k).value=a[0].lab;dyn();return true}return false}).catch(function(){return false})}
function setPoint(k,h){S[k]={id:h.id,lab:h.lab,ayt:h.ayt?1:0,disi:h.disi?1:0,uz:h.uz||null};$(k).value=h.lab;dyn();render()}
function swap(){var a=S.nf,b=S.nt,va=$("nf").value,vb=$("nt").value;S.nf=b;S.nt=a;$("nf").value=vb;$("nt").value=va;dyn();render()}

/* ---------- fiyat (sitenin fiyat servisi) ---------- */
function fkey(){return S.nf.id+"|"+S.nt.id+"|"+vcode()+"|"+(+$("kisi").value||1)}
function fetchPrice(){if(uzq()!==undefined)return Promise.resolve();var k=fkey();if(FY[k])return FY[k].p||Promise.resolve();
  var u=HM+"?islem=fiyat&a="+encodeURIComponent(S.nf.id)+"&b="+encodeURIComponent(S.nt.id)+"&arac="+vcode()+"&kisi="+(+$("kisi").value||1);
  var e=FY[k]={};e.p=fetch(u).then(function(r){return r.json()}).then(function(j){if(j&&j.ok&&j.km!==undefined)e.d=j;else e.err=1}).catch(function(){e.err=1;e.tmp=1;setTimeout(function(){if(FY[k]===e)delete FY[k]},3000)}).then(function(){render()});
  return e.p}
function quote(){if(!S.nf||!S.nt||S.nf.id===S.nt.id)return null;var u=uzq();if(u!==undefined)return u;var e=FY[fkey()];return e&&e.d?e.d:null}
function render(){var f=$("fiyat"),lg=$("legs"),kr=$("kur"),rk=$("route");lg.hidden=true;kr.hidden=true;rk.hidden=true;$("yon").textContent="";
  if(!S.nf||!S.nt){f.textContent="—";return}
  if(S.nf.id===S.nt.id){f.textContent="—";return}
  var u=uzq(),e;if(u!==undefined){if(!u){f.textContent=t("qt");return}e={d:u}}else{if(S.nf.disi&&S.nt.disi){f.textContent=t("qt");return}e=FY[fkey()]}
  if(!e){f.textContent="…";fetchPrice();return}
  if(e.err){f.textContent="—";return}
  if(!e.d){f.textContent="…";return}
  var d=e.d,g=$("gd").checked;
  $("yon").textContent=S.nf.lab+" → "+S.nt.lab;
  rk.hidden=false;$("rkm").textContent="≈ "+String(d.km).replace(".",",")+" km"+(d.dk?" · ≈ "+d.dk+" min":"");
  if(d.tutar===null||d.tutar===undefined){f.textContent=t("qt");return}
  var l1=d.tutar+ex1(),l2=g?d.tutar+ex2():0,tot=l1+l2;
  f.textContent=moneyT(l1,l2);
  var h='<div><span>'+esc(t("s1"))+"</span><b>"+esc(money(l1))+"</b></div>";
  if(g)h+="<div><span>"+esc(t("s2"))+"</span><b>"+esc(money(l2))+"</b></div>";
  lg.innerHTML=h;lg.hidden=!g;
  if(CUR!=="TRY"&&RT&&RT[CUR]){kr.textContent=t("kur").replace("{c}",CUR).replace("{r}",(Math.round(RT[CUR]*100)/100).toString().replace(".",","))+" · = "+tlf(tot);kr.hidden=false}}
function bad(){var e=$("err");e.textContent="";return e}

/* ---------- saat seçimi (saat + dakika listeleri; değer gizli alanda SS:DD) ---------- */
function timeFill(){["saat","rsaat","ftime"].forEach(function(id){var h=$(id+"_s"),d=$(id+"_d");if(!h||h.dataset.f)return;h.dataset.f=1;
  var a='<option value="">--</option>',b=a,i;for(i=0;i<24;i++)a+='<option value="'+("0"+i).slice(-2)+'">'+("0"+i).slice(-2)+"</option>";
  for(i=0;i<60;i+=5)b+='<option value="'+("0"+i).slice(-2)+'">'+("0"+i).slice(-2)+"</option>";h.innerHTML=a;d.innerHTML=b;
  function y(){if(h.value&&!d.value)d.value="00";$(id).value=h.value&&d.value?h.value+":"+d.value:"";mark(id,false)}
  h.addEventListener("change",y);d.addEventListener("change",y)});
  [].forEach.call(document.querySelectorAll("[data-ta]"),function(e){e.setAttribute("aria-label",t(e.getAttribute("data-ta")))})}
/* form-saat: havalimanına giderken saat hücresi ikiye bölünür: solda Alınış saati (#saat), sağda Uçuş saati (#ftime); ikisi de isteğe bağlı (sitedeki formla aynı) */
var FT2={tr:"U\u00e7u\u015f saati",en:"Flight time",de:"Abflugzeit",ru:"\u0412\u0440\u0435\u043c\u044f \u0432\u044b\u043b\u0435\u0442\u0430",pl:"Godzina wylotu",nl:"Vertrektijd vlucht",uk:"\u0427\u0430\u0441 \u0432\u0438\u043b\u044c\u043e\u0442\u0443",ar:"\u0648\u0642\u062a \u0627\u0644\u0631\u062d\u0644\u0629",fr:"Heure du vol",cs:"\u010cas odletu"};
function ftOn(){return!!(S.nt&&S.nt.ayt)&&!(S.nf&&S.nf.ayt)}
function ftKur(){var w=$("saat_w");if(!w||$("ftime_w"))return;var c=w.parentNode,fl=document.createElement("label"),fw=w.cloneNode(true),s=fw.querySelectorAll("select"),hi=fw.querySelector("input");
  if(s.length!==2||!hi)return;fl.id="lft";fl.htmlFor="ftime_s";fw.id="ftime_w";fw.classList.remove("bad");fw.removeAttribute("aria-invalid");s[0].id="ftime_s";s[1].id="ftime_d";s[0].removeAttribute("data-ta");s[1].removeAttribute("data-ta");s[0].value="";s[1].value="";hi.id="ftime";hi.value="";
  fl.style.display="none";fw.style.display="none";c.appendChild(fl);c.appendChild(fw)}
/* stil yalnız JS ile (CSP: satır içi <style> yok); kapalıyken tüm değerler boş = hücre eskisi gibi */
function ftSt(e,o,on){for(var k in o)e.style[k]=on?o[k]:""}
function ftGor(on){var w=$("saat_w"),f=$("ftime_w");if(!w||!f)return;
  ftSt(w.parentNode,{display:"grid",gridTemplateColumns:"minmax(0,1fr) minmax(0,1fr)",gridTemplateRows:"auto auto",gridAutoFlow:"column",columnGap:"10px",alignItems:"end"},on);
  $("lft").style.display=on?"block":"none";f.style.display=on?"flex":"none";ftSt($("ls"),{minWidth:"0",overflowWrap:"break-word"},on);ftSt($("lft"),{minWidth:"0",overflowWrap:"break-word"},on);
  [w,f].forEach(function(x){ftSt(x,{gap:"3px"},on);[].forEach.call(x.querySelectorAll("select"),function(e){ftSt(e,{paddingLeft:"0",paddingRight:"0",webkitAppearance:"none",appearance:"none",backgroundImage:"none",minHeight:"44px",fontSize:"16px"},on)})})}
function ftSet(){var w=$("saat_w"),on=ftOn();if(!w||!$("ftime_w"))return;ftGor(on);$("ls").classList.toggle("rq",!on);$("lft").textContent=FT2[L]||FT2.en;["s","d"].forEach(function(k){var e=$("ftime_"+k),o=$("saat_"+k);if(e&&o)e.setAttribute("aria-label",$("lft").textContent+" \u2013 "+(o.getAttribute("aria-label")||""))})}
function timeSet(id,v){var m=/^(\d\d):(\d\d)$/.exec(v||"");$(id+"_s").value=m?m[1]:"";$(id+"_d").value=m?m[2]:"";$(id).value=m?v:""}

/* ---------- telefon: ülke kodu seçimi ---------- */
var CC={TR:90,DE:49,RU:7,GB:44,NL:31,PL:48,UA:380,KZ:7,BY:375,CZ:420,SK:421,AT:43,CH:41,FR:33,BE:32,SE:46,NO:47,DK:45,FI:358,IT:39,ES:34,RO:40,BG:359,HU:36,AZ:994,GE:995,US:1,CA:1,IL:972,SA:966,AE:971,IE:353,PT:351,GR:30,HR:385,RS:381,SI:386,BA:387,LT:370,LV:371,EE:372,MD:373,AM:374,UZ:998,KG:996,KW:965,QA:974,EG:20,IR:98,IQ:964,LB:961,JO:962,CN:86,IN:91,AU:61,NZ:64,BR:55,LU:352,IS:354,MT:356,CY:357};
var LCC={tr:"TR",en:"GB",de:"DE",ru:"RU",pl:"PL",nl:"NL",uk:"UA",ar:"SA",fr:"FR",cs:"CZ"};
function flag(c){try{return String.fromCodePoint(127397+c.charCodeAt(0),127397+c.charCodeAt(1))}catch(e){return""}}
function telKod(){var s=$("tkod");if(!s)return;var cur=s.value||ls("aav.cc");
  if(!cur){var r=((navigator.language||"").split("-")[1]||"").toUpperCase();cur=CC[r]?r:(LCC[L]||"TR")}
  var a=Object.keys(CC);a.sort(function(x,y){return x==="TR"?-1:y==="TR"?1:x.localeCompare(y)});
  var dn=null;try{dn=new Intl.DisplayNames([L],{type:"region"})}catch(e){}
  s.innerHTML=a.map(function(k){var n=k;try{if(dn)n=dn.of(k)||k}catch(e){}return'<option value="'+k+'" aria-label="'+esc(n)+'">'+flag(k)+" +"+CC[k]+" "+k+"</option>"}).join("");
  s.value=CC[cur]?cur:"TR";s.setAttribute("aria-label",t("tk"))}
function telNo(){var raw=$("tel").value.trim(),d=raw.replace(/\D/g,""),c=String(CC[$("tkod").value]||"");if(!d)return"";
  if(raw.charAt(0)==="+")return d;if(d.slice(0,2)==="00")return d.slice(2);
  d=d.replace(/^0+/,"");return c+d}

/* ---------- eksik / hatalı alanı kırmızı göster ---------- */
var MK={saat:"saat_w",rsaat:"rsaat_w",tel:"tel"};
function mkEl(id){return $(MK[id]||id)}
function mark(id,bad){var e=mkEl(id);if(!e)return;var p=id==="tel"?e.parentNode:e;
  p.classList.toggle("bad",!!bad);if(id==="tel")e.classList.toggle("bad",!!bad);
  var t0=(id==="saat"||id==="rsaat")?e.querySelector("select"):e;if(id==="saat"||id==="rsaat"){[].forEach.call(e.querySelectorAll("select"),function(x){if(bad)x.setAttribute("aria-invalid","true");else x.removeAttribute("aria-invalid")})}else if(bad)e.setAttribute("aria-invalid","true");else e.removeAttribute("aria-invalid")}
var FLD=["nf","nt","ad","tel","eposta","ucus","tarih","saat","rtar","rsaat"];
function unmarkAll(){FLD.forEach(function(i){mark(i,false)});$("err").textContent=""}

/* ---------- ek yolcu adları (isteğe bağlı) ---------- */
function oth(){var n=+$("kisi").value||1,l=$("othl"),max=Math.min(n-1,19);$("oth").hidden=n<2;
  while(l.children.length>max)l.removeChild(l.lastChild);
  if(n<2)l.innerHTML="";
  [].forEach.call(l.children,function(i,k){i.placeholder=t("on2").replace("{n}",k+2);i.setAttribute("aria-label",i.placeholder)});
  $("othb").hidden=l.children.length>=max}
function othAdd(){var l=$("othl"),n=(+$("kisi").value||1)-1;if(l.children.length>=n)return;
  var i=document.createElement("input");i.type="text";i.maxLength=80;i.autocomplete="off";l.appendChild(i);oth();i.focus()}
function others(){var a=[];[].forEach.call($("othl").children,function(i){var v=i.value.trim();if(v.length>=2)a.push(v.slice(0,80))});return a}

/* ---------- ekstralar penceresi ---------- */
var XK=[["baby","xbb"],["beer","xbr"],["redbull","xrb"],["flower","xfl"],["champ","xsh"],["baby2","xb2"]];
function xBuild(){$("xl").innerHTML=XK.map(function(k){return'<li data-k="'+k[0]+'"><label class="xc"><input type="checkbox"><span><span class="xn">'+esc(t(k[1]))+'</span><small class="xp"></small></span></label><span class="xq"><button type="button" class="xm" aria-label="−">−</button><b></b><button type="button" class="xpl" aria-label="+">+</button></span></li>'}).join("");xUpd()}
function xUpd(){var names=[];
  [].forEach.call($("xl").children,function(li){var k=li.getAttribute("data-k"),n=X[k]||0,e=EX[k==="baby2"?"baby":k]||[0,0];
    li.hidden=k==="baby2"&&!$("gd").checked;li.classList.toggle("on",n>0);li.querySelector("input").checked=n>0;li.querySelector("b").textContent=n;
    li.querySelector(".xp").textContent=money(+e[0])+(e[1]?" · "+t("xfr")+" ×"+e[1]:"");
    if(n>0&&!li.hidden)names.push(t(XK.filter(function(x){return x[0]===k})[0][1]).replace(/\s*\(.*\)/,"")+" ×"+n)});
  $("xsum").textContent=names.length?names.join(", "):t("xn")}
function xSet(k,n){X[k]=Math.max(0,Math.min(k==="baby"||k==="baby2"?4:9,n));xUpd();render()}

/* ---------- açılır pencereler ---------- */
var DLG=null;
function dOpen(id,focusSel){DLG={id:id,from:document.activeElement};$(id).hidden=false;var b=$(id).querySelector(focusSel||"button");b&&b.focus()}
function dClose(){if(!DLG)return;$(DLG.id).hidden=true;var f=DLG.from;DLG=null;f&&f.focus&&f.focus()}

/* ---------- gönder ---------- */
function newRef(){ref="AAV-"+Math.floor(10000+Math.random()*90000)}
function msgFail(k){var e=$("err");e.textContent=t(k);$("send").disabled=false;$("send").textContent=t("sd");busy=false}
/* fiyatsız ("Fiyat sorunuz") rezervasyon: bir uç tabloda olmayan Antalya dışı / bulunamayan yer ya da iki uç da elle yazılmış (sitedeki ds && !uz durumu) */
function fsSor(){var a=S.nf,b=S.nt;if(!a||!b||a.id===b.id||(!a.disi&&!b.disi))return false;return!!(a.disi&&b.disi)||!(a.disi?a:b).uz}
function gonder(){if(busy)return;busy=true;var b=$("send");b.disabled=true;b.textContent=t("sg");$("err").textContent="";
  Promise.all([resolve("nf"),resolve("nt")]).then(function(r){
    var miss=[],bad=[],v=function(i){return $(i).value.trim()},g=$("gd").checked,num=telNo(),air=airport();
    function need(id,ok,msg){if(!ok){bad.push(id);miss.push(msg)}}
    need("nf",r[0]&&S.nf,t("fr"));need("nt",r[1]&&S.nt,t("to"));
    if(S.nf&&S.nt&&S.nf.id===S.nt.id){bad.push("nt");miss.push(t("e_same"))}
    need("ad",v("ad").length>=2,t("e_n"));need("tel",telOk(num),t("e_p"));
    need("eposta",/^[^\s@,;<>]+@[^\s@,;<>]+\.[^\s@,;<>]{2,}$/.test(v("eposta")),t("e_e"));
    if(air)need("ucus",v("ucus").length>=3,t("e_f"));
    need("tarih",!!v("tarih")&&v("tarih")>=today(),v("tarih")?t("e_d"):t("dt"));
    if(!ftOn())need("saat",!!v("saat"),t("e_t"));
    if(g){need("rtar",!!v("rtar"),t("rd"));if(!(S.nf&&S.nf.ayt))need("rsaat",!!v("rsaat"),t("rt"));
      if(v("rtar")&&v("tarih")&&(v("rtar")<v("tarih")||(v("rtar")===v("tarih")&&v("rsaat")&&v("saat")&&v("rsaat")<=v("saat")))){bad.push(v("rtar")<v("tarih")?"rtar":"rsaat");miss.push(t("e_r"))}}
    FLD.forEach(function(i){mark(i,bad.indexOf(i)>=0)});
    if(bad.length){$("err").textContent=t("er")+" "+miss.join(", ")+".";b.disabled=false;b.textContent=t("sd");busy=false;
      var f0=FLD.filter(function(i){return bad.indexOf(i)>=0})[0],fe=f0==="saat"||f0==="rsaat"?$(f0+"_s"):$(f0);
      if(fe){fe.scrollIntoView({block:"center",behavior:"smooth"});if(f0!=="nf"&&f0!=="nt"){try{fe.focus({preventScroll:true})}catch(e){}}}return}
    var e1=ex1(),e2=ex2();
    var fs=fsSor(); /* "Fiyat sorunuz": sitedeki gibi fiyatsız gönderilir (fiyat:0, uzk/pb/pk boş) */
    return(fs?Promise.resolve():fetchPrice()).then(function(){var d=fs?{km:"",dk:"",tutar:null}:quote();if(!fs&&(!d||(S.nf.disi&&S.nt.disi))){msgFail("e_fy");return}
      var P={ref:ref,lang:SRV[L]?L:"en",veh:vcode(),a:S.nf.id,b:S.nt.id,alab:S.nf.lab,blab:S.nt.lab,all:"",bll:"",uzk:(S.nf.disi?S.nf:S.nt.disi?S.nt:{uz:null}).uz?((S.nf.disi?S.nf:S.nt).uz[0]+"|"+(S.nf.disi?S.nf:S.nt).uz[1]):"",adr:"",pb:(d.tutar!==null&&fxOn())?CUR:"",pk:(d.tutar!==null&&fxOn()&&KS==="istemci")?Math.round(RT[CUR]*10000)/10000:"",gd:g?1:0,name:v("ad"),pax:+$("kisi").value||1,others:others(),tel:"+"+num,email:v("eposta"),
        flight:air?v("ucus"):"",date:v("tarih"),time:v("saat"),ftime:ftOn()?v("ftime"):"",rdate:g?v("rtar"):"",rtime:g?v("rsaat"):"",rpick:"",baby:X.baby,beer:X.beer,redbull:X.redbull,flower:X.flower,champ:X.champ,baby2:g?X.baby2:0,web:$("web").value};
      if(fs){P.uzk="";P.pb="";P.pk="";P.fiyat=0}
      var ctl=window.AbortController?new AbortController():null,to=setTimeout(function(){ctl&&ctl.abort()},30000);
      return fetch(RZ,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(P),signal:ctl?ctl.signal:undefined})
        .then(function(x){return x.json().then(function(j){return{st:x.status,j:j}},function(){return{st:x.status,j:null}})})
        .then(function(o){clearTimeout(to);
          if(o.j&&o.j.ok){done(o.j,P,d,e1,e2)}else msgFail(o.j&&o.j.hata==="limit"?"e_lim":"e_gen")})
        .catch(function(){clearTimeout(to);msgFail("e_net")})})
  }).catch(function(){msgFail("e_net")})}
var LAST=null;
function done(j,P,d,e1,e2){busy=false;okShown=true;LAST={j:j,P:P,d:d,e1:e1,e2:e2};$("frm").hidden=true;$("ok").hidden=false;okFill();$("ok").focus();$("ok").scrollIntoView({block:"start"})}
function okFill(){if(!LAST)return;var P=LAST.P,d=LAST.d;$("okno").textContent=LAST.j.ref||P.ref;
  var g=P.gd,tot=(d.tutar===null?null:d.tutar*(g?2:1)+LAST.e1+(g?LAST.e2:0));
  var rows=[[t("fr"),P.alab],[t("to"),P.blab],[t("dt"),(P.date+" "+P.time).trim()]];if(P.ftime)rows.push([FT2[L]||FT2.en,P.ftime]);if(g)rows.push([t("rd"),(P.rdate+" "+P.rtime).trim()]);
  var pb=LAST.j.pb&&LAST.j.pb.kod===P.pb?LAST.j.pb:null,S0=SYM[P.pb]||"";
  rows.push([t("tt"),tot===null?t("qt"):pb?S0+grp(pb.toplam):tlf(tot)]);
  if(pb&&g)rows.push([t("s1")+" / "+t("s2"),S0+grp(pb.l1)+" / "+S0+grp(pb.l2)]);
  if(pb)rows.push([pb.kod,"1 "+pb.kod+" = "+(Math.round(pb.kur*100)/100).toString().replace(".",",")+" TL"]);
  $("oksum").innerHTML=rows.map(function(r){return"<div><span>"+esc(r[0])+"</span><b>"+esc(r[1])+"</b></div>"}).join("");
  $("okmail").textContent=(LAST.j.guest?t("o3"):t("o4")).replace("{e}",P.email)}
function yeni(){okShown=false;LAST=null;$("ok").hidden=true;$("frm").hidden=false;["ad","tel","eposta","ucus","tarih","saat","rtar","rsaat"].forEach(function(i){$(i).value=""});
  $("gd").checked=false;X={baby:0,beer:0,redbull:0,flower:0,champ:0,baby2:0};xUpd();$("kisi").value="1";oth();["saat","rsaat","ftime"].forEach(function(i){if($(i))timeSet(i,"")});unmarkAll();S.nt=null;$("nt").value="";setPoint("nf",ayt());veh();newRef();dyn();render();$("send").disabled=false;$("send").textContent=t("sd");scrollTo(0,0)}

/* ---------- fiyat listesi + ayarlar (siteden) ---------- */
function board(){var ids=POP.map(function(p){return"b:"+p[1]}).join(",");
  function draw(){var h="";POP.forEach(function(p,i){var f=BRD["b:"+p[1]];if(!f)return;
    h+='<button type="button" class="dc" data-i="'+i+'"><span><b>'+esc(p[0])+"</b><small>≈ "+esc(String(f.km).replace(".",","))+" km</small></span><span class=\"pr\"><span>"+esc(t("p1"))+"<i>"+esc(money(f.p13))+"</i></span><span>"+esc(t("p2"))+"<i>"+esc(money(f.p46))+"</i></span></span></button>"});
    $("board").innerHTML=h}
  if(Object.keys(BRD).length)draw();
  fetch(HM+"?islem=liste&ids="+encodeURIComponent(ids)).then(function(r){return r.json()}).then(function(j){if(j&&j.ok&&j.f){BRD=j.f;draw();FY={};render()}}).catch(function(){})}
function ayar(){fetch(HM+"?islem=ayar").then(function(r){return r.json()}).then(function(j){var x=j&&j.ekstra;if(x){["baby","beer","redbull","flower","champ"].forEach(function(k){var b=x[k];if(b&&b.length===2&&+b[0]>=0)EX[k]=[+b[0],+b[1]||0]});xUpd();render()}}).catch(function(){})}
var lastSync=Date.now();
function sync(){if(Date.now()-lastSync<3e5)return;lastSync=Date.now();FY={};ayar();board();uzak();getRates()}

/* ---------- uygulamayı yükle (bilgisayar, tablet, telefon) ---------- */
var DP=window.__dp||null,insK="",insN=null;
function standalone(){return(window.matchMedia&&matchMedia("(display-mode: standalone)").matches)||navigator.standalone===true}
function sayac(){if(!standalone())return;var u=navigator.userAgent||"",p=/iPad|iPhone|iPod/.test(u)||(navigator.platform==="MacIntel"&&navigator.maxTouchPoints>1)?"ios":/Android/.test(u)?"android":"diger",g=new Date().toISOString().slice(0,10),q=[];if(!ls("aavkur"))q.push("kur");if(ls("aavgun")!==g)q.push("ac");q.forEach(function(k){try{if(navigator.sendBeacon&&navigator.sendBeacon("say.php",new Blob([JSON.stringify({t:k,p:p})],{type:"text/plain"})))ls(k==="kur"?"aavkur":"aavgun",k==="kur"?"1":g)}catch(e){}})}/* app-sayac v1: yuklu uygulama sayaci (isimsiz) */
sayac();
function fromSite(){try{var r=document.referrer?new URL(document.referrer):null;return!!r&&/(^|\.)antalyaairportvip\.com$/.test(r.hostname)&&!/\/app\//.test(r.pathname)}catch(e){return false}}
function install(){var w=$("inst"),ad=$("inad"),io=$("inio"),n=$("insn"),ad2=$("inad2"),io2=$("inio2"),n2=$("insn2");if(standalone())return;w.hidden=false;
  var ios=/iPad|iPhone|iPod/.test(navigator.userAgent)||(navigator.platform==="MacIntel"&&navigator.maxTouchPoints>1);
  [ios?io:ad,ios?io2:ad2].forEach(function(b){b.classList.add("rec")});
  window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();DP=e;window.__dp=e});
  window.addEventListener("appinstalled",function(){DP=null;w.hidden=true;n.hidden=true;n2.hidden=true;if(DLG&&DLG.id==="ind")dClose()});
  function andr(note){return function(){
    if(DP){var p=DP;DP=null;p.prompt();p.userChoice&&p.userChoice.then(function(r){if(r&&r.outcome==="accepted"){w.hidden=true;if(DLG&&DLG.id==="ind")dClose()}else{insK="ihg";insN=note;note.textContent=t(insK);note.hidden=false}}).catch(function(){});return}
    insK="ihg";insN=note;note.textContent=t(insK);note.hidden=false}}
  function iph(note){return function(){insK="ihs";insN=note;note.textContent=t(insK);note.hidden=false}}
  ad.addEventListener("click",andr(n));io.addEventListener("click",iph(n));ad2.addEventListener("click",andr(n2));io2.addEventListener("click",iph(n2));
  /* sitedeki "Uygulamayı yükle" düğmesi /app/?yukle=1 ile gelir: yükleme penceresi doğrudan açılır */
  var mob=ios||/Android|Mobile|SamsungBrowser/i.test(navigator.userAgent),seen=false;try{seen=sessionStorage.getItem("aav.ins")==="1"}catch(e){}
  if(/[?&]yukle=1/.test(location.search)||fromSite()||(mob&&!seen))setTimeout(function(){try{sessionStorage.setItem("aav.ins","1")}catch(e){}dOpen("ind","#"+(ios?"inio2":"inad2"))},500);
  /* Facebook/Instagram/WhatsApp vb. uygulama içi tarayıcılar yüklemeyi desteklemez */
  if(/FBAN|FBAV|Instagram|WhatsApp|Line\/|GSA\/|; wv\)|TikTok|Snapchat/i.test(navigator.userAgent)){[n,n2].forEach(function(x){x.textContent=t("ib");x.hidden=false});insK="ib";insN=n2}}

/* ---------- başlat ---------- */
function init(){
  ftKur();timeFill();$("tarih").min=today();$("rtar").min=today();
  ac("nf");ac("nt");newRef();
  setPoint("nf",ayt());
  setLang(detect(),false);
  $("lgb").addEventListener("click",lgOpen);$("mnb").addEventListener("click",function(){dOpen("mnd","#mnl a")});$("mnx").addEventListener("click",dClose);$("mnl").addEventListener("click",function(e){if(e.target.closest("a"))setTimeout(dClose,50)});$("lgx").addEventListener("click",dClose);
  ["lgd","xd","ind","mnd"].forEach(function(id){$(id).addEventListener("click",function(e){if(e.target===$(id))dClose()})});
  $("xbtn").addEventListener("click",function(){xUpd();dOpen("xd","#xl input")});$("xx").addEventListener("click",dClose);$("inx").addEventListener("click",dClose);$("xok").addEventListener("click",dClose);
  $("xl").addEventListener("change",function(e){var li=e.target.closest("li");if(!li)return;var k=li.getAttribute("data-k");xSet(k,e.target.checked?1:0)});
  $("xl").addEventListener("click",function(e){var b=e.target.closest("button");if(!b)return;var k=b.closest("li").getAttribute("data-k");xSet(k,(X[k]||0)+(b.classList.contains("xpl")?1:-1))});
  $("othb").addEventListener("click",othAdd);
  $("tkod").addEventListener("change",function(){ls("aav.cc",$("tkod").value);mark("tel",false)});
  FLD.forEach(function(i){var e=$(i);if(e&&i!=="saat"&&i!=="rsaat")e.addEventListener(e.tagName==="SELECT"?"change":"input",function(){mark(i,false)})});
  $("lgl").addEventListener("click",function(e){var b=e.target.closest("button");if(b){setLang(b.getAttribute("data-c"),true);lgClose()}});
  document.addEventListener("keydown",function(e){if(e.key==="Escape"&&DLG)dClose()});
  $("swp").addEventListener("click",swap);
  $("kisi").addEventListener("change",function(){veh();oth();render()});
  
  $("gd").addEventListener("change",function(){dyn();if($("gd").checked&&!$("rtar").value&&$("tarih").value)$("rtar").value=$("tarih").value;$("rtar").min=$("tarih").value||today();render()});
  $("tarih").addEventListener("change",function(){$("rtar").min=$("tarih").value||today()});
  $("curopts").addEventListener("change",function(e){if(e.target.name==="cur"){CUR=e.target.value;ls("aav.cur",CUR);render();board()}});
  $("board").addEventListener("click",function(e){var b=e.target.closest(".dc");if(!b)return;var p=POP[+b.getAttribute("data-i")];
    setPoint("nt",{id:"b:"+p[1],lab:p[0]});if(S.nf&&!S.nf.ayt&&S.nf.id===S.nt.id)S.nf=null;
    if(!S.nf)setPoint("nf",ayt());$("rezervasyon").scrollIntoView({behavior:"smooth"})});
  $("send").addEventListener("click",gonder);$("yeni").addEventListener("click",yeni);
  $("frm").addEventListener("submit",function(e){e.preventDefault()});
  var c=ls("aav.cur");if(c&&CURS.indexOf(c)>=0)CUR=c;curUI();
  getRates();ayar();uzak();
  document.addEventListener("visibilitychange",function(){if(!document.hidden)sync()});
  install();
  }
/* "Fiyat sorunuz" görünürken WhatsApp butonu (#fabwa) hafifçe nabız atar (2026-12-22, sitedekiyle aynı). Uygulamanın CSP'si satır içi
   <style>'a izin vermediği için Web Animations API kullanılır. Yalnız transform / box-shadow / filter (sayfa kaymaz); dar ekrandaki alt
   şeritte büyümeden içten halka; hareket azaltma tercihinde sabit halka. Fiyat gelince / alan boşalınca durur. */
(function(){var fe=$("fiyat"),wa=$("fabwa");if(!fe||!wa||!window.MutationObserver)return;
  var an=null,g="0 6px 20px rgba(0,0,0,.6)";
  function mq(q){return!!(window.matchMedia&&matchMedia(q).matches)}
  function dur(){if(an){try{an.cancel()}catch(e){}an=null}wa.style.boxShadow="";wa.classList.remove("aav-fs")}
  function bas(){var dar=mq("(max-width:559px)");wa.classList.add("aav-fs");
    if(mq("(prefers-reduced-motion: reduce)")||!wa.animate){wa.style.boxShadow=dar?"inset 0 0 0 3px #fff":"0 0 0 4px rgba(37,211,102,.6),"+g;return}
    an=dar?wa.animate([{boxShadow:"inset 0 0 0 0 rgba(255,255,255,0)",filter:"brightness(1)"},{boxShadow:"inset 0 0 0 3px rgba(255,255,255,.95)",filter:"brightness(1.18)"},{boxShadow:"inset 0 0 0 0 rgba(255,255,255,0)",filter:"brightness(1)"}],{duration:1400,iterations:Infinity,easing:"ease-in-out"})
      :wa.animate([{transform:"scale(1)",boxShadow:"0 0 0 0 rgba(37,211,102,.75),"+g,offset:0},{transform:"scale(1.07)",offset:.35},{transform:"scale(1)",boxShadow:"0 0 0 14px rgba(37,211,102,0),"+g,offset:.7},{transform:"scale(1)",boxShadow:"0 0 0 0 rgba(37,211,102,0),"+g,offset:1}],{duration:1400,iterations:Infinity,easing:"ease-out"})}
  function bak(){var x=fe.textContent,on=!!x&&x===t("qt");if(on===wa.classList.contains("aav-fs"))return;if(on)bas();else dur()}
  new MutationObserver(bak).observe(fe,{childList:true,characterData:true,subtree:true});bak()})();
if("serviceWorker"in navigator&&/^https?:$/.test(location.protocol))navigator.serviceWorker.register("sw.js").catch(function(){});
init();
/* ---------- Analiz sayacı (sahibin isteği 2026-12-26) ----------
   Çerezsiz: tarayıcıya hiçbir şey yazmaz. Yalnız açılan sayfa, gelinen site, WhatsApp/telefon/rezervasyon tıklaması ve (reklamdan gelindiyse) reklam tıklama kodu /sayac.php'ye gider;
   yönetim panelindeki "Analiz" ekranı bunu gösterir. Form ve fiyattan bağımsızdır; hata verse de sayfayı etkilemez. */
(function(){try{
  if(!/(^|\.)antalyaairportvip\.com$/.test(location.hostname)||!navigator.sendBeacon)return;
  var g=(location.search.match(/[?&](?:gclid|gbraid|wbraid)=([\w\-]{6,200})/)||[])[1]||"",h="",son=Date.now(),D=document;
  try{h=D.referrer?new URL(D.referrer).hostname:""}catch(e){}
  function yolla(o){try{var x={o:o,s:location.pathname};if(o==="ac"){x.r=h;if(g)x.g=g}navigator.sendBeacon("/sayac.php",new Blob([JSON.stringify(x)],{type:"text/plain"}))}catch(e){}}
  function nabiz(){if(!D.hidden&&Date.now()-son<900000)yolla("nb")}
  function basla(){yolla("ac");setInterval(nabiz,20000)}
  ["scroll","click","keydown","touchstart","mousemove"].forEach(function(e){addEventListener(e,function(){son=Date.now()},{passive:true,capture:true})});
  D.addEventListener("visibilitychange",function(){if(!D.hidden){son=Date.now();nabiz()}});
  addEventListener("pageshow",function(e){if(e.persisted){g="";yolla("ac")}});
  D.addEventListener("click",function(e){var a=e.target&&e.target.closest?e.target.closest("a[href]"):null,u=a?a.getAttribute("href")||"":"";
    var k=/^https:\/\/(wa\.me|api\.whatsapp\.com)\//.test(u)?"wa":/^https:\/\/t\.me\//.test(u)?"tg":/^tel:/i.test(u)?"tel":/^mailto:/i.test(u)?"mail":"";if(k)yolla(k)},true);
  var B=done;done=function(j,P,d,e1,e2){B(j,P,d,e1,e2);yolla("rez")};
  if(D.prerendering)D.addEventListener("prerenderingchange",basla,{once:true});else basla()
}catch(e){}})();
})();
