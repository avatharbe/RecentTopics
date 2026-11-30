<?php
/**
 *
 * @package Recent Topics Extension
 * @copyright (c) 2026 Andreas Vandenberghe
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Tests loading topic icons for unread Recent Topics.
 */

namespace
{
	if (!function_exists('censor_text'))
	{
		function censor_text($text) { return $text; }
	}
	if (!function_exists('topic_status'))
	{
		function topic_status($row, $replies, $unread_topic, &$folder_img, &$folder_alt, &$topic_type)
		{
			$folder_img = 'folder';
			$folder_alt = 'TOPIC_READ';
			$topic_type = '';
		}
	}
	if (!function_exists('append_sid'))
	{
		function append_sid($url, $params = false, $is_amp = true, $session_id = false)
		{
			return $url . ($params ? '?' . $params : '');
		}
	}
	if (!function_exists('get_username_string'))
	{
		function get_username_string($mode, $user_id, $username, $user_colour = '', $custom_profile_url = false)
		{
			return $username;
		}
	}
	if (!function_exists('get_forum_parents'))
	{
		function get_forum_parents($row) { return []; }
	}
}

namespace avathar\recenttopics\tests\core
{

class topic_icons_unread_test extends \phpbb_test_case
{
	private $assigned_topics = [];
	private $assigned_vars = [];

	private function topic_row(int $topic_id, int $icon_id): array
	{
		return [
			'topic_id' => $topic_id, 'forum_id' => 1, 'topic_type' => POST_NORMAL, 'topic_status' => ITEM_UNLOCKED,
			'topic_moved_id' => 0, 'topic_visibility' => ITEM_APPROVED, 'topic_posts_unapproved' => 0,
			'topic_reported' => 0, 'topic_attachment' => 0, 'topic_last_post_time' => 1700000000,
			'topic_last_view_time' => 1700000000, 'topic_time' => 1699990000, 'topic_last_post_id' => 99 + $topic_id,
			'topic_last_post_subject' => 'Test reply', 'topic_title' => 'Test topic', 'topic_views' => 10,
			'icon_id' => $icon_id, 'poll_start' => 0, 'topic_posted' => 0, 'topic_poster' => 2,
			'topic_first_poster_name' => 'testuser', 'topic_first_poster_colour' => '',
			'topic_last_poster_id' => 2, 'topic_last_poster_name' => 'testuser',
			'topic_last_poster_colour' => '', 'forum_name' => 'General',
		];
	}

