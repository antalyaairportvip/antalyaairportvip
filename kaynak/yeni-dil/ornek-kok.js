/* Yalnız ÖRNEK: sunucu yok. Fiyatlar canlı siteden 28.12.2026'da kaydedildi; hiçbir istek dışarı çıkmaz. */
(function(){var K=__YANIT__,A=[],gor={};
function sade(s){return String(s||"").replace(/İ/g,"i").replace(/I/g,"ı").toLowerCase().replace(/ı/g,"i").normalize("NFD").replace(/[\u0300-\u036f]/g,"")}
Object.keys(K.ara).forEach(function(q){(K.ara[q].s||[]).forEach(function(x){if(!gor[x.id]&&K.fiyat["ayt|"+x.id]){gor[x.id]=1;A.push(x)}})});
Object.keys(K.fiyat).forEach(function(k){var id=k.slice(4),f=K.fiyat[k],p;if(id.indexOf("b:")!==0)return;p=id.slice(2).split("|");if(!A.some(function(x){return x.ad===p[0]&&x.ilce===p[2]}))A.push({id:id,ad:p[0],tur:p[1],ilce:p[2],mahalle:"",seviye:"bolge"})});
A.push({id:"28458",ad:"Antalya Havalimanı",tur:"Havalimanı",ilce:"Muratpaşa",mahalle:"Yenigöl",seviye:"tam"});
function cevap(u,o){var p;try{p=new URL(u,"https://ornek.invalid/")}catch(e){return null}
 if(/rezervasyon\.php/.test(p.pathname)){var b=JSON.parse(o.body),t=null;
  if(b.pb&&K.kur.kur[b.pb]){var y=function(n){return Math.ceil(n/K.kur.kur[b.pb]/5-1e-9)*5},f=window.FQ;t={kod:b.pb,kur:K.kur.kur[b.pb],l1:y(f.l1),l2:y(f.l2),toplam:y(f.l1)+(b.gd?y(f.l2):0)}}
  return{ok:1,ref:"TEST-00000",guest:1,pb:t}}
 var i=p.searchParams.get("islem"),g=function(n){return p.searchParams.get(n)||""};
 if(i==="kur")return K.kur;if(i==="ayar")return K.ayar;if(i==="uzak")return K.uzak;if(i==="liste"){var o2={ok:1,f:{}};g("ids").split(",").forEach(function(x){var y=K.fiyat["ayt|"+x];if(y)o2.f[x]={p13:y.p13,p46:y.p46,psp:y.psp}});return o2}
 if(i==="ara"){var q=sade(g("q")).trim(),r=A.filter(function(x){return sade(x.ad).indexOf(q)>=0});r.sort(function(a,b){return(sade(b.ad)===q)-(sade(a.ad)===q)||(b.seviye==="bolge")-(a.seviye==="bolge")});return{ok:1,s:r.slice(0,8)}}
 if(i==="fiyat"){var a=g("a"),b2=g("b"),f1=K.fiyat[a+"|"+b2],f2=K.fiyat[b2+"|"+a];if(f1)return f1;
  if(f2){var x=JSON.parse(JSON.stringify(f2));x.alat=f2.blat;x.alon=f2.blon;x.blat=f2.alat;x.blon=f2.alon;return x}return{ok:0}}
 return null}
window.fetch=function(u,o){var c=cevap(String(u),o);return new Promise(function(ok,no){setTimeout(function(){c?ok({ok:true,status:200,json:function(){return Promise.resolve(JSON.parse(JSON.stringify(c)))}}):no(new Error("ornek"))},120)})};
try{navigator.sendBeacon=function(){return true}}catch(e){}
document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("a[href]");if(!a)return;var h=a.getAttribute("href");
 var m=/^\/__DIL__\/#(.+)$/.exec(h);if(m||/^#.+/.test(h)){e.preventDefault();var d=document.getElementById(m?m[1]:h.slice(1)),t=document.querySelector(".y-top");if(t)t.classList.remove("mopen");if(d)d.scrollIntoView({behavior:"smooth"});return}
 if(h==="/__DIL__/"){e.preventDefault();window.scrollTo({top:0,behavior:"smooth"});return}
 if(h.charAt(0)==="/"){e.preventDefault();e.stopPropagation();var o=document.getElementById("ornt");if(o)o.remove();o=document.createElement("div");o.id="ornt";o.lang="tr";o.textContent=/^\/__DIL__\//.test(h)?"Örnek: bu bağlantı yayında o dilin bölge sayfasını açar.":"Örnek: bu bağlantı yayında "+h+" sayfasını açar.";document.body.appendChild(o);setTimeout(function(){o.remove()},2600)}},true)})();
