<?php

namespace Tests\Unit;

use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\TestCase;

/**
 * Guards against the pagination DoS found in the production OWASP retest:
 * ?page=999999 made getUrlRange(max(1, page - 2), min(lastPage, page + 2))
 * build range(999997, 1), ~1 million URLs, until PHP-FPM was killed.
 */
class PaginationRangeTest extends TestCase
{
    public function test_clamped_range_stays_within_last_page_for_huge_page_numbers(): void
    {
        $paginator = new LengthAwarePaginator(range(1, 10), 30, 10, 999999);

        $urls = $paginator->getUrlRange(
            max(1, min($paginator->currentPage(), $paginator->lastPage()) - 2),
            min($paginator->lastPage(), $paginator->currentPage() + 2)
        );

        $this->assertSame([1, 2, 3], array_keys($urls));
    }

    public function test_clamped_range_is_unchanged_for_normal_pages(): void
    {
        $paginator = new LengthAwarePaginator(range(1, 10), 100, 10, 5);

        $urls = $paginator->getUrlRange(
            max(1, min($paginator->currentPage(), $paginator->lastPage()) - 2),
            min($paginator->lastPage(), $paginator->currentPage() + 2)
        );

        $this->assertSame([3, 4, 5, 6, 7], array_keys($urls));
    }

    public function test_every_blade_pagination_range_clamps_the_current_page(): void
    {
        $views = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(dirname(__DIR__, 2).'/resources/views')
        );

        $checked = 0;
        foreach ($views as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            preg_match_all('/getUrlRange\(max\(1, (.+?) - 2\)/', file_get_contents($file->getPathname()), $matches);
            foreach ($matches[1] as $start) {
                $checked++;
                $this->assertMatchesRegularExpression(
                    '/^min\(\$(\w+)->currentPage\(\), \$\1->lastPage\(\)\)$/',
                    $start,
                    $file->getPathname().' builds a pagination range from an unclamped current page.'
                );
            }
        }

        $this->assertGreaterThan(0, $checked);
    }
}
