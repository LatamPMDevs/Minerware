# 🔌 API

Add `depend: Minerware` to your `plugin.yml` and start in `onEnable()`. These classes are in `LatamPMDevs\minerware`:

| To | Ask |
| :--- | :--- |
| Add or remove a microgame ([how to write one](new-microgames.md)) | `microgame\MicrogameRegistry::getInstance()` |
| Add texts | `language\TranslationRegistry::getInstance()` |
| Find the arena of a player, or count who is playing | `arena\ArenaManager::getInstance()` |
| Send players to a match, or choose the lobby they return to | `join\JoinManager::getInstance()` |
| Read statistics | `storage\PlayerStorage::getInstance()` |
| Translate a text, or change the colours | `language\Messenger::getInstance()` |

```php
$arena = ArenaManager::getInstance()->getArenaByPlayer($player);
$microgame = $arena?->getCurrentMicrogame();

JoinManager::getInstance()->getJoinService()->join($player);

$arena?->removePlayerWithoutTeleport($player); // they leave the match and stay where they are

MicrogameRegistry::getInstance()->unregister(NerdPole::class); // there must be one of each type left
```

## Joining

```php
$joinManager = JoinManager::getInstance();
$result = $joinManager->getJoinService()->joinWithFilter($player, "Jungle"); // a match on this map
$result->getId(); // JOINED, SEARCHING, ARENA_FULL...

$joinManager->getServerLobby()->setHandler(static function (Player $player) use ($lobby) : void { // where they go when they leave
	$player->teleport($lobby);
});
```

To keep someone out, take the permission `minerware.join` from them. To take them out of a match, call `removePlayer()` of
its arena.

## Statistics

Ask with the UUID of a player, online or not. The answer comes later, so check if they are still there:

```php
PlayerStorage::getInstance()->getPlayerData(
	$player->getUniqueId(),
	static function (?PlayerData $data) use ($player) : void { // null if they have never played
		if ($player->isOnline()) {
			$player->sendMessage("Wins: " . ($data?->getStatistics()->get(Statistic::WINS) ?? 0));
		}
	},
	static function () : void {} // the database failed, and the error is already in the log
);
```

To ask by name, use `getPlayerDataByName()`. When `MatchEndEvent` is called, that match isn't saved yet.

## Events

They are in `LatamPMDevs\minerware\event`. All of them have `getArena()`, and none can be cancelled.

| Event | Called when | Has |
| :--- | :--- | :--- |
| `PlayerPreJoinArenaEvent` | Before an arena takes someone in: they still have their own items, which it clears | `getPlayer()` |
| `PlayerJoinArenaEvent`, `PlayerLeaveArenaEvent` | Someone enters or leaves an arena | `getPlayer()` |
| `MatchStartEvent` | The countdown is over | `getParticipants()` |
| `MicrogameStartEvent`, `MicrogameEndEvent` | A microgame starts or ends | `getMicrogame()` |
| `PlayerWinMicrogameEvent`, `PlayerLoseMicrogameEvent` | It is known how a player did | `getPlayer()`, `getMicrogame()` |
| `MatchEndEvent` | The match is over. `isCompleted()` is false if it was cut short or its arena was closed, and then nobody wins or loses | `getWinners()`, `getLosers()`, `getParticipants()`, `getDurationSeconds()` |

To give items as a reward, wait for `PlayerLeaveArenaEvent`: the arena clears what players have before.

## Libraries

Each build gives Ludus and the other libraries a new namespace. Use the objects you
get from them, but never write their class names: no `use IvanCraft623\Ludus\...` in your plugin.

What says `@internal` can change at any time.
