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

namespace LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena;

use Closure;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\arena\phase\PhasePolicy;
use LatamPMDevs\minerware\libs\_67858f21a9f1ffba\IvanCraft623\Ludus\world\area\Area;
use pocketmine\block\BaseSign;
use pocketmine\block\Block;
use pocketmine\block\Dirt;
use pocketmine\block\Grass;
use pocketmine\block\Pumpkin;
use pocketmine\block\TNT;
use pocketmine\block\utils\CopperMaterial;
use pocketmine\block\Wood;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockExplodeEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\block\SignChangeEvent;
use pocketmine\event\entity\EntityCombustByEntityEvent;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityExplodeEvent;
use pocketmine\event\entity\EntityFrostWalkerEvent;
use pocketmine\event\entity\EntityItemPickupEvent;
use pocketmine\event\entity\EntityPreExplodeEvent;
use pocketmine\event\entity\EntityShootBowEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\entity\EntityTrampleFarmlandEvent;
use pocketmine\event\entity\ProjectileLaunchEvent;
use pocketmine\event\Event;
use pocketmine\event\EventPriority;
use pocketmine\event\inventory\CraftItemEvent;
use pocketmine\event\inventory\InventoryTransactionEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerBucketEmptyEvent;
use pocketmine\event\player\PlayerBucketFillEvent;
use pocketmine\event\player\PlayerDropItemEvent;
use pocketmine\event\player\PlayerExhaustEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemEnchantEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\inventory\transaction\action\DropItemAction;
use pocketmine\inventory\transaction\action\SlotChangeAction;
use pocketmine\item\Axe;
use pocketmine\item\EndCrystal;
use pocketmine\item\Fertilizer;
use pocketmine\item\FireCharge;
use pocketmine\item\FlintSteel;
use pocketmine\item\Item;
use pocketmine\item\ItemTypeIds;
use pocketmine\item\PaintingItem;
use pocketmine\item\SpawnEgg;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use function array_filter;
use function array_values;
use function method_exists;

/**
 * The only listener of a plugin for all its arenas. In this order:
 *
 * 1. At the lowest priority (HIGH for inventory transactions), it applies the {@see PhasePolicy} and stops spectators and those who are respawning from taking part.
 * 2. Its {@see ArenaEventDispatcher} sends each event to the {@see ArenaEventHandler} of its arena, and then to the one of the current phase.
 * 3. Last, it takes out of their arena whoever disconnects or teleports away.
 *
 * PocketMine-MP itself sorts the handlers by priority and skips the cancelled events.
 */
final class ArenaListener implements Listener{

	private readonly EventArenaFinder $arenaFinder;

	private readonly ArenaEventDispatcher $dispatcher;

	/** @var ?array{int, ?int} entity IDs of who was hit last and by what, if it was cancelled */
	private ?array $cancelledHit = null;

	/**
	 * @param ArenaManager<covariant Arena> $arenaManager
	 */
	public function __construct(
		private readonly PluginBase $plugin,
		private readonly ArenaManager $arenaManager
	){
		$this->arenaFinder = new EventArenaFinder($arenaManager);
		$this->dispatcher = new ArenaEventDispatcher($plugin, $this->arenaFinder);
	}

	/**
	 * Tells which arena an event belongs to, or null if none. Only needed for events that do not say it themselves: those
	 * with a player, an entity, a block or a world are found automatically.
	 *
	 * @template TEvent of Event
	 * @param class-string<TEvent>     $eventClass
	 * @param Closure(TEvent) : ?Arena $findArena
	 */
	public function registerCustomEvent(string $eventClass, Closure $findArena) : self{
		$this->arenaFinder->registerCustomEvent($eventClass, $findArena);

		return $this;
	}