	private function make_rt(array $topic_specs)
	{
		$this->assigned_topics = [];
		$this->assigned_vars = [];
		$unread_rows = [];
		$topic_rows = [];
		foreach ($topic_specs as $topic_id => $icon_id)
		{
			$unread_rows[] = [
				'topic_id' => $topic_id,
				'topic_last_post_time' => 1700000000,
				'topic_mark_time' => null,
				'forum_mark_time' => null,
			];
			$topic_rows[] = $this->topic_row((int) $topic_id, (int) $icon_id);
		}

		$forum_pending = true;
		$db = $this->createMock(\phpbb\db\driver\driver_interface::class);
		$db->method('sql_in_set')->willReturn('1=1');
		$db->method('sql_build_query')->willReturn('SELECT 1');
		$db->method('sql_query')->willReturn('forums');
		$query_limit = 0;
		$db->method('sql_query_limit')->willReturnCallback(function () use (&$query_limit) {
			return ++$query_limit === 1 ? 'unread' : 'topics';
		});
		$db->method('sql_fetchrow')->willReturnCallback(function ($result) use (&$forum_pending, &$unread_rows, &$topic_rows) {
			if ($result === 'forums')
			{
				if (!$forum_pending)
				{
					return false;
				}
				$forum_pending = false;
				return ['forum_id' => 1];
			}
			if ($result === 'unread')
			{
				return array_shift($unread_rows) ?: false;
			}
			return array_shift($topic_rows) ?: false;
		});

		$cache = $this->createMock(\phpbb\cache\service::class);

		$template = $this->createMock(\phpbb\template\template::class);
		$template->method('assign_vars')->willReturnCallback(function ($vars) {
			$this->assigned_vars = array_merge($this->assigned_vars, $vars);
		});
		$template->method('assign_block_vars')->willReturnCallback(function ($loop, $vars) {
			if ($loop === 'recent_topics')
			{
				$this->assigned_topics[$vars['TOPIC_ID']] = $vars;
			}
		});

		$auth = $this->createMock(\phpbb\auth\auth::class);
		$auth->method('acl_get')->willReturnCallback(function ($permission) {
			return $permission === 'u_rt_view';
		});
		$auth->method('acl_getf')->willReturnCallback(function ($permission) {
			return $permission === 'f_read' ? [1 => ['f_read' => true]] : [];
		});

		$user = $this->createMock(\phpbb\user::class);
		$user->data = [
			'user_id' => 2, 'user_lastmark' => 0, 'user_rt_enable' => 1, 'is_registered' => true,
		];
		$user->page = ['query_string' => '', 'page_name' => 'index.php'];
		$user->session_id = 'testsession';
		$user->method('get_passworded_forums')->willReturn([]);
		$user->method('format_date')->willReturn('01 Jan 2026');
		$user->method('img')->willReturn('');

		$content_visibility = $this->createMock(\phpbb\content_visibility::class);
		$content_visibility->method('get_forums_visibility_sql')->willReturn('1=1');
		$content_visibility->method('get_count')->willReturn(1);

		$config = new \phpbb\config\config([
			'rt_parents' => 0, 'rt_location' => 'RT_TOP', 'rt_unread_only' => 1,
			'rt_number' => 10, 'rt_anti_topics' => '0', 'rt_min_topic_level' => 0,
			'rt_sort_start_time' => 0, 'rt_page_number' => 0, 'rt_page_numbermax' => 0,
			'load_db_lastread' => 1, 'load_anon_lastread' => 0, 'rt_ads_enable' => 0,
			'rt_side_show_date' => 0, 'rt_announcements_first' => 0, 'rt_show_likes' => 0,
			'rt_topic_link_to' => 0, 'posts_per_page' => 10,
			'allow_smilies' => 0, 'allow_nocensors' => 1,
		]);
		$dispatcher = new \phpbb\event\dispatcher();
		$request = $this->createMock(\phpbb\request\request_interface::class);
		$request->method('variable')->willReturnCallback(function ($name, $default) {
			return $default;
		});

		$GLOBALS['config'] = $config;
		$GLOBALS['db'] = $db;
		$GLOBALS['user'] = $user;
		$GLOBALS['request'] = $request;
		$GLOBALS['phpbb_dispatcher'] = $dispatcher;
		$GLOBALS['auth'] = $this->createMock(\phpbb\auth\auth::class);
		$GLOBALS['auth']->method('acl_get')->willReturn(true);

		$worker = new \avathar\recenttopics\core\recenttopics(
			$auth,
			$cache,
			$config,
			$this->createMock(\phpbb\language\language::class),
			$content_visibility,
			$db,
			$dispatcher,
			$this->createMock(\phpbb\pagination::class),
			$request,
			$template,
			$user,
			'/',
			'php',
			$this->createMock(\phpbb\config\db_text::class)
		);

		return [$worker, $cache];
	}

	public function test_unread_topics_load_and_assign_available_icons()
	{
		[$worker, $cache] = $this->make_rt([42 => 7, 43 => 0]);
		$cache->expects($this->once())->method('obtain_icons')->willReturn([
			7 => ['img' => 'topic_icon.png', 'width' => 16, 'height' => 16],
		]);

		$worker->display_recent_topics();

		$this->assertSame('topic_icon.png', $this->assigned_topics[42]['TOPIC_ICON_IMG']);
		$this->assertSame(16, $this->assigned_topics[42]['TOPIC_ICON_IMG_WIDTH']);
		$this->assertSame(16, $this->assigned_topics[42]['TOPIC_ICON_IMG_HEIGHT']);
		$this->assertSame('', $this->assigned_topics[43]['TOPIC_ICON_IMG']);
		$this->assertTrue($this->assigned_vars['S_TOPIC_ICONS']);
	}

	public function test_no_unread_topics_does_not_load_icons()
	{
		[$worker, $cache] = $this->make_rt([]);
		$cache->expects($this->never())->method('obtain_icons');

		$worker->display_recent_topics();

		$this->assertSame([], $this->assigned_topics);
	}
}
}