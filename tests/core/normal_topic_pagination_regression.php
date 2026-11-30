<?php

if (!defined('ANONYMOUS'))
{
	define('ANONYMOUS', -1);
}
if (!defined('FORUMS_TABLE'))
{
	define('FORUMS_TABLE', 'forums');
}
if (!defined('TOPICS_TABLE'))
{
	define('TOPICS_TABLE', 'topics');
}
if (!defined('TOPICS_TRACK_TABLE'))
{
	define('TOPICS_TRACK_TABLE', 'topics_track');
}
if (!defined('FORUMS_TRACK_TABLE'))
{
	define('FORUMS_TRACK_TABLE', 'forums_track');
}
if (!defined('TOPICS_POSTED_TABLE'))
{
	define('TOPICS_POSTED_TABLE', 'topics_posted');
}
if (!defined('ITEM_MOVED'))
{
	define('ITEM_MOVED', 2);
}
if (!defined('ITEM_APPROVED'))
{
	define('ITEM_APPROVED', 1);
}
if (!defined('ITEM_UNAPPROVED'))
{
	define('ITEM_UNAPPROVED', 0);
}
if (!defined('ITEM_DELETED'))
{
	define('ITEM_DELETED', 3);
}
if (!defined('ITEM_LOCKED'))
{
	define('ITEM_LOCKED', 1);
}
if (!defined('POST_NORMAL'))
{
	define('POST_NORMAL', 0);
}
if (!defined('POST_ANNOUNCE'))
{
	define('POST_ANNOUNCE', 1);
}
if (!defined('POST_GLOBAL'))
{
	define('POST_GLOBAL', 2);
}
if (!defined('POST_STICKY'))
{
	define('POST_STICKY', 3);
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
		return $url;
	}
}
if (!function_exists('censor_text'))
{
	function censor_text($text)
	{
		return $text;
	}
}
if (!function_exists('get_username_string'))
{
	function get_username_string($mode, $user_id, $username, $user_colour = '', $custom_profile_url = false)
	{
		return $username;
	}
}

$source = getenv('RECENTTOPICS_SOURCE');
require_once $source ?: __DIR__ . '/../../core/recenttopics.php';

class normal_topic_pagination_regression_db
{
	private $connection;
	private $current_result;
	private $suppress_topic_rows;
	public $count_queries = 0;
	public $count_where = array();
	public $topic_query_limits = array();
	public $topic_queries = 0;

	public function __construct($suppress_topic_rows = true, $same_timestamps = false)
	{
		$this->suppress_topic_rows = $suppress_topic_rows;
		$this->connection = new SQLite3(':memory:');
		$this->connection->exec('CREATE TABLE forums (forum_id INTEGER PRIMARY KEY, forum_recent_topics INTEGER NOT NULL, forum_name TEXT)');
		$this->connection->exec("INSERT INTO forums (forum_id, forum_recent_topics, forum_name) VALUES (7, 1, 'General')");
		$this->connection->exec("CREATE TABLE topics (topic_id INTEGER PRIMARY KEY, forum_id INTEGER, topic_type INTEGER, topic_status INTEGER, topic_visibility INTEGER, topic_time INTEGER, topic_last_post_time INTEGER, icon_id INTEGER, topic_moved_id INTEGER DEFAULT 0, topic_posts_unapproved INTEGER DEFAULT 0, topic_reported INTEGER DEFAULT 0, topic_attachment INTEGER DEFAULT 0, topic_last_view_time INTEGER DEFAULT 1700000000, topic_last_post_id INTEGER DEFAULT 100, topic_last_post_subject TEXT DEFAULT 'Test reply', topic_title TEXT DEFAULT 'Test topic', topic_views INTEGER DEFAULT 10, poll_start INTEGER DEFAULT 0, topic_poster INTEGER DEFAULT 2, topic_first_poster_name TEXT DEFAULT 'tester', topic_first_poster_colour TEXT DEFAULT '', topic_last_poster_id INTEGER DEFAULT 2, topic_last_poster_name TEXT DEFAULT 'tester', topic_last_poster_colour TEXT DEFAULT '')");
		$this->connection->exec('CREATE TABLE topics_track (topic_id INTEGER, user_id INTEGER, mark_time INTEGER)');
		$this->connection->exec('CREATE TABLE forums_track (forum_id INTEGER, user_id INTEGER, mark_time INTEGER)');
		$this->connection->exec('CREATE TABLE topics_posted (topic_id INTEGER, user_id INTEGER, topic_posted INTEGER)');

		for ($topic_id = 1; $topic_id <= 12; $topic_id++)
		{
			$topic_time = $same_timestamps ? 1699990000 : 1699990000 + $topic_id;
			$last_post_time = $same_timestamps ? 1700000000 : 1700000000 + $topic_id;
			$this->connection->exec('INSERT INTO topics (topic_id, forum_id, topic_type, topic_status, topic_visibility, topic_time, topic_last_post_time, icon_id) VALUES (' . $topic_id . ', 7, 0, 0, 1, ' . $topic_time . ', ' . $last_post_time . ', 0)');
		}
	}

