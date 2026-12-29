/* Antalya Airport VIP – ortak betik (tüm sayfalar) */
/* SOSYAL MEDYA ADRESLERİ: değiştirmek için tırnakların içindeki adresi düzenleyin – tüm sayfalarda otomatik geçerli olur. */
var SOCIAL={instagram:"https://www.instagram.com/antalyaairportv.i.p/",facebook:"https://www.facebook.com/antalyaairportviptranfer/"};

var L="tr",$=function(i){return document.getElementById(i)};
var LIVE=!/claude/i.test(location.hostname),HM="/harita.php";
/* Google Haritası ilk sayfa yüklemesini yavaşlatmasın: kullanıcı sayfayla etkileşime girip form görünür olunca yüklenir */
var mapOn=false,mapVis=false,mapInter=false;
function mapTry(){if(mapOn||!mapInter||!mapVis)return;mapOn=true;if(window.hesap&&$("gmap"))hesap()}
/* Araçlar: [en az yolcu, en çok yolcu]. Fiyatlar sunucuda (aav-harita.php): Vito 1-3 / 4-6 kişi, Sprinter 7-11 kişi; Midibüs: fiyat sorunuz */
var VEH={vito:[1,6],sprinter:[7,11],midi:[12,20]},VNAME={vito:"Mercedes Vito",sprinter:"Mercedes Sprinter",midi:"Midib\u00fcs"};
function veh(){var r=document.querySelector("input[name=veh]:checked");return r&&VEH[r.value]?r.value:"vito"}
function paxOpts(){var s=$("kisi");if(!s)return;var v=VEH[veh()],cur=+s.value,t=T[L],h="",i;
  for(i=v[0];i<=v[1];i++)h+='<option value="'+i+'">'+i+(t&&t.pp?" "+t.pp:"")+"</option>";
  s.innerHTML=h;s.value=(cur>=v[0]&&cur<=v[1])?cur:v[0]}
function vehSec(){paxOpts();hesap()}
var FIELDS=["nf","nt","ad","y2","y3","y4","y5","y6","tel","tel2","eposta","ucus","tarih","saat","rtar","rsaat"];

/* Telefon ülke kodları (ülke adı seçili dilde görünür). Yeni ülke eklemek için satıra  XX:kod  ekleyin. */
var CC={TR:90,DE:49,RU:7,GB:44,NL:31,PL:48,UA:380,KZ:7,BY:375,CZ:420,SK:421,AT:43,CH:41,FR:33,BE:32,SE:46,NO:47,DK:45,FI:358,IT:39,ES:34,RO:40,BG:359,HU:36,AZ:994,GE:995,US:1,CA:1,IL:972,SA:966,AE:971,IE:353,PT:351,GR:30,HR:385,RS:381,SI:386,BA:387,LT:370,LV:371,EE:372,MD:373,AM:374,UZ:998,KG:996,KW:965,QA:974,EG:20,IR:98,IQ:964,LB:961,JO:962,CN:86,IN:91,AU:61,NZ:64,BR:55,LU:352,IS:354,MT:356,CY:357};
function varsayilanUlke(){var r=((navigator.language||"").split("-")[1]||"").toUpperCase();return CC[r]?r:"TR"}
function kodlar(){
  var s=$("tkod");if(!s)return;
  var cur=s.value||varsayilanUlke(),dn=null;
  try{dn=new Intl.DisplayNames([L],{type:"region"})}catch(e){}
  var a=Object.keys(CC).map(function(k){var n=k;try{if(dn)n=dn.of(k)||k}catch(e){}return[k,n]});
  a.sort(function(x,y){return x[0]==="TR"?-1:y[0]==="TR"?1:x[1].localeCompare(y[1],L)});
  s.innerHTML=a.map(function(x){return'<option value="'+x[0]+'">+'+CC[x[0]]+" "+x[1]+"</option>"}).join("");
  s.value=cur;t2Kur()}
/* tel2: istege bagli ikinci irtibat numarasi (misafir Turkiye'de baska numara kullaniyorsa); dugmeye dokununca acilir, bossa hicbir sey degismez. Metinler: kaynak/ikinci-numara */
var T2={tr:["+ \u0130kinci numara ekle (iste\u011fe ba\u011fl\u0131)","\u0130kinci irtibat numaras\u0131 (iste\u011fe ba\u011fl\u0131)","\u00d6rne\u011fin T\u00fcrkiye\u2019de kullanaca\u011f\u0131n\u0131z numara.","\u0130kinci numaray\u0131 kontrol edin ya da bo\u015f b\u0131rak\u0131n."],en:["+ Add a second number (optional)","Second contact number (optional)","For example, the number you will use in T\u00fcrkiye.","Please check the second number or leave it empty."],de:["+ Zweite Nummer angeben (optional)","Zweite Kontaktnummer (optional)","Zum Beispiel die Nummer, die Sie in der T\u00fcrkei nutzen.","Bitte pr\u00fcfen Sie die zweite Nummer oder lassen Sie das Feld leer."],ru:["+ \u0414\u043e\u0431\u0430\u0432\u0438\u0442\u044c \u0432\u0442\u043e\u0440\u043e\u0439 \u043d\u043e\u043c\u0435\u0440 (\u043d\u0435\u043e\u0431\u044f\u0437\u0430\u0442\u0435\u043b\u044c\u043d\u043e)","\u0412\u0442\u043e\u0440\u043e\u0439 \u043a\u043e\u043d\u0442\u0430\u043a\u0442\u043d\u044b\u0439 \u043d\u043e\u043c\u0435\u0440 (\u043d\u0435\u043e\u0431\u044f\u0437\u0430\u0442\u0435\u043b\u044c\u043d\u043e)","\u041d\u0430\u043f\u0440\u0438\u043c\u0435\u0440, \u043d\u043e\u043c\u0435\u0440, \u043a\u043e\u0442\u043e\u0440\u044b\u043c \u0432\u044b \u0431\u0443\u0434\u0435\u0442\u0435 \u043f\u043e\u043b\u044c\u0437\u043e\u0432\u0430\u0442\u044c\u0441\u044f \u0432 \u0422\u0443\u0440\u0446\u0438\u0438.","\u041f\u0440\u043e\u0432\u0435\u0440\u044c\u0442\u0435 \u0432\u0442\u043e\u0440\u043e\u0439 \u043d\u043e\u043c\u0435\u0440 \u0438\u043b\u0438 \u043e\u0441\u0442\u0430\u0432\u044c\u0442\u0435 \u043f\u043e\u043b\u0435 \u043f\u0443\u0441\u0442\u044b\u043c."],pl:["+ Dodaj drugi numer (opcjonalnie)","Drugi numer kontaktowy (opcjonalnie)","Na przyk\u0142ad numer, z kt\u00f3rego b\u0119d\u0105 Pa\u0144stwo korzysta\u0107 w Turcji.","Prosz\u0119 sprawdzi\u0107 drugi numer lub zostawi\u0107 pole puste."],nl:["+ Tweede nummer toevoegen (optioneel)","Tweede contactnummer (optioneel)","Bijvoorbeeld het nummer dat u in Turkije gebruikt.","Controleer het tweede nummer of laat het veld leeg."],uk:["+ \u0414\u043e\u0434\u0430\u0442\u0438 \u0434\u0440\u0443\u0433\u0438\u0439 \u043d\u043e\u043c\u0435\u0440 (\u043d\u0435\u043e\u0431\u043e\u0432\u2019\u044f\u0437\u043a\u043e\u0432\u043e)","\u0414\u0440\u0443\u0433\u0438\u0439 \u043a\u043e\u043d\u0442\u0430\u043a\u0442\u043d\u0438\u0439 \u043d\u043e\u043c\u0435\u0440 (\u043d\u0435\u043e\u0431\u043e\u0432\u2019\u044f\u0437\u043a\u043e\u0432\u043e)","\u041d\u0430\u043f\u0440\u0438\u043a\u043b\u0430\u0434, \u043d\u043e\u043c\u0435\u0440, \u044f\u043a\u0438\u043c \u0432\u0438 \u043a\u043e\u0440\u0438\u0441\u0442\u0443\u0432\u0430\u0442\u0438\u043c\u0435\u0442\u0435\u0441\u044f \u0432 \u0422\u0443\u0440\u0435\u0447\u0447\u0438\u043d\u0456.","\u041f\u0435\u0440\u0435\u0432\u0456\u0440\u0442\u0435 \u0434\u0440\u0443\u0433\u0438\u0439 \u043d\u043e\u043c\u0435\u0440 \u0430\u0431\u043e \u0437\u0430\u043b\u0438\u0448\u0442\u0435 \u043f\u043e\u043b\u0435 \u043f\u043e\u0440\u043e\u0436\u043d\u0456\u043c."],ro:["+ Ad\u0103uga\u021bi un al doilea num\u0103r (op\u021bional)","Al doilea num\u0103r de contact (op\u021bional)","De exemplu, num\u0103rul pe care \u00eel ve\u021bi folosi \u00een Turcia.","Verifica\u021bi al doilea num\u0103r sau l\u0103sa\u021bi c\u00e2mpul gol."],cs:["+ P\u0159idat druh\u00e9 \u010d\u00edslo (nepovinn\u00e9)","Druh\u00e9 kontaktn\u00ed \u010d\u00edslo (nepovinn\u00e9)","Nap\u0159\u00edklad \u010d\u00edslo, kter\u00e9 budete pou\u017e\u00edvat v Turecku.","Zkontrolujte druh\u00e9 \u010d\u00edslo, nebo pole nechte pr\u00e1zdn\u00e9."],fr:["+ Ajouter un second num\u00e9ro (facultatif)","Second num\u00e9ro de contact (facultatif)","Par exemple, le num\u00e9ro que vous utiliserez en Turquie.","V\u00e9rifiez le second num\u00e9ro ou laissez le champ vide."],lt:["+ Prid\u0117ti antr\u0105 numer\u012f (neprivaloma)","Antras kontaktinis numeris (neprivaloma)","Pavyzd\u017eiui, numeris, kur\u012f naudosite Turkijoje.","Patikrinkite antr\u0105 numer\u012f arba palikite laukel\u012f tu\u0161\u010di\u0105."],sv:["+ L\u00e4gg till ett andra nummer (valfritt)","Andra kontaktnumret (valfritt)","Till exempel numret du anv\u00e4nder i Turkiet.","Kontrollera det andra numret eller l\u00e4mna f\u00e4ltet tomt."],hu:["+ M\u00e1sodik telefonsz\u00e1m megad\u00e1sa (nem k\u00f6telez\u0151)","M\u00e1sodik telefonsz\u00e1m (nem k\u00f6telez\u0151)","P\u00e9ld\u00e1ul az a sz\u00e1m, amelyet T\u00f6r\u00f6korsz\u00e1gban haszn\u00e1l majd.","Ellen\u0151rizze a m\u00e1sodik telefonsz\u00e1mot, vagy hagyja \u00fcresen a mez\u0151t."],it:["+ Aggiungi un secondo numero (facoltativo)","Secondo numero di contatto (facoltativo)","Ad esempio il numero che userai in Turchia.","Controlla il secondo numero o lascia vuoto il campo."]};
function t2Kur(){var a=$("tel"),s=$("tkod");if(!a||!s)return;var x=T2[L]||T2.en,c=a.parentNode.parentNode,b=$("t2b");
  if(!b){var w=document.createElement("div"),l=document.createElement("label"),r=document.createElement("div"),k=document.createElement("select"),i=document.createElement("input"),h=document.createElement("p");
    b=document.createElement("button");b.type="button";b.id="t2b";b.setAttribute("aria-expanded","false");b.setAttribute("aria-controls","t2w");
    b.style.cssText="display:block;width:auto;margin:0;padding:9px 2px 7px;border:0;background:none;color:var(--gl);font:600 14px/1.35 Barlow,sans-serif;text-align:start;cursor:pointer";
    w.id="t2w";w.hidden=true;w.style.marginTop="12px";l.htmlFor=i.id="tel2";r.className="tel2";k.id="tkod2";i.type="tel";i.maxLength=20;i.setAttribute("inputmode","tel");i.autocomplete=k.autocomplete="off";i.placeholder="5xx xxx xx xx";h.className="hint";h.id="t2h";i.setAttribute("aria-describedby","t2h");
    r.appendChild(k);r.appendChild(i);w.appendChild(l);w.appendChild(r);w.appendChild(h);c.appendChild(b);c.appendChild(w);
    b.addEventListener("click",function(){t2Ac(true);i.focus()})}
  var k2=$("tkod2"),v=k2.value||"TR";k2.innerHTML=s.innerHTML;k2.value=v;k2.setAttribute("aria-label",(T[L]||T.en).lc||"");b.textContent=x[0];$("t2w").firstChild.textContent=x[1];$("t2h").textContent=x[2]}
function t2Ac(on){var b=$("t2b");if(!b)return;b.style.display=on?"none":"block";b.setAttribute("aria-expanded",on?"true":"false");$("t2w").hidden=!on}
/* Girilen numarayı uluslararası biçime çevirir (yalnızca rakamlar, başında + yok) */
function telNo(i,k){
  var raw=$(i||"tel").value.trim(),d=raw.replace(/\D/g,""),c=String(CC[$(k||"tkod").value]||"");
  if(!d)return"";
  if(raw.charAt(0)==="+")return d;
  if(d.slice(0,2)==="00")return d.slice(2);
  d=d.replace(/^0+/,"");
  if(c&&d.indexOf(c)===0&&d.length>=c.length+10)return d;
  return c+d}

function tl(n){n=Math.round(+n||0);return String(n).replace(/\B(?=(\d{3})+(?!\d))/g,".")+" TL"}
/* Para birimi: taban fiyat TL; EUR/USD/GBP tutarı sunucudaki kurla hesaplanıp 5'in üst katına yuvarlanır (35, 40, 45…).
   Her transfer ayrı yuvarlanır, toplam yuvarlanmış transferlerin toplamıdır; sunucu aynı hesabı yapar. */
var CUR="TRY",KUR=null,KURT="",SYM={EUR:"\u20ac",USD:"$",GBP:"\u00a3"};
/* İlk para birimi telefonun dilinden (sahibin isteği 2026-12-28): Rusça USD, Türkçe TL, diğer diller EUR. Misafirin seçimi (aav.cur) her zaman önce gelir.
   CUROTO: dilden seçildi; sunucu kuru alınamazsa TL'de kalınır. */
var CUROTO=false,c0=null;try{c0=localStorage.getItem("aav.cur")}catch(e){}
if(c0==="EUR"||c0==="USD"||c0==="GBP")CUR=c0;
else if(c0!=="TRY"){c0=String((navigator.languages&&navigator.languages[0])||navigator.language||"tr").toLowerCase().split(/[-_]/)[0];CUR=c0==="ru"?"USD":c0==="tr"?"TRY":"EUR";CUROTO=CUR!=="TRY"}
function fxOn(){return CUR!=="TRY"&&!!KUR&&KUR[CUR]>0}
function fxr(n){return Math.ceil((+n||0)/KUR[CUR]/5-1e-9)*5}
function pf(x,c){return SYM[c||CUR]+String(x).replace(/\B(?=(\d{3})+(?!\d))/g,".")}
function para(n,m){m=m||1;return fxOn()?pf(fxr(n)*m):tl(n*m)}
/* ek hizmet birim fiyatı küçük olduğu için 5'e yuvarlanmaz: TL + yaklaşık karşılığı */
function exTl(n){return tl(n)+(fxOn()?" \u2248 "+pf(Math.max(1,Math.round(n/KUR[CUR]))):"")}
function kurYaz(){var v=function(c){return String(Math.round(KUR[c]*100)/100).replace(".",",")};return"1 "+CUR+" = "+v(CUR)+" TL"}
function bugun(){var n=new Date();return n.getFullYear()+"-"+String(n.getMonth()+1).padStart(2,"0")+"-"+String(n.getDate()).padStart(2,"0")}

