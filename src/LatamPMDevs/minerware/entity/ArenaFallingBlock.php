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

namespace LatamPMDevs\minerware\entity;

use pocketmine\block\Block;
use pocketmine\entity\Location;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\entity\object\FallingBlock as PMFallingBlock;
use pocketmine\math\Vector3;
use pocketmine\world\World;

/**
 * A falling block that disappears after a while, even if it never lands.
 */
final class ArenaFallingBlock extends PMFallingBlock implements NeverSavedWithChunkEntity {

	public function __construct(Location $location, Block $block, private readonly int $maxLifeTicks) {
		parent::__construct($location, $block);
	}

	/**
	 * Creates one that falls from where a block is.
	 */
	public static function create(World $world, Vector3 $blockPosition, Block $block, int $maxLifeTicks) : self {
		return new self(Location::fromObject($blockPosition->add(0.5, 0, 0.5), $world), $block, $maxLifeTicks);
	}

	protected function entityBaseTick(int $tickDiff = 1) : bool {
		if ($this->closed) {
			return false;
		}

		if ($this->ticksLived >= $this->maxLifeTicks) {
			$this->flagForDespawn();
			return true;
		}

		return parent::entityBaseTick($tickDiff);
	}

	public function canSaveWithChunk() : bool {
		return false;
	}
}