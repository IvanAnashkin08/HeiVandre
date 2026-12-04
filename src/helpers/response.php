<?php
namespace Helpers;

class Response
{
    
    public static function success($data = [], string $message = 'OK', int $status = 200): void
    {
        
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status); 
        
        
        echo json_encode([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit; 
    }

    
    public static function error(string $message, int $status = 400, $errors = []): void
    {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);
        
        $response = ['status' => 'error', 'message' => $message];
        if (!empty($errors)) {
            $response['errors'] = $errors; 
        }
        
        echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}