<?php
/**
 *
 * @package Recent Topics Extension
 * @copyright (c) 2026 Andreas Vandenberghe
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Static checks on the extension's templates.
 *
 * See: https://github.com/avatharbe/RecentTopics/issues/215
 */

namespace avathar\recenttopics\tests\template;

class template_vars_test extends \phpbb_test_case
{
	/**
	 * One row per template file the extension ships.
	 */
	public static function template_data()
	{
		$root = dirname(__DIR__, 2) . '/styles';
		$data = [];
		$files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
		foreach ($files as $file)
		{
			if ($file->getExtension() === 'html')
			{
				$data[substr($file->getPathname(), strlen($root) + 1)] = [$file->getPathname()];
			}
		}
		ksort($data);

		return $data;
	}

	/**
	 * VIEW_LATEST_POST is never assigned, so it rendered an empty screen-reader label on the
	 * last-post link. The link's text comes from lang('GOTO_LAST_POST'), matching its title (#215).
	 *
	 * @dataProvider template_data
	 */
	public function test_no_unassigned_view_latest_post($file)
	{
		$this->assertStringNotContainsString('VIEW_LATEST_POST', file_get_contents($file));
	}

	/**
	 * generate_template_pagination() is called with the block name rt_pagination, so phpBB
	 * prefixes the scalar variables: RT_PAGINATION_BASE_URL, RT_PAGINATION_TOTAL_PAGES, etc.
	 * The unprefixed names are empty on the index and standalone pages, and on viewforum they
	 * hold the forum list's own pagination, so the page jump paged the wrong list (#224).
	 * Loop variables (rt_pagination.PAGE_NUMBER) are fine.
	 */
	public function test_rt_pagination_uses_prefixed_vars()
	{
		$template = file_get_contents(dirname(__DIR__, 2) . '/styles/all/template/rt_pagination.html');

		preg_match_all('/(?<![A-Za-z_.])(BASE_URL|TOTAL_PAGES|PER_PAGE|START_NAME|PAGE_NUMBER)\b/', $template, $matches);
		$this->assertSame([], $matches[0], 'rt_pagination.html reads unprefixed pagination variables');

		$this->assertStringContainsString('RT_PAGINATION_BASE_URL', $template);
		$this->assertStringContainsString('RT_PAGINATION_TOTAL_PAGES', $template);
	}
}
