<?php
/**
 *
 * @package Recent Topics Extension
 * @copyright (c) 2026 Andreas Vandenberghe
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Tests for bounded normal-topic pagination.
 */

namespace avathar\recenttopics\tests\core
{

class normal_topic_pagination_test extends \phpbb_test_case
{
	private function set_private($object, string $property, $value): void
	{
		$reflection = new \ReflectionClass($object);
		$reflection->getProperty($property)->setValue($object, $value);
	}

	private function get_private($object, string $property)
	{
		return (new \ReflectionClass($object))->getProperty($property)->getValue($object);
	}

	private function make_worker(array $options): array
	{
		$count = isset($options['count']) ? (int) $options['count'] : 11;
		$rows = isset($options['rows']) ? $options['rows'] : [];
		$query_limits = [];
		$count_queries = 0;

		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->method('sql_in_set')->willReturn('1=1');
		$db->method('sql_build_query')->willReturnCallback(function ($query_type, $sql_array) {
			return strpos($sql_array['SELECT'], 'COUNT(') !== false ? 'count_query' : 'topics_query';
		});
		$db->method('sql_query')->willReturnCallback(function () use (&$count_queries) {
			$count_queries++;
			return 'count_result';
		});
		$db->method('sql_fetchfield')->willReturnCallback(function () use ($count) {
			return $count;
		});
		$db->method('sql_query_limit')->willReturnCallback(function ($sql, $limit, $offset = 0) use (&$query_limits) {
			$query_limits[] = [(int) $limit, (int) $offset];
			return 'topics_result';
		});
		$db->method('sql_fetchrow')->willReturnCallback(function () use (&$rows) {
			return array_shift($rows) ?: false;
		});
		$db->method('sql_freeresult')->willReturn(null);

		$user = $this->createMock(\phpbb\user::class);
		$user->data = [
			'user_id' => isset($options['user_id']) ? $options['user_id'] : 2,
			'is_registered' => false,
		];

		$pagination = new \phpbb\pagination(
			$this->createMock(\phpbb\template\template::class),
			$user,
			$this->createMock(\phpbb\controller\helper::class),
			new \phpbb\event\dispatcher()
		);

		$worker = new \avathar\recenttopics\core\recenttopics(
			$this->createMock(\phpbb\auth\auth::class),
			$this->createMock(\phpbb\cache\service::class),
			new \phpbb\config\config([
				'rt_min_topic_level' => 0,
				'rt_page_number' => isset($options['all_pages']) ? (int) $options['all_pages'] : 1,
				'rt_page_numbermax' => isset($options['max_pages']) ? (int) $options['max_pages'] : 0,
			]),
			$this->createMock(\phpbb\language\language::class),
			$this->createMock(\phpbb\content_visibility::class),
			$db,
			new \phpbb\event\dispatcher(),
			$pagination,
			$this->createMock(\phpbb\request\request_interface::class),
			$this->createMock(\phpbb\template\template::class),
			$user,
			'/',
			'php',
			$this->createMock(\phpbb\config\db_text::class)
		);

		$this->set_private($worker, 'forum_ids', [1]);
		$this->set_private($worker, 'excluded_topics', []);
		$this->set_private($worker, 'sort_topics', 'topic_last_post_time');
		$this->set_private($worker, 'total_topics_limit', 0);
		$this->set_private($worker, 'rtstart', isset($options['start']) ? $options['start'] : 0);
		$this->set_private($worker, 'topics_per_page', isset($options['per_page']) ? $options['per_page'] : 5);
		$this->set_private($worker, 'unread_only', !empty($options['unread_only']));

		$content_visibility = $this->get_private($worker, 'content_visibility');
		$content_visibility->method('get_forums_visibility_sql')->willReturn('1=1');

		$method = new \ReflectionMethod($worker, 'get_topic_list');
		$method->setAccessible(true);
		$total = $method->invoke($worker);

		return [$worker, $total, $query_limits, $count_queries];
	}

