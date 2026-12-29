#!/usr/bin/env python3
"""Ikinci irtibat numarasi (tel2, istege bagli): on yuz dosyalarini uretir.
  python3 -I kaynak/ikinci-numara/yap.py <canli assets/app.js> <canli app/app.js>     (depo kokunden)
  1) site formu : komsu-otel/app.js + panel-saat/app.js (ayni dosya) ve iki md5.txt
  2) /app/      : app-gorunum/tel2a..f-{eski,yeni}.txt + app-gorunum/dosya/index.html icindeki app.js?v= anahtari
Metinler metin.json (15 dil: acan dugme, etiket, ipucu, uyari). Alan HTML'de yok, app.js ekler: form 500+ sayfada."""
import json,sys,hashlib,glob,re,os
K=os.path.dirname(os.path.abspath(__file__)); M=json.load(open(f'{K}/metin.json',encoding='utf-8'))
oku=lambda p:open(p,encoding='utf-8',newline='').read()
def yaz(p,s):
    with open(p,'w',encoding='utf-8',newline='') as f: f.write(s)
md=lambda s:hashlib.md5(s.encode()).hexdigest()
def tablo(dl): return '{'+','.join(d+':'+json.dumps(M[d],ensure_ascii=True,separators=(',',':')) for d in dl)+'}'
SITE=['tr','en','de','ru','pl','nl','uk','ro','cs','fr','lt','sv','hu','it']; APP=SITE+['ar']; assert set(M)==set(APP) and all(len(x)==4 for x in M.values())
# Iki uygulamada da ayni: alan yoksa telefon hucresine eklenir; varsa yalniz ulke listesi ve metinler dile gore yenilenir. Ulke +90 ile baslar.
ORTAK='''/* tel2: istege bagli ikinci irtibat numarasi (misafir Turkiye'de baska numara kullaniyorsa); dugmeye dokununca acilir, bossa hicbir sey degismez. Metinler: kaynak/ikinci-numara */
var T2=@T;
function t2Kur(){var a=$("tel"),s=$("tkod");if(!a||!s)return;var x=T2[L]||T2.en,c=a.parentNode.parentNode,b=$("t2b");
  if(!b){var w=document.createElement("div"),l=document.createElement("label"),r=document.createElement("div"),k=document.createElement("select"),i=document.createElement("input"),h=document.createElement("p");
    b=document.createElement("button");b.type="button";b.id="t2b";b.setAttribute("aria-expanded","false");b.setAttribute("aria-controls","t2w");
    b.style.cssText="display:block;width:auto;margin:0;padding:9px 2px 7px;border:0;background:none;color:var(--gl);font:600 14px/1.35 Barlow,sans-serif;text-align:start;cursor:pointer";
    w.id="t2w";w.hidden=true;w.style.marginTop="12px";l.htmlFor=i.id="tel2";r.className="tel2";k.id="tkod2";i.type="tel";i.maxLength=20;i.setAttribute("inputmode","tel");i.autocomplete=k.autocomplete="off";i.placeholder="5xx xxx xx xx";h.className="hint";h.id="t2h";i.setAttribute("aria-describedby","t2h");
    r.appendChild(k);r.appendChild(i);w.appendChild(l);w.appendChild(r);w.appendChild(h);c.appendChild(b);c.appendChild(w);
    b.addEventListener("click",function(){t2Ac(true);i.focus()})}
  var k2=$("tkod2"),v=k2.value||"TR";k2.innerHTML=s.innerHTML;k2.value=v;k2.setAttribute("aria-label",@LC);b.textContent=x[0];$("t2w").firstChild.textContent=x[1];$("t2h").textContent=x[2]}
function t2Ac(on){var b=$("t2b");if(!b)return;b.style.display=on?"none":"block";b.setAttribute("aria-expanded",on?"true":"false");$("t2w").hidden=!on}
'''
ortak=lambda dl,lc:ORTAK.replace('@T',tablo(dl)).replace('@LC',lc)
def degis(s,a,b):
    assert s.count(a)==1,(s.count(a),a[:80]); return s.replace(a,b)
# ---------------------------------------------------------------- 1) site
E=oku(sys.argv[1]); s=E; assert 'tel2:' not in E
s=degis(s,'"y6","tel","eposta"','"y6","tel","tel2","eposta"')
s=degis(s,'''+x[1]+"</option>"}).join("");
  s.value=cur}
''','''+x[1]+"</option>"}).join("");
  s.value=cur;t2Kur()}
'''+ortak(SITE,'(T[L]||T.en).lc||""'))
s=degis(s,'''function telNo(){
  var raw=$("tel").value.trim(),d=raw.replace(/\\D/g,""),c=String(CC[$("tkod").value]||"");''','''function telNo(i,k){
  var raw=$(i||"tel").value.trim(),d=raw.replace(/\\D/g,""),c=String(CC[$(k||"tkod").value]||"");''')
