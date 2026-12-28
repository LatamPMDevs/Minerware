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
use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\leaderboard\Leaderboard;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\leaderboard\LeaderboardEntry;
use pocketmine\entity\Location;
use pocketmine\entity\Skin;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\player\Player;
use Ramsey\Uuid\Exception\InvalidUuidStringException;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

/**
 * Scaled NPC wearing the skin of the player at a specific 1-based rank of a {@see Leaderboard}.
 */
final class TopPlayerNpc extends LeaderboardEntity{

	public const DEFAULT_SCALE = 0.6;

	private const TAG_RANK = "Rank"; //TAG_Int
	private const TAG_HOLDER = "Holder"; //TAG_String, UUID of the ranked player

	private int $rank = 1;

	private ?UuidInterface $holderUuid = null;

	private bool $skinSynced = false;

	private bool $waitingForSkin = false;

	/** @var ?Closure(UuidInterface, Skin) : void */
	private ?Closure $skinChangeHook = null;

	/**
	 * @param Closure(?Player, int, ?LeaderboardEntry) : string        $formatNameTag
	 * @param ?Closure(Player, LeaderboardEntity) : void               $onUse
	 * @param ?Closure(LeaderboardEntry, Closure(?Skin) : void) : void $loadSkin      asks for the skin of someone offline
	 */
	public function __construct(
		Location $location,
		Skin $skin,
		Leaderboard $leaderboard,
		private readonly Closure $formatNameTag,
		?Closure $onUse = null,
		private readonly ?Closure $loadSkin = null,
		?CompoundTag $nbt = null
	){
		parent::__construct($location, $skin, $leaderboard, $onUse, $nbt);
	}

	protected function initEntity(CompoundTag $nbt) : void{
		$rawHolder = $nbt->getString(self::TAG_HOLDER, "");

		$this->rank = $nbt->getInt(self::TAG_RANK, 1);
		if($rawHolder !== ""){
			try{
				$this->holderUuid = Uuid::fromString($rawHolder);
			}catch(InvalidUuidStringException){
				$this->holderUuid = null;
			}
		}

		parent::initEntity($nbt);
		$this->setScale(self::DEFAULT_SCALE);

		$this->skinChangeHook = function(UuidInterface $uuid, Skin $skin) : void{
			if($this->holderUuid?->equals($uuid) === true){
				$this->applySkin($skin);
			}
		};
		$this->leaderboard->getSkinChangeHooks()->add($this->skinChangeHook);
	}

	protected function onDispose() : void{
		if($this->skinChangeHook !== null){
			$this->leaderboard->getSkinChangeHooks()->remove($this->skinChangeHook);
			$this->skinChangeHook = null;
		}

		parent::onDispose();
	}

	public function saveNBT() : CompoundTag{
		$nbt = parent::saveNBT();

		$nbt->setInt(self::TAG_RANK, $this->rank);
		if($this->holderUuid !== null){
			$nbt->setString(self::TAG_HOLDER, $this->holderUuid->toString());
		}

		return $nbt;
	}

	public function getRank() : int{
		return $this->rank;
	}

	public function setRank(int $rank) : self{
		if($rank < 1){
			throw new InvalidArgumentException("TopPlayerNpc rank must be >= 1, got $rank");
		}

		$this->rank = $rank;
		$this->skinSynced = false;

		if($this->leaderboard->isLoaded()){
			$this->onLeaderboardChange($this->leaderboard);
		}
		$this->refreshNameTag();

		return $this;
	}

	private function applySkin(Skin $skin) : void{
		$this->waitingForSkin = false;
		$this->wearSkin($skin);
	}

	private function wearSkin(Skin $skin) : void{
		$this->setSkin($skin);
		$this->sendSkin();
	}

	protected function onLeaderboardChange(Leaderboard $leaderboard) : void{
		$entry = $leaderboard->getEntry($this->rank);
		$holder = $entry?->uuid;
		$sameHolder = ($holder === null && $this->holderUuid === null)
			|| ($holder !== null && $this->holderUuid !== null && $holder->equals($this->holderUuid));

		if($this->skinSynced && $sameHolder){
			return;
		}

		$this->holderUuid = $holder;
		$this->skinSynced = true;

		$online = $holder === null ? null : $this->getWorld()->getServer()->getPlayerByUUID($holder);
		if($holder !== null && $online !== null){
			$this->applySkin($online->getSkin());
		}elseif($entry !== null && $this->loadSkin !== null){
			$this->wearSavedSkin($entry, $this->loadSkin);
		}else{
			$this->applySkin(self::getInvisibleSkin());
		}
	}

	/**
	 * Wears the skin the game has for someone once it answers, unless there is another one by then.
	 *
	 * @param Closure(LeaderboardEntry, Closure(?Skin) : void) : void $loadSkin
	 */
	private function wearSavedSkin(LeaderboardEntry $entry, Closure $loadSkin) : void{
		$this->waitingForSkin = true;
		$loadSkin($entry, function(?Skin $skin) use ($entry) : void{
			if($this->waitingForSkin && $this->holderUuid?->equals($entry->uuid) === true && !$this->isClosed()){
				$this->applySkin($skin ?? self::getInvisibleSkin());
			}
		});

		if($this->waitingForSkin){
			$this->wearSkin(self::getInvisibleSkin()); // meanwhile
		}
	}

	protected function buildNameTag(?Player $viewer) : string{
		return ($this->formatNameTag)($viewer, $this->rank, $this->leaderboard->getEntry($this->rank));
	}
}