#!/usr/bin/env python3
"""Uygulamadaki (/app/) "Sikca sorulan sorular": sitedekiyle ayni (sss/uygula.php): kutular kapali, sss/metin.json'daki iki soru ile 9 soru. 15 dil (ar yalniz uygulamada).
Kullanim: python3 kaynak/sss/sss.py && python3 kaynak/app-gorunum/yeni_dil.py   Idempotent. (yeni_dil.py ek() ve sil()'i buradan alir.)"""
import json,os,re,html,hashlib
B=os.path.dirname(os.path.abspath(__file__)); K=f'{B}/../..'; D=f'{K}/app-gorunum/dosya/icerik'
M=json.loads(open(f'{K}/sss/metin.json',encoding='utf-8').read())
KENDI=re.compile(r'<details class="fq" data-sss="\w+">.*?</details>',re.S); BAS='<div class="gs5 y-faq">'
def sil(s): return KENDI.sub('',s)
def ek(l,s):
    s=sil(s); assert s.count(BAS)==1,l; i=s.index(BAS)+len(BAS); j=s.index('</details></div>',i)+10
    q=re.findall(r'<details class="fq"(?: open)?>(.*?</details>)',s[i:j],re.S); assert len(q)==7,(l,len(q))
    q=['<details class="fq">'+x for x in q]; y=lambda k:'<details class="fq" data-sss="%s"><summary>%s</summary><p>%s</p></details>'%(k,*[html.escape(t,quote=False) for t in M[l][k]])
    q.insert(3,y('gece')); q.insert(2,y('para')); return s[:i]+''.join(q)+s[j:]
if __name__=='__main__':
    for l in M:
        f=f'{D}/{l}.json'; o=json.loads(open(f,encoding='utf-8').read()); o['g3']=ek(l,o['g3'])
        open(f,'w',encoding='utf-8').write(json.dumps(o,ensure_ascii=False,separators=(',',':'))+'\n')
    # stil: sitede sayfaya yazilir (sss/uygula.php STIL), uygulamada gorunum.css + ek.css (uret.py) + index.html ?v=
    A=f'{K}/app-gorunum/dosya'; oku=lambda p:open(p,encoding='utf-8').read(); st=re.search(r'const STIL = .<style id="sss-st">(.*?)</style>',oku(f'{K}/sss/uygula.php'))[1]
    BL='/* sik sorulan sorular (sss/uygula.php STIL) */\n'+st+'\n/* sik sorulan sorular son */\n'; RX=re.compile(r'/\* sik sorulan sorular \(sss[\s\S]*?sik sorulan sorular son \*/\n')
    for f in [f'{A}/gorunum.css',f'{K}/kaynak/app-gorunum/ek.css']:
        s=oku(f); s=RX.sub(lambda m:BL,s) if RX.search(s) else s.rstrip('\n')+'\n'+BL; open(f,'w',encoding='utf-8').write(s)
    x,n=re.subn(r'gorunum\.css\?v=\w+','gorunum.css?v='+hashlib.md5(oku(f'{A}/gorunum.css').encode()).hexdigest()[:8],oku(f'{A}/index.html')); assert n==1; open(f'{A}/index.html','w',encoding='utf-8').write(x)
    print('tamam',len(M))