	public function set_topic_type($topic_id, $topic_type)
	{
		$this->connection->exec('UPDATE topics SET topic_type = ' . (int) $topic_type . ' WHERE topic_id = ' . (int) $topic_id);
	}

	public function sql_in_set($field, array $values, $negate = false)
	{
		if (!$values)
		{
			return $negate ? '1=1' : '1=0';
		}

		return $field . ($negate ? ' NOT IN (' : ' IN (') . implode(', ', array_map('intval', $values)) . ')';
	}

	public function sql_build_query($query_type, array $sql_array)
	{
		$sql = 'SELECT ' . $sql_array['SELECT'];
		foreach ($sql_array['FROM'] as $table => $alias)
		{
			$sql .= ' FROM ' . $table . ' AS ' . $alias;
		}
		foreach (isset($sql_array['LEFT_JOIN']) ? $sql_array['LEFT_JOIN'] : array() as $join)
		{
			foreach ($join['FROM'] as $table => $alias)
			{
				$sql .= ' LEFT JOIN ' . $table . ' AS ' . $alias . ' ON ' . $join['ON'];
			}
		}
		$sql .= ' WHERE ' . $sql_array['WHERE'];
		if (!empty($sql_array['ORDER_BY']))
		{
			$sql .= ' ORDER BY ' . $sql_array['ORDER_BY'];
		}
		if (strpos($sql_array['SELECT'], 'COUNT(') !== false)
		{
			$this->count_queries++;
			$this->count_where[] = $sql_array['WHERE'];
		}
		return $sql;
	}

	public function sql_query($sql)
	{
		if (strpos($sql, 'SELECT forum_id') === 0)
		{
			$this->current_result = $this->connection->query($sql);
			return $this->current_result;
		}
		if (strpos($sql, 'COUNT(') === false && $this->suppress_topic_rows)
		{
			$sql .= ' LIMIT 0';
		}
		if (strpos($sql, 'COUNT(') === false)
		{
			$this->topic_queries++;
		}
		$this->current_result = $this->connection->query($sql);
		return $this->current_result;
	}

	public function sql_query_limit($sql, $limit, $offset = 0)
	{
		$this->topic_query_limits[] = array((int) $limit, (int) $offset);
		if ($this->suppress_topic_rows && strpos($sql, 'f.forum_name') === false)
		{
			$sql .= ' LIMIT 0';
		}
		else
		{
			$sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
		}
		$this->current_result = $this->connection->query($sql);
		return $this->current_result;
	}

	public function sql_fetchfield($field)
	{
		$row = $this->current_result->fetchArray(SQLITE3_ASSOC);
		return $row ? $row[$field] : false;
	}

	public function sql_fetchrow($result)
	{
		return $result->fetchArray(SQLITE3_ASSOC) ?: false;
	}

	public function sql_freeresult($result)
	{
		$result->finalize();
	}
}

class normal_topic_pagination_regression_auth
{
	public function acl_get($permission)
	{
		return $permission === 'u_rt_view';
	}

	public function acl_getf($permission)
	{
		return $permission === 'f_read' ? array(7 => array('f_read' => true)) : array();
	}
}

