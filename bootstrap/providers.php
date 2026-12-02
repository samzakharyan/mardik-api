<?php

use App\Core\Providers\CoreServiceProvider;
use App\Modules\Auth\Providers\AuthServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    AuthServiceProvider::class,
];
