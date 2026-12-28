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

namespace LatamPMDevs\minerware;

use LatamPMDevs\minerware\libs\_a163523cd99fda48\CortexPE\Commando\PacketHooker;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\EnderGames\EnderStyle\Style;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\fakeblocks\FakeBlockManager;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena\ArenaChatListener;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\arena\ArenaListener;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\config\InvalidConfigException;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\editor\MapEditorManager;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\entity\EntityRemovalRequests;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\leaderboard\LeaderboardManager;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\lobby\ServerLobby;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\map\MapManager;
use LatamPMDevs\minerware\libs\_a163523cd99fda48\IvanCraft623\Ludus\world\ArenaWorldManager;
use LatamPMDevs\minerware\admin\AdminPanelListener;
use LatamPMDevs\minerware\admin\ArenaAdminForm;
use LatamPMDevs\minerware\arena\ArenaFactory;
use LatamPMDevs\minerware\arena\ArenaManager;
use LatamPMDevs\minerware\arena\ArenaServices;
use LatamPMDevs\minerware\arena\ChatMode;
use LatamPMDevs\minerware\command\MinerwareCommand;
use LatamPMDevs\minerware\join\JoinFactory;
use LatamPMDevs\minerware\join\JoinManager;
use LatamPMDevs\minerware\language\LanguageListener;
use LatamPMDevs\minerware\language\LanguageStore;
use LatamPMDevs\minerware\language\Messenger;
use LatamPMDevs\minerware\language\MinerwareTheme;
use LatamPMDevs\minerware\language\TranslationKeys;
use LatamPMDevs\minerware\language\TranslationRegistry;
use LatamPMDevs\minerware\map\MinerwareMap;
use LatamPMDevs\minerware\microgame\MicrogameRegistry;
use LatamPMDevs\minerware\statistics\LeaderboardFactory;
use LatamPMDevs\minerware\statistics\StatisticsListener;
use LatamPMDevs\minerware\storage\DatabaseConnectException;
use LatamPMDevs\minerware\storage\PlayerDatabase;
use LatamPMDevs\minerware\storage\PlayerStorage;
use LatamPMDevs\minerware\storage\SkinStorage;
use pocketmine\player\Player;
use pocketmine\plugin\DisablePluginException;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\Server;
use pocketmine\utils\ConfigLoadException;
use Symfony\Component\Filesystem\Path;
use function count;

final class Minerware extends PluginBase {

	private const MAPS_FOLDER = "maps";
	private const WORLD_TEMPLATES_FOLDER = "templates"; //the worlds of the maps, ready to copy

	private const LEADERBOARD_REFRESH_TICKS = 60 * Server::TARGET_TICKS_PER_SECOND;
	private const SKIN_CLEANUP_TICKS = 60 * 60 * Server::TARGET_TICKS_PER_SECOND;

	private const PREFIX = "minerware"; //of its worlds and entities
	private const EVERYONE_CHAT_PREFIX = "!";

	private ArenaWorldManager $worlds;

	/** @var MapManager<MinerwareMap> */
	private MapManager $maps;

	private MapEditorManager $mapEditors;

	private PlayerDatabase $playerDatabase;

	private SkinStorage $skins;

	private LeaderboardManager $leaderboards;

	private EntityRemovalRequests $removalRequests;

	protected function onEnable() : void {
		$settings = $this->loadConfig();

		$this->createTexts($settings);
		$this->createMaps();
		$this->createStorage($settings);
		$this->createLeaderboards();
		$this->createJoinManager($settings);

		$this->loadMaps();
		$this->connectDatabase();

		FakeBlockManager::register($this);
		PacketHooker::register($this);

		$adminForm = new ArenaAdminForm(ArenaManager::getInstance(), MicrogameRegistry::getInstance(), Messenger::getInstance());

		$this->registerCommands($adminForm);
		$this->registerListeners($settings, $adminForm);

		$this->mapEditors->enable();
		$this->leaderboards->enable();

		JoinManager::getInstance()->enable();

		$this->getScheduler()->scheduleRepeatingTask(new ClosureTask($this->leaderboards->refresh(...)), self::LEADERBOARD_REFRESH_TICKS);
		$this->getScheduler()->scheduleRepeatingTask(new ClosureTask($this->skins->deleteUnusedSkins(...)), self::SKIN_CLEANUP_TICKS);
	}

	protected function onDisable() : void {
		if (!isset($this->worlds)) { // the config is wrong
			return;
		}

		ArenaManager::getInstance()->closeAll();
		JoinManager::getInstance()->disable();

		$this->mapEditors->disable();
		$this->worlds->disable();

		$this->playerDatabase->close(); // after the arenas, which save the statistics
	}

