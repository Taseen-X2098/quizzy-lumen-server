<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class User
{

    public static function add(string $name, string $email, string $password, string $remember_token)
    {
        return DB::table('users')->insertGetId([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'remember_token' => $remember_token
        ]);
    }

    public static function exists(string $email): bool
    {
        return DB::table('users')->where('email', $email)->exists();
    }

    public static function getUserId($token)
    {
        return DB::table('users')
            ->select('id')
            ->where('remember_token', $token)
            ->first()['id'] ?? null;
    }

    public static function getResults(int $user_id, int | null $last_id = null)
    {
        $current_date = new \DateTime('now', new \DateTimeZone('UTC'));
        $current_timestamp = $current_date->getTimestamp();
        $query = DB::table('responses')
            ->where('responses.user_id', $user_id)
            ->selectRaw("
                quizzes.title, 
                quizzes.quiz_id, 
                case 
                    when 
                        quizzes.last_submission_time < $current_timestamp 
                            or 
                        quizzes.last_submission_time is null
                    then responses.marks
                    else '?'
                end as marks, 
                responses.response_id
            ")
            ->leftJoin('quizzes', 'quizzes.quiz_id', '=', 'responses.quiz_id')
            ->orderBy('responses.response_id', 'desc')
            ->limit(10);
        if ($last_id === null) {
            return $query->get();
        } else {
            return $query
                ->where('responses.response_id', '<', $last_id)
                ->get();
        }
    }

    public static function findUserByEmail(string $email)
    {
        $userData = DB::table('users')
            ->where('email', $email)
            ->select("id", "name", "email", "remember_token", 'email')
            ->first();
        if ($userData == null) return null;
        $userData['status'] = self::getResults($userData['id']);
        return $userData;
    }

    public static function findUserById(string $id)
    {
        $userData = DB::table('users')
            ->where('id', $id)
            ->select("id", "name", "email", "remember_token", 'email')
            ->first();
        if ($userData == null) return null;
        $userData['status'] = self::getResults($userData['id']);
        return $userData;
    }

    public static function findUserByEmailForLogin(string $email)
    {
        $userData = DB::table('users')
            ->where('email', $email)
            ->select("id", "name", "email", "remember_token", 'email', 'password')
            ->first();
        if ($userData == null) return null;
        $userData['status'] = self::getResults($userData['id']);
        return $userData;
    }

    public static function findUserByToken($token)
    {
        $userData = DB::table('users')
            ->where('remember_token', $token)
            ->select("id", "name", "email", "remember_token")
            ->first();
        if ($userData == null) return null;
        $userData['status'] = self::getResults($userData['id']);
        return $userData;
    }


    public static function setNewPassword($email, $password)
    {
        DB::table('users')->where('email', $email)
            ->update(['password' => $password]);
    }

    public static function setRememberToken($email, $remember_token)
    {
        DB::table('users')->where('email', $email)
            ->update(['remember_token' => $remember_token]);
    }

    public static function registerOrSignInReturningInfo($name, $email, $password, $remember_token)
    {
        $data = self::findUserByEmail($email);

        if ($data != null) return $data;

        static::add(
            name: $name,
            email: $email,
            password: $password,
            remember_token: $remember_token
        );
        $data = static::findUserByEmail($email);
        return $data;
    }

    public static function test()
    {
        DB::setFetchMode(\PDO::FETCH_ASSOC)->table('users')->get();
    }
}
