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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\entity;

use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Location;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\entity\Skin;
use pocketmine\event\entity\EntityDamageEvent;
use function str_repeat;

/**
 * A floating text, which can say something different to each player with {@see self::setNameTagForPlayer()}.
 *
 * It is for texts that last a moment: it goes away when its chunk unloads, so check {@see self::isClosed()} before using
 * one you kept. For a text that has to last the whole match, write an entity that is saved.
 */
final class FloatingTextEntity extends DynamicNameTagHuman implements NeverSavedWithChunkEntity{

	public function __construct(Location $location, string $nameTag = ""){
		parent::__construct($location, new Skin("ludus_floating_text", str_repeat("\x00", 8192)));

		$this->setScale(0.01); // with a transparent skin: setInvisible() would hide the text too
		$this->setNameTagAlwaysVisible();

		if($nameTag !== ""){
			$this->setNameTag($nameTag);
		}
	}

	protected function getInitialSizeInfo() : EntitySizeInfo{
		return new EntitySizeInfo(0.01, 0.01);
	}

	protected function getInitialGravity() : float{
		return 0.0;
	}

	public function attack(EntityDamageEvent $source) : void{
		$source->cancel();
	}
}