<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role(['admin']); $lap=null;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $jenis=$_POST['jenis'] ?? ''; $fl=$_FILES['berkas'] ?? null;
    $req=['mahasiswa'=>['nim','nama','prodi_kode','angkatan'],'mata_kuliah'=>['kode','nama','sks','semester_ke','prodi_kode']];
    if (!isset($req[$jenis])) flash('err','Jenis data tidak valid.');
    elseif (!$fl || $fl['error']!==UPLOAD_ERR_OK || strtolower(pathinfo($fl['name'],PATHINFO_EXTENSION))!=='csv' || $fl['size']>1048576) flash('err','Unggah berkas .csv maksimal 1 MB.');
    else {
        $h=fopen($fl['tmp_name'],'r'); $first=fgets($h); rewind($h);
        $del=substr_count($first,';')>substr_count($first,',') ? ';' : ',';
        $head=fgetcsv($h,0,$del); $head=array_map(fn($x)=>strtolower(trim(preg_replace('/^\xEF\xBB\xBF/','',(string)$x))),$head ?: []);
        if ($head!==$req[$jenis]) flash('err','Header CSV harus persis: '.implode(',',$req[$jenis]));
        else {
            $prodi=db()->query('SELECT kode,id FROM program_studi')->fetchAll(PDO::FETCH_KEY_PAIR);
            $tbl=$jenis; $uniq=$jenis==='mahasiswa'?'nim':'kode'; $ada=array_flip(db()->query("SELECT $uniq FROM $tbl")->fetchAll(PDO::FETCH_COLUMN));
            $lap=['ok'=>[],'gagal'=>[]]; $no=1;
            db()->beginTransaction();
            try {
                while (($r=fgetcsv($h,0,$del))!==false) { $no++; if (count($r)===1 && trim((string)$r[0])==='') continue;
                    $r=array_map('trim',$r); $err=null;
                    if (count($r)!==count($head)) $err='Jumlah kolom tidak sesuai.';
                    else { $d=array_combine($head,$r);
                        foreach ($d as $k=>$v) if ($v==='') $err="Kolom $k kosong.";
                        if (!$err && !isset($prodi[$d['prodi_kode']])) $err='Kode prodi tidak ditemukan.';
                        if (!$err && isset($ada[$d[$uniq]])) $err='Data duplikat ('.$d[$uniq].').';
                        if (!$err && $jenis==='mahasiswa' && !(ctype_digit($d['angkatan']) && $d['angkatan']>=2000 && $d['angkatan']<=2100)) $err='Angkatan tidak valid.';
                        if (!$err && $jenis==='mata_kuliah' && !(ctype_digit($d['sks']) && $d['sks']>=1 && $d['sks']<=6 && ctype_digit($d['semester_ke']) && $d['semester_ke']>=1 && $d['semester_ke']<=14)) $err='SKS (1-6) atau semester (1-14) tidak valid.';
                    }
                    if ($err) { $lap['gagal'][]=[$no,$err]; continue; }
                    if ($jenis==='mahasiswa') db()->prepare('INSERT INTO mahasiswa(nim,nama,prodi_id,angkatan) VALUES(?,?,?,?)')->execute([$d['nim'],$d['nama'],$prodi[$d['prodi_kode']],$d['angkatan']]);
                    else db()->prepare('INSERT INTO mata_kuliah(kode,nama,sks,semester_ke,prodi_id) VALUES(?,?,?,?,?)')->execute([$d['kode'],$d['nama'],$d['sks'],$d['semester_ke'],$prodi[$d['prodi_kode']]]);
                    $ada[$d[$uniq]]=1; $lap['ok'][]=[$no,$d[$uniq]];
                }
                audit($tbl,null,'import',null,['berhasil'=>count($lap['ok']),'gagal'=>count($lap['gagal'])]); db()->commit();
            } catch (PDOException $e) { db()->rollBack(); $lap=null; flash('err','Import dibatalkan karena kesalahan database.'); }
        }
        fclose($h);
    }
    if ($lap===null) { header('Location: import.php'); exit; }
}
page_start('Import CSV',$u);
echo '<div class="card mb-3"><div class="card-body"><form method="post" enctype="multipart/form-data" class="row g-2">'.csrf_field().'
<div class="col-md-3"><label class="form-label">Jenis data</label><select name="jenis" class="form-select" required><option value="mahasiswa">Mahasiswa</option><option value="mata_kuliah">Mata Kuliah</option></select></div>
<div class="col-md-5"><label class="form-label">Berkas CSV</label><input type="file" name="berkas" accept=".csv" class="form-control" required></div>
<div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary">Import</button></div></form>
<div class="form-text mt-2">Header mahasiswa: <code>nim,nama,prodi_kode,angkatan</code>. Header mata kuliah: <code>kode,nama,sks,semester_ke,prodi_kode</code>. Pemisah koma atau titik koma. Contoh: folder <code>tests/sample_csv</code>.</div></div></div>';
if ($lap) {
    echo '<div class="alert alert-success">Berhasil diimpor: <b>'.count($lap['ok']).'</b> baris.</div>';
    echo '<div class="alert alert-'.($lap['gagal']?'danger':'secondary').'">Gagal: <b>'.count($lap['gagal']).'</b> baris.</div>';
    if ($lap['gagal']) { echo '<table class="table table-sm table-bordered bg-white"><thead><tr><th>Baris</th><th>Alasan</th></tr></thead><tbody>'; foreach ($lap['gagal'] as $g) echo '<tr><td>'.$g[0].'</td><td>'.e($g[1]).'</td></tr>'; echo '</tbody></table>'; }
}
page_end();
