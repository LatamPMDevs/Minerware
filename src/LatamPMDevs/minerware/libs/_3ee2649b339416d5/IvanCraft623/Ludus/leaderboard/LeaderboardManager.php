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

namespace LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\leaderboard;

use Closure;
use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\leaderboard\entity\LeaderboardEntity;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\leaderboard\entity\LeaderboardText;
use LatamPMDevs\minerware\libs\_3ee2649b339416d5\IvanCraft623\Ludus\leaderboard\entity\TopPlayerNpc;
use pocketmine\entity\EntityDataHelper;
use pocketmine\entity\EntityFactory;
use pocketmine\entity\Human;
use pocketmine\entity\Location;
use pocketmine\entity\Skin;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\plugin\PluginBase;
use pocketmine\world\World;
use function array_key_first;
use function count;

/**
 * Loads the leaderboards of a plugin and creates the texts and NPCs that show them.
 */
final class LeaderboardManager{

	/** @var array<string, Leaderboard> those that were asked for */
	private array $leaderboards = [];

	private readonly LeaderboardListener $listener;

	/**
	 * @param non-empty-array<string, LeaderboardSettings>             $settings name => settings, the first one is the default
	 * @param ?Closure(LeaderboardEntry, Closure(?Skin) : void) : void $loadSkin asks your game for the skin of someone offline, for the podium. It can answer later, with null if there is none. Without it, only those online are shown
	 */
	public function __construct(
		private readonly PluginBase $plugin,
		private readonly array $settings,
		private readonly ?Closure $loadSkin = null
	){
		if(count($settings) === 0){
			throw new InvalidArgumentException("At least one leaderboard is required");
		}

		$this->listener = new LeaderboardListener();
	}

	/**
	 * Tells PocketMine-MP how to load the saved texts and NPCs again. Call it before the worlds are loaded: in
	 * `onLoad()`, or in `onEnable()` if your `plugin.yml` has `load: STARTUP`.
	 *
	 * @param string                         $saveIdPrefix something only your plugin uses, such as its name
	 * @param Closure() : LeaderboardManager $getManager   called once an entity is loaded
	 */
	public static function registerEntities(string $saveIdPrefix, Closure $getManager) : void{
		$factory = EntityFactory::getInstance();

		$factory->register(
			LeaderboardText::class,
			static fn(World $world, CompoundTag $nbt) : LeaderboardText => $getManager()->buildText(
				EntityDataHelper::parseLocation($nbt, $world),
				Human::parseSkinNBT($nbt),
				LeaderboardEntity::parseLeaderboardName($nbt),
				$nbt
			),
			["$saveIdPrefix:leaderboard_text"]
		);
		$factory->register(
			TopPlayerNpc::class,
			static fn(World $world, CompoundTag $nbt) : TopPlayerNpc => $getManager()->buildTopPlayerNpc(
				EntityDataHelper::parseLocation($nbt, $world),
				Human::parseSkinNBT($nbt),
				LeaderboardEntity::parseLeaderboardName($nbt),
				$nbt
			),
			["$saveIdPrefix:top_player_npc"]
		);
	}

	/**
	 * Starts noticing when the best players connect or change their skin. Call it in `onEnable()`.
	 */
	public function enable() : void{
		$this->plugin->getServer()->getPluginManager()->registerEvents($this->listener, $this->plugin);
	}

	/**
	 * Returns a leaderboard, and starts loading it the first time.
	 *
	 * @param ?string $name null for the default one
	 */
	public function getLeaderboard(?string $name = null) : Leaderboard{
		$name ??= array_key_first($this->settings);
		$leaderboard = $this->leaderboards[$name] ?? null;
		if($leaderboard === null){
			$leaderboard = new Leaderboard($name, $this->getSettings($name)->fetchEntries);
			$this->leaderboards[$name] = $leaderboard;
			$this->listener->addLeaderboard($leaderboard);
			$leaderboard->refresh();
		}

		return $leaderboard;
	}

	/**
	 * Loads the leaderboards again. Those nobody has placed are left out, so they cost nothing.
	 */
	public function refresh() : void{
		foreach($this->leaderboards as $leaderboard){
			$leaderboard->refresh();
		}
	}

	/**
	 * Creates a floating text with the best players. Call `spawnToAll()` on it to place it.
	 *
	 * @param ?string $name null for the default leaderboard
	 */
	public function createText(Location $location, ?string $name = null) : LeaderboardText{
		return $this->buildText($location, LeaderboardEntity::getInvisibleSkin(), $this->getLeaderboard($name)->getName(), null);
	}

	/**
	 * Creates an NPC that looks like the best player. For the others, call `setRank()` on it. Call `spawnToAll()` to place it.
	 *
	 * @param ?string $name null for the default leaderboard
	 */
	public function createTopPlayerNpc(Location $location, ?string $name = null) : TopPlayerNpc{
		return $this->buildTopPlayerNpc($location, LeaderboardEntity::getInvisibleSkin(), $this->getLeaderboard($name)->getName(), null);
	}

	private function buildText(Location $location, Skin $skin, ?string $name, ?CompoundTag $nbt) : LeaderboardText{
		$leaderboard = $this->getSavedLeaderboard($name);
		$settings = $this->getSettings($leaderboard->getName());

		return new LeaderboardText($location, $skin, $leaderboard, $settings->formatText, $settings->onUse, $nbt);
	}

	private function buildTopPlayerNpc(Location $location, Skin $skin, ?string $name, ?CompoundTag $nbt) : TopPlayerNpc{
		$leaderboard = $this->getSavedLeaderboard($name);
		$settings = $this->getSettings($leaderboard->getName());

		return new TopPlayerNpc($location, $skin, $leaderboard, $settings->formatTopPlayerTag, $settings->onUse, $this->loadSkin, $nbt);
	}

	/**
	 * Entities saved with a leaderboard the game does not have show the default one, and remember theirs in case it comes back.
	 */
	private function getSavedLeaderboard(?string $name) : Leaderboard{
		return $this->getLeaderboard($name !== null && isset($this->settings[$name]) ? $name : null);
	}

	private function getSettings(string $name) : LeaderboardSettings{
		return $this->settings[$name] ?? throw new InvalidArgumentException("Unknown leaderboard '$name'");
	}
}