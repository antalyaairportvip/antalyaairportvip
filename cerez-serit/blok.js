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
