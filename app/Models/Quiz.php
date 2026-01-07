<?php

namespace App\Models;

use DateTime;
use DateTimeZone;
use Illuminate\Support\Facades\DB;

class Quiz
{
    public static function getQuizById($quiz_id)
    {
        $current_date = new DateTime('now', new DateTimeZone('UTC'));
        $current_timestamp = $current_date->getTimestamp();
        return DB::table('quizzes')
            ->select(
                'quiz_id',
                'deleted',
                'title',
                'logo',
                'has_logo',
                'description',
                'questions',
                'total_mark',
                'theme_color',
                'allow_number_of_responses',
                'last_submission_time',
                'require_extra_info',
                'extra_infos',
                'require_password',
            )
            ->where('quiz_id', $quiz_id)
            ->where('published', true)
            ->where(function ($query) use ($current_timestamp) {
                $query
                    ->where('last_submission_time', '>', $current_timestamp)
                    ->orWhere('last_submission_time', null);
            })
            ->first();
    }

    public static function getQuizByIdForEvaluation($quiz_id)
    {
        return DB::table('quizzes')
            ->select('questions')
            ->where('quiz_id', $quiz_id)
            ->where('published', true)
            ->first();
    }


    public static function userHasMadeQuiz($user_id, $quiz_id)
    {
        return DB::table('quizzes')
            ->where('user_id', $user_id)
            ->where('quiz_id', $quiz_id)
            ->exists();
    }


    public static function getAnswersAndQuestionTypesById($quiz_id)
    {
        return DB::table('quizzes')
            ->select(
                'questions',
                'answers',
                'last_submission_time',
                'allow_number_of_responses',
                'extra_infos',
                'require_extra_info',
                'require_password',
                'password',
            )
            ->where('quiz_id', $quiz_id)
            ->where('published', true)
            ->first();
    }

    public static function getAllMade($user_id, int | null $last_id)
    {
        $query = DB::table('users')
            ->select('quizzes.*')
            ->join('quizzes', 'users.id', '=', 'quizzes.user_id')
            ->where('users.id', $user_id)
            ->where('deleted', false)
            ->orderBy('quizzes.quiz_id', 'DESC')
            ->limit(10);
        if ($last_id == null) {
            $data = $query->get();
        } else {
            $data = $query->where('quizzes.quiz_id', '<', $last_id)->get();
        }

        return json_encode($data);
    }


    public static function add(
        $user_id,
        $title,
        $description,
        $questions,
        $answers,
        $total_mark,
        $theme_color,
        $allow_number_of_responses,
        $last_submission_time,
        $require_extra_info,
        $extra_infos,
        $require_password,
        $password,
        $has_logo,
        $logo
    ) {
        $data = DB::table('quizzes')->insertGetId([
            'user_id' => $user_id,
            'title' => $title,
            'description' => $description,
            'questions' => $questions,
            'answers' => $answers,
            'total_mark' => $total_mark,
            'theme_color' => $theme_color,
            'allow_number_of_responses' => $allow_number_of_responses,
            'last_submission_time' => $last_submission_time,
            'extra_infos' => $extra_infos,
            'require_extra_info' => $require_extra_info,
            'require_password' => $require_password,
            'password' => trim($password),
            'has_logo' => $has_logo,
            'logo' => $logo
        ], 'quiz_id');
        return json_encode($data);
    }

    public static function saveChanges(
        $user_id,
        $quiz_id,
        $title,
        $description,
        $questions,
        $answers,
        $total_mark,
        $theme_color,
        $allow_number_of_responses,
        $last_submission_time,
        $require_extra_info,
        $extra_infos,
        $require_password,
        $password,
        $has_logo,
        $logo
    ) {
        DB::table('quizzes')
            ->where('user_id', $user_id)
            ->where('quiz_id', $quiz_id)
            ->update([
                'title' => $title,
                'description' => $description,
                'questions' => $questions,
                'answers' => $answers,
                'total_mark' => $total_mark,
                'theme_color' => $theme_color,
                'allow_number_of_responses' => $allow_number_of_responses,
                'last_submission_time' => $last_submission_time,
                'require_extra_info' => $require_extra_info,
                'extra_infos' => $extra_infos,
                'require_password' => $require_password,
                'password' => trim($password),
                'has_logo' => $has_logo,
                'logo' => $logo
            ]);
    }

    public static function publish($user_id, $quiz_id)
    {
        $publishedAt = (new \DateTime('now', new \DateTimeZone('UTC')))->getTimestamp();
        DB::table('quizzes')->where('user_id', $user_id)
            ->where('quiz_id', $quiz_id)
            ->update(['published' => true, 'published_at' => $publishedAt]);
        return json_encode($publishedAt);
    }

    public static function remove($user_id, $quiz_id)
    {
        DB::table('quizzes')->where('user_id', $user_id)
            ->where('quiz_id', $quiz_id)
            ->delete();
    }

    public static function hasEnded($quiz_id)
    {
        $current_date = new DateTime('now', new DateTimeZone('UTC'));
        $current_timestamp = $current_date->getTimestamp();

        return DB::table('quizzes')
            ->where('quiz_id', $quiz_id)
            ->where(function ($query) use($current_timestamp){
                $query
                    ->where('last_submission_time', '<', $current_timestamp)
                    ->orWhere('last_submission_time', null);
            })
            ->exists();
    }

    public static function softDelete($quiz_id)
    {
        DB::table('quizzes')
            ->where('quiz_id', $quiz_id)
            ->update(['deleted' => true]);
    }
}
