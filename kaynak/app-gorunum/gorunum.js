/* Yalniz gorunum: metinler (yukarida), site bolumleri, menu, slayt, yol haritasi, arac kartlari. Fiyat, arama ve rezervasyon app.js'tedir; bu dosya
   form verisini okumaz/gondermez, yalniz mevcut alanlari (kisi, fiyat listesi) dokunulmus gibi kullanir. Hata olsa da form calisir. */
(function(){"use strict";
var d=document,H=d.documentElement,$=function(i){return d.getElementById(i)};
function t(k){var T=window.AAV_T||{};return(T[H.lang]&&T[H.lang][k])||(T.en&&T.en[k])||""}
function goz(e,f,o){if(e)new MutationObserver(f).observe(e,o||{childList:true,characterData:true,subtree:true})}
if(navigator.standalone===true)H.classList.add("kurulu");
/* ---- dile gore site bolumleri (icerik/<dil>.json); gelmezse sayfa form + fiyat listesiyle calisir ---- */
var SON="",BEK={},DN=0;
function koy(c,j){if(c!==H.lang)return;SON=c;
  $("gnav").innerHTML=j.nav;$("g1").innerHTML=j.g1;$("g2").innerHTML=j.g2;$("g3").innerHTML=j.g3;$("ptn").innerHTML=j.ptn;$("yorumlar").innerHTML=j.yr||"";$("gft").innerHTML=j.ft;kisalt();fiyatlar()}
/* telefonda kisa sayfa (sitedeki sayfa-kisa/blok.html ile ayni): SSS yalniz ilki acik, alt bilgi basliklari dokununca acilir, Iletisim acik */
var DAR=window.matchMedia&&matchMedia("(max-width:700px)");
function kisalt(){var g=d.querySelector("#gft .y-fg"),k;if(!g||!DAR||!DAR.matches||g.classList.contains("kis"))return;
  [].forEach.call(d.querySelectorAll(".y-faq details.fq"),function(x,i){if(i)x.open=false});k=g.querySelectorAll("h2.fh");
  [].forEach.call(k,function(b,i){var p=b.parentNode,a=i===k.length-1,t=d.createElement("button");t.type="button";t.textContent=b.textContent;b.textContent="";b.appendChild(t);
    p.classList.toggle("ac",a);t.setAttribute("aria-expanded",a);t.addEventListener("click",function(){t.setAttribute("aria-expanded",p.classList.toggle("ac"))})});g.classList.add("kis")}
if(DAR)DAR.addEventListener?DAR.addEventListener("change",kisalt):DAR.addListener(kisalt);
function icerik(){var c=H.lang;if(c===SON)return;
  if(BEK[c]){if(BEK[c]!==1)koy(c,BEK[c]);return}
  BEK[c]=1;fetch("icerik/"+c+".json?v="+AAV_ICERIK).then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){BEK[c]=j;koy(c,j)})
    .catch(function(){delete BEK[c];if(DN++<4)setTimeout(icerik,5000*DN)})}
function dil(){var c=H.lang,v=0;$("ginfo").innerHTML=t("ginfo");
  [].forEach.call($("glangs").querySelectorAll("[data-c]"),function(b){var o=b.getAttribute("data-c")===c;b.classList.toggle("on",o);if(o){v=1;b.setAttribute("aria-current","true")}else b.removeAttribute("aria-current")});
  var g=$("gdil");if(!g.dataset.h){g.dataset.h=1;g.svg=g.innerHTML}g.classList.toggle("on",!v);if(v)g.innerHTML=g.svg;else g.textContent=c.toUpperCase();
  if(!$("gnav").children.length)$("gnav").innerHTML=[].map.call($("mnl").querySelectorAll("a"),function(a){return a.outerHTML}).join("");
  $("gapp").setAttribute("aria-label",t("i1"));[].forEach.call($("kisi").options,function(o){o.textContent=o.value+" "+t("gkp")});adlar();icerik();yol();yon()}
/* ---- fiyat kartlari: canli liste (app.js #board) ---- */
function satir(ad){return[].filter.call($("board").querySelectorAll(".dc"),function(x){var b=x.querySelector("b");return b&&b.textContent===ad})[0]}
function fiyatlar(){[].forEach.call(d.querySelectorAll("#g2 em[data-fb]"),function(e){var s=satir(e.getAttribute("data-fb")),i=s&&s.querySelector(".pr i");if(i)e.textContent=i.textContent});
  [].forEach.call(d.querySelectorAll("[data-ex]"),function(e){var x=$("xl").querySelector('li[data-k="'+e.getAttribute("data-ex")+'"] .xp');if(x&&x.textContent)e.textContent=x.textContent.split(" · ")[0]})}   /* SSS'deki ek hizmet fiyati: rezervasyon formundaki guncel fiyat */