	/**
	 * Starts listening and ticking the arenas. Call it once, when the plugin is enabled and after {@see self::registerCustomEvent()}.
	 */
	public function enable() : void{
		$pluginManager = $this->plugin->getServer()->getPluginManager();

		$this->arenaManager->startTicking($this->plugin->getScheduler());
		$pluginManager->registerEvents($this, $this->plugin);
		foreach($this->getPolicyRules() as $eventClass => $isAllowed){
			// Inventory menus read their clicks from this event at NORMAL, so they have to get it first.
			$priority = $eventClass === InventoryTransactionEvent::class ? EventPriority::HIGH : EventPriority::LOWEST;
			$pluginManager->registerEvent($eventClass, fn(Event $event) => $this->applyPolicy($event, $isAllowed), $priority, $this->plugin);
		}

		foreach($this->arenaManager->getEventHandlerClasses() as $handlerClass){
			$this->dispatcher->registerHandler($handlerClass);
		}
		$this->arenaManager->getEventHandlerClassHooks()->add($this->dispatcher->registerHandler(...));
	}

	/**
	 * What spectators and those who are respawning can never do, and players only if the policy says so.
	 *
	 * @return array<class-string<Event>, Closure(PhasePolicy, Event) : bool>
	 */
	private function getPolicyRules() : array{
		return [
			BlockBreakEvent::class => static fn(PhasePolicy $policy, Event $event) : bool =>
				$policy->allowBlockBreak && (!$event instanceof BlockBreakEvent || self::isBlockInside($policy, $event->getBlock()->getPosition())),
			BlockPlaceEvent::class => static fn(PhasePolicy $policy, Event $event) : bool =>
				$policy->allowBlockPlace && (!$event instanceof BlockPlaceEvent || self::isPlaceInside($policy, $event)),
			EntityFrostWalkerEvent::class => static fn(PhasePolicy $policy, Event $event) : bool =>
				$policy->allowBlockPlace && (!$event instanceof EntityFrostWalkerEvent || self::isBlockInside($policy, $event->getEntity()->getPosition()->down())),
			EntityItemPickupEvent::class => static fn(PhasePolicy $policy) : bool => $policy->allowItemPickup,
			EntityShootBowEvent::class => static fn(PhasePolicy $policy) : bool => true,
			EntityTrampleFarmlandEvent::class => static fn(PhasePolicy $policy, Event $event) : bool =>
				$policy->allowBlockBreak && (!$event instanceof EntityTrampleFarmlandEvent || self::isBlockInside($policy, $event->getBlock()->getPosition())),
			CraftItemEvent::class => static fn(PhasePolicy $policy) : bool => $policy->allowInventoryEdit,
			InventoryTransactionEvent::class => static fn(PhasePolicy $policy, Event $event) : bool =>
				$policy->allowInventoryEdit || ($policy->allowItemDrop && self::isOnlyDrop($event)),
			PlayerBucketEmptyEvent::class => static fn(PhasePolicy $policy, Event $event) : bool =>
				$policy->allowBlockPlace && (!$event instanceof PlayerBucketEmptyEvent || self::isBlockInside($policy, $event->getBlockClicked()->getPosition()->getSide($event->getBlockFace()))),
			PlayerBucketFillEvent::class => static fn(PhasePolicy $policy, Event $event) : bool =>
				$policy->allowBucketFill && (!$event instanceof PlayerBucketFillEvent || self::isBlockInside($policy, $event->getBlockClicked()->getPosition())),
			PlayerDropItemEvent::class => static fn(PhasePolicy $policy) : bool => $policy->allowItemDrop,
			PlayerExhaustEvent::class => static fn(PhasePolicy $policy) : bool => $policy->allowHunger,
			PlayerInteractEvent::class => static fn(PhasePolicy $policy) : bool => true,
			PlayerItemEnchantEvent::class => static fn(PhasePolicy $policy) : bool => $policy->allowInventoryEdit,
			SignChangeEvent::class => static fn(PhasePolicy $policy, Event $event) : bool =>
				$policy->allowBlockPlace && (!$event instanceof SignChangeEvent || self::isBlockInside($policy, $event->getSign()->getPosition()))
		];
	}

