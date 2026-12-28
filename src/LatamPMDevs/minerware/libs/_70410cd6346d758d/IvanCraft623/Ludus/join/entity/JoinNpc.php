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

namespace LatamPMDevs\minerware\libs\_70410cd6346d758d\IvanCraft623\Ludus\join\entity;

use Closure;
use pocketmine\entity\EntityDataHelper;
use pocketmine\entity\EntityFactory;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\entity\Skin;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\world\World;

/**
 * Human {@see JoinEntity}. For another entity type, use {@see JoinEntityTrait} in your own class.
 */
final class JoinNpc extends Human implements JoinEntity{
	use JoinEntityTrait;

	public function __construct(
		Location $location,
		Skin $skin,
		private readonly JoinEntitySettings $joinSettings,
		?CompoundTag $nbt = null
	){
		parent::__construct($location, $skin, $nbt);
	}

	/**
	 * Tells PocketMine-MP how to load the saved NPCs again. Call it before the worlds are loaded: in `onLoad()`, or
	 * in `onEnable()` if your `plugin.yml` has `load: STARTUP`.
	 *
	 * @param string                         $saveId      something only your plugin uses, such as "spleef:join_npc"
	 * @param Closure() : JoinEntitySettings $getSettings called once an NPC is loaded
	 */
	public static function register(string $saveId, Closure $getSettings) : void{
		EntityFactory::getInstance()->register(
			self::class,
			static function(World $world, CompoundTag $nbt) use ($getSettings) : JoinNpc{
				return new JoinNpc(EntityDataHelper::parseLocation($nbt, $world), Human::parseSkinNBT($nbt), $getSettings(), $nbt);
			},
			[$saveId]
		);
	}

	protected function getJoinSettings() : JoinEntitySettings{
		return $this->joinSettings;
	}
}