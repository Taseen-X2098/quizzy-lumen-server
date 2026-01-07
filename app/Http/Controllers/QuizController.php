<?php

namespace App\Http\Controllers;

use App\helpers\ResponseChecker;
use App\Models\Quiz;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

function corsResponse($body, $status = 200, $headers = ['Access-Control-Allow-Origin' => '*'])
{
    return response($body, $status, $headers);
}

function dump($data)
{
    $file = fopen('dump.json', 'w');
    fwrite($file, json_encode($data));
    fclose($file);
}

class QuizController extends Controller
{
    public function getAllMade(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'last_id' =>  [
                'present',
                function ($attr, $value, $fail) {
                    if (!in_array(gettype($value), ['integer', 'NULL'], true)) $fail("invalid $attr");
                }
            ]
        ]);
        if($validation->fails()) return corsResponse('last_id not provided', 400);
        return Quiz::getAllMade($request->get('user_id'), $request->last_id);
    }

    public function add(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'title' => ['required', 'string'],
            'description' => 'present',
            'questions' => ['required', 'json'],
            'answers' => ['required', 'json'],
            'total_mark' => ['required', 'integer'],
            'theme_color' =>  ['required', 'string'],
            'allow_number_of_responses' =>  ['required', 'in:1,1+'],
            'last_submission_time' =>  [
                'present',
                function ($attr, $value, $fail) {
                    if (!in_array(gettype($value), ['integer', 'NULL'], true)) $fail("invalid date");
                }
            ],
            'require_extra_info' => ['required', 'boolean'],
            'extra_infos' => ['required', 'json'],
            'require_password' => ['required', 'boolean'],
            'password' => 'present',
            'has_logo' => 'boolean',
            'logo' => [
                'present',
                function ($attr, $value, $fail) {
                    $type = gettype($value);
                    if ($type == 'string') {
                        if (!ResponseChecker::validate_base64($value)) $fail("invalid " . $attr . "");
                    } elseif ($type !== 'NULL') {
                        $fail("invalid " . $attr . "");
                    }
                }
            ]
        ]);
        if ($validation->fails()) return corsResponse($validation->errors(), 400);

        $all_question_are_valid = $this->areValidQuestions($request->questions);
        $user_id = $request->get('user_id');
        if ($all_question_are_valid) {
            return Quiz::add(
                user_id: $user_id,
                answers: $request->answers,
                title: trim($request->title),
                description: trim($request->description),
                questions: $request->questions,
                total_mark: $request->total_mark,
                theme_color: $request->theme_color,
                last_submission_time: $request->last_submission_time,
                allow_number_of_responses: $request->allow_number_of_responses,
                require_extra_info: $request->require_extra_info,
                extra_infos: $request->extra_infos,
                require_password: $request->require_password,
                password: $request->password,
                has_logo: $request->has_logo,
                logo: $request->logo
            );
        } else {
            return corsResponse('invalid question', 400);
        }
    }

    public function areValidQuestions($questions)
    {
        $questions = json_decode($questions, true);
        $validation = array_map(fn ($q) => $this->isValidQuestion($q), $questions);
        $result = array_reduce($validation, fn ($carry, $initial) => $carry && $initial, true);
        return $result;
    }

    public function isValidQuestion($question)
    {
        $validation = Validator::make($question, [
            "id" => ["required"],
            "type" => ["required", Rule::in(["MCQ", "Short question", "Big question"])],
            "question" => ["present", "string"],
            "mark" => ['present', "integer"],
            "options" => ['nullable', 'array'],
            "required" => ["required", "boolean"],
            "img" => [
                'present',
                function ($attr, $value, $fail) {
                    $type = gettype($value);
                    if ($type == 'string') {
                        if (!ResponseChecker::validate_base64($value)) $fail("invalid " . $attr . "");
                    } elseif ($type !== 'NULL') {
                        $fail("invalid " . $attr . "");
                    }
                }
            ],
        ]);

        return !$validation->fails();
    }

    public function save(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'id' => ['required', 'integer'],
            'title' => ['required', 'string'],
            'description' => 'present',
            'questions' => ['required', 'json'],
            'answers' => ['required', 'json'],
            'total_mark' => ['required', 'integer'],
            'theme_color' =>  ['required', 'string'],
            'allow_number_of_responses' =>  ['required', 'in:1,1+'],
            'last_submission_time' =>  [
                'present',
                function ($attr, $value, $fail) {
                    if (!in_array(gettype($value), ['integer', 'NULL'], true)) $fail("invalid date");
                }
            ],
            'require_extra_info' => ['required', 'boolean'],
            'extra_infos' => ['required', 'json'],
            'require_password' => ['required', 'boolean'],
            'password' => 'present',
            'has_logo' => 'boolean',
            'logo' => [
                'present',
                function ($attr, $value, $fail) {
                    $type = gettype($value);
                    if ($type == 'string') {
                        if (!ResponseChecker::validate_base64($value)) $fail("invalid " . $attr . "");
                    } elseif ($type !== 'NULL') {
                        $fail("invalid " . $attr . "");
                    }
                }
            ]
        ]);
        if ($validation->fails()) return corsResponse($validation->errors(), 401);

        $user_id = $request->get('user_id');
        return Quiz::saveChanges(
            user_id: $user_id,
            quiz_id: $request->id,
            answers: $request->answers,
            title: trim($request->title),
            description: trim($request->description),
            questions: $request->questions,
            total_mark: $request->total_mark,
            theme_color: $request->theme_color,
            last_submission_time: $request->last_submission_time,
            allow_number_of_responses: $request->allow_number_of_responses,
            extra_infos: $request->extra_infos,
            require_extra_info: $request->require_extra_info,
            require_password: $request->require_password,
            password: $request->password,
            has_logo: $request->has_logo,
            logo: $request->logo
        );
    }

    public function publish(Request $request)
    {
        $validation = Validator::make($request->all(), ['quiz_id' => ['required']]);
        if ($validation->fails()) return corsResponse($validation->errors(), 401);

        $user_id = $request->get('user_id');
        return Quiz::publish(
            user_id: $user_id,
            quiz_id: $request->quiz_id
        );
    }

    public function delete(Request $request)
    {
        $validation = Validator::make($request->all(), ['quiz_id' => ['required']]);
        if ($validation->fails()) return corsResponse($validation->errors(), 401);

        $user_id = $request->get('user_id');
        try {
            return Quiz::remove(
                user_id: $user_id,
                quiz_id: $request->quiz_id
            );
        } catch (\Exception $e) {
            return Quiz::softDelete($request->quiz_id);
        }
    }
}
