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

namespace LatamPMDevs\minerware\arena\stage;

use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\map\MinerwareMap;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\world\World;

/**
 * The ring of invisible bedrock that keeps players on the platform.
 */
final class ArenaWalls {

	private const HEIGHT = 30; //blocks above the platform

	public function __construct(
		private readonly MinerwareMap $map,
		private readonly World $world
	) {
	}

	/**
	 * They are there until this journal is restored.
	 */
	public function raise(StageJournal $journal) : void {
		$block = VanillaBlocks::INVISIBLE_BEDROCK();
		$min = $this->map->getPlatformMinPos()->subtract(1, 0, 1);
		$max = $this->map->getPlatformMaxPos()->add(1, self::HEIGHT, 1);
		$changes = new BlockChanges($this->world);

		$changes->addFill($min, new Vector3($min->x, $max->y, $max->z), $block);
		$changes->addFill($min, new Vector3($max->x, $max->y, $min->z), $block);
		$changes->addFill($max, new Vector3($max->x, $min->y, $min->z), $block);
		$changes->addFill($max, new Vector3($min->x, $min->y, $max->z), $block);

		$journal->build($changes);
	}
}
