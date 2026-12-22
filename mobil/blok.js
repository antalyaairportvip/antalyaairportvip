/* mobil-2026-12-21 (sahibin onayi): cerez seridi dar telefonda ekrandan tasmaz (uzun Rusca baglanti sutunu genisletiyordu) ve
   "Gizlilik ve cerez politikasi" baglantisinin dokunma alani 16 -> 32 px olur; serit yuksekligi TR/EN/DE'de degismez. Izin mantigi, metinler ve dugmeler DEGISMEZ. */
(function(){
  var st=document.createElement("style");
  st.textContent="@media(max-width:640px){#ck.ck{grid-template-columns:minmax(0,1fr) auto}#ck.ck>p,#ck.ck>a{min-width:0;overflow-wrap:anywhere}"+
    "#ck.ck>a{white-space:normal;padding:8px 0;margin:-8px 0}}";
  document.head.appendChild(st)})();
