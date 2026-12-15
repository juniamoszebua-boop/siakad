<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php';
$u = require_role(['dosen_pa']); $pdo = db();
page_start('Dashboard Dosen PA', $u); echo '<div class="row g-3">';
$d=$pdo->prepare("SELECT COUNT(*) FROM mahasiswa m JOIN dosen d ON d.id=m.dosen_pa_id WHERE d.user_id=?");$d->execute([$u["id"]]);
stat_card("Mahasiswa bimbingan",$d->fetchColumn());
echo '</div>'; page_end();
