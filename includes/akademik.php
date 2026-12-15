<?php
require_once __DIR__.'/auth.php';
require_once __DIR__.'/pure.php';
function rows(string $sql, array $p=[]): array { $s=db()->prepare($sql); $s->execute($p); return $s->fetchAll(); }
function row(string $sql, array $p=[]): ?array { $s=db()->prepare($sql); $s->execute($p); $r=$s->fetch(); return $r ?: null; }
function setting(string $k, $def=null) {
    static $c=null;
    if ($c===null) $c=db()->query('SELECT kunci,nilai FROM pengaturan')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $c[$k] ?? $def;
}
function aman($r) { if (is_array($r)) unset($r['password_hash']); return $r; }
function audit(string $tabel, ?int $id, string $aksi, $before, $after): void {
    db()->prepare('INSERT INTO audit_log(user_id,tabel,record_id,aksi,nilai_sebelum,nilai_sesudah) VALUES(?,?,?,?,?,?)')->execute([
        user()['id'] ?? null, $tabel, $id, $aksi,
        $before===null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
        $after===null ? null : json_encode($after, JSON_UNESCAPED_UNICODE)]);
}
function notify(int $uid, string $msg): void { db()->prepare('INSERT INTO notifikasi(user_id,pesan) VALUES(?,?)')->execute([$uid, mb_substr($msg,0,255)]); }
function ta_aktif(): ?array { return row('SELECT * FROM tahun_akademik WHERE aktif=1 LIMIT 1'); }
function mhs_saya(int $uid): ?array { return row('SELECT * FROM mahasiswa WHERE user_id=?', [$uid]); }
function dosen_saya(int $uid): ?array { return row('SELECT * FROM dosen WHERE user_id=?', [$uid]); }

