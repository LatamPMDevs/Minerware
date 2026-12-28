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

namespace LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\leaderboard\entity;

use Closure;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\leaderboard\Leaderboard;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\leaderboard\LeaderboardEntry;
use pocketmine\entity\Location;
use pocketmine\entity\Skin;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\player\Player;

/**
 * A floating text with the best players of a {@see Leaderboard}.
 */
final class LeaderboardText extends LeaderboardEntity{

	/**
	 * @param Closure(?Player, list<LeaderboardEntry>) : string $formatNameTag
	 * @param ?Closure(Player, LeaderboardEntity) : void        $onUse
	 */
	public function __construct(
		Location $location,
		Skin $skin,
		Leaderboard $leaderboard,
		private readonly Closure $formatNameTag,
		?Closure $onUse = null,
		?CompoundTag $nbt = null
	){
		parent::__construct($location, $skin, $leaderboard, $onUse, $nbt);
	}

	protected function initEntity(CompoundTag $nbt) : void{
		parent::initEntity($nbt);
		$this->setSkin(self::getInvisibleSkin());
	}

	protected function getInitialGravity() : float{
		return 0.0;
	}

	protected function buildNameTag(?Player $viewer) : string{
		return ($this->formatNameTag)($viewer, $this->leaderboard->getEntries());
	}
}