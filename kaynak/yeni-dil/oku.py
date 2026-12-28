"""Metin dosyalarını okur. ana_<dil>.txt: sozluk_en.txt ile satır satır aynı sıra. bolge_<dil>.txt: @kod|ad|(havalimanından) -e|-de, lead, giriş, 3 paragraf, gezilecek (;), yol, isteğe bağlı +başlık|metin ve ?soru|cevap"""
import os,re
KLS=os.path.dirname(os.path.abspath(__file__))
oku=lambda f:open(f'{KLS}/{f}',encoding='utf-8').read().rstrip('\n').split('\n')
MARKA=['Lara','Kundu','Konyaaltı','Belek','Beldibi','Kemer','Tekirova','Manavgat','Side','Avsallar','Alanya','Mahmutlar']
KODLAR=['lara','kundu','konyaalti','belek','beldibi','kemer','tekirova','manavgat','side','avsallar','alanya','mahmutlar']
def ana(l,kart,otel,transfer,yer={}):
    e,n=oku('sozluk_en.txt'),oku(f'ana_{l}.txt'); assert len(e)==len(n),(len(e),len(n)); D=dict(zip(e,n))
    for b in MARKA:
        y=yer.get(b,b)
        D[f'Antalya Airport – {b} VIP Transfer']=kart(y); D[f'Hotels in {b} and the Antalya Airport VIP transfer price']=otel(y)
        D[f'{b} Hotels →']=transfer(y)+' →'; D[f'{b} Hotels']=D[f'{b} Transfer']=transfer(y)
    return D
def bolge(l,do,w):
    B={}
    for x in re.split(r'(?m)^@','\n'.join(oku(f'bolge_{l}.txt')))[1:]:
        L=x.strip().split('\n'); bas=L[0].split('|'); k,ad=bas[0],bas[1]; g=[y for y in L[1:] if y[0] not in '+?']; assert len(g)==7,(l,k,len(g))
        kar=[tuple(y[1:].split('|',1)) for y in L[1:] if y[0]=='+']; assert len(kar)<=1
        assert k not in B
        B[k]=dict(ad=ad,do=bas[2] if len(bas)>2 else do(ad),w=bas[3] if len(bas)>3 else w(ad),lead=g[0],giris=g[1],hak=g[2:5],gez=g[5].split(';'),yol=g[6],kar=kar[0] if kar else None,ek=[tuple(y[1:].split('|',1)) for y in L[1:] if y[0]=='?'])
    assert len(B)==48,(l,len(B)); return B
