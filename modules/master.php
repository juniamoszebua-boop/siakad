<?php
if (!isset($ROLES, $EDIT)) exit;
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u = require_role($ROLES);
// [judul, tabel, [ [kolom, label, tipe, opsi, nullable] ]]
$ENT = [
 'users'=>['Akun Pengguna','users',[['username','Username','text'],['nama','Nama','text'],['role_id','Peran','select','SELECT id,nama FROM roles'],
    ['aktif','Status','enum',['1'=>'Aktif','0'=>'Nonaktif']],['password','Password','password']]],
 'mahasiswa'=>['Data Mahasiswa','mahasiswa',[['nim','NIM','text'],['nama','Nama','text'],['prodi_id','Program Studi','select','SELECT id,nama FROM program_studi'],
    ['angkatan','Angkatan','number'],['dosen_pa_id','Dosen PA','select','SELECT id,nama FROM dosen WHERE is_dosen_pa=1',true],
    ['user_id','Akun Login','select','SELECT id,username FROM users WHERE role_id=1',true],
    ['status','Status','enum',['aktif'=>'Aktif','cuti'=>'Cuti','lulus'=>'Lulus','nonaktif'=>'Nonaktif']]]],
 'dosen'=>['Data Dosen','dosen',[['nidn','NIDN','text'],['nama','Nama','text'],['email','Email','text','',true],['prodi_id','Program Studi','select','SELECT id,nama FROM program_studi',true],
    ['is_dosen_pa','Dosen PA','enum',['1'=>'Ya','0'=>'Tidak']],['user_id','Akun Login','select','SELECT id,username FROM users WHERE role_id IN (2,3,5)',true]]],
 'program_studi'=>['Program Studi','program_studi',[['kode','Kode','text'],['nama','Nama','text'],['jenjang','Jenjang','text']]],
 'mata_kuliah'=>['Mata Kuliah','mata_kuliah',[['kode','Kode','text'],['nama','Nama','text'],['sks','SKS','number'],['semester_ke','Semester','number'],
    ['prodi_id','Program Studi','select','SELECT id,nama FROM program_studi']]],
 'prasyarat'=>['Prasyarat MK','prasyarat_mata_kuliah',[['mk_id','Mata Kuliah','select',"SELECT id,CONCAT(kode,' - ',nama) FROM mata_kuliah"],
    ['mk_prasyarat_id','Prasyarat','select',"SELECT id,CONCAT(kode,' - ',nama) FROM mata_kuliah"],['nilai_minimal','Nilai Minimal','select','SELECT huruf,huruf FROM bobot_nilai']]],
 'kelas'=>['Data Kelas','kelas',[['mk_id','Mata Kuliah','select',"SELECT id,CONCAT(kode,' - ',nama) FROM mata_kuliah"],
    ['ta_id','Tahun Akademik','select',"SELECT id,CONCAT(tahun,' ',semester) FROM tahun_akademik"],['nama_kelas','Nama Kelas','text'],['kuota','Kuota','number']]],
 'ruangan'=>['Data Ruangan','ruangan',[['kode','Kode','text'],['nama','Nama','text'],['kapasitas','Kapasitas','number']]],
 'tahun_akademik'=>['Tahun Akademik & Semester','tahun_akademik',[['tahun','Tahun (mis. 2026/2027)','text'],['semester','Semester','enum',['Ganjil'=>'Ganjil','Genap'=>'Genap']],
    ['aktif','Aktif','enum',['1'=>'Aktif','0'=>'Tidak']]]],
];
$key = $_GET['e'] ?? 'mahasiswa';
if (!isset($ENT[$key]) || ($key==='users' && $u['role']!=='admin')) $key='mahasiswa';
[$judul,$tbl,$F] = $ENT[$key];
$self = BASE_URL.'/'.$u['role'].'/master.php';
$maps=[];
foreach ($F as $f) { if ($f[2]==='select') $maps[$f[0]]=db()->query($f[3])->fetchAll(PDO::FETCH_KEY_PAIR); elseif ($f[2]==='enum') $maps[$f[0]]=$f[3]; }

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$EDIT) { http_response_code(403); exit('Mode lihat saja.'); }
    csrf_check(); $id=(int)($_POST['id'] ?? 0); $act=$_POST['act'] ?? 'save';
    try {
        if ($act==='delete') {
            if ($key==='users' && $id===$u['id']) throw new RuntimeException('Anda tidak dapat menghapus akun yang sedang dipakai.');
            $old=row("SELECT * FROM `$tbl` WHERE id=?",[$id]);
            db()->prepare("DELETE FROM `$tbl` WHERE id=?")->execute([$id]);
            audit($tbl,$id,'hapus',aman($old),null); flash('ok','Data berhasil dihapus.');
        } else {
            $d=[]; $err=[];
            foreach ($F as $f) {
                [$n,$l,$t]=$f; $v=trim((string)($_POST[$n] ?? '')); $opt=!empty($f[4]);
                if ($t==='password') { if ($v==='') { if (!$id) $err[]="$l wajib diisi."; continue; }
                    if (strlen($v)<8) { $err[]="$l minimal 8 karakter."; continue; } $d['password_hash']=password_hash($v,PASSWORD_DEFAULT); continue; }
                if ($v==='') { if ($opt) { $d[$n]=null; continue; } $err[]="$l wajib diisi."; continue; }
                if ($t==='number' && !ctype_digit($v)) { $err[]="$l harus berupa angka bulat."; continue; }
                if (($t==='enum'||$t==='select') && !isset($maps[$n][$v])) { $err[]="$l tidak valid."; continue; }
                $d[$n]=$v;
            }
            if ($err) throw new RuntimeException(implode(' ',$err));
            db()->beginTransaction();
            if ($id) { $old=row("SELECT * FROM `$tbl` WHERE id=?",[$id]); $aksi='ubah';
                $set=implode(',',array_map(fn($c)=>"`$c`=?",array_keys($d)));
                db()->prepare("UPDATE `$tbl` SET $set WHERE id=?")->execute([...array_values($d),$id]);
            } else { $old=null; $aksi='tambah';
                $cols=implode(',',array_map(fn($c)=>"`$c`",array_keys($d))); $ph=implode(',',array_fill(0,count($d),'?'));
                db()->prepare("INSERT INTO `$tbl`($cols) VALUES($ph)")->execute(array_values($d)); $id=(int)db()->lastInsertId(); }
            if ($tbl==='tahun_akademik' && (int)($d['aktif'] ?? 0)===1) db()->prepare('UPDATE tahun_akademik SET aktif=0 WHERE id<>?')->execute([$id]);
            audit($tbl,$id,$aksi,aman($old),aman(row("SELECT * FROM `$tbl` WHERE id=?",[$id])));
            db()->commit(); flash('ok','Data berhasil disimpan.');
        }
    } catch (PDOException $e) {
        if (db()->inTransaction()) db()->rollBack();
        flash('err', $e->getCode()==='23000' ? 'Gagal: data duplikat atau masih dipakai oleh data lain.' : 'Terjadi kesalahan database.');
    } catch (RuntimeException $e) { if (db()->inTransaction()) db()->rollBack(); flash('err',$e->getMessage()); }
    header('Location: '.$self.'?e='.$key); exit;
}

