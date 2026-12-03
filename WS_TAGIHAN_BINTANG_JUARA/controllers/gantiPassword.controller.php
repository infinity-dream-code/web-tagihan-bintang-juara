<?php
/**
 * Salin method ini ke controllers/TagihanController.php di WS remote.
 */

/*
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
