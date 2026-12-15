<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role(['mahasiswa']); $m=mhs_saya($u['id']); page_start('Nilai & KHS',$u);
if (!$m) { echo '<div class="alert alert-warning">Data mahasiswa tidak ditemukan.</div>'; page_end(); exit; }
$k=khs_data((int)$m['id']);
echo '<div class="alert alert-light border">IPK saat ini: <b>'.($k['ipk']!==null?number_format($k['ipk'],2):'-').'</b> &middot; SKS lulus: <b>'.(int)$k['sks_lulus'].'</b>. Hanya KRS berstatus disetujui yang dihitung.</div>';
if (!$k['ta']) echo '<p class="text-muted">Belum ada nilai.</p>';
foreach ($k['ta'] as $id=>$t) {
    echo '<div class="card mb-3"><div class="card-body"><div class="d-flex justify-content-between"><h5>'.e($t['info']['tahun'].' '.$t['info']['semester']).'</h5><a class="btn btn-sm btn-outline-primary" target="_blank" href="khs_cetak.php?ta='.(int)$id.'">Cetak / Simpan PDF</a></div>
    <table class="table table-sm"><thead><tr><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Angka</th><th>Huruf</th><th>Bobot</th></tr></thead><tbody>';
    foreach ($t['mk'] as $x) echo '<tr><td>'.e($x['kode']).'</td><td>'.e($x['nama']).'</td><td>'.(int)$x['sks'].'</td><td>'.e($x['nilai_angka']).'</td><td>'.e($x['nilai_huruf']).'</td><td>'.e($x['bobot']).'</td></tr>';
    echo '</tbody></table><b>IPS: '.number_format($t['ips'],2).' &nbsp; IPK kumulatif: '.number_format($t['ipk'],2).'</b></div></div>';
}
page_end();
