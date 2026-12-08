<?php
/**
 * Pure CLI unit tests for Kurikulum_authorization (NOS-P1-14)
 *
 * Run: php tests/test_kurikulum_authorization.php
 */
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');

require_once APPPATH . 'libraries/Kurikulum_authorization.php';

class MockKurikulumResult
{
    private array $rows;
    public function __construct(array $rows) { $this->rows = $rows; }
    public function result(): array { return $this->rows; }
}

class MockKurikulumDb
{
    public array $tables = [];
    private string $table = '';

    public function select($cols) { return $this; }
    public function from(string $table) { $this->table = $table; return $this; }
    public function where_in(string $col, array $vals) { return $this; }
    public function get(): MockKurikulumResult
    {
        return new MockKurikulumResult($this->tables[$this->table] ?? []);
    }
}

class MockJadwalGenerator
{
    public array $assignments = [];
    public function getGuruMapelAssignments(int $idTp, int $idSmt): array
    {
        return $this->assignments;
    }
}

class MockKurikulumCI
{
    public $dashboard;
    public $api_policy;
    public $db;
    public $load;
    public $jadwal_generator;

    public function __construct()
    {
        $this->db = new MockKurikulumDb();
        $this->jadwal_generator = new MockJadwalGenerator();
        $this->load = new class($this) {
            private MockKurikulumCI $ci;
            public function __construct(MockKurikulumCI $ci) { $this->ci = $ci; }
            public function model($name, $alias = null) {}
        };
    }
}

$GLOBALS['__kur_mock_ci'] = new MockKurikulumCI();
function &get_instance() { return $GLOBALS['__kur_mock_ci']; }

$pass = 0;
$fail = 0;
$check = static function (string $name, bool $ok) use (&$pass, &$fail): void {
    if ($ok) {
        $pass++;
        echo "  PASS  $name\n";
    } else {
        $fail++;
        echo "  FAIL  $name\n";
    }
};

$ci =& get_instance();
$ci->dashboard = new class {
    public int $tp = 4;
    public int $smt = 1;
    public function getTahunActive() { return $this->tp > 0 ? (object)['id_tp' => $this->tp, 'tahun' => '2026/2027'] : null; }
    public function getSemesterActive() { return $this->smt > 0 ? (object)['id_smt' => $this->smt, 'nama_smt' => 'Ganjil'] : null; }
};
$ci->api_policy = new class {
    public array $managers = [1];
    public array $guruByUser = [2 => 15, 3 => 22, 4 => 0];
    public function can(string $mod, string $act, $user): bool
    {
        return in_array((int)($user->id ?? 0), $this->managers, true);
    }
    public function forUser($user): array
    {
        $gid = $this->guruByUser[(int)($user->id ?? 0)] ?? 0;
        return ['guru' => $gid > 0 ? (object)['id_guru' => $gid] : null];
    }
};

$auth = new Kurikulum_authorization();
$managerUser = (object)['id' => 1];
$teacherUser = (object)['id' => 2]; // id_guru = 15
$otherTeacher = (object)['id' => 3]; // id_guru = 22
$unlinkedUser = (object)['id' => 4]; // id_guru = 0

echo "levelToFase\n";
$check('level 1 -> Fase A', $auth->levelToFase(1) === 'A');
$check('level 2 -> Fase A', $auth->levelToFase(2) === 'A');
$check('level 3 -> Fase B', $auth->levelToFase(3) === 'B');
$check('level 4 -> Fase B', $auth->levelToFase(4) === 'B');
$check('level 5 -> Fase C', $auth->levelToFase(5) === 'C');
$check('level 6 -> Fase C', $auth->levelToFase(6) === 'C');
$check('level 7 -> Fase D', $auth->levelToFase(7) === 'D');
$check('level 9 -> Fase D', $auth->levelToFase(9) === 'D');
$check('level 10 -> Fase E', $auth->levelToFase(10) === 'E');
$check('level 11 -> Fase F', $auth->levelToFase(11) === 'F');
$check('level 12 -> Fase F', $auth->levelToFase(12) === 'F');

