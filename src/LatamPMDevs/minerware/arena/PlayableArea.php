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

use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\world\area\Area;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\world\area\CompositeArea;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\world\area\CuboidArea;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\world\area\CylinderArea;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\world\area\SphereArea;
use pocketmine\math\Vector3;
use function array_map;
use function array_values;

/**
 * Where players can interact with or change blocks during a microgame. Actions outside it are rejected.
 */
final readonly class PlayableArea {

	private function __construct(private Area $area) {
	}

	/**
	 * A box covering every block from one corner to the other, inclusive.
	 */
	public static function cuboid(Vector3 $corner1, Vector3 $corner2) : self {
		return new self(CuboidArea::fromBlocks($corner1, $corner2));
	}

	/**
	 * A vertical cylinder from {@see $minY} (inclusive) to {@see $maxY} (exclusive).
	 */
	public static function cylinder(Vector3 $center, float $radius, float $minY, float $maxY) : self {
		return new self(new CylinderArea($center, $radius, $minY, $maxY));
	}

	public static function sphere(Vector3 $center, float $radius) : self {
		return new self(new SphereArea($center, $radius));
	}

	/**
	 * Adds positive area(s) to this one (union).
	 */
	public function include(self ...$areas) : self {
		return new self($this->toComposite()->include(...self::unwrap($areas)));
	}

	/**
	 * Subtracts negative area(s) from this one (exclusion).
	 */
	public function exclude(self ...$areas) : self {
		return new self($this->toComposite()->exclude(...self::unwrap($areas)));
	}

	private function toComposite() : CompositeArea {
		return $this->area instanceof CompositeArea ? $this->area : new CompositeArea([$this->area]);
	}

	/**
	 * @param array<self> $areas
	 *
	 * @return list<Area>
	 */
	private static function unwrap(array $areas) : array {
		return array_map(static fn (self $area) : Area => $area->area, array_values($areas));
	}

	/**
	 * Whether a continuous position (a player, a projectile or a block center) is inside this area.
	 */
	public function contains(Vector3 $position) : bool {
		return $this->area->contains($position);
	}

	/**
	 * Whether the block at this position is inside this area, checked at its center.
	 */
	public function containsBlock(Vector3 $position) : bool {
		return $this->area->containsBlock($position);
	}

	/**
	 * @internal used by {@see \LatamPMDevs\minerware\microgame\Microgame}
	 */
	public function toLudusArea() : Area {
		return $this->area;
	}
}