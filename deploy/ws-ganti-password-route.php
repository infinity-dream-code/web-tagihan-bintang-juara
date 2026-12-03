<?php
/**
 * Patch untuk WS_TAGIHAN_BINTANG_JUARA (server remote).
 *
 * 1) models/Tagihan.php  — salin method gantiPassword dari root ws.php
 * 2) controllers/TagihanController.php — tambah method di bawah
 * 3) index.php — tambah case path di bawah
 *
 * Deploy ke:
 *   http://103.23.103.43/WEB_TAGIHAN_PROJECT/WS_TAGIHAN_BINTANG_JUARA/
 */

/* ===== controllers/TagihanController.php =====
public function gantiPassword()
{
    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        $input = $_POST;
    }

    $va = $input['no_cust'] ?? $input['nocust'] ?? $input['va'] ?? '';
    $passwordLama = $input['password_lama'] ?? $input['old_password'] ?? '';
    $passwordBaru = $input['password_baru'] ?? $input['new_password'] ?? '';

    $tagihan = new Tagihan();
    $result = $tagihan->gantiPassword($va, $passwordLama, $passwordBaru);

    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}
*/

/* ===== index.php (switch/case path) =====
case 'ganti-password':
    $controller->gantiPassword();
    break;
*/
