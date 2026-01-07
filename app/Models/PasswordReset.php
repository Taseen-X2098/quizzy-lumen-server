<?php

namespace App\Models;

use DateTime;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

class PasswordReset
{
    public static function add($email, $token, $expired_timestamp)
    {
        DB::table('password_resets')
            ->insert([
                'email' => $email,
                'token' => $token,
                'expired_timestamp' => $expired_timestamp
            ]);
    }

    public static function get($email, $token)
    {
        $clause = DB::table('password_resets')
            ->where('email', $email)
            ->where('token', $token);

        $expired_timestamp = $clause->pluck('expired_timestamp');
        $clause->delete();
        return $expired_timestamp;
    }

    public static function deleteOldOrThisEmail($email)
    {
        $currentTimestamp = (new DateTime('now', new DateTimeZone('UTC')))->getTimestamp();
        return DB::table('password_resets')
            ->where('expired_timestamp', '<', $currentTimestamp)
            ->orWhere('email', $email)
            ->delete();
    }
}
