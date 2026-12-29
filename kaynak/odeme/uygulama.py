#!/usr/bin/env python3
"""/app/ alt bilgisi (Turkce): sozlesme baglantisi + icerik surumu. python3 -I kaynak/odeme/uygulama.py ; idempotent. Deploy: app-gorunum-calistir.sh"""
import re, os, json, hashlib
D = os.path.join(os.path.dirname(os.path.abspath(__file__)), '../../app-gorunum/dosya')
oku = lambda p: open(f'{D}/{p}', encoding='utf-8').read()
def yaz(p, s): open(f'{D}/{p}', 'w', encoding='utf-8').write(s)
A = r'<a href=\"%s\" target=\"_blank\" rel=\"noopener\">%s</a>'
C = A % ('/iptal-ve-iade-politikasi.html', 'İptal ve İade Politikası')
E = A % ('/mesafeli-satis-sozlesmesi.html', 'Mesafeli Satış Sözleşmesi')
s = oku('icerik/tr.json'); assert s.count(C) == 2
if s.count(C + E) != 2:
    assert E not in s; s = s.replace(C, C + E); json.loads(s); yaz('icerik/tr.json', s)
sur = hashlib.md5(''.join(oku(f'icerik/{f}') for f in sorted(os.listdir(f'{D}/icerik'))).encode()).hexdigest()[:8]
js, n = re.subn(r'var AAV_ICERIK="[0-9a-f]{8}";', f'var AAV_ICERIK="{sur}";', oku('gorunum.js')); assert n == 1; yaz('gorunum.js', js)
ix, n = re.subn(r'gorunum\.js\?v=[0-9a-f]{8}', 'gorunum.js?v=' + hashlib.md5(js.encode()).hexdigest()[:8], oku('index.html')); assert n == 1; yaz('index.html', ix)
print('icerik surumu', sur)
