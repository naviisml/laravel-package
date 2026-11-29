<?php

namespace Naviisml\Package;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\Compilers\BladeCompiler;
use Naviisml\Package\Exceptions\InvalidPackage;

abstract class PackageServiceProvider extends ServiceProvider
{
    protected Package $package;

    abstract public function configurePackage(Package $package): void;

    public function register()
    {
        $this->registerInstances();

        $this->registeringPackage();

        $this->package = $this->newPackage();

        $this->package->setBasePath($this->getPackageBaseDir());

        $this->configurePackage($this->package);

        if (empty($this->package->name)) {
            throw new InvalidPackage;
        }

        foreach ($this->package->configFileNames as $configFileName) {
            if (is_string($configFileName)) {
                $this->mergeConfigFrom(
                    $this->package->basePath("/../config/{$configFileName}.php"),
                    $configFileName
                );
            }
        }

        if ($this->package->hasListeners) {
            $this->app->instance('naviisml.package.listeners', array_merge(app('naviisml.package.listeners'), $this->package->listeners));
        }

        if ($this->package->hasMacros) {
            $this->app->instance('naviisml.package.macros', array_merge(app('naviisml.package.macros'), $this->package->macros));
        }

        if ($this->package->hasObservers) {
            $this->app->instance('naviisml.package.observers', array_merge(app('naviisml.package.observers'), $this->package->observers));
        }

        if ($this->package->hasPolicies) {
            $this->app->instance('naviisml.package.policies', array_merge(app('naviisml.package.policies'), $this->package->policies));
        }

        $this->packageRegistered();

        return $this;
    }

    public function newPackage(): Package
    {
        return new Package;
    }

    public function boot()
    {
        $this->bootingPackage();

        $langPath = null;

        if ($this->package->hasTranslations) {
            $langPath = 'vendor/'.$this->package->shortName();

            $langPath = (function_exists('lang_path'))
                ? lang_path($langPath)
                : resource_path('lang/'.$langPath);
        }

        if ($this->app->runningInConsole()) {
            $class = new \ReflectionClass($this);

            Factory::guessFactoryNamesUsing(
                fn (string $modelName) => "{$class->getNamespaceName()}\\Database\\Factories\\".class_basename($modelName).'Factory'
            );

            foreach ($this->package->configFileNames as $configFileName) {
                $this->publishes([
                    $this->package->basePath("/../config/{$configFileName}.php") => config_path("{$configFileName}.php"),
                ], "{$this->package->shortName()}-config");
            }

            if ($this->package->hasViews) {
                $this->publishes([
                    $this->package->basePath('/../resources/views') => base_path("resources/views/vendor/{$this->packageView($this->package->viewNamespace)}"),
                ], "{$this->packageView($this->package->viewNamespace)}-views");
            }

            if ($this->package->hasInertiaComponents) {
                $packageDirectoryName = Str::of($this->packageView($this->package->viewNamespace))->studly()->remove('-')->value();

                $this->publishes([
                    $this->package->basePath('/../resources/js/Pages') => base_path("resources/js/Pages/{$packageDirectoryName}"),
                ], "{$this->packageView($this->package->viewNamespace)}-inertia-components");
            }

            $now = Carbon::now();

            foreach ($this->package->migrationFileNames as $migrationFileName) {
                $filePath = $this->package->basePath("/../database/migrations/{$migrationFileName}.php");

                if (! file_exists($filePath)) {
                    // Support for the .stub file extension
                    $filePath .= '.stub';
                }

                $this->publishes([
                    $filePath => $this->generateMigrationName(
                        $migrationFileName,
                        $now->addSecond()
                    ), ], "{$this->package->shortName()}-migrations");

                if ($this->package->runsMigrations) {
                    $this->loadMigrationsFrom([$filePath]);
                }
            }

            if ($this->package->hasTranslations) {
                $this->publishes([
                    $this->package->basePath('/../resources/lang') => $langPath,
                ], "{$this->package->shortName()}-translations");
            }

            if ($this->package->hasAssets) {
                $this->publishes([
                    $this->package->basePath('/../resources/dist') => public_path("vendor/{$this->package->shortName()}"),
                ], "{$this->package->shortName()}-assets");
            }

            if ($this->package->runsSeeders) {
                $this->registerSeeders();
            }
        }

        if (! empty($this->package->commands)) {
            $this->commands($this->package->commands);
        }

        if (! empty($this->package->consoleCommands)) {
            $this->commands($this->package->consoleCommands);
        }

        if ($this->package->hasTranslations) {
            $this->loadTranslationsFrom(
                $this->package->basePath('/../lang/'),
                $this->package->shortName()
            );

            $this->loadJsonTranslationsFrom($this->package->basePath('/../lang/'));

            $this->loadJsonTranslationsFrom($langPath);
        }

        if ($this->package->hasViews) {
            $this->loadViewsFrom($this->package->basePath('/../resources/views'), $this->package->viewNamespace());
        }

        foreach ($this->package->viewComponents as $componentClass => $prefix) {
            $this->loadViewComponentsAs($prefix, [$componentClass]);
        }

        if (count($this->package->viewComponents)) {
            $this->publishes([
                $this->package->basePath('/Components') => base_path("app/View/Components/vendor/{$this->package->shortName()}"),
            ], "{$this->package->name}-components");
        }

        if (is_array($this->package->viewDirectives)) {
            $this->loadViewDirectivesAs($this->package->viewDirectives);
        }

        if (count($this->package->viewDirectives)) {
            $this->publishes([
                $this->package->basePath('/Directives') => base_path("app/View/Components/vendor/{$this->package->shortName()}"),
            ], "{$this->package->name}-directives");
        }

        if ($this->package->publishableProviderName) {
            $this->publishes([
                $this->package->basePath("/../resources/stubs/{$this->package->publishableProviderName}.php.stub") => base_path("app/Providers/{$this->package->publishableProviderName}.php"),
            ], "{$this->package->shortName()}-provider");
        }

        foreach ($this->package->routeFileNames as $routeFileName) {
            $this->loadRoutesFrom("{$this->package->basePath('/../routes/')}{$routeFileName}.php");
        }

        foreach ($this->package->sharedViewData as $name => $value) {
            View::share($name, $value);
        }

        foreach ($this->package->viewComposers as $viewName => $viewComposer) {
            View::composer($viewName, $viewComposer);
        }

        $this->packageBooted();

        return $this;
    }

