<?php
// Menu per peran. Hanya menu yang halamannya sudah ada yang ditampilkan (menu bertambah tiap bagian).
function menu_for(string $role): array {
    $b = BASE_URL.'/'.$role; $m = [['Dashboard',$b.'/dashboard.php']];
    switch ($role) {
        case 'mahasiswa': $m[]=['KRS Online',$b.'/krs.php']; $m[]=['Nilai & KHS',$b.'/nilai.php']; break;
        case 'dosen': $m[]=['Input Nilai',$b.'/nilai.php']; break;
        case 'dosen_pa': $m[]=['Persetujuan KRS',$b.'/krs.php']; $m[]=['Peringatan Dini',$b.'/peringatan.php']; $m[]=['Input Nilai',BASE_URL.'/dosen/nilai.php']; break;
        case 'admin': $m[]=['Data Master',$b.'/master.php']; $m[]=['Akun Pengguna',$b.'/master.php?e=users']; $m[]=['Jadwal Kuliah',$b.'/jadwal.php'];
                      $m[]=['Import CSV',$b.'/import.php']; $m[]=['Audit Log',$b.'/audit.php']; break;
        case 'kaprodi': $m[]=['Peringatan Dini',$b.'/peringatan.php']; $m[]=['Data Master (lihat)',$b.'/master.php']; $m[]=['Jadwal Kuliah',$b.'/jadwal.php']; $m[]=['Audit Log',$b.'/audit.php']; break;
    }
    $m[]=['Ganti Password',BASE_URL.'/auth/ganti_password.php'];
    return $m;
}
function page_start(string $title, array $u): void {
    $f = flash(); $labels=['mahasiswa'=>'Mahasiswa','dosen'=>'Dosen','dosen_pa'=>'Dosen PA','admin'=>'Admin Akademik','kaprodi'=>'Kaprodi'];
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>'.e($title).' - SIAKAD</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="'.BASE_URL.'/assets/css/style.css" rel="stylesheet"></head><body>
<nav class="navbar navbar-dark bg-primary px-3"><button class="btn btn-outline-light d-md-none" data-bs-toggle="collapse" data-bs-target="#side">☰</button>
<span class="navbar-brand mb-0 h1">SIAKAD</span><span class="text-white small ms-auto">'.e($u['nama']).' ('.e($labels[$u['role']]).') &nbsp;
<a class="btn btn-sm btn-light" href="'.BASE_URL.'/auth/logout.php">Keluar</a></span></nav>
<div class="container-fluid"><div class="row"><nav id="side" class="col-md-2 collapse d-md-block sidebar py-3"><ul class="nav flex-column">';
    foreach (menu_for($u['role']) as [$n,$h]) echo '<li class="nav-item"><a class="nav-link" href="'.e($h).'">'.e($n).'</a></li>';
    echo '</ul></nav><main class="col-md-10 p-4"><h3 class="mb-3">'.e($title).'</h3>';
    if ($f) echo '<div class="alert alert-'.($f[0]==='ok'?'success':'danger').'">'.e($f[1]).'</div>';
    if ($u['wajib_ganti']) echo '<div class="alert alert-warning">Akun ini memakai password demo. Ganti password sebelum penggunaan nyata.</div>';
}
function page_end(): void {
    echo '</main></div></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>';
}
function stat_card(string $label, $value, string $note=''): void {
    echo '<div class="col-sm-6 col-lg-3"><div class="card shadow-sm"><div class="card-body"><div class="text-muted small">'.e($label).'</div>
<div class="fs-2 fw-semibold">'.e($value).'</div><div class="small text-muted">'.e($note).'</div></div></div></div>';
}
