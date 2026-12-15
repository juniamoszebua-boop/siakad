<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php';
$u = require_role(['dosen']); $pdo = db();
page_start('Dashboard Dosen', $u); echo '<div class="row g-3">';
$d=$pdo->prepare("SELECT COUNT(*) FROM jadwal j JOIN dosen d ON d.id=j.dosen_id WHERE d.user_id=?");$d->execute([$u["id"]]);
stat_card("Jadwal mengajar",$d->fetchColumn());
echo '</div>'; page_end();
