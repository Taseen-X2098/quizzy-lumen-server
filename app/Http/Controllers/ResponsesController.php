<?php

namespace App\Http\Controllers;

use App\helpers\ResponseChecker;
use App\Models\Quiz;
use App\Models\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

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

class ResponsesController extends Controller
{

    public function getQuestion(int $quiz_id, Request $request)
    {
        $quiz = Quiz::getQuizById($quiz_id);
        if ($quiz == null) return response('quiz not found', 404);
        if ($quiz['deleted']) return response('quiz not found', 404);
        if ($quiz['allow_number_of_responses'] == '1') {
            if (Response::exists($quiz_id, $request->get('user_id'))) {
                return response('already done', 400);
            }
        }
        DB::disconnect('mysql');
        return json_encode($quiz);
    }

    public function checkPassword(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'quiz_id' => 'required | integer',
            'password' => 'required'
        ]);
        if ($validation->fails()) return response('Invalid password', 400);
        $passwordIsValid = Response::checkPassword($request->quiz_id, $request->password);
        DB::disconnect('mysql');
        if ($passwordIsValid) {
            return true;
        } else {
            return response('Invalid Password', 400);
        }
    }

    public function setResponse(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'quiz_id' => ['required', 'integer'],
            'response' => ['required', 'json'],
            'extra_infos' => ['required', 'json'],
            'password' => 'present',
            // 'request_time' => 'required | integer'
        ]);
        if ($validation->fails()) return corsResponse($validation->errors()->first(), 400);

        $user_id = $request->get('user_id');

        $answersAndQuestionTypes = Quiz::getAnswersAndQuestionTypesById($request->quiz_id);
        $marks = ResponseChecker::checkResponse(
            responses: $request->response,
            extra_infos: $request->extra_infos,
            password: $request->password,
            answersAndQuestions: $answersAndQuestionTypes,
            quiz_id: $request->quiz_id,
            user_id: $user_id,
            request_time: $request->request_time
        );

        if ($marks['valid'] == false) return corsResponse($marks['msg'], 400);
        Response::setResponse(
            user_id: $user_id,
            quiz_id: $request->quiz_id,
            response: $request->response,
            marks: trim($marks['msg']),
            evaluations: $marks['evaluations'],
            extra_infos: $request->extra_infos
        );
        DB::disconnect('mysql');

        return $marks['msg'];     

    }

    public function previewResult(int $quiz_id, Request $request)
    {
        $user_id = $request->get('user_id');
        $quiz_ended = Quiz::hasEnded($quiz_id);
        if (!$quiz_ended) return response('preview will be available after the exam', 400);
        return Response::getPreviewContent($quiz_id, $user_id);
    }

    public function load(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'ids' => 'required | array'
        ]);
        if($validation->fails()) return response('', 400);
        return Response::load($request->get('user_id'), $request->ids);
    }

    public function loadOne(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'quiz_id' => 'required | integer'
        ]);
        if ($validation->fails()) return response('', 400);
        $examHasEnded = Quiz::hasEnded($request->quiz_id);
        if (!$examHasEnded) return response('', 400);
        return Response::loadOne(
            user_id: $request->get('user_id'),
            quiz_id: $request->quiz_id
        );
    }


    public function loadOneTest()
    {
        return Response::loadOne(user_id: 2, quiz_id: 1);
    }

    public function loadOnePaginate(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'quiz_id' => 'required | integer',
            'last_id' => [
                'present',
                function ($attr, $value, $fail) {
                    if (!in_array(gettype($value), ['integer', 'NULL'], true)) $fail("");
                }
            ],
        ]);
        if ($validation->fails()) return response('', 400);
        return Response::loadOnePaginate(
            user_id: $request->get('user_id'),
            quiz_id: $request->quiz_id,
            last_id: $request->last_id
        );
    }


    public function loadOneDetails(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'quiz_id' => 'required | integer',
            'response_id' => 'required | integer',
        ]);
        if ($validation->fails()) return response('a', 400);
        $valid = Quiz::userHasMadeQuiz($request->get('user_id'), $request->quiz_id);
        if (!$valid) return response('b', 400);
        return response(Response::loadOneDetails($request->response_id))->withHeaders([
            'Content-Type' => 'application/json'
        ]);
    }


    public function evaluate(Request $request)
    {
        $validation = Validator::make($request->all(), [
            'participant_id' => ['required', 'numeric'],
            'quiz_id' => ['required', 'numeric'],
            'evaluation' => ['required', 'json']
        ]);
        if ($validation->fails()) return corsResponse($validation->errors(), 400);

        $user_id = $request->get('user_id');
        $user_has_made_quiz = Quiz::userHasMadeQuiz($user_id, $request->quiz_id);
        if (!$user_has_made_quiz) return corsResponse('not allowed', 400);

        $evaluation = json_decode($request->evaluation, true);
        foreach ($evaluation as $key => $value) {
            if (!is_numeric($key) || gettype($value) !== 'boolean') {
                return corsResponse('invalid evaluation', 400);
            }
        }

        $quiz = Quiz::getQuizByIdForEvaluation($request->quiz_id);
        if ($quiz == null) return response('Oops! something went wrong', 400);

        $questions = json_decode($quiz['questions'], true);
        $question_ids = [];
        $question_marks = [];
        foreach ($questions as $question) {
            $question_ids[] = $question['id'];
            $question_marks[$question['id']] = $question['mark'];
        }

        $previous_mark = Response::getMarks($request->participant_id, $request->quiz_id);
        if ($previous_mark == false) return response('Oops! Something went wrong', 400);

        if (!str_contains($previous_mark, '+')) return corsResponse('invalid marks', 400);
        $previous_mark = (int) $previous_mark;

        $total_mark = array_reduce(
            array_keys($evaluation),
            function ($initial, $current) use ($question_marks, $question_ids) {
                if (!in_array($current, $question_ids)) return $initial;
                return $initial + $question_marks[$current];
            },
            $previous_mark
        );

        $res = Response::evaluate(
            user_id: (int) $request->participant_id,
            quiz_id: (int) $request->quiz_id,
            marks: $total_mark,
            evaluations: $evaluation
        );
        DB::disconnect('mysql');

        if ($res === false) return corsResponse('invalid evaluations', 400);

        return $total_mark;
    }
}
