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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\world\area;

use pocketmine\math\Vector3;
use function array_values;

/**
 * Combines positive (included) and negative (excluded) areas. A position is inside if it is in at least one included area
 * and in none of the excluded ones.
 */
final readonly class CompositeArea implements Area{

	/**
	 * @param list<Area> $included
	 * @param list<Area> $excluded
	 */
	public function __construct(
		private array $included = [],
		private array $excluded = []
	){
	}

	public function include(Area ...$areas) : self{
		return new self([...$this->included, ...array_values($areas)], $this->excluded);
	}

	public function exclude(Area ...$areas) : self{
		return new self($this->included, [...$this->excluded, ...array_values($areas)]);
	}

	public function contains(Vector3 $position) : bool{
		$isIncluded = false;
		foreach($this->included as $area){
			if($area->contains($position)){
				$isIncluded = true;
				break;
			}
		}
		if(!$isIncluded){
			return false;
		}

		foreach($this->excluded as $area){
			if($area->contains($position)){
				return false;
			}
		}

		return true;
	}

	public function containsBlock(Vector3 $position) : bool{
		return $this->contains(new Vector3($position->getFloorX() + 0.5, $position->getFloorY() + 0.5, $position->getFloorZ() + 0.5));
	}
}