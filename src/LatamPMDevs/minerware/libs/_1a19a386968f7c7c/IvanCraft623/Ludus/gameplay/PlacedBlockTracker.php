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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\gameplay;

use pocketmine\math\Vector3;
use pocketmine\world\World;
use function count;

/**
 * Remembers the blocks that players placed during a match.
 */
final class PlacedBlockTracker{

	/** @var array<int, true> World::blockHash() => true */
	private array $blocks = [];

	public function addBlock(int $x, int $y, int $z) : void{
		$this->blocks[World::blockHash($x, $y, $z)] = true;
	}

	public function removeBlock(int $x, int $y, int $z) : void{
		unset($this->blocks[World::blockHash($x, $y, $z)]);
	}

	public function isPlaced(int $x, int $y, int $z) : bool{
		return isset($this->blocks[World::blockHash($x, $y, $z)]);
	}

	/**
	 * Where the placed blocks are, for example to remove them between rounds.
	 *
	 * @return list<Vector3>
	 */
	public function getPositions() : array{
		$positions = [];

		foreach($this->blocks as $hash => $_){
			World::getBlockXYZ($hash, $x, $y, $z);
			$positions[] = new Vector3($x, $y, $z);
		}

		return $positions;
	}

	public function getCount() : int{
		return count($this->blocks);
	}

	public function clear() : void{
		$this->blocks = [];
	}
}