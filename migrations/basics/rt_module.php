<?php
/**
 *
 * @package Recent Topics Extension
 * @copyright (c) 2015 PayBas
 * @copyright (c) 2017 Sajaki
 * @copyright (c) 2026 Andreas Vandenberghe (avathar)
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Module migration: Remove old paybas/recenttopics modules
 */

namespace avathar\recenttopics\migrations\basics;

class rt_module extends \phpbb\db\migration\migration
{
	public function effectively_installed()
	{
		$sql = 'SELECT COUNT(*) as cnt FROM ' . $this->table_prefix . "ext WHERE ext_name = 'paybas/recenttopics'";
		$result = $this->db->sql_query($sql);
		$count = (int) $this->db->sql_fetchfield('cnt');
		$this->db->sql_freeresult($result);

		return $count === 0;
	}

	public static function depends_on()
	{
		return ['\avathar\recenttopics\migrations\basics\rt_schema'];
	}

	public function update_data()
	{
		return [
			['custom', [[$this, 'cleanup_old_data']]],
		];
	}

	/**
	 * Remove old paybas/recenttopics entries from ext, migrations tables and ACP modules.
	 *
	 * The ACP modules go through the migrator's module tool, which deletes via the module manager:
	 * that keeps the left_id/right_id tree consistent and clears the module cache (issue #230).
	 * They are removed by module_id, because removing by basename makes the tool load the paybas
	 * info file, which is gone once the old extension's files are replaced (MODULE_INFO_FILE_NOT_EXIST).
	 */
	public function cleanup_old_data()
	{
		// Remove old ext and migration entries
		$this->db->sql_query('DELETE FROM ' . $this->table_prefix . "ext WHERE ext_name = 'paybas/recenttopics'");
		$this->db->sql_query('DELETE FROM ' . $this->table_prefix . "migrations WHERE migration_name LIKE '%paybas%recenttopics%'");

		/** @var \phpbb\db\migration\tool\module $module_tool */
		$module_tool = $this->container->get('migrator.tool.module');

		// Remove the old ACP modules, matched on the paybas class name only
		$sql = 'SELECT module_id FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND module_basename LIKE '%paybas%recenttopics%'";
		foreach ($this->fetch_module_ids($sql) as $module_id)
		{
			$this->remove_module($module_tool, $module_id);
		}

		// Remove the old RECENT_TOPICS category if nothing is left in it. The module manager refuses
		// to delete a module that still has children, so a category in use is left alone.
		$sql = 'SELECT module_id FROM ' . $this->table_prefix . "modules
			WHERE module_class = 'acp'
				AND module_langname = 'RECENT_TOPICS'
				AND module_basename = ''";
		foreach ($this->fetch_module_ids($sql) as $category_id)
		{
			$sql = 'SELECT COUNT(module_id) as cnt FROM ' . $this->table_prefix . 'modules
				WHERE parent_id = ' . (int) $category_id;
			$result = $this->db->sql_query($sql);
			$children = (int) $this->db->sql_fetchfield('cnt');
			$this->db->sql_freeresult($result);

			if ($children === 0)
			{
				$this->remove_module($module_tool, $category_id);
			}
		}
	}

	/**
	 * Run a module_id query and return the ids.
	 *
	 * @param  string $sql SELECT module_id query
	 * @return int[]
	 */
	private function fetch_module_ids($sql)
	{
		$result = $this->db->sql_query($sql);
		$ids = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$ids[] = (int) $row['module_id'];
		}
		$this->db->sql_freeresult($result);

		return $ids;
	}

	/**
	 * Delete one ACP module by id through the module tool.
	 *
	 * A legacy module that unexpectedly still has children is left in place rather than aborting
	 * the upgrade; an admin can remove it in ACP > System > Module management.
	 *
	 * @param  \phpbb\db\migration\tool\module $module_tool
	 * @param  int                             $module_id
	 * @return void
	 */
	private function remove_module($module_tool, $module_id)
	{
		try
		{
			$module_tool->remove('acp', false, $module_id);
		}
		catch (\phpbb\module\exception\module_exception $e)
		{
			// CANNOT_REMOVE_MODULE: the module has children; leave it
		}
	}
}
