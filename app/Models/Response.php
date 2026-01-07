<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class Response
{

    public static function load($user_id, $quiz_ids)
    {
        return DB::table('responses')
            ->selectRaw('quizzes.quiz_id, count(responses) as response_count')
            ->join('quizzes', 'quizzes.quiz_id', '=', 'responses.quiz_id')
            ->whereIn('quizzes.quiz_id', $quiz_ids)
            ->where('quizzes.user_id', $user_id)
            ->where('quizzes.deleted', false)
            ->groupBy('quizzes.quiz_id')
            ->get();
    }

    public static function loadOnePaginate($quiz_id, $user_id, $last_id, $limit = 10)
    {
        $query = DB::table('responses')
            ->select('responses.response_id', 'responses.user_id', 'users.name', 'responses.marks', 'responses.extra_infos')
            ->join('users', 'users.id', '=', 'responses.user_id')
            ->join('quizzes', 'quizzes.quiz_id', '=', 'responses.quiz_id')
            ->where('quizzes.user_id', $user_id)
            ->where('quizzes.quiz_id', $quiz_id)
            ->where('quizzes.deleted', false)
            ->orderBy('responses.response_id', 'DESC')
            ->limit($limit);
        if ($last_id == null) {
            return $query->get();
        }
        return $query->where('response_id', '<', $last_id)->get();
    }


    public static function loadOne($quiz_id, $user_id, $last_id = null)
    {

        $query = DB::table('responses')
            ->select('responses.response_id', 'responses.user_id', 'users.name', 'responses.marks', 'responses.extra_infos')
            ->join('users', 'users.id', '=', 'responses.user_id')
            ->join('quizzes', 'quizzes.quiz_id', '=', 'responses.quiz_id')
            ->where('quizzes.user_id', $user_id)
            ->where('quizzes.quiz_id', $quiz_id)
            ->where('quizzes.deleted', false);
        if ($last_id == null) {
            return $query->get();
        }
        return $query->where('response_id', '<', $last_id)->get();
    }

    public static function loadOneDetails($response_id)
    {
        return DB::table('responses')
            ->select('responses.responses')
            ->where('response_id', $response_id)
            ->first()['responses'] ?? '{}';
    }


    public static function getPreviewContent($quiz_id, $user_id)
    {
        return DB::table('responses')
            ->select('evaluations')
            ->where('user_id', $user_id)
            ->where('quiz_id', $quiz_id)
            ->first()['evaluations'] ?? [];
    }

    public static function getMarks($user_id, $quiz_id)
    {
        return DB::table('responses')
            ->select('marks')
            ->where('user_id', $user_id)
            ->where('quiz_id', $quiz_id)
            ->first()['marks'] ?? false;
    }

    public static function checkPassword($quiz_id, $password)
    {
        return DB::table('quizzes')
            ->where('quiz_id', $quiz_id)
            ->where('password', $password)
            ->exists();
    }

    public static function setResponse($user_id, $quiz_id, $response, $marks, $evaluations, $extra_infos)
    {
        DB::table('responses')
            ->upsert([
                'user_id' => $user_id,
                'quiz_id' => $quiz_id,
                'responses' => $response,
                'marks' => $marks,
                'evaluations' => json_encode($evaluations),
                'extra_infos' => $extra_infos,
            ], ['quiz_id', 'user_id'], ['responses', 'marks', 'evaluations', 'extra_infos']);
    }

    public static function evaluate(int $user_id, int $quiz_id, int $marks, array $evaluations)
    {
        $prev_evaluations = DB::table('responses')
            ->select('evaluations')
            ->where('user_id', $user_id)
            ->where('quiz_id', $quiz_id)
            ->first() ?? false;
        if ($prev_evaluations === false) return false;

        foreach ($evaluations as $id => $correct) {
            $prev_evaluations[$id]['Correct'] = $correct;
        }
        DB::table('responses')
            ->where('user_id', $user_id)
            ->where('quiz_id', $quiz_id)
            ->update(['marks' => $marks, 'evaluations' => json_encode($prev_evaluations)]);
    }

    public static function exists(int $quiz_id, int $user_id)
    {
        return DB::table('responses')
            ->where('quiz_id', $quiz_id)
            ->where('user_id', $user_id)
            ->exists();
    }
}
