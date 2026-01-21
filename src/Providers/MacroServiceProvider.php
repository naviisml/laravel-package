<?php

namespace Naviisml\Package\Providers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Sentry\State\HubInterface;

class MacroServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap services.
     */
    public function boot()
    {
        foreach (app('naviisml.package.macros', []) as $class => $macros) {
            foreach ($macros as $macro) {
                if (! class_exists($macro)) {
                    throw new \Exception("Macro class [{$macro}] doesn't exist.");
                }

                $macroClass = resolve($macro);

                if (! ($macroName = $this->getMacroName($macroClass))) {
                    throw new \Exception("Macro name [{$macroName}] is invalid.");
                }

                // register one macro
                try {
                    $this->registerMacro(
                        $class,
                        $macroName,
                        $macroClass
                    );
                } catch (\Exception $exception) {
                    if (app()->bound(HubInterface::class)) {
                        app(HubInterface::class)->captureException($exception);
                    }
                }
            }
        }
    }

    /**
     * Register a new Macro.
     */
    protected function registerMacro($class, string $name, $macro): mixed
    {
        //        if ($class::hasMacro($name)) {
        //            throw new \Exception("Macro [{$name}] already exists.");
        //        }

        return $class::macro($name, function (...$args) use ($macro) {
            return $macro($this, ...$args);
        });
    }

    /**
     * Get the Macro name, either by `name` property or by the class name.
     */
    protected function getMacroName(mixed $class): ?string
    {
        if (isset($class->name) && is_string($className = $class->name)) {
            return Str::camel($className);
        }

        if (! is_array($array = explode('\\', get_class($class)))) {
            return null;
        }

        if (is_string($className = array_pop($array))) {
            return Str::camel($className);
        }
    }
}
