<?php
declare(strict_types=1);
require_once __DIR__ . '/core.php';
date_default_timezone_set('America/Sao_Paulo');
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
session_name('rc_admin');
session_set_cookie_params(['lifetime'=>0,'path'=>'/adm/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Strict']);
session_start();
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
header('X-Robots-Tag: noindex, nofollow, noarchive');
set_exception_handler(function(Throwable $ex) {
    error_log('Rodriguez contratos: ' . get_class($ex) . ': ' . $ex->getMessage());
    http_response_code(500);
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Serviço indisponível</title><h1>Não foi possível concluir agora.</h1><p>Tente novamente. Se o problema persistir, avise o responsável pelo site.</p></html>';
});
