<?php

namespace App\Simulation\Stages;

use App\Enums\AppState;
use App\Enums\ServiceType;
use App\Enums\StageKey;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;

class ApplicationStage extends BaseStage
{
    public function key(): StageKey
    {
        return StageKey::Application;
    }

    public function checks(): string
    {
        return 'Does the application answer with a healthy 200 response?';
    }

    public function run(PipelineContext $context): StageResult
    {
        $vhost = $context->virtualHost;
        $root = $vhost->documentRoot;
        $path = parse_url($context->request->path, PHP_URL_PATH) ?: '/';
        $get = "> GET {$context->request->path} HTTP/1.1\n> Host: {$context->request->host}\n";

        $phpDown = $vhost->usesPhp && ! $context->server->service(ServiceType::PhpFpm)?->isRunning();

        [$status, $reason, $log, $explanation, $fix] = match (true) {
            $vhost->appState === AppState::Forbidden => [403, 'Forbidden', "directory index of \"{$root}/\" is forbidden", 'The web server is not allowed to serve the folder: there is no index file it can read.', 'In the Web panel, set the document root condition to healthy (fix the index file and permissions).'],
            $vhost->appState === AppState::NotFound => [404, 'Not Found', "\"{$root}/index.html\" is not found (2: No such file or directory)", 'The virtual host points at a folder that does not contain the page.', 'In the Web panel, deploy the files so the document root is healthy.'],
            $phpDown => [502, 'Bad Gateway', 'connect() to unix:/run/php/php-fpm.sock failed (111: Connection refused)', 'The web server passes the request to PHP-FPM, but PHP-FPM is not running.', 'Start php-fpm in the Server panel.'],
            $vhost->appState === AppState::ServerError => [500, 'Internal Server Error', 'PHP Fatal error: Uncaught Error in index.php', 'The application crashed while handling the request.', 'In the Web panel, fix the application so the document root is healthy.'],
            $path !== '/' => [404, 'Not Found', "open() \"{$root}{$path}\" failed (2: No such file or directory)", "There is no file at {$path}.", 'Request the home page, /.'],
            default => [200, 'OK', null, null, null],
        };

        $context->httpStatus = $status;
        $found = $get."< HTTP/1.1 {$status} {$reason}".($log ? "\n\n# error.log\n[error] {$log}" : '');

        if ($status === 200) {
            return $this->pass($found, 'The site answered 200 OK. The request made it all the way.');
        }

        return $this->fail($found, $explanation, [
            "Every earlier stage worked. Read the status code: {$status}.",
            'The error log line tells you what the server tripped over.',
            $fix,
        ]);
    }
}