echo "ownsPerangkat & ownsMgmp\n";
$row15 = (object)['id' => 100, 'id_guru' => 15];
$row99 = (object)['id' => 101, 'id_guru' => 99];
$check('manager owns any non-null perangkat', $auth->ownsPerangkat($managerUser, $row99));
$check('manager denied null perangkat', !$auth->ownsPerangkat($managerUser, null));
$check('teacher owns own perangkat (id_guru=15)', $auth->ownsPerangkat($teacherUser, $row15));
$check('teacher denied other guru perangkat (id_guru=99)', !$auth->ownsPerangkat($teacherUser, $row99));
$check('unlinked user denied perangkat', !$auth->ownsPerangkat($unlinkedUser, (object)['id' => 102, 'id_guru' => 0]));

$check('manager owns any non-null mgmp', $auth->ownsMgmp($managerUser, $row99));
$check('teacher owns own mgmp (id_guru=15)', $auth->ownsMgmp($teacherUser, $row15));
$check('teacher denied other guru mgmp (id_guru=99)', !$auth->ownsMgmp($teacherUser, $row99));
$check('other teacher denied id_guru=15 mgmp', !$auth->ownsMgmp($otherTeacher, $row15));

echo "teacherCpScope\n";
$mgrScope = $auth->teacherCpScope($managerUser);
$check('manager scope is unrestricted', $mgrScope['restricted'] === false && $mgrScope['pairs'] === []);

$ci->jadwal_generator->assignments = [
    ['id_guru' => 15, 'id_mapel' => 10, 'id_kelas' => 101],
    ['id_guru' => 15, 'id_mapel' => 10, 'id_kelas' => 102],
    ['id_guru' => 15, 'id_mapel' => 10, 'id_kelas' => 101], // duplicate pair
    ['id_guru' => 15, 'id_mapel' => 11, 'id_kelas' => 103],
    ['id_guru' => 99, 'id_mapel' => 12, 'id_kelas' => 104], // other teacher
];
$ci->db->tables['master_kelas'] = [
    (object)['id_kelas' => 101, 'level_id' => 7, 'nama_kelas' => 'VII-A'],
    (object)['id_kelas' => 102, 'level_id' => 8, 'nama_kelas' => 'VIII-A'],
    (object)['id_kelas' => 103, 'level_id' => 10, 'nama_kelas' => 'X-A'],
    (object)['id_kelas' => 104, 'level_id' => 12, 'nama_kelas' => 'XII-A'],
];
$ci->db->tables['master_mapel'] = [
    (object)['id_mapel' => 10, 'nama_mapel' => 'Matematika'],
    (object)['id_mapel' => 11, 'nama_mapel' => 'Informatika'],
    (object)['id_mapel' => 12, 'nama_mapel' => 'Fisika'],
];

$tScope = $auth->teacherCpScope($teacherUser);
$check('teacher scope is restricted', $tScope['restricted'] === true);
$check('teacher mapel_ids exclude other teacher mapel', $tScope['mapel_ids'] === [10, 11]);
$check('teacher fases resolved to D and E', $tScope['fases'] === ['D', 'E']);
$check('teacher levels resolved to [7, 8, 10]', $tScope['levels'] === [7, 8, 10]);
$check('teacher pairs deduplicated to 3 entries', count($tScope['pairs']) === 3);
$check('teacher summary formats Matematika Fase D (Kelas 7, 8)', in_array('Matematika • Fase D (Kelas 7, 8)', $tScope['summary'], true));
$check('teacher summary excludes Fisika', count($tScope['summary']) === 2);

$emptyScope = $auth->teacherCpScope($otherTeacher);
$check('teacher with zero assignments gets empty restricted scope', $emptyScope['restricted'] === true && $emptyScope['pairs'] === [] && $emptyScope['mapel_ids'] === []);

$unlinkedScope = $auth->teacherCpScope($unlinkedUser);
$check('unlinked user gets empty restricted scope', $unlinkedScope['restricted'] === true && $unlinkedScope['pairs'] === []);

echo "\n$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);
