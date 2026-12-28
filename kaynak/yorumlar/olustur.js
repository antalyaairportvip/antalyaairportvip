/* Misafir yorumlari bolumu (sahibin istegi 2026-12-28): 14 ana sayfanin ve uygulamanin en altinda, alt bilginin hemen ustunde.
   Kaynak: yorumlar.json. YENI YORUM: "yorumlar" listesine bir kayit ekle (15 dilde metin; aslini kendi diline aynen yaz), sonra:
     node kaynak/yorumlar/olustur.js && python3 kaynak/app-gorunum/yeni_dil.py && php yorumlar/uygula.php . <yedek klasoru> depo
   BOS KUTULAR (sahibin istegi 2026-12-28): her sira 3 kutu; yorum yetmezse kalan kutular "Lutfen siz de yorum birakin" der ve TripAdvisor / Yandex yorum yerine goturur
   (2 bos kutu: biri TripAdvisor, biri Yandex; 1 bos kutu: icinde ikisi de; Rusca'da Yandex once). Telefonda tek yorum varken yorum tam genislikte, iki bos kutu altinda yan yana ("yr-tek"); daha cok yorumda yana kaydirilir. Yeni yorum eklenince bos kutunun yerini kendiliginden alir.
   Kurallar: yalniz gercek, sahibin sectigi 5 yildizli yorum; ad ve ay yorumdaki gibi; cevrilen yorumda "ceviri" yazar; isletme sahibinin/calisanin yorumu konmaz.
   Yildiz isaretlemesi (schema.org Review/AggregateRating) KONMAZ: Google isletmenin kendi sitesindeki kendi yorumlarini kabul etmez.
   Metinde fiyat olamaz: fiyat-sayfa sayfalardaki fiyatlari kendisi yazar. Cikti: yorumlar/dosya/<dil>.html, app-gorunum/dosya/{icerik/*.json ("yr"), index.html, gorunum.js, gorunum.css}. Idempotent. */
const fs=require('fs'),cr=require('crypto'),K=__dirname+'/../..',V=JSON.parse(fs.readFileSync(__dirname+'/yorumlar.json','utf8')),A=K+'/app-gorunum/dosya';
const esc=s=>s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'),oku=f=>fs.readFileSync(f,'utf8'),md=s=>cr.createHash('md5').update(s).digest('hex').slice(0,8);
const dur=(s,m)=>{if(!s){console.error('HATA '+m);process.exit(1)}};
const css=oku(__dirname+'/bolum.css').trim().replace(/\n/g,''),D=Object.keys(V.yazi),n=V.yorumlar.length; dur(n>0,'yorum yok'); dur(D.length===15,'15 dil degil');
for(const y of V.yorumlar){dur(y.puan===5,y.ad+': yalniz 5 yildiz');dur(/^20\d\d-(0[1-9]|1[0-2])$/.test(y.tarih),y.ad+': tarih');dur(['yandex','tripadvisor'].includes(y.kaynak),y.ad+': kaynak');
  for(const l of D){dur(y.metin[l],y.ad+': '+l+' metni yok');dur(!/\d\s*(TL|₺|€|\$|£|EUR|USD|TRY)|[€$£₺]\s*\d/i.test(y.metin[l]),y.ad+': '+l+' metninde fiyat var')}}
const TA=l=>['https://www.tripadvisor.com'+(l==='tr'?'.tr':'')+'/Attraction_Review-g297962-d34870934-Reviews-Antalyaairportvip-Antalya_Turkish_Mediterranean_Coast.html','tripadvisor','TripAdvisor'],
  YX=l=>['https://yandex.'+({tr:'com.tr',ru:'ru'}[l]||'com')+'/maps/org/161594202753/reviews/?add-review=true','yandex',V.yazi[l][4]];