/* sitedeki gibi varis noktasi Lara ile acilir (bir kez, misafir alana dokunmadiysa) */
var ILK=true;
function ilk(){if(!ILK)return;var s=satir("Lara");if(!s)return;ILK=false;if($("nt").value||d.activeElement===$("nt"))return;
  var r=$("rezervasyon");r.scrollIntoView=function(){};try{s.click()}finally{delete r.scrollIntoView}}
["input","focus"].forEach(function(e){["nf","nt"].forEach(function(i){$(i).addEventListener(e,function(){ILK=false})})});$("swp").addEventListener("click",function(){ILK=false});
goz($("board"),function(){fiyatlar();ilk()},{childList:true});
goz($("xl"),fiyatlar,{childList:true,subtree:true});
/* ---- ust fiyat, yol bilgisi, harita ---- */
function fiyat2(){$("fiyat2").textContent=$("fiyat").textContent;yol()}
function yon(){$("yon2").textContent=t($("gd").checked?"grt":"gow");$("gpfn2").hidden=!$("gd").checked;$("gvqn").hidden=(+$("kisi").value||1)<12}
var ACIK=false,GOR=false,DOK=false,ADR="";
function adr(i){var v=$(i).value.trim(),disi=!/min/.test($("rkm").textContent);if(v===t("ayt"))return"Antalya Havalimanı (AYT)";
  v=v.replace(/\s*\(([^()]*)\)\s*$/,", $1").replace(" / ",", ");return disi||/antalya/i.test(v)?v:v+", Antalya"}
function yol(){var var_=!$("route").hidden,m=var_?/≈ ([\d.,]+) km(?: · ≈ (\d+) min)?/.exec($("rkm").textContent):null;
  $("ra").textContent=$("nf").value||"–";$("rb").textContent=$("nt").value||"–";rp();
  $("rmin").textContent=m&&m[2]?"≈ "+m[2]+" "+t("gum"):"–";$("rkm2").textContent=m?m[1]+" "+t("guk"):"";
  ADR=m?"https://maps.google.com/maps?hl="+H.lang+"&saddr="+encodeURIComponent(adr("nf"))+"&daddr="+encodeURIComponent(adr("nt"))+"&output=embed":"";harita()}
function harita(){if(!GOR||!DOK||!ADR)return;var g=$("gmap");if(g.getAttribute("src")!==ADR)g.src=ADR;g.hidden=false;$("gmapy").hidden=true}
["pointerdown","keydown","touchstart","scroll"].forEach(function(e){addEventListener(e,function(){DOK=true;harita()},{once:true,passive:true,capture:true})});
if(window.IntersectionObserver)new IntersectionObserver(function(x){x.forEach(function(y){if(y.isIntersecting){GOR=true;harita()}})},{rootMargin:"150px"}).observe($("groute"));else GOR=true;
goz($("fiyat"),fiyat2);goz($("rkm"),yol);goz($("route"),yol,{attributes:true,attributeFilter:["hidden"]});
/* ---- donus: otelden alinis saati (sitedeki "rpick" ile ayni kural: gidis-donus + nereden havalimani); degeri app.js gonderir ---- */
function rpTemiz(){$("grpf").hidden=true;["rpick","rpick_s","rpick_d"].forEach(function(i){$(i).value=""})}
function rp(){var A=t("ayt"),a=$("nf").value.trim()===A,b=$("nt").value.trim()===A,o;$("grpw").hidden=!a;if(!a)rpTemiz();o=!$("grpf").hidden;
  $("grpb").textContent=t(o?"grpx":"grpb");$("grpb").setAttribute("aria-expanded",o);
  $("glrs").textContent=t(a?"glr1":b?"glr2":"glr3")||t("rt");$("glrs").classList.toggle("rq",!a)}
$("grpb").addEventListener("click",function(){if($("grpf").hidden){$("grpf").hidden=false;$("rpick_s").focus()}else rpTemiz();rp()});
["rpick_s","rpick_d"].forEach(function(i){$(i).addEventListener("change",function(){var h=$("rpick_s"),m=$("rpick_d");if(h.value&&!m.value)m.value="00";$("rpick").value=h.value&&m.value?h.value+":"+m.value:""})});
/* sitedeki gibi 2-6 kiside diger yolcularin ad kutulari hazir acilir (istege bagli) */
function adlar(){var n=+$("kisi").value||1,b=$("othb"),i=0,f=d.activeElement;
  if(n>1&&n<=6){while(!b.hidden&&i++<6)b.click();if(d.activeElement!==f){d.activeElement.blur();if(f&&f!==d.body)f.focus({preventScroll:true})}}
  [].forEach.call($("othl").children,function(e,k){var x=t("gyn").replace("{n}",k+2);e.placeholder=x;e.setAttribute("aria-label",x)})}
