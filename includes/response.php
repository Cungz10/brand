<?php
if (!defined('APP_PATH')) {
    die('Direct access not permitted');
}

class Response {
    public static function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    public static function success($data = null, $message = null) {
        $response = ['success' => true];
        if ($data !== null) $response['data'] = $data;
        if ($message !== null) $response['message'] = $message;
        self::json($response);
    }

    public static function error($message, $statusCode = 400, $errors = null) {
        $response = [
            'success' => false,
            'message' => $message
        ];
        if ($errors !== null) $response['errors'] = $errors;
        self::json($response, $statusCode);
    }

    public static function unauthorized($message = 'Unauthorized access') {
        self::error($message, 401);
    }

    public static function forbidden($message = 'Access forbidden') {
        self::error($message, 403);
    }

    public static function notFound($message = 'Resource not found') {
        self::error($message, 404);
    }

    public static function validation($errors) {
        self::error('Validation failed', 422, $errors);
    }

    public static function tooManyRequests($message = 'Too many requests') {
        self::error($message, 429);
    }

    public static function serverError($message = 'Internal server error') {
        self::error($message, 500);
    }
}
