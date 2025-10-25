<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: ThinkPHP Team
// +----------------------------------------------------------------------

require __DIR__ . '/../vendor/autoload.php';

$app = new think\App();

$http = $app->http;

$response = $http->run();
$response->send();

$http->end($response);
