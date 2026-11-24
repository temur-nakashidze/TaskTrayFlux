<?php

declare(strict_types=1);

namespace App\Modules\Quiz;

use App\Modules\Notes\Models\Note;
use App\Modules\Quiz\Contracts\QuizGenerator as QuizGeneratorContract;
use App\Modules\Quiz\Models\Quiz;
use App\Modules\Quiz\Models\QuizAttempt;
use App\Modules\Quiz\Policies\QuizAttemptPolicy;
use App\Modules\Quiz\Policies\QuizPolicy;
use App\Modules\Quiz\Services\Ai\QuizGenerator;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class QuizServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../../config/quiz.php', 'quiz');
        $this->app->bind(QuizGeneratorContract::class, QuizGenerator::class);

    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/resources/views', 'quiz');
        Livewire::addNamespace('quiz', viewPath: __DIR__.'/resources/views');
        $this->loadMigrationsFrom(__DIR__.'/database/migrations');
        Gate::policy(Quiz::class, QuizPolicy::class);
        Gate::policy(QuizAttempt::class, QuizAttemptPolicy::class);
        Relation::morphMap([
            'note' => Note::class,
        ]);

        $routesPath = __DIR__.'/routes.php';

        if (is_file($routesPath)) {
            $this->loadRoutesFrom($routesPath);
        }

    }
}
