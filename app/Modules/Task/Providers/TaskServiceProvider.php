<?php

namespace App\Modules\Task\Providers;

use App\Modules\Task\Models\Project;
use App\Modules\Task\Observers\BlueprintObserver;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class TaskServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $modulePath = dirname(__DIR__);

        $this->mergeConfigFrom($modulePath.'/config/projects.php', 'projects');
        $this->mergeConfigFrom($modulePath.'/config/workbench.php', 'workbench');
        $this->loadMigrationsFrom($modulePath.'/database/migrations');
        $this->loadRoutesFrom($modulePath.'/routes.php');
        $this->loadViewsFrom($modulePath.'/resources/views', 'task');

        Livewire::addNamespace('task', viewPath: $modulePath.'/resources/views');
        Blade::anonymousComponentPath($modulePath.'/resources/views/components', 'task');

        Project::observe(BlueprintObserver::class);
    }
}
