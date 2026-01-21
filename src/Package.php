<?php

namespace Naviisml\Package;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Naviisml\Modules\Exceptions\ModuleNotFoundException;
use Naviisml\Package\Commands\InstallCommand;

class Package
{
    public string $name;

    public array $seeders = [];

    public array $configFileNames = [];

    public bool $hasViews = false;

    public array $observers = [];

    public bool $hasObservers = false;

    public array $listeners = [];

    public bool $hasListeners = false;

    public array $macros = [];

    public bool $hasMacros = false;

    public array $policies = [];

    public bool $hasPolicies = false;

    public bool $hasInertiaComponents = false;

    public ?string $viewNamespace = null;

    public bool $hasTranslations = false;

    public bool $hasAssets = false;

    public bool $runsMigrations = false;

    public array $migrationFileNames = [];

    public bool $runsSeeders = false;

    public array $routeFileNames = [];

    public array $commands = [];

    public array $consoleCommands = [];

    public array $viewComponents = [];

    public array $viewDirectives = [];

    public array $sharedViewData = [];

    public array $viewComposers = [];

    public string $basePath;

    public ?string $publishableProviderName = null;

    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function needsModule(string $module, $version = null): static
    {
        if (! module_exists($module)) {
            try {
                Artisan::call('module:enable', [
                    'module' => $module,
                ]);
            } catch (ModuleNotFoundException $e) {
                Artisan::call('module:download', [
                    'module' => $module,
                ]);

                throw new ModuleNotFoundException($e->getMessage(), $e->getCode());
            }
        }

        return $this;
    }

    public function needsModules(array $modules): static
    {
        foreach ($modules as $module) {
            $this->needsModule($module);
        }

        return $this;
    }

    public function hasConfigFiles(array $configFilesList = []): static
    {
        foreach ($configFilesList as $configFileName) {
            $this->hasConfigFile($configFileName);
        }

        return $this;
    }

    public function hasConfigFile(?string $configFileName = null): static
    {
        $configFileName ??= $this->shortName();

        $this->configFileNames[] = $configFileName;

        return $this;
    }

    public function publishesServiceProvider(string $providerName): static
    {
        $this->publishableProviderName = $providerName;

        return $this;
    }

    public function hasInstallCommand($callable): static
    {
        $installCommand = new InstallCommand($this);

        $callable($installCommand);

        $this->consoleCommands[] = $installCommand;

        return $this;
    }

    public function shortName(): string
    {
        return Str::after($this->name, 'laravel-');
    }

    public function hasViews(?string $namespace = null): static
    {
        $this->hasViews = true;

        $this->viewNamespace = $namespace;

        return $this;
    }

    public function hasPolicies(array $policies): static
    {
        foreach ($policies as $concrete => $abstract) {
            if (is_string($abstract)) {
                $this->hasPolicy($concrete, $abstract);
            }

            if (is_array($abstract)) {
                throw new \Exception('Policies should be an array');
            }
        }

        return $this;
    }

    public function hasPolicy(string $model, string $policy): static
    {
        $this->hasPolicies = true;

        $this->policies[$model] = $policy;

        return $this;
    }

    public function hasObservers(array $observers): static
    {
        foreach ($observers as $concrete => $abstract) {
            if (is_string($abstract)) {
                $this->hasObserver($concrete, $abstract);
            }

            if (is_array($abstract)) {
                foreach ($abstract as $macro) {
                    $this->hasObserver($concrete, $macro);
                }
            }
        }

        return $this;
    }

    public function hasObserver(string $concrete, string $abstract): static
    {
        $this->hasObservers = true;

        $this->observers[$concrete][] = $abstract;

        return $this;
    }

    public function hasMacros(array $macros): static
    {
        foreach ($macros as $concrete => $abstract) {
            if (is_string($abstract)) {
                $this->hasMacro($concrete, $abstract);
            }

            if (is_array($abstract)) {
                foreach ($abstract as $macro) {
                    $this->hasMacro($concrete, $macro);
                }
            }
        }

        return $this;
    }

    public function hasMacro(string $concrete, string $abstract): static
    {
        $this->hasMacros = true;

        $this->macros[$concrete][] = $abstract;

        return $this;
    }

