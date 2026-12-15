<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role(['kaprodi']); $ta=ta_aktif(); page_start('Dashboard Pemantauan Kaprodi',$u);
$c=fn($s,$p=[])=>row($s,$p)['c'];
$tanpa=$ta ? rows('SELECT kl.id,mk.kode,mk.nama,kl.nama_kelas,(SELECT COUNT(*) FROM jadwal j WHERE j.kelas_id=kl.id) jw,(SELECT COUNT(*) FROM detail_krs d WHERE d.kelas_id=kl.id) ps FROM kelas kl JOIN mata_kuliah mk ON mk.id=kl.mk_id WHERE kl.ta_id=? HAVING jw=0 OR ps=0',[$ta['id']]) : [];
echo '<div class="row g-3 mb-3">'; stat_card('Mahasiswa aktif',$c('SELECT COUNT(*) c FROM mahasiswa WHERE status="aktif"')); stat_card('Dosen',$c('SELECT COUNT(*) c FROM dosen'));
stat_card('KRS menunggu PA',$c('SELECT COUNT(*) c FROM krs WHERE status="diajukan"')); stat_card('Kelas tanpa aktivitas',count($tanpa),'belum ada jadwal / peserta'); echo '</div>';
echo '<div class="row g-3"><div class="col-lg-6"><div class="card"><div class="card-body"><h5>Kehadiran per Kelas</h5>';
$kh=rows('SELECT mk.kode,kl.nama_kelas,AVG(h.dosen_hadir)*100 dp,AVG(h.jumlah_mhs_hadir) am,(SELECT COUNT(*) FROM detail_krs dk WHERE dk.kelas_id=kl.id) ps FROM data_kehadiran h JOIN jadwal j ON j.id=h.jadwal_id JOIN kelas kl ON kl.id=j.kelas_id JOIN mata_kuliah mk ON mk.id=kl.mk_id GROUP BY kl.id,mk.kode,kl.nama_kelas');
if (!$kh) echo '<p class="text-muted">Data kehadiran belum tersedia.</p>';
foreach ($kh as $x) { $mp=$x['ps']>0?min(100,round($x['am']/$x['ps']*100)):0; $dp=round($x['dp']);
    echo '<div class="mb-2"><div class="small">'.e($x['kode'].' ('.$x['nama_kelas'].')').'</div><div class="small">Dosen hadir '.$dp.'%</div><div class="progress mb-1"><div class="progress-bar" style="width:'.$dp.'%"></div></div>
    <div class="small">Rata-rata mahasiswa hadir '.$mp.'%</div><div class="progress"><div class="progress-bar bg-success" style="width:'.$mp.'%"></div></div></div>'; }
echo '</div></div></div><div class="col-lg-6"><div class="card mb-3"><div class="card-body"><h5>Kelas Belum Memiliki Aktivitas</h5>';
if (!$tanpa) echo '<p class="text-muted mb-0">Semua kelas sudah memiliki jadwal dan peserta.</p>';
foreach ($tanpa as $x) echo '<div class="border-bottom py-1">'.e($x['kode'].' '.$x['nama'].' ('.$x['nama_kelas'].')').' <span class="badge bg-warning text-dark">'.($x['jw']==0?'belum dijadwalkan':'').($x['jw']==0&&$x['ps']==0?' / ':'').($x['ps']==0?'belum ada peserta KRS':'').'</span></div>';
echo '</div></div><div class="card"><div class="card-body"><h5>Perubahan Data Terbaru</h5>';
foreach (rows('SELECT a.*,u.username FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 6') as $a) echo '<div class="small border-bottom py-1">'.e($a['waktu'].' - '.($a['username'] ?? '-').' - '.$a['aksi'].' '.$a['tabel']).'</div>';
echo '<a href="audit.php">Lihat semua</a></div></div></div></div>'; page_end();