function khs_data(int $mid): array {
    $r = rows('SELECT ta.id ta_id,ta.tahun,ta.semester,mk.kode,mk.nama,mk.sks,n.nilai_angka,n.nilai_huruf,b.bobot,b.lulus
      FROM krs k JOIN tahun_akademik ta ON ta.id=k.ta_id JOIN detail_krs d ON d.krs_id=k.id JOIN kelas kl ON kl.id=d.kelas_id
      JOIN mata_kuliah mk ON mk.id=kl.mk_id JOIN nilai n ON n.detail_krs_id=d.id JOIN bobot_nilai b ON b.huruf=n.nilai_huruf
      WHERE k.mahasiswa_id=? AND k.status="disetujui" ORDER BY ta.tahun,ta.semester,mk.kode', [$mid]);
    $ta=[]; $run=[]; $lulus=0;
    foreach ($r as $x) { $ta[$x['ta_id']]['info']=['tahun'=>$x['tahun'],'semester'=>$x['semester']]; $ta[$x['ta_id']]['mk'][]=$x; if ($x['lulus']) $lulus+=(int)$x['sks']; }
    foreach ($ta as $id=>$o) { $run=array_merge($run,$o['mk']); $ta[$id]['ips']=hitung_ip($o['mk']); $ta[$id]['ipk']=hitung_ip($run); }
    return ['ta'=>$ta,'ipk'=>hitung_ip($run),'sks_lulus'=>$lulus];
}
function semester_berjalan(array $m, array $ta): int { return ((int)substr($ta['tahun'],0,4)-(int)$m['angkatan'])*2 + ($ta['semester']==='Ganjil'?1:2); }
function sks_target(array $m, array $ta): int {
    return (int)row('SELECT COALESCE(SUM(sks),0) c FROM mata_kuliah WHERE prodi_id=? AND semester_ke<?', [$m['prodi_id'], semester_berjalan($m,$ta)])['c'];
}
function jadwal_ringkas(int $kelas): string {
    $o=[]; foreach (rows('SELECT j.*,r.kode rk FROM jadwal j JOIN ruangan r ON r.id=j.ruangan_id WHERE j.kelas_id=? ORDER BY hari,jam_mulai',[$kelas]) as $j)
        $o[]=hari_nama((int)$j['hari']).' '.substr($j['jam_mulai'],0,5).'-'.substr($j['jam_selesai'],0,5).' ('.$j['rk'].')';
    return $o ? implode('; ',$o) : 'Belum dijadwalkan';
}
function prasyarat_status(int $mid, int $mkId): array {
    return rows('SELECT mp.kode,mp.nama,p.nilai_minimal,EXISTS(SELECT 1 FROM nilai n JOIN detail_krs d ON d.id=n.detail_krs_id
      JOIN krs k ON k.id=d.krs_id AND k.mahasiswa_id=? JOIN kelas kl ON kl.id=d.kelas_id AND kl.mk_id=p.mk_prasyarat_id
      JOIN bobot_nilai b ON b.huruf=n.nilai_huruf JOIN bobot_nilai bm ON bm.huruf=p.nilai_minimal WHERE b.bobot>=bm.bobot) ok
      FROM prasyarat_mata_kuliah p JOIN mata_kuliah mp ON mp.id=p.mk_prasyarat_id WHERE p.mk_id=?', [$mid,$mkId]);
}
function mk_sudah_lulus(int $mid, int $mkId): bool {
    return (bool)row('SELECT 1 x FROM nilai n JOIN detail_krs d ON d.id=n.detail_krs_id JOIN krs k ON k.id=d.krs_id AND k.mahasiswa_id=?
      JOIN kelas kl ON kl.id=d.kelas_id AND kl.mk_id=? JOIN bobot_nilai b ON b.huruf=n.nilai_huruf AND b.lulus=1 LIMIT 1', [$mid,$mkId]);
}
function krs_bentrok(int $krsId, int $kelasBaru): array {
    return rows('SELECT DISTINCT mk.kode,mk.nama FROM jadwal jb JOIN jadwal j2 ON j2.hari=jb.hari AND j2.jam_mulai<jb.jam_selesai AND j2.jam_selesai>jb.jam_mulai
      JOIN detail_krs d ON d.kelas_id=j2.kelas_id AND d.krs_id=? JOIN kelas kl ON kl.id=j2.kelas_id JOIN mata_kuliah mk ON mk.id=kl.mk_id
      WHERE jb.kelas_id=?', [$krsId,$kelasBaru]);
}
/** Mengembalikan daftar pesan konflik (dosen, ruangan, mahasiswa). $mhs diisi mahasiswa yang terdampak. */
function jadwal_konflik(int $kelas,int $dosen,int $ruang,int $hari,string $m,string $s,int $ignore,array &$mhs): array {
    $msg=[]; $mhs=[]; $ta=(int)row('SELECT ta_id FROM kelas WHERE id=?',[$kelas])['ta_id'];
    $base='SELECT mk.kode,mk.nama,kl.nama_kelas,j.jam_mulai,j.jam_selesai FROM jadwal j JOIN kelas kl ON kl.id=j.kelas_id JOIN mata_kuliah mk ON mk.id=kl.mk_id
      WHERE kl.ta_id=? AND j.hari=? AND j.jam_mulai<? AND j.jam_selesai>? AND j.id<>? ';
    foreach ([['j.dosen_id',$dosen,'dosen'],['j.ruangan_id',$ruang,'ruangan']] as [$col,$val,$lbl])
        foreach (rows($base.'AND '.$col.'=?',[$ta,$hari,$s,$m,$ignore,$val]) as $x)
            $msg[]="Bentrok $lbl dengan {$x['kode']} {$x['nama']} kelas {$x['nama_kelas']} (".substr($x['jam_mulai'],0,5).'-'.substr($x['jam_selesai'],0,5).').';
    $mhs=rows('SELECT DISTINCT m.id,m.user_id,m.nim,m.nama,mk2.nama mk FROM detail_krs d1 JOIN krs k ON k.id=d1.krs_id AND k.ta_id=?
      JOIN detail_krs d2 ON d2.krs_id=k.id AND d2.kelas_id<>d1.kelas_id JOIN jadwal j2 ON j2.kelas_id=d2.kelas_id AND j2.hari=? AND j2.jam_mulai<? AND j2.jam_selesai>?
      JOIN kelas kl2 ON kl2.id=d2.kelas_id JOIN mata_kuliah mk2 ON mk2.id=kl2.mk_id JOIN mahasiswa m ON m.id=k.mahasiswa_id WHERE d1.kelas_id=?',[$ta,$hari,$s,$m,$kelas]);
    foreach ($mhs as $x) $msg[]="Bentrok jadwal mahasiswa {$x['nim']} ({$x['nama']}) dengan mata kuliah {$x['mk']}.";
    return $msg;
}
