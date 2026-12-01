<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;

/**
 * Chuẩn hoá + kiểm email nhập từ dòng lệnh (app:create-owner, app:reset-password).
 * Bỏ khoảng trắng (kể cả NBSP / ký tự vô hình khi dán), chuyển chữ thường; sai / rỗng → null.
 */
final class OwnerEmail
{
    public static function normalize(?string $raw): ?string
    {
        $email = mb_strtolower(trim((string) preg_replace('/[\s\x{00A0}\x{200B}-\x{200D}\x{FEFF}]+/u', ' ', (string) $raw)));

        if ($email === '' || Validator::make(['email' => $email], ['email' => ['required', 'email:rfc,strict', 'max:255']])->fails()) {
            return null;
        }

        return $email;
    }
}