$edit = ($EDIT && isset($_GET['edit'])) ? row("SELECT * FROM `$tbl` WHERE id=?",[(int)$_GET['edit']]) : null;
page_start($judul,$u);
echo '<ul class="nav nav-pills mb-3 flex-wrap">';
foreach ($ENT as $k=>$e2) { if ($k==='users' && $u['role']!=='admin') continue;
    echo '<li class="nav-item"><a class="nav-link'.($k===$key?' active':'').'" href="'.e($self.'?e='.$k).'">'.e($e2[0]).'</a></li>'; }
echo '</ul>';
if (!$EDIT) echo '<div class="alert alert-info">Mode lihat saja: Kaprodi tidak dapat mengubah data master.</div>';
if ($EDIT) {
    echo '<div class="card mb-3"><div class="card-body"><form method="post" class="row g-2">'.csrf_field().'<input type="hidden" name="id" value="'.(int)($edit['id'] ?? 0).'">';
    foreach ($F as $f) { [$n,$l,$t]=$f; $opt=!empty($f[4]); $val=$edit[$n] ?? '';
        $req=(!$opt && !($t==='password' && $edit)) ? ' required' : '';
        echo '<div class="col-md-4"><label class="form-label">'.e($l).'</label>';
        if ($t==='select'||$t==='enum') {
            echo '<select name="'.e($n).'" class="form-select"'.$req.'><option value="">-- pilih --</option>';
            foreach ($maps[$n] as $k=>$v) echo '<option value="'.e($k).'"'.((string)$val===(string)$k?' selected':'').'>'.e($v).'</option>';
            echo '</select>';
        } elseif ($t==='password') {
            echo '<input type="password" name="'.e($n).'" class="form-control" minlength="8" autocomplete="new-password"'.$req.'>'.($edit?'<div class="form-text">Kosongkan jika tidak diubah.</div>':'');
        } else echo '<input type="'.($t==='number'?'number':'text').'" name="'.e($n).'" class="form-control" value="'.e($val).'"'.$req.'>';
        echo '</div>'; }
    echo '<div class="col-12"><button class="btn btn-primary">'.($edit?'Simpan perubahan':'Tambah data').'</button> '
        .($edit?'<a class="btn btn-secondary" href="'.e($self.'?e='.$key).'">Batal</a>':'').'</div></form></div></div>';
}
$cols=array_values(array_filter($F,fn($f)=>$f[2]!=='password'));
echo '<div class="card"><div class="table-responsive"><table class="table table-striped table-hover mb-0"><thead><tr><th>ID</th>';
foreach ($cols as $f) echo '<th>'.e($f[1]).'</th>';
echo $EDIT ? '<th>Aksi</th>' : ''; echo '</tr></thead><tbody>';
foreach (rows("SELECT * FROM `$tbl` ORDER BY id DESC LIMIT 500") as $r) {
    echo '<tr><td>'.(int)$r['id'].'</td>';
    foreach ($cols as $f) { $v=$r[$f[0]]; if (isset($maps[$f[0]])) $v = $v===null ? '-' : ($maps[$f[0]][$v] ?? $v); echo '<td>'.e($v).'</td>'; }
    if ($EDIT) echo '<td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="'.e($self.'?e='.$key.'&edit='.$r['id']).'">Ubah</a> '
        .'<form method="post" class="d-inline" onsubmit="return confirm(\'Hapus data ini?\')">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$r['id'].'"><input type="hidden" name="act" value="delete"><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td>';
    echo '</tr>';
}
echo '</tbody></table></div></div>'; page_end();
