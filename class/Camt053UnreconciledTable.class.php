<?php
/* Copyright (C) 2026 Resilio SA
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file       class/Camt053UnreconciledTable.class.php
 * \ingroup    camt053readerandlink
 * \brief      Markdown table of the lines a month comparison left unreconciled.
 */

require_once __DIR__ . '/Camt053Entry.class.php';

/**
 * Class Camt053UnreconciledTable
 */
class Camt053UnreconciledTable
{
	/**
	 * Lines of the month screen still to reconcile, as a Zulip table sorted by date.
	 *
	 * @param array{linkeds:array,multiples:array,unlinkeds:array} $results BankStatementMatcher::compare() output
	 * @return array<int,string> Markdown lines, empty when nothing is left
	 */
	public static function lines(array $results): array
	{
		$entries = array();
		foreach (array_merge($results['linkeds'], $results['multiples']) as $pair) {
			$entries[] = $pair['file'];
		}
		foreach ($results['unlinkeds'] as $entry) {
			$entries[] = $entry;
		}

		if (empty($entries)) {
			return array();
		}

		usort($entries, function (Camt053Entry $a, Camt053Entry $b): int {
			return strcmp($a->getValueDate(), $b->getValueDate());
		});

		$lines = array('|Source|Date|Description|Amount|', '|--|--|--|--|');
		foreach ($entries as $entry) {
			$lines[] = '|' . ($entry->isFromFile() ? 'Bank statement' : 'Dolibarr')
				. '|' . $entry->getValueDate()
				. '|' . self::cell(trim($entry->getName() . ' ' . $entry->getInfo()))
				. '|' . number_format($entry->getAmount(), 2) . '|';
		}

		return $lines;
	}

	/**
	 * Text kept on one table cell.
	 *
	 * @param string $text Free text
	 * @return string
	 */
	private static function cell(string $text): string
	{
		return str_replace('|', '\|', (string) preg_replace('/(\s|<br \/>)+/', ' ', $text));
	}
}
