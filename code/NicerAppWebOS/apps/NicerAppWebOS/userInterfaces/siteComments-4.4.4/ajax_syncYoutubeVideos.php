<?php
require_once(__DIR__ . '/../../../../boot.php');
require_once(__DIR__ . '/class.naYoutubeVideos.php');
header('Content-Type: application/json; charset=utf-8');
try {
    $root = str_replace('\\/', '/', (string)($_POST['rootItemJSON'] ?? ''));
    echo json_encode((new naYoutubeVideos())->sync($root), JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('ajax_syncYoutubeVideos: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        //'error' => get_class($e) . ': ' . $e->getMessage(),
        //'at'    => $e->getFile() . ':' . $e->getLine(),
    ]);
}
