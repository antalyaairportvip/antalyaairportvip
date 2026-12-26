#!/usr/bin/env python3
"""Arapca voucher yazi tipi (DejaVu Sans alt kumesi) + aav-voucher-dil.php harf bicimleri tablosu. python3 -I uret-font.py <canli dejavu-map.json>"""
import json,sys,os,re,unicodedata as u
from fontTools import subset
from fontTools.ttLib import TTFont
B=os.path.dirname(os.path.abspath(__file__)); esk=json.load(open(sys.argv[1]))
bic={}
for c in list(range(0xFB50,0xFBFF+1))+list(range(0xFE80,0xFEF5)):
    p=u.decomposition(chr(c)).split()
    if len(p)==2 and p[0] in('<isolated>','<final>','<initial>','<medial>'): bic.setdefault(int(p[1],16),{})[p[0][1:-1]]=c
bic={k:v for k,v in bic.items() if 'isolated' in v}
bic={k:v for k,v in bic.items() if k<=0x64A or k in(0x67E,0x686,0x698,0x6A9,0x6AF,0x6CC)}
t=[]
for k,v in sorted(bic.items()):
    a=[v['isolated']]+([v['final']] if 'final' in v else [])+([v['initial'],v['medial']] if 'initial' in v and 'medial' in v else [])
    t.append('0x%X => array(%s)'%(k,', '.join('0x%X'%x for x in a)))
f=f'{B}/aav-voucher-dil.php'; s=open(f,encoding='utf-8').read()
s,n=re.subn(r'\$T = array\([^;]*\); return \$T;',lambda m:'$T = array(/*BICIM*/ '+', '.join(t)+'); return $T;',s); assert n==1; open(f,'w',encoding='utf-8').write(s)
meta={}
for k,ad in(('r','DejaVuSans.ttf'),('b','DejaVuSans-Bold.ttf')):
    p='/usr/share/fonts/truetype/dejavu/'+ad; F=TTFont(p); cm=F.getBestCmap()
    ist={int(c) for c in esk[k]['c']}|{0x60C,0x61B,0x61F,0x640,0x2190}|set(range(0x660,0x66A))|set(range(0xFEF5,0xFEFD))|{x for v in bic.values() for x in v.values()}
    print(k,'eksik:',[hex(x) for x in ist if x not in cm])
    o=subset.Options(); o.layout_features=[]; o.hinting=False; o.notdef_outline=True; o.name_IDs=[]; o.drop_tables+=['GSUB','GPOS','GDEF','kern','FFTM']
    S=subset.Subsetter(o); S.populate(unicodes=ist); S.subset(F); cik=f'{B}/pdf/dejavu-ar-{k}.ttf'; F.save(cik)
    F=TTFont(cik); q=1000/F['head'].unitsPerEm; go=F.getGlyphOrder(); id={g:i for i,g in enumerate(go)}
    hd=F['head']; meta[k]=dict(file=f'dejavu-ar-{k}.ttf',c={str(c):id[g] for c,g in F.getBestCmap().items()},w=[round(F['hmtx'][g][0]*q) for g in go],asc=esk[k]['asc'],desc=esk[k]['desc'],bbox=[round(x*q) for x in(hd.xMin,hd.yMin,hd.xMax,hd.yMax)])
json.dump(meta,open(f'{B}/pdf/dejavu-ar-map.json','w'),separators=(',',':'))
