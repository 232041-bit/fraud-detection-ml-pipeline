<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Bootstrap;
use App\Http\Request;

$app = Bootstrap::fromEnvironment();
$app->handle(Request::fromGlobals())->send();
