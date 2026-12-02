<?php

use App\Core\Providers\CoreServiceProvider;
use App\Modules\Auth\Providers\AuthServiceProvider;
use App\Modules\Profile\Providers\ProfileServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    AuthServiceProvider::class,
    ProfileServiceProvider::class,
];
