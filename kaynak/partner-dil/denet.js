// Acenta uygulamasi dil denetimi: her dilde ayni anahtarlar, ayni %s/%d/%c/%k, HTML'deki tum data-t metinleri var mi? node kaynak/partner-dil/denet.js
const fs=require("fs"),K=__dirname+"/../../acenta-app/";global.window={};eval(fs.readFileSync(K+"diller.js","utf8"));
const s=fs.readFileSync(K+"app.js","utf8"),a=s.indexOf("  var T = {"),b=s.indexOf("  var EKD =");const T=new Function(s.slice(a,b)+"return T;")();
const E=window.AAV_ACENTA_DIL,p=x=>(String(x).match(/%[sdck]/g)||[]).sort().join(),h=fs.readFileSync(K+"index.html","utf8");let n=0;const u=(...x)=>{n++;console.log(...x)};
for(const [l,t] of Object.entries({...T,...E})){for(const k in T.en){if(!t[k])u(l,"eksik",k);else if(p(t[k])!==p(T.en[k]))u(l,"yer tutucu",k);else if(/\s$/.test(T.en[k])&&!/\s$/.test(t[k]))u(l,"sonda bosluk yok",k)}for(const k in t)if(!(k in T.en))u(l,"fazla",k);
 for(const m of h.matchAll(/data-t="(\w+)"/g))if(!t[m[1]])u(l,"html",m[1]);if((h.match(new RegExp('<option value="'+l+'">',"g"))||[]).length!==2)u(l,"dil listesi")}
console.log(Object.keys({...T,...E}).join(),Object.keys(T.en).length+" metin,",n+" sorun");process.exit(n?1:0);
