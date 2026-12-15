<?php
require_once __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e(csrf_token()).'">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Token keamanan tidak valid.'); }
}
function flash(?string $type = null, ?string $msg = null) {
    if ($type) { $_SESSION['flash'] = [$type, $msg]; return; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function dashboard_url(string $role): string { return BASE_URL.'/'.$role.'/dashboard.php'; }
/** Wajib login dan memiliki salah satu peran yang diizinkan. */
function require_role(array $roles): array {
    $u = user();
    if (!$u) { header('Location: '.BASE_URL.'/auth/login.php'); exit; }
    if (!in_array($u['role'], $roles, true)) { http_response_code(403); exit('Akses ditolak: peran Anda tidak berhak membuka halaman ini.'); }
    return $u;
}
function login(string $username, string $password): bool {
    $st = db()->prepare('SELECT u.*, r.kode AS role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=? AND u.aktif=1');
    $st->execute([$username]);
    $u = $st->fetch();
    if (!$u || !password_verify($password, $u['password_hash'])) return false;
    session_regenerate_id(true);
    $_SESSION['user'] = ['id'=>(int)$u['id'],'nama'=>$u['nama'],'username'=>$u['username'],'role'=>$u['role'],'wajib_ganti'=>(bool)$u['wajib_ganti_password']];
    return true;
}