class normal_topic_pagination_regression_user
{
	public $data = array('user_id' => 2, 'is_registered' => false);
	public $page = array('query_string' => '', 'page_name' => 'index.php');
	public $session_id = 'testsession';

	public function get_passworded_forums()
	{
		return array();
	}

	public function format_date($timestamp)
	{
		return '01 Jan 2026';
	}

	public function img($img, $alt = '', $width = false, $height = false)
	{
		return '';
	}
}

class normal_topic_pagination_regression_request
{
	public function variable($name, $default)
	{
		return $default;
	}
}

class normal_topic_pagination_regression_visibility
{
	public function get_forums_visibility_sql($mode, $forum_ids, $table_alias = '')
	{
		return $table_alias . 'forum_id IN (' . implode(', ', array_map('intval', $forum_ids)) . ') AND ' . $table_alias . 'topic_visibility = 1';
	}

	public function get_count($mode, $row, $forum_id)
	{
		return 1;
	}
}

class normal_topic_pagination_regression_language
{
	public function add_lang($name, $extension = '')
	{
	}

	public function lang($key, ...$args)
	{
		return $key;
	}
}

class normal_topic_pagination_regression_dispatcher
{
	private $zero_results;

	public function __construct($zero_results)
	{
		$this->zero_results = $zero_results;
	}

	public function trigger_event($event, array $data)
	{
		if ($event === 'avathar.recenttopics.sql_pull_topics_list')
		{
			$data['sql_array']['WHERE'] .= $this->zero_results ? ' AND t.topic_id < 0' : ' AND t.topic_id <= 11';
		}
		return $data;
	}
}

class normal_topic_pagination_regression_pagination
{
	public $validation_args = array();
	public $template_pagination_args = array();

	public function validate_start($start, $per_page, $num_items)
	{
		$this->validation_args = array((int) $start, (int) $per_page, (int) $num_items);
		if ($start < 0 || $start >= $num_items)
		{
			return ($start < 0 || $num_items <= 0) ? 0 : floor(($num_items - 1) / $per_page) * $per_page;
		}
		return $start;
	}

	public function generate_template_pagination(...$args)
	{
		$this->template_pagination_args[] = $args;
	}
}

class normal_topic_pagination_regression_template
{
	public $vars = array();

	public function assign_vars(array $vars)
	{
		$this->vars = array_merge($this->vars, $vars);
	}

	public function assign_block_vars($loop, array $vars)
	{
	}
}

function run_normal_topic_count_case($all_pages, $max_pages, $zero_results = false)
{
	$class = 'avathar\\recenttopics\\core\\recenttopics';
	$reflection = new ReflectionClass($class);
	$worker = $reflection->newInstanceWithoutConstructor();
	$database = new normal_topic_pagination_regression_db();
	$pagination = new normal_topic_pagination_regression_pagination();
	$config = array(
		'rt_parents' => 0,
		'rt_location' => 'RT_TOP',
		'rt_unread_only' => 0,
		'rt_number' => 5,
		'rt_anti_topics' => '0',
		'rt_min_topic_level' => 0,
		'rt_sort_start_time' => 0,
		'rt_page_number' => (int) $all_pages,
		'rt_page_numbermax' => (int) $max_pages,
		'rt_announcements_first' => 0,
		'rt_show_likes' => 0,
		'rt_topic_link_to' => 0,
		'posts_per_page' => 10,
		'hot_threshold' => 0,
	);
	$properties = array(
		'auth' => new normal_topic_pagination_regression_auth(),
		'user' => new normal_topic_pagination_regression_user(),
		'db' => $database,
		'config' => $config,
		'language' => new normal_topic_pagination_regression_language(),
		'pagination' => $pagination,
		'template' => new normal_topic_pagination_regression_template(),
		'request' => new normal_topic_pagination_regression_request(),
		'content_visibility' => new normal_topic_pagination_regression_visibility(),
		'dispatcher' => new normal_topic_pagination_regression_dispatcher($zero_results),
		'collapsable_categories' => null,
		'root_path' => '',
		'phpEx' => 'php',
		'display_parent_forums' => false,
	);
	foreach ($properties as $name => $value)
	{
		$property = $reflection->getProperty($name);
		$property->setValue($worker, $value);
	}

	$worker->display_recent_topics();
	$total = $reflection->getProperty('total_topics_limit')->getValue($worker);
	$reflection->getProperty('topic_list')->setValue($worker, array(1));
	$reflection->getMethod('fill_template')->invoke($worker, 'recent_topics', array(), $total);
	return array($database->count_queries, $database->count_where, $total, $pagination->template_pagination_args);
}

