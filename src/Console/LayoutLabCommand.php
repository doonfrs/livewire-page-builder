<?php

namespace Trinavo\LivewirePageBuilder\Console;

use Illuminate\Console\Command;
use Trinavo\LivewirePageBuilder\Models\BuilderPage;
use Trinavo\LivewirePageBuilder\Models\Theme;
use Trinavo\LivewirePageBuilder\Support\LayoutLab\LayoutLab;

/**
 * Loads the layout lab pages into a theme called "Layout lab" (made once, refreshed on
 * every run) so a browser can open them in the storefront and in the editor. Only runs
 * while `page-builder.layout_lab` is on.
 */
class LayoutLabCommand extends Command
{
    protected $signature = 'page-builder:layout-lab {--json : print the theme id and pages as JSON}';

    protected $description = 'Load the layout lab pages into the "Layout lab" theme';

    public function handle(): int
    {
        if (! config('page-builder.layout_lab', false)) {
            $this->error('The layout lab is off. Turn on page-builder.layout_lab (local development only).');

            return self::FAILURE;
        }

        $theme = Theme::firstOrCreate(['name' => 'Layout lab'], ['description' => 'Sample pages for layout tests', 'settings' => []]);
        $pages = [];
        foreach (LayoutLab::pages() as $name => $page) {
            BuilderPage::updateOrCreate(
                ['key' => "lab-{$name}", 'theme_id' => $theme->id],
                ['components' => $page['rows'], 'is_block' => false],
            );
            $pages[$name] = ['key' => "lab-{$name}", 'about' => $page['about'], 'known' => $page['known']];
        }

        if ($this->option('json')) {
            $this->line(json_encode(['theme' => $theme->id, 'pages' => $pages], JSON_UNESCAPED_SLASHES));
        } else {
            $this->info("Layout lab theme #{$theme->id}: ".count($pages).' pages.');
        }

        return self::SUCCESS;
    }
}
