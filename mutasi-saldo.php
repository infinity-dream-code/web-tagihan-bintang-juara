<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

foreach ([
    __DIR__ . '/config/database.php',
    __DIR__ . '/../config/database.php',
    __DIR__ . '/models/../config/database.php',
] as $cfg) {
    if (is_file($cfg)) {
        require_once $cfg;
        break;
    }
}

if (!class_exists('Database')) {
    echo json_encode(['status' => false, 'message' => 'Konfigurasi database WS tidak ditemukan']);
    exit;
}

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$rawVa = preg_replace('/\D+/', '', (string) ($input['va'] ?? $input['nocust'] ?? ''));
$custidIn = $input['custid'] ?? $input['CUSTID'] ?? null;
if ($custidIn !== null && $custidIn !== '') {
    $custidIn = preg_replace('/\D+/', '', (string) $custidIn);
    if ($custidIn === '') {
        $custidIn = null;
    }
}

try {
    $db = (new Database())->getConnection();
} catch (Exception $e) {
    echo json_encode(['status' => false, 'message' => 'Gagal koneksi database']);
    exit;
}

$prefixes = ['797783', '777723', '797777', '96240', '751000', '797766', '757777'];
usort($prefixes, function ($a, $b) {
    return strlen($b) <=> strlen($a);
});
$va = $rawVa;
for ($i = 0; $i < 4; $i++) {
    $hit = false;
    foreach ($prefixes as $prefix) {
        if (strpos($va, $prefix) === 0 && strlen($va) > strlen($prefix)) {
            $va = substr($va, strlen($prefix));
            $hit = true;
            break;
        }
    }
    if (!$hit) {
        break;
    }
}
$trimmed = ltrim($va, '0');
if ($trimmed === '') {
    $trimmed = $va;
}
$padded = str_pad($trimmed, 10, '0', STR_PAD_LEFT);

function mutasi_fetch($db, $sql, $params)
{
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute(array_values($params));
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        return [];
    }
}

function mutasi_find_siswa($db, array $candidates)
{
    $sql = "
        SELECT c.CUSTID AS id, c.NOCUST AS no_cust
        FROM scctcust c
        WHERE TRIM(c.NOCUST) = ?
           OR TRIM(c.NUM2ND) = ?
           OR TRIM(LEADING '0' FROM TRIM(c.NOCUST)) = ?
           OR TRIM(LEADING '0' FROM TRIM(c.NUM2ND)) = ?
           OR CAST(TRIM(c.NOCUST) AS UNSIGNED) = ?
           OR CAST(TRIM(c.NUM2ND) AS UNSIGNED) = ?
        LIMIT 1
    ";
    foreach ($candidates as $candidate) {
        if ($candidate === '' || $candidate === '-') {
            continue;
        }
        $num = (int) $candidate;
        $stmt = $db->prepare($sql);
        $stmt->execute([$candidate, $candidate, $candidate, $candidate, $num, $num]);
        $siswa = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($siswa) {
            return $siswa;
        }
    }

    return null;
}

$custid = $custidIn;
$nocust = $trimmed !== '' ? $trimmed : $rawVa;

$vaCandidates = array_values(array_unique(array_filter([
    $trimmed,
    $padded,
    $rawVa,
    $nocust,
], function ($v) {
    return $v !== '' && $v !== '-';
})));

$looksLikeNis = $custid !== null && strlen((string) $custid) >= 8;
if ($custid === null || $custid === '' || $looksLikeNis) {
    $siswa = mutasi_find_siswa($db, $vaCandidates);
    if ($siswa) {
        $custid = $siswa['id'];
        $nocust = $siswa['no_cust'];
    } elseif ($looksLikeNis) {
        $custid = null;
    }
}

