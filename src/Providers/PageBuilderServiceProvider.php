<?php

namespace Trinavo\LivewirePageBuilder\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Livewire\ComponentHookRegistry;
use Livewire\Livewire;
use Trinavo\LivewirePageBuilder\Config\Variables;
use Trinavo\LivewirePageBuilder\Contracts\StoresUploadedImages;
use Trinavo\LivewirePageBuilder\Console\InstallPageBuilderCommand;
use Trinavo\LivewirePageBuilder\Console\LayoutLabCommand;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\ColorPicker;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\FlexibleSizeProperty;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\IconProperty as IconPropertyComponent;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\ImageProperty;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\ResponsiveSpacingProperty as ResponsiveSpacingPropertyComponent;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\RichTextProperty;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\SelectProperty;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\SimpleTextProperty;
use Trinavo\LivewirePageBuilder\Http\Livewire\BlockProperties\VideoProperty;
use Trinavo\LivewirePageBuilder\Http\Livewire\BuilderBlock;
use Trinavo\LivewirePageBuilder\Http\Livewire\BuilderPageBlock;
use Trinavo\LivewirePageBuilder\Http\Livewire\LiveEdit;
use Trinavo\LivewirePageBuilder\Http\Livewire\PageEditor;
use Trinavo\LivewirePageBuilder\Http\Livewire\PreviewBar;
use Trinavo\LivewirePageBuilder\Http\Livewire\RowBlock;
use Trinavo\LivewirePageBuilder\Http\Livewire\ThemeManager;
use Trinavo\LivewirePageBuilder\Services\DefaultUploadedImageStore;
use Trinavo\LivewirePageBuilder\Services\IconService;
use Trinavo\LivewirePageBuilder\Services\LocalizationService;
use Trinavo\LivewirePageBuilder\Services\PageBuilderService;
use Trinavo\LivewirePageBuilder\Services\PageBuilderUIService;
use Trinavo\LivewirePageBuilder\Services\ThemeEncryptionService;
use Trinavo\LivewirePageBuilder\Services\ThemeService;
use Trinavo\LivewirePageBuilder\Support\LiveEditVisibilityHook;

class PageBuilderServiceProvider extends ServiceProvider
{
    protected LocalizationService $localizationService;

    /**
     * Bootstrap any package services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'page-builder');

        // Load the configuration first
        $this->mergeConfigFrom(__DIR__.'/../../config/page-builder.php', 'page-builder');

        // Register middleware with the router
        if ($this->app->bound('router')) {
            $this->app->make('router')->aliasMiddleware(
                'page-builder-localization',
                \Trinavo\LivewirePageBuilder\Http\Middleware\LocalizationMiddleware::class
            );
        }

        // Get the localization service
        $this->localizationService = app(LocalizationService::class);

        // Set up localization using the service
        $this->setupLocalization();

        // Load translations
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'page-builder');

        // Make package JSON translations resolvable without the `page-builder::`
        // namespace, so blocks can call __('Image Block') and fall back to the
        // package's lang/en.json / ar.json when the consumer hasn't defined them.
        // Project-level lang/*.json keys still take precedence.
        $this->app['translator']->addJsonPath(__DIR__.'/../../lang');

        // Register blade components with namespace
        $this->loadViewsFrom(__DIR__.'/../../resources/views/components', 'page-builder');

        // Register anonymous blade components
        $this->loadViewComponentsAs('page-builder', []);
        Blade::componentNamespace('Trinavo\\LivewirePageBuilder\\View\\Components', 'page-builder');

        // Allow anonymous components like <x-pb-icon.image-block /> to resolve to the
        // package's resources/views/components directory when the consumer app
        // hasn't published an override.
        Blade::anonymousComponentPath(__DIR__.'/../../resources/views/components');

        $this->publishes([
            __DIR__.'/../../config/page-builder.php' => config_path('page-builder.php'),
        ], 'config');

        $this->publishes([
            __DIR__.'/../../resources/views' => resource_path('views/vendor/page-builder'),
        ], 'page-builder-views');

        // Publish translation files
        $this->publishes([
            __DIR__.'/../../lang' => lang_path('vendor/page-builder'),
        ], 'page-builder-translations');

        // Register Livewire components
        $this->registerLivewireComponents();

        // Register blocks
        app(PageBuilderService::class)->registerBlocks();

        // Register default variables
        $this->registerDefaultVariables();
    }

    public function register(): void
    {
        // Block classes come from config, so the live edit memo is only valid for the
        // lifetime of a booted app. Clearing it here keeps tests (and any re-boot)
        // honest without paying the lookup again on every request.
        PageBuilderService::flushLiveEditCache();

        // Lets a block that rendered nothing hide its edit gears, see Block::hasVisibleContent().
        // Here and not in boot(): Livewire attaches its component hooks once, in its own boot(),
        // so one registered after that never runs. Every register() precedes every boot().
        // The registry itself rather than the facade, which may not be bound this early.
        ComponentHookRegistry::register(LiveEditVisibilityHook::class);

        // How builder uploads reach permanent storage. bindIf, so a host
        // application that has its own rules (resizing, a dimension cap, a CDN)
        // binds them and this default steps aside.
        $this->app->bindIf(StoresUploadedImages::class, DefaultUploadedImageStore::class);

        // Register the localization service
        $this->app->singleton(LocalizationService::class, function ($app) {
            return new LocalizationService;
        });

        // Register the UI customization service
        $this->app->singleton(PageBuilderUIService::class, function ($app) {
            return new PageBuilderUIService;
        });

        // Register the icon service
        $this->app->singleton(IconService::class, function ($app) {
            return new IconService;
        });

        // Register the Variables class
        $this->app->singleton(Variables::class, function ($app) {
            return new Variables;
        });

        // Register the ThemeEncryptionService
        $this->app->singleton(ThemeEncryptionService::class, function ($app) {
            return new ThemeEncryptionService;
        });

        // Register the ThemeService with encryption service dependency
        $this->app->singleton(ThemeService::class, function ($app) {
            return new ThemeService($app->make(ThemeEncryptionService::class));
        });

        // Register the ThemeService facade
        $this->app->alias(ThemeService::class, 'livewire-page-builder.theme-service');

        // Register the ThemeEncryptionService facade
        $this->app->alias(ThemeEncryptionService::class, 'livewire-page-builder.theme-encryption-service');

        // Register middleware for handling language switching
        $this->app->singleton(\Trinavo\LivewirePageBuilder\Http\Middleware\LocalizationMiddleware::class);

        // Register commands
        $this->commands([
            InstallPageBuilderCommand::class,
            LayoutLabCommand::class,
        ]);
    }

    /**
     * Set up localization using the LocalizationService
     */
    protected function setupLocalization(): void
    {
        // Register JSON translations for all UI locales
        $this->localizationService->registerJsonTranslations(__DIR__.'/../../lang');

        // Share localization data with views
        $this->localizationService->shareWithViews();
    }

