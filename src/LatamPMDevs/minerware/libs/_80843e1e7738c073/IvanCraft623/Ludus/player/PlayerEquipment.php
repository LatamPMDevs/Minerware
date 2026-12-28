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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\player;

use pocketmine\entity\Human;
use pocketmine\item\Armor;
use pocketmine\item\Item;
use function array_values;

/**
 * Items and armour that are given together. It only touches the slots it has something for, so reset the player
 * before if they must have nothing else.
 */
final class PlayerEquipment{

	/** @var array<int, Item> inventory slot => item */
	private array $items = [];

	/** @var list<Armor> */
	private array $armor = [];

	/**
	 * @param int $slot inventory slot, 0 to 8 is the hotbar
	 *
	 * @return $this
	 */
	public function setItem(int $slot, Item $item) : self{
		$this->items[$slot] = $item;

		return $this;
	}

	/**
	 * Each piece goes to the slot of its kind.
	 *
	 * @return $this
	 */
	public function setArmor(Armor ...$pieces) : self{
		$this->armor = array_values($pieces);

		return $this;
	}

	public function equip(Human $human) : void{
		foreach($this->items as $slot => $item){
			$human->getInventory()->setItem($slot, $item);
		}
		foreach($this->armor as $piece){
			$human->getArmorInventory()->setItem($piece->getArmorSlot(), $piece);
		}
	}
}