<?php

namespace App\Helpers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApiResponse
{
    public static function rollback($error, $message = 'Oops! Process not completed')
    {
        DB::rollBack();

        self::throw($error, $message);
    }

    public static function notFound($message = 'Resource not found')
    {
        return response()->json(['success' => false, 'message' => $message], 404);
    }

    public static function throw($error, $message = 'Sorry, something went wrong', $code = 500)
    {
        Log::error($error);

        throw new HttpResponseException(response()->json(['message' => $message], $code));
    }

    public static function sendResponse($result, $message = null, $code = 200, $rawResponse = false)
    {
        if ($rawResponse) {
            return response()->json($result, $code);
        }

        $response = [
            'success' => true,
            'data' => $result,
        ];

        if (! empty($message)) {
            $response['message'] = $message;
        }

        return response()->json($response, $code);
    }

    public static function success($data, $message = null, $code = 200)
    {
        return self::sendResponse($data, $message, $code);
    }

    public static function error($message, $code = 500, $data = null)
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        return response()->json($response, $code);
    }
}
