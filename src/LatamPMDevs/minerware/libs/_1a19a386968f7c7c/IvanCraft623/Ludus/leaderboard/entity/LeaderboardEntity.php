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

namespace LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\leaderboard\entity;

use Closure;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\entity\DynamicNameTagHuman;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\leaderboard\Leaderboard;
use pocketmine\entity\Location;
use pocketmine\entity\Skin;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\player\Player;
use function str_repeat;

/**
 * Base class for the entities that show a {@see Leaderboard}. They change only when it does.
 */
abstract class LeaderboardEntity extends DynamicNameTagHuman{

	private const INVISIBLE_GEOMETRY = '{"format_version":"1.12.0","minecraft:geometry":[{"description":{"identifier":"geometry.ludus_invisible","texture_width":64,"texture_height":64,"visible_bounds_width":2,"visible_bounds_height":1,"visible_bounds_offset":[0,1,0]},"bones":[]}]}';

	private const TAG_LEADERBOARD = "Leaderboard"; //TAG_String

	/** @var ?Closure(Leaderboard) : void */
	private ?Closure $changeHook = null;

	/** The one it was placed for, which the game may not have at the moment. */
	private string $savedLeaderboardName;

	/**
	 * @param ?Closure(Player, self) : void $onUse called when a player hits or taps the entity
	 */
	public function __construct(
		Location $location,
		Skin $skin,
		protected readonly Leaderboard $leaderboard,
		private readonly ?Closure $onUse = null,
		?CompoundTag $nbt = null
	){
		$this->savedLeaderboardName = ($nbt !== null ? self::parseLeaderboardName($nbt) : null) ?? $leaderboard->getName();
		parent::__construct($location, $skin, $nbt);
	}

	/**
	 * Returns the name of the leaderboard a saved entity showed, or null if it was saved without one.
	 */
	public static function parseLeaderboardName(CompoundTag $nbt) : ?string{
		return $nbt->getTag(self::TAG_LEADERBOARD) instanceof StringTag ? $nbt->getString(self::TAG_LEADERBOARD) : null;
	}

	/**
	 * Returns a bone-less transparent skin so only the nametag is rendered.
	 */
	public static function getInvisibleSkin() : Skin{
		return new Skin(
			"ludus_invisible",
			str_repeat("\x00", 64 * 64 * 4),
			"",
			"geometry.ludus_invisible",
			self::INVISIBLE_GEOMETRY
		);
	}

	protected function initEntity(CompoundTag $nbt) : void{
		parent::initEntity($nbt);

		$this->setNoClientPredictions();
		$this->setNameTagVisible();
		$this->setNameTagAlwaysVisible();

		$this->changeHook = $this->handleLeaderboardChange(...);
		$this->leaderboard->getChangeHooks()->add($this->changeHook);

		if($this->leaderboard->isLoaded()){
			$this->handleLeaderboardChange($this->leaderboard);
		}else{
			$this->refreshNameTag();
		}
	}

	public function getLeaderboard() : Leaderboard{
		return $this->leaderboard;
	}

	public function saveNBT() : CompoundTag{
		return parent::saveNBT()->setString(self::TAG_LEADERBOARD, $this->savedLeaderboardName);
	}

	protected function onDispose() : void{
		if($this->changeHook !== null){
			$this->leaderboard->getChangeHooks()->remove($this->changeHook);
			$this->changeHook = null;
		}

		parent::onDispose();
	}

	abstract protected function buildNameTag(?Player $viewer) : string;

	protected function onLeaderboardChange(Leaderboard $leaderboard) : void{
	}

	protected function resolveNameTag(Player $viewer) : string{
		return $this->buildNameTag($viewer);
	}

	public function attack(EntityDamageEvent $source) : void{
		$source->cancel();

		if($source instanceof EntityDamageByEntityEvent){
			$damager = $source->getDamager();
			if($damager instanceof Player && $this->onUse !== null){
				($this->onUse)($damager, $this);
			}
		}

		parent::attack($source);
	}

	public function onInteract(Player $player, Vector3 $clickPos) : bool{
		if($this->onUse !== null){
			($this->onUse)($player, $this);
		}

		return true;
	}

	private function handleLeaderboardChange(Leaderboard $leaderboard) : void{
		$this->onLeaderboardChange($leaderboard);
		$this->refreshNameTag();
	}

	protected function refreshNameTag() : void{
		$tag = $this->buildNameTag(null);

		if($tag !== $this->getNameTag()){
			$this->setNameTag($tag);
		}

		$this->refreshNameTags();
	}
}