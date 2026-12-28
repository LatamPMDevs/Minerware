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

namespace LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world;

use InvalidArgumentException;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\Arena;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\arena\ArenaManager;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\provider\ArenaWorldData;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\provider\ArenaWorldProvider;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\provider\ArenaWorldProviderEntry;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\provider\GeneratedWorldProvider;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\provider\TemplateWorldProvider;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\template\WorldTemplateException;
use LatamPMDevs\minerware\libs\_908c1c0e6df3b04e\IvanCraft623\Ludus\world\template\WorldTemplateManager;
use Logger;
use LogicException;
use pocketmine\block\tile\Tile;
use pocketmine\entity\Entity;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\world\format\Chunk;
use pocketmine\world\format\io\ChunkData;
use pocketmine\world\World;
use pocketmine\world\WorldCreationOptions;
use pocketmine\world\WorldException;
use pocketmine\world\WorldManager;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Filesystem\Path;
use function array_filter;
use function array_map;
use function array_values;
use function count;
use function implode;
use function preg_match;

/**
 * Creates the worlds of the matches and removes them. They live in memory, so nothing is written to `worlds/`: chunks
 * unload as in any other world, and those that changed are kept compressed until the match ends.
 */
final class ArenaWorldManager{

	/** @var array<string, ArenaWorldProvider> folder name => provider of the world that is being created */
	private array $pendingProviders = [];

	/** @var array<int, ArenaWorldProvider> World::getId() => provider */
	private array $providers = [];

	/** @var array<string, array<int, World>> arena UUID bytes => World::getId() => world */
	private array $worldsByArenaId = [];

	/** @var array<int, World> World::getId() => world to remove on the next tick */
	private array $worldsToRemove = [];

	private bool $enabled = false;
	private int $createdWorldCount = 0;

	private readonly WorldManager $worldManager;
	private readonly WorldTemplateManager $templateManager;
	private readonly Logger $logger;

	/**
	 * @template TArena of Arena
	 *
	 * @param ArenaManager<TArena> $arenas             the worlds of each arena are removed when it closes
	 * @param string               $providerId         a name that no other plugin uses, such as the one of your game
	 * @param string               $templatesDirectory folder where the maps are extracted. Only one server can use it at a time
	 */
	public function __construct(
		private readonly PluginBase $plugin,
		ArenaManager $arenas,
		private readonly string $providerId,
		string $templatesDirectory
	){
		if(preg_match('/^[a-z0-9_-]+$/', $providerId) !== 1){
			throw new InvalidArgumentException("Provider ID '$providerId' must match /^[a-z0-9_-]+$/");
		}

		$arenas->getArenaReleaseHooks()->add(fn(Arena $arena) => $this->removeWorlds($arena->getUniqueId()));
		$this->worldManager = $plugin->getServer()->getWorldManager();
		$this->logger = $plugin->getLogger();
		$this->templateManager = new WorldTemplateManager($this->worldManager->getProviderManager(), $this->logger, $templatesDirectory);
	}

	/**
	 * Lets PocketMine-MP open the worlds created here. Call it once, when the plugin is enabled.
	 *
	 * @throws InvalidArgumentException if another plugin uses the same provider ID
	 */
	public function enable() : void{
		$this->enabled = true;
		$this->worldManager->getProviderManager()->addProvider(new ArenaWorldProviderEntry($this), $this->providerId . "_arena");
		$this->plugin->getServer()->getPluginManager()->registerEvents(new ArenaWorldListener($this), $this->plugin);
	}

	/**
	 * Call it when the plugin is disabled, after closing the arenas.
	 */
	public function disable() : void{
		$this->removePendingWorlds();
		if(count($this->providers) !== 0){
			$this->logger->warning(count($this->providers) . " worlds of matches were never removed. Close each match, and create its worlds with its own ID");
		}

		$this->templateManager->closeAll();
	}

	/**
	 * The maps that {@see self::createWorld()} copies.
	 */
	public function getTemplateManager() : WorldTemplateManager{
		return $this->templateManager;
	}

	/**
	 * @internal used by {@see ArenaWorldProviderEntry} while the world is being created
	 */
	public function getPendingProvider(string $folderName) : ?ArenaWorldProvider{
		return $this->pendingProviders[$folderName] ?? null;
	}

	/**
	 * Creates a world with a copy of a map. Load it first with {@see WorldTemplateManager::loadTemplate()}. Its
	 * {@see World::getDisplayName()} is the name of the map.
	 *
	 * @param UuidInterface $arenaId the match it is for, which can have several worlds
	 *
	 * @throws WorldTemplateException if the map is not loaded
	 * @throws WorldException
	 */
	public function createWorld(UuidInterface $arenaId, string $templateName) : World{
		if(!$this->enabled){
			throw new LogicException("Call enable() before creating worlds, when the plugin is enabled");
		}
		$template = $this->templateManager->getTemplate($templateName);
		if($template === null){
			throw new WorldTemplateException("World template '$templateName' is not loaded");
		}

		$folder = $this->createFolderName($templateName, $arenaId);

		return $this->openWorld($arenaId, $folder, new TemplateWorldProvider($this->getWorldPath($folder), $templateName, $template));
	}

