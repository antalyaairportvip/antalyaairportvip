<?php
// Kopru yonetim.php DISINDA calisirken (kopru.php, isler-zamanli.php) gereken dosyalar. aav-ortak.php'den SONRA yuklenir; tek basina acilinca bos sayfa verir.
if (!function_exists('av_kok')) { http_response_code(404); exit; }
foreach (array('aav-takas-uyum.php', 'aav-cari.php', 'aav-takas.php', 'aav-kopru.php') as $f) if (is_file(__DIR__ . '/' . $f)) require_once __DIR__ . '/' . $f;
// Muhasebenin uc kucuk islevi yonetim.php'nin icinde; orada yuklu degilken ayni kural (yonetim.php mh_odemeDurum degisirse burasi da degisir)
if (!function_exists('mh_pb')) { function mh_pb($p) { return isset(AV_PB[$p]) ? $p : AV_PB_VARSAYILAN; } }
if (!function_exists('mh_sayi')) { function mh_sayi($s) { $s = str_replace(array(' ', "\xC2\xA0"), '', (string)$s); if (strpos($s, ',') !== false) $s = str_replace(',', '.', str_replace('.', '', $s)); return is_numeric($s) && (float)$s > 0 ? round((float)$s, 2) : 0.0; } }
if (!function_exists('mh_odemeDurum')) { function mh_odemeDurum($r) {
  $o = (string)($r['odeme'] ?? 'arac'); $of = acr_ofis($r);
  if ($o !== 'arac' && $o !== '') return $o === 'ilk' ? 'ilk' : ($of !== '' ? $of : (acr_veren($r) !== '' ? 'acenta' : 'once'));
  if (($r['odeme_durum'] ?? '') === 'noshow') return 'noshow'; if ($of !== '') return $of;
  $s = $r['surucu_odeme'] ?? ''; return ($s === 'alindi' || $s === 'yok') ? $s : '';
} }
