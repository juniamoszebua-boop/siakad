<?php
require_once __DIR__.'/../includes/auth.php'; require_once __DIR__.'/../includes/layout.php';
$u = require_role(['admin']); $pdo = db();
page_start('Dashboard Admin Akademik', $u); echo '<div class="row g-3">';
foreach(["mahasiswa"=>"Mahasiswa","dosen"=>"Dosen","mata_kuliah"=>"Mata kuliah","ruangan"=>"Ruangan"] as $t=>$l) stat_card($l,$pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn());
echo '</div>'; page_end();
