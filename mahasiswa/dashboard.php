<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role(['mahasiswa']); $m=mhs_saya($u['id']); $ta=ta_aktif();
if ($_SERVER['REQUEST_METHOD']==='POST') { csrf_check(); db()->prepare('UPDATE notifikasi SET dibaca=1 WHERE user_id=?')->execute([$u['id']]); header('Location: dashboard.php'); exit; }
page_start('Dashboard Mahasiswa',$u);
if (!$m) { echo '<div class="alert alert-warning">Akun Anda belum dihubungkan dengan data mahasiswa. Hubungi Admin Akademik.</div>'; page_end(); exit; }
$k=khs_data((int)$m['id']); $pa=row('SELECT nama FROM dosen WHERE id=?',[$m['dosen_pa_id'] ?? 0]);
$krs=$ta ? row('SELECT status,total_sks FROM krs WHERE mahasiswa_id=? AND ta_id=?',[$m['id'],$ta['id']]) : null;
echo '<div class="row g-3 mb-3">'; stat_card('NIM',$m['nim'],$m['nama']); stat_card('Dosen PA',$pa['nama'] ?? '-');
stat_card('IPK',$k['ipk']!==null?number_format($k['ipk'],2):'-'); stat_card('SKS Lulus',$k['sks_lulus']);
stat_card('Status KRS',$krs['status'] ?? 'belum diisi',$ta?($ta['tahun'].' '.$ta['semester']):''); echo '</div>';
$n=rows('SELECT * FROM notifikasi WHERE user_id=? ORDER BY id DESC LIMIT 10',[$u['id']]);
echo '<div class="card"><div class="card-body"><div class="d-flex justify-content-between"><h5>Notifikasi</h5>';
if ($n) echo '<form method="post">'.csrf_field().'<button class="btn btn-sm btn-outline-secondary">Tandai dibaca</button></form>';
echo '</div>'; if (!$n) echo '<p class="text-muted mb-0">Tidak ada notifikasi.</p>';
foreach ($n as $x) echo '<div class="border-bottom py-2'.($x['dibaca']?' text-muted':' fw-semibold').'">'.e($x['pesan']).' <small class="text-muted">'.e($x['waktu']).'</small></div>';
echo '</div></div>'; page_end();
