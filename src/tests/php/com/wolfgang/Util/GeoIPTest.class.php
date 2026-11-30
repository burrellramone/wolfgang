<?php

namespace Wolfgang\Test\Mailing;

use PHPUnit\Framework\Attributes\Test;
use Wolfgang\Test\Test as WolfgangTest;
use Wolfgang\Util\GeoIP;

/**
 *
 * @author Ramone Burrell <ramone@ramoneburrell.com>
 */
final class GeoIPTest extends WolfgangTest {
	
	private string $ip_address = "99.238.73.65";
	private string $country_name = "Canada";
	
	/**
	 *
	 * {@inheritdoc}
	 * @see \Wolfgang\Test\Test::setUp()
	 */
	protected function setUp ( ):void {
		parent::setUp();
	}

	#[Test]
	public function testCanGetCountryName(){
		$country_name = GeoIP::getCountryName($this->ip_address);

		$this->assertNotEmpty($country_name);
		$this->assertEquals($country_name, $this->country_name);
	}

	#[Test]
	public function testCanGetCountryRecordByName() {
		$record = GeoIP::getCountryRecord($this->ip_address);

		$this->assertNotEmpty($record);
	}

	#[Test]
	public function testCanGetCityRecordByName() {
		$record = GeoIP::getCityRecord($this->ip_address);

		$this->assertNotEmpty($record);
	}
}