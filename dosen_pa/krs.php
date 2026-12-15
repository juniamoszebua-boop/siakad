<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role(['dosen_pa']); $d=dosen_saya($u['id']); $did=(int)($d['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $kid=(int)($_POST['krs_id'] ?? 0); $kep=$_POST['keputusan'] ?? ''; $kom=trim($_POST['komentar'] ?? '');
    try {
        if (!in_array($kep,['disetujui','ditolak'],true)) throw new RuntimeException('Keputusan tidak valid.');
        if ($kep==='ditolak' && $kom==='') throw new RuntimeException('Komentar wajib diisi saat menolak KRS.');
        db()->beginTransaction();
        $k=row('SELECT k.*,m.user_id uid FROM krs k JOIN mahasiswa m ON m.id=k.mahasiswa_id WHERE k.id=? AND m.dosen_pa_id=? AND k.status="diajukan" FOR UPDATE',[$kid,$did]);
        if (!$k) throw new RuntimeException('KRS tidak ditemukan, bukan mahasiswa bimbingan Anda, atau sudah diproses.');
        db()->prepare('INSERT INTO persetujuan_krs(krs_id,dosen_pa_id,keputusan,komentar) VALUES(?,?,?,?)')->execute([$kid,$did,$kep,$kom!==''?$kom:null]);
        db()->prepare('UPDATE krs SET status=? WHERE id=?')->execute([$kep,$kid]);
        audit('krs',$kid,'persetujuan',['status'=>'diajukan'],['status'=>$kep,'komentar'=>$kom]);
        if ($k['uid']) notify((int)$k['uid'],'KRS Anda '.$kep.' oleh Dosen PA.'.($kom?' Komentar: '.$kom:''));
        db()->commit(); flash('ok','Keputusan disimpan.');
    } catch (RuntimeException $e) { if (db()->inTransaction()) db()->rollBack(); flash('err',$e->getMessage()); }
    header('Location: krs.php'); exit;
}
page_start('Persetujuan KRS',$u);
$sel="SELECT k.*,m.nim,m.nama,CONCAT(ta.tahun,' ',ta.semester) ta,(SELECT GROUP_CONCAT(CONCAT(mk.kode,' ',mk.nama,' (',mk.sks,' SKS)') SEPARATOR '; ') FROM detail_krs dk JOIN kelas kl ON kl.id=dk.kelas_id JOIN mata_kuliah mk ON mk.id=kl.mk_id WHERE dk.krs_id=k.id) mks FROM krs k JOIN mahasiswa m ON m.id=k.mahasiswa_id JOIN tahun_akademik ta ON ta.id=k.ta_id WHERE m.dosen_pa_id=? AND k.status=? ORDER BY k.id DESC";
$aj=rows($sel,[$did,'diajukan']); if (!$aj) echo '<div class="alert alert-info">Tidak ada KRS yang menunggu persetujuan.</div>';
foreach ($aj as $k) echo '<div class="card mb-3"><div class="card-body"><h5>'.e($k['nim'].' - '.$k['nama']).' <small class="text-muted">'.e($k['ta']).'</small></h5><p>'.e($k['mks']).'<br><b>Total: '.(int)$k['total_sks'].' SKS</b></p>
<form method="post" class="row g-2">'.csrf_field().'<input type="hidden" name="krs_id" value="'.$k['id'].'"><div class="col-md-6"><input name="komentar" class="form-control" placeholder="Komentar (wajib jika menolak)"></div>
<div class="col-md-6"><button name="keputusan" value="disetujui" class="btn btn-success">Setujui</button> <button name="keputusan" value="ditolak" class="btn btn-danger">Tolak</button></div></form></div></div>';
echo '<h5 class="mt-4">Riwayat Keputusan</h5><div class="card"><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Mahasiswa</th><th>Periode</th><th>Status</th><th>Komentar</th></tr></thead><tbody>';
foreach (rows("SELECT k.status,m.nim,m.nama,CONCAT(ta.tahun,' ',ta.semester) ta,(SELECT komentar FROM persetujuan_krs p WHERE p.krs_id=k.id ORDER BY p.id DESC LIMIT 1) kom FROM krs k JOIN mahasiswa m ON m.id=k.mahasiswa_id JOIN tahun_akademik ta ON ta.id=k.ta_id WHERE m.dosen_pa_id=? AND k.status IN ('disetujui','ditolak') ORDER BY k.id DESC",[$did]) as $r)
    echo '<tr><td>'.e($r['nim'].' '.$r['nama']).'</td><td>'.e($r['ta']).'</td><td>'.e($r['status']).'</td><td>'.e($r['kom']).'</td></tr>';
echo '</tbody></table></div></div>'; page_end();
