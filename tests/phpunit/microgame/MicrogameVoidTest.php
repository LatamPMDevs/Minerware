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

use IvanCraft623\Ludus\arena\ArenaEventHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class MicrogameVoidTest extends TestCase {

	/**
	 * @return iterable<string, array{class-string<Microgame>}>
	 */
	public static function microgames() : iterable {
		foreach ((new MicrogameRegistry())->getAll() as $class) {
			yield $class => [$class];
		}
	}

	/**
	 * Without it, whoever falls dies and leaves the arena.
	 *
	 * @param class-string<Microgame> $class
	 */
	#[DataProvider("microgames")]
	public function testSaysWhatFallingIntoTheVoidDoes(string $class) : void {
		self::assertNotSame(ArenaEventHandler::class, (new ReflectionMethod($class, "onPlayerFallIntoVoid"))->getDeclaringClass()->getName());
	}
}
