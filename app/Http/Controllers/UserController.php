<?php

namespace App\Http\Controllers;

use DateTime;
use DateTimeZone;
use Google_Client;
use App\helpers\TokenMaker;
use App\Mail\ForgotPassword;
use App\Models\User;
use App\Models\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

function corsResponse($body, $status = 200, $headers = ['Access-Control-Allow-Origin' => '*'])
{
    return response($body, $status, $headers);
}

function json($body, $status = 200)
{
    return response()->json($body, $status);
}

function dump($data)
{
    $file = fopen('dump.json', 'w');
    fwrite($file, json_encode($data));
    fclose($file);
}

class UserController extends Controller
{
    const PASSWORD_REGEX = '/^.*(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[`~!@#$%^*?&]){8,}.*$/';

    public function get(Request $request)
    {
        $data = User::findUserById($request->get('user_id'));
        DB::disconnect('mysql');

        return $data;
    }

    public function getMoreStatus(int $last_id, Request $request)
    {
        $results = User::getResults($request->get('user_id'), $last_id);
        DB::disconnect('mysql');
        return $results;
    }

    public function login(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required']
        ]);
        if ($validation->fails()) return json($validation->errors()->first(), 400);

        $user = null;
        $f = function () use ($request, &$user, &$f) {
            try {
                $user = User::findUserByEmailForLogin($request->email);
            } catch (\PDOException $e) {
                if ($e->getCode() == 1226) {
                    sleep(2);
                    $f();
                }
            }
        };
        $f();
        // $user = User::findUserByEmailForLogin($request->email);
        if (!$user) return response('account with that email doesn\'t exist', 400);

        $password_matched = Hash::check($request->password, $user['password']);
        if (!$password_matched) return response('wrong password', 400);

        $user['remember_token'] = TokenMaker::make();
        User::setRememberToken($request->email, $user['remember_token']);
        DB::disconnect('mysql');

        unset($user['password']);
        return $user;
    }

    public function register(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'name' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'regex:' . self::PASSWORD_REGEX]
        ]);
        if ($validation->fails()) return json($validation->errors()->first(), 400);

        $userExists = null;
        $f = function () use ($request, &$userExists, &$f) {
            try {
                $userExists = User::exists($request->email);
            } catch (\PDOException $e) {
                if ($e->getCode() == 1226) {
                    sleep(2);
                    $f();
                }
            }
        };
        $f();

        // $userExists = User::exists($request->email);
        if ($userExists) return json('account with that email already exists', 401);

        $token = TokenMaker::make();

        $id = User::add(
            name: $request->name,
            email: $request->email,
            password: Hash::make($request->password),
            remember_token: $token
        );
        DB::disconnect('mysql');

        return ['remember_token' => $token, 'id' => $id];
    }

    public function forgotPassword(Request $request)
    {
        $validation = Validator::make($request->all(), ['email' => ['required', 'email']]);
        if ($validation->fails()) return corsResponse('must provide email');
        $token = TokenMaker::make();
        $currentTimestamp = (new DateTime('now', new DateTimeZone('UTC')))->getTimestamp();
        $expiredTimestamp = $currentTimestamp + (60 * 10);
        $url = "https://quizmade.com/api/reset-password/{$request->email}/{$token}"; // url() function

        Mail::send(new ForgotPassword($url, $request->email));

        $f = function () use ($request, &$f) {
            try {
                PasswordReset::deleteOldOrThisEmail($request->email);
            } catch (\PDOException $e) {
                if ($e->getCode() == 1226) {
                    sleep(2);
                    $f();
                }
            }
        };
        $f();
        // PasswordReset::deleteOldOrThisEmail($request->email);
        PasswordReset::add($request->email, $token, $expiredTimestamp);
        DB::disconnect('mysql');
    }

    public function resetPassword(Request $request)
    {
        $this->validate($request, [
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required',  'string', 'regex:' . self::PASSWORD_REGEX]
        ]);


        $expiration_timestamp = null;
        $f = function () use ($request, &$expiration_timestamp, &$f) {
            try {
                $expiration_timestamp = PasswordReset::get($request->email, $request->token);
            } catch (\PDOException $e) {
                if ($e->getCode() == 1226) {
                    sleep(2);
                    $f();
                }
            }
        };
        $f();
        // $expiration_timestamp = PasswordReset::get($request->email, $request->token);

        if ($expiration_timestamp === []) return json("token has expired", 400);
        $expiration_timestamp = $expiration_timestamp[0];

        $currentTimestamp = (new DateTime('now', new DateTimezone('UTC')))->getTimestamp();
        $expired = $currentTimestamp > $expiration_timestamp;

        if ($expired) {
            DB::disconnect('mysql');
            return response('token expired', 419);
        } else {
            User::setNewPassword($request->email, Hash::make($request->password));
            $user = User::findUserByEmail($request->email);
            unset($user['password']);
            DB::disconnect('mysql');
            return $user;
        }
    }

    public function signInWithGoogle(Request $request)
    {
        $this->validate($request, ['idToken' => ['required']]);

        $client = new Google_Client(['CLIENT_ID' => env('GOOGLE_CLIENT_ID')]);
        $payload = $client->verifyIdToken($request->idToken);
        if (!$payload) return json('invalid token', 400);

        ['name' => $name,  'email' => $email] = $payload;

        $password = bin2hex(random_bytes(80));
        $remember_token = TokenMaker::make();
        
        $result = null;
        $f = function () use (&$result, &$f, $name, $email, $password, $remember_token) {
            try {
                $result = User::registerOrSignInReturningInfo(
                    name: $name,
                    email: $email,
                    password: $password,
                    remember_token: $remember_token
                );
            } catch (\PDOException $e) {
                if ($e->getCode() == 1226) {
                    sleep(2);
                    $f();
                }
            }
        };
        $f();
        // $result = User::registerOrSignInReturningInfo(
        //     name: $name,
        //     email: $email,
        //     password: $password,
        //     remember_token: $remember_token
        // );
        DB::disconnect('mysql');

        return $result;
    }
}