/* Ek seçenekler: [onay kutusu, adet seçimi, sunucuya giden alan, kısa ad anahtarı]. Fiyatlar EXP'ten gelir (yönetim panelindeki Fiyat ayarları) */
var EXT=[["ebk","ebkn","baby","xbk"],["ebr","ebrn","beer","xbr"],["erb","erbn","redbull","xrb"],["efl","efln","flower","xfl"],["esh","eshn","champ","xsh"]];
function exFiyat(k){var e=(window.EXP||{})[k];return e?[+e[0]||0,+e[1]||0]:[0,0]}
function exData(){var a=[],tot=0;
  EXT.forEach(function(x){var c=$(x[0]);if(!c||!c.checked)return;var n=+$(x[1]).value||1,f=exFiyat(x[2]),cost=Math.max(0,n-f[1])*f[0];tot+=cost;a.push({id:x[0],key:x[2],lab:x[3],n:n,cost:cost})});
  return{items:a,total:tot}}
function exQty(){var o={};EXT.forEach(function(x){var c=$(x[0]);o[x[2]]=c&&c.checked?(+$(x[1]).value||1):0});return o}
/* gidiş-dönüşte dönüş transferindeki bebek koltuğu (gidişteki sayı kopyalanır, değiştirilebilir); ilk koltuk her transferde ücretsiz */
function bebek2(){var g=$("gd"),s=$("rbk");return g&&g.checked&&s?(+s.value||0):0}
function bebek2Ucret(){var f=exFiyat("baby");return Math.max(0,bebek2()-f[1])*f[0]}
function exLab(){var t=T[L];document.querySelectorAll("[data-tp]").forEach(function(e){var k=e.dataset.tp;EXT.forEach(function(x){if(x[0]===k&&t[k])e.textContent=t[k].replace("{p}",exTl(exFiyat(x[2])[0]))})});exYaz()}
/* yazı içindeki ek hizmet fiyatları (<span data-ex="baby">, "baby:3" = 3 adedin tutarı); sunucu yazısı TL'dir, Türkçe ek (’dir) varsa yalnız TL kalır */
var EXOK=0;
function exYaz(){[].forEach.call(document.querySelectorAll("[data-ex]"),function(e){var p=e.dataset.ex.split(":"),f=exFiyat(p[0]),n=e.nextSibling;
  if(!e.dataset.tl)e.dataset.tl=e.textContent.replace(/\D/g,"");
  var v=EXOK?(p[1]?Math.max(0,p[1]-f[1])*f[0]:f[0]):+e.dataset.tl;e.textContent=n&&/^[\u2019']/.test(n.nodeValue||"")?tl(v):exTl(v)})}
/* WhatsApp bağlantısı: Android'de yüklü uygulamayı (WhatsApp ya da WhatsApp Business) doğrudan açar; iPhone ve bilgisayarda bağlantı simgeleri önce uygulamayı dener, açılmazsa web'e düşer; rezervasyon/iletişim formu mesajı bilgisayarda WhatsApp Web ile gider (masaüstü uygulamasına geçişte emoji simgeleri ? olarak bozuluyor) */
function waUrl(num,q){
  var ua=navigator.userAgent||"",mob=/Android|iPhone|iPad|iPod|Mobile|Opera Mini|IEMobile/i.test(ua)||(navigator.maxTouchPoints>1&&/Macintosh/.test(ua));
  return mob?"https://wa.me/"+num+"?text="+q:"https://web.whatsapp.com/send?phone="+num+"&text="+q}
var UA0=navigator.userAgent||"",INAPP0=/FBAN|FBAV|FB_IAB|Instagram|Line\/|MicroMessenger|Snapchat|musical_ly|TikTok|Twitter|Pinterest|; wv\)/i.test(UA0),
  ANDR=/Android/i.test(UA0)&&!INAPP0,IOS=/iPhone|iPad|iPod/i.test(UA0)||(navigator.maxTouchPoints>1&&/Macintosh/.test(UA0));
function waIntent(num,q){return"intent://send?phone="+num+(q?"&text="+q:"")+"#Intent;scheme=whatsapp;S.browser_fallback_url="+encodeURIComponent("https://wa.me/"+num+(q?"?text="+q:""))+";end"}
function waOpen(num,q){if(ANDR){location.href=waIntent(num,q);return}window.open(waUrl(num,q),"_blank")}
/* iPhone ve bilgisayar: önce yüklü uygulamayı (whatsapp://) dener; sayfa odağı/görünürlüğü değişmezse (uygulama açılmadı) web'e düşer */
function goWeb(u){var w=null;try{w=window.open(u,"_blank")}catch(x){}if(!w)location.href=u}
function waApp(num,q,web){
  var done=false,t;
  function off(){window.removeEventListener("blur",ok);window.removeEventListener("pagehide",ok);document.removeEventListener("visibilitychange",vis)}
  function ok(){if(done)return;done=true;clearTimeout(t);off()}
  function vis(){if(document.hidden)ok()}
  window.addEventListener("blur",ok);window.addEventListener("pagehide",ok);document.addEventListener("visibilitychange",vis);
  t=setTimeout(function(){if(done)return;off();if(document.hasFocus&&!document.hasFocus())return;goWeb(web)},2200);
  var u="whatsapp://send?phone="+num+(q?"&text="+q:"");
  if(IOS){location.href=u}else{var f=document.createElement("iframe");f.style.display="none";f.src=u;document.body.appendChild(f);setTimeout(function(){if(f.parentNode)f.parentNode.removeChild(f)},4000)}}
document.addEventListener("click",function(e){
  var a=e.target&&e.target.closest?e.target.closest("a[href^='https://wa.me/']"):null;
  if(!a||INAPP0||e.defaultPrevented||e.button||e.ctrlKey||e.metaKey||e.shiftKey)return;
  var m=/^https:\/\/wa\.me\/(\d{8,15})(?:\?text=(.*))?$/.exec(a.getAttribute("href")||"");
  if(!m)return;
  e.preventDefault();var n=m[1],q=m[2]||"";
  if(ANDR){location.href=waIntent(n,q);return}
  waApp(n,q,IOS?"https://wa.me/"+n+(q?"?text="+q:""):"https://web.whatsapp.com/send?phone="+n+(q?"&text="+q:""))});
function rpSet(){var b=$("rpb"),f=$("rpf");if(!b||!f)return;var t=T[L],on=!f.hidden;b.textContent=t[on?"rpx":"rpb"];b.setAttribute("aria-expanded",on?"true":"false");$("rpl").textContent=t.rpl}
function rpToggle(){var f=$("rpf");f.hidden=!f.hidden;if(f.hidden)saatYaz("rpick","");else $("rpick_s").focus();rpSet()}

/* ---------- Nereden / Nereye (harita.php: kendi OpenStreetMap verimizden arama ve km'ye göre TL fiyat) ---------- */
var PA=null,PB=null,FY={},FYB={},FQ=null,rbkEl=false;
/* SOFT: alandaki yer varsayılan (Antalya Havalimanı / Lara / bölge sayfasının bölgesi); yazı yerine yer tutucu olarak gösterilir,
   misafir dokunup yazmaya başlayınca silmesi gerekmez. Alan boş bırakılırsa varsayılan geri gelir. */
var SOFT={nf:false,nt:false},DEF={nf:null,nt:null};
function alanGoster(k){var i=$(k),p=k==="nf"?PA:PB;if(!i)return;
  if(p&&SOFT[k]){i.value="";i.placeholder=p.lab;i.classList.add("soft")}
  else{i.placeholder=T[L].pnf;i.classList.remove("soft");if(p)i.value=p.lab}}
function aytNokta(){return{id:"ayt",lab:T[L].ayt}}
function haVar(p){return!!p&&p.id==="ayt"}
function bolgeNokta(i){var r=R[i];return{id:"b:"+r[1],lab:r[0]}}
function noktaAyarla(k,p,soft){if(k==="nf")PA=p;else PB=p;SOFT[k]=!!(p&&soft);if(p&&soft)DEF[k]=p;var i=$(k);if(i&&!soft)i.value=p?p.lab:"";alanGoster(k);isaret(k,false);hesap()}
function yonDegis(){var a=PA,b=PB,va=$("nf").value,vb=$("nt").value,s=SOFT.nf,d=DEF.nf;
  PA=b;PB=a;SOFT.nf=SOFT.nt;SOFT.nt=s;DEF.nf=DEF.nt;DEF.nt=d;
  $("nf").value=PA?"":vb;$("nt").value=PB?"":va;alanGoster("nf");alanGoster("nt");hesap()}
function fiyatAl(a,b){var k=a+"|"+b;if(FY[k]||FYB[k])return;FYB[k]=1;
  fetch(HM+"?islem=fiyat&a="+encodeURIComponent(a)+"&b="+encodeURIComponent(b))
  .then(function(r){return r.json()})
  .then(function(j){delete FYB[k];FY[k]=j&&j.ok&&j.km!==undefined?j:{hata:1};fiyatGeldi()})
  .catch(function(){delete FYB[k];FY[k]={hata:1,gecici:1};fiyatGeldi()})}
function fiyatGeldi(){hesap();if(gonder.bekle){gonder.bekle=0;gonder()}}

/* ---------- Antalya dışı adresler ----------
   Antalya içindeki yerler eskisi gibi kendi harita verimizden (harita.php) aranır ve fiyatlanır.
   Antalya dışındaki sokaklar Photon'dan (photon.komoot.io, OpenStreetMap verisi) önerilir: yalnızca Türkiye ve Antalya merkezine
   500 km içindekiler, yakın olan önce. İli (veriden) Antalya olmayan sokak ya da elle yazılmış başka bir il → "Fiyat sorunuz":
   fiyat ve km gösterilmez, rezervasyon mesajında fiyat yerine "Fiyat sorunuz" yazar. */
var MRK=[36.8969,30.7133],YCAP=500,PHOTON="https://photon.komoot.io/api/",PHC={};
(function(){if(!window.T)return;var X={
  tr:{fs:"Fiyat sorunuz",kmh:"Km haritada g\u00f6sterilir",fsn:"Antalya d\u0131\u015f\u0131 adres: fiyat\u0131 size WhatsApp\u2019tan bildiririz.",fsb:"Bu yeri listemizde bulamad\u0131k: fiyat\u0131 size WhatsApp\u2019tan bildiririz."},
  en:{fs:"Ask for price",kmh:"Distance shown on the map",fsn:"Address outside Antalya: we will send you the price via WhatsApp.",fsb:"We could not find this place in our list: we will send you the price via WhatsApp."},
  de:{fs:(T.de||{}).vq||"Preis auf Anfrage",kmh:"Entfernung siehe Karte",fsn:"Adresse au\u00dferhalb von Antalya: Den Preis teilen wir Ihnen per WhatsApp mit.",fsb:"Diesen Ort haben wir in unserer Liste nicht gefunden: Den Preis teilen wir Ihnen per WhatsApp mit."},
  ru:{fs:(T.ru||{}).vq||"\u0426\u0435\u043d\u0430 \u043f\u043e \u0437\u0430\u043f\u0440\u043e\u0441\u0443",kmh:"\u0420\u0430\u0441\u0441\u0442\u043e\u044f\u043d\u0438\u0435 \u2014 \u043d\u0430 \u043a\u0430\u0440\u0442\u0435",fsn:"\u0410\u0434\u0440\u0435\u0441 \u0437\u0430 \u043f\u0440\u0435\u0434\u0435\u043b\u0430\u043c\u0438 \u0410\u043d\u0442\u0430\u043b\u044c\u0438: \u0446\u0435\u043d\u0443 \u0441\u043e\u043e\u0431\u0449\u0438\u043c \u0432\u0430\u043c \u0432 WhatsApp.",fsb:"\u041c\u044b \u043d\u0435 \u043d\u0430\u0448\u043b\u0438 \u044d\u0442\u043e \u043c\u0435\u0441\u0442\u043e \u0432 \u043d\u0430\u0448\u0435\u043c \u0441\u043f\u0438\u0441\u043a\u0435: \u0446\u0435\u043d\u0443 \u0441\u043e\u043e\u0431\u0449\u0438\u043c \u0432\u0430\u043c \u0432 WhatsApp."}},l,k;
  var Y={tr:{ilL:"\u0130l",ilceL:"\u0130l\u00e7e",tah:"tahmini",ok1:"Rezervasyonunuz olu\u015fturulmu\u015ftur, te\u015fekk\u00fcr ederiz.",ok3:"Onay e-postas\u0131 ve PDF belgeniz e-posta adresinize g\u00f6nderilir. De\u011fi\u015fiklik ya da sorular\u0131n\u0131z i\u00e7in WhatsApp veya telefonla bize ula\u015fabilirsiniz.",curl:"\u00d6deme para birimi",kurn:"Kur: {k} \u00b7 tutarlar 5\u2019in kat\u0131na yuvarlan\u0131r \u00b7 \u00d6deme, se\u00e7ti\u011finiz para biriminde s\u00fcr\u00fcc\u00fcye yap\u0131l\u0131r.",kurx:"G\u00fcncel kur al\u0131namad\u0131; fiyatlar TL g\u00f6steriliyor.",snd:"G\u00f6nderiliyor\u2026",sndE:"Rezervasyon \u015fu anda g\u00f6nderilemedi. L\u00fctfen tekrar deneyin ya da bize WhatsApp / telefonla ula\u015f\u0131n: +90 543 344 20 72",sndR:"\u00c7ok fazla deneme yap\u0131ld\u0131. L\u00fctfen biraz sonra tekrar deneyin ya da bize WhatsApp / telefonla ula\u015f\u0131n: +90 543 344 20 72",okx:"Tamam",pbl:"\u00d6deme para birimi",kur2:"Kur"},
    en:{ilL:"Province",ilceL:"District",tah:"estimated",ok1:"Your booking has been created. Thank you.",ok3:"A confirmation e-mail with your PDF voucher is sent to your e-mail address. For changes or questions, contact us on WhatsApp or by phone.",curl:"Payment currency",kurn:"Rate: {k} \u00b7 amounts are rounded up to a multiple of 5 \u00b7 You pay the driver in the currency you choose.",kurx:"The current rate could not be loaded; prices are shown in TL.",snd:"Sending\u2026",sndE:"Your booking could not be sent right now. Please try again or contact us on WhatsApp / phone: +90 543 344 20 72",sndR:"Too many attempts. Please try again later or contact us on WhatsApp / phone: +90 543 344 20 72",okx:"OK",pbl:"Payment currency",kur2:"Rate"},
    de:{ilL:"Provinz",ilceL:"Bezirk",tah:"gesch\u00e4tzt",ok1:"Ihre Buchung wurde erstellt. Vielen Dank.",ok3:"Eine Best\u00e4tigungs-E-Mail mit Ihrem PDF-Voucher wird an Ihre E-Mail-Adresse gesendet. F\u00fcr \u00c4nderungen oder Fragen erreichen Sie uns \u00fcber WhatsApp oder telefonisch.",curl:"Zahlungsw\u00e4hrung",kurn:"Kurs: {k} \u00b7 Betr\u00e4ge werden auf ein Vielfaches von 5 aufgerundet \u00b7 Sie zahlen dem Fahrer in der gew\u00e4hlten W\u00e4hrung.",kurx:"Der aktuelle Kurs konnte nicht geladen werden; Preise werden in TL angezeigt.",snd:"Wird gesendet\u2026",sndE:"Ihre Buchung konnte gerade nicht gesendet werden. Bitte versuchen Sie es erneut oder kontaktieren Sie uns per WhatsApp / Telefon: +90 543 344 20 72",sndR:"Zu viele Versuche. Bitte versuchen Sie es sp\u00e4ter erneut oder kontaktieren Sie uns per WhatsApp / Telefon: +90 543 344 20 72",okx:"OK",pbl:"Zahlungsw\u00e4hrung",kur2:"Kurs"},
    ru:{ilL:"\u041f\u0440\u043e\u0432\u0438\u043d\u0446\u0438\u044f",ilceL:"\u0420\u0430\u0439\u043e\u043d",tah:"\u043f\u0440\u0438\u043c\u0435\u0440\u043d\u043e",ok1:"\u0412\u0430\u0448\u0435 \u0431\u0440\u043e\u043d\u0438\u0440\u043e\u0432\u0430\u043d\u0438\u0435 \u0441\u043e\u0437\u0434\u0430\u043d\u043e. \u0421\u043f\u0430\u0441\u0438\u0431\u043e.",ok3:"\u041f\u0438\u0441\u044c\u043c\u043e \u0441 \u043f\u043e\u0434\u0442\u0432\u0435\u0440\u0436\u0434\u0435\u043d\u0438\u0435\u043c \u0438 PDF-\u0432\u0430\u0443\u0447\u0435\u0440\u043e\u043c \u043e\u0442\u043f\u0440\u0430\u0432\u043b\u044f\u0435\u0442\u0441\u044f \u043d\u0430 \u0432\u0430\u0448 e-mail. \u041f\u043e \u0432\u043e\u043f\u0440\u043e\u0441\u0430\u043c \u0438 \u0438\u0437\u043c\u0435\u043d\u0435\u043d\u0438\u044f\u043c \u0441\u0432\u044f\u0436\u0438\u0442\u0435\u0441\u044c \u0441 \u043d\u0430\u043c\u0438 \u0432 WhatsApp \u0438\u043b\u0438 \u043f\u043e \u0442\u0435\u043b\u0435\u0444\u043e\u043d\u0443.",curl:"\u0412\u0430\u043b\u044e\u0442\u0430 \u043e\u043f\u043b\u0430\u0442\u044b",kurn:"\u041a\u0443\u0440\u0441: {k} \u00b7 \u0441\u0443\u043c\u043c\u044b \u043e\u043a\u0440\u0443\u0433\u043b\u044f\u044e\u0442\u0441\u044f \u0432\u0432\u0435\u0440\u0445 \u0434\u043e \u043a\u0440\u0430\u0442\u043d\u044b\u0445 5 \u00b7 \u0412\u044b \u043f\u043b\u0430\u0442\u0438\u0442\u0435 \u0432\u043e\u0434\u0438\u0442\u0435\u043b\u044e \u0432 \u0432\u044b\u0431\u0440\u0430\u043d\u043d\u043e\u0439 \u0432\u0430\u043b\u044e\u0442\u0435.",kurx:"\u041d\u0435 \u0443\u0434\u0430\u043b\u043e\u0441\u044c \u043f\u043e\u043b\u0443\u0447\u0438\u0442\u044c \u0430\u043a\u0442\u0443\u0430\u043b\u044c\u043d\u044b\u0439 \u043a\u0443\u0440\u0441; \u0446\u0435\u043d\u044b \u043f\u043e\u043a\u0430\u0437\u0430\u043d\u044b \u0432 TL.",snd:"\u041e\u0442\u043f\u0440\u0430\u0432\u043a\u0430\u2026",sndE:"\u0421\u0435\u0439\u0447\u0430\u0441 \u043d\u0435 \u0443\u0434\u0430\u043b\u043e\u0441\u044c \u043e\u0442\u043f\u0440\u0430\u0432\u0438\u0442\u044c \u0431\u0440\u043e\u043d\u0438\u0440\u043e\u0432\u0430\u043d\u0438\u0435. \u041f\u043e\u0432\u0442\u043e\u0440\u0438\u0442\u0435 \u043f\u043e\u043f\u044b\u0442\u043a\u0443 \u0438\u043b\u0438 \u0441\u0432\u044f\u0436\u0438\u0442\u0435\u0441\u044c \u0441 \u043d\u0430\u043c\u0438 \u0432 WhatsApp / \u043f\u043e \u0442\u0435\u043b\u0435\u0444\u043e\u043d\u0443: +90 543 344 20 72",sndR:"\u0421\u043b\u0438\u0448\u043a\u043e\u043c \u043c\u043d\u043e\u0433\u043e \u043f\u043e\u043f\u044b\u0442\u043e\u043a. \u041f\u043e\u0432\u0442\u043e\u0440\u0438\u0442\u0435 \u043f\u043e\u0437\u0436\u0435 \u0438\u043b\u0438 \u0441\u0432\u044f\u0436\u0438\u0442\u0435\u0441\u044c \u0441 \u043d\u0430\u043c\u0438 \u0432 WhatsApp / \u043f\u043e \u0442\u0435\u043b\u0435\u0444\u043e\u043d\u0443: +90 543 344 20 72",okx:"OK",pbl:"\u0412\u0430\u043b\u044e\u0442\u0430 \u043e\u043f\u043b\u0430\u0442\u044b",kur2:"\u041a\u0443\u0440\u0441"}};
  for(l in X)if(T[l])for(k in X[l])if(T[l][k]===undefined)T[l][k]=X[l][k];
  for(l in Y)if(T[l])for(k in Y[l])T[l][k]=Y[l][k]})();
/* Türkçe karakterleri sadeleştirip küçük harfe çevirir: "İstanbul Cad." → "istanbul cad." */
function nm(s){s=String(s||"").replace(/\u0130/g,"i").replace(/I/g,"\u0131").toLowerCase().replace(/\u0131/g,"i");
  return s.normalize?s.normalize("NFD").replace(/[\u0300-\u036f]/g,""):s}
/* iki nokta ([enlem, boylam]) arası kuş uçuşu km */
function hav(a,b){var r=Math.PI/180,x=Math.sin((b[0]-a[0])*r/2),y=Math.sin((b[1]-a[1])*r/2),h=x*x+Math.cos(a[0]*r)*Math.cos(b[0]*r)*y*y;return 12742*Math.asin(Math.min(1,Math.sqrt(h)))}
var ILLER=["adana","adiyaman","afyonkarahisar","afyon","agri","aksaray","amasya","ankara","ardahan","artvin","aydin","balikesir","bartin","batman","bayburt","bilecik","bingol","bitlis","bolu","burdur","bursa","canakkale","cankiri","corum","denizli","diyarbakir","duzce","edirne","elazig","erzincan","erzurum","eskisehir","gaziantep","giresun","gumushane","hakkari","hatay","igdir","isparta","istanbul","izmir","kahramanmaras","karabuk","karaman","kars","kastamonu","kayseri","kilis","kirikkale","kirklareli","kirsehir","kocaeli","konya","kutahya","malatya","manisa","mardin","mersin","mugla","mus","nevsehir","nigde","ordu","osmaniye","rize","sakarya","samsun","sanliurfa","siirt","sinop","sirnak","sivas","tekirdag","tokat","trabzon","tunceli","usak","van","yalova","yozgat","zonguldak","antep","urfa","maras","izmit","adapazari","kapadokya","cappadocia"];
/* soyadı / kelime olarak da kullanılan kısa il adları: yalnızca tek başına bir parça olduklarında il sayılır */
var ILK=["van","mus","ordu","aydin","bolu","tokat","kars","rize","sinop","batman","bartin","siirt","igdir","kilis"];
/* elle yazılan adres başka bir ili mi gösteriyor? "Selçuklu, Konya" → evet; "Konya Caddesi No:5 Muratpaşa" → hayır.
   İl adı ancak virgülle / eğik çizgiyle ayrılmış bir parçanın tamamıysa ya da adresin son kelimesiyse il dışı sayılır;
   adreste "Antalya" geçiyorsa asla il dışı sayılmaz. */
function ilDisi(v){
  var t=nm(v);if(/antalya|\u0430\u043d\u0442\u0430\u043b/.test(t))return false;t=nm(disTemiz(v));
  var seg=t.split(/[,\/]/).map(function(x){return x.replace(/[^a-z0-9 ]/g," ").replace(/\s+/g," ").trim().replace(/ (merkez|center|centre|zentrum)$/,"")}).filter(Boolean),i;
  for(i=0;i<seg.length;i++)if(ILLER.indexOf(seg[i])>=0)return true;
  var w=(seg[seg.length-1]||"").split(" "),son=w[w.length-1];
  return w.length>1&&ILLER.indexOf(son)>=0&&ILK.indexOf(son)<0}
/* ---------- yazılan yeri sadeleştirme (2026-12-22) ----------
   Misafir yerin yanına il / ülke / posta kodu / "merkez" / ilçe yazarsa ("Finike Antalya", "Kaş, Antalya, Türkiye", "Antalya/Kaş",
   "Side Manavgat", "Belek Serik Antalya", "Kemer merkez") arama yerin adıyla yapılır: sonuç düz "Finike" yazılmış gibi çıkar.
   Kalan metin bilinen bir bölge / ilçe değilse (otel adı, adres) önce yazılanın tamamı aranır; sonuçlardan birinin adı yazılanı
   içeriyorsa o kullanılır ("DoubleTree by Hilton Antalya-Kemer", "Antalya Havalimanı" eskisi gibi), yoksa sadeleştirilmiş metin denenir. */
var ULKE=["turkiye","turkey","turkei","turquie","turchia","turcja","turkije","\u0442\u0443\u0440\u0446\u0438\u044f"],
  ANTW=["antalya","\u0430\u043d\u0442\u0430\u043b\u044c\u044f","\u0430\u043d\u0442\u0430\u043b\u0438\u044f","\u0430\u043d\u0442\u0430\u043b\u0438\u0438"],
  ANEK=["ili","il","province","provinz","oblast","\u043e\u0431\u043b\u0430\u0441\u0442\u044c"],
  YEK=["merkez","merkezi","center","centre","city","zentrum","stadt","centrum","ilcesi","ilce","district","bezirk","bolgesi","region","\u0446\u0435\u043d\u0442\u0440"],
  KAY={},REC={},ILCE=["Akseki","Aksu","Alanya","Demre","D\u00f6\u015femealt\u0131","Elmal\u0131","Finike","Gazipa\u015fa","G\u00fcndo\u011fmu\u015f","\u0130brad\u0131","Ka\u015f","Kemer","Kepez","Konyaalt\u0131","Korkuteli","Kumluca","Manavgat","Muratpa\u015fa","Serik"],BLG=null;
/* bilinen Antalya yerleri: bölge adları ve harita kayıtları (data.js) + 19 ilçe; anahtar sade yazım, değer asıl yazım */
function blg(){if(BLG)return BLG;var b={};function ek(x){x=String(x||"").trim();if(x&&!b[nm(x)])b[nm(x)]=x}
  (typeof R!=="undefined"&&R||[]).forEach(function(r){var p=String(r[1]).split("|");bkay(r[0],p[0],p[2]);ek(r[0]);ek(p[0])});ILCE.forEach(ek);return BLG=b}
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
function yerVar(il,y){var a=nm(il),b=nm(y).trim(),i;if(!b)return false;if(MRZ[a]&&MRZ[a].indexOf(b)>=0)return true;
  for(i=0;i<UZ.length;i++)if(nm(UZ[i][0])===a&&nm(UZ[i][1])===b)return true;
  if(ILV)for(i=0;i<ILV.length;i++)if(nm(ILV[i][0])===a&&ILV[i][2].some(function(x){return nm(x)===b}))return true;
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
/* hiçbir yerde bulunamayan yer: "Fiyat sorunuz" satırı (serbest ile aynı kayıt; bil = listede yok, yalnız ekrandaki not için) */
function yok(q){if(String(q).replace(/\s+/g,"").length<3)return null;var s=serbest(q);if(!s.uz&&!ilBas(q))s.bil=1;return s}
/* Photon kaydının ili veriden alınır (state); state bir bölge adıysa (ör. "Ege Bölgesi") ilçe / şehir alanındaki il adı kullanılır */
function ilAdi(p){var c=[p.state,p.county,p.city],i,n;
  for(i=0;i<c.length;i++){if(!c[i])continue;n=nm(c[i]).replace(/ (ili|province|merkez)$/,"").trim();
    if(n==="antalya"||ILLER.indexOf(n)>=0)return String(c[i]).replace(/ (\u0130li|ili|Province|Merkez)$/,"")}
  return""}
/* Photon sokak önerileri: en az 3 harf, yazma 350 ms durunca, aynı sorgu için önbellek */
function phAra(q,cb){
  var key=nm(q).replace(/\s+/g," ").trim();
  if(PHC[key]){cb(PHC[key]);return}
  if(!window.fetch){cb([]);return}
  fetch(PHOTON+"?limit=20&lat="+MRK[0]+"&lon="+MRK[1]+"&bbox=25.1,32.4,36.35,41.4&layer=street&q="+encodeURIComponent(q))
  .then(function(r){return r.json()})
  .then(function(j){var o=[],gor={};
    ((j&&j.features)||[]).forEach(function(f){
      var p=f.properties||{},g=f.geometry&&f.geometry.coordinates,ad=p.name||p.street;
      if(p.countrycode!=="TR"||!g||!ad)return;                                   // yaln\u0131zca T\u00fcrkiye
      var ll=[+g[1],+g[0]],d=hav(MRK,ll);if(!(d<=YCAP))return;                    // GeoJSON s\u0131ras\u0131 [boylam, enlem]; 500 km \u00e7ember
      var il=ilAdi(p);if(nm(il)==="antalya")return;                              // Antalya i\u00e7i: kendi verimizden fiyatl\u0131 \u00f6neri \u00e7\u0131k\u0131yor
      var mh=p.district||p.locality||"",ilce=p.county||p.city||"",
          alt=[mh,ilce].filter(Boolean).join(", ")+(il?(mh||ilce?" / ":"")+il:""),
          key2=nm(ad)+"|"+nm(mh)+"|"+nm(ilce)+"|"+nm(il);
      if(gor[key2])return;gor[key2]=1;                                            // ayn\u0131 ad farkl\u0131 mahallede: ayr\u0131 sat\u0131r
      o.push({id:"x:"+ll[0].toFixed(5)+","+ll[1].toFixed(5),ad:ad,alt:alt,lab:ad+(alt?" ("+alt+")":""),disi:1,
              ll:ll[0].toFixed(6)+","+ll[1].toFixed(6),g:[ad,mh,ilce,il].filter(Boolean).join(", "),d:d,uz:il?uzSok({il:il,ilce:ilce,mh:mh}):null})});
    o.sort(function(a,b){return a.d-b.d});o=o.slice(0,6);PHC[key]=o;cb(o)})
  .catch(function(){cb([])})}
/* elle yazılmış, başka bir ili gösteren adres: listedeki ilk satır ve "Fiyat sorunuz" */
function serbest(q){q=q.replace(/\s+/g," ").trim();var u=uzMetin(q);return{id:"x:"+nm(q),ad:q,lab:q,alt:u?"":T[L].fs,disi:1,ll:"",g:q,uz:u}}
/* Google harita önizlemesine giden adres: il dışı yer kendi il/ilçesiyle gider; Antalya'daki yere ", Antalya" yalnızca adreste geçmiyorsa eklenir */
function gAdr(p){if(!p)return"";if(p.disi)return p.g||p.lab;if(haVar(p))return"Antalya Havaliman\u0131 (AYT)";
  var s=p.lab.replace(/\s*\(([^()]*)\)\s*$/,", $1");return/antalya/.test(nm(s))?s:s+", Antalya"}
/* ---------- Antalya dışı sabit fiyat listesi (kaynak: uzak-fiyatlar.json; sunucu da aynı tabloyu kullanır) ----------
   [il, yer ("" = il merkezi), km, 1–3 kişi, 4–6 kişi, Sprinter 7–11 kişi] TL, araç başı. Yalnız Antalya ili DIŞI; tabloda olmayan yer "Fiyat sorunuz". */
var UZ=[["Burdur","",121,7500,9000,10500],["Isparta","",131,7500,9000,10500],["Isparta","E\u011firdir",165,9000,12000,12600],["Mu\u011fla","Fethiye",215,10600,13600,14850],["Denizli","",226,11600,14600,16250],["Mu\u011fla","\u00d6l\u00fcdeniz",230,12000,15000,16800],["Mu\u011fla","G\u00f6cek",240,12950,15950,18150],["Denizli","Pamukkale",245,13400,16400,18750],["Mu\u011fla","Dalaman Havaliman\u0131",255,14350,17350,20100],["Mu\u011fla","Dalaman",255,14350,17350,20100],["Konya","",271,15850,18850,22200],["Mu\u011fla","K\u00f6yce\u011fiz",280,16650,19650,23300],["Afyonkarahisar","",287,17300,20300,24200],["Mu\u011fla","Dalyan",290,17600,20600,24650],["U\u015fak","",290,17600,20600,24650],["Mu\u011fla","",309,19400,23900,27150],["Mu\u011fla","Mente\u015fe",309,19400,23900,27150],["Mu\u011fla","Akyaka",335,21800,26300,30500],["Ayd\u0131n","",345,22750,27250,31850],["K\u00fctahya","",361,24250,28750,33950],["Mu\u011fla","Marmaris",365,24600,29100,34450],["Karaman","",376,25650,30150,35900],["\u0130zmir","Sel\u00e7uk",400,27900,32400,39050],["\u0130zmir","Efes",400,27900,32400,39050],["Ayd\u0131n","Ku\u015fadas\u0131",415,29300,33800,41000],["Eski\u015fehir","",421,29850,34350,41800],["Manisa","",427,30400,34900,42550],["Mu\u011fla","Dat\u00e7a",440,31600,36100,44250],["\u0130zmir","",447,32250,36750,45150],["Aksaray","",460,33500,39500,46900],["Mu\u011fla","Bodrum",460,33500,39500,46900],["Mersin","",466,34050,40050,47650],["Bilecik","",472,34600,40600,48450]];
/* büyük şehirlerin il merkezi sayılan ilçeleri (il merkezi fiyatı) */
var MRZ={denizli:["merkezefendi"],konya:["selcuklu","meram","karatay"],aydin:["efeler"],mugla:["mentese"],eskisehir:["odunpazari","tepebasi"],manisa:["sehzadeler","yunusemre"],
  izmir:["balcova","bayrakli","bornova","buca","cigli","gaziemir","guzelbahce","karabaglar","karsiyaka","konak","narlidere"],mersin:["akdeniz","mezitli","toroslar","yenisehir"]};
/* ilçe olmayan turistik yerler (listede il etiketiyle) */
var TURY=[["Mu\u011fla","\u00d6l\u00fcdeniz"],["Mu\u011fla","G\u00f6cek"],["Mu\u011fla","Dalyan"],["Mu\u011fla","Akyaka"],["\u0130zmir","Efes"],["Mu\u011fla","Dalaman Havaliman\u0131"]];
function uzBul(il,yr){var a=nm(il||""),b=nm(yr||""),i;if(b==="merkez"||(MRZ[a]&&MRZ[a].indexOf(b)>=0))b="";for(i=0;i<UZ.length;i++)if(nm(UZ[i][0])===a&&nm(UZ[i][1])===b)return UZ[i];return null}
/* elle yazılan metin: "Yer, İl" tabloda varsa o; tek kelime yalnızca tabloda tek bir sonuca denk geliyorsa */
function uzMetin(v){var p=disTemiz(v).split(/\s*[,\/]\s*/).filter(Boolean),i,a=null,n=0;
  if(p.length>=2&&(a=uzBul(p[p.length-1],p[0])))return a;if(p.length!==1)return null;
  var q=nm(p[0]).replace(/\s+/g," ").trim();for(i=0;i<UZ.length;i++)if(nm(UZ[i][1])===q||(!UZ[i][1]&&nm(UZ[i][0])===q)){a=UZ[i];n++}
  return n===1?a:null}
/* sokak: önce mahalle (tabloda yer adıysa), sonra ilçe; ilçe boşsa fiyat yok */
function uzSok(s){var m=nm(s.mh||"").replace(/ (mahallesi|mah\.?)$/,""),c=nm(s.ilce||"");if(!c)return null;
  if(m&&m!=="merkez"){var x=uzBul(s.il,m);if(x)return x}
  if(c==="pamukkale"||c==="merkezefendi")return(m==="pamukkale"||m==="karahayit")?uzBul("Denizli","Pamukkale"):uzBul("Denizli","");
  return uzBul(s.il,s.ilce)}
/* bir uç Antalya içi (havalimanı / otel / bölge), öbür uç tabloda olan Antalya dışı yer ise tablo satırı */
function uzGuz(a,b){if(!a||!b||!!a.disi===!!b.disi)return null;return(a.disi?a:b).uz||null}
/* il / ilçe verisi (assets/iller.js) arama kutusuna ilk dokunuşta yüklenir */
var ILV=null,ILY=0,ILCB=[];
function ilYukle(cb){if(ILV){if(cb)cb();return}if(cb)ILCB.push(cb);if(ILY)return;ILY=1;
  var sc=document.createElement("script");sc.src="/assets/iller.js?v=20261215b";sc.async=true;
  sc.onload=function(){var a=[];(window.TR_IL||[]).forEach(function(x){if(nm(x[0])!=="antalya")a.push(x)});ILV=a;var c=ILCB;ILCB=[];c.forEach(function(f){f()})};
  sc.onerror=function(){ILY=0};document.head.appendChild(sc)}
function ilSatir(il){return{id:"x:il:"+il,ad:il,lab:il,alt:T[L].ilL,disi:1,g:il,uz:uzBul(il,""),ex:1}}
function ilceSatir(il,y,tur){var a=y+", "+il;return{id:"x:il:"+il+"|"+y,ad:a,lab:a,alt:tur?il:T[L].ilceL+" \u00b7 "+il,disi:1,g:a,uz:uzBul(il,y),ex:1}}
/* yazılana göre il / ilçe satırları: tam eşleşenler (ex) ve o harflerle başlayanlar (dg) */
function ilAra(q){var o={ex:[],dg:[]};if(!ILV)return o;q=disTemiz(q);var n=nm(q).replace(/\s+/g," ").trim(),p=q.split(/\s*[,\/]\s*/).filter(Boolean),gor={};
  if(n.length<2)return o;
  function ek(dz,h){if(gor[h.id])return;gor[h.id]=1;dz.push(h)}
  var ys=[];ILV.forEach(function(x){x[2].forEach(function(y){ys.push([x[0],y,0])})});TURY.forEach(function(t){ys.push([t[0],t[1],1])});
  if(p.length===2){var a=nm(p[0]),b=nm(p[1]);ys.forEach(function(y){if(nm(y[1])===a&&nm(y[0])===b)ek(o.ex,ilceSatir(y[0],y[1],y[2]))})}
  ILV.forEach(function(x){if(nm(x[0])===n){ek(o.ex,ilSatir(x[0]));x[2].slice(0,8).forEach(function(y){ek(o.ex,ilceSatir(x[0],y,0))})}});
  ys.forEach(function(y){if(nm(y[1])===n)ek(o.ex,ilceSatir(y[0],y[1],y[2]))});
  if(p.length===1){ILV.forEach(function(x){if(nm(x[0]).indexOf(n)===0)ek(o.dg,ilSatir(x[0]))});ys.forEach(function(y){if(nm(y[1]).indexOf(n)===0)ek(o.dg,ilceSatir(y[0],y[1],y[2]))})}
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
/* misafir listeden seçmeden alandan çıkarsa seçilecek satır (Antalya içi davranış eskisi gibi: kendi verimizin ilk sonucu) */
function ilkSecim(q,own){var Y=ilAra(q),oe=adVar(own,q),K=koAra(q);
  if(Y.ex.length&&!oe)return Y.ex[0];if(koOn(own,K,q))return koSatir(K.ad[0]);
  if(koYer(own,K))return (KOB[K.b]?ilceSatir("Mu\u011fla",KOB[K.b],K.b):serbest(q));if(ilDisi(q))return serbest(q);return own[0]||Y.ex[0]||yok(q)}
function haritaYaz(u){if(!LIVE)return;var g=$("gmap");if(!g)return;g.dataset.u=u;
  if(mapOn){if(g.getAttribute("src")!==u)g.src=u;g.hidden=false;document.querySelector(".map").hidden=true}}
/* arama listesindeki yer türü misafirin dilinde (2026-12-28). Sıra: en, de, ru. Yeni diller (/pl/ ...) assets/dil/<kod>.js içindeki EKDIL.tur'dan; TR aynen. Tabloda olmayan tür yazılmaz.
   Kaynak: kaynak/yer-turu/tur.py */
var TUR={"Adres":["Address","Adresse","\u0410\u0434\u0440\u0435\u0441"],"Sokak / cadde":["Street","Stra\u00dfe","\u0423\u043b\u0438\u0446\u0430"],"Otel":["Hotel","Hotel","\u041e\u0442\u0435\u043b\u044c"],"D\u00fckk\u00e2n":["Shop","Gesch\u00e4ft","\u041c\u0430\u0433\u0430\u0437\u0438\u043d"],"Restoran":["Restaurant","Restaurant","\u0420\u0435\u0441\u0442\u043e\u0440\u0430\u043d"],"Market":["Supermarket","Supermarkt","\u0421\u0443\u043f\u0435\u0440\u043c\u0430\u0440\u043a\u0435\u0442"],"Eczane":["Pharmacy","Apotheke","\u0410\u043f\u0442\u0435\u043a\u0430"],"Tesis":["Facility","Einrichtung","\u041a\u043e\u043c\u043f\u043b\u0435\u043a\u0441"],"Kafe":["Caf\u00e9","Caf\u00e9","\u041a\u0430\u0444\u0435"],"Cadde / yol":["Road","Stra\u00dfe","\u0414\u043e\u0440\u043e\u0433\u0430"],"Apartman / site":["Apartment building","Wohngeb\u00e4ude","\u0416\u0438\u043b\u043e\u0439 \u0434\u043e\u043c"],"\u0130badethane":["Place of worship","Gebetsst\u00e4tte","\u041c\u0435\u0441\u0442\u043e \u043f\u043e\u043a\u043b\u043e\u043d\u0435\u043d\u0438\u044f"],"Bakkal / market":["Grocery store","Lebensmittelladen","\u041f\u0440\u043e\u0434\u0443\u043a\u0442\u043e\u0432\u044b\u0439 \u043c\u0430\u0433\u0430\u0437\u0438\u043d"],"Ofis":["Office","B\u00fcro","\u041e\u0444\u0438\u0441"],"Ana yol":["Main road","Hauptstra\u00dfe","\u0413\u043b\u0430\u0432\u043d\u0430\u044f \u0434\u043e\u0440\u043e\u0433\u0430"],"Site / konut alan\u0131":["Residential complex","Wohnanlage","\u0416\u0438\u043b\u043e\u0439 \u043a\u043e\u043c\u043f\u043b\u0435\u043a\u0441"],"Tarihi yer":["Historic site","Historische St\u00e4tte","\u0418\u0441\u0442\u043e\u0440\u0438\u0447\u0435\u0441\u043a\u043e\u0435 \u043c\u0435\u0441\u0442\u043e"],"Fast food":["Fast food","Fast Food","\u0424\u0430\u0441\u0442\u0444\u0443\u0434"],"E\u011flence / spor":["Leisure / sports","Freizeit / Sport","\u041e\u0442\u0434\u044b\u0445 / \u0441\u043f\u043e\u0440\u0442"],"Okul":["School","Schule","\u0428\u043a\u043e\u043b\u0430"],"Bar":["Bar","Bar","\u0411\u0430\u0440"],"Akaryak\u0131t":["Petrol station","Tankstelle","\u0410\u0417\u0421"],"Giyim":["Clothing shop","Modegesch\u00e4ft","\u041c\u0430\u0433\u0430\u0437\u0438\u043d \u043e\u0434\u0435\u0436\u0434\u044b"],"Banka":["Bank","Bank","\u0411\u0430\u043d\u043a"],"Park":["Park","Park","\u041f\u0430\u0440\u043a"],"Pansiyon":["Guest house","Pension","\u041f\u0430\u043d\u0441\u0438\u043e\u043d"],"Tepe":["Hill","H\u00fcgel","\u0425\u043e\u043b\u043c"],"Gezilecek yer":["Sight","Sehensw\u00fcrdigkeit","\u0414\u043e\u0441\u0442\u043e\u043f\u0440\u0438\u043c\u0435\u0447\u0430\u0442\u0435\u043b\u044c\u043d\u043e\u0441\u0442\u044c"],"Kamp":["Campsite","Campingplatz","\u041a\u0435\u043c\u043f\u0438\u043d\u0433"],"Kuaf\u00f6r":["Hairdresser","Friseur","\u041f\u0430\u0440\u0438\u043a\u043c\u0430\u0445\u0435\u0440\u0441\u043a\u0430\u044f"],"Apart":["Aparthotel","Aparthotel","\u0410\u043f\u0430\u0440\u0442-\u043e\u0442\u0435\u043b\u044c"],"Plaj":["Beach","Strand","\u041f\u043b\u044f\u0436"],"F\u0131r\u0131n":["Bakery","B\u00e4ckerei","\u041f\u0435\u043a\u0430\u0440\u043d\u044f"],"Turistik yer":["Tourist attraction","Touristenattraktion","\u0422\u0443\u0440\u0438\u0441\u0442\u0438\u0447\u0435\u0441\u043a\u043e\u0435 \u043c\u0435\u0441\u0442\u043e"],"Ara\u00e7 kiralama":["Car rental","Autovermietung","\u041f\u0440\u043e\u043a\u0430\u0442 \u0430\u0432\u0442\u043e"],"Mezra":["Hamlet","Weiler","\u0425\u0443\u0442\u043e\u0440"],"PTT":["Post office","Post","\u041f\u043e\u0447\u0442\u0430"],"Pazar yeri":["Marketplace","Marktplatz","\u0420\u044b\u043d\u043e\u043a"],"At\u00f6lye":["Workshop","Werkstatt","\u041c\u0430\u0441\u0442\u0435\u0440\u0441\u043a\u0430\u044f"],"Hastane":["Hospital","Krankenhaus","\u0411\u043e\u043b\u044c\u043d\u0438\u0446\u0430"],"Polis / jandarma":["Police","Polizei","\u041f\u043e\u043b\u0438\u0446\u0438\u044f"],"Kasap":["Butcher","Metzgerei","\u041c\u044f\u0441\u043d\u0430\u044f \u043b\u0430\u0432\u043a\u0430"],"Di\u015f hekimi":["Dentist","Zahnarzt","\u0421\u0442\u043e\u043c\u0430\u0442\u043e\u043b\u043e\u0433"],"AVM":["Shopping centre","Einkaufszentrum","\u0422\u043e\u0440\u0433\u043e\u0432\u044b\u0439 \u0446\u0435\u043d\u0442\u0440"],"Klinik":["Clinic","Klinik","\u041a\u043b\u0438\u043d\u0438\u043a\u0430"],"Spor tesisi":["Sports centre","Sportanlage","\u0421\u043f\u043e\u0440\u0442\u043a\u043e\u043c\u043f\u043b\u0435\u043a\u0441"],"Pub":["Pub","Pub","\u041f\u0430\u0431"],"Otopark":["Car park","Parkplatz","\u041f\u0430\u0440\u043a\u043e\u0432\u043a\u0430"],"Manav":["Greengrocer","Obst- und Gem\u00fcseladen","\u041e\u0432\u043e\u0449\u0438 \u0438 \u0444\u0440\u0443\u043a\u0442\u044b"],"Ma\u011faza":["Store","Gesch\u00e4ft","\u041c\u0430\u0433\u0430\u0437\u0438\u043d"],"Seyir yeri":["Viewpoint","Aussichtspunkt","\u0421\u043c\u043e\u0442\u0440\u043e\u0432\u0430\u044f \u043f\u043b\u043e\u0449\u0430\u0434\u043a\u0430"],"Hostel":["Hostel","Hostel","\u0425\u043e\u0441\u0442\u0435\u043b"],"Otogar":["Bus station","Busbahnhof","\u0410\u0432\u0442\u043e\u0432\u043e\u043a\u0437\u0430\u043b"],"Plaj tesisi":["Beach club","Strandclub","\u041f\u043b\u044f\u0436\u043d\u044b\u0439 \u043a\u043b\u0443\u0431"],"Anaokulu":["Kindergarten","Kindergarten","\u0414\u0435\u0442\u0441\u043a\u0438\u0439 \u0441\u0430\u0434"],"Motel":["Motel","Motel","\u041c\u043e\u0442\u0435\u043b\u044c"],"Tatil k\u00f6y\u00fc":["Holiday village","Feriendorf","\u041a\u0443\u0440\u043e\u0440\u0442\u043d\u044b\u0439 \u043a\u043e\u043c\u043f\u043b\u0435\u043a\u0441"],"M\u00fcze":["Museum","Museum","\u041c\u0443\u0437\u0435\u0439"],"Belediye / muhtarl\u0131k":["Municipal office","Gemeindeamt","\u041c\u0443\u043d\u0438\u0446\u0438\u043f\u0430\u043b\u0438\u0442\u0435\u0442"],"Su park\u0131":["Water park","Wasserpark","\u0410\u043a\u0432\u0430\u043f\u0430\u0440\u043a"],"Doktor":["Doctor","Arztpraxis","\u0412\u0440\u0430\u0447"],"B\u00fcfe":["Kiosk","Kiosk","\u041a\u0438\u043e\u0441\u043a"],"Sa\u011fl\u0131k":["Health centre","Gesundheitszentrum","\u041c\u0435\u0434\u0438\u0446\u0438\u043d\u0441\u043a\u0438\u0439 \u0446\u0435\u043d\u0442\u0440"],"Marina":["Marina","Jachthafen","\u041c\u0430\u0440\u0438\u043d\u0430"],"\u00dcniversite":["University","Universit\u00e4t","\u0423\u043d\u0438\u0432\u0435\u0440\u0441\u0438\u0442\u0435\u0442"],"Golf":["Golf","Golf","\u0413\u043e\u043b\u044c\u0444"],"Bungalov":["Bungalow","Bungalow","\u0411\u0443\u043d\u0433\u0430\u043b\u043e"],"Stadyum":["Stadium","Stadion","\u0421\u0442\u0430\u0434\u0438\u043e\u043d"],"Durak / istasyon":["Stop / station","Haltestelle / Bahnhof","\u041e\u0441\u0442\u0430\u043d\u043e\u0432\u043a\u0430 / \u0441\u0442\u0430\u043d\u0446\u0438\u044f"],"Terminal":["Terminal","Terminal","\u0422\u0435\u0440\u043c\u0438\u043d\u0430\u043b"],"Ada":["Island","Insel","\u041e\u0441\u0442\u0440\u043e\u0432"],"Havaliman\u0131":["Airport","Flughafen","\u0410\u044d\u0440\u043e\u043f\u043e\u0440\u0442"],"Otoyol":["Motorway","Autobahn","\u0410\u0432\u0442\u043e\u043c\u0430\u0433\u0438\u0441\u0442\u0440\u0430\u043b\u044c"],"\u0130skele":["Pier","Anleger","\u041f\u0440\u0438\u0447\u0430\u043b"],"\u0130stasyon":["Station","Bahnhof","\u0421\u0442\u0430\u043d\u0446\u0438\u044f"],"Meydan":["Square","Platz","\u041f\u043b\u043e\u0449\u0430\u0434\u044c"]};
function turAd(t){if(L==="tr")return t;var E=window.EKDIL,a=TUR[t];if(E&&E.kod===L&&E.tur&&E.tur[t])return E.tur[t];return a?a[L==="de"?1:L==="ru"?2:0]:""}
function acKur(k){
  var inp=$(k),ul=$(k+"l"),act=-1,res=[],resQ=null,tm=null,ctl=null,seq=0,own=[],ph=[],phQ=null,tmp=null,pseq=0;
  if(!inp||!ul)return;
  function aytMi(q){q=q.toLowerCase();return/^(ayt|hava|airp|flug|\u0430\u044d\u0440\u043e)/.test(q)||/havaliman|airport|flughafen|\u0430\u044d\u0440\u043e\u043f\u043e\u0440\u0442/.test(q)}
  function ek(x){var y=[];if(x.mahalle&&x.mahalle!==x.ad)y.push(x.mahalle);if(x.ilce&&x.ilce!==x.ad&&x.ilce!==x.mahalle)y.push(x.ilce);return y.join(", ")}
  function ayt(){return{id:"ayt",lab:T[L].ayt,alt:"AYT",ayt:1}}
  var YER={"K\u00f6y":1,"Semt":1,"Mahalle":1,"Mahalle / semt":1,"\u0130l\u00e7e merkezi / kasaba":1,"\u015eehir":1,"Mevki":1,"Eklenen yer":1};
  function cevir(a,q){var o=[],var1=false,gor={};
    (a||[]).forEach(function(x){
      if(x.tur==="Havaliman\u0131"&&/antalya/i.test(x.ad)){if(!var1){var1=true;o.unshift(ayt())}return}
      var e=ek(x),tu=YER[x.tur]||!x.tur?"":turAd(x.tur),al=(tu?tu+" \u00b7 ":"")+(e?e+" / ":"")+"Antalya",k=x.ad+"|"+(YER[x.tur]||!x.tur?"":x.tur)+"|"+(e||""); // alt sat\u0131r: "Mahalle, \u0130l\u00e7e / Antalya"
      if(gor[k])return;gor[k]=1;
      o.push({id:String(x.id),ad:x.ad,lab:x.ad+(e?" ("+e+")":""),alt:al})});
    if(!var1&&aytMi(q))o.unshift(ayt());
    return o}
  function hide(){ul.hidden=true;inp.setAttribute("aria-expanded","false");inp.removeAttribute("aria-activedescendant");act=-1}
  function show(){if(!res.length){hide();return}
    ul.innerHTML=res.map(function(h,i){return'<li role="option" id="'+k+'o'+i+'" data-i="'+i+'" aria-selected="false"'+(h.ayt?' class="ayt"':"")+"><span>"+xe(h.ad||h.lab)+"</span>"+(h.alt?"<small>"+xe(h.alt)+"</small>":"")+"</li>"}).join("");
    ul.hidden=false;inp.setAttribute("aria-expanded","true");act=-1}
  function mark(){[].forEach.call(ul.children,function(li,i){li.setAttribute("aria-selected",i===act)});
    if(act>=0){inp.setAttribute("aria-activedescendant",k+"o"+act);ul.children[act].scrollIntoView({block:"nearest"})}}
  /* liste: [elle yazılan başka il] + kendi verimiz (Antalya, fiyatlı) + Photon (Antalya dışı, yakın olan önce) */
  /* tam il / ilçe adı yazıldıysa önce o il ve ilçeleri; yoksa il / ilçe satırları otel ve Antalya sonuçlarının arkasında; en çok 10 satır */
  function birles(q){var Y=ilAra(q),oe=adVar(own,q),o=[],gor={},y,K=koAra(q),ka=K.ad.map(koSatir),ky=K.yer.map(koSatir),ex=Y.ex.length&&!oe,kf=ka.length&&(ex||koOn(own,K,q));
    if(Y.ex.length&&!oe)o=o.concat(Y.ex);else if(kf);else if(koYer(own,K))o.push((KOB[K.b]?ilceSatir("Mu\u011fla",KOB[K.b],K.b):serbest(q)));else if(ilDisi(q))o.push(serbest(q));
    else if(resQ===q&&!own.length&&!Y.ex.length&&!Y.dg.length&&!ka.length&&(y=yok(q)))o.push(y); // listede yok: "Fiyat sorunuz" sat\u0131r\u0131 (alandan \u00e7\u0131k\u0131nca da bu se\u00e7ilir)
    if(kf)o=o.concat(ka);if(ex||koYer(own,K))o=o.concat(ky.slice(0,5));o=o.concat(own);if(!kf)o=o.concat(ka);if(Y.ex.length&&oe)o=o.concat(Y.ex);o=o.concat(Y.dg,ky);if(phQ===q)o=o.concat(ph);
    res=o.filter(function(h){var k=h.id+"|"+h.lab;if(gor[k])return false;gor[k]=1;return true}).slice(0,10);not(!res.length)}
  function not(g){var e=$("onote");if(!e)return;if(g){e.textContent=T[L].nf;e.dataset.k=k;e.hidden=false}else if(e.dataset.k===k)e.hidden=true}
  function pick(h){hide();not(false);noktaAyarla(k,h.disi?{id:h.id,lab:h.lab,disi:1,ll:h.ll||"",g:h.g||h.lab,uz:h.uz||null,bil:h.bil?1:0}:{id:h.id,lab:h.lab},false);if(document.activeElement===inp)inp.blur()} // klavye kapan\u0131r; tekrar dokununca do\u011frudan yaz\u0131l\u0131r
  function ara(q,cb){
    if(ctl)try{ctl.abort()}catch(e){}
    ctl=window.AbortController?new AbortController():null;var my=++seq,c=temiz(q),sg=ctl?{signal:ctl.signal}:{};
    function al(s,f){fetch(HM+"?islem=ara&q="+encodeURIComponent(s),sg)
    .then(function(r){if(!r.ok)throw 0;return r.json()})
    .then(function(j){if(!j||!j.ok||!Array.isArray(j.s))throw 0;if(my===seq)f(j.s)}) // hata / limit yanıtı "bulunamadı" sayılmaz
    .catch(function(e){if(my===seq&&!(e&&e.name==="AbortError"))cb(null)})}
    var yk=0;function bit(a){if(a.length||yk){cb(cevir(a,q));return}var f=yakin(c?c.t:q); // hiç sonuç yok: harf yanlışı mı ("Bellek")
      if(!f){cb(cevir(a,q));return}yk=1;al(f,function(b){bit(b.length?bir(b,f):b)})}
    function bol(x,f){var y=kayit(x);if(y)al(y,f);else f([])}                        // "\u015eehir \u0130\u00e7i" \u2192 "Muratpa\u015fa"
    if(!c)al(q,function(a){if(a.length)bit(bir(a,q));else bol(q,bit)});                   // yaz\u0131ld\u0131\u011f\u0131 gibi
    else if(c.k)al(c.t,function(a){if(a.length)bit(c.il?sirala(a,c.il):bir(a,c.t));else bol(c.t,function(b){if(b.length)bit(sirala(b,c.il));else al(q,bit)})}); // "Finike Antalya" \u2192 "Finike"
    else al(q,function(a){if(icer(a,q))bit(a);else al(c.t,function(b){if(b.length||!yakin(c.t))bit(b.length?b:a);else bit([])})})}
  /* alanda yazı var ama listeden seçilmediyse: en uygun (ilk) sonuç seçilir */
  function coz(cb){
    var sel=k==="nf"?PA:PB,q=inp.value.trim();
    if(sel){cb(true);return}
    if(!q&&DEF[k]){noktaAyarla(k,DEF[k],true);cb(true);return} // bo\u015f b\u0131rak\u0131ld\u0131: varsay\u0131lan yer geri gelir
    if(q.length<2){cb(false);return}
    if(ilDisi(q)){pick(ilkSecim(q,[]));cb(true);return} // ba\u015fka bir il yaz\u0131ld\u0131: il sat\u0131r\u0131 ya da elle yaz\u0131lan yer
    if(resQ===q){var s0=ilkSecim(q,own);if(s0){pick(s0);cb(true);return}}
    ara(q,function(a){var s0=a&&inp.value.trim()===q?ilkSecim(q,a):null;if(s0){pick(s0);cb(true)}else{if(a&&!a.length)not(true);cb(false)}})}
  window["coz_"+k]=coz;
  inp.addEventListener("input",function(){
    if(k==="nf")PA=null;else PB=null;SOFT[k]=false;inp.classList.remove("soft");inp.placeholder=T[L].pnf;hesap();
    var q=inp.value.trim();clearTimeout(tm);clearTimeout(tmp);
    if(q.length<2){not(false);own=[];res=!q||aytMi(q)?[ayt()]:[];resQ=q;show();return}
    ilYukle(function(){if(resQ===q){birles(q);if(document.activeElement===inp)show()}});
    if(!KO)koYukle(function(){if(resQ===q&&inp.value.trim()===q){birles(q);if(document.activeElement===inp)show()}});
    tm=setTimeout(function(){ara(q,function(a){if(a===null||inp.value.trim()!==q)return;own=a;resQ=q;birles(q);if(document.activeElement===inp)show()})},220);
    if(q.length>=3)tmp=setTimeout(function(){var my=++pseq;phAra(q,function(a){if(my!==pseq||inp.value.trim()!==q)return;ph=a;phQ=q;
      if(resQ===q){birles(q);if(document.activeElement===inp)show()}})},350)});
  inp.addEventListener("focus",function(){
    var sel=k==="nf"?PA:PB;ilYukle();koYukle();
    if(sel&&!SOFT[k]){SOFT[k]=true;DEF[k]=sel;alanGoster(k)} // se\u00e7ili yer yer tutucuya ge\u00e7er: misafir silmeden yazar, bo\u015f b\u0131rak\u0131rsa ayn\u0131 yer kal\u0131r
    if(!inp.value.trim()){own=[];res=[ayt()];resQ="";show()}});
  inp.addEventListener("keydown",function(e){
    if(e.key==="ArrowDown"&&res.length){e.preventDefault();if(ul.hidden)show();act=(act+1)%res.length;mark()}
    else if(e.key==="ArrowUp"&&res.length){e.preventDefault();act=(act<=0?res.length:act)-1;mark()}
    else if(e.key==="Enter"&&!ul.hidden&&res.length){e.preventDefault();pick(res[act>=0?act:0])}
    else if(e.key==="Escape")hide()});
  inp.addEventListener("blur",function(){setTimeout(function(){if(document.activeElement===inp)return;hide();coz(function(){})},180)});
  ul.addEventListener("mousedown",function(e){e.preventDefault()});
  ul.addEventListener("click",function(e){var li=e.target.closest("li");if(li)pick(res[+li.dataset.i])});
  document.addEventListener("click",function(e){if(!e.target.closest||!e.target.closest(".ac"))hide()})}

function build(){
  paxOpts();kodlar();ftKur();
  var pr=document.body.getAttribute("data-region")||"Lara",bi=-1; // Nereye: b\u00f6lge sayfas\u0131nda o b\u00f6lge, di\u011fer sayfalarda Lara
  R.forEach(function(r,i){if(r[0]===pr)bi=i});
  noktaAyarla("nf",aytNokta(),true);if(bi>=0)noktaAyarla("nt",bolgeNokta(bi),true);
  acKur("nf");acKur("nt");["saat","rsaat","rpick","ftime"].forEach(saatKur);
  $("rbk").addEventListener("change",function(){rbkEl=true;hesap()});
  FIELDS.forEach(function(id){var e=$(id);if(e)e.addEventListener("input",function(){isaret(id,false)})})}

/* Fiyat kutusu: her transferin ücreti ayrı (o transferde sürücüye ödenir), en altta toplam */
function hesap(){
  if(!$("frm"))return;
  yolcu();kurNot();
  var t=T[L],gd=$("gd").checked,vv=veh(),q=vv==="midi",n=+$("kisi").value||1,aH=haVar(PA),bH=haVar(PB);
  $("ls").textContent=t[aH?"lsa":"lsp"];ftSet(aH,bH);
  $("lrsl").textContent=t[aH?"lrs":bH?"lrs2":"lrs3"];
  $("rpw").hidden=!aH;if(!aH){$("rpf").hidden=true;saatYaz("rpick","")}
  rpSet();
  $("ucw").hidden=!(aH||bH);
  $("yon").textContent=t[gd?"rt":"ow"];
  $("rd").hidden=!gd;$("pfn2").hidden=!gd;$("exh").hidden=!gd;$("rbkw").hidden=!gd;
  var bk=$("ebk").checked?(+$("ebkn").value||1):0;
  if(!rbkEl)$("rbk").value=String(Math.min(bk,4));
  $("ra").textContent=PA?PA.lab:"\u2013";$("rb").textContent=PB?PB.lab:"\u2013";
  var f=null,ayni=PA&&PB&&PA.id===PB.id,ds=!!(PA&&PB&&!ayni&&(PA.disi||PB.disi));
  if(PA&&PB&&!ayni&&!ds){f=FY[PA.id+"|"+PB.id];if(!f)fiyatAl(PA.id,PB.id)}
  var fe=$("fiyat"),xn=$("exn");
  var dsf=ds&&!uzGuz(PA,PB);fe.classList.toggle("q",q||dsf);if($("vqn"))$("vqn").hidden=!q||dsf;
  var uz=ds?uzGuz(PA,PB):null;
  if(uz)f={km:uz[2],p13:uz[3],p46:uz[4],psp:uz[5],uz:uz}; // Antalya d\u0131\u015f\u0131 sabit fiyat listesi
  else if(ds){ // Antalya d\u0131\u015f\u0131, tabloda yok: fiyat ve km yok, harita adresle
    FQ={ds:1};$("rmin").textContent="\u2013";$("rkm").textContent=t.kmh;fe.textContent=t.fs;xn.textContent=(PA&&PA.bil)||(PB&&PB.bil)?t.fsb:t.fsn;xn.hidden=false;
    haritaYaz("https://maps.google.com/maps?hl="+L+"&saddr="+encodeURIComponent(gAdr(PA))+"&daddr="+encodeURIComponent(gAdr(PB))+"&output=embed");
    return}
  if(!f||f.hata){FQ=null;$("rmin").textContent="\u2013";$("rkm").textContent="";fe.textContent=(PA&&PB&&!ayni&&!f)?"\u2026":"\u2013";xn.hidden=true;
    if(f&&f.hata&&PA&&PB){xn.textContent=t.ferr;xn.hidden=false}
    return}
  if(f.uz){$("rmin").textContent="\u2013";$("rkm").textContent="\u2248 "+f.km+" km ("+t.tah+")"}
  else{$("rmin").textContent="\u2248 "+f.dk+" "+t.um;$("rkm").textContent=String(f.km).replace(".",",")+" "+t.uk}
  var ex=exData(),b2=bebek2Ucret(),base=vv==="sprinter"?f.psp:(n>3?f.p46:f.p13),l1=base+ex.total,l2=base+b2,top=l1+(gd?l2:0);
  FQ={base:base,l1:l1,l2:l2,top:top,ex:ex,b2:b2,f:f};
  if(q){fe.textContent=t.vq;xn.hidden=true}
  else{var fo=fxOn();
    fe.textContent=fo?pf(fxr(l1)+(gd?fxr(l2):0)):tl(top);
    var s=gd?t.l1s+": "+para(l1)+" \u00b7 "+t.l2s+": "+para(l2):(ex.total&&!fo?t.trf+" "+tl(base)+" + "+t.ek+" "+tl(ex.total):"");
    xn.textContent=s;xn.hidden=!s}
  kurNot()
  haritaYaz(f.uz?"https://maps.google.com/maps?hl="+L+"&saddr="+encodeURIComponent(gAdr(PA))+"&daddr="+encodeURIComponent(gAdr(PB))+"&output=embed"
    :"https://maps.google.com/maps?hl="+L+"&saddr="+f.alat+","+f.alon+"&daddr="+f.blat+","+f.blon+"&output=embed")}

/* Sayfa açılınca güncel fiyatlar (yönetim panelindeki Fiyat ayarları değişmiş olabilir) */
function canliFiyat(){
  var el=document.querySelectorAll("[data-fb]");if(!el.length||!window.fetch)return;
  var ad={},ids=[],ix={};[].forEach.call(el,function(e){ad[e.dataset.fb]=1});
  R.forEach(function(r,i){if(ad[r[0]]){ids.push("b:"+r[1]);ix["b:"+r[1]]=i}});
  if(!ids.length)return;
  fetch(HM+"?islem=liste&ids="+encodeURIComponent(ids.join(","))).then(function(x){return x.json()}).then(function(j){
    if(!j||!j.f)return;
    Object.keys(j.f).forEach(function(id){var i=ix[id],y=j.f[id];if(i===undefined||!y)return;R[i][2]=y.p13;R[i][3]=y.p46;R[i][4]=y.psp});
    CARDS=1;kartYaz()}).catch(function(){})}
var CARDS=0;
/* bölge kartları / tablolar: canlı fiyat ve seçili para birimiyle */
function kartYaz(){
  [].forEach.call(document.querySelectorAll("[data-fb]"),function(e){var r=null;R.forEach(function(x){if(x[0]===e.dataset.fb)r=x});if(!r)return;
    var k=e.dataset.fk,m=/x2$/.test(k)?2:1,v={p13:r[2],p46:r[3],psp:r[4]}[k.replace("x2","")];
    if(!e.dataset.tl)e.dataset.tl=e.textContent.replace(/\D/g,"");if(!CARDS&&+e.dataset.tl)v=e.dataset.tl/m; /* canlı liste gelene kadar sayfada yazan fiyat */
    if(v&&(CARDS||fxOn()||e.dataset.cv))e.textContent=para(v,m),e.dataset.cv=fxOn()?"1":""});exLab()}
/* kur: sunucudan (siteyle uygulama aynı kuru kullanır) */
function kurAl(){if(!window.fetch)return;
  fetch(HM+"?islem=kur").then(function(x){return x.json()}).then(function(j){
    if(j&&j.ok&&j.kur&&j.kur.EUR>0&&j.kur.USD>0&&j.kur.GBP>0){KUR={TRY:1,EUR:+j.kur.EUR,USD:+j.kur.USD,GBP:+j.kur.GBP};KURT=j.tarih||""}
    else{kurYedek();return}
    KSRC="";curSync();hesap();kartYaz()}).catch(function(){kurYedek()})}
/* sunucu kuru veremezse tarayıcı herkese açık kur servislerinden doğrular (TL'de kalınmaz); rezervasyonda bu kur sunucuya "pk" olarak bildirilir */
var KSRC="";
function kurYedek(){if(KUR&&KSRC===""){curSync();hesap();return}
  if(CUROTO){CUR="TRY";CUROTO=false;curSync();hesap();return}
  var K=[["https://open.er-api.com/v6/latest/TRY",function(j){return j&&j.rates}],["https://api.frankfurter.dev/v1/latest?base=TRY&symbols=EUR,USD,GBP",function(j){return j&&j.rates}],
    ["https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/try.json",function(j){var r=j&&j.try;return r&&{EUR:r.eur,USD:r.usd,GBP:r.gbp}}],
    ["https://latest.currency-api.pages.dev/v1/currencies/try.json",function(j){var r=j&&j.try;return r&&{EUR:r.eur,USD:r.usd,GBP:r.gbp}}]];
  function dene(i){if(i>=K.length){curSync();hesap();return}
    fetch(K[i][0]).then(function(x){return x.json()}).then(function(j){var r=K[i][1](j);
      if(r&&r.EUR>0.0005&&r.USD>0.0005&&r.GBP>0.0005&&r.EUR<1&&r.USD<1&&r.GBP<1){KUR={TRY:1,EUR:1/r.EUR,USD:1/r.USD,GBP:1/r.GBP};KSRC="istemci";KURT="";curSync();hesap();kartYaz()}else dene(i+1)}).catch(function(){dene(i+1)})}
  dene(0)}
function curSync(){var w=$("curo");if(!w)return;
  [].forEach.call(w.querySelectorAll("input"),function(i){i.checked=i.value===CUR})}
function curSec(c){CUR=c;CUROTO=false;try{localStorage.setItem("aav.cur",c)}catch(e){}
  if(c!=="TRY"&&!KUR)kurAl();else{hesap();kartYaz()}}
function kurNot(){var n=$("kurn"),t=T[L];if(!n)return;
  if(CUR==="TRY"||(CUROTO&&!KUR)){n.hidden=true;return}
  n.hidden=false;n.textContent=KUR?t.kurn.replace("{k}",kurYaz()):t.kurx}
/* Antalya dışı fiyat listesi: yönetim panelinden değişmiş olabilir; sunucudaki güncel liste gömülü listenin yerine geçer */
function uzakAl(){if(!$("frm")||!window.fetch)return;
  fetch(HM+"?islem=uzak").then(function(x){return x.json()}).then(function(j){
    if(j&&j.ok&&j.u&&j.u.length>3){UZ=j.u;hesap()}}).catch(function(){})}
function ayarAl(){if(!$("frm")||!window.fetch)return;
  fetch(HM+"?islem=ayar").then(function(x){return x.json()}).then(function(j){if(j&&j.ekstra){window.EXP=j.ekstra;EXOK=1;exLab();hesap()}}).catch(function(){})}

function xe(s){return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;")}
/* 2+ yolcu seçildiğinde diğer yolcuların ad soyad alanlarını gösterir (isteğe bağlı; yalnızca 1. yolcu zorunlu).
   6'dan fazla yolcuda (Sprinter / Midibüs) tek bir isteğe bağlı kutu gösterilir. */
function yolcu(){
  if(!$("ypx")||!$("kisi"))return;
  var t=T[L],n=+$("kisi").value||1,i,w,la=document.querySelector('label[for="ad"]'),big=n>6;
  $("ypx").hidden=n<2;
  for(i=2;i<=6;i++){
    w=$("yw"+i);w.hidden=big||i>n;
    w.querySelector("label").textContent=t.yn.replace("{n}",i);$("y"+i).placeholder=t.py}
  if($("yxw"))$("yxw").hidden=!big;
  if(la)la.textContent=n>=2?t.y1:t.la}
/* diğer yolcuların dolu olan adları (sırayla) */
function digerYolcular(np){
  var a=[],i,x;
  if(np>6){($("yx").value||"").split(/[\n,;]+/).forEach(function(z){z=z.trim();if(z.length>=2)a.push(z.slice(0,80))})}
  else for(i=2;i<=np;i++){x=$("y"+i).value.trim();if(x.length>=2)a.push(x.slice(0,80))}
  return a.slice(0,np-1)}

function soc(){document.querySelectorAll("a[data-soc]").forEach(function(a){var u=SOCIAL[a.dataset.soc];if(u)a.href=u})}

function dil(d){
  var t=T[d];L=d;document.documentElement.lang=d;
  document.querySelectorAll("[data-t]").forEach(function(e){if(t[e.dataset.t])e.textContent=t[e.dataset.t]});
  document.querySelectorAll("[data-ta]").forEach(function(e){if(t[e.dataset.ta])e.setAttribute("aria-label",t[e.dataset.ta])});
  document.querySelectorAll(".kwl a").forEach(function(a){a.textContent=a.dataset[d]||a.dataset.tr});
  document.querySelectorAll(".pp").forEach(function(e){e.textContent=t.pp});document.querySelectorAll(".um").forEach(function(e){e.textContent=t.um});document.querySelectorAll(".uk").forEach(function(e){e.textContent=t.uk});
  document.querySelectorAll(".lg[data-l]").forEach(function(b){if(b.dataset.l===d)b.setAttribute("aria-current","true");else b.removeAttribute("aria-current")});
  if($("hb"))$("hb").setAttribute("aria-label",t.mb);
  if($("frm")){
    document.querySelectorAll("#kisi option").forEach(function(e){e.textContent=e.value+" "+t.pp});
    kodlar();$("tkod").setAttribute("aria-label",t.lc);EXT.forEach(function(x){$(x[1]).setAttribute("aria-label",t.adt)});
    ["nf","nt"].forEach(function(k){var p=k==="nf"?PA:PB;if(p&&p.id==="ayt")p.lab=t.ayt;if(DEF[k]&&DEF[k].id==="ayt")DEF[k].lab=t.ayt;alanGoster(k)});exLab();$("eposta").placeholder=t.pe;$("ad").placeholder=t.pa;$("tel").placeholder=t.ph;$("ucus").placeholder="TK 2314";if(window.slLab)slLab();
    hesap()}
  if($("cmsg")){$("cad").placeholder=t.pa;$("cem").placeholder=t.pe}
}
/* Her dilin kendi adresi var (/en/, /de/, /ru/): dil seçimi o dildeki aynı sayfaya gider */
function dilSec(d){var a=document.querySelector('a.lg[data-l="'+d+'"]');try{localStorage.setItem("lg2",d)}catch(e){}if(a&&d!==L)location.href=a.getAttribute("href");else dil(d)}

function sec(i){noktaAyarla("nf",aytNokta(),true);noktaAyarla("nt",bolgeNokta(i),true);$("rezervasyon").scrollIntoView({behavior:"smooth"})}
function tr(s){return s?s.split("-").reverse().join("."):"-"}
document.addEventListener("keydown",function(e){if(!$("okm")||$("okm").hidden)return;
  if(e.key==="Escape")yeni();
  else if(e.key==="Tab"){var f=$("okm").querySelectorAll("button,a[href]");if(!f.length)return;var a=f[0],z=f[f.length-1];
    if(e.shiftKey&&(document.activeElement===a||document.activeElement===$("ok"))){e.preventDefault();z.focus()}else if(!e.shiftKey&&document.activeElement===z){e.preventDefault();a.focus()}}});
function yeni(){if(gonder.done){location.reload();return}$("okm").hidden=true;$("frm").hidden=false;document.body.classList.remove("okopen");var s=$("send");if(s){try{s.focus()}catch(e){}}}
function adetGoster(){EXT.forEach(function(x){var c=$(x[0]),q=$(x[0]+"q");if(c&&q)q.hidden=!c.checked})}
(function(){EXT.forEach(function(x){var c=$(x[0]),n=$(x[1]);if(c)c.addEventListener("change",function(){adetGoster();hesap()});if(n)n.addEventListener("change",hesap)});adetGoster()})();

function isaret(id,kotu){var e=$(id);if(!e)return;if(e.type==="hidden"&&$(id+"_w"))e=$(id+"_w");e.classList.toggle("bad",kotu);if(kotu)e.setAttribute("aria-invalid","true");else e.removeAttribute("aria-invalid")}
function etiket(id){var l=document.querySelector('label[for="'+id+'"]')||document.querySelector('label[for="'+id+'_s"]');return l?l.textContent.trim():id}
/* Saat seçimi: saat ve dakika iki ayrı listeden seçilir; değer gizli alanda SS:DD olarak tutulur */
function saatYaz(id,v){var m=/^(\d\d):(\d\d)$/.exec(v||""),h=$(id+"_s"),d=$(id+"_d");if(!h)return;h.value=m?m[1]:"";d.value=m?m[2]:"";$(id).value=m?v:""}
/* form-saat: havalimanına giderken (nereye havalimanı, nereden değil) saat hücresi ikiye bölünür: solda Alınış saati (#saat), sağda Uçuş saati (#ftime);
   ikisi de isteğe bağlı (rezervasyon.php aynı kuralı uygular). Yeni sütun/satır yok; diğer yönlerde hücre eskisi gibi. */
var FT={tr:"U\u00e7u\u015f Saati",en:"Flight Time",de:"Abflugzeit",ru:"\u0412\u0440\u0435\u043c\u044f \u0432\u044b\u043b\u0435\u0442\u0430"};
function ftKur(){var w=$("saat_w");if(!w||$("ftime_w"))return;var c=w.parentNode,fl=document.createElement("label"),fw=w.cloneNode(true),s=fw.querySelectorAll("select"),hi=fw.querySelector("input");
  if(s.length!==2||!hi)return;fl.id="lft";fl.htmlFor="ftime_s";fw.id="ftime_w";fw.classList.remove("bad");fw.removeAttribute("aria-invalid");s[0].id="ftime_s";s[1].id="ftime_d";s[0].removeAttribute("data-ta");s[1].removeAttribute("data-ta");s[0].value="";s[1].value="";hi.id="ftime";hi.value="";
  fl.style.display="none";fw.style.display="none";c.appendChild(fl);c.appendChild(fw)}
/* stil yalnız JS ile (CSP: satır içi <style> yok); kapalıyken tüm değerler boş = hücre eskisi gibi */
function ftSt(e,o,on){for(var k in o)e.style[k]=on?o[k]:""}
function ftGor(on){var w=$("saat_w"),f=$("ftime_w");if(!w||!f)return;
  ftSt(w.parentNode,{display:"grid",gridTemplateColumns:"minmax(0,1fr) minmax(0,1fr)",gridTemplateRows:"auto auto",gridAutoFlow:"column",columnGap:"10px",alignItems:"end"},on);
  $("lft").style.display=on?"block":"none";f.style.display=on?"flex":"none";ftSt($("ls"),{minWidth:"0",overflowWrap:"break-word"},on);ftSt($("lft"),{minWidth:"0",overflowWrap:"break-word"},on);
  [w,f].forEach(function(x){ftSt(x,{gap:"3px"},on);[].forEach.call(x.querySelectorAll("select"),function(e){ftSt(e,{paddingLeft:"0",paddingRight:"0",webkitAppearance:"none",appearance:"none",backgroundImage:"none",minHeight:"44px",fontSize:"16px"},on)})})}
function ftSet(aH,bH){var w=$("saat_w"),on=!!(bH&&!aH);if(!w||!$("ftime_w"))return;ftGor(on);$("ls").classList.toggle("rq",!on);$("lft").textContent=FT[L]||FT.en;["s","d"].forEach(function(k){var e=$("ftime_"+k),o=$("saat_"+k);if(e&&o)e.setAttribute("aria-label",$("lft").textContent+" \u2013 "+(o.getAttribute("aria-label")||""))});var r=$("lrsl");if(r)r.classList.toggle("rq",!aH)}
function saatKur(id){var h=$(id+"_s"),d=$(id+"_d"),x=$(id);if(!h||!d)return;
  function yaz(){if(h.value&&!d.value)d.value="00";x.value=h.value&&d.value?h.value+":"+d.value:"";isaret(id,false);if(window.hesap)hesap()}
  h.addEventListener("change",yaz);d.addEventListener("change",yaz)}

function gonder(){
  var t=T[L];
  /* yazılıp listeden seçilmemiş yerler önce çözülür (en uygun sonuç seçilir) */
  ["nf","nt"].forEach(function(k){var s=k==="nf"?PA:PB;if(!s&&!$(k).value.trim()&&DEF[k])noktaAyarla(k,DEF[k],true)});
  if(!gonder.c){var bek=0,son=function(){if(--bek===0){gonder.c=1;try{gonder()}finally{gonder.c=0}}};
    ["nf","nt"].forEach(function(k){var s=k==="nf"?PA:PB;if(!s&&$(k).value.trim().length>=2&&window["coz_"+k])bek++});
    if(bek){["nf","nt"].forEach(function(k){var s=k==="nf"?PA:PB;if(!s&&$(k).value.trim().length>=2&&window["coz_"+k])window["coz_"+k](son)});return}}
  var gd=$("gd").checked,miss=[],bad=[],ex=[],v=function(id){return $(id).value.trim()},aH=haVar(PA),bH=haVar(PB);
  FIELDS.forEach(function(id){isaret(id,false)});
  function chk(id,ok){if(!ok){isaret(id,true);miss.push(id);bad.push(id)}}
  function flag(id,msg){isaret(id,true);if(bad.indexOf(id)<0)bad.push(id);if(ex.indexOf(msg)<0)ex.push(msg)}
  chk("nf",!!PA);chk("nt",!!PB);
  if(PA&&PB&&PA.id===PB.id)flag("nt",t.nsame);
  chk("ad",v("ad").length>=2);
  var np=+$("kisi").value||1;
  chk("tel",telNo().length>=8&&telNo().length<=15);
  var n2=v("tel2")?telNo("tel2","tkod2"):"";if(v("tel2")&&(n2.length<8||n2.length>15))flag("tel2",(T2[L]||T2.en)[3]);
  chk("eposta",v("eposta").length<=120&&/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v("eposta")));
  if(aH||bH)chk("ucus",v("ucus").length>=3&&/\d/.test(v("ucus")));
  chk("tarih",!!v("tarih"));if(!(bH&&!aH))chk("saat",!!v("saat"));
  if(gd){chk("rtar",!!v("rtar"));if(!aH)chk("rsaat",!!v("rsaat"))}
  if(v("tarih")&&v("tarih")<bugun())flag("tarih",t.errd);
  if(gd&&v("rtar")&&v("tarih")){
    if(v("rtar")<v("tarih"))flag("rtar",t.errr);
    else if(v("rtar")===v("tarih")&&v("rsaat")&&v("saat")&&v("rsaat")<=v("saat"))flag("rsaat",t.errr)}
  if(bad.length){
    var msg=miss.length?t.err+" "+FIELDS.filter(function(id){return miss.indexOf(id)>=0}).map(etiket).join(", ")+".":"";
    if(ex.length)msg+=(msg?" ":"")+ex.join(" ");
    $("err").textContent=msg;
    var f0=FIELDS.filter(function(id){return bad.indexOf(id)>=0})[0];if(f0)($(f0+"_s")||$(f0)).focus();
    return}
  var ds=!!(PA.disi||PB.disi),uz=ds?uzGuz(PA,PB):null,fk=PA.id+"|"+PB.id,fy=uz?{km:uz[2],dk:""}:ds?{km:"",dk:""}:FY[fk]; // ds: Antalya d\u0131\u015f\u0131; uz: sabit fiyat listesinde
  if(!fy){gonder.bekle=1;$("err").textContent="\u2026";fiyatAl(PA.id,PB.id);return}
  if(fy.hata){if(fy.gecici)delete FY[fk];$("err").textContent=t.ferr;return}
  hesap();
  $("err").textContent="";
  var Q=FQ,vv=veh(),q2=vv==="midi",fs=q2||(ds&&!uz),a=$("ad"),num=telNo(),nb2=bebek2(),
  no=gonder.ref||(gonder.ref="AAV-"+Math.floor(10000+Math.random()*90000)),ln="\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501\u2501",
  km=String(fy.km).replace(".",","),yl=digerYolcular(np),xd=exData(),ekl=[],ekT=[];
  xd.items.forEach(function(x){var nt=x.cost?" (+"+tl(x.cost)+")":x.id==="ebk"?" (\u00fccretsiz)":"",ns=x.cost?" (+"+tl(x.cost)+")":x.id==="ebk"?" ("+t.fr+")":"";
    ekl.push(T.tr[x.lab]+" \u00d7 "+x.n+nt);ekT.push(t[x.lab]+" \u00d7 "+x.n+ns)});
  var P={ref:no,lang:L,veh:vv,a:PA.id,b:PB.id,alab:PA.lab,blab:PB.lab,all:PA.ll||"",bll:PB.ll||"",uzk:uz?uz[0]+"|"+uz[1]:"",adr:v("adr"),gd:gd?1:0,name:a.value.trim(),pax:np,others:yl,tel:"+"+num,tel2:n2&&n2!==num?"+"+n2:"",email:v("eposta"),
    flight:(aH||bH)?v("ucus"):"",date:v("tarih"),time:v("saat"),ftime:(bH&&!aH)?v("ftime"):"",rdate:gd?v("rtar"):"",rtime:gd?v("rsaat"):"",rpick:(gd&&aH)?v("rpick"):"",
    baby:exQty().baby,beer:exQty().beer,redbull:exQty().redbull,flower:exQty().flower,champ:exQty().champ,baby2:nb2,fiyat:fs?0:Q.top,pb:(!fs&&fxOn())?CUR:"",pk:(!fs&&fxOn()&&KSRC==="istemci")?Math.round(KUR[CUR]*10000)/10000:"",web:$("web").value};
  if(gonder.busy)return;
  var sb=$("send"),sbt=sb.textContent;gonder.busy=1;sb.disabled=true;sb.textContent=t.snd;$("err").textContent="";
  function bitti(){gonder.busy=0;sb.disabled=false;sb.textContent=T[L].send}
  function hata(j,st){bitti();var tt=T[L];$("err").textContent=(st===429||(j&&/limit|cok|\u00e7ok/i.test(j.hata||"")))?tt.sndR:tt.sndE}
  var ctl=window.AbortController?new AbortController():null,to=setTimeout(function(){if(ctl)ctl.abort()},30000);
  fetch("/rezervasyon.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(P),signal:ctl?ctl.signal:undefined})
    .then(function(x){var st=x.status;return x.json().then(function(j){return{st:st,j:j}},function(){return{st:st,j:null}})})
    .then(function(o){clearTimeout(to);if(!(o.j&&o.j.ok)){hata(o.j,o.st);return}bitti();onayGoster(o.j)})
    .catch(function(){clearTimeout(to);hata(null,0)});
  function onayGoster(j){
    gonder.ref="";gonder.done=1;
    var ml=$("okmail"),t=T[L];
    ml.textContent=t[j.guest?"em2":"em3"].replace("{e}",P.email);
    adsEv("book",fs?{transaction_id:no}:{value:Q.top,currency:"TRY",transaction_id:no});
    $("okno").textContent=j.ref||no;
    var rows=[[t.leg1,PA.lab+" \u2192 "+PB.lab],[t.lt,(tr(v("tarih"))+" "+v("saat")).trim()]];if(P.ftime)rows.push([FT[L]||FT.en,P.ftime]);
    if(gd)rows.push([t.leg2,PB.lab+" \u2192 "+PA.lab],[t.lt,(tr(v("rtar"))+" "+v("rsaat")).trim()]);
    rows.push([t.lv.split(" (")[0],VNAME[vv]],[t.lk,np+" "+t.pp]);
    if(yl.length)rows.push([t.yd,[a.value.trim()].concat(yl).join(", ")]);
    if(ekT.length)rows.push([t.ek,ekT.join(", ")]);
    if(nb2)rows.push([t.rbk,String(nb2)]);
    var pb=(!fs&&j.pb&&j.pb.kod&&j.pb.kod===P.pb)?j.pb:null,S=SYM[P.pb]||"";
    rows.push([t.np,(ds&&!uz)?t.fs:q2?t.vq:pb?pf(pb.toplam,P.pb)+(gd?" ("+t.l1s+" "+pf(pb.l1,P.pb)+" \u00b7 "+t.l2s+" "+pf(pb.l2,P.pb)+")":""):tl(Q.top)+(gd?" ("+t.l1s+" "+tl(Q.l1)+" \u00b7 "+t.l2s+" "+tl(Q.l2)+")":"")]);
    if(pb)rows.push([t.kur2,"1 "+pb.kod+" = "+String(Math.round(pb.kur*100)/100).replace(".",",")+" TL"]);
    $("oksum").innerHTML=rows.map(function(x){return"<div><span>"+xe(x[0])+"</span><b>"+xe(x[1])+"</b></div>"}).join("");
    $("ok").querySelector("[data-t=ok1]").textContent=t.ok1;$("ok").querySelector("[data-t=ok3]").textContent=t.ok3;
    $("frm").hidden=true;$("okm").hidden=false;document.body.classList.add("okopen");[].forEach.call(document.querySelectorAll("body>*:not(#okm)"),function(e){if(e.tagName!=="SCRIPT")e.inert=true});$("ok").focus();$("rezervasyon").scrollIntoView({behavior:"smooth"})}}

/* "Mobil uygulamayı yükle": telefon simgesi; dokununca açılır/kapanır, dışarı dokunulunca ya da Esc ile kapanır; bağlantı uygulamanın yükleme penceresini açar */
/* ---------- Menü (açılır liste + mobil menü) ---------- */
(function(){
  var hd=$("hdr"),hb=$("hb"),dd=document.querySelector(".dd"),db=$("ddb"),hov=false,tm=null;
  if(!hd||!hb||!dd||!db)return;
  var WD=window.matchMedia("(min-width:960px)");
  function setDD(o){dd.classList.toggle("open",o);db.setAttribute("aria-expanded",o?"true":"false");if(!o)hov=false}
  function setM(o){hd.classList.toggle("mopen",o);hb.setAttribute("aria-expanded",o?"true":"false");if(!o)setDD(false)}
  db.addEventListener("click",function(){if(hov){hov=false;return}setDD(!dd.classList.contains("open"))});
  hb.addEventListener("click",function(){setM(!hd.classList.contains("mopen"))});
  dd.addEventListener("pointerenter",function(e){if(e.pointerType==="mouse"&&WD.matches){clearTimeout(tm);if(!dd.classList.contains("open")){setDD(true);hov=true}}});
  dd.addEventListener("pointerleave",function(e){if(e.pointerType==="mouse"&&WD.matches){tm=setTimeout(function(){setDD(false)},180)}});
  dd.addEventListener("focusout",function(e){if(e.relatedTarget&&!dd.contains(e.relatedTarget))setDD(false)});
  document.addEventListener("click",function(e){if(!e.target.closest(".dd"))setDD(false);if(!e.target.closest("header"))setM(false)});
  window.addEventListener("scroll",function(){if(WD.matches&&!hov&&dd.classList.contains("open"))setDD(false)},{passive:true}); /* menu-kaydir v1: sayfa kaydirilinca acik liste kapanir */
  document.addEventListener("keydown",function(e){if(e.key!=="Escape")return;
    if(dd.classList.contains("open")){setDD(false);db.focus()}else if(hd.classList.contains("mopen")){setM(false);hb.focus()}});
  if(WD.addEventListener)WD.addEventListener("change",function(e){if(e.matches)hd.classList.remove("mopen")})
})();

/* ---------- Slayt (yalnızca anasayfa) ---------- */
(function(){
  if(!$("sl"))return;
  var s=document.querySelectorAll("#sl .slide"),dt=$("dots"),N=s.length,i=0,tm=null,paused=false,over=false,x0=null,k,b;
  var PA='<svg viewBox="0 0 14 14" aria-hidden="true"><rect x="2" y="1" width="3.6" height="12"/><rect x="8.4" y="1" width="3.6" height="12"/></svg>',PL='<svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 1l10 6-10 6z"/></svg>';
  for(k=0;k<N;k++){b=document.createElement("button");b.type="button";b.dataset.i=k;dt.appendChild(b)}
  function ens(q){var m=s[q];if(m&&m.dataset.src){if(m.dataset.srcset)m.srcset=m.dataset.srcset;m.src=m.dataset.src;delete m.dataset.src;delete m.dataset.srcset}}
  function go(n){i=(n+N)%N;ens(i);if(i>0)ens((i+1)%N);for(var q=0;q<N;q++){s[q].classList.toggle("on",q===i);s[q].setAttribute("aria-hidden",q!==i);dt.children[q].setAttribute("aria-current",q===i)}}
  function stop(){clearInterval(tm);tm=null}
  function ready(q){var m=s[q];return !m.dataset.src&&m.complete&&m.naturalWidth>1}
  function run(){stop();if(!paused&&!over&&!document.hidden)tm=setInterval(function(){if(ready((i+1)%N))go(i+1)},3000)}
  window.slLab=function(){var t=T[L];$("sprev").setAttribute("aria-label",t.sb);$("snext").setAttribute("aria-label",t.sn);
    $("spause").setAttribute("aria-label",paused?t.sy:t.sp);$("spause").innerHTML=paused?PL:PA;
    for(var q=0;q<N;q++)dt.children[q].setAttribute("aria-label",(q+1)+" / "+N)};
  $("sprev").onclick=function(){go(i-1);run()};
  $("snext").onclick=function(){go(i+1);run()};
  $("spause").onclick=function(){paused=!paused;slLab();run()};
  dt.onclick=function(e){if(e.target.dataset&&e.target.dataset.i!==undefined){go(+e.target.dataset.i);run()}};
  var sl=$("sl");
  sl.addEventListener("pointerenter",function(e){if(e.pointerType==="mouse"){over=true;stop()}});
  sl.addEventListener("pointerleave",function(e){if(e.pointerType==="mouse"){over=false;run()}});
  sl.addEventListener("touchstart",function(e){x0=e.touches[0].clientX},{passive:true});
  sl.addEventListener("touchend",function(e){if(x0===null)return;var d=e.changedTouches[0].clientX-x0;x0=null;if(Math.abs(d)>40){go(i+(d<0?1:-1));run()}});
  document.addEventListener("visibilitychange",run);
  go(0);slLab();run();
  /* kalan slaytlar: ilk boyama/LCP'den çok sonra (yüklemeden ~7 sn sonra) ya da ilk etkileşimde, sırayla yüklenir */
  (function(){var q=1,on=false;function nxt(){if(q>=N)return;var m=s[q];ens(q);q++;if(m.complete)setTimeout(nxt,400);else m.addEventListener("load",function(){setTimeout(nxt,400)},{once:true})}
    function start(){if(on)return;on=true;nxt()}
    ["pointerdown","keydown","touchstart","wheel","scroll","mousemove"].forEach(function(ev){window.addEventListener(ev,function f(){setTimeout(start,800);window.removeEventListener(ev,f)},{passive:true})});
    function arm(){setTimeout(start,7000)}
    if(document.readyState==="complete")arm();else window.addEventListener("load",arm)})()})();

/* ---------- Rezervasyon formu ---------- */
if($("frm")){build()}

/* ---------- İletişim sayfası: WhatsApp ya da e-posta ile mesaj gönderme ---------- */
(function(){
  var b=$("csend"),mb=$("cmail");if(!b)return;
  ["cad","cmsg","cem"].forEach(function(id){$(id).addEventListener("input",function(){isaret(id,false);$("cok").hidden=true})});
  function kontrol(eposta){
    var t=T[L],bad=[];
    ["cad","cmsg"].forEach(function(id){var k=!$(id).value.trim();isaret(id,k);if(k)bad.push(id)});
    var em=$("cem").value.trim(),kk=eposta?!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(em)||em.length>120:false;
    isaret("cem",kk);if(kk)bad.push("cem");
    $("cok").hidden=true;
    if(bad.length){$("cerr").textContent=t.err+" "+bad.map(etiket).join(", ")+".";$(bad[0]).focus();return false}
    $("cerr").textContent="";return true}
  b.onclick=function(){
    if(!kontrol(false))return;
    adsEv("wa");
    waOpen("905433442072",encodeURIComponent("Merhaba, ben "+$("cad").value.trim()+".\n\n"+$("cmsg").value.trim()))};
  if(mb)mb.onclick=function(){
    if(!kontrol(true))return;
    var t=T[L],y=$("cok");mb.disabled=true;
    fetch("/rezervasyon.php",{method:"POST",headers:{"Content-Type":"application/json"},
      body:JSON.stringify({type:"contact",lang:L,name:$("cad").value.trim(),email:$("cem").value.trim(),msg:$("cmsg").value.trim(),web:$("cweb").value})})
    .then(function(x){return x.json().then(function(j){return!!(j&&j.ok)},function(){return false})})
    .catch(function(){return false})
    .then(function(ok){mb.disabled=false;
      if(ok){adsEv("mail");$("cmsg").value="";$("cerr").textContent="";y.textContent=t.cok;y.hidden=false}
      else{$("cerr").textContent=t.cfail}})}
})();

/* ---------- Çerez izni (Google Consent Mode v2) + Google Ads etiketi ----------
   ADS (assets/data.js içinde, kaynağı ads.json): kimlik boşsa hiçbir Google kodu yüklenmez ve çerez bandı görünmez.
   cerez-v2 (gelismis Consent Mode v2, 2026-12-17, sahibin karari): Google etiketi her ziyarette yuklenir; varsayilan izin "denied".
   "Kabul et" -> granted (reklam cerezleri). Izin yokken Google cerez yazmaz, yalnizca cerezsiz sinyal gider (ads_data_redaction acik). */
var ADS=window.ADS||{id:"",etiket:{}},adsOn=false,adsLd=false,CKK="aavck";
function ckGet(){try{var j=JSON.parse(localStorage.getItem(CKK)||"null");if(j&&(j.v===0||j.v===1)&&Date.now()-j.t<15552000000)return j.v}catch(e){}return null}
function ckSet(v){try{localStorage.setItem(CKK,JSON.stringify({v:v,t:Date.now()}))}catch(e){}}
function ckWipe(){
  var h=location.hostname.split("."),dm=[""],i;for(i=0;i<h.length-1;i++){dm.push(";domain="+h.slice(i).join("."));dm.push(";domain=."+h.slice(i).join("."))}
  document.cookie.split(";").forEach(function(c){var n=c.split("=")[0].trim();
    if(/^(_gcl_|_gac_|_ga|_gid|IDE$)/.test(n))dm.forEach(function(d){document.cookie=n+"=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/"+d})})}
function adsLoad(g0){
  if(adsLd||!ADS.id)return;
  window.dataLayer=window.dataLayer||[];if(!window.gtag)window.gtag=function(){dataLayer.push(arguments)};
  var d=g0?"granted":"denied";
  gtag("consent","default",{ad_storage:d,ad_user_data:d,ad_personalization:d,analytics_storage:"denied"});
  gtag("set","ads_data_redaction",true);
  gtag("js",new Date());gtag("config",ADS.id);
  var sc=document.createElement("script");sc.async=true;sc.src="https://www.googletagmanager.com/gtag/js?id="+encodeURIComponent(ADS.id);document.head.appendChild(sc);adsLd=true}
function adsGrant(g){
  if(!ADS.id)return;
  adsLoad(g);
  var s=g?"granted":"denied";
  gtag("consent","update",{ad_storage:s,ad_user_data:s,ad_personalization:s});
  adsOn=g;if(!g)ckWipe()}
/* Dönüşüm olayı: k = book (rezervasyon), wa, tg, mail, tel. Etiket tanımlı değilse ya da izin yoksa hiçbir şey gönderilmez. */
function adsEv(k,x){
  if(!adsLd||!ADS.id||!ADS.etiket||!ADS.etiket[k])return;
  var o={send_to:ADS.id+"/"+ADS.etiket[k]},i;if(x)for(i in x)o[i]=x[i];
  try{gtag("event","conversion",o)}catch(e){}}
/* ga4 (sahibin istegi 2026-12-19): Google Analytics 4 olcumu (ADS.ga, data.js). Yukaridaki cerez-v2 bloklarina DOKUNMAZ, onlari sarar.
   "Kabul et" -> analytics_storage granted (_ga cerezleri). "Reddet" / secim yok -> denied: Analytics cerezi yazilmaz, yalnizca cerezsiz sinyal gider.
   Rezervasyon, WhatsApp, Telegram, e-posta ve telefon tiklamalari GA4'e de olay olarak gider (rezervasyon, whatsapp, telegram, eposta, telefon). */
if(ADS.ga){(function(L,G,E){
  adsLoad=function(g0){var y=!adsLd;L(g0);if(y&&adsLd){gtag("consent","update",{analytics_storage:g0?"granted":"denied"});gtag("config",ADS.ga)}};
  adsGrant=function(g){G(g);if(adsLd)gtag("consent","update",{analytics_storage:g?"granted":"denied"})};
  adsEv=function(k,x){E(k,x);var n={book:"rezervasyon",wa:"whatsapp",tg:"telegram",mail:"eposta",tel:"telefon"}[k];
    if(adsLd&&n){var o={send_to:ADS.ga};if(x&&x.value){o.value=x.value;o.currency=x.currency||"TRY"}try{gtag("event",n,o)}catch(e){}}}
})(adsLoad,adsGrant,adsEv)}
(function(){
  if(!ADS.id)return;
  var b=$("ck"),y=$("cky"),n=$("ckn");
  function karar(v){ckSet(v);adsGrant(v===1);if(b)b.hidden=true}
  if(y)y.addEventListener("click",function(){karar(1)});
  if(n)n.addEventListener("click",function(){karar(0)});
  document.querySelectorAll(".ckp").forEach(function(a){a.hidden=false;a.addEventListener("click",function(e){e.preventDefault();if(b){b.hidden=false;if(y)y.focus()}})});
  var s=ckGet();adsLoad(s===1);
  if(s===null){if(b)b.hidden=false}else adsGrant(s===1)})();
/* İletişim kanalı tıklamaları (WhatsApp, Telegram, e-posta, telefon); rezervasyon onay kutusundaki bağlantılar rezervasyon sayılır */
document.addEventListener("click",function(e){
  var a=e.target&&e.target.closest?e.target.closest("a[href]"):null;
  if(!a||!adsLd||a.closest("#ok,.pv"))return;
  var h=a.getAttribute("href")||"";
  if(/^https:\/\/wa\.me\//.test(h))adsEv("wa");
  else if(/^https:\/\/t\.me\//.test(h))adsEv("tg");
  else if(/^mailto:/i.test(h))adsEv("mail");
  else if(/^tel:/i.test(h))adsEv("tel")},true);

/* ---------- Başlangıç ---------- */
(function(){
  var sv=null;
  if($("tarih")){$("tarih").min=bugun();$("rtar").min=bugun()}
  soc();
  if($("gmap")){var rt=document.querySelector(".route");
    ["pointerdown","keydown","touchstart","wheel","scroll","mousemove"].forEach(function(ev){window.addEventListener(ev,function f(){mapInter=true;mapTry();window.removeEventListener(ev,f)},{passive:true})});
    if("IntersectionObserver"in window&&rt){new IntersectionObserver(function(en){en.forEach(function(x){if(x.isIntersecting){mapVis=true;mapTry()}})},{rootMargin:"200px"}).observe(rt)}else{mapVis=true}}
  /* Sayfanın dili <html lang> ile gelir; tarayıcı diline göre otomatik yönlendirme yapılmaz (arama motorları için).
     Bağlantıda açıkça ?lang=tr|en|de|ru varsa o dildeki aynı sayfaya geçilir. */
  var pl=(document.documentElement.lang||"tr").slice(0,2);if(!T[pl])pl="tr";
  var qp="";try{qp=(new URLSearchParams(location.search).get("lang")||"").toLowerCase().slice(0,2)}catch(e){}
  if(qp&&T[qp]&&qp!==pl){var al=document.querySelector('a.lg[data-l="'+qp+'"]');if(al){location.replace(al.getAttribute("href"));return}}
  /* mobil-2026-12-21 (sahibin onayi): tarayici/cihaz diline gore OTOMATIK dil yonlendirmesi KALDIRILDI (ana sayfa ve Turkce ic sayfalar); ziyaretci actigi sayfada kalir.
     Dil yalnizca dil dugmesiyle ya da baglantida acikca ?lang= varsa (ustteki satir) degisir. Dil dugmesi secimi (lg2) eskisi gibi kaydedilir; yonlendirme icin kullanilmaz. */
  document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("a.lg[data-l]");if(a&&T[a.dataset.l]){try{localStorage.setItem("lg2",a.dataset.l)}catch(x){}}},true);
  curSync();dil(pl);
  /* güncel fiyatlar ve ek hizmet ücretleri: ilk boyamadan sonra */
  function canli(){setTimeout(function(){canliFiyat();ayarAl();uzakAl();if($("curo")||CUR!=="TRY")kurAl()},300);
    if($("curo")){setInterval(kurAl,600000);document.addEventListener("visibilitychange",function(){if(!document.hidden)kurAl()})}}
  if(document.readyState==="complete")canli();else window.addEventListener("load",canli)})();
/* cerez-serit (sahibin istegi 2026-12-19): cerez penceresi ince bir serit olur. Telefonda alttaki WhatsApp/Telegram/Ara/Uygulama
   cubugu, bilgisayarda sagdaki dugmeler seritin USTUNE kayar; hicbiri kapanmaz. "Kabul et" ve "Reddet" ayni boyda ve yan yana/alt alta
   esit kalir (KVKK); telefonda "Kabul et" ustte, tablet ve bilgisayarda yan yana "Reddet" solda. Izin mantigi (cerez-v2, ga4) ve data.js / sayfa metinleri DEGISMEZ; kisa cumle yalnizca burada, 4 dilde. */
(function(){
  var b=document.getElementById("ck");if(!b||typeof T==="undefined")return;
  var K={tr:"Google Ads ve Google Analytics çerezlerini yalnızca izninizle kullanırız.",
    en:"We use Google Ads and Google Analytics cookies only with your consent.",
    de:"Google-Ads- und Google-Analytics-Cookies setzen wir nur mit Ihrer Einwilligung ein.",
    ru:"Cookie Google Ads и Google Analytics мы используем только с вашего согласия."},d;
  for(d in K)if(T[d])T[d].ck2=K[d];
  var p=b.querySelector('[data-t="ck2"]'),l=(document.documentElement.lang||"tr").slice(0,2);if(p&&K[l])p.textContent=K[l];
  var st=document.createElement("style");
  st.textContent="#ck.ck{left:0;right:0;bottom:0;width:auto;max-width:none;display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:6px 16px;"+
    "padding:8px 16px calc(8px + env(safe-area-inset-bottom,0px));border-radius:0;border-width:2px 0 0;box-shadow:0 -6px 20px rgba(40,20,90,.18);font-size:14px;line-height:1.35}"+
    "#ck.ck>b{position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap;border:0}"+
    "#ck.ck>p{margin:0}#ck.ck>a{padding:0;font-size:13px;white-space:nowrap}"+
    "#ck .ckb{gap:8px}#ck .ckb .btn{flex:0 0 auto;min-width:96px;min-height:36px;padding:6px 16px;font-size:14px}"+
    "html .fab,html .wa{bottom:calc(16px + env(safe-area-inset-bottom,0px) + var(--ckh,0px))}"+
    "@media(max-width:640px){#ck.ck{display:grid;grid-template-columns:1fr auto;column-gap:10px;row-gap:3px;padding:8px 10px calc(8px + env(safe-area-inset-bottom,0px)) 12px;font-size:12.5px}"+
    "#ck.ck>p{grid-column:1;grid-row:1}#ck.ck>a{grid-column:1;grid-row:2;font-size:12px}"+
    "#ck .ckb{grid-column:2;grid-row:1/span 2;flex-direction:column-reverse;gap:6px}#ck .ckb .btn{min-width:84px;min-height:32px;padding:5px 10px;font-size:13px}}"+
    "@media(max-width:560px){html .fab{bottom:var(--ckh,0px)}html.ckon .fab{padding-bottom:0}}";
  document.head.appendChild(st);
  var r=document.documentElement;
  function olc(){var h=b.hidden?0:b.offsetHeight;r.style.setProperty("--ckh",h+"px");r.classList.toggle("ckon",h>0)}
  olc();
  if(window.MutationObserver)new MutationObserver(olc).observe(b,{attributes:true,attributeFilter:["hidden"]});
  if(window.ResizeObserver)new ResizeObserver(olc).observe(b);else window.addEventListener("resize",olc)})();
/* mobil-2026-12-21 (sahibin onayi): cerez seridi dar telefonda ekrandan tasmaz (uzun Rusca baglanti sutunu genisletiyordu) ve
   "Gizlilik ve cerez politikasi" baglantisinin dokunma alani 16 -> 32 px olur; serit yuksekligi TR/EN/DE'de degismez. Izin mantigi, metinler ve dugmeler DEGISMEZ. */
(function(){
  var st=document.createElement("style");
  st.textContent="@media(max-width:640px){#ck.ck{grid-template-columns:minmax(0,1fr) auto}#ck.ck>p,#ck.ck>a{min-width:0;overflow-wrap:anywhere}"+
    "#ck.ck>a{white-space:normal;padding:8px 0;margin:-8px 0}}";
  document.head.appendChild(st)})();

/* "Fiyat sorunuz" (ya da midibüs "Fiyat sorunuz") görünürken sağ alttaki WhatsApp butonu hafifçe nabız atar (2026-12-22).
   Yuvarlak / hap buton: hafif büyüme + yeşil halka; dar ekrandaki alt şeritte (köşesiz buton) büyümeden içten beyaz halka, komşu
   butonların üstüne taşmaz. Yalnız transform / box-shadow / filter (sayfa kaymaz); hareket azaltma tercihinde sabit halka.
   Fiyat gelince / alan boşalınca durur. Buton: canlı sayfalarda .fab a.wa, yeni temada .y-fab a.wa; bağlantı ve aria değişmez. */
(function(){
  function kur(){var fe=document.getElementById("fiyat");if(!fe||!window.MutationObserver)return;
    var st=document.createElement("style"),g="0 6px 20px rgba(0,0,0,.28)";
    st.textContent="@keyframes aavWaN{0%{transform:scale(1);box-shadow:0 0 0 0 rgba(37,211,102,.75),"+g+"}35%{transform:scale(1.07)}"+
      "70%{transform:scale(1);box-shadow:0 0 0 14px rgba(37,211,102,0),"+g+"}100%{transform:scale(1);box-shadow:0 0 0 0 rgba(37,211,102,0),"+g+"}}"+
      "@keyframes aavWaB{0%,100%{box-shadow:inset 0 0 0 0 rgba(255,255,255,0);filter:brightness(1)}50%{box-shadow:inset 0 0 0 3px rgba(255,255,255,.95);filter:brightness(1.12)}}"+
      "a.wa.aav-fs{animation:aavWaN 1.4s ease-out infinite}a.wa.aav-fsb{animation:aavWaB 1.4s ease-in-out infinite}"+
      "@media (prefers-reduced-motion:reduce){a.wa.aav-fs{animation:none;box-shadow:0 0 0 4px rgba(37,211,102,.6),"+g+"}a.wa.aav-fsb{animation:none;box-shadow:inset 0 0 0 3px #fff}}";
    document.head.appendChild(st);
    function bak(){var x=fe.textContent,t=T[L]||{},on=!!x&&(x===t.fs||x===t.vq);
      [].forEach.call(document.querySelectorAll('a.wa[href*="wa.me"]'),function(a){
        var s=on&&parseFloat(getComputedStyle(a).borderTopLeftRadius)<10;                     // köşesiz: alt şerit
        if(a.classList.contains("aav-fsb")!==!!s)a.classList.toggle("aav-fsb",!!s);
        if(a.classList.contains("aav-fs")!==(on&&!s))a.classList.toggle("aav-fs",on&&!s)})}
    new MutationObserver(bak).observe(fe,{childList:true,characterData:true,subtree:true});
    window.addEventListener("resize",function(){clearTimeout(bak.z);bak.z=setTimeout(bak,200)});bak()}
  if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",kur);else kur()})();

/* ---------- Analiz sayacı (sahibin isteği 2026-12-26) ----------
   Çerezsiz: tarayıcıya hiçbir şey yazmaz. Yalnız açılan sayfa, gelinen site, WhatsApp/telefon/rezervasyon tıklaması ve (reklamdan gelindiyse) reklam tıklama kodu /sayac.php'ye gider;
   yönetim panelindeki "Analiz" ekranı bunu gösterir. Form, fiyat ve Google etiketlerinden bağımsızdır; hata verse de sayfayı etkilemez. */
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
  if(typeof adsEv==="function"){var E=adsEv;adsEv=function(k,x){E(k,x);if(k==="book")yolla("rez")}}
  if(D.prerendering)D.addEventListener("prerenderingchange",basla,{once:true});else basla()
}catch(e){}})();
