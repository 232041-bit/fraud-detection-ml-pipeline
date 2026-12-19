<?php

declare(strict_types=1);

namespace App;

use App\Service\CurlMlClient;

final class Bootstrap
{
    public static function fromEnvironment(): Application
    {
        $config = Config::fromEnvironment();
        $pdo = Database::connect($config->dbPath);
        $ml = new CurlMlClient($config->mlServiceUrl, $config->mlTimeout);

        return new Application($config, $pdo, $ml);
    }
}