    public function hasListeners(array $listeners): static
    {
        foreach ($listeners as $concrete => $abstract) {
            if (is_string($abstract)) {
                $this->hasListener($concrete, $abstract);
            }

            if (is_array($abstract)) {
                foreach ($abstract as $value) {
                    $this->hasListener($concrete, $value);
                }
            }
        }

        return $this;
    }

    public function hasListener(string $concrete, string $abstract): static
    {
        $this->hasListeners = true;

        $this->listeners[$concrete][] = $abstract;

        return $this;
    }

    public function hasSeeder(string $seederClassName): static
    {
        $this->seeders[] = $seederClassName;

        return $this;
    }

    public function hasSeeders(...$seederClassNames): static
    {
        $this->seeders = array_merge($this->seeders, collect($seederClassNames)->flatten()->toArray());

        return $this;
    }

    public function hasInertiaComponents(?string $namespace = null): static
    {
        $this->hasInertiaComponents = true;

        $this->viewNamespace = $namespace;

        return $this;
    }

    public function hasViewComponent(?string $prefix, string $viewComponentName): static
    {
        if (! is_string($prefix)) {
            $prefix = $this->shortName();
        }

        $this->viewComponents[$viewComponentName] = $prefix;

        return $this;
    }

    public function hasViewComponents(?string $prefix, array $viewComponentNames): static
    {
        if (! is_string($prefix)) {
            $prefix = $this->shortName();
        }

        foreach ($viewComponentNames as $componentName) {
            $this->viewComponents[$componentName] = $prefix;
        }

        return $this;
    }

    public function hasViewDirectives(array $viewDirectivesNames): static
    {
        foreach ($viewDirectivesNames as $alias => $component) {
            $this->viewDirectives[$alias] = $component;
        }

        return $this;
    }

    public function sharesDataWithAllViews(string $name, $value): static
    {
        $this->sharedViewData[$name] = $value;

        return $this;
    }

    public function hasViewComposer($view, $viewComposer): static
    {
        if (! is_array($view)) {
            $view = [$view];
        }

        foreach ($view as $viewName) {
            $this->viewComposers[$viewName] = $viewComposer;
        }

        return $this;
    }

    public function hasTranslations(): static
    {
        $this->hasTranslations = true;

        return $this;
    }

    public function hasAssets(): static
    {
        $this->hasAssets = true;

        return $this;
    }

    public function runsSeeders(bool $runsSeeders = true): static
    {
        $this->runsSeeders = $runsSeeders;

        return $this;
    }

    public function runsMigrations(bool $runsMigrations = true): static
    {
        $this->runsMigrations = $runsMigrations;

        return $this;
    }

    public function hasMigration(string $migrationFileName): static
    {
        $this->migrationFileNames[] = $migrationFileName;

        return $this;
    }

    public function hasMigrations(...$migrationFileNames): static
    {
        $this->migrationFileNames = array_merge(
            $this->migrationFileNames,
            collect($migrationFileNames)->flatten()->toArray()
        );

        return $this;
    }

    public function hasCommand(string $commandClassName): static
    {
        $this->commands[] = $commandClassName;

        return $this;
    }

    public function hasCommands(...$commandClassNames): static
    {
        $this->commands = array_merge($this->commands, collect($commandClassNames)->flatten()->toArray());

        return $this;
    }

    public function hasConsoleCommand(string $commandClassName): static
    {
        $this->consoleCommands[] = $commandClassName;

        return $this;
    }

    public function hasConsoleCommands(...$commandClassNames): static
    {
        $this->consoleCommands = array_merge($this->consoleCommands, collect($commandClassNames)->flatten()->toArray());

        return $this;
    }

    public function hasRoute(string $routeFileName): static
    {
        $this->routeFileNames[] = $routeFileName;

        return $this;
    }

    public function hasRoutes(...$routeFileNames): static
    {
        $this->routeFileNames = array_merge($this->routeFileNames, collect($routeFileNames)->flatten()->toArray());

        return $this;
    }

    public function basePath(?string $directory = null): string
    {
        if ($directory === null) {
            return $this->basePath;
        }

        return $this->basePath.DIRECTORY_SEPARATOR.ltrim($directory, DIRECTORY_SEPARATOR);
    }

    public function viewNamespace(): string
    {
        return $this->viewNamespace ?? $this->shortName();
    }

    public function setBasePath(string $path): static
    {
        $this->basePath = $path;

        return $this;
    }
}
