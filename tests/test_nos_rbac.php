<?php
/**
 * Pure-logic unit tests for Universal Nos_authorization / Nos_rbac_schema.
 * Run: php tests/test_nos_rbac.php
 */
if (PHP_SAPI !== 'cli') exit("CLI only\n");
define('BASEPATH', dirname(__DIR__) . '/system/');
function get_instance() { return null; }
require dirname(__DIR__) . '/application/libraries/Nos_authorization.php';

$pass = 0; $fail = 0;
function check(string $name, bool $cond): void {
    global $pass, $fail;
    if ($cond) { $pass++; echo "  PASS  $name\n"; } else { $fail++; echo "  FAIL  $name\n"; }
}

$now = '2026-12-10 10:00:00';
$rolePerms = [
    1 => ['sarpras.manage', 'operasional.akreditasi', 'bk.delete'],
    2 => ['kurikulum.manage'],
];
$A = fn(array $o) => $o + ['role_id' => 1, 'id_tp' => 0, 'status' => 'active', 'valid_from' => null, 'valid_until' => null];

echo "isEffective\n";
check('active unscoped assignment is effective', Nos_authorization::isEffective($A([]), $now, 5));
check('revoked assignment is never effective', !Nos_authorization::isEffective($A(['status' => 'revoked']), $now, 5));
check('expired assignment fails closed', !Nos_authorization::isEffective($A(['valid_until' => '2026-12-09 23:59:59']), $now, 5));
check('future assignment not yet active', !Nos_authorization::isEffective($A(['valid_from' => '2026-12-11 00:00:00']), $now, 5));
check('period-scoped matches same id_tp', Nos_authorization::isEffective($A(['id_tp' => 5]), $now, 5));
check('period-scoped denies different id_tp', !Nos_authorization::isEffective($A(['id_tp' => 6]), $now, 5));

echo "effectivePermissions & platform invariants\n";
$perms = Nos_authorization::effectivePermissions([$A(['role_id' => 1])], $rolePerms, $now, 5);
check('grants ticked permissions', in_array('sarpras.manage', $perms, true) && in_array('operasional.akreditasi', $perms, true));
check('platform invariant bk.delete is stripped even if present', !in_array('bk.delete', $perms, true));
check('bk.read_confidential is platform locked', Nos_authorization::isPlatformLocked('bk.read_confidential'));
check('kesiswaan.tppk_confidential is platform locked', Nos_authorization::isPlatformLocked('kesiswaan.tppk_confidential'));

echo "catalog & templates integrity\n";
$cat = array_keys(Nos_rbac_schema::CATALOG);
$bad = [];
foreach (Nos_rbac_schema::ROLE_TEMPLATES as $code => $tpl) {
    foreach ($tpl[2] as $p) if (!in_array($p, $cat, true)) $bad[] = "$code:$p";
}
check('every template permission exists in catalog', $bad === []);
check('no platform locked permission appears in catalog', array_intersect(Nos_rbac_schema::PLATFORM_LOCKED, $cat) === []);
check('3 up statements, 3 down statements', count(Nos_rbac_schema::upStatements()) === 3 && count(Nos_rbac_schema::downStatements()) === 3);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
