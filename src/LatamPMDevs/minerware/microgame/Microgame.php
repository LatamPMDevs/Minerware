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

namespace LatamPMDevs\minerware\microgame;

use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\languages\Translator;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\arena\ArenaEventHandler;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\arena\phase\PhasePolicy;
use LatamPMDevs\minerware\libs\_1a19a386968f7c7c\IvanCraft623\Ludus\gameplay\Countdown;
use LatamPMDevs\minerware\arena\Arena;
use LatamPMDevs\minerware\arena\phase\IngamePhase;
use LatamPMDevs\minerware\arena\PlayableArea;
use LatamPMDevs\minerware\arena\stage\StageJournal;
use LatamPMDevs\minerware\block\BlockChanges;
use LatamPMDevs\minerware\event\MicrogameEndEvent;
use LatamPMDevs\minerware\event\MicrogameStartEvent;
use LatamPMDevs\minerware\event\PlayerLoseMicrogameEvent;
use LatamPMDevs\minerware\event\PlayerWinMicrogameEvent;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\Placeholders;
use pocketmine\block\VanillaBlocks;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\Server;
use function array_filter;
use function array_intersect_key;
use function array_search;
use function max;

/**
 * One microgame of a match. Extend it and register the class in {@see MicrogameRegistry}: docs/new-microgames.md shows how.
 *
 * It is the event handler of its {@see IngamePhase}: its public methods that take an event only get those of its arena,
 * and only while it is played.
 *
 * @phpstan-import-type Replacements from Messenger
 */
abstract class Microgame extends ArenaEventHandler {

	public const DEFAULT_REWARD_POINTS = 1;

	private const TIME_BAR_INTERVAL_TICKS = 3; //between two changes of the XP bar

	private const START_TITLE_FADE_TICKS = 10;
	private const START_TITLE_STAY_TICKS = 40;

	protected readonly Messenger $messenger;

	protected readonly Translator $translator;

	private readonly Countdown $countdown;

	/** Writes the blocks the game changes, and undoes them when it ends. */
	protected readonly StageJournal $journal;

	private PlayableArea $playableArea;

	private int $elapsedTicks = 0; //with the stage ready

	/** @var array<int, Player> by entity ID */
	private array $winners = [];

	/** @var array<int, Player> by entity ID */
	private array $losers = [];

	private bool $isFinished = false;

	public function __construct(protected readonly Arena $arena) {
		$this->messenger = $arena->getMessenger();
		$this->translator = $this->messenger->getTranslator();
		$this->countdown = new Countdown();
		$this->journal = new StageJournal($arena->getWorld(), $arena->getBuildTracker());
		$this->playableArea = $this->createPlayableArea();
	}

	/**
	 * The language key of its name.
	 */
	abstract public static function getNameKey() : string;

	abstract public static function getType() : MicrogameType;

	abstract public function getDurationSeconds() : int;

	/**
	 * Points given to whoever wins.
	 */
	public function getRewardPoints() : int {
		return match (static::getType()) {
			MicrogameType::NORMAL => self::DEFAULT_REWARD_POINTS,
			MicrogameType::BOSS => 3
		};
	}

	/**
	 * What players can do besides walking: nothing by default. Add only what the game needs.
	 *
	 * @return list<PlayerAction>
	 */
	public function getAllowedActions() : array {
		return [];
	}

	/**
	 * Where players can interact with or change blocks. Defaults to the platform and the space above it.
	 */
	protected function createPlayableArea() : PlayableArea {
		return $this->arena->getMap()->getDefaultPlayableArea();
	}

	public function getPlayableArea() : PlayableArea {
		return $this->playableArea;
	}

	protected function setPlayableArea(PlayableArea $area) : void {
		$this->playableArea = $area;
	}

