<?php

namespace Naviisml\Package\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class ObserverServiceProvider extends ServiceProvider
{
    /**
     * Register the application's observers.
     *
     * @throws \Exception
     */
    public function boot(): void
    {
        $this->app->booted(function () {
            foreach (app('naviisml.package.observers', []) as $model => $observers) {
                foreach ($observers as $observer) {
                    $this->registerObserver($model, $observer);
                }
            }
        });
    }

    private function registerObserver(string $model, string $observer): void
    {
        if (! (app($model) instanceof \Illuminate\Database\Eloquent\Model)) {
            throw new \Exception("Model [{$model}] must be an instance of Illuminate\Database\Eloquent\Model");
        }

        $model::observe($observer);
    }
}
