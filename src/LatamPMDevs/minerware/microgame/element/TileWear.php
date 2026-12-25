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

namespace LatamPMDevs\minerware\microgame\element;

use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;

/**
 * How worn a tile of the floor is. There are two colors, so tiles stand out from the ones next to them.
 */
enum TileWear {
	case QUARTZ;
	case POLISHED_DIORITE;
	case DIORITE;

	case POLISHED_ANDESITE;
	case ANDESITE;
	case COBBLESTONE;

	public function getBlock() : Block {
		return match ($this) {
			self::QUARTZ => VanillaBlocks::QUARTZ(),
			self::POLISHED_DIORITE => VanillaBlocks::POLISHED_DIORITE(),
			self::DIORITE => VanillaBlocks::DIORITE(),
			self::POLISHED_ANDESITE => VanillaBlocks::POLISHED_ANDESITE(),
			self::ANDESITE => VanillaBlocks::ANDESITE(),
			self::COBBLESTONE => VanillaBlocks::COBBLESTONE()
		};
	}

	/**
	 * Returns null if the tile falls next.
	 */
	public function getNext() : ?self {
		return match ($this) {
			self::QUARTZ => self::POLISHED_DIORITE,
			self::POLISHED_DIORITE => self::DIORITE,
			self::POLISHED_ANDESITE => self::ANDESITE,
			self::ANDESITE => self::COBBLESTONE,
			self::DIORITE, self::COBBLESTONE => null
		};
	}
}
