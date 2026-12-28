# 🌐 Minerware on several servers

There are three designs. **Choose one:**

| | A mini-lobby | Straight to a match | Several servers |
| :--- | :--- | :--- | :--- |
| Good when | You want the simplest one | Your lobby is only for choosing a game | The matches don't fit in one server |
| How it works | Players arrive at a lobby on the Minerware server, and join from there | Whoever connects plays | A service chooses the server and holds a place before they go |
| Players choose the map | Yes, in the mini-lobby | No | Yes, in your lobby |
| You need | A world for the lobby | Nothing else | [A service, a channel and MySQL](#what-you-need) |
| What to change | [No code](#a-mini-lobby) | [Those who arrive](#those-who-arrive) and [back to the lobby](#back-to-the-lobby) | The same, and [the matchmaker](#the-matchmaker) |

If you change the code, build the plugin again.

## A mini-lobby

Make your lobby the default world of the Minerware server, and place there the [signs and NPCs](setup.md#-joining), with
or without a map. Players come back to it after each match.

## Straight to a match

This is also the first part of having several servers.

The examples use `transfer()`, which works without a proxy. If your network has one, move players through it instead: it's
faster, and nobody is left without a server if it fails.

### Those who arrive

Whoever connects goes to a match. With several servers, to the one that has a place for them, if any:

**`src/LatamPMDevs/minerware/join/JoinManager.php`**

```diff
-		(new JoinListener($this->plugin, $this->joinService))->enable();
+		(new JoinListener($this->plugin, $this->joinService, findMatch: true))->enable();
```

### Back to the lobby

Players who leave a match go to the default world of the server. To send them to your lobby:

**`src/LatamPMDevs/minerware/Minerware.php`**

```diff
 		$serverLobby = new ServerLobby($this->getServer()->getWorldManager());
+		$serverLobby->setHandler(static function (Player $player) : void {
+			$player->transfer("lobby.example.com", 19132); // or ask your proxy
+		});
```

## Only for several servers

### What you need

- **A matchmaking service**, which chooses the server for each player. Ludus has
  [one that you can copy](https://github.com/IvanCraft623/Ludus/tree/main/examples/network).
- **A `MessageChannel`**, which takes the messages to the service: a socket, Redis, your proxy... That example has a
  `SocketChannel`, used here. Copy it next to `JoinFactory` and change its namespace.
- **MySQL**, with the same database in the `config.yml` of every server. They share statistics, leaderboards, languages and the
  skins of the best players.
- **The same maps** on every server, and the same UUID for each player.

[Several servers](https://github.com/IvanCraft623/Ludus/blob/main/docs/advanced/several-servers.md) explains how it works.

### The matchmaker

This class asks the service for matches, and offers it those of this server:

**`src/LatamPMDevs/minerware/join/MinerwareNetwork.php`**

```php
<?php

declare(strict_types=1);

namespace LatamPMDevs\minerware\join;

use IvanCraft623\Ludus\join\LocalMatchmaker;
use IvanCraft623\Ludus\join\Matchmaker;
use IvanCraft623\Ludus\join\network\NetworkConnection;
use IvanCraft623\Ludus\join\network\NetworkGame;
use IvanCraft623\Ludus\join\network\NetworkMatchmaker;
use IvanCraft623\Ludus\join\network\ServerAddress;
use IvanCraft623\Ludus\map\MapManager;
use IvanCraft623\Ludus\option\JoinOptionList;
use LatamPMDevs\minerware\arena\ArenaManager;
use LatamPMDevs\minerware\map\MinerwareMap;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use function array_values;

final class MinerwareNetwork {

	private const GAME_ID = "minerware";
	private const SERVICE_ADDRESS = "10.0.0.1:19300";
	private const SERVER_ADDRESS = "minerware1.example.com"; // where players connect: another one on each server

	/**
	 * @param MapManager<MinerwareMap> $maps
	 */
	public function __construct(
		private readonly PluginBase $plugin,
		private readonly ArenaManager $arenas,
		private readonly MapManager $maps
	) {
	}

	public function createMatchmaker(LocalMatchmaker $localMatchmaker) : Matchmaker {
		$scheduler = $this->plugin->getScheduler();
		$channel = new SocketChannel(self::SERVICE_ADDRESS);
		$connection = new NetworkConnection($channel, $this->plugin->getLogger());
		$matchmaker = new NetworkMatchmaker(self::GAME_ID, $connection, $this->arenas);
		$game = new NetworkGame(
			self::GAME_ID,
			new ServerAddress(self::SERVER_ADDRESS, $this->plugin->getServer()->getPort()),
			$connection,
			$this->arenas,
			$localMatchmaker,
			fn () : JoinOptionList => new JoinOptionList(array_values($this->maps->getMaps()))
		);

		$scheduler->scheduleRepeatingTask(new ClosureTask(static function () use ($channel, $connection) : void {
			foreach ($channel->poll() as $message) {
				$connection->receive($message);
			}
		}), 1);
		$game->enable($scheduler);
		$matchmaker->enable($scheduler);

		return $matchmaker;
	}
}
```

Then use it:

**`src/LatamPMDevs/minerware/join/JoinFactory.php`**

```diff
-		$matchmaker = (new LocalMatchmaker($this->arenas, $arenaFactory, $logger))->setMaxArenas($this->settings->getMaxArenas());
+		$localMatchmaker = (new LocalMatchmaker($this->arenas, $arenaFactory, $logger))->setMaxArenas($this->settings->getMaxArenas());
+		$matchmaker = (new MinerwareNetwork($this->plugin, $this->arenas, $this->maps))->createMatchmaker($localMatchmaker);
```

```diff
-			new LocalAvailabilityProvider($this->arenas, $matchmaker, $joinSettings),
+			new LocalAvailabilityProvider($this->arenas, $localMatchmaker, $joinSettings),
```

If your network has a proxy, move players through it with `setDestinationFactory()` of the `NetworkMatchmaker`.

### In the lobby

It asks the service for matches, without Minerware: see
[A lobby for all your games](https://github.com/IvanCraft623/Ludus/blob/main/docs/advanced/network-lobby.md).

## Your own skins

If your network already keeps the skin of every player, the NPCs of the best ones can use it:

1. In `LeaderboardFactory`, replace `$this->skins->loadSkin(...)` with your function. It receives a `LeaderboardEntry` and a
   closure to answer with the skin or `null`, also later.
2. Delete `SkinStorage`, `SkinSerializer` and the lines that use them.
