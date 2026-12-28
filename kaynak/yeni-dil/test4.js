// Gerçek adres düzeninde yerel sunum: /pl/* yeni sayfalar, /assets ve /yd canlı kopya, fiyatlar kayıtlı canlı yanıt
const {chromium}=require('playwright'),fs=require('fs'),path=require('path');
const S=__dirname+'/cikti/site',C=__dirname+'/../canli',K=JSON.parse(fs.readFileSync(__dirname+'/kayit/yanit.json'));
const V=n=>__dirname+'/varlik/'+n.replace(/\?.*/,'').replace(/\//g,'_');
const wid=+process.argv[2],ek=process.argv[3]==='cek';
(async()=>{const b=await chromium.launch();const L=[];(function g(d){for(const f of fs.readdirSync(d))L.push('/pl/'+(f==='index.html'?'':f))})(S+'/pl');
const c=await b.newContext({viewport:{width:wid,height:850},locale:'pl-PL'});const yok={},son=[];
await c.route('**/*',r=>{const u=new URL(r.request().url()),p=u.pathname;let f;
 if(u.hostname!=='antalyaairportvip.com')return r.abort();
 if(p.startsWith('/pl/'))f=S+(p==='/pl/'?'/pl/index.html':p);
 else if(p==='/assets/app.js'||p==='/assets/data.js')f=C+p.replace('/assets','');
 else if(p==='/yd/tema.css')f=C+'/tema.css';
 else if(p==='/assets/dil/pl.js')f=__dirname+'/dil-pl.js';else if(p==='/assets/dil/ortak.js')f=__dirname+'/dil-ortak.js';
 else if(p==='/harita.php'){const i=u.searchParams.get('islem'),g=n=>u.searchParams.get(n)||'';let o={ok:0};if(i==='fiyat')o=K.fiyat[g('a')+'|'+g('b')]||K.fiyat[g('b')+'|'+g('a')]||{ok:0};else if(i==='ara')o=K.ara[g('q')]||{ok:1,s:[]};else if(i==='liste'){o={ok:1,f:{}};g('ids').split(',').forEach(x=>{const y=K.fiyat['ayt|'+x];if(y)o.f[x]={p13:y.p13,p46:y.p46,psp:y.psp}})}else o=K[i]||{ok:0};return r.fulfill({json:o})}
 else if(p==='/sayac.php')return r.fulfill({status:204,body:''});else if(p==='/rezervasyon.php'){r.request().frame().page().__p=JSON.parse(r.request().postData());return r.fulfill({json:{ok:1,ref:'TEST-00000',guest:1}})}
 else f=V(p);
 if(!fs.existsSync(f)){yok[p]=1;return r.fulfill({status:404,body:''})}
 r.fulfill({path:f})});
const q=L.slice(),hata=[];await Promise.all([...Array(6)].map(async()=>{while(q.length){const u=q.shift(),p=await c.newPage(),er=[];p.on('pageerror',e=>er.push(e.message));
 await p.goto('https://antalyaairportvip.com'+u);await p.waitForFunction(()=>[...document.querySelectorAll('[data-fb]')].every(e=>/€/.test(e.textContent)),null,{timeout:8000}).catch(()=>{});await p.waitForTimeout(500);
 const r=await p.evaluate(()=>{const I=[...document.images];I.forEach(i=>i.loading='eager');return{L:window.L,h1:document.querySelectorAll('h1').length,tas:document.documentElement.scrollWidth-innerWidth,cur:typeof CUR!=='undefined'&&CUR,nt:document.getElementById('nt')&&nt.placeholder,fiyat:document.getElementById('fiyat')&&document.getElementById('fiyat').textContent,km:document.getElementById('rkm')&&rkm.textContent,fb:[...document.querySelectorAll('[data-fb]')].map(e=>e.textContent),st:[...document.querySelectorAll('.stat b')].map(e=>e.textContent),kal:([...document.querySelectorAll('body *:not(script):not(style)')].filter(e=>!e.closest('.hotl')).map(e=>[...e.childNodes].filter(n=>n.nodeType===3).map(n=>n.data).join(' ')).join('\n').replace(/The Land of Legends/g,'').match(/\b(the|and|your|from|price|booking|vehicle|driver|passengers|fiyat|havaliman\w*|ödeme|yolcu|araç|netto|undefined|None)\b/gi)||[]).join()}});
 await p.waitForTimeout(250);const kir=await p.evaluate(()=>[...document.images].filter(i=>i.complete&&!i.naturalWidth).map(i=>i.src));
 let P=null;if(r.nt){await p.evaluate(()=>{const s=(i,v)=>{const e=document.getElementById(i);e.value=v;e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}))};s('ad','Jan Test');s('tel','512345678');s('eposta','t@example.com');s('ucus','LO123');s('tarih','2027-05-10');s('saat_s','14')});await p.click('#send');await p.waitForTimeout(350);P=p.__p}
 const sor=[];if(r.L!=='pl')sor.push('dil');if(r.h1!==1)sor.push('h1');if(r.tas>0)sor.push('taşma '+r.tas);if(r.kal)sor.push('kalan '+r.kal);if(kir.length)sor.push('resim '+kir);if(er.length)sor.push('hata '+er);if(r.fb.some(x=>!/^€\d/.test(x)))sor.push('euro değil '+r.fb.filter(x=>!/^€\d/.test(x)));
 if(r.nt){if(!P||P.lang!=='en'||P.bdil!=='pl'||P.pb!=='EUR')sor.push('gönderim '+JSON.stringify(P&&[P.lang,P.bdil,P.pb]));if(r.st.length&&(r.fiyat!==r.st[2]||Math.abs(parseFloat(r.km.replace(',','.'))-parseFloat(r.st[0].replace(',','.')))>.6))sor.push('fiyat/km '+[r.fiyat,r.km,r.st])}
 son.push([u,r.nt,r.fiyat,r.km]);if(sor.length)hata.push([u,sor.join(' | ')]);
 if(ek)await p.screenshot({path:__dirname+'/cikti/cek/'+(u.replace(/.*antalya-|\/pl\/|\.html/g,'')||'ana')+'-'+wid+'.png',fullPage:true});await p.close()}}));
console.log(wid,'sayfa',son.length,'sorunlu',hata.length,'bulunmayan',Object.keys(yok));hata.forEach(h=>console.log(h.join(' :: ')));if(wid===390)console.log(son.map(x=>x.slice(1).join(' ')).join('; '));await b.close()})()
