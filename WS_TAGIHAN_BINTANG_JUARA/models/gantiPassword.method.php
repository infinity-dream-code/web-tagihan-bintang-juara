<?php
/**
 * Salin method ini ke models/Tagihan.php di WS remote.
 * Sumber penuh juga ada di root project: ws.php → Tagihan::gantiPassword()
 */

/*
    public function gantiPassword($va_number, $password_lama, $password_baru)
    {
        $password_lama = (string) $password_lama;
        $password_baru = (string) $password_baru;

        if ($password_lama === '' || $password_baru === '') {
            return ['status' => false, 'message' => 'Password lama dan password baru wajib diisi'];
        }

        if (strlen($password_baru) < 6) {
            return ['status' => false, 'message' => 'Password baru minimal 6 karakter'];
        }

        if ($password_lama === $password_baru) {
            return ['status' => false, 'message' => 'Password baru harus berbeda dari password lama'];
        }

        $user = $this->findUserByVa($va_number);
        if (!$user) {
            return ['status' => false, 'message' => 'Akun tidak ditemukan'];
        }

        if (($user['kunci'] ?? '') !== sha1($password_lama)) {
            return ['status' => false, 'message' => 'Password lama salah'];
        }

        $userlogin = $user['userlogin'] ?? null;
        if ($userlogin === null || $userlogin === '') {
            return ['status' => false, 'message' => 'Akun tidak ditemukan'];
        }

        try {
            $stmt = $this->db->prepare('UPDATE sm_user SET kunci = ? WHERE TRIM(userlogin) = ? LIMIT 1');
            $stmt->execute([sha1($password_baru), trim((string) $userlogin)]);

            if ($stmt->rowCount() < 1) {
                return ['status' => false, 'message' => 'Gagal menyimpan password baru'];
            }

            return [
                'status' => true,
                'message' => 'Password berhasil diganti',
            ];
        } catch (Exception $e) {
            return ['status' => false, 'message' => 'Terjadi kesalahan saat mengganti password'];
        }
    }
*/
