<?php
/* Uygulama (/app/) gorunumu = sitenin mobil gorunumu (sahibin istegi 2026-12-26). php uygula.php <public_html> <yedek klasoru>
   Yeni dosyalar: app/gorunum.css, gorunum.js, icerik/*.json. Degisen: app/index.html, app/sw.js (SHELL +1, FILES), robots.txt (+Disallow /app/icerik/).
   app.js: elli yer (tel2a..f-*.txt: istege bagli ikinci irtibat numarasi, kaynak/ikinci-numara/yap.py uretir; sahibin istegi 2026-12-29; para1..4-*.txt: ilk para birimi telefonun dilinden (ru USD, tr TL, diger EUR; sahibin istegi 2026-12-28), ek hizmet fiyati "TL ≈ doviz"; pgit-*.txt, ityer-*.txt, ithava-*.txt, itucus-*.txt, itkod-*.txt: Italyanca bolge listesi, yer ve havalimani yazimlari, ucus saati yazisi, telefon kodu; pghu-*.txt, huyer-*.txt, huhava-*.txt, huulke-*.txt, huucus-*.txt, hukod-*.txt: Macarca bolge listesi, yer ve havalimani yazimlari, ulke adi, ucus saati yazisi, telefon kodu; pgsv-*.txt, svyer-*.txt, svhava-*.txt, svulke-*.txt, svucus-*.txt, svkod-*.txt: Isvecce bolge listesi, havalimani yazimlari, ulke adi, ucus saati yazisi, telefon kodu; pglt-*.txt, ltyer-*.txt, lthava-*.txt (iki kelimeli havalimani: oro uostas), ltulke-*.txt, ltucus-*.txt, ltkod-*.txt: Litvanca bolge listesi, yer ve havalimani yazimlari, ulke adi, ucus saati yazisi, telefon kodu; pgfr-*.txt, fryer-*.txt: Fransizca bolge listesi, havalimani yazimlari; pgcs-*.txt, csyer-*.txt, csulke-*.txt: Cekce bolge listesi, havalimani ve yer yazimlari, ulke adi; pgro-*.txt, royer-*.txt (havalimani yazimlari), roulke-*.txt, roucus-*.txt, rokod-*.txt: Romence bolge listesi, ulke adi, ucus saati yazisi, telefon kodu; pgdil-*.txt, pgnl-*.txt, pguk-*.txt: menude Lehce, Felemenkce ve Ukraynaca bolge listesi; ukyer-*.txt, ukulke-*.txt: Ukraynaca yazilan yer adlari; rpick-*.txt: donuste otelden alinis saati; bdil-*.txt: rezervasyon belgesinin dili, bkz. voucher-dil/).
   i18n.js: yalniz Lehce ve Felemenkce ikiser fiyat metni ("netto" -> son fiyat). i18n2.js, style.css, PHP ve paneller DEGISMEZ. index.html yalniz taninan surumse (eski canli md5 ya da bu aracin uretimi) degisir.
   Romence (2026-12-28) ve sonraki dillerin metinleri i18n.js'e yazilmaz, gorunum.js ile gelir (kaynak/app-gorunum/yeni_dil.py).
   Idempotent. Bir adim olmazsa index.html ve sw.js eski halinde kalir. */
error_reporting(E_ALL); ini_set('display_errors','1');
list(,$PUB,$BAK)=$argv; $A="$PUB/app"; $D=__DIR__.'/dosya'; $ESKI=['192feee7efd9b850f4ddccde0b3e13c8'];
function bit($m,$k=0){echo "$m\n";exit($k);}
function yaz($f,$s){ $t="$f.gorunum-yeni.".getmypid(); $m=is_file($f)?(fileperms($f)&0777):0644;
  if(@file_put_contents($t,$s)!==strlen($s)||md5_file($t)!==md5($s)){@unlink($t);return false;}
  @chmod($t,$m); if(!@rename($t,$f)){@unlink($t);return false;} clearstatcache(); return md5_file($f)===md5($s);}