// Struktur scctcashout Kuningan: TanggalKeluar, BILLAM, Teller, TRANSNO, KETERANGAN/Keterangan
$cashoutSqlVariants = [
    'SELECT TanggalKeluar AS TRXDATE, COALESCE(NULLIF(TRIM(KETERANGAN), \'\'), NULLIF(TRIM(Teller), \'\'), \'Debet saldo\') AS METODE,
            CAST(BILLAM AS SIGNED) AS DEBET, 0 AS KREDIT, TRANSNO AS NOREFF, TRANSNO, Teller
     FROM scctcashout WHERE CUSTID = ? ORDER BY TanggalKeluar DESC LIMIT 200',
    'SELECT TanggalKeluar AS TRXDATE, COALESCE(NULLIF(TRIM(Keterangan), \'\'), NULLIF(TRIM(Teller), \'\'), \'Debet saldo\') AS METODE,
            CAST(BILLAM AS SIGNED) AS DEBET, 0 AS KREDIT, TRANSNO AS NOREFF, TRANSNO, Teller
     FROM scctcashout WHERE CUSTID = ? ORDER BY TanggalKeluar DESC LIMIT 200',
    'SELECT TanggalKeluar AS TRXDATE, COALESCE(NULLIF(TRIM(Teller), \'\'), \'Debet saldo\') AS METODE,
            CAST(BILLAM AS SIGNED) AS DEBET, 0 AS KREDIT, TRANSNO AS NOREFF, TRANSNO, Teller
     FROM scctcashout WHERE CUSTID = ? ORDER BY TanggalKeluar DESC LIMIT 200',
];

$rows = [];
if ($custid !== null && $custid !== '') {
    foreach ($cashoutSqlVariants as $sql) {
        $rows = mutasi_fetch($db, $sql, [$custid]);
        if ($rows) {
            break;
        }
        $rows = mutasi_fetch($db, str_replace('CUSTID = ?', 'CAST(CUSTID AS UNSIGNED) = ?', $sql), [(int) $custid]);
        if ($rows) {
            break;
        }
    }
}

if (!$rows) {
    $siswa = mutasi_find_siswa($db, $vaCandidates);
    if ($siswa && (string) $siswa['id'] !== (string) $custid) {
        $custid = $siswa['id'];
        $nocust = $siswa['no_cust'];
        foreach ($cashoutSqlVariants as $sql) {
            $rows = mutasi_fetch($db, $sql, [$custid]);
            if ($rows) {
                break;
            }
        }
    }
}

$mutasi = [];
$totalDebet = 0;
$totalKredit = 0;
foreach ($rows as $row) {
    $row = array_change_key_case($row, CASE_UPPER);
    $debet = (int) ($row['DEBET'] ?? $row['BILLAM'] ?? $row['AMOUNT'] ?? 0);
    $kredit = (int) ($row['KREDIT'] ?? 0);
    $totalDebet += $debet;
    $totalKredit += $kredit;
    $keterangan = $row['KETERANGAN'] ?? $row['METODE'] ?? $row['TELLER'] ?? '-';
    $mutasi[] = [
        'trxdate' => $row['TRXDATE'] ?? $row['TANGGALKELUAR'] ?? null,
        'metode' => $row['METODE'] ?? $row['TELLER'] ?? '',
        'keterangan' => $keterangan,
        'noref' => $row['NOREFF'] ?? $row['TRANSNO'] ?? '',
        'transno' => $row['TRANSNO'] ?? '',
        'debet' => $debet,
        'kredit' => $kredit,
    ];
}

echo json_encode([
    'status' => true,
    'message' => $mutasi ? 'OK' : 'Tidak ada mutasi',
    'data' => [
        'mutasi' => $mutasi,
        'rows' => $mutasi,
        'mutasi_total_debet' => $totalDebet,
        'mutasi_total_kredit' => $totalKredit,
        'total_debet' => $totalDebet,
        'total_kredit' => $totalKredit,
        'custid' => $custid,
        'nocust' => $nocust,
        'sumber' => 'scctcashout',
    ],
], JSON_UNESCAPED_UNICODE);
