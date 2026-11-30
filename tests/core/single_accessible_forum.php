<?php

if (!defined('FORUMS_TABLE'))
{
	define('FORUMS_TABLE', 'forums');
}

$source = getenv('RECENTTOPICS_SOURCE');
require_once $source ?: __DIR__ . '/../../core/recenttopics.php';

class recenttopics_regression_auth
{
	public function acl_getf($permission)
	{
		if ($permission === 'f_read')
		{
			return array(42 => array('f_read' => true));
		}

		return array(42 => array('f_list_topics' => false));
	}
}

class recenttopics_regression_user
{
	public function get_passworded_forums()
	{
		return array();
	}
}

class recenttopics_regression_db
{
	private $connection;

	public function __construct()
	{
		$this->connection = new SQLite3(':memory:');
		$this->connection->exec('CREATE TABLE forums (forum_id INTEGER PRIMARY KEY, forum_recent_topics INTEGER NOT NULL)');
		$this->connection->exec('INSERT INTO forums (forum_id, forum_recent_topics) VALUES (42, 0)');
	}

	public function set_recent_topics($enabled)
	{
		$this->connection->exec('UPDATE forums SET forum_recent_topics = ' . (int) $enabled . ' WHERE forum_id = 42');
	}

	public function sql_in_set($field, array $values)
	{
		return $field . ' IN (' . implode(', ', array_map('intval', $values)) . ')';
	}

	public function sql_query($sql)
	{
		return $this->connection->query($sql);
	}

	public function sql_fetchrow($result)
	{
		return $result->fetchArray(SQLITE3_ASSOC);
	}

	public function sql_freeresult($result)
	{
		$result->finalize();
	}
}

function assert_forum_ids(array $expected, array $actual, $message)
{
	$expected = array_values(array_map('intval', $expected));
	$actual = array_values(array_map('intval', $actual));
	sort($expected);
	sort($actual);

	if ($expected !== $actual)
	{
		fwrite(STDERR, $message . ': expected [' . implode(', ', $expected) . '], got [' . implode(', ', $actual) . "]\n");
		exit(1);
	}
}

$class = getenv('RECENTTOPICS_CLASS') ?: 'avathar\\recenttopics\\core\\recenttopics';
$reflection = new ReflectionClass($class);
$worker = $reflection->newInstanceWithoutConstructor();
$database = new recenttopics_regression_db();

foreach (array('auth' => new recenttopics_regression_auth(), 'user' => new recenttopics_regression_user(), 'db' => $database) as $property_name => $value)
{
	$property = new ReflectionProperty($class, $property_name);
	$property->setValue($worker, $value);
}

$get_forum_list = $reflection->getMethod('get_forum_list');
$forum_ids_property = $reflection->getProperty('forum_ids');

$database->set_recent_topics(false);
$get_forum_list->invoke($worker);
assert_forum_ids(array(), $forum_ids_property->getValue($worker), 'A forum with Recent Topics disabled must be excluded');

$database->set_recent_topics(true);
$get_forum_list->invoke($worker);
assert_forum_ids(array(42), $forum_ids_property->getValue($worker), 'A forum with Recent Topics enabled must be retained');

echo "Single-accessible-forum regression test passed.\n";