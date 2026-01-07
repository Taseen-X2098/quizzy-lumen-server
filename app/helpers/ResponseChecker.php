<?php

namespace App\helpers;

use App\Models\Response;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Validator;

function dump($data)
{
	$file = fopen('dump.json', 'w');
	fwrite($file, json_encode($data));
	fclose($file);
}

class ResponseChecker
{
	public static function parseAnswersAndQuestions($answersAndQuestions)
	{
		return [
			'answers' => json_decode($answersAndQuestions['answers'], true),
			'questions' => json_decode($answersAndQuestions['questions'], true),
			'last_submission_time' => $answersAndQuestions['last_submission_time'],
			'allow_number_of_responses' => $answersAndQuestions['allow_number_of_responses'],
			'require_extra_info' => $answersAndQuestions['require_extra_info'],
			'extra_infos' => json_decode($answersAndQuestions['extra_infos'], true),
			'require_password' => $answersAndQuestions['require_password'],
			'password' => $answersAndQuestions['password']
		];
	}

	public static function result($valid, $msg)
	{
		return ['valid' => $valid, 'msg' => (string) $msg];
	}

	public static function checkResponse($responses, $extra_infos, $password, $answersAndQuestions, $quiz_id, $user_id, $request_time)
	{
		$responses = json_decode($responses, true);
		$extra_infos = json_decode($extra_infos, true);
		[
			'answers' => $answers,
			'questions' => $questions,
			'last_submission_time' => $last_submission_time,
			'allow_number_of_responses' => $allow_number_of_responses,
			'require_extra_info' => $require_extra_info,
			'extra_infos' => $extra_infos_from_question,
			'require_password' => $require_password,
			'password' => $password_from_questions
		]
			= self::parseAnswersAndQuestions($answersAndQuestions);

		if ($last_submission_time != null) {
			$current_date = new \DateTime('now', new \DateTimeZone('UTC'));
			$current_timestamp = $current_date->getTimestamp();
			if($current_timestamp - $request_time <= 60 && $current_timestamp - $request_time > 0) {
			    $current_timestamp = $request_time;
			}

			if ($last_submission_time < $current_timestamp) return self::result(false, 'Time expired');
		}

		if ($allow_number_of_responses == '1') {
			if (Response::exists($quiz_id, $user_id)) {
				return self::result(false, 'Examiner disabled multiple submission');
			}
		}

		if ($require_password) {
			if (trim($password) !== $password_from_questions) {
				return self::result(false, 'Wrong password');
			}
		}

		if ($require_extra_info) {
			foreach ($extra_infos_from_question as $info) {
				if (
					!array_key_exists($info, $extra_infos) ||
					(!in_array(gettype($extra_infos[$info]), ['string', 'integer', 'double']) ||
						@$extra_infos[$info] == '')
				) {
					return self::result(false, 'Required information not filled');
				}
			}
		}

		$evaluations = [];

		[$total_mark, $mark_extension] = [0, ''];

		foreach ($questions as $q) {
			$q_id = $q['id'];
			$type = $q['type'] ?? false;
			$answer_val = $answers[$q_id] ?? '';
			$response = $responses[$q_id] ?? '';

			if ($type === false) return self::result(false, 'Invalid submission');

			$answer_is_correct = trim($response) == trim($answer_val);
			if ($type !== 'Big question' && $answer_is_correct) {
				$total_mark += $q['mark'];
			} else if ($type == 'Big question') {
				$mark_extension = "+";
			}

			$evaluations[$q_id]['Question'] = $q['question'];
			$evaluations[$q_id]['type'] = $type;
			$evaluations[$q_id]['Your answer'] = $response;
			$evaluations[$q_id]['Full mark'] = $q['mark'];

			if ($type !== 'Big question') {
				$evaluations[$q_id]['Correct'] = $answer_is_correct;
				$evaluations[$q_id]['Correct answer'] = $answer_val;
			} else {
				$evaluations[$q_id]['Correct'] = $answer_is_correct;
			}
		}

		$result = self::result(true, $total_mark . $mark_extension);
		$result['evaluations'] = $evaluations;
		return $result;
	}

	public static function validate_base64($base64data)
	{
		if (strpos($base64data, ';base64') !== false) {
			$base64data = explode(';', $base64data)[1];
			$base64data = explode(',', $base64data)[1];
		}
		$decoded = base64_decode($base64data, true);
		if ($decoded === false) return false;

		$tmpFile = tempnam(sys_get_temp_dir(), 'img');
		file_put_contents($tmpFile, $decoded);

		$validation = Validator::make(
			['file' => new File($tmpFile)],
			['file' => 'mimes:png,jpeg,jpg,gif']
		);

		return !$validation->fails();
	}
}
