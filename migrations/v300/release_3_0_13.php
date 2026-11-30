<?php
/**
 *
 * @package Recent Topics Extension
 * @copyright (c) 2026 Andreas Vandenberghe (avathar)
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 * Release 3.0.13 — takes ownership of the rt_ads_code config_text row, so Delete data removes it
 * (issue #225). The ACP writes the row when the settings are saved; until now no migration
 * added or removed it, so it stayed behind after the extension's data was deleted.
 */

namespace avathar\recenttopics\migrations\v300;

class release_3_0_13 extends \phpbb\db\migration\migration
{
	public static function depends_on()
	{
		return ['\avathar\recenttopics\migrations\v300\release_3_0_12'];
	}

	public function update_data()
	{
		return [
			// Leaves an ad code the admin already saved untouched: config_text.add skips existing rows
			['config_text.add', ['rt_ads_code', '']],
		];
	}

	public function revert_data()
	{
		return [
			['config_text.remove', ['rt_ads_code']],
		];
	}
}
