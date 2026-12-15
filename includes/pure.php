<?php
// Fungsi murni (tanpa database) agar mudah diuji: tests/unit_test.php
function hari_nama(int $h): string { return [1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu'][$h] ?? '-'; }
function waktu_overlap(string $m1, string $s1, string $m2, string $s2): bool {
    $m1=substr($m1,0,5); $s1=substr($s1,0,5); $m2=substr($m2,0,5); $s2=substr($s2,0,5);
    return $m1 < $s2 && $m2 < $s1;
}
/** $rows: tiap baris punya 'sks' dan 'bobot'. Hasil = sum(sks*bobot)/sum(sks). */
function hitung_ip(array $rows): ?float {
    $sks=0; $mut=0.0;
    foreach ($rows as $r) { $sks += (int)$r['sks']; $mut += (int)$r['sks'] * (float)$r['bobot']; }
    return $sks > 0 ? round($mut / $sks, 2) : null;
}
/** $bobot diurutkan menurun menurut batas_bawah. */
function huruf_dari_angka(float $a, array $bobot): ?string {
    foreach ($bobot as $b) if ($a >= (float)$b['batas_bawah']) return $b['huruf'];
    return null;
}
