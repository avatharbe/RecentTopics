<?php

if (!defined('ANONYMOUS'))
{
	define('ANONYMOUS', -1);
}

$source = getenv('RECENTTOPICS_SOURCE');
require_once $source ?: __DIR__ . '/../../core/recenttopics.php';

$GLOBALS['recenttopics_unread_fixture'] = array();
if (!function_exists('get_unread_topics'))
{
	function get_unread_topics($user_id = false, $sql_extra = '', $sql_sort = '', $sql_limit = 1001, $sql_limit_offset = 0)
	{
		return $GLOBALS['recenttopics_unread_fixture'];
	}
}

class recenttopics_unread_icons_db
{
	public function sql_in_set($field, $values, $negate = false)
	{
		return '1=1';
	}
}

class recenttopics_unread_icons_visibility
{
	public function get_forums_visibility_sql($mode, $forum_ids, $table_alias = '')
	{
		return '1=1';
	}
}

class recenttopics_unread_icons_user
{
	public $data = array('user_id' => 2);
}

$class = 'avathar\\recenttopics\\core\\recenttopics';
$reflection = new ReflectionClass($class);
$worker = $reflection->newInstanceWithoutConstructor();
$properties = array(
	'db' => new recenttopics_unread_icons_db(),
	'content_visibility' => new recenttopics_unread_icons_visibility(),
	'config' => new ArrayObject(array('rt_min_topic_level' => 0)),
	'user' => new recenttopics_unread_icons_user(),
	'unread_only' => true,
	'excluded_topics' => array(),
	'forum_ids' => array(1),
	'sort_topics' => 'topic_last_post_time',
	'total_topics_limit' => 0,
	'rtstart' => 0,
	'topics_per_page' => 10,
);
foreach ($properties as $name => $value)
{
	$property = $reflection->getProperty($name);
	$property->setValue($worker, $value);
}

$get_topic_list = $reflection->getMethod('get_topic_list');
$topic_list = $reflection->getProperty('topic_list');
$obtain_icons = $reflection->getProperty('obtain_icons');

$GLOBALS['recenttopics_unread_fixture'] = array(42 => 0);
$get_topic_list->invoke($worker);
if ($topic_list->getValue($worker) !== array(42) || $obtain_icons->getValue($worker) !== true)
{
	fwrite(STDERR, "A selected unread topic must enable icon loading.\n");
	exit(1);
}

$GLOBALS['recenttopics_unread_fixture'] = array();
$get_topic_list->invoke($worker);
if ($topic_list->getValue($worker) !== array() || $obtain_icons->getValue($worker) !== false)
{
	fwrite(STDERR, "An empty unread list must not enable icon loading.\n");
	exit(1);
}

echo "Unread topic icon-selection regression passed.\n";