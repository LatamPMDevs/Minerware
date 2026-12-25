<?php

/*
 *  ███╗   ███╗██╗███╗   ██╗███████╗██████╗ ██╗    ██╗ █████╗ ██████╗ ███████╗
 *  ████╗ ████║██║████╗  ██║██╔════╝██╔══██╗██║    ██║██╔══██╗██╔══██╗██╔════╝
 *  ██╔████╔██║██║██╔██╗ ██║█████╗  ██████╔╝██║ █╗ ██║███████║██████╔╝█████╗
 *  ██║╚██╔╝██║██║██║╚██╗██║██╔══╝  ██╔══██╗██║███╗██║██╔══██║██╔══██╗██╔══╝
 *  ██║ ╚═╝ ██║██║██║ ╚████║███████╗██║  ██║╚███╔███╔╝██║  ██║██║  ██║███████╗
 *  ╚═╝     ╚═╝╚═╝╚═╝  ╚═══╝╚══════╝╚═╝  ╚═╝ ╚══╝╚══╝ ╚═╝  ╚═╝╚═╝  ╚═╝╚══════╝
 *
 * A game written in PHP for PocketMine-MP software.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author LatamPMDevs
 */

declare(strict_types=1);

namespace LatamPMDevs\minerware\arena;

use InvalidArgumentException;
use LatamPMDevs\minerware\Settings;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ArenaRulesTest extends TestCase {

	private const MAX_MICROGAMES = 11;

	/**
	 * @return iterable<string, array{array<string, mixed>}>
	 */
	public static function invalidRuleValues() : iterable {
		yield "more microgames than there are" => [["microgames" => self::MAX_MICROGAMES + 1]];
		yield "min players below min" => [["min-players" => Arena::MIN_PLAYERS - 1]];
	}

	/**
	 * @param array<string, mixed> $values
	 */
	#[DataProvider("invalidRuleValues")]
	public function testAMatchCannotHaveTooManyMicrogamesOrTooFewPlayers(array $values) : void {
		$rules = new ArenaRules(Settings::fromArray([]), self::MAX_MICROGAMES);

		$this->expectException(InvalidArgumentException::class);
		$rules->readValues($values);
	}
}
