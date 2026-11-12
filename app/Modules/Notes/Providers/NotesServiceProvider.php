<?php

namespace App\Modules\Notes\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class NotesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $modulePath = dirname(__DIR__);

        $this->loadMigrationsFrom($modulePath.'/database/migrations');
        $this->loadRoutesFrom($modulePath.'/routes.php');
        $this->loadViewsFrom($modulePath.'/resources/views', 'notes');

        Livewire::addNamespace('notes', viewPath: $modulePath.'/resources/views');
        Blade::anonymousComponentPath($modulePath.'/resources/views/components', 'notes');
    }
}
