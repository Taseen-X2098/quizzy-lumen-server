<?php

namespace App\helpers;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class ShadowAuth
{
    public static User $user;
    public static bool $authenticated = false;

    public static function check()
    {
        return self::$authenticated;
    }

    public static function loginByCredentials($email, $password)
    {
        $user = User::findUserByEmail($email);
        if(!$user) return false;

        $password_matched = Hash::check($password, $user['password']);
        if(!$password_matched) return false;

        self::$user = $user;
        return self::$user;
    }

    public static function loginByToken($token)
    {
        return User::findUserByToken($token);
    }
    
}