	/**
	 * Creates a world with a {@see \pocketmine\world\generator\Generator}, which must be registered in PocketMine-MP's
	 * {@see \pocketmine\world\generator\GeneratorManager}.
	 *
	 * Its chunks do not exist yet. To place blocks or entities, wait for {@see World::requestChunkPopulation()}.
	 *
	 * @param UuidInterface        $arenaId      the match it is for, which can have several worlds
	 * @param WorldCreationOptions $options      each one has its own random seed
	 * @param int                  $radiusChunks how far it generates from the chunk of the spawn position. Beyond it, there is only empty space
	 *
	 * @throws InvalidArgumentException if the generator is not registered
	 * @throws WorldException
	 */
	public function generateWorld(UuidInterface $arenaId, WorldCreationOptions $options, int $radiusChunks) : World{
		if($radiusChunks < 0){
			throw new InvalidArgumentException("The radius cannot be negative");
		}

		$folder = $this->createFolderName("generated", $arenaId);

		return $this->openWorld($arenaId, $folder, new GeneratedWorldProvider(
			$this->getWorldPath($folder),
			ArenaWorldData::fromOptions($folder, $options),
			$radiusChunks
		));
	}

	/**
	 * Whether a world was created for a match and has not been removed.
	 */
	public function hasWorld(UuidInterface $arenaId, World $world) : bool{
		return isset($this->worldsByArenaId[$arenaId->getBytes()][$world->getId()]);
	}

	/**
	 * Same as {@see self::removeWorld()}, for all those of a match. It already happens when a match closes.
	 */
	public function removeWorlds(UuidInterface $arenaId) : void{
		foreach($this->worldsByArenaId[$arenaId->getBytes()] ?? [] as $world){
			$this->removeWorld($world);
		}
	}

	/**
	 * Unloads the world of a match on the next tick, and its content is lost. Take everyone out first.
	 *
	 * It can't be sooner: if the match ended because someone broke a block, PocketMine-MP is still using the world.
	 */
	public function removeWorld(World $world) : void{
		if(!$world->isLoaded()){
			return;
		}
		if(count($this->worldsToRemove) === 0){
			$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask($this->removePendingWorlds(...)), 1);
		}
		$this->worldsToRemove[$world->getId()] = $world;
		$this->forgetWorld($world->getId());
	}

	private function forgetWorld(int $worldId) : void{
		foreach($this->worldsByArenaId as $arenaId => $worlds){
			unset($worlds[$worldId]);
			if(count($worlds) === 0){
				unset($this->worldsByArenaId[$arenaId]);
			}else{
				$this->worldsByArenaId[$arenaId] = $worlds;
			}
		}
	}

	private function removePendingWorlds() : void{
		$worlds = $this->worldsToRemove;
		$this->worldsToRemove = [];

		foreach($worlds as $world){
			// If the server crashed in the middle of a world tick, that world can't be unloaded.
			if($world->isLoaded() && !$world->isDoingTick() && !$this->worldManager->unloadWorld($world, true)){
				$this->logger->warning("Could not unload world '{$world->getFolderName()}'");
			}
		}
	}

	/**
	 * @internal used by {@see ArenaWorldListener}
	 */
	public function saveChunk(World $world, int $chunkX, int $chunkZ, Chunk $chunk) : void{
		$provider = $this->providers[$world->getId()] ?? null;
		if($provider === null){
			return;
		}

		$entities = array_filter($world->getChunkEntities($chunkX, $chunkZ), static fn(Entity $entity) => $entity->canSaveWithChunk());

		$provider->saveChunk($chunkX, $chunkZ, new ChunkData(
			$chunk->getSubChunks(),
			$chunk->isPopulated(),
			array_map(static fn(Entity $entity) => $entity->saveNBT(), array_values($entities)),
			array_map(static fn(Tile $tile) => $tile->saveNBT(), array_values($chunk->getTiles()))
		), $chunk->getTerrainDirtyFlags());
	}

	/**
	 * @throws WorldException
	 */
	private function openWorld(UuidInterface $arenaId, string $folder, ArenaWorldProvider $provider) : World{
		if(!$this->enabled){
			$provider->close();
			throw new LogicException("Call enable() before creating worlds, when the plugin is enabled");
		}

		$this->pendingProviders[$folder] = $provider;
		$world = null;

		try{
			$world = $this->worldManager->loadWorld($folder) ? $this->worldManager->getWorldByName($folder) : null;
		}finally{
			unset($this->pendingProviders[$folder]);
			if($world === null){
				$provider->close();
			}
		}

		if($world === null){
			throw new WorldException("Could not load world '$folder'");
		}

		$id = $world->getId();
		$world->setAutoSave(false);
		$this->providers[$id] = $provider;
		$this->worldsByArenaId[$arenaId->getBytes()][$id] = $world;
		// Its chunks unload after this, and there is no point in keeping a copy of them.
		$world->addOnUnloadCallback(function() use ($id) : void{
			unset($this->providers[$id]);
			$this->forgetWorld($id);
		});

		return $world;
	}

	/**
	 * The number is there because the previous world of the same match can still be loaded.
	 */
	private function createFolderName(string $name, UuidInterface $arenaId) : string{
		return implode("-", [$this->providerId, $name, $arenaId->toString(), ++$this->createdWorldCount]);
	}

	private function getWorldPath(string $folder) : string{
		return Path::join($this->plugin->getServer()->getDataPath(), "worlds", $folder);
	}
}