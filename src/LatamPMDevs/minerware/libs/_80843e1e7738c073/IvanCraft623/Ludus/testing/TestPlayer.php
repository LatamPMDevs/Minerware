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

namespace LatamPMDevs\minerware\libs\_80843e1e7738c073\IvanCraft623\Ludus\testing;

use pocketmine\crafting\CraftingGrid;
use pocketmine\entity\animation\Animation;
use pocketmine\entity\Attribute;
use pocketmine\entity\AttributeFactory;
use pocketmine\entity\AttributeMap;
use pocketmine\entity\effect\EffectManager;
use pocketmine\entity\ExperienceManager;
use pocketmine\entity\HungerManager;
use pocketmine\entity\Location;
use pocketmine\entity\Skin;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\form\Form;
use pocketmine\inventory\ArmorInventory;
use pocketmine\inventory\PlayerCraftingInventory;
use pocketmine\inventory\PlayerCursorInventory;
use pocketmine\inventory\PlayerEnderInventory;
use pocketmine\inventory\PlayerInventory;
use pocketmine\inventory\PlayerOffHandInventory;
use pocketmine\lang\Translatable;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\permission\Permission;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\world\Position;
use pocketmine\world\sound\Sound;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;
use ReflectionClass;
use ReflectionProperty;
use function str_repeat;

/**
 * A player nobody controls, with real health, effects, inventories and size. It is not in its world, and nothing is sent to it:
 * extend it to check what it would see.
 */
class TestPlayer extends Player{

	private bool $online = true;

	private ?Position $spawn = null;

	public bool $canBeTransferred = true;

	public bool $canBeTeleported = true;

	/** The address of the server they were sent to, or null if they stayed here. */
	public ?string $transferredTo = null;

	public ?Vector3 $teleportedTo = null;

	/**
	 * @param array<string, bool> $permissions
	 */
	public function __construct(
		private readonly int $runtimeId,
		private readonly string $playerName = "Player",
		private readonly array $permissions = [],
		?Server $server = null
	){
		if($server !== null){
			$this->server = $server;
		}
		$this->logger = new SilentLogger();
		$this->networkSession = self::createClosedSession();
		$this->gamemode = GameMode::SURVIVAL;
		$this->username = $playerName;
		$this->displayName = $playerName;
		$this->skin = new Skin("Standard_Custom", str_repeat("\xff", 64 * 64 * 4));
		$this->size = $this->getInitialSizeInfo();
		$this->motion = Vector3::zero();
		$this->boundingBox = new AxisAlignedBB(0, 0, 0, 0, 0, 0);
		$this->uuid = Uuid::uuid5(Uuid::NIL, (string) $runtimeId);

		$attributes = AttributeFactory::getInstance();
		$this->attributeMap = new AttributeMap();
		$this->attributeMap->add($this->healthAttr = $attributes->mustGet(Attribute::HEALTH));
		$this->attributeMap->add($this->absorptionAttr = $attributes->mustGet(Attribute::ABSORPTION));
		$this->attributeMap->add($this->moveSpeedAttr = $attributes->mustGet(Attribute::MOVEMENT_SPEED));
		$this->attributeMap->add($this->knockbackResistanceAttr = $attributes->mustGet(Attribute::KNOCKBACK_RESISTANCE));
		$this->effectManager = new EffectManager($this);
		$this->effectManager->getEffectAddHooks()->clear(); // they tell the client
		$this->effectManager->getEffectRemoveHooks()->clear();
		$this->hungerManager = new HungerManager($this);
		$this->xpManager = new ExperienceManager($this);

		$this->inventory = new PlayerInventory($this);
		$this->armorInventory = new ArmorInventory($this);
		$this->offHandInventory = new PlayerOffHandInventory($this);
		$this->cursorInventory = new PlayerCursorInventory($this);
		$this->craftingGrid = new PlayerCraftingInventory($this);
		$this->enderInventory = new PlayerEnderInventory($this);
	}

	/**
	 * It ignores every packet, so code that sends them works.
	 */
	private static function createClosedSession() : NetworkSession{
		$session = (new ReflectionClass(NetworkSession::class))->newInstanceWithoutConstructor();
		(new ReflectionProperty(NetworkSession::class, "connected"))->setValue($session, false);

		return $session;
	}

