<?php
/* 4 ana sayfa (/, /en/, /de/, /ru/): sahibin istegi 2026-12-26. php uygula.php <public_html> <yedek klasoru>
   1) form alt yazisi: "hazir mesaj WhatsApp'ta acilir" yanlisti; belge e-postayla gider. data-t kalkar, yoksa assets/data.js eski yaziyi geri koyar. (en/de/ru: gizli onay yazisi ok3 de assets/app.js'teki metinle ayni olur)
   2) 320 px telefonda guven seridi tasmaz  3) telefonda (<=700 px) SSS'nin yalniz ilki acik, alt bilgi basliklari dokununca acilir (Iletisim acik). Bilgisayarda ve JS'siz gorunum ayni.
   HER deploy'da idempotent; capa tam 1 kez degilse o sayfaya DOKUNULMAZ. Blok: sayfa-kisa/blok.html, </body>'den once. */
error_reporting(E_ALL); ini_set('display_errors','1');
list(,$PUB,$BAK)=$argv; $blok=trim((string)file_get_contents(__DIR__.'/blok.html')); $IS='<!-- kisa-2026-12-26'; $son='</script>';
if(strncmp($blok,$IS,strlen($IS))||substr($blok,-9)!==$son){echo "HATA: blok.html okunamadi; dokunulmadi\n";exit(1);}
$M=[
'index.html'=>[['<p class="sub" data-t="bs">Kolay rezervasyon için formu doldurun, hazır mesaj WhatsApp’ta açılır.<','<p class="sub">Bilgileri doldurun, rezervasyon belgeniz (PDF) e-postanıza gelsin.<']],
'en/index.html'=>[['<p class="sub" data-t="bs">For easy booking, fill in the form; a ready-made message opens in WhatsApp.<','<p class="sub">Fill in the form and receive your booking voucher (PDF) by e-mail.<'],
 ['ok3">Don’t forget to press Send in WhatsApp. Our team will contact you via WhatsApp.<','ok3">A confirmation e-mail with your PDF voucher is sent to your e-mail address. For changes or questions, contact us on WhatsApp or by phone.<']],
'de/index.html'=>[['<p class="sub" data-t="bs">Für eine einfache Buchung füllen Sie das Formular aus; die fertige Nachricht öffnet sich in WhatsApp.<','<p class="sub">Formular ausfüllen und den Buchungsbeleg (PDF) per E-Mail erhalten.<'],
 ['ok3">Bitte in WhatsApp auf Senden tippen. Unser Team meldet sich per WhatsApp bei Ihnen.<','ok3">Eine Bestätigungs-E-Mail mit Ihrem PDF-Voucher wird an Ihre E-Mail-Adresse gesendet. Für Änderungen oder Fragen erreichen Sie uns über WhatsApp oder telefonisch.<']],
'ru/index.html'=>[['<p class="sub" data-t="bs">Для удобного бронирования заполните форму — готовое сообщение откроется в WhatsApp.<','<p class="sub">Заполните форму — ваучер бронирования (PDF) придёт на ваш e-mail.<'],
 ['ok3">Не забудьте нажать «Отправить» в WhatsApp. Наша команда свяжется с вами в WhatsApp.<','ok3">Письмо с подтверждением и PDF-ваучером отправляется на ваш e-mail. По вопросам и изменениям свяжитесь с нами в WhatsApp или по телефону.<']],
];
$hata=0;$r=[];
foreach($M as $rel=>$L){ $f="$PUB/$rel";
  if(!is_file($f)||is_link($f)||!is_writable($f)){$r[]="$rel HATA yok/yazilamiyor";$hata=1;continue;}
  $s=$e=file_get_contents($f); $h='';
  foreach($L as $c){ if(substr_count($s,$c[1])===1&&substr_count($s,$c[0])===0)continue; if(substr_count($s,$c[0])!==1){$h='metin capasi tam 1 degil';break;} $s=str_replace($c[0],$c[1],$s); }
  if(!$h){ $i=strpos($s,$IS);
    if($i!==false){ $j=strpos($s,$son,$i); if($j===false||substr_count($s,$IS)!==1)$h='blok bozuk'; else $s=substr($s,0,$i).$blok.substr($s,$j+9); }
    elseif(substr_count($s,'</body>')!==1||substr_count($s,'<div class="y-fg">')!==1||substr_count($s,'<h2 class="fh">')!==4||substr_count($s,'<details class="fq" open')<2)$h='sayfa yapisi taninmadi';
    else $s=str_replace('</body>',$blok."\n</body>",$s); }
  if($h){$r[]="$rel HATA $h, dokunulmadi";$hata=1;continue;}
  if($s===$e){$r[]="$rel zaten";continue;}
  $y="$BAK/$rel"; @mkdir(dirname($y),0700,true); $t="$f.kisa-yeni.".getmypid();
  if(!@copy($f,$y)||md5_file($y)!==md5($e)){$r[]="$rel HATA yedek alinamadi";$hata=1;continue;}
  if(@file_put_contents($t,$s)!==strlen($s)||md5_file($t)!==md5($s)){@unlink($t);$r[]="$rel HATA yazilamadi";$hata=1;continue;}
  @chmod($t,fileperms($f)&0777); if(!@rename($t,$f)){@unlink($t);$r[]="$rel HATA yerine konamadi";$hata=1;continue;}
  clearstatcache(); if(md5_file($f)!==md5($s)){@copy($y,$f);$r[]="$rel HATA dogrulanamadi, yedek geri kondu";$hata=1;continue;}
  $r[]="$rel tamam"; }
echo ($hata?'HATA VAR: ':'TAMAM ').implode('; ',$r)."\n"; exit($hata);