s=degis(s,'''  chk("tel",telNo().length>=8&&telNo().length<=15);
''','''  chk("tel",telNo().length>=8&&telNo().length<=15);
  var n2=v("tel2")?telNo("tel2","tkod2"):"";if(v("tel2")&&(n2.length<8||n2.length>15))flag("tel2",(T2[L]||T2.en)[3]);
''')
s=degis(s,'tel:"+"+num,email:v("eposta"),','tel:"+"+num,tel2:n2&&n2!==num?"+"+n2:"",email:v("eposta"),')
for d in ('komsu-otel','panel-saat'):
    yaz(f'{d}/app.js',s); m=oku(f'{d}/md5.txt'); sat=m.split('\n')
    i=[n for n,x in enumerate(sat) if x.startswith('assets/app.js ')]; assert len(i)==1
    p=sat[i[0]].split(' '); p[2]=md(s)
    if d=='komsu-otel': p[1]=md(E)
    sat[i[0]]=' '.join(p); yaz(f'{d}/md5.txt','\n'.join(sat))
print('site',md(E),'->',md(s),'+%d bayt'%(len(s.encode())-len(E.encode())),'anahtar',md(s)[:10])
# ---------------------------------------------------------------- 2) /app/
A=oku(sys.argv[2]); n=A; assert 'tel2:' not in A
C={
'tel2a':('''s.value=CC[cur]?cur:"TR";s.setAttribute("aria-label",t("tk"))}
function telNo(){var raw=$("tel").value.trim(),d=raw.replace(/\\D/g,""),c=String(CC[$("tkod").value]||"");if(!d)return"";''',
 '''s.value=CC[cur]?cur:"TR";s.setAttribute("aria-label",t("tk"));t2Kur()}
'''+ortak(APP,'t("tk")')+'''function telNo(i,k){var raw=$(i||"tel").value.trim(),d=raw.replace(/\\D/g,""),c=String(CC[$(k||"tkod").value]||"");if(!d)return"";'''),
'tel2b':('var p=id==="tel"?e.parentNode:e;\n  p.classList.toggle("bad",!!bad);if(id==="tel")e.classList','var tl=id==="tel"||id==="tel2",p=tl?e.parentNode:e;\n  p.classList.toggle("bad",!!bad);if(tl)e.classList'),
'tel2c':('var FLD=["nf","nt","ad","tel","eposta",','var FLD=["nf","nt","ad","tel","tel2","eposta",'),
'tel2d':('need("tel",telOk(num),t("e_p"));','need("tel",telOk(num),t("e_p"));var n2=v("tel2")?telNo("tel2","tkod2"):"";need("tel2",!v("tel2")||telOk(n2),(T2[L]||T2.en)[1].replace(/ \\(.*/,""));'),
'tel2e':('tel:"+"+num,email:v("eposta"),','tel:"+"+num,tel2:n2&&n2!==num?"+"+n2:"",email:v("eposta"),'),
'tel2f':('["ad","tel","eposta","ucus","tarih","saat","rtar","rsaat"].forEach(function(i){$(i).value=""});','["ad","tel","tel2","eposta","ucus","tarih","saat","rtar","rsaat"].forEach(function(i){$(i).value=""});t2Ac(false);'),
}
for k,(a,b) in C.items():
    n=degis(n,a,b); assert n.count(b)==1
    yaz(f'app-gorunum/{k}-eski.txt',a+'\n'); yaz(f'app-gorunum/{k}-yeni.txt',b+'\n')
yam=''.join(open(p,encoding='utf-8').read() for p in sorted(glob.glob('app-gorunum/*-yeni.txt'))); a=hashlib.md5(yam.encode()).hexdigest()[:8] # yeni_dil.py ile ayni hesap
ix=oku('app-gorunum/dosya/index.html'); ix,c=re.subn(r'"app\.js\?v=\w+','"app.js?v='+a,ix); assert c==1; yaz('app-gorunum/dosya/index.html',ix)
if len(sys.argv)>3: yaz(sys.argv[3],n)
print('app',md(A),'->',md(n),'+%d bayt'%(len(n.encode())-len(A.encode())),'anahtar',a)
