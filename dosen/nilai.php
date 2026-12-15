<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role(['dosen','dosen_pa']); $d=dosen_saya($u['id']); $did=(int)($d['id'] ?? 0);
$kelas=rows("SELECT DISTINCT kl.id,mk.kode,mk.nama,kl.nama_kelas,CONCAT(ta.tahun,' ',ta.semester) ta FROM jadwal j JOIN kelas kl ON kl.id=j.kelas_id JOIN mata_kuliah mk ON mk.id=kl.mk_id JOIN tahun_akademik ta ON ta.id=kl.ta_id WHERE j.dosen_id=? ORDER BY ta.tahun DESC,mk.kode",[$did]);
$kid=(int)($_GET['kelas'] ?? $_POST['kelas'] ?? 0); $ok=in_array($kid,array_column($kelas,'id'));
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    if (!$ok) { http_response_code(403); exit('Anda bukan pengampu kelas ini.'); }
    $bobot=rows('SELECT huruf,batas_bawah FROM bobot_nilai ORDER BY batas_bawah DESC'); $n=0;
    try {
        db()->beginTransaction();
        foreach ((array)($_POST['nilai'] ?? []) as $detail=>$angka) {
            $angka=trim((string)$angka); if ($angka==='') continue;
            if (!is_numeric($angka) || $angka<0 || $angka>100) throw new RuntimeException('Nilai harus berupa angka 0-100.');
            $r=row('SELECT d.id,n.id nid,n.nilai_angka,n.nilai_huruf FROM detail_krs d JOIN krs k ON k.id=d.krs_id AND k.status="disetujui" LEFT JOIN nilai n ON n.detail_krs_id=d.id WHERE d.id=? AND d.kelas_id=?',[(int)$detail,$kid]);
            if (!$r) throw new RuntimeException('Peserta tidak valid untuk kelas ini.');
            $huruf=huruf_dari_angka((float)$angka,$bobot);
            if ($r['nid']) { if ((float)$r['nilai_angka']===(float)$angka) continue;
                db()->prepare('UPDATE nilai SET nilai_angka=?,nilai_huruf=?,diinput_oleh=? WHERE id=?')->execute([$angka,$huruf,$u['id'],$r['nid']]);
                audit('nilai',(int)$r['nid'],'ubah',['detail_krs_id'=>$detail,'angka'=>$r['nilai_angka'],'huruf'=>$r['nilai_huruf']],['detail_krs_id'=>$detail,'angka'=>$angka,'huruf'=>$huruf]);
            } else { db()->prepare('INSERT INTO nilai(detail_krs_id,nilai_angka,nilai_huruf,diinput_oleh) VALUES(?,?,?,?)')->execute([$detail,$angka,$huruf,$u['id']]);
                audit('nilai',(int)db()->lastInsertId(),'tambah',null,['detail_krs_id'=>$detail,'angka'=>$angka,'huruf'=>$huruf]); }
            $n++;
        }
        db()->commit(); flash('ok',"$n nilai disimpan.");
    } catch (RuntimeException $e) { db()->rollBack(); flash('err',$e->getMessage()); }
    header('Location: nilai.php?kelas='.$kid); exit;
}
page_start('Input Nilai',$u);
echo '<form class="mb-3" method="get"><select name="kelas" class="form-select" onchange="this.form.submit()"><option value="">-- pilih kelas yang Anda ampu --</option>';
foreach ($kelas as $k) echo '<option value="'.$k['id'].'"'.($k['id']==$kid?' selected':'').'>'.e($k['ta'].' | '.$k['kode'].' '.$k['nama'].' ('.$k['nama_kelas'].')').'</option>';
echo '</select></form>';
if ($ok) {
    $ps=rows('SELECT d.id did,m.nim,m.nama,n.nilai_angka,n.nilai_huruf FROM detail_krs d JOIN krs k ON k.id=d.krs_id AND k.status="disetujui" JOIN mahasiswa m ON m.id=k.mahasiswa_id LEFT JOIN nilai n ON n.detail_krs_id=d.id WHERE d.kelas_id=? ORDER BY m.nim',[$kid]);
    if (!$ps) echo '<div class="alert alert-info">Belum ada peserta dengan KRS disetujui.</div>';
    else { echo '<form method="post" class="card"><div class="card-body">'.csrf_field().'<input type="hidden" name="kelas" value="'.$kid.'"><table class="table"><thead><tr><th>NIM</th><th>Nama</th><th>Nilai Angka (0-100)</th><th>Huruf</th></tr></thead><tbody>';
        foreach ($ps as $p) echo '<tr><td>'.e($p['nim']).'</td><td>'.e($p['nama']).'</td><td><input type="number" step="0.01" min="0" max="100" name="nilai['.$p['did'].']" class="form-control" style="max-width:140px" value="'.e($p['nilai_angka']).'"></td><td>'.e($p['nilai_huruf'] ?? '-').'</td></tr>';
        echo '</tbody></table><button class="btn btn-primary">Simpan nilai</button></div></form>'; }
}
page_end();
