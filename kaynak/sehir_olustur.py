#!/usr/bin/env python3
# IP -> sehir tablosu uretici (Analiz ekrani). Kaynak: npm @ip-location-db/dbip-city-mmdb (DB-IP City Lite, CC BY 4.0, https://db-ip.com).
# Kullanim: python3 -I sehir_olustur.py dbip-city-ipv4.mmdb dbip-city-ipv6.mmdb sehir.bin     (pip install maxminddb)
# Bicim (big endian): "AAVS1\0\0\0" | u32 n4 | u32 n6 | u32 nyer | u32 metin_bayt | n4*(u32 bas, u24 yer) | n6*(u64 ustbit, u24 yer) | (nyer+1)*u32 ofset | metinler "CC\tsehir\til"
# yer 0 = bilinmiyor. Kayit, basladigi adresten bir sonraki kaydin basina kadar gecerlidir. IPv6'da ilk 64 bit kullanilir.
import sys, re, struct, maxminddb
IL = {'Izmir':'İzmir','Istanbul':'İstanbul','Mugla':'Muğla','Aydin':'Aydın','Eskisehir':'Eskişehir','Sanliurfa':'Şanlıurfa','Diyarbakir':'Diyarbakır','Kutahya':'Kütahya','Canakkale':'Çanakkale','Balikesir':'Balıkesir','Tekirdag':'Tekirdağ','Kirklareli':'Kırklareli','Usak':'Uşak','Nigde':'Niğde','Nevsehir':'Nevşehir','Kirsehir':'Kırşehir','Kirikkale':'Kırıkkale','Cankiri':'Çankırı','Corum':'Çorum','Karabuk':'Karabük','Bartin':'Bartın','Duzce':'Düzce','Gumushane':'Gümüşhane','Agri':'Ağrı','Igdir':'Iğdır','Mus':'Muş','Bingol':'Bingöl','Elazig':'Elâzığ','Adiyaman':'Adıyaman','Sirnak':'Şırnak','Kahramanmaras':'Kahramanmaraş','Afyonkarahisar':'Afyonkarahisar'}
yer = {'': 0}; ad = ['']
def yerno(d):
    if not d or not d.get('country_code'): return 0
    c = d['country_code']; s = re.sub(r'\s*\(.*?\)', '', d.get('city') or '').strip(); i = ''
    if c == 'TR':
        i = re.sub(r' Province$', '', d.get('state1') or '').strip(); i = IL.get(i, i); s = IL.get(s, s)
        if s == i: s = ''
    t = '\t'.join((c, s.replace('\t', ' '), i))
    if t not in yer: yer[t] = len(ad); ad.append(t)
    return yer[t]
def aralik(yol, v6):
    out = []; son = 0; sonyer = None
    def ekle(b, y):
        nonlocal sonyer
        if y == sonyer: return
        if out and out[-1][0] == b: out[-1] = (b, y)      # v6'da /64'ten dar aralik: son gelen kalir
        else: out.append((b, y))
        sonyer = y
    for net, d in maxminddb.open_database(yol):
        if v6 and net.version == 4: continue
        b = int(net.network_address); e = int(net.broadcast_address)
        if v6: b >>= 64; e >>= 64
        if b > son: ekle(son, 0)
        ekle(b, yerno(d)); son = e + 1
    if son < (1 << (64 if v6 else 32)): ekle(son, 0)
    return out
a4 = aralik(sys.argv[1], False); a6 = aralik(sys.argv[2], True)
m = [x.encode() for x in ad]; of = [0]
for x in m: of.append(of[-1] + len(x))
assert all(a4[i][0] < a4[i+1][0] for i in range(len(a4)-1)) and all(a6[i][0] < a6[i+1][0] for i in range(len(a6)-1)) and len(ad) < 1 << 24
with open(sys.argv[3], 'wb') as f:
    f.write(b'AAVS1\0\0\0' + struct.pack('>IIII', len(a4), len(a6), len(ad), of[-1]))
    f.write(b''.join(struct.pack('>I', b) + y.to_bytes(3, 'big') for b, y in a4)); f.write(b''.join(struct.pack('>Q', b) + y.to_bytes(3, 'big') for b, y in a6))
    f.write(struct.pack('>%dI' % len(of), *of)); f.write(b''.join(m))
print('v4', len(a4), 'v6', len(a6), 'yer', len(ad))
