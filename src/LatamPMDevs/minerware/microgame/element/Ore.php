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

use LatamPMDevs\minerware\language\TranslationKeys;
use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use function array_rand;

/**
 * The ores players dig through.
 */
enum Ore {
	case COAL;
	case DIAMOND;
	case EMERALD;
	case GOLD;
	case IRON;
	case LAPIS_LAZULI;
	case REDSTONE;

	public static function choose() : self {
		return self::cases()[array_rand(self::cases())];
	}

	public function getBlock() : Block {
		return match ($this) {
			self::COAL => VanillaBlocks::COAL_ORE(),
			self::DIAMOND => VanillaBlocks::DIAMOND_ORE(),
			self::EMERALD => VanillaBlocks::EMERALD_ORE(),
			self::GOLD => VanillaBlocks::GOLD_ORE(),
			self::IRON => VanillaBlocks::IRON_ORE(),
			self::LAPIS_LAZULI => VanillaBlocks::LAPIS_LAZULI_ORE(),
			self::REDSTONE => VanillaBlocks::REDSTONE_ORE()
		};
	}

	public function getNameKey() : string {
		return match ($this) {
			self::COAL => TranslationKeys::TEXT_BLOCK_COAL_ORE,
			self::DIAMOND => TranslationKeys::TEXT_BLOCK_DIAMOND_ORE,
			self::EMERALD => TranslationKeys::TEXT_BLOCK_EMERALD_ORE,
			self::GOLD => TranslationKeys::TEXT_BLOCK_GOLD_ORE,
			self::IRON => TranslationKeys::TEXT_BLOCK_IRON_ORE,
			self::LAPIS_LAZULI => TranslationKeys::TEXT_BLOCK_LAPIS_LAZULI_ORE,
			self::REDSTONE => TranslationKeys::TEXT_BLOCK_REDSTONE_ORE
		};
	}
}