	private function loadConfig() : Settings {
		$this->saveDefaultConfig();

		try {
			return Settings::fromArray($this->getConfig()->getAll());
		} catch (ConfigLoadException | InvalidConfigException $e) {
			$this->getLogger()->critical("Invalid config.yml: " . $e->getMessage());
			throw new DisablePluginException();
		}
	}

	private function createTexts(Settings $settings) : void {
		Style::setInstance(new Style(MinerwareTheme::create(), $this->getLogger()));

		$translator = (new LanguageStore($this))->createTranslator($settings->getDefaultLanguage());

		Messenger::setInstance(new Messenger($translator));
		TranslationRegistry::setInstance(new TranslationRegistry($translator));
	}

	private function createMaps() : void {
		$folder = Path::join($this->getDataFolder(), self::MAPS_FOLDER);
		$templatesFolder = Path::join($this->getDataFolder(), self::WORLD_TEMPLATES_FOLDER);

		$this->worlds = new ArenaWorldManager($this, ArenaManager::getInstance(), self::PREFIX, $templatesFolder);
		$this->maps = new MapManager($folder, $folder, $this->worlds->getTemplateManager(), $this->getLogger(), MinerwareMap::fromArray(...));
		$this->mapEditors = new MapEditorManager($this);
	}

	private function createStorage(Settings $settings) : void {
		$this->playerDatabase = new PlayerDatabase($this, $settings->getDatabase());
		PlayerStorage::setInstance(new PlayerStorage($this->playerDatabase, $this->getLogger()));
		$this->skins = new SkinStorage($this->playerDatabase, PlayerStorage::getInstance(), $this->getLogger());
	}

	private function createLeaderboards() : void {
		$this->removalRequests = new EntityRemovalRequests(static function (Player $player) : void {
			Messenger::getInstance()->send($player, TranslationKeys::NPC_REMOVED);
		});

		$factory = new LeaderboardFactory($this, PlayerStorage::getInstance(), $this->skins, Messenger::getInstance(), $this->removalRequests);

		$this->leaderboards = $factory->createLeaderboards();
		LeaderboardManager::registerEntities(self::PREFIX, fn () : LeaderboardManager => $this->leaderboards);
	}

	private function createJoinManager(Settings $settings) : void {
		$serverLobby = new ServerLobby($this->getServer()->getWorldManager());
		$joinFactory = new JoinFactory($this, $settings, Messenger::getInstance(), ArenaManager::getInstance(), $this->maps, $serverLobby);
		$arenaFactory = new ArenaFactory($this->createArenaServices($settings), $this->worlds, $serverLobby, $this->maps);

		JoinManager::setInstance($joinFactory->createJoinManager($arenaFactory, $this->removalRequests));
	}

	private function createArenaServices(Settings $settings) : ArenaServices {
		return new ArenaServices(
			settings: $settings,
			messenger: Messenger::getInstance(),
			microgames: MicrogameRegistry::getInstance(),
			blockWriter: $settings->getBlockWriting()->createWriter($this->getServer()->getAsyncPool())
		);
	}

	private function loadMaps() : void {
		$this->worlds->enable();

		$this->maps->loadMaps();
		if (count($this->maps->getMaps()) === 0) {
			$this->getLogger()->warning("No maps loaded. Place map files in maps/ or create one with /minerware createmap");
		}
	}

	private function connectDatabase() : void {
		try {
			$this->playerDatabase->connect();
		} catch (DatabaseConnectException $e) {
			$this->getLogger()->critical("Failed to connect to database: " . $e->getMessage());
			throw new DisablePluginException();
		}
	}

	private function registerCommands(ArenaAdminForm $adminForm) : void {
		$this->getServer()->getCommandMap()->register($this->getName(), new MinerwareCommand(
			$this,
			Messenger::getInstance(),
			ArenaManager::getInstance(),
			$adminForm,
			JoinManager::getInstance(),
			$this->maps,
			$this->mapEditors,
			PlayerStorage::getInstance(),
			$this->leaderboards,
			$this->removalRequests
		));
	}

	private function registerListeners(Settings $settings, ArenaAdminForm $adminForm) : void {
		$pluginManager = $this->getServer()->getPluginManager();

		$pluginManager->registerEvents(new StatisticsListener(PlayerStorage::getInstance(), $this->skins, $this->leaderboards->refresh(...)), $this);
		$pluginManager->registerEvents(new AdminPanelListener(ArenaManager::getInstance(), $adminForm, Messenger::getInstance()), $this);
		$pluginManager->registerEvents(new LanguageListener(PlayerStorage::getInstance(), Messenger::getInstance()->getTranslator()), $this);

		(new ArenaListener($this, ArenaManager::getInstance()))->enable();
		if ($settings->getChatMode() === ChatMode::MATCH) {
			(new ArenaChatListener($this, ArenaManager::getInstance(), self::EVERYONE_CHAT_PREFIX))->enable();
		}
	}
}