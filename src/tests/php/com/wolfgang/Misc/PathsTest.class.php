<?php

namespace Wolfgang\Test\Mailing;

use PHPUnit\Framework\Attributes\Test;
use Wolfgang\Test\Test as WolfgangTest;

/**
 *
 * @author Ramone Burrell <ramone@ramoneburrell.com>
 */
final class PathsTest extends WolfgangTest {
	
	/**
	 *
	 * {@inheritdoc}
	 * @see \Wolfgang\Test\Test::setUp()
	 */
	protected function setUp ( ):void {
		parent::setUp();
	}

	#[Test]
	public function testCanAssert(){
		$this->assertEquals(true, true);
	}
}