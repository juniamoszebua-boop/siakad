<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role(['mahasiswa']); $m=mhs_saya($u['id']); $id=(int)($_GET['ta'] ?? 0);
$k=$m ? khs_data((int)$m['id']) : null; if (!$k || !isset($k['ta'][$id])) { http_response_code(404); exit('KHS tidak ditemukan.'); }
$t=$k['ta'][$id]; $prodi=row('SELECT nama FROM program_studi WHERE id=?',[$m['prodi_id']]);
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>KHS <?= e($m['nim']) ?></title>
<style>body{font-family:Arial,sans-serif;margin:30px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #444;padding:6px}.noprint{margin-bottom:15px}@media print{.noprint{display:none}}</style></head><body>
<div class="noprint"><button onclick="window.print()">Cetak / Simpan sebagai PDF</button></div>
<h2>KARTU HASIL STUDI (KHS)</h2><p><b>Dokumen demonstrasi - bukan dokumen akademik resmi.</b></p>
<p>Nama: <?= e($m['nama']) ?><br>NIM: <?= e($m['nim']) ?><br>Program Studi: <?= e($prodi['nama'] ?? '-') ?><br>Periode: <?= e($t['info']['tahun'].' '.$t['info']['semester']) ?></p>
<table><tr><th>No</th><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Nilai</th><th>Bobot</th></tr>
<?php foreach ($t['mk'] as $i=>$x): ?><tr><td><?= $i+1 ?></td><td><?= e($x['kode']) ?></td><td><?= e($x['nama']) ?></td><td><?= (int)$x['sks'] ?></td><td><?= e($x['nilai_huruf']) ?></td><td><?= e($x['bobot']) ?></td></tr><?php endforeach; ?></table>
<p><b>IPS: <?= number_format($t['ips'],2) ?> &nbsp; IPK: <?= number_format($t['ipk'],2) ?></b></p><p>Dicetak: <?= date('d-m-Y H:i') ?></p></body></html>
