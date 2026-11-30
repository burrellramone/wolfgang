<?php

namespace Wolfgang\Util;

use Exception;

//
use GeoIp2\Database\Reader;
use GeoIp2\Model\City;
use GeoIp2\Model\Country;

/**
 *
 * @author Ramone Burrell <ramone@ramoneburrell.com>
 * @since Version 1.0.0
 */
final class GeoIP extends Component {
	private static string $city_db = '/usr/local/share/GeoIP/GeoLite2-City.mmdb';
	private static string $country_db = '/usr/local/share/GeoIP/GeoLite2-Country.mmdb';

	private static Reader $city_reader;
	private static Reader $country_reader;
	
	/**
	 * Gets the country name by a provided IP address
	 * 
	 * @param string $ip_address
	 * @return string|null
	 */
	public static function getCountryName(string $ip_address): ?string {
		self::validateIpAddress($ip_address);
		
		if (empty(self::$country_reader)) {
			self::$country_reader = new Reader(self::$country_db);
		}
		
		try {
			$record = self::$country_reader->country($ip_address);
			return $record ? $record->country->name : null;

		} catch (Exception $e) {
			echo $e->getMessage() . PHP_EOL;
			echo $e->getTraceAsString();
			return null;
		}
	}

	/**
	 * Gets a country record by a provided IP address
	 * 
	 * @param string $ip_address
	 * @return ?Country
	 */
	public static function getCountryRecord(string $ip_address): ?Country {
		self::validateIpAddress($ip_address);

		if (empty(self::$country_reader)) {
			self::$country_reader = new Reader(self::$country_db);
		}
		
		try {
			return self::$country_reader->country($ip_address);
		} catch (Exception $e) {
			echo $e->getMessage() . PHP_EOL;
			echo $e->getTraceAsString();
			return null;
		}
	}
	
	/**
	 * Gets a city record by a provided IP address
	 * 
	 * @param string $ip_address
	 * @return ?City
	 */
	public static function getCityRecord(string $ip_address): ?City {
		self::validateIpAddress($ip_address);

		if (empty(self::$city_reader)) {
			self::$city_reader = new Reader(self::$city_db);
		}
		
		try {
			return self::$city_reader->city($ip_address);
		} catch (Exception $e) {
			echo $e->getMessage() . PHP_EOL;
			echo $e->getTraceAsString();
			return null;
		}
	}
	
	/**
	 * 
	 * @param string $ip_address
	 * @throws Exception
	 * @return void
	 */
	private static function validateIpAddress (string $ip_address) {
		if (preg_match( "/^(192\.168|127\.)/", $ip_address)) {
			throw new Exception( "Invalid IP address '{$ip_address}'" );
		}
	}
}
