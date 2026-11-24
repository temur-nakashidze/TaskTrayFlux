<?php

namespace App\Modules\Shared\Tagging\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class TaggingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $modulePath = dirname(__DIR__);

        $this->loadMigrationsFrom($modulePath.'/Database/Migrations');
        $this->loadViewsFrom($modulePath.'/resources/views', 'tagging');

        Livewire::addNamespace('tagging', viewPath: $modulePath.'/resources/views');
        Blade::anonymousComponentPath($modulePath.'/resources/views/components', 'tagging');
    }
}
