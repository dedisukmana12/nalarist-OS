<?php
/**
 * Pure-logic tests for Ppdb_authorization / Ppdb_rbac_schema (no DB needed).
 * Run: php tests/test_ppdb_authorization.php
 */
if (PHP_SAPI !== 'cli') exit("CLI only\n");
define('BASEPATH', dirname(__DIR__) . '/system/');
function get_instance() { return null; }
require dirname(__DIR__) . '/application/libraries/Ppdb_authorization.php';

$pass = 0; $fail = 0;
function check(string $name, bool $cond): void {
    global $pass, $fail;
    if ($cond) { $pass++; echo "  PASS  $name\n"; } else { $fail++; echo "  FAIL  $name\n"; }
}

$now = '2026-12-10 10:00:00';
$rolePerms = [
    1 => ['ppdb.document.verify', 'ppdb.applicant.view_pii'],
    2 => ['ppdb.payment.verify'],
    3 => ['ppdb.selection.approve'],
];
$A = fn(array $o) => $o + ['role_id' => 1, 'status' => 'active', 'valid_from' => null, 'valid_until' => null, 'gelombang_id' => null];

echo "isEffective\n";
check('active, no window, all waves', Ppdb_authorization::isEffective($A([]), $now, 5));
check('revoked is never effective', !Ppdb_authorization::isEffective($A(['status' => 'revoked']), $now, 5));
check('not yet started', !Ppdb_authorization::isEffective($A(['valid_from' => '2026-12-11 00:00:00']), $now, 5));
check('expired fails closed without cron', !Ppdb_authorization::isEffective($A(['valid_until' => '2026-12-09 23:59:59']), $now, 5));
check('inside window', Ppdb_authorization::isEffective($A(['valid_from' => '2026-12-01 00:00:00', 'valid_until' => '2026-12-31 00:00:00']), $now, 5));
check('wave-scoped matches same wave', Ppdb_authorization::isEffective($A(['gelombang_id' => 5]), $now, 5));
check('wave-scoped denies other wave', !Ppdb_authorization::isEffective($A(['gelombang_id' => 5]), $now, 6));
check('wave-scoped never applies to unscoped check', !Ppdb_authorization::isEffective($A(['gelombang_id' => 5]), $now, null));

echo "effectivePermissions\n";
$p = Ppdb_authorization::effectivePermissions([$A(['role_id' => 1]), $A(['role_id' => 2, 'status' => 'revoked'])], $rolePerms, $now, 5);
check('grants permissions of active role', in_array('ppdb.document.verify', $p, true));
check('revoked role grants nothing', !in_array('ppdb.payment.verify', $p, true));
check('non-implication: verify docs != approve selection', !in_array('ppdb.selection.approve', $p, true));
check('unknown role id grants nothing', Ppdb_authorization::effectivePermissions([$A(['role_id' => 99])], $rolePerms, $now, 5) === []);
check('no assignments -> deny all', Ppdb_authorization::effectivePermissions([], $rolePerms, $now, 5) === []);

echo "implicit permissions (no lock-out)\n";
check('admin can manage committee + config', Ppdb_authorization::implicitPermissions(true, false) === ['ppdb.committee.manage', 'ppdb.config.manage']);
check('kepsek can manage committee only', Ppdb_authorization::implicitPermissions(false, true) === ['ppdb.committee.manage']);
check('waka (jabatan 2) gets nothing implicitly', Ppdb_authorization::implicitPermissions(false, false) === []);
check('admin never implicitly verifies payments or approves selection',
    !array_intersect(Ppdb_authorization::implicitPermissions(true, true), ['ppdb.payment.verify', 'ppdb.selection.approve']));

echo "separation of duties\n";
check('payment.verify + selection.approve flagged', count(Ppdb_authorization::conflictsIn(['ppdb.payment.verify', 'ppdb.selection.approve'])) === 1);
check('assessment.score + selection.approve flagged', count(Ppdb_authorization::conflictsIn(['ppdb.assessment.score', 'ppdb.selection.approve'])) === 1);
check('harmless combination not flagged', Ppdb_authorization::conflictsIn(['ppdb.document.verify', 'ppdb.payment.view']) === []);
check('dual approval when same person did both', Ppdb_authorization::needsDualApproval(7, 7));
check('no dual approval for different people', !Ppdb_authorization::needsDualApproval(7, 8));
check('no dual approval when a step is missing', !Ppdb_authorization::needsDualApproval(null, 8));

echo "catalog & templates integrity\n";
$cat = array_keys(Ppdb_rbac_schema::CATALOG);
$bad = [];
foreach (Ppdb_rbac_schema::ROLE_TEMPLATES as $code => $tpl) {
    foreach ($tpl[2] as $perm) if (!in_array($perm, $cat, true)) $bad[] = "$code:$perm";
}
check('every template permission exists in catalog', $bad === []);
foreach (Ppdb_rbac_schema::CONFLICTS as $pair) {
    foreach ($pair as $perm) if (!in_array($perm, $cat, true)) $bad[] = "conflict:$perm";
}
check('every conflict permission exists in catalog', $bad === []);
$tplConflicts = [];
foreach (Ppdb_rbac_schema::ROLE_TEMPLATES as $code => $tpl) {
    if (Ppdb_authorization::conflictsIn($tpl[2])) $tplConflicts[] = $code;
}
check('no system role template violates SoD by itself', $tplConflicts === []);
check('payment.verify only on bendahara template', array_keys(array_filter(Ppdb_rbac_schema::ROLE_TEMPLATES, fn($t) => in_array('ppdb.payment.verify', $t[2], true))) === ['ppdb_bendahara']);
check('selection.approve only on penentu template', array_keys(array_filter(Ppdb_rbac_schema::ROLE_TEMPLATES, fn($t) => in_array('ppdb.selection.approve', $t[2], true))) === ['ppdb_penentu_kelulusan']);
check('4 up statements, 4 down statements', count(Ppdb_rbac_schema::upStatements()) === 4 && count(Ppdb_rbac_schema::downStatements()) === 4);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