$("othb").addEventListener("click",function(e){if(e.isTrusted)adlar()});
/* ---- arac kartlari <-> misafir sayisi ---- */
function arac(){var n=+$("kisi").value||1,v=n<=6?0:n<=11?1:2;$("gveh").querySelectorAll("input")[v].checked=true;yon()}
$("kisi").addEventListener("change",function(){arac();setTimeout(adlar,0)}); /* app.js kutulari once kendi kurar */$("gd").addEventListener("change",yon);
$("gveh").addEventListener("change",function(e){var k=$("kisi");k.value=e.target.value;k.dispatchEvent(new Event("change",{bubbles:true}))});
$("yeni").addEventListener("click",function(){setTimeout(function(){rpTemiz();arac();yol()},0)});
goz($("curopts"),function(){var i=$("curopts").querySelector('input[value="TRY"]+span');if(i&&i.firstChild.nodeValue==="TRY")i.firstChild.nodeValue="TL"},{childList:true});
/* ---- ust serit, menu, diller, baglantilar ---- */
function kapa(){$("gtop").classList.remove("mopen");$("ghb").setAttribute("aria-expanded","false")}
$("ghb").addEventListener("click",function(){$("ghb").setAttribute("aria-expanded",$("gtop").classList.toggle("mopen"))});
$("glangs").addEventListener("click",function(e){var b=e.target.closest("button"),c;if(!b)return;kapa();if(b.id==="gdil"){$("lgb").click();return}
  c=$("lgl").querySelector('button[data-c="'+b.getAttribute("data-c")+'"]');if(c)c.click()});
$("gnav").addEventListener("click",function(e){var b=e.target.closest(".y-dd>button");if(b){var p=b.parentNode,o=!p.classList.contains("open");
    [].forEach.call($("gnav").querySelectorAll(".y-dd.open"),function(x){x.classList.remove("open");x.firstChild.setAttribute("aria-expanded","false")});p.classList.toggle("open",o);b.setAttribute("aria-expanded",o)}
  else if(e.target.closest("a"))kapa()});
/* "Uygulamayi yukle" penceresini app.js de acabilir; buradan acilani burada kapatiriz */
var IND=false;function indKapa(){if(IND){IND=false;$("ind").hidden=true}}
d.addEventListener("click",function(e){var x=e.target,a=x.closest?x.closest("a"):null,b=x.closest?x.closest(".pcb"):null;
  if(a&&a.hasAttribute("data-yukle")){e.preventDefault();if($("ind").hidden){IND=true;$("ind").hidden=false;$("inx").focus()}return}
  if(b){var s=satir(b.getAttribute("data-b"));if(s)s.click();return}
  if(a&&/^#./.test(a.getAttribute("href")||"")){e.preventDefault();var h=$(a.getAttribute("href").slice(1));if(h){if(h.id==="main")scrollTo({top:0,behavior:"smooth"});else h.scrollIntoView({behavior:"smooth",block:"start"})}return}
  if(!x.closest||!x.closest("#gtop"))kapa();if(x===$("ind")||(x.closest&&x.closest("#inx")))indKapa()});
d.addEventListener("keydown",function(e){if(e.key==="Escape"){kapa();indKapa()}});addEventListener("appinstalled",indKapa);
/* ---- acilis resimleri (sitedekiyle ayni) ---- */
(function(){var im=[].slice.call(d.querySelectorAll(".y-hero .hs")),o=$("ydots"),n=0,z;
  function ld(i){var x=im[i];if(x.dataset.src){x.srcset=x.dataset.srcset;x.src=x.dataset.src;delete x.dataset.src}}
  function go(i){im[n].classList.remove("on");o.children[n].className="";n=i;im[n].classList.add("on");o.children[n].className="on"}
  im.forEach(function(_,i){var b=d.createElement("button");b.type="button";b.setAttribute("aria-label",i+1+"/"+im.length);if(!i)b.className="on";b.onclick=function(){ld(i);ld((i+1)%im.length);go(i);clearInterval(z)};o.appendChild(b)});
  function st(){if(matchMedia("(prefers-reduced-motion: reduce)").matches)return;ld(1);z=setInterval(function(){if(d.hidden)return;var k=(n+1)%im.length;ld(k);ld((k+1)%im.length);go(k)},6000)}
  if(d.readyState==="complete")setTimeout(st,4000);else addEventListener("load",function(){setTimeout(st,4000)})})();
goz(H,dil,{attributes:true,attributeFilter:["lang"]});
d.addEventListener("DOMContentLoaded",function(){["_s","_d"].forEach(function(x){$("rpick"+x).innerHTML=$("rsaat"+x).innerHTML});dil();arac()});
})();
