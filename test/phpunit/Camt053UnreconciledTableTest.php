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
 * \file       test/phpunit/Camt053UnreconciledTableTest.php
 * \ingroup    camt053readerandlink
 * \brief      PHPUnit tests for the table of unreconciled lines of the monthly report
 */

use PHPUnit\Framework\TestCase;

require_once dirname(__FILE__) . '/../../class/Camt053UnreconciledTable.class.php';

/**
 * Class Camt053UnreconciledTableTest
 */
class Camt053UnreconciledTableTest extends TestCase
{
	/**
	 * An entry of the statement file or of Dolibarr.
	 *
	 * @param bool   $fromFile  Whether it comes from the statement file
	 * @param float  $amount    Amount
	 * @param string $valueDate Value date, Y-m-d
	 * @param string $name      Name
	 * @param string $info      Additional info
	 * @return Camt053Entry
	 */
	private function entry(bool $fromFile, float $amount, string $valueDate, string $name, string $info = ''): Camt053Entry
	{
		$entry = new Camt053Entry($amount, $valueDate, $name, $info);
		$entry->setIsFromFile($fromFile);

		return $entry;
	}

	/**
	 * Every line the month screen still asks to reconcile is listed by date,
	 * the already reconciled ones are not.
	 *
	 * @return void
	 */
	public function testListsWhatIsLeftToReconcileByDate(): void
	{
		$results = array(
			'linkeds' => array(
				array('file' => $this->entry(true, 120.0, '2026-11-20', 'Client SA', 'FA2611-0003'), 'db' => $this->entry(false, 120.0, '2026-11-20', 'Payment')),
			),
			'multiples' => array(
				array('file' => $this->entry(true, -50.0, '2026-11-03', 'Swisscom'), 'db' => array($this->entry(false, -50.0, '2026-11-03', 'A'), $this->entry(false, -50.0, '2026-11-03', 'B'))),
			),
			'unlinkeds' => array(
				$this->entry(true, -5.45, '2026-11-30', 'Bank fees'),
				$this->entry(false, 300.0, '2026-11-12', 'Customer payment'),
			),
			'already_linked' => array(
				array('file' => $this->entry(true, 99.0, '2026-11-01', 'Reconciled'), 'db' => $this->entry(false, 99.0, '2026-11-01', 'Reconciled')),
			),
		);

		$this->assertSame(array(
			'|Source|Date|Description|Amount|',
			'|--|--|--|--|',
			'|Bank statement|2026-11-03|Swisscom|-50.00|',
			'|Dolibarr|2026-11-12|Customer payment|300.00|',
			'|Bank statement|2026-11-20|Client SA FA2611-0003|120.00|',
			'|Bank statement|2026-11-30|Bank fees|-5.45|',
		), Camt053UnreconciledTable::lines($results));
	}

	/**
	 * A pipe, a line break or the break the parser joins the texts with does not
	 * break the table.
	 *
	 * @return void
	 */
	public function testKeepsEachEntryOnOneRow(): void
	{
		$results = array(
			'linkeds' => array(),
			'multiples' => array(),
			'unlinkeds' => array($this->entry(true, 10.0, '2026-11-05', 'A | B<br />C', "line 1\nline 2")),
		);

		$this->assertSame('|Bank statement|2026-11-05|A \| B C line 1 line 2|10.00|', Camt053UnreconciledTable::lines($results)[2]);
	}

	/**
	 * Nothing left to reconcile gives no table.
	 *
	 * @return void
	 */
	public function testNothingLeftGivesNoTable(): void
	{
		$this->assertSame(array(), Camt053UnreconciledTable::lines(array('linkeds' => array(), 'multiples' => array(), 'unlinkeds' => array())));
	}
}
