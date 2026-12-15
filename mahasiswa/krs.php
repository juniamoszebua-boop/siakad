<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role(['mahasiswa']); $m=mhs_saya($u['id']); $ta=ta_aktif();
$max=(int)setting('maks_sks_default',24); $notif=null;
if ($_SERVER['REQUEST_METHOD']==='POST' && $m && $ta) {
    csrf_check(); $act=$_POST['act'] ?? '';
    try {
        db()->beginTransaction();
        db()->prepare('INSERT IGNORE INTO krs(mahasiswa_id,ta_id) VALUES(?,?)')->execute([$m['id'],$ta['id']]);
        $krs=row('SELECT * FROM krs WHERE mahasiswa_id=? AND ta_id=? FOR UPDATE',[$m['id'],$ta['id']]);
        if (!in_array($krs['status'],['draft','ditolak'],true)) throw new RuntimeException('KRS berstatus '.$krs['status'].' dan tidak dapat diubah.');
        if ($act==='tambah') {
            $k=row('SELECT kl.id,kl.kuota,mk.id mkid,mk.kode,mk.nama,mk.sks,mk.prodi_id FROM kelas kl JOIN mata_kuliah mk ON mk.id=kl.mk_id WHERE kl.id=? AND kl.ta_id=?',[(int)($_POST['kelas_id'] ?? 0),$ta['id']]);
            if (!$k) throw new RuntimeException('Kelas tidak tersedia pada tahun akademik aktif.');
            if ((int)$k['prodi_id']!==(int)$m['prodi_id']) throw new RuntimeException('Mata kuliah bukan dari program studi Anda.');
            if (row('SELECT 1 x FROM detail_krs d JOIN kelas kl ON kl.id=d.kelas_id WHERE d.krs_id=? AND kl.mk_id=?',[$krs['id'],$k['mkid']])) throw new RuntimeException('Mata kuliah ini sudah ada di KRS Anda.');
            if (mk_sudah_lulus((int)$m['id'],(int)$k['mkid'])) throw new RuntimeException('Anda sudah lulus mata kuliah ini.');
            if ((int)$krs['total_sks']+(int)$k['sks']>$max) throw new RuntimeException("Total SKS akan melebihi batas $max SKS.");
            $gagal=array_filter(prasyarat_status((int)$m['id'],(int)$k['mkid']),fn($p)=>!$p['ok']);
            if ($gagal) throw new RuntimeException('Prasyarat belum terpenuhi: '.implode(', ',array_map(fn($p)=>$p['kode'].' '.$p['nama'].' (min. '.$p['nilai_minimal'].')',$gagal)).'.');
            if ((int)row('SELECT COUNT(*) c FROM detail_krs WHERE kelas_id=?',[$k['id']])['c']>=(int)$k['kuota']) throw new RuntimeException('Kuota kelas penuh.');
            $b=krs_bentrok((int)$krs['id'],(int)$k['id']);
            if ($b) { $notif='Jadwal '.$k['kode'].' bentrok dengan '.implode(', ',array_map(fn($x)=>$x['kode'],$b)).'. Pilihan tidak disimpan.';
                throw new RuntimeException('Jadwal bentrok dengan: '.implode(', ',array_map(fn($x)=>$x['kode'].' '.$x['nama'],$b)).'.'); }
            db()->prepare('INSERT INTO detail_krs(krs_id,kelas_id) VALUES(?,?)')->execute([$krs['id'],$k['id']]); $msg='Mata kuliah ditambahkan.';
        } elseif ($act==='hapus') { db()->prepare('DELETE FROM detail_krs WHERE id=? AND krs_id=?')->execute([(int)($_POST['detail_id'] ?? 0),$krs['id']]); $msg='Mata kuliah dihapus dari KRS.';
        } elseif ($act==='ajukan') {
            if ((int)row('SELECT COUNT(*) c FROM detail_krs WHERE krs_id=?',[$krs['id']])['c']===0) throw new RuntimeException('KRS masih kosong.');
            db()->prepare('UPDATE krs SET status="diajukan" WHERE id=?')->execute([$krs['id']]); $msg='KRS diajukan ke Dosen PA.';
        } else throw new RuntimeException('Aksi tidak dikenal.');
        if ($act!=='ajukan') db()->prepare('UPDATE krs SET status="draft",total_sks=(SELECT COALESCE(SUM(mk.sks),0) FROM detail_krs d JOIN kelas kl ON kl.id=d.kelas_id JOIN mata_kuliah mk ON mk.id=kl.mk_id WHERE d.krs_id=krs.id) WHERE id=?')->execute([$krs['id']]);
        audit('krs',(int)$krs['id'],$act,null,['kelas_id'=>$_POST['kelas_id'] ?? $_POST['detail_id'] ?? null]);
        db()->commit(); flash('ok',$msg);
    } catch (RuntimeException $e) { if (db()->inTransaction()) db()->rollBack(); if ($notif) notify($u['id'],$notif); flash('err',$e->getMessage());
    } catch (PDOException $e) { if (db()->inTransaction()) db()->rollBack(); flash('err','Terjadi kesalahan database.'); }
    header('Location: krs.php'); exit;
}
page_start('KRS Online',$u);
if (!$m || !$ta) { echo '<div class="alert alert-warning">Data mahasiswa atau tahun akademik aktif belum tersedia.</div>'; page_end(); exit; }
$krs=row('SELECT * FROM krs WHERE mahasiswa_id=? AND ta_id=?',[$m['id'],$ta['id']]) ?: ['id'=>0,'status'=>'belum dibuat','total_sks'=>0];
$edit=in_array($krs['status'],['draft','ditolak','belum dibuat'],true);
$bt=['draft'=>'secondary','diajukan'=>'warning','disetujui'=>'success','ditolak'=>'danger','belum dibuat'=>'light text-dark'][$krs['status']];
$conf=row('SELECT terkonfirmasi FROM pengaturan WHERE kunci="maks_sks_default"');
echo '<div class="alert alert-light border">Periode: <b>'.e($ta['tahun'].' '.$ta['semester']).'</b> &nbsp; Status: <span class="badge bg-'.$bt.'">'.e($krs['status']).'</span> &nbsp; Total SKS: <b>'.(int)$krs['total_sks'].' / '.$max.'</b>'
    .(empty($conf['terkonfirmasi'])?' <span class="badge bg-info text-dark">Batas SKS: CONTOH, belum dikonfirmasi</span>':'').'</div>';