	public function __destruct(){
		// There is nothing to close.
	}

	public function getId() : int{
		return $this->runtimeId;
	}

	public function getUniqueId() : UuidInterface{
		return $this->uuid;
	}

	public function getName() : string{
		return $this->playerName;
	}

	public function getCraftingGrid() : CraftingGrid{
		return $this->craftingGrid;
	}

	public function isOnline() : bool{
		return $this->online;
	}

	public function isConnected() : bool{
		return $this->online;
	}

	public function setOnline(bool $online) : void{
		$this->online = $online;
	}

	public function isClosed() : bool{
		return false;
	}

	public function hasPermission(Permission|string $name) : bool{
		return $this->permissions[$name instanceof Permission ? $name->getName() : $name] ?? false;
	}

	public function transfer(string $address, int $port = 19132, Translatable|string|null $message = null) : bool{
		if(!$this->canBeTransferred){
			return false;
		}

		$this->transferredTo = $address;
		$this->online = false;

		return true;
	}

	public function teleport(Vector3 $pos, ?float $yaw = null, ?float $pitch = null) : bool{
		if(!$this->canBeTeleported){
			return false;
		}
		if($pos instanceof Position && $pos->isValid() && isset($this->location) && $this->location->isValid()){
			$event = new EntityTeleportEvent($this, $this->location, $pos);
			$event->call();
			if($event->isCancelled()){
				return false;
			}
			$pos = $event->getTo();
		}

		$this->teleportedTo = $pos;
		if($pos instanceof Position && $pos->isValid()){
			$this->setLocation(Location::fromObject($pos, $pos->getWorld(), $yaw ?? 0.0, $pitch ?? 0.0));
		}

		return true;
	}

	public function setLocation(Location $location) : void{
		$this->location = $location;
		$this->recalculateBoundingBox();
	}

	public function setMotion(Vector3 $motion) : bool{
		$this->motion = $motion;

		return true;
	}

	public function getSpawn(){
		return $this->spawn ?? parent::getSpawn();
	}

	public function setSpawn(?Vector3 $pos) : void{
		$this->spawn = $pos === null || $pos instanceof Position ? $pos : Position::fromObject($pos, $this->getWorld());
	}

	public function kick(
		Translatable|string $reason = "",
		Translatable|string|null $quitMessage = null,
		Translatable|string|null $disconnectScreenMessage = null
	) : bool{
		$this->online = false;

		return true;
	}

	public function setGamemode(GameMode $gm) : bool{
		$this->gamemode = $gm;

		return true;
	}

	public function hidePlayer(Player $player) : void{
		$this->hiddenPlayers[$player->getUniqueId()->getBytes()] = true;
	}

	public function showPlayer(Player $player) : void{
		unset($this->hiddenPlayers[$player->getUniqueId()->getBytes()]);
	}

	public function isHiding(Player $player) : bool{
		return !$this->canSee($player);
	}

	public function setAllowFlight(bool $value) : void{
		$this->allowFlight = $value;
	}

	public function setFlying(bool $value) : void{
		$this->flying = $value;
	}

	public function sendMessage(Translatable|string $message) : void{
	}

	public function sendTitle(string $title, string $subtitle = "", int $fadeIn = -1, int $stay = -1, int $fadeOut = -1) : void{
	}

	public function sendSubTitle(string $subtitle) : void{
	}

	public function removeTitles() : void{
	}

	public function resetTitles() : void{
	}

	public function sendForm(Form $form) : void{
	}

	public function sendSkin(?array $targets = null) : void{
	}

	public function sendActionBarMessage(string $message) : void{
	}

	public function sendPopup(string $message) : void{
	}

	public function sendTip(string $message) : void{
	}

	public function sendToastNotification(string $title, string $body) : void{
	}

	public function broadcastAnimation(Animation $animation, ?array $targets = null) : void{
	}

	public function broadcastSound(Sound $sound, ?array $targets = null) : void{
	}

	public function extinguish(int $cause = 0) : void{
	}

	public function setNoClientPredictions(bool $value = true) : void{
	}

	public function setInvisible(bool $value = true) : void{
	}

	public function setSilent(bool $value = true) : void{
	}

	public function setScale(float $value) : void{
	}

	public function setAirSupplyTicks(int $ticks) : void{
	}
}