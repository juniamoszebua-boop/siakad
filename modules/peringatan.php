<?php
if (!isset($ROLES)) exit;
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role($ROLES); $ta=ta_aktif();
$sql='SELECT * FROM mahasiswa WHERE status="aktif"'; $p=[];
if ($u['role']==='dosen_pa') { $sql.=' AND dosen_pa_id=?'; $p[]=(int)(dosen_saya($u['id'])['id'] ?? 0); }
$amb=(float)setting('ips_ambang_peringatan',2); $turun=(float)setting('penurunan_ips_peringatan',0.5); $tol=(int)setting('toleransi_tertinggal_sks',2);
$out=[]; $c=['turun'=>0,'rendah'=>0,'tertinggal'=>0];
foreach (rows($sql.' ORDER BY nim',$p) as $m) {
    $k=khs_data((int)$m['id']); $ips=array_values(array_filter(array_column($k['ta'],'ips'),fn($x)=>$x!==null));
    $n=count($ips); $last=$n?$ips[$n-1]:null; $prev=$n>1?$ips[$n-2]:null; $fl=[];
    if ($prev!==null && ($prev-$last)>=$turun) { $fl[]='Penurunan IPS'; $c['turun']++; }
    if ($last!==null && $last<$amb) { $fl[]='IPS di bawah ambang'; $c['rendah']++; }
    $gap = $ta ? sks_target($m,$ta)-$k['sks_lulus'] : 0;
    if ($gap>$tol) { $fl[]="Tertinggal $gap SKS"; $c['tertinggal']++; }
    $out[]=['m'=>$m,'ips'=>$ips,'ipk'=>$k['ipk'],'lulus'=>$k['sks_lulus'],'fl'=>$fl];
}
page_start('Dashboard Peringatan Dini',$u); echo '<div class="row g-3 mb-3">';
stat_card('Mahasiswa dipantau',count($out)); stat_card('Penurunan IPS',$c['turun'],'>= '.$turun.' poin'); stat_card('IPS di bawah ambang',$c['rendah'],'< '.number_format($amb,2)); stat_card('Tertinggal SKS',$c['tertinggal'],'toleransi '.$tol.' SKS');
echo '</div><div class="alert alert-warning small">Ambang peringatan bersifat <b>[CONTOH]</b> dan dapat diubah pada tabel <code>pengaturan</code>; belum dikonfirmasi kebijakan resmi. Target SKS dihitung dari kurikulum demonstrasi (semua MK semester sebelum semester berjalan).</div>';
echo '<div class="card"><div class="table-responsive"><table class="table table-striped mb-0"><thead><tr><th>NIM</th><th>Nama</th><th>Tren IPS</th><th>IPK</th><th>SKS Lulus</th><th>Status</th></tr></thead><tbody>';
foreach ($out as $o) echo '<tr><td>'.e($o['m']['nim']).'</td><td>'.e($o['m']['nama']).'</td><td>'.e($o['ips']?implode(' → ',array_map(fn($x)=>number_format($x,2),$o['ips'])):'-').'</td><td>'.e($o['ipk']!==null?number_format($o['ipk'],2):'-').'</td><td>'.(int)$o['lulus'].'</td><td>'
    .($o['fl']?implode(' ',array_map(fn($x)=>'<span class="badge bg-danger">'.e($x).'</span>',$o['fl'])):'<span class="badge bg-success">Normal</span>').'</td></tr>';
echo '</tbody></table></div></div>'; page_end();
