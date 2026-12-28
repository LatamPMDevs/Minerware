<?php

/*
 *  _               _
 * | |             | |
 * | |    _   _  __| |_   _ ___
 * | |   | | | |/ _` | | | / __|
 * | |___| |_| | (_| | |_| \__ \
 * |______\__,_|\__,_|\__,_|___/
 *
 * A composable PocketMine-MP virion for building minigames.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author IvanCraft623
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena;

use Closure;
use InvalidArgumentException;
use RuntimeException;
use function mt_rand;
use function strlen;
use function strtoupper;
use function trim;

/**
 * Unambiguous private-game join code generator (omits 0, O, 1, I, L to avoid visual confusion).
 */
final class ArenaCode{

	public const ALPHABET = "ABCDEFGHJKMNPQRSTUVWXYZ23456789";

	public const DEFAULT_LENGTH = 5;

	private const MAX_ATTEMPTS = 64;

	private function __construct(){
	}

	/**
	 * Generates a unique code not currently taken according to $isTaken.
	 *
	 * @param Closure(string) : bool   $isTaken
	 * @param ?Closure(int, int) : int $randomInt picks a number between two, both included, or null for a random one
	 */
	public static function generate(Closure $isTaken, int $length = self::DEFAULT_LENGTH, ?Closure $randomInt = null) : string{
		if($length < 1){
			throw new InvalidArgumentException("Arena code length must be >= 1, got $length");
		}

		$rng = $randomInt ?? static fn(int $min, int $max) : int => mt_rand($min, $max);
		$maxIndex = strlen(self::ALPHABET) - 1;

		for($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++){
			$code = "";
			for($i = 0; $i < $length; $i++){
				$code .= self::ALPHABET[$rng(0, $maxIndex)];
			}
			if(!$isTaken($code)){
				return $code;
			}
		}

		throw new RuntimeException("Could not generate a unique arena code after " . self::MAX_ATTEMPTS . " attempts");
	}

	public static function normalize(string $code) : string{
		return strtoupper(trim($code));
	}
}