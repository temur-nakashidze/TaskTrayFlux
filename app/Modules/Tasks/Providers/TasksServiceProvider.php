<?php

namespace App\Modules\Tasks\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class TasksServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $modulePath = dirname(__DIR__);

        $this->mergeConfigFrom($modulePath.'/config/projects.php', 'projects');
        $this->mergeConfigFrom($modulePath.'/config/workbench.php', 'workbench');
        $this->loadMigrationsFrom($modulePath.'/Database/Migrations');
        $this->loadRoutesFrom($modulePath.'/routes.php');
        $this->loadViewsFrom($modulePath.'/resources/views', 'tasks');

        Livewire::addNamespace('tasks', viewPath: $modulePath.'/resources/views');
        Blade::anonymousComponentPath($modulePath.'/resources/views/components', 'tasks');

    }
}