	private function page_rows(array $topic_ids): array
	{
		return array_map(function ($topic_id) {
			return [
				'topic_id' => $topic_id,
				'forum_id' => 1,
				'icon_id' => 0,
				'f_mark_time' => null,
			];
		}, $topic_ids);
	}

	public function test_first_middle_last_negative_and_out_of_range_offsets()
	{
		$cases = [
			[0, 0, [11, 10, 9, 8, 7], [5, 0]],
			[5, 5, [6, 5, 4, 3, 2], [5, 5]],
			[10, 10, [1], [1, 10]],
			[-4, 0, [11, 10, 9, 8, 7], [5, 0]],
			[99, 10, [1], [1, 10]],
		];

		foreach ($cases as [$requested_start, $expected_start, $expected_ids, $expected_query])
		{
			[$worker, $total, $query_limits, $count_queries] = $this->make_worker([
				'count' => 11,
				'start' => $requested_start,
				'rows' => $this->page_rows($expected_ids),
			]);

			$this->assertSame(11, $total);
			$this->assertSame(1, $count_queries);
			$this->assertSame([$expected_query], $query_limits);
			$this->assertSame($expected_start, $this->get_private($worker, 'rtstart'));
			$this->assertSame($expected_ids, $this->get_private($worker, 'topic_list'));
		}
	}

	public function test_positive_page_cap_limits_an_unaligned_final_offset()
	{
		[$worker, $total, $query_limits] = $this->make_worker([
			'count' => 11,
			'all_pages' => 0,
			'max_pages' => 2,
			'start' => 8,
			'rows' => $this->page_rows([3, 2]),
		]);

		$this->assertSame(10, $total);
		$this->assertSame(10, $this->get_private($worker, 'total_topics_limit'));
		$this->assertSame([[2, 8]], $query_limits);
		$this->assertSame([3, 2], $this->get_private($worker, 'topic_list'));
	}

	public function test_zero_cap_is_uncapped_and_returned_total_sizes_pagination()
	{
		[$worker, $total, $query_limits] = $this->make_worker([
			'count' => 11,
			'all_pages' => 0,
			'max_pages' => 0,
			'start' => 10,
			'rows' => $this->page_rows([1]),
		]);

		$this->assertSame(11, $total);
		$this->assertSame(11, $this->get_private($worker, 'total_topics_limit'));
		$this->assertSame([[1, 10]], $query_limits);
		$this->assertSame([1], $this->get_private($worker, 'topic_list'));
	}

	public function test_empty_and_zero_page_size_skip_the_page_query()
	{
		[$empty_worker, $empty_total, $empty_queries] = $this->make_worker([
			'count' => 0,
			'rows' => [],
		]);
		$this->assertSame(0, $empty_total);
		$this->assertSame([], $empty_queries);
		$this->assertSame([], $this->get_private($empty_worker, 'topic_list'));

		[$zero_page_worker, $zero_page_total, $zero_page_queries] = $this->make_worker([
			'count' => 11,
			'per_page' => 0,
			'rows' => [],
		]);
		$this->assertSame(11, $zero_page_total);
		$this->assertSame([], $zero_page_queries);
		$this->assertSame([], $this->get_private($zero_page_worker, 'topic_list'));
	}

	public function test_guest_unread_only_fallback_uses_normal_page_query()
	{
		[$worker, $total, $query_limits, $count_queries] = $this->make_worker([
			'count' => 11,
			'user_id' => ANONYMOUS,
			'unread_only' => true,
			'start' => 5,
			'rows' => $this->page_rows([6, 5, 4, 3, 2]),
		]);

		$this->assertSame(11, $total);
		$this->assertSame(1, $count_queries);
		$this->assertSame([[5, 5]], $query_limits);
		$this->assertSame([6, 5, 4, 3, 2], $this->get_private($worker, 'topic_list'));
	}
}
}