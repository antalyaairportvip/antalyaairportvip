// acenta-app/yer.js uretir: havalimani ve yer adlarinin yabanci yazimlari -> haritadaki ad. Kaynak: /app/ app.js (TAKMA0, HAVW) + yeni-dil/js/<dil>.js (EKDIL.hava).
// Kullanim: node kaynak/partner-dil/yer.js <guncel app/app.js>   (yeni dil eklenince, /app/ yamalari uygulanmis kopya ile yeniden calistirilir)
const fs=require("fs"),path=require("path"),K=path.join(__dirname,"..","..");
const s=fs.readFileSync(process.argv[2],"utf8"),nm=x=>String(x).replace(/İ/g,"i").replace(/I/g,"ı").toLowerCase().replace(/ı/g,"i").normalize("NFD").replace(/[\u0300-\u036f]/g,"").replace(/[’`]/g,"'").replace(/\s+/g," ").trim();
function dizi(ad){const i=s.indexOf(ad+"=[")+ad.length+1;let d=0,j=i,q=0;for(;j<s.length;j++){const c=s[j];if(c==='"'&&s[j-1]!=="\\")q=!q;if(q)continue;if(c==="[")d++;if(c==="]"&&--d===0)break}return JSON.parse(s.slice(i,j+1).replace(/\s*\n\s*/g,""))}
const H="Antalya Havalimanı",y={},h=new Set(dizi("HAVW").map(nm));
for(const [ad,l] of dizi("TAKMA0"))for(const a of l.split("|")){const k=nm(a);if(ad===H)h.add(k);else if(k!==nm(ad))y[k]=ad}
global.window=global;for(const f of fs.readdirSync(K+"/yeni-dil/js").filter(f=>f!=="ortak.js").sort()){global.T={};eval(fs.readFileSync(K+"/yeni-dil/js/"+f,"utf8"));EKDIL.hava.split("|").forEach(a=>h.add(nm(a)))}
fs.writeFileSync(K+"/acenta-app/yer.js","/* Uretilen dosya: kaynak/partner-dil/yer.js. h: havalimani sozcukleri, y: yer adlarinin yabanci yazimlari (yazilista aksansiz, kucuk harf) */\nwindow.AAV_ACENTA_YER="+JSON.stringify({h:[...h].sort(),y:Object.fromEntries(Object.entries(y).sort())})+";\n");
console.log("havalimani",h.size,"yer",Object.keys(y).length);
