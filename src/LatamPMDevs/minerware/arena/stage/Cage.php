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

namespace LatamPMDevs\minerware\arena\stage;

use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\PlayableArea;
use LatamPMDevs\minerware\block\BlockChanges;
use pocketmine\block\Block;
use pocketmine\math\Vector3;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\world\Position;

/**
 * An open glass box in the air.
 */
final class Cage {

	private const RADIUS = 3; //blocks from its center to its walls
	private const HEIGHT = 4; //blocks above its floor

	private Vector3 $position;

	private bool $isRaised = false;

	private bool $isBuilt = false; //its blocks are written some time after it is raised

	/** @var array<int, Player> entity ID => who is inside, or will be when it is built */
	private array $players = [];

	/**
	 * @param Vector3 $mapPosition the center of its floor, where the map has it
	 */
	public function __construct(
		private readonly Arena $arena,
		private readonly Vector3 $mapPosition,
		private readonly Block $material
	) {
		$this->position = $mapPosition;
	}

	/**
	 * It is there until this journal is restored. Then it has to be reset.
	 *
	 * @param ?float $y the height of its floor, or null for the one the map has
	 */
	public function raise(StageJournal $journal, ?float $y = null) : void {
		$this->position = new Vector3($this->mapPosition->x, $y ?? $this->mapPosition->y, $this->mapPosition->z);
		$this->isRaised = true;
		$journal->build($this->createBox(), function () : void {
			$this->isBuilt = true;
			foreach ($this->players as $player) {
				$this->teleportInside($player);
			}
		});
	}

	/**
	 * Forgets who was inside, for the next microgame.
	 */
	public function reset() : void {
		$this->isRaised = false;
		$this->isBuilt = false;
		$this->players = [];
	}

	/**
	 * The floor and the four walls.
	 */
	private function createBox() : BlockChanges {
		$min = $this->position->subtract(self::RADIUS, 0, self::RADIUS);
		$max = $this->position->add(self::RADIUS, self::HEIGHT, self::RADIUS);
		$changes = new BlockChanges($this->arena->getWorld());

		$changes->addFill($min, new Vector3($max->x, $min->y, $max->z), $this->material);
		$changes->addFill($min, new Vector3($min->x, $max->y, $max->z), $this->material);
		$changes->addFill($min, new Vector3($max->x, $max->y, $min->z), $this->material);
		$changes->addFill($max, new Vector3($max->x, $min->y, $min->z), $this->material);
		$changes->addFill($max, new Vector3($min->x, $min->y, $max->z), $this->material);

		return $changes;
	}

	public function isRaised() : bool {
		return $this->isRaised;
	}

	public function getArea() : PlayableArea {
		return PlayableArea::cuboid(
			$this->position->subtract(self::RADIUS, 0, self::RADIUS),
			$this->position->add(self::RADIUS, self::HEIGHT, self::RADIUS)
		);
	}

	public function contains(Player $player) : bool {
		return isset($this->players[$player->getId()]);
	}

	/**
	 * Takes the player inside, as soon as it is built. If the microgame does without cages, takes them back to the platform.
	 */
	public function addPlayer(Player $player) : void {
		$this->arena->resetPlayer($player, GameMode::ADVENTURE);
		$this->players[$player->getId()] = $player;
		if (!$this->isRaised) {
			$player->teleport($this->arena->selectSpawn($player));
		} elseif ($this->isBuilt) {
			$this->teleportInside($player);
		}
	}

	private function teleportInside(Player $player) : void {
		$player->teleport(Position::fromObject($this->position->up(2), $this->arena->getWorld()));
	}

	public function removePlayer(Player $player) : void {
		unset($this->players[$player->getId()]);
	}
}
