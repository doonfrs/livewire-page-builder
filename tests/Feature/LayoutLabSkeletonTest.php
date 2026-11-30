<?php

namespace Trinavo\LivewirePageBuilder\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Trinavo\LivewirePageBuilder\Support\LayoutLab\LayoutLab;
use Trinavo\LivewirePageBuilder\Tests\TestCase;

/**
 * Every layout lab page (resources/layout-lab), drawn as the storefront and as the editor
 * draw it, reduced to the classes and styles that decide layout. The recorded outlines
 * live in tests/Fixtures/LayoutLab; a change to how rows are drawn fails here and shows
 * as a diff of those files. After a deliberate change, record them again with
 * UPDATE_LAYOUT_LAB=1 and read the diff before committing it.
 */
class LayoutLabSkeletonTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('page-builder.layout_lab', true);
    }

    public static function pages(): array
    {
        $names = array_map(fn ($file) => basename($file, '.json'), glob(LayoutLab::directory().'/*.json'));
        $cases = [];
        foreach ($names as $name) {
            $cases["{$name} view"] = [$name, 'view'];
            $cases["{$name} edit"] = [$name, 'edit'];
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('pages')]
    public function the_page_lays_out_as_recorded(string $name, string $mode): void
    {
        $rows = LayoutLab::pages()[$name]['rows'];
        $html = $mode === 'view' ? LayoutLab::renderView($rows) : LayoutLab::renderEdit($rows);
        $skeleton = LayoutLab::skeleton($html);

        $labels = [];
        array_walk_recursive($rows, function ($value, $key) use (&$labels) {
            if ($key === 'label') {
                $labels[] = $value;
            }
        });
        foreach ($labels as $label) {
            $this->assertSame(1, substr_count($skeleton, "[{$label}]"), "box {$label} is drawn once in {$mode} mode");
        }

        $file = __DIR__."/../Fixtures/LayoutLab/{$name}.{$mode}.txt";
        if (getenv('UPDATE_LAYOUT_LAB') || ! file_exists($file)) {
            file_put_contents($file, $skeleton);
            $this->markTestSkipped("recorded {$name}.{$mode}.txt");
        }
        $this->assertSame(file_get_contents($file), $skeleton, "{$name} ({$mode}) no longer lays out as recorded in tests/Fixtures/LayoutLab/{$name}.{$mode}.txt");
    }
}