	/**
	 * @internal used by {@see IngamePhase}
	 */
	final public function getPolicy() : PhasePolicy {
		$actions = $this->getAllowedActions();
		$isAllowed = static fn (PlayerAction $action) : bool => array_search($action, $actions, true) !== false;
		$cages = $this->arena->getCages();
		$playableArea = $cages->isRaised() ? $this->playableArea->exclude($cages->getArea()) : $this->playableArea;

		return new PhasePolicy(
			allowBlockBreak: $isAllowed(PlayerAction::BREAK_BLOCKS),
			allowBlockPlace: $isAllowed(PlayerAction::PLACE_BLOCKS),
			allowBlockInteract: $isAllowed(PlayerAction::USE_BLOCKS),
			allowPvp: $isAllowed(PlayerAction::ATTACK_PLAYERS),
			allowDamage: $isAllowed(PlayerAction::TAKE_DAMAGE),
			allowHunger: $isAllowed(PlayerAction::GET_HUNGRY),
			allowItemDrop: $isAllowed(PlayerAction::DROP_ITEMS),
			allowItemPickup: $isAllowed(PlayerAction::PICK_UP_ITEMS),
			allowInventoryEdit: $isAllowed(PlayerAction::MOVE_ITEMS),
			allowBucketFill: $isAllowed(PlayerAction::FILL_BUCKETS),
			playableArea: $playableArea->toLudusArea()
		);
	}

	protected function getGameMode() : GameMode {
		return GameMode::ADVENTURE;
	}

	public function getArena() : Arena {
		return $this->arena;
	}

	/**
	 * How long is left. It does not count down while the stage is being built.
	 */
	public function getRemainingSeconds() : int {
		return $this->countdown->getRemainingSeconds();
	}

	final protected function getElapsedTicks() : int {
		return $this->elapsedTicks;
	}

	/**
	 * @internal used by {@see IngamePhase}
	 */
	final public function getCountdown() : Countdown {
		return $this->countdown;
	}

	/**
	 * Builds the stage, gives the players what they need and starts counting.
	 *
	 * @internal used by {@see IngamePhase}
	 */
	final public function start() : void {
		$stage = new BlockChanges($this->arena->getWorld());

		$this->buildStage($stage);

		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$this->arena->resetPlayer($player, $this->getGameMode());
			$this->preparePlayer($player);
		}

		$this->prepareSurroundings();
		$this->journal->build($stage, $this->onStageBuilt(...));

