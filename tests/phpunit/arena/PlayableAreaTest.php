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

use PHPUnit\Framework\TestCase;
use pocketmine\math\Vector3;

final class PlayableAreaTest extends TestCase {

	public function testShapesAndCompositeIncludeExclude() : void {
		$area = PlayableArea::cuboid(new Vector3(0, 64, 0), new Vector3(10, 70, 10))
			->include(PlayableArea::cylinder(new Vector3(15, 64, 5), 3.0, 64.0, 68.0))
			->exclude(PlayableArea::sphere(new Vector3(5.5, 66.5, 5.5), 1.5));

		self::assertTrue($area->containsBlock(new Vector3(0, 64, 0)));
		self::assertTrue($area->containsBlock(new Vector3(16, 65, 5)));
		self::assertFalse($area->containsBlock(new Vector3(5, 66, 5)));
		self::assertFalse($area->containsBlock(new Vector3(20, 65, 5)));
	}
}
