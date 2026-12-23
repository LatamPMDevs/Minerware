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

namespace LatamPMDevs\minerware\block;

use Closure;
use pocketmine\block\Block;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\math\Vector3;
use pocketmine\world\format\Chunk;
use pocketmine\world\World;
use function array_flip;
use function array_keys;
use function count;
use function max;
use function min;

/**
 * Blocks to put in a world with a {@see BlockWriter}. Nothing changes until then. A block added twice keeps the last one.
 *
 * @phpstan-import-type BlockPosHash from World
 * @phpstan-import-type ChunkPosHash from World
 */
final class BlockChanges {

	/** @var array<BlockPosHash, int> block hash => state ID, which can travel to a worker */
	private array $states = [];

	public function __construct(private readonly World $world) {
	}

	/**
	 * @param array<BlockPosHash, int> $states block hash => state ID
	 */
	public static function fromStates(World $world, array $states) : self {
		$changes = new self($world);
		$changes->states = $states;

		return $changes;
	}

	public function getWorld() : World {
		return $this->world;
	}

	public function isEmpty() : bool {
		return count($this->states) === 0;
	}

	/**
	 * Puts a block at a position, unless it is above or below the world.
	 */
	public function addBlock(Vector3 $position, Block $block) : void {
		$x = $position->getFloorX();
		$y = $position->getFloorY();
		$z = $position->getFloorZ();

		if ($this->world->isInWorld($x, $y, $z)) {
			$this->states[World::blockHash($x, $y, $z)] = $block->getStateId();
		}
	}

	/**
	 * Fills the box between two corners, both included.
	 */
	public function addFill(Vector3 $corner1, Vector3 $corner2, Block $block) : void {
		$stateId = $block->getStateId();

		$this->fill($corner1, $corner2, static fn () : int => $stateId);
	}

	/**
	 * Same as {@see self::addFill()}, asking which block goes in each position.
	 *
	 * @param Closure() : Block $chooseBlock
	 */
	public function addGeneratedFill(Vector3 $corner1, Vector3 $corner2, Closure $chooseBlock) : void {
		$this->fill($corner1, $corner2, static fn () : int => $chooseBlock()->getStateId());
	}

	/**
	 * @param Closure() : int $chooseStateId
	 */
	private function fill(Vector3 $corner1, Vector3 $corner2, Closure $chooseStateId) : void {
		$min = Vector3::minComponents($corner1, $corner2)->floor();
		$max = Vector3::maxComponents($corner1, $corner2)->floor();
		$minY = max($this->world->getMinY(), $min->getFloorY());
		$maxY = min($this->world->getMaxY() - 1, $max->getFloorY());

		for ($x = $min->getFloorX(); $x <= $max->x; $x++) {
			for ($z = $min->getFloorZ(); $z <= $max->z; $z++) {
				for ($y = $minY; $y <= $maxY; $y++) {
					$this->states[World::blockHash($x, $y, $z)] = $chooseStateId();
				}
			}
		}
	}

	/**
	 * Adds the blocks of others, except where this one already has something.
	 */
	public function addMissing(self $changes) : void {
		$this->states += $changes->states;
	}

	/**
	 * @return array<ChunkPosHash, array<BlockPosHash, int>> chunk hash => block hash => state ID
	 */
	public function getStatesByChunk() : array {
		$statesByChunk = [];

		foreach ($this->states as $blockHash => $stateId) {
			World::getBlockXYZ($blockHash, $x, $y, $z);
			$statesByChunk[World::chunkHash($x >> 4, $z >> 4)][$blockHash] = $stateId;
		}

		return $statesByChunk;
	}

	/**
	 * Writes some of these states in a chunk, which can be a copy in another thread.
	 *
	 * @param array<BlockPosHash, int> $states block hash => state ID
	 * @return array<BlockPosHash, int> the same, with what there was before
	 */
	public static function writeStates(Chunk $chunk, array $states) : array {
		$oldStates = [];

		foreach ($states as $blockHash => $stateId) {
			World::getBlockXYZ($blockHash, $x, $y, $z);
			$x &= Chunk::COORD_MASK;
			$z &= Chunk::COORD_MASK;

			$oldStates[$blockHash] = $chunk->getBlockStateId($x, $y, $z);
			$chunk->setBlockStateId($x, $y, $z, $stateId);
		}

		return $oldStates;
	}

	/**
	 * Removes the tiles of the blocks that are replaced, so a chest over another one does not keep its items.
	 *
	 * @param array<BlockPosHash, int> $states block hash => state ID
	 */
	public static function closeTiles(Chunk $chunk, array $states) : void {
		if (count($chunk->getTiles()) === 0) {
			return;
		}

		foreach ($states as $blockHash => $_) {
			World::getBlockXYZ($blockHash, $x, $y, $z);
			$chunk->getTile($x & Chunk::COORD_MASK, $y, $z & Chunk::COORD_MASK)?->close();
		}
	}

	/**
	 * Creates the tiles of the blocks that need one, such as chests, once the blocks are in the world.
	 */
	public function createTiles() : void {
		$registry = RuntimeBlockStateRegistry::getInstance();

		foreach (array_flip($this->states) as $stateId => $_) { // each state once
			if ($registry->fromStateId($stateId)->getIdInfo()->getTileClass() === null) {
				continue;
			}

			foreach (array_keys($this->states, $stateId, true) as $blockHash) {
				World::getBlockXYZ($blockHash, $x, $y, $z);
				$block = $registry->fromStateId($stateId);
				$block->position($this->world, $x, $y, $z);
				$block->writeStateToWorld();
			}
		}
	}
}
