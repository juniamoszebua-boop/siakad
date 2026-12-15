<?php
if (!isset($ROLES, $EDIT)) exit;
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u = require_role($ROLES); $self = BASE_URL.'/'.$u['role'].'/jadwal.php';
$taAkt = ta_aktif(); $taId = (int)($_GET['ta'] ?? ($taAkt['id'] ?? 0));
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$EDIT) { http_response_code(403); exit('Mode lihat saja.'); }
    csrf_check(); $id=(int)($_POST['id'] ?? 0);
    try {
        if (($_POST['act'] ?? '')==='delete') {
            $old=row('SELECT * FROM jadwal WHERE id=?',[$id]); db()->prepare('DELETE FROM jadwal WHERE id=?')->execute([$id]);
            audit('jadwal',$id,'hapus',$old,null); flash('ok','Jadwal dihapus.');
        } else {
            $d=['kelas_id'=>(int)$_POST['kelas_id'],'dosen_id'=>(int)$_POST['dosen_id'],'ruangan_id'=>(int)$_POST['ruangan_id'],'hari'=>(int)$_POST['hari'],
                'jam_mulai'=>trim($_POST['jam_mulai'] ?? ''),'jam_selesai'=>trim($_POST['jam_selesai'] ?? '')];
            if (!$d['kelas_id']||!$d['dosen_id']||!$d['ruangan_id']) throw new RuntimeException('Kelas, dosen, dan ruangan wajib dipilih.');
            if ($d['hari']<1||$d['hari']>6) throw new RuntimeException('Hari tidak valid.');
            if (!preg_match('/^\d{2}:\d{2}$/',$d['jam_mulai'])||!preg_match('/^\d{2}:\d{2}$/',$d['jam_selesai'])) throw new RuntimeException('Format jam tidak valid.');
            if ($d['jam_mulai']>=$d['jam_selesai']) throw new RuntimeException('Jam selesai harus setelah jam mulai.');
            $mhs=[]; $msg=jadwal_konflik($d['kelas_id'],$d['dosen_id'],$d['ruangan_id'],$d['hari'],$d['jam_mulai'],$d['jam_selesai'],$id,$mhs);
            if ($msg) {
                $mk=row('SELECT mk.kode FROM kelas kl JOIN mata_kuliah mk ON mk.id=kl.mk_id WHERE kl.id=?',[$d['kelas_id']])['kode'] ?? '';
                foreach ($mhs as $x) if ($x['user_id']) notify((int)$x['user_id'],"Perubahan jadwal $mk (".hari_nama($d['hari']).' '.$d['jam_mulai'].") bentrok dengan {$x['mk']} dan tidak diterapkan.");
                throw new RuntimeException('Jadwal TIDAK disimpan karena konflik: '.implode(' ',$msg));
            }
            db()->beginTransaction();
            if ($id) { $old=row('SELECT * FROM jadwal WHERE id=?',[$id]);
                db()->prepare('UPDATE jadwal SET kelas_id=?,dosen_id=?,ruangan_id=?,hari=?,jam_mulai=?,jam_selesai=? WHERE id=?')->execute([...array_values($d),$id]); $aksi='ubah';
            } else { $old=null; db()->prepare('INSERT INTO jadwal(kelas_id,dosen_id,ruangan_id,hari,jam_mulai,jam_selesai) VALUES(?,?,?,?,?,?)')->execute(array_values($d)); $id=(int)db()->lastInsertId(); $aksi='tambah'; }
            audit('jadwal',$id,$aksi,$old,row('SELECT * FROM jadwal WHERE id=?',[$id])); db()->commit(); flash('ok','Jadwal berhasil disimpan.');
        }
    } catch (RuntimeException $e) { if (db()->inTransaction()) db()->rollBack(); flash('err',$e->getMessage()); }
    catch (PDOException $e) { if (db()->inTransaction()) db()->rollBack(); flash('err','Terjadi kesalahan database.'); }
    header('Location: '.$self.'?ta='.$taId); exit;
}
$edit = ($EDIT && isset($_GET['edit'])) ? row('SELECT * FROM jadwal WHERE id=?',[(int)$_GET['edit']]) : null;
page_start('Jadwal Kuliah',$u);
echo '<form class="row g-2 mb-3" method="get"><div class="col-auto"><select name="ta" class="form-select" onchange="this.form.submit()">';
foreach (rows("SELECT id,CONCAT(tahun,' ',semester) n FROM tahun_akademik ORDER BY tahun DESC,semester DESC") as $t) echo '<option value="'.$t['id'].'"'.($t['id']==$taId?' selected':'').'>'.e($t['n']).'</option>';
echo '</select></div></form>';
if ($EDIT) {
    $opts=function($sql,$sel){ $o='<option value="">-- pilih --</option>'; foreach (db()->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR) as $k=>$v) $o.='<option value="'.e($k).'"'.((string)$sel===(string)$k?' selected':'').'>'.e($v).'</option>'; return $o; };
    echo '<div class="card mb-3"><div class="card-body"><form method="post" class="row g-2">'.csrf_field().'<input type="hidden" name="id" value="'.(int)($edit['id'] ?? 0).'">';
    echo '<div class="col-md-4"><label class="form-label">Kelas</label><select name="kelas_id" class="form-select" required>'.$opts("SELECT kl.id,CONCAT(mk.kode,' ',mk.nama,' - ',kl.nama_kelas,' (',ta.tahun,' ',ta.semester,')') FROM kelas kl JOIN mata_kuliah mk ON mk.id=kl.mk_id JOIN tahun_akademik ta ON ta.id=kl.ta_id ORDER BY ta.tahun DESC,mk.kode",$edit['kelas_id'] ?? $_GET['kelas'] ?? '').'</select></div>';
    echo '<div class="col-md-4"><label class="form-label">Dosen Pengampu</label><select name="dosen_id" class="form-select" required>'.$opts('SELECT id,nama FROM dosen ORDER BY nama',$edit['dosen_id'] ?? '').'</select></div>';
    echo '<div class="col-md-4"><label class="form-label">Ruangan</label><select name="ruangan_id" class="form-select" required>'.$opts('SELECT id,CONCAT(kode," - ",nama) FROM ruangan',$edit['ruangan_id'] ?? '').'</select></div>';
    echo '<div class="col-md-3"><label class="form-label">Hari</label><select name="hari" class="form-select" required>';
    for ($h=1;$h<=6;$h++) echo '<option value="'.$h.'"'.((int)($edit['hari'] ?? 1)===$h?' selected':'').'>'.hari_nama($h).'</option>';
    echo '</select></div><div class="col-md-3"><label class="form-label">Jam Mulai</label><input type="time" name="jam_mulai" class="form-control" required value="'.e(substr($edit['jam_mulai'] ?? '',0,5)).'"></div>';
    echo '<div class="col-md-3"><label class="form-label">Jam Selesai</label><input type="time" name="jam_selesai" class="form-control" required value="'.e(substr($edit['jam_selesai'] ?? '',0,5)).'"></div>';
    echo '<div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary me-2">'.($edit?'Simpan':'Tambah jadwal').'</button>'.($edit?'<a class="btn btn-secondary" href="'.e($self.'?ta='.$taId).'">Batal</a>':'').'</div></form></div></div>';
} else echo '<div class="alert alert-info">Mode lihat saja (Kaprodi).</div>';
echo '<div class="card"><div class="table-responsive"><table class="table table-striped mb-0"><thead><tr><th>Mata Kuliah</th><th>Kelas</th><th>Dosen</th><th>Ruangan</th><th>Hari</th><th>Jam</th>'.($EDIT?'<th>Aksi</th>':'').'</tr></thead><tbody>';
foreach (rows('SELECT j.*,mk.kode,mk.nama mk,kl.nama_kelas,d.nama dosen,r.kode rk FROM jadwal j JOIN kelas kl ON kl.id=j.kelas_id JOIN mata_kuliah mk ON mk.id=kl.mk_id JOIN dosen d ON d.id=j.dosen_id JOIN ruangan r ON r.id=j.ruangan_id WHERE kl.ta_id=? ORDER BY j.hari,j.jam_mulai',[$taId]) as $j) {
    echo '<tr><td>'.e($j['kode'].' '.$j['mk']).'</td><td>'.e($j['nama_kelas']).'</td><td>'.e($j['dosen']).'</td><td>'.e($j['rk']).'</td><td>'.hari_nama((int)$j['hari']).'</td><td>'.substr($j['jam_mulai'],0,5).'-'.substr($j['jam_selesai'],0,5).'</td>';
    if ($EDIT) echo '<td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="'.e($self.'?ta='.$taId.'&edit='.$j['id']).'">Ubah</a> <form method="post" class="d-inline" onsubmit="return confirm(\'Hapus jadwal ini?\')">'.csrf_field().'<input type="hidden" name="id" value="'.$j['id'].'"><input type="hidden" name="act" value="delete"><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td>';
    echo '</tr>'; }
echo '</tbody></table></div></div>'; page_end();
