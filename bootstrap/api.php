<?php

/** @var \Laravel\Lumen\Routing\Router $router */

use Illuminate\Http\Request;

$router->post('/', function (Request $request) { 
    $request->request->add(json_decode($request->getContent(), true));
    return response()->json($request->all());
});

$router->post('/get-reset/{email}/{token}', fn () => 5);

$router->group(['middleware' => ['auth']], function () use ($router) {
    $router->post('/get-user-data', 'UserController@get');
    $router->post('/get-more-status/{last_id}', 'UserController@getMoreStatus');
    $router->post('/get-quiz/{quiz_id}', 'ResponsesController@getQuestion'); 
    $router->post('/quiz/check-password', 'ResponsesController@checkPassword');
    $router->post('/quiz/response', 'ResponsesController@setResponse');
    $router->post('/get-preview-result/{quiz_id}/', 'ResponsesController@previewResult');
    $router->post('/get-quizzes', 'QuizController@getAllMade'); 
    $router->post('/post-quizzes', 'QuizController@add');
    $router->post('/put-quizzes', 'QuizController@save');
    $router->post('/patch-quizzes', 'QuizController@publish');
    $router->post('/delete-quizzes', 'QuizController@delete');

    $router->post('/get-quizzes/responses', 'ResponsesController@load');
    $router->post('/get-quizzes/responses/one', 'ResponsesController@loadOnePaginate');
    $router->post('/get-quizzes/responses/all', 'ResponsesController@loadOne');
    $router->post('/get-quizzes/responses/all-test', 'ResponsesController@loadOneTest');
    $router->post('/get-quizzes/response-details', 'ResponsesController@loadOneDetails');
    $router->post('/quiz/response/evaluate', 'ResponsesController@evaluate');
});

$router->post('/forgot-password', 'UserController@forgotPassword');
$router->post('/get-reset-password/{email}/{token}', fn () => '5');
$router->post('/reset-password', 'UserController@resetPassword');

$router->post('/login', 'UserController@login');
$router->post('/register', 'UserController@register');
$router->post('/google', 'UserController@signInWithGoogle');