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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\entity;

use Closure;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\entity\DynamicNameTagTrait;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\JoinAvailability;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\join\JoinAvailabilityProvider;
use pocketmine\entity\Entity;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\player\Player;

/**
 * Turns any entity into a {@see JoinEntity}: it can't be hurt, reacts to hits and interactions, and refreshes its
 * nametag only when the {@see JoinAvailabilityProvider} says that something changed.
 *
 * {@see self::getJoinSettings()} is needed while the entity is being constructed, so set the settings before calling
 * the parent constructor (a promoted property already is).
 *
 * @phpstan-require-extends Entity
 * @phpstan-require-implements JoinEntity
 */
trait JoinEntityTrait{
	use DynamicNameTagTrait;

	private const TAG_FILTER = "Filter"; //TAG_String, only when set
	private const TAG_SCALE = "Scale"; //TAG_Float, PocketMine-MP does not save it

	private ?string $filter = null;

	private ?JoinAvailability $availability = null;

	/** @var ?Closure() : void */
	private ?Closure $availabilityHook = null;

	abstract protected function getJoinSettings() : JoinEntitySettings;

	protected function initEntity(CompoundTag $nbt) : void{
		parent::initEntity($nbt);

		$filter = $nbt->getString(self::TAG_FILTER, "");

		$this->filter = $filter === "" ? null : $filter;
		$this->setScale($nbt->getFloat(self::TAG_SCALE, 1.0));
		$this->setNoClientPredictions();
		$this->setNameTagVisible();
		$this->setNameTagAlwaysVisible();

		$this->availabilityHook = $this->refreshNameTag(...);
		$this->getJoinSettings()->availabilityProvider->getChangeHooks()->add($this->availabilityHook);
		$this->refreshNameTag();
	}

	protected function onDispose() : void{
		if($this->availabilityHook !== null){
			$this->getJoinSettings()->availabilityProvider->getChangeHooks()->remove($this->availabilityHook);
			$this->availabilityHook = null;
		}

		parent::onDispose();
	}

	public function saveNBT() : CompoundTag{
		$nbt = parent::saveNBT();

		$nbt->setFloat(self::TAG_SCALE, $this->getScale());
		if($this->filter !== null){
			$nbt->setString(self::TAG_FILTER, $this->filter);
		}

		return $nbt;
	}

	public function getFilter() : ?string{
		return $this->filter;
	}

	public function setFilter(?string $filter) : self{
		$this->filter = $filter === "" ? null : $filter;
		$this->refreshNameTag();
		return $this;
	}

	public function attack(EntityDamageEvent $source) : void{
		$source->cancel();

		if($source instanceof EntityDamageByEntityEvent){
			$damager = $source->getDamager();
			if($damager instanceof Player){
				($this->getJoinSettings()->onUse)($damager, $this);
			}
		}

		parent::attack($source);
	}

	public function onInteract(Player $player, Vector3 $clickPos) : bool{
		($this->getJoinSettings()->onUse)($player, $this);
		return true;
	}

	public function refreshNameTag() : void{
		$this->availability = $this->getJoinSettings()->availabilityProvider->getAvailability($this->filter);

		$tag = $this->buildNameTag(null);
		if($tag !== $this->getNameTag()){
			$this->setNameTag($tag);
		}

		$this->refreshNameTags();
	}

	protected function resolveNameTag(Player $viewer) : string{
		return $this->buildNameTag($viewer);
	}

	private function buildNameTag(?Player $viewer) : string{
		$this->availability ??= $this->getJoinSettings()->availabilityProvider->getAvailability($this->filter);

		return ($this->getJoinSettings()->formatNameTag)($viewer, $this->availability, $this->filter);
	}
}