	/**
	 * @param Closure(PhasePolicy, Event) : bool $isAllowed
	 */
	private function applyPolicy(Event $event, Closure $isAllowed) : void{
		$player = $this->arenaFinder->findPlayer($event);
		$arena = $player !== null ? $this->arenaManager->getArenaByPlayer($player) : null;
		if($player === null || $arena === null || !method_exists($event, "cancel")){
			return;
		}

		if(self::isOut($arena, $player) || !$isAllowed($arena->getPhase()->getPolicy(), $event)){
			$event->cancel();
		}
	}

	private static function isBlockInside(PhasePolicy $policy, Vector3 $position) : bool{
		return $policy->playableArea === null || $policy->playableArea->containsBlock($position);
	}

	private static function isPlaceInside(PhasePolicy $policy, BlockPlaceEvent $event) : bool{
		$area = $policy->playableArea;
		if($area === null){
			return true;
		}

		foreach($event->getTransaction()->getBlocks() as [$x, $y, $z, $_]){
			if(!$area->containsBlock(new Vector3($x, $y, $z))){
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether they are in an arena but can't take part.
	 */
	private static function isOut(Arena $arena, Player $player) : bool{
		return $arena->getPlayers()->isSpectator($player) || $arena->getPlayers()->isRespawning($player);
	}

	/**
	 * Whether all that a player does is throw items out of their hotbar and inventory.
	 */
	private static function isOnlyDrop(Event $event) : bool{
		if(!$event instanceof InventoryTransactionEvent){
			return false;
		}

		$transaction = $event->getTransaction();
		$inventory = $transaction->getSource()->getInventory();

		foreach($transaction->getActions() as $action){
			$isTakenOut = $action instanceof SlotChangeAction && $action->getInventory() === $inventory &&
				self::isPartOf($action->getTargetItem(), $action->getSourceItem());
			if(!$isTakenOut && !$action instanceof DropItemAction){
				return false;
			}
		}

		return true;
	}

	/**
	 * Whether an item is what is left of another, or nothing.
	 */
	private static function isPartOf(Item $item, Item $whole) : bool{
		return $item->isNull() || ($item->canStackWith($whole) && $item->getCount() <= $whole->getCount());
	}

	/**
	 * It is only cancelled when they can do nothing with the block, because that also stops them from placing and breaking.
	 *
	 * @priority LOWEST
	 */
	public function onPlayerInteract(PlayerInteractEvent $event) : void{
		$policy = $this->arenaManager->getArenaByPlayer($event->getPlayer())?->getPhase()->getPolicy();
		if($policy === null){
			return;
		}

		$isBlockClick = $event->getAction() === PlayerInteractEvent::LEFT_CLICK_BLOCK || $event->getAction() === PlayerInteractEvent::RIGHT_CLICK_BLOCK;
		if($isBlockClick && !self::isBlockInside($policy, $event->getBlock()->getPosition())){
			$event->cancel();
			return;
		}

		$isPunch = $event->getAction() === PlayerInteractEvent::LEFT_CLICK_BLOCK;
		if($isPunch && !$policy->allowBlockBreak && !$policy->allowBlockInteract){
			$event->cancel(); // a punch takes the item out of a frame and puts out fires
			return;
		}

		if(!$policy->allowBlockInteract || (!$policy->allowBlockPlace && self::changesBlock($event->getItem(), $event->getBlock()))){
			$event->setUseBlock(false);
		}
		if(!$policy->allowBlockPlace && self::placesWithoutEvent($event->getItem())){
			$event->setUseItem(false);
		}
	}

	/**
	 * Whether using a block with an item only changes the map: farmland, paths, stripped logs, lit TNT, dyed signs...
	 * Tools can still open doors.
	 */
	private static function changesBlock(Item $item, Block $block) : bool{
		return $item instanceof Fertilizer || $block instanceof Wood || $block instanceof Dirt || $block instanceof Grass ||
			$block instanceof TNT || $block instanceof Pumpkin || $block instanceof BaseSign ||
			($block instanceof CopperMaterial && ($item instanceof Axe || $item->getTypeId() === ItemTypeIds::HONEYCOMB));
	}

	/**
	 * Whether an item leaves something in the world, and no other event says so.
	 */
	private static function placesWithoutEvent(Item $item) : bool{
		return $item instanceof FlintSteel || $item instanceof FireCharge || $item instanceof PaintingItem
			|| $item instanceof SpawnEgg || $item instanceof EndCrystal;
	}

	/**
	 * Not cancelled, because that would also stop the damage, which has its own rules.
	 *
	 * @priority LOWEST
	 */
	public function onEntityPreExplode(EntityPreExplodeEvent $event) : void{
		$arena = $this->arenaManager->getArenaByWorld($event->getEntity()->getWorld());
		if($arena !== null && !$arena->getPhase()->getPolicy()->allowBlockBreak){
			$event->setBlockBreaking(false); // it doesn't even look for the blocks
		}
	}

	/**
	 * Same as {@see self::onEntityPreExplode()}, for the explosions of plugins that don't call that event.
	 *
	 * @priority LOWEST
	 */
	public function onEntityExplode(EntityExplodeEvent $event) : void{
		$arena = $this->arenaManager->getArenaByWorld($event->getEntity()->getWorld());
		if($arena === null){
			return;
		}

		$policy = $arena->getPhase()->getPolicy();
		if(!$policy->allowBlockBreak){
			$event->setBlockList([]);
			$event->setIgnitions([]);
		}elseif($policy->playableArea !== null){
			$event->setBlockList(self::filterBlocks($event->getBlockList(), $policy->playableArea));
			$event->setIgnitions(self::filterBlocks($event->getIgnitions(), $policy->playableArea));
		}
	}

	/**
	 * Same as {@see self::onEntityExplode()}, for beds and respawn anchors.
	 *
	 * @priority LOWEST
	 */
	public function onBlockExplode(BlockExplodeEvent $event) : void{
		$arena = $this->arenaManager->getArenaByWorld($event->getPosition()->getWorld());
		if($arena === null){
			return;
		}

		$policy = $arena->getPhase()->getPolicy();
		if(!$policy->allowBlockBreak){
			$event->setAffectedBlocks([]);
			$event->setIgnitions([]);
		}elseif($policy->playableArea !== null){
			$event->setAffectedBlocks(self::filterBlocks($event->getAffectedBlocks(), $policy->playableArea));
			$event->setIgnitions(self::filterBlocks($event->getIgnitions(), $policy->playableArea));
		}
	}

	/**
	 * @param array<Block> $blocks
	 *
	 * @return list<Block>
	 */
	private static function filterBlocks(array $blocks, Area $area) : array{
		return array_values(array_filter($blocks, static fn(Block $block) : bool => $area->containsBlock($block->getPosition())));
	}

	/**
	 * The policy is about players, so it does not cancel damage that has nothing to do with them.
	 *
	 * @priority LOWEST
	 */
	public function onEntityDamage(EntityDamageEvent $event) : void{
		$victim = $event->getEntity();
		$damager = $event instanceof EntityDamageByEntityEvent ? $event->getDamager() : null;
		$victimArena = $victim instanceof Player ? $this->arenaManager->getArenaByPlayer($victim) : null;
		$damagerArena = $damager instanceof Player ? $this->arenaManager->getArenaByPlayer($damager) : null;
		$arena = $victimArena ?? $damagerArena;
		if($arena === null){
			return;
		}

		foreach([$victim, $damager] as $entity){
			if($entity instanceof Player && self::isOut($arena, $entity)){
				$event->cancel();
				return;
			}
		}

		$policy = $arena->getPhase()->getPolicy();
		if($victimArena !== null && $damager instanceof Player ? !$policy->allowPvp : !$policy->allowDamage){
			$event->cancel();
		}
	}

	/**
	 * @handleCancelled
	 * @priority MONITOR
	 */
	public function onEntityHit(EntityDamageByEntityEvent $event) : void{
		$combuster = $event instanceof EntityDamageByChildEntityEvent ? $event->getChild() : $event->getDamager();
		$this->cancelledHit = $event->isCancelled() ? [$event->getEntity()->getId(), $combuster?->getId()] : null;
	}

	/**
	 * PocketMine-MP sets on fire whoever is hit by a burning arrow, even if the hit was cancelled.
	 *
	 * @priority LOWEST
	 */
	public function onEntityCombust(EntityCombustByEntityEvent $event) : void{
		$victim = $event->getEntity();
		$arena = $victim instanceof Player ? $this->arenaManager->getArenaByPlayer($victim) : null;
		if($arena !== null && $this->cancelledHit === [$victim->getId(), $event->getCombuster()->getId()]){
			$event->cancel();
		}
	}

	/**
	 * @priority LOWEST
	 */
	public function onProjectileLaunch(ProjectileLaunchEvent $event) : void{
		$owner = $event->getEntity()->getOwningEntity();
		$arena = $owner instanceof Player ? $this->arenaManager->getArenaByPlayer($owner) : null;
		if($owner instanceof Player && $arena !== null && self::isOut($arena, $owner)){
			$event->cancel();
		}
	}

	/**
	 * PocketMine-MP cancels the void damage of spectators and of players who have just joined, but they fall all the
	 * same, so handlers are always told.
	 *
	 * @handleCancelled
	 * @priority LOWEST
	 */
	public function onVoidDamage(EntityDamageEvent $event) : void{
		$player = $event->getEntity();
		$arena = $player instanceof Player ? $this->arenaManager->getArenaByPlayer($player) : null;
		if($event->getCause() !== EntityDamageEvent::CAUSE_VOID || !$player instanceof Player || $arena === null){
			return;
		}

		$this->dispatcher->callHandlers(
			$arena,
			static fn(ArenaEventHandler $handler) => $handler->onPlayerFallIntoVoid($event, $player),
			fn() : bool => $this->arenaManager->getArenaByPlayer($player) === $arena
		);

		if(!$arena->getPlayers()->isActivePlayer($player) || self::isOut($arena, $player)){
			$event->cancel(); // they have just been eliminated or taken out, so it must not hurt them
		}
	}

	/**
	 * Runs late, so handlers and other plugins have already changed or cancelled the damage.
	 *
	 * @priority HIGHEST
	 */
	public function onLethalDamage(EntityDamageEvent $event) : void{
		$victim = $event->getEntity();
		if(!$victim instanceof Player || $event->getFinalDamage() < $victim->getHealth()){
			return;
		}

		$arena = $this->arenaManager->getArenaByPlayer($victim);
		if($arena === null || !$arena->getPlayers()->isActivePlayer($victim)){
			return;
		}

		$damager = $event instanceof EntityDamageByEntityEvent ? $event->getDamager() : null;
		$killer = $damager instanceof Player && $damager !== $victim && $arena->getPlayers()->isActivePlayer($damager) ? $damager : null;

		$this->dispatcher->callHandlers(
			$arena,
			static fn(ArenaEventHandler $handler) => $handler->onPlayerDeath($event, $victim, $killer),
			static fn() : bool => !$event->isCancelled() && $arena->getPlayers()->isActivePlayer($victim)
		);
	}

	/**
	 * @priority MONITOR
	 */
	public function onEntityTeleport(EntityTeleportEvent $event) : void{
		$player = $event->getEntity();
		$arena = $player instanceof Player ? $this->arenaManager->getArenaByPlayer($player) : null;
		$world = $event->getTo()->getWorld();
		if($player instanceof Player && $arena !== null && $event->getFrom()->world !== $world && !$arena->isArenaWorld($world)){
			$arena->removePlayerWithoutTeleport($player);
		}
	}

	/**
	 * @priority MONITOR
	 */
	public function onPlayerQuit(PlayerQuitEvent $event) : void{
		$player = $event->getPlayer();
		$this->arenaManager->getArenaByPlayer($player)?->removePlayerWithoutTeleport($player);
	}
}