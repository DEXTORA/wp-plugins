<?php
/**
 * Gate fixture (PHPUnit): a failing unit test. Must FAIL.
 *
 * @package Dextora\GateFixtures
 */

declare( strict_types = 1 );

namespace Dextora\GateFixtures;

use PHPUnit\Framework\TestCase;

final class FailingTest extends TestCase {

	public function test_fails(): void {
		self::assertSame( 2, 1 + 2 );
	}
}