if ($krs['id']) foreach (rows('SELECT p.*,d.nama dosen FROM persetujuan_krs p JOIN dosen d ON d.id=p.dosen_pa_id WHERE krs_id=? ORDER BY p.id DESC',[$krs['id']]) as $p)
    echo '<div class="alert alert-'.($p['keputusan']==='disetujui'?'success':'danger').'">Dosen PA '.e($p['dosen']).' <b>'.e($p['keputusan']).'</b> ('.e($p['waktu']).')'.($p['komentar']?': '.e($p['komentar']):'').'</div>';
echo '<h5>KRS Saya</h5><div class="card mb-4"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Kelas</th><th>Jadwal</th>'.($edit?'<th></th>':'').'</tr></thead><tbody>';
$mine=$krs['id'] ? rows('SELECT d.id did,kl.id kid,kl.nama_kelas,mk.kode,mk.nama,mk.sks FROM detail_krs d JOIN kelas kl ON kl.id=d.kelas_id JOIN mata_kuliah mk ON mk.id=kl.mk_id WHERE d.krs_id=?',[$krs['id']]) : [];
if (!$mine) echo '<tr><td colspan="6" class="text-muted">Belum ada mata kuliah dipilih.</td></tr>';
foreach ($mine as $x) echo '<tr><td>'.e($x['kode']).'</td><td>'.e($x['nama']).'</td><td>'.(int)$x['sks'].'</td><td>'.e($x['nama_kelas']).'</td><td>'.e(jadwal_ringkas((int)$x['kid'])).'</td>'
    .($edit?'<td><form method="post">'.csrf_field().'<input type="hidden" name="act" value="hapus"><input type="hidden" name="detail_id" value="'.$x['did'].'"><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td>':'').'</tr>';
echo '</tbody></table></div>';
if ($edit && $mine) echo '<div class="card-body"><form method="post" onsubmit="return confirm(\'Ajukan KRS ke Dosen PA?\')">'.csrf_field().'<input type="hidden" name="act" value="ajukan"><button class="btn btn-success">Ajukan KRS</button></form></div>';
echo '</div><h5>Kelas Tersedia</h5><div class="card"><div class="table-responsive"><table class="table table-striped mb-0"><thead><tr><th>Mata Kuliah</th><th>SKS</th><th>Kelas</th><th>Jadwal</th><th>Prasyarat</th>'.($edit?'<th></th>':'').'</tr></thead><tbody>';
$pilih=array_column($mine,'kid');
foreach (rows('SELECT kl.id,kl.nama_kelas,mk.id mkid,mk.kode,mk.nama,mk.sks FROM kelas kl JOIN mata_kuliah mk ON mk.id=kl.mk_id WHERE kl.ta_id=? AND mk.prodi_id=? ORDER BY mk.semester_ke,mk.kode',[$ta['id'],$m['prodi_id']]) as $k) {
    $ps=prasyarat_status((int)$m['id'],(int)$k['mkid']); $lulus=mk_sudah_lulus((int)$m['id'],(int)$k['mkid']);
    $pt=$ps ? implode('<br>',array_map(fn($p)=>e($p['kode'].' '.$p['nama'].' (min. '.$p['nilai_minimal'].')').' '.($p['ok']?'<span class="badge bg-success">terpenuhi</span>':'<span class="badge bg-danger">belum</span>'),$ps)) : '<span class="text-muted">Tidak ada</span>';
    echo '<tr><td>'.e($k['kode'].' '.$k['nama']).($lulus?' <span class="badge bg-secondary">sudah lulus</span>':'').'</td><td>'.(int)$k['sks'].'</td><td>'.e($k['nama_kelas']).'</td><td>'.e(jadwal_ringkas((int)$k['id'])).'</td><td>'.$pt.'</td>';
    if ($edit) echo '<td>'.(in_array($k['id'],$pilih)?'<span class="badge bg-primary">dipilih</span>':'<form method="post">'.csrf_field().'<input type="hidden" name="act" value="tambah"><input type="hidden" name="kelas_id" value="'.$k['id'].'"><button class="btn btn-sm btn-primary">Pilih</button></form>').'</td>';
    echo '</tr>'; }
echo '</tbody></table></div></div>'; page_end();
