<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role(['mahasiswa','dosen','dosen_pa','admin','kaprodi']);
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check(); $lama=$_POST['lama'] ?? ''; $baru=$_POST['baru'] ?? ''; $ulang=$_POST['ulang'] ?? '';
    $r=row('SELECT password_hash FROM users WHERE id=?',[$u['id']]);
    if (!password_verify($lama,$r['password_hash'])) flash('err','Password lama salah.');
    elseif (strlen($baru)<8) flash('err','Password baru minimal 8 karakter.');
    elseif ($baru!==$ulang) flash('err','Konfirmasi password tidak cocok.');
    else { db()->prepare('UPDATE users SET password_hash=?,wajib_ganti_password=0 WHERE id=?')->execute([password_hash($baru,PASSWORD_DEFAULT),$u['id']]);
        $_SESSION['user']['wajib_ganti']=false; audit('users',$u['id'],'ganti_password',null,null); flash('ok','Password berhasil diganti.'); }
    header('Location: ganti_password.php'); exit;
}
$u=user(); page_start('Ganti Password',$u);
?>
<div class="card" style="max-width:480px"><div class="card-body"><form method="post"><?= csrf_field() ?>
<div class="mb-3"><label class="form-label">Password lama</label><input type="password" name="lama" class="form-control" required></div>
<div class="mb-3"><label class="form-label">Password baru (min. 8 karakter)</label><input type="password" name="baru" class="form-control" minlength="8" required></div>
<div class="mb-3"><label class="form-label">Ulangi password baru</label><input type="password" name="ulang" class="form-control" minlength="8" required></div>
<button class="btn btn-primary">Simpan</button></form></div></div>
<?php page_end();
