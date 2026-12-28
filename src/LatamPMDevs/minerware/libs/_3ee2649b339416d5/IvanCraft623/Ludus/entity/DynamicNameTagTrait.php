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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\entity;

use pocketmine\entity\Entity;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\network\mcpe\protocol\types\entity\StringMetadataProperty;
use pocketmine\player\Player;
use WeakMap;
use function spl_object_id;

/**
 * Lets an entity show a different name tag to each viewer, for example in their language. It is only sent when it changes.
 *
 * @phpstan-require-extends Entity
 */
trait DynamicNameTagTrait{

	/** @var ?WeakMap<Player, string> viewer => what only they see. Kept while they are away, so they see it again when they come back */
	private ?WeakMap $nameTagPerPlayer = null;

	/** @var array<int, string> viewer entity ID => last tag sent */
	private array $sentNameTags = [];

	/**
	 * What a player sees if {@see self::setNameTagForPlayer()} has not been called for them.
	 */
	protected function resolveNameTag(Player $viewer) : string{
		return $this->nameTag;
	}

	public function setNameTagForPlayer(Player $player, string $nameTag) : static{
		if($this->nameTagPerPlayer === null){
			/** @var WeakMap<Player, string> $nameTags */
			$nameTags = new WeakMap();
			$this->nameTagPerPlayer = $nameTags;
		}
		$this->nameTagPerPlayer[$player] = $nameTag;
		$this->refreshViewerNameTag($player);
		return $this;
	}

	public function getNameTagForPlayer(Player $player) : string{
		return $this->nameTagPerPlayer[$player] ?? $this->resolveNameTag($player);
	}

	protected function refreshNameTags() : void{
		foreach($this->getViewers() as $viewer){
			$this->refreshViewerNameTag($viewer);
		}
	}

	private function refreshViewerNameTag(Player $viewer) : void{
		if(!isset($this->getViewers()[spl_object_id($viewer)])){
			return;
		}

		$resolved = $this->getNameTagForPlayer($viewer);
		if(($this->sentNameTags[$viewer->getId()] ?? null) === $resolved){
			return;
		}

		$this->sendData([$viewer], [EntityMetadataProperties::NAMETAG => new StringMetadataProperty($resolved)]);
	}

	public function sendData(?array $targets, ?array $data = null) : void{
		$targets ??= $this->getViewers();
		$data ??= $this->getAllNetworkData();
		if(!isset($data[EntityMetadataProperties::NAMETAG])){
			parent::sendData($targets, $data);
			return;
		}

		foreach($targets as $target){
			$tag = $this->getNameTagForPlayer($target);
			$this->sentNameTags[$target->getId()] = $tag;
			parent::sendData([$target], [EntityMetadataProperties::NAMETAG => new StringMetadataProperty($tag)] + $data);
		}
	}

	protected function sendSpawnPacket(Player $player) : void{
		parent::sendSpawnPacket($player);
		unset($this->sentNameTags[$player->getId()]);
		$this->refreshViewerNameTag($player);
	}

	public function despawnFrom(Player $player, bool $send = true) : void{
		unset($this->sentNameTags[$player->getId()]);
		parent::despawnFrom($player, $send);
	}
}