function yedek($f){global $PUB,$BAK; $h=$BAK.substr($f,strlen($PUB)); @mkdir(dirname($h),0700,true); return @copy($f,$h)&&md5_file($h)===md5_file($f);}
foreach(['index.html','sw.js','app.js','i18n.js','i18n2.js'] as $f) if(!is_file("$A/$f")) bit("HATA: app/$f yok; dokunulmadi",1);
// robots.txt (bagimsiz)
$r="$PUB/robots.txt"; $s=(string)@file_get_contents($r); $c="Disallow: /harita.php\n";
if(strpos($s,'Disallow: /app/icerik/')!==false) $rob='zaten';
elseif(substr_count($s,$c)!==1) $rob='HATA: capa yok, dokunulmadi';
else $rob=(yedek($r)&&yaz($r,str_replace($c,$c."Disallow: /app/icerik/\n",$s)))?'eklendi':'HATA: yazilamadi';
// i18n.js (bagimsiz): Lehcede "cena netto" = vergi haric demek; iki metin duzeltilir (sahibin onayi 2026-12-28); Felemenkcede ayni, sitedeki yaziyla esit. Her metin tam 1 kez degilse dokunulmaz.
$i0=$i1=file_get_contents("$A/i18n.js"); $i18='zaten';
foreach(['Stałe ceny netto i bezpłatne powitanie na lotnisku.'=>'Stała cena za pojazd i bezpłatne powitanie na lotnisku.','np:"Cena netto"'=>'np:"Cena końcowa"',
  'Privétransfer vanaf de luchthaven. Vaste nettoprijzen en gratis ontvangst op de luchthaven.'=>'Privétransfer vanaf de luchthaven. Een vaste prijs per voertuig en gratis ontvangst op de luchthaven.','np:"Nettoprijs"'=>'np:"Eindprijs"'] as $e=>$y){
  if(substr_count($i1,$y)===1&&!substr_count($i1,$e)) continue; if(substr_count($i1,$e)!==1){$i18='HATA: metin tam 1 degil, dokunulmadi';$i1=$i0;break;} $i1=str_replace($e,$y,$i1); }
$i2=$i1!==$i0;
$DIL=['tr','en','de','ru','pl','nl','uk','ar','fr','cs','ro','lt','sv','hu','it']; $yeni=['gorunum.css','gorunum.js'];
foreach($DIL as $l) $yeni[]="icerik/$l.json";
foreach(array_merge($yeni,['index.html']) as $f) if(!is_file("$D/$f")||filesize("$D/$f")<1000) bit("HATA: depoda $f eksik; dokunulmadi",1);
$ix=file_get_contents("$A/index.html"); $iy=file_get_contents("$D/index.html"); $sw=file_get_contents("$A/sw.js");
$fark=0; foreach($yeni as $f) if(!is_file("$A/$f")||md5_file("$A/$f")!==md5_file("$D/$f")) $fark++;
// tel2a..f (istege bagli ikinci numara, 2026-12-29): uygulama ancak sunucu bu alani kaydediyorsa sorar (panel-tel2-calistir.sh); yoksa misafirin yazdigi kaybolurdu
foreach(['rezervasyon.php','yonetim.php'] as $f) if(strpos((string)@file_get_contents("$PUB/$f"),"['tel2']")===false) bit("HATA: $f ikinci numarayi (tel2) henuz tanimiyor; dokunulmadi; robots $rob",1);
$js=$jn=file_get_contents("$A/app.js"); $jt=true;
foreach(['rpick','bdil','pgdil','pgnl','pguk','ukyer','ukulke','pgro','royer','roulke','roucus','rokod','pgcs','csyer','csulke','pgfr','fryer','pglt','ltyer','lthava','ltulke','ltucus','ltkod','pgsv','svyer','svhava','svulke','svucus','svkod','pghu','huyer','huhava','huulke','huucus','hukod','pgit','ityer','ithava','itucus','itkod','para1','para2','para3','para4','tel2a','tel2b','tel2c','tel2d','tel2e','tel2f'] as $c){ $je=trim(file_get_contents(__DIR__."/$c-eski.txt")); $jy=trim(file_get_contents(__DIR__."/$c-yeni.txt"));
  if(substr_count($jn,$jy)===1) continue; if(substr_count($jn,$je)!==1) bit("HATA: app.js $c capasi tam 1 degil; dokunulmadi",1); $jt=false; $jn=str_replace($je,$jy,$jn); }