const dgm=([u,r,ad],e)=>`<${e}><img src="/yd/img/${r}.svg" width="26" height="26" alt="" loading="lazy" decoding="async">${esc(ad)}</${e.split(' ')[0]}>`,HR=u=>`href="${esc(u)}" target="_blank" rel="noopener"`;
const bos=l=>{const P=l==='ru'?[YX(l),TA(l)]:[TA(l),YX(l)],k=(3-n%3)%3,ust=`<span class="yr-y" aria-hidden="true">☆☆☆☆☆</span><b>${esc(V.yazi[l][5])}</b>`;
  return k===2?P.map(x=>`<a class="yr-k yr-b" ${HR(x[0])}>${ust}${dgm(x,'span class="yr-d"')}</a>`).join(''):k===1?`<div class="yr-k yr-b">${ust}${P.map(x=>dgm(x,`a class="yr-d" ${HR(x[0])}`)).join('')}</div>`:''};
const ic=l=>{const [b,a,p,c,yx]=V.yazi[l];
  return `<h2 class="y-h" id="yorumlar-b"><span>${esc(b)}</span></h2><p class="y-sub">${esc(a)}</p><div class="yr-g${n===1?' yr-tek':''}">`+V.yorumlar.map(y=>{
    const t=new Date(y.tarih+'-15T12:00:00Z').toLocaleDateString(l==='ar'?'ar-u-nu-latn':l,{month:'long',year:'numeric',timeZone:'UTC'});
    return `<figure class="yr-k"><div class="yr-y" role="img" aria-label="${esc(p)}">★★★★★</div><blockquote>${esc(y.metin[l])}</blockquote><figcaption>${esc(y.ad)}<small>${y.kaynak==='yandex'?esc(yx):'TripAdvisor'} · ${esc(t)}${l===y.dil?'':' · '+esc(c)}</small></figcaption></figure>`}).join('')+bos(l)+'</div>'};
for(const l of D){
  if(l!=='ar')fs.writeFileSync(`${K}/yorumlar/dosya/${l}.html`,`<section class="y-full" id="yorumlar" aria-labelledby="yorumlar-b"><style>${css}</style>${ic(l)}</section>\n`);
  const f=`${A}/icerik/${l}.json`,o=JSON.parse(oku(f));o.yr=ic(l);fs.writeFileSync(f,JSON.stringify(o)+'\n')}
/* uygulama: bolumun yeri (index.html + govde.html), doldurulmasi (gorunum.js + kaynagi), stili (ek.css + gorunum.css) */
const degis=(f,var_,es,ye)=>{let s=oku(f);if(s.split(var_).length===2)return;dur(s.split(es).length===2,f+': capa tam 1 degil');fs.writeFileSync(f,s.replace(es,()=>ye))};
for(const f of [A+'/index.html',K+'/kaynak/app-gorunum/govde.html'])degis(f,'<section class="y-full" id="yorumlar"','<footer class="y-ft" id="gft">','<section class="y-full" id="yorumlar" aria-labelledby="yorumlar-b"></section>\n<footer class="y-ft" id="gft">');
for(const f of [A+'/gorunum.js',K+'/kaynak/app-gorunum/gorunum.js'])degis(f,'$("yorumlar").innerHTML','$("ptn").innerHTML=j.ptn;','$("ptn").innerHTML=j.ptn;$("yorumlar").innerHTML=j.yr||"";');
const BL='/* misafir yorumlari (kaynak/yorumlar/bolum.css) */\n'+css+'#yorumlar:empty{display:none}\n/* misafir yorumlari son */\n',RX=/\/\* misafir yorumlari \(kaynak[^]*?misafir yorumlari son \*\/\n/;
for(const f of [A+'/gorunum.css',K+'/kaynak/app-gorunum/ek.css']){let s=oku(f);s=RX.test(s)?s.replace(RX,()=>BL):s.replace(/\n*$/,'\n')+BL;fs.writeFileSync(f,s)}
let x=oku(A+'/index.html');dur((x.match(/gorunum\.css\?v=\w+/g)||[]).length===1,'gorunum.css anahtari');fs.writeFileSync(A+'/index.html',x.replace(/gorunum\.css\?v=\w+/,'gorunum.css?v='+md(oku(A+'/gorunum.css'))));
console.log('tamam: '+n+' yorum, '+D.length+' dil');
