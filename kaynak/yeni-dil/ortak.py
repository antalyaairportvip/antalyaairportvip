"""Yeni dillerin ortak parçaları: dil listesi (düğme sırası), metin paketleri, dil seçici, hreflang.  DIL=<kod> python3 yap_bolge.py"""
import os,re,hashlib,importlib,html
KLS=os.path.dirname(os.path.abspath(__file__)); DIL=os.environ.get('DIL','nl')
DILLER=['pl','nl','uk','ro','cs','fr','lt','sv','hu','it']                                   # sıra = seçicideki sıra; yeni dil sona eklenir
PK={l:importlib.import_module('paket_'+l) for l in DILLER}
SURUM=lambda j:hashlib.md5(open(f'{KLS}/../../yeni-dil/js/{j}.js','rb').read()).hexdigest()[:8]
KOD=lambda l:getattr(PK[l],'KOD',l.upper())       # düğmedeki kısaltma (Ukraynaca: UA)
def ADR(l,k): return f'/{l}/' if k=='' else PK[l].LISTE if k=='liste' else PK[l].adres(k)
U='https://antalyaairportvip.com'
def hrefler(k): return '\n'.join(f'<link rel="alternate" hreflang="{l}" href="{U}{ADR(l,k)}">' for l in DILLER)
# Seçici: TR EN DE RU düğmelerinin yanında 5. düğme. Biçim ve stil yeni-dil/secici.json'da; uygula.php aynı dosyayı kullanır.
import json
SC=json.load(open(KLS+'/../../yeni-dil/secici.json',encoding='utf-8')); CSS_DL=SC['stil']+'\n'
def secici(k):
    a=''.join(f'<a class="lg{" on" if l==DIL else ""}" data-l="{l}" href="{ADR(l,k)}" hreflang="{l}" lang="{l}"{" aria-current=" + chr(34) + "true" + chr(34) if l==DIL else ""}>{PK[l].AD}</a>' for l in DILLER)
    return SC['bas'].replace('{etiket}',f'{KOD(DIL)} – {PK[DIL].DIGER}').replace('<summary','<summary class="on"').replace(SC['simge'],KOD(DIL))+a+SC['son']
def temizle(s):
    """Canlı İngilizce sayfadan yeni dillerin izlerini siler (üretici her seferinde sıfırdan ekler)"""
    s=re.sub(r'<link rel="alternate" hreflang="(?!tr"|en"|de"|ru"|x-default")[a-z]{2}"[^>]*>\n','',s)
    s=re.sub(r'<details class="y-dl".*?</details>','',s,flags=re.S); s=s.replace(CSS_DL,'')
    return re.sub(r'<a class="lg" data-l="(?!tr"|en"|de"|ru")[a-z]{2}"[^>]*>[^<]*</a>','',s)