		$this->countdown->start($this->getDurationSeconds());
		(new MicrogameStartEvent($this))->call();
	}

	/**
	 * Adds the blocks the game changes in the arena. They are written later, and undone when the game ends.
	 */
	protected function buildStage(BlockChanges $stage) : void {
	}

	/**
	 * Gives a player their items, right after they are reset.
	 */
	protected function preparePlayer(Player $player) : void {
	}

	/**
	 * Shows a player what they have to do. Call it from {@see self::preparePlayer()}.
	 *
	 * @param Replacements $replacements
	 */
	protected function sendStartTitle(Player $player, string $key, array $replacements = []) : void {
		$text = $this->messenger->render($player, $key, $replacements);

		$player->sendTitle(" ", $text, self::START_TITLE_FADE_TICKS, self::START_TITLE_STAY_TICKS, self::START_TITLE_FADE_TICKS);
	}

	/**
	 * Raises the cages and walls the game uses. By default, both cages.
	 */
	protected function prepareSurroundings() : void {
		$this->arena->getCages()->raise($this->journal);
	}

	/**
	 * Called once the blocks of the stage are written.
	 */
	protected function onStageBuilt() : void {
	}

	/**
	 * Called every tick while the stage is ready.
	 *
	 * @internal used by {@see IngamePhase}
	 */
	final public function tick() : void {
		if ($this->isEveryoneCaged()) {
			$this->finish();
			return;
		}
		if ($this->countdown->tick()) {
			$this->onTimeUp();
			$this->finish();
			return;
		}

		if ($this->elapsedTicks % self::TIME_BAR_INTERVAL_TICKS === 0) {
			$this->updateTimeBar();
		}
		$this->update($this->elapsedTicks);
		$this->elapsedTicks++;
	}

	/**
	 * What the game does every tick, besides handling events. For something less frequent, use `%`.
	 *
	 * @param int $elapsedTicks since the game started: 0 the first time, once the stage is ready
	 */
	protected function update(int $elapsedTicks) : void {
	}

	/**
	 * Decides who wins when the time is over. The game finishes right after, and whoever has not won loses.
	 */
	protected function onTimeUp() : void {
	}

	private function isEveryoneCaged() : bool {
		$cages = $this->arena->getCages();

		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			if (!$cages->contains($player)) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Shows the time left in the XP bar of the players.
	 */
	private function updateTimeBar() : void {
		$progress = $this->countdown->getRemainingTicks() / ($this->getDurationSeconds() * Server::TARGET_TICKS_PER_SECOND);

		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$player->getXpManager()->setXpAndProgress($this->getRemainingSeconds(), $progress);
		}
	}

	/**
	 * Finishes the game: whoever is still playing wins or loses. The arena goes on to the next one in the same tick.
	 */
	protected function finish(bool $remainingWin = false) : void {
		foreach ($this->getRemainingPlayers() as $player) {
			if ($remainingWin) {
				$this->markAsWinner($player);
			} else {
				$this->markAsLoser($player);
			}
		}

		$this->isFinished = true;
	}

	/**
	 * Finishes the game when its time is over and whoever is left wins, except those who are already falling.
	 */
	protected function finishWithSurvivors() : void {
		$platformY = $this->arena->getMap()->getPlatformMinPos()->y;

		foreach ($this->getRemainingPlayers() as $player) {
			if ($player->getPosition()->y < $platformY) {
				$this->markAsLoser($player);
			}
		}

		$this->finish(remainingWin: true);
	}

	/**
	 * Whether the game has decided to finish. An admin can also end it before.
	 */
	public function isFinished() : bool {
		return $this->isFinished;
	}

	/**
	 * Undoes what the game changed.
	 *
	 * @internal used by {@see IngamePhase}
	 */
	final public function end() : void {
		$this->isFinished = true;

		$this->cleanUp();
		$this->journal->restore();

		(new MicrogameEndEvent($this))->call();
	}

	/**
	 * Undoes what the game changed besides blocks and entities, which are removed anyway.
	 */
	protected function cleanUp() : void {
	}

	/**
	 * Whether the player is in the arena and has neither won nor lost yet.
	 */
	public function isPlaying(Player $player) : bool {
		return $this->arena->getPlayers()->isActivePlayer($player) && !$this->isWinner($player) && !$this->isLoser($player);
	}

	public function isWinner(Player $player) : bool {
		return isset($this->winners[$player->getId()]);
	}

	public function isLoser(Player $player) : bool {
		return isset($this->losers[$player->getId()]);
	}

	/**
	 * Returns those who have neither won nor lost yet.
	 *
	 * @return array<int, Player> by entity ID
	 */
	public function getRemainingPlayers() : array {
		return array_filter($this->arena->getPlayers()->getActivePlayers(), $this->isPlaying(...));
	}

	/**
	 * @return array<int, Player> by entity ID
	 */
	public function getWinners() : array {
		return $this->winners;
	}

	/**
	 * @return array<int, Player> by entity ID
	 */
	public function getLosers() : array {
		return $this->losers;
	}

	/**
	 * Makes the player win, unless they have already won or lost, or are no longer in the arena.
	 */
	public function markAsWinner(Player $player) : void {
		if ($this->isPlaying($player)) {
			$this->winners[$player->getId()] = $player;
			(new PlayerWinMicrogameEvent($this, $player))->call();
		}
	}

	/**
	 * Makes the player lose, unless they have already won or lost, or are no longer in the arena.
	 */
	public function markAsLoser(Player $player) : void {
		if ($this->isPlaying($player)) {
			$this->losers[$player->getId()] = $player;
			(new PlayerLoseMicrogameEvent($this, $player))->call();
		}
	}

	/**
	 * Makes the player win and sends them to the winners cage.
	 */
	protected function cageAsWinner(Player $player) : void {
		if (!$this->arena->getPlayers()->isActivePlayer($player)) {
			return;
		}

		$this->markAsWinner($player);
		$this->arena->getCages()->winners->addPlayer($player);
	}

	/**
	 * Makes the player lose and sends them to the losers cage.
	 */
	protected function cageAsLoser(Player $player) : void {
		if (!$this->arena->getPlayers()->isActivePlayer($player)) {
			return;
		}

		$this->markAsLoser($player);
		$this->arena->getCages()->losers->addPlayer($player);
	}

	/**
	 * Called by {@see IngamePhase} when a player leaves the arena during the game: nothing of theirs may count anymore. Call the
	 * parent if you override it.
	 */
	public function onPlayerLeave(Player $player) : void {
		unset($this->winners[$player->getId()], $this->losers[$player->getId()]);
	}

	/**
	 * Tells the players how the game went.
	 *
	 * @internal used by {@see IngamePhase}
	 */
	final public function sendResults() : void {
		$results = new MicrogameResultMessages($this, $this->messenger);

		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			$results->sendWinners($player);
			$this->sendSummary($player);
			$results->sendOutcome($player);
		}
	}

	/**
	 * Tells a player how they did, once the game is over.
	 */
	abstract protected function sendSummary(Player $player) : void;

	/**
	 * Tells a player whether they won. Call it from {@see self::sendSummary()}. Says nothing if the game ended before they did either.
	 *
	 * @param Replacements $replacements
	 */
	protected function sendOutcomeMessage(Player $player, string $wonKey, string $lostKey, array $replacements = []) : void {
		if (!$this->isPlaying($player)) {
			$this->messenger->sendPlain($player, $this->isWinner($player) ? $wonKey : $lostKey, $replacements);
		}
	}

	/**
	 * Tells a player who has the highest score: several players if they are tied. Says nothing if nobody scored.
	 *
	 * @param string $key a text with {%players}
	 * @param string $scorePlaceholder what the text calls the score
	 * @param array<int, int> $scores player entity ID => score
	 * @param ?array<int, Player> $players only these, or null for everyone
	 */
	protected function sendTopScorers(Player $player, string $key, string $scorePlaceholder, array $scores, ?array $players = null) : void {
		$players ??= $this->arena->getPlayers()->getActivePlayers();
		$scores = array_intersect_key($scores, $players);
		$topScore = max([0, ...$scores]);
		if ($topScore === 0) {
			return;
		}

		$topScorers = array_intersect_key($players, array_filter($scores, static fn (int $score) : bool => $score === $topScore));

		$this->messenger->sendPlain($player, $key, [Placeholders::PLAYERS => $this->messenger->joinNames($player, $topScorers), $scorePlaceholder => $topScore]);
	}

	/**
	 * Removes the blocks players spawn on, which are above the platform.
	 */
	protected function clearMiniPlatforms(BlockChanges $stage) : void {
		foreach ($this->arena->getMap()->getMiniPlatforms() as $positions) {
			foreach ($positions as $position) {
				$stage->addBlock($position, VanillaBlocks::AIR());
			}
		}
	}

	/**
	 * Hits push, but they only hurt if {@see PlayerAction::TAKE_DAMAGE} is allowed.
	 *
	 * @priority LOW
	 */
	final public function onHarmlessHit(EntityDamageByEntityEvent $event) : void {
		if ($event->getEntity() instanceof Player && !$this->getPolicy()->allowDamage) {
			$event->setBaseDamage(0);
			foreach ($event->getModifiers() as $type => $_) { // such as the one of critical hits
				$event->setModifier(0, $type);
			}
		}
	}

	/**
	 * What players change while blocks are being written would be lost.
	 *
	 * @priority LOW
	 */
	final public function onInteractWhileBuilding(PlayerInteractEvent $event) : void {
		if ($this->arena->getBuildTracker()->isBuilding()) {
			$event->cancel();
		}
	}

	/**
	 * Whoever has already won or lost cannot be hurt.
	 *
	 * @priority LOW
	 */
	final public function onFinishedPlayerDamage(EntityDamageEvent $event) : void {
		$player = $event->getEntity();
		if ($player instanceof Player && !$this->isPlaying($player)) {
			$event->cancel();
		}
	}

	/**
	 * Whoever dies loses. A real death would take them out of the arena.
	 */
	public function onPlayerDeath(EntityDamageEvent $event, Player $victim, ?Player $killer) : void {
		$event->cancel();
		$this->cageAsLoser($victim);
	}
}