    public static function generateMigrationName(string $migrationFileName, Carbon $now): string
    {
        $migrationsPath = 'migrations/'.dirname($migrationFileName).'/';
        $migrationFileName = basename($migrationFileName);

        $len = strlen($migrationFileName) + 4;

        if (Str::contains($migrationFileName, '/')) {
            $migrationsPath .= Str::of($migrationFileName)->beforeLast('/')->finish('/');
            $migrationFileName = Str::of($migrationFileName)->afterLast('/');
        }

        foreach (glob(database_path("{$migrationsPath}*.php")) as $filename) {
            if (substr($filename, -$len) === $migrationFileName.'.php') {
                return $filename;
            }
        }

        return database_path($migrationsPath.$now->format('Y_m_d_His').'_'.Str::of($migrationFileName)->snake()->finish('.php'));
    }

    public function registeringPackage() {}

    public function packageRegistered() {}

    public function bootingPackage() {}

    public function packageBooted() {}

    protected function registerSeeders()
    {
        // Tenant switches can register a provider again. Keep a single ordered
        // registry and a single resolving hook per application.
        $key = 'naviisml.package.seeders';
        $registered = $this->app->bound($key);
        $seeders = $registered ? $this->app->make($key) : [];
        $this->app->instance($key, array_values(array_unique(array_merge(
            $seeders,
            $this->package->seeders
        ))));

        if ($registered) {
            return;
        }

        $this->app->afterResolving(Command::class, function (Command $command) {
            $this->app->instance('current.console.command', $command);
        });

        $this->app->afterResolving(Seeder::class, function (Seeder $seeder) use ($key) {
            // The process argv cannot describe nested Artisan commands. Only
            // the default database seeder should execute package defaults.
            if (get_class($seeder) !== 'Database\\Seeders\\DatabaseSeeder'
                && get_class($seeder) !== 'DatabaseSeeder') {
                return;
            }

            $seeder->setContainer($this->app);

            if ($this->app->bound('current.console.command')) {
                $seeder->setCommand($this->app->make('current.console.command'));
            }

            foreach ($this->app->make($key) as $class) {
                $seeder->call($class);
            }
        });
    }

    protected function registerInstances()
    {
        $instances = ['listeners', 'macros', 'observers', 'policies'];

        foreach ($instances as $instance) {
            if (! app()->bound("naviisml.package.{$instance}")) {
                app()->instance("naviisml.package.{$instance}", []);
            }
        }
    }

    protected function getPackageBaseDir(): string
    {
        $reflector = new \ReflectionClass(get_class($this));

        return dirname($reflector->getFileName());
    }

    public function packageView(?string $namespace)
    {
        return is_null($namespace) ? $this->package->shortName() : $this->package->viewNamespace;
    }

    /**
     * Register the given view components with a custom prefix.
     */
    protected function loadViewDirectivesAs(array $components)
    {
        $this->callAfterResolving(BladeCompiler::class, function ($blade) use ($components) {
            foreach ($components as $alias => $component) {
                $blade->directive($alias, resolve($component));
            }
        });
    }

    /**
     * Merge and overwrite config deeply, preserving numeric arrays.
     */
    protected function mergeConfigFrom($path, $key): void
    {
        if (! file_exists($path)) {
            return;
        }

        $enabled = config("package-tools.merge_package_config.{$key}")
            ?? config('package-tools.merge_package_config', false);


        // Feature flag (defaults to false for BC safety)
        if (! $enabled) {
            // Laravel default behavior
            parent::mergeConfigFrom($path, $key);

            return;
        }

        // Custom deep merge behavior
        $defaults = require $path;
        $overrides = $this->app['config']->get($key, []);

        $this->app['config']->set(
            $key,
            $this->deepMerge($defaults, $overrides)
        );
    }

    /**
     * Deep merge arrays where:
     * - associative keys are merged recursively
     * - numeric arrays are appended (not replaced)
     */
    protected function deepMerge(array $original, array $replacement): array
    {
        foreach ($replacement as $key => $value) {
            if (is_array($value) && isset($original[$key]) && is_array($original[$key])) {
                // If numeric array → append instead of merge
                if (array_is_list($value)) {
                    $merged = array_merge($original[$key], $value);

                    // Remove duplicates safely (supports arrays, strings, classes)
                    $original[$key] = array_values(array_map(
                        'unserialize',
                        array_unique(array_map('serialize', $merged))
                    ));
                } else {
                    $original[$key] = $this->deepMerge($original[$key], $value);
                }
            } else {
                $original[$key] = $value;
            }
        }

        return $original;
    }
}