    /**
     * Get the localization service
     */
    public function getLocalizationService(): LocalizationService
    {
        return $this->localizationService;
    }

    /**
     * Register Livewire components
     */
    protected function registerLivewireComponents(): void
    {
        Livewire::component('page-editor', PageEditor::class);
        Livewire::component('theme-manager', ThemeManager::class);
        Livewire::component('builder-block', BuilderBlock::class);
        Livewire::component('block-properties', BlockProperties::class);
        Livewire::component('row-block', RowBlock::class);
        Livewire::component('builder-page-block', BuilderPageBlock::class);
        Livewire::component(LiveEdit::ALIAS, LiveEdit::class);
        Livewire::component('block-properties.color-picker', ColorPicker::class);
        Livewire::component('block-properties.flexible-size-property', FlexibleSizeProperty::class);
        Livewire::component('block-properties.icon-property', IconPropertyComponent::class);
        Livewire::component('block-properties.responsive-spacing-property', ResponsiveSpacingPropertyComponent::class);
        Livewire::component('block-properties.image-property', ImageProperty::class);
        Livewire::component('block-properties.video-property', VideoProperty::class);
        Livewire::component('block-properties.select-property', SelectProperty::class);
        Livewire::component('block-properties.richtext-property', RichTextProperty::class);
        Livewire::component('block-properties.simpletext-property', SimpleTextProperty::class);
        Livewire::component('language-switcher', \Trinavo\LivewirePageBuilder\Http\Livewire\LanguageSwitcher::class);
        Livewire::component('page-builder.preview-bar', PreviewBar::class);
    }

    /**
     * Register default variables
     */
    protected function registerDefaultVariables(): void
    {
        // Register default variables. app_name/app_url are closures so they are
        // resolved per request rather than frozen at boot, which lets the host
        // app (e.g. a multi-tenant one) override or vary them at runtime.
        Variables::registerMany([
            'app_name' => fn () => config('app.name'),
            'app_url' => fn () => config('app.url'),
            'year' => fn () => date('Y'),
            'current_datetime' => fn () => now()->format('Y-m-d H:i:s'),
        ]);

        // Register any variables defined in the config
        if (config('page-builder.variables')) {
            Variables::registerMany(config('page-builder.variables'));
        }
    }
}
