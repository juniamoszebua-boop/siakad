<?php
if (!isset($ROLES)) exit;
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php'; require_once __DIR__.'/../includes/akademik.php';
$u=require_role($ROLES); $f=preg_replace('/[^a-z_]/','',$_GET['tabel'] ?? '');
page_start('Audit Log & Riwayat Perubahan',$u);
echo '<form class="row g-2 mb-3" method="get"><div class="col-auto"><select name="tabel" class="form-select" onchange="this.form.submit()"><option value="">Semua tabel</option>';
foreach (rows('SELECT DISTINCT tabel FROM audit_log ORDER BY tabel') as $t) echo '<option'.($t['tabel']===$f?' selected':'').'>'.e($t['tabel']).'</option>';
echo '</select></div></form><div class="card"><div class="table-responsive"><table class="table table-sm table-striped mb-0"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Tabel</th><th>ID</th><th>Aksi</th><th>Sebelum</th><th>Sesudah</th></tr></thead><tbody>';
$sql='SELECT a.*,u.username FROM audit_log a LEFT JOIN users u ON u.id=a.user_id'.($f?' WHERE a.tabel=?':'').' ORDER BY a.id DESC LIMIT 200';
foreach (rows($sql,$f?[$f]:[]) as $a)
    echo '<tr><td>'.e($a['waktu']).'</td><td>'.e($a['username'] ?? '-').'</td><td>'.e($a['tabel']).'</td><td>'.e($a['record_id']).'</td><td>'.e($a['aksi']).'</td><td><code class="small">'.e($a['nilai_sebelum']).'</code></td><td><code class="small">'.e($a['nilai_sesudah']).'</code></td></tr>';
echo '</tbody></table></div></div>'; page_end();
