<?php
// Jalankan: php tests/unit_test.php  (menguji fungsi murni tanpa database)
require __DIR__.'/../includes/pure.php';
$f=0; function t($n,$c){ global $f; echo ($c?'LULUS ':'GAGAL ').$n."\n"; if(!$c)$f++; }
t('IPS 2 MK (A 3sks, B 3sks) = 3.50', hitung_ip([['sks'=>3,'bobot'=>4],['sks'=>3,'bobot'=>3]])===3.5);
t('IPS tanpa data = null', hitung_ip([])===null);
t('IPS berbobot SKS berbeda', hitung_ip([['sks'=>2,'bobot'=>4],['sks'=>4,'bobot'=>1]])===2.0);
$b=[['huruf'=>'A','batas_bawah'=>85],['huruf'=>'B','batas_bawah'=>70],['huruf'=>'E','batas_bawah'=>0]];
t('85 => A', huruf_dari_angka(85,$b)==='A'); t('84.99 => B', huruf_dari_angka(84.99,$b)==='B'); t('0 => E', huruf_dari_angka(0,$b)==='E');
t('Overlap 08:00-10:30 vs 09:00-11:00', waktu_overlap('08:00','10:30','09:00','11:00'));
t('Tidak overlap bila bersambung', !waktu_overlap('08:00','10:00','10:00','12:00'));
t('Overlap format HH:MM:SS', waktu_overlap('08:00:00','10:30:00','10:00:00','12:00:00'));
exit($f?1:0);