$swek=[]; foreach($yeni as $f) if(strpos($sw,'"'.$f.'"')===false) $swek[]=$f; // sonradan eklenen dil dosyalari (or. icerik/ro.json)
$tam=$jt&&!$swek;
if($ix===$iy&&!$fark&&$tam&&!$i2) bit("zaten (degisiklik yok; robots $rob; i18n $i18)",strncmp($rob,'HATA',4)?0:1);
if(!in_array(md5($ix),$ESKI,true)&&strpos($ix,'kaynak/app-gorunum/uret.py')===false) bit('HATA: canli app/index.html taninmiyor ('.md5($ix)."); dokunulmadi; robots $rob",1);
$re='/var SHELL = "aav-shell-v(\d+)";/'; if(preg_match_all($re,$sw,$m)!==1) bit('HATA: sw.js SHELL satiri tam 1 degil; dokunulmadi',1);
$v=$m[1][0]+1; $sy=preg_replace($re,'var SHELL = "aav-shell-v'.$v.'";',$sw);
if(strpos($sw,'"gorunum.css"')===false){ $c='"style.css", "app.js",'; if(substr_count($sy,$c)!==1) bit('HATA: sw.js FILES capasi yok; dokunulmadi',1);
  $sy=str_replace($c,'"style.css", "'.implode('", "',$yeni).'", "app.js",',$sy); }
elseif($swek){ $c='"icerik/cs.json", '; if(substr_count($sy,$c)!==1) bit('HATA: sw.js cs.json capasi tam 1 degil; dokunulmadi',1);
  $sy=str_replace($c,$c.'"'.implode('", "',$swek).'", ',$sy); }
foreach(['index.html','sw.js','app.js'] as $f) if(!yedek("$A/$f")) bit('HATA: yedek alinamadi; dokunulmadi',1);
if(!is_dir("$A/icerik")&&!@mkdir("$A/icerik",0755)) bit('HATA: app/icerik acilamadi',1);
foreach($yeni as $f){ if(is_file("$A/$f")) yedek("$A/$f"); if(!yaz("$A/$f",file_get_contents("$D/$f"))) bit("HATA: app/$f yazilamadi; index.html ve sw.js eski halinde",1); }
if(!$jt&&!yaz("$A/app.js",$jn)){ yaz("$A/app.js",$js); bit('HATA: app.js yazilamadi; eskisi geri kondu',1); }
if($i2) $i18=(yedek("$A/i18n.js")&&yaz("$A/i18n.js",$i1))?'duzeltildi':'HATA: yazilamadi, eskisi duruyor';
if(!yaz("$A/index.html",$iy)){ yaz("$A/app.js",$js); yaz("$A/index.html",$ix); bit('HATA: index.html yazilamadi; eskisi geri kondu',1); }
if(!yaz("$A/sw.js",$sy)){ yaz("$A/sw.js",$sw); yaz("$A/index.html",$ix); yaz("$A/app.js",$js); bit('HATA: sw.js yazilamadi; hepsi geri kondu',1); }
bit("TAMAM yeni gorunum kondu (sw v$v, ".count($yeni)." dosya + index.html; robots $rob; i18n $i18)",strncmp($rob,'HATA',4)?0:1);