function assert_normal_topic_count_case($expected_count_queries, $expected_total, $case)
{
	list($count_queries, $count_where, $total, $pagination_args) = $case;
	if ($count_queries !== $expected_count_queries || $total !== $expected_total)
	{
		fwrite(STDERR, 'Expected ' . $expected_count_queries . ' count query(s) and total ' . $expected_total . ', got ' . $count_queries . ' and ' . $total . ".\n");
		exit(1);
	}
	foreach ($count_where as $where)
	{
		if (strpos($where, 't.topic_id <= 11') === false && strpos($where, 't.topic_id < 0') === false)
		{
			fwrite(STDERR, 'The SQL-list event filter was missing from a count query.');
			exit(1);
		}
	}
	if (!$pagination_args || end($pagination_args)[3] !== $expected_total)
	{
		fwrite(STDERR, 'The rendered pagination did not receive the effective topic total.');
		exit(1);
	}
}

function run_normal_topic_page_case($start, $all_pages = true, $max_pages = 0, $page_size = 5, $zero_results = false, $user_id = 2, $unread_only = false, $sort_column = 'topic_last_post_time', $same_timestamps = false)
{
	$class = 'avathar\\recenttopics\\core\\recenttopics';
	$reflection = new ReflectionClass($class);
	$worker = $reflection->newInstanceWithoutConstructor();
	$database = new normal_topic_pagination_regression_db(false, $same_timestamps);
	$user = new normal_topic_pagination_regression_user();
	$user->data['user_id'] = $user_id;
	$pagination = new normal_topic_pagination_regression_pagination();
	$properties = array(
		'db' => $database,
		'config' => array(
			'rt_min_topic_level' => 0,
			'rt_page_number' => (int) $all_pages,
			'rt_page_numbermax' => (int) $max_pages,
		),
		'content_visibility' => new normal_topic_pagination_regression_visibility(),
		'dispatcher' => new normal_topic_pagination_regression_dispatcher($zero_results),
		'user' => $user,
		'pagination' => $pagination,
		'forum_ids' => array(7),
		'excluded_topics' => array(),
		'sort_topics' => $sort_column,
		'total_topics_limit' => 0,
		'rtstart' => $start,
		'topics_per_page' => $page_size,
		'unread_only' => $unread_only,
	);
	foreach ($properties as $name => $value)
	{
		$reflection->getProperty($name)->setValue($worker, $value);
	}

	$count = $reflection->getMethod('get_topic_list')->invoke($worker);
	$topic_list = $reflection->getProperty('topic_list')->getValue($worker);
	$topic_list = array_map('intval', $topic_list);
	$effective_count = $reflection->getProperty('total_topics_limit')->getValue($worker);
	$effective_start = $reflection->getProperty('rtstart')->getValue($worker);
	return array($count, $effective_count, $effective_start, $topic_list, $database, $pagination);
}

function run_normal_topic_detail_order_case($sort_column, array $announcements = array())
{
	$class = 'avathar\\recenttopics\\core\\recenttopics';
	$reflection = new ReflectionClass($class);
	$worker = $reflection->newInstanceWithoutConstructor();
	$database = new normal_topic_pagination_regression_db(false, true);
	foreach ($announcements as $topic_id => $topic_type)
	{
		$database->set_topic_type($topic_id, $topic_type);
	}
	$properties = array(
		'db' => $database,
		'user' => new normal_topic_pagination_regression_user(),
		'dispatcher' => new normal_topic_pagination_regression_dispatcher(false),
		'topic_list' => array(7, 8, 9, 10, 11),
		'sort_topics' => $sort_column,
		'display_parent_forums' => false,
		'topics_per_page' => 5,
		'unread_only' => false,
	);
	foreach ($properties as $name => $value)
	{
		$reflection->getProperty($name)->setValue($worker, $value);
	}

	$rowset = $reflection->getMethod('get_topics_sql')->invoke($worker);
	$ordered_rowset = $reflection->getMethod('announcements_first')->invoke($worker, $rowset);
	return array(
		array_map('intval', array_column($rowset, 'topic_id')),
		array_map('intval', array_column($ordered_rowset, 'topic_id')),
	);
}

