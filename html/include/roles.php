<?php
// include/roles.php
// Pastikan session_start() telah dipanggil sebelum require file ini.

function getSpecialRole(): string {
    if (!empty($_SESSION['OSC_role']) && $_SESSION['OSC_role'] === 'YES')   return 'OSC';
    if (!empty($_SESSION['BPSPT_role']) && $_SESSION['BPSPT_role'] === 'YES') return 'BPSPT';
    if (!empty($_SESSION['PA_role']) && $_SESSION['PA_role'] === 'YES')     return 'PA';
    if (!empty($_SESSION['Pengarah_role']) && $_SESSION['Pengarah_role'] === 'YES') return 'PENGARAH';
    if (!empty($_SESSION['Ketua_Unit_role']) && $_SESSION['Ketua_Unit_role'] === 'YES') return 'KETUA_UNIT';
    return 'NONE';
}

function isOSC(): bool    { return getSpecialRole() === 'OSC'; }
function isBPSPT(): bool  { return getSpecialRole() === 'BPSPT'; }
function isPA(): bool     { return getSpecialRole() === 'PA'; }
function isPengarah(): bool { return getSpecialRole() === 'PENGARAH'; }
function isKetuaUnit(): bool { return getSpecialRole() === 'KETUA_UNIT'; }
function isNone(): bool   { return getSpecialRole() === 'NONE'; }

/**
 * Wajibkan satu peranan khas. Jika tak cukup syarat, redirect atau 403.
 * @param string $roleNeeded 'OSC' | 'BPSPT' | 'PA' | 'PENGARAH' | 'KETUA_UNIT'
 * @param string $redirect   Halaman redirect (default dashboard)
 * @param bool   $use403     Jika true, hantar 403 page instead of redirect
 */
function requireSpecialRole(string $roleNeeded, string $redirect = 'dashboard.php', bool $use403 = false): void {
    $ok = false;
    switch (strtoupper($roleNeeded)) {
        case 'OSC':   $ok = isOSC(); break;
        case 'BPSPT': $ok = isBPSPT(); break;
        case 'PA':    $ok = isPA(); break;
        case 'PENGARAH': $ok = isPengarah(); break;
        case 'KETUA_UNIT': $ok = isKetuaUnit(); break;
        default: $ok = false;
    }
    if (!$ok) {
        if ($use403) {
            http_response_code(403);
            echo "<h1>403 Forbidden</h1><p>Anda tidak mempunyai akses ke halaman ini.</p>";
            exit;
        }
        $_SESSION['error'] = "Akses ditolak. Halaman ini memerlukan peranan khas: $roleNeeded.";
        header("Location: $redirect");
        exit;
    }
}
  
/**
 * Benarkan mana-mana satu daripada senarai peranan khas.
 * Contoh: requireAnySpecialRole(['OSC','BPSPT'])
 */
function requireAnySpecialRole(array $allowed, string $redirect = 'dashboard.php', bool $use403 = false): void {
    $current = getSpecialRole();
    foreach ($allowed as $r) {
        if (strtoupper($r) === $current) return; // ok
    }
    if ($use403) {
        http_response_code(403);
        echo "<h1>403 Forbidden</h1><p>Anda tidak mempunyai akses ke halaman ini.</p>";
        exit;
    }
    $_SESSION['error'] = "Akses ditolak. Halaman ini memerlukan peranan khas: ".implode(' / ', $allowed).".";
    header("Location: $redirect");
    exit;
}
