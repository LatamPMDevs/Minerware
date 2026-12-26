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

namespace LatamPMDevs\minerware\microgame;

use LatamPMDevs\minerware\microgame\boss\BowSpleef;
use LatamPMDevs\minerware\microgame\boss\ColorFloor;
use LatamPMDevs\minerware\microgame\normal\MineOre;
use LatamPMDevs\minerware\microgame\normal\NerdPole;
use LatamPMDevs\minerware\microgame\normal\Sneaking;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function array_slice;
use function count;

final class MicrogameQueueTest extends TestCase {

	private const NORMAL = [Sneaking::class, MineOre::class, NerdPole::class];

	private static function createQueue(int $startedCount) : MicrogameQueue {
		$queue = new MicrogameQueue(self::NORMAL, ColorFloor::class);
		for ($i = 0; $i < $startedCount; $i++) {
			$queue->takeNext();
		}

		return $queue;
	}

	/**
	 * @return list<class-string<Microgame>>
	 */
	private static function takeAll(MicrogameQueue $queue) : array {
		$microgames = [];
		while ($queue->getNext() !== null) {
			$microgames[] = $queue->takeNext();
		}

		return $microgames;
	}

	public function testEveryNormalMicrogameIsPlayedOnceAndThenABossGame() : void {
		$registry = new MicrogameRegistry();
		$microgames = self::takeAll(MicrogameQueue::create($registry));
		$normalMicrogames = $registry->getByType(MicrogameType::NORMAL);

		self::assertEqualsCanonicalizing($normalMicrogames, array_slice($microgames, 0, -1));
		self::assertContains($microgames[count($normalMicrogames)], $registry->getByType(MicrogameType::BOSS));
	}

	/**
	 * @return iterable<string, array{int, class-string<Microgame>, list<class-string<Microgame>>}>
	 */
	public static function nextMicrogames() : iterable {
		yield "one that comes later" => [0, NerdPole::class, [NerdPole::class, MineOre::class, Sneaking::class, ColorFloor::class]];
		yield "another boss game" => [2, BowSpleef::class, [BowSpleef::class, ColorFloor::class]];
		yield "before the boss game" => [3, Sneaking::class, [Sneaking::class, ColorFloor::class]];
	}

	/**
	 * @param class-string<Microgame> $microgame
	 * @param list<class-string<Microgame>> $expected
	 */
	#[DataProvider("nextMicrogames")]
	public function testSetNextNeverChangesTheLastOne(int $startedCount, string $microgame, array $expected) : void {
		$queue = self::createQueue($startedCount);
		$queue->setNext($microgame);

		self::assertSame($expected, self::takeAll($queue));
	}
}