function assert_normal_topic_page_case($expected_ids, $expected_count, $expected_start, $expected_limit, $expected_offset, $case)
{
	list($count, $effective_count, $start, $topic_ids, $database, $pagination) = $case;
	$topic_query = $database->topic_query_limits ? $database->topic_query_limits[0] : null;
	if ($topic_ids !== $expected_ids || $count !== $expected_count || $effective_count !== $expected_count || $start !== $expected_start || $topic_query !== ($expected_limit === null ? null : array($expected_limit, $expected_offset)))
	{
		fwrite(STDERR, 'Normal topic page mismatch: ' . var_export(array($expected_ids, $expected_count, $expected_start, $expected_limit, $expected_offset, $topic_ids, $count, $effective_count, $start, $topic_query), true) . "\n");
		exit(1);
	}
	if ($expected_count > 0 && $expected_limit > 0 && $pagination->validation_args[2] !== $expected_count)
	{
		fwrite(STDERR, 'Pagination validation did not receive the effective topic count.');
		exit(1);
	}
}

assert_normal_topic_count_case(1, 11, run_normal_topic_count_case(true, 2));
assert_normal_topic_count_case(1, 10, run_normal_topic_count_case(false, 2));
assert_normal_topic_count_case(1, 11, run_normal_topic_count_case(false, 0));
assert_normal_topic_count_case(1, 0, run_normal_topic_count_case(true, 2, true));

assert_normal_topic_page_case(array(11, 10, 9, 8, 7), 11, 0, 5, 0, run_normal_topic_page_case(0));
assert_normal_topic_page_case(array(6, 5, 4, 3, 2), 11, 5, 5, 5, run_normal_topic_page_case(5));
assert_normal_topic_page_case(array(1), 11, 10, 1, 10, run_normal_topic_page_case(10));
assert_normal_topic_page_case(array(11, 10, 9, 8, 7), 11, 0, 5, 0, run_normal_topic_page_case(-4));
assert_normal_topic_page_case(array(1), 11, 10, 1, 10, run_normal_topic_page_case(99));
assert_normal_topic_page_case(array(3, 2), 10, 8, 2, 8, run_normal_topic_page_case(8, false, 2));
assert_normal_topic_page_case(array(6, 5, 4, 3, 2), 11, 5, 5, 5, run_normal_topic_page_case(5, true, 0, 5, false, ANONYMOUS, true));
assert_normal_topic_page_case(array(), 0, 0, null, 0, run_normal_topic_page_case(0, true, 2, 5, true));
assert_normal_topic_page_case(array(), 11, 0, null, 0, run_normal_topic_page_case(0, true, 0, 0));

foreach (array('topic_last_post_time', 'topic_time') as $sort_column)
{
	assert_normal_topic_page_case(array(11, 10, 9, 8, 7), 11, 0, 5, 0, run_normal_topic_page_case(0, true, 0, 5, false, 2, false, $sort_column, true));
	assert_normal_topic_page_case(array(6, 5, 4, 3, 2), 11, 5, 5, 5, run_normal_topic_page_case(5, true, 0, 5, false, 2, false, $sort_column, true));
	list($detail_order, $announcement_order) = run_normal_topic_detail_order_case($sort_column, array(10 => POST_ANNOUNCE, 7 => POST_GLOBAL));
	if ($detail_order !== array(11, 10, 9, 8, 7) || $announcement_order !== array(10, 7, 11, 9, 8))
	{
		fwrite(STDERR, 'Equal-time detail or page-local announcement order was not stable for ' . $sort_column . ".\n");
		exit(1);
	}
}

echo "Normal topic pagination regression passed.\n";