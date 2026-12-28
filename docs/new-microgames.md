# ✏️ Adding a microgame

A microgame is a class that extends [`Microgame`](../src/LatamPMDevs/minerware/microgame/Microgame.php). This one puts
a gold block on the platform, and whoever is on it when the time is over wins:

```php
final class StandOnGold extends Microgame {
	use LosesInVoid;

	public const NAME_KEY = "standOnGold.name";
	public const WON_KEY = "standOnGold.won";
	public const LOST_KEY = "standOnGold.lost";

	private ?Vector3 $gold = null;

	public static function getNameKey() : string {
		return self::NAME_KEY;
	}

	public static function getType() : MicrogameType {
		return MicrogameType::NORMAL;
	}

	public function getDurationSeconds() : int {
		return 10;
	}

	public function getAllowedActions() : array {
		return [PlayerAction::ATTACK_PLAYERS];
	}

	protected function buildStage(BlockChanges $stage) : void {
		$corner = $this->arena->getMap()->getPlatformMinPos();
		$this->gold = $corner->add(mt_rand(0, MinerwareMap::PLATFORM_SIZE - 1), 0, mt_rand(0, MinerwareMap::PLATFORM_SIZE - 1));

		$this->clearMiniPlatforms($stage); // one could cover it
		$stage->addBlock($this->gold, VanillaBlocks::GOLD());
	}

	protected function onTimeUp() : void {
		// Everyone else loses.
		foreach ($this->arena->getPlayers()->getActivePlayers() as $player) {
			if ($this->gold !== null && $player->getPosition()->floor()->down()->equals($this->gold)) {
				$this->markAsWinner($player);
			}
		}
	}

	protected function sendSummary(Player $player) : void {
		$this->sendOutcomeMessage($player, self::WON_KEY, self::LOST_KEY);
	}
}
```

It is part of [`examples/stand-on-gold`](../examples/stand-on-gold), a whole plugin that adds it to Minerware.

## From your plugin

Add `depend: Minerware` to your `plugin.yml`, and in `onEnable()`:

```php
TranslationRegistry::getInstance()->registerTranslations([
	"en_US" => [StandOnGold::NAME_KEY => "Stand on Gold", /* ... */]
]);
MicrogameRegistry::getInstance()->register(StandOnGold::class);
```

Only English is required. Don't copy the classes of Ludus and other libraries that you see in Minerware: each build
gives them [another namespace](api.md#libraries).

## Inside Minerware

1. Register it in the constructor of `MicrogameRegistry`.
2. Add its texts to every file of `resources/languages/`, run `composer generate-translation-keys` and use those constants.
3. Add what it lets players do to `MicrogamePolicyTest`, and a test of who wins to `MicrogameResultTest`:

```php
public function testWhoeverIsOnTheGoldWinsStandOnGold() : void {
	$microgame = $this->play(StandOnGold::class);
	$winner = $this->getMatch()->getPlayers()[0];

	$this->teleport($winner, $this->findBlock(BlockTypeIds::GOLD)->add(0.5, 1, 0.5));
	$this->finishTime($microgame);

	self::assertWinners([$winner], $microgame);
}
```

## What you can override

Every microgame needs `getNameKey()`, `getType()`, `getDurationSeconds()` and `sendSummary()`. The rest is optional:

| To | Override |
| :--- | :--- |
| Let players do more than walk | `getAllowedActions()` and `getGameMode()` |
| Give them items, or tell them what to do | `preparePlayer()`, with `sendStartTitle()` |
| Give more points to the winners | `getRewardPoints()` |
| Keep them on the platform, or do without the cages | `prepareSurroundings()`, with `$this->arena->getWalls()->raise($this->journal)`, or the same with `getCages()` |
| Do something once the blocks are there | `onStageBuilt()` |
| Do something all the time | `update()`, every tick. For something once a second: `$elapsedTicks % Server::TARGET_TICKS_PER_SECOND === 0` |
| Say who wins when the time is over | `onTimeUp()`: by default, whoever has not won loses. For everyone left to win, call `finishWithSurvivors()` |
| Undo what is neither a block nor an entity | `cleanUp()` |
| Undo what someone who leaves could still do | `onPlayerLeave()`, and call the parent |

A constructor can only take the `Arena $arena`, and calls the parent.

## Winning and losing

- `markAsWinner()` and `markAsLoser()` leave players where they are. `cageAsWinner()` and `cageAsLoser()` also take them to a cage.
- `finish()` ends the microgame before its time and decides for everyone else.

- For those who fall into the void, use `LosesInVoid` or `ReturnsFromVoid`.
- If players kill each other, extend `CombatMicrogame`. If they only push, `KnockbackMicrogame`.
- To count something, keep an array of scores by player entity ID: `sendTopScorers()` names the best in the summary.

## Events

Any public method that takes an event gets those of its arena while the microgame is played. To also get what
`getAllowedActions()` does not allow, add `@handleCancelled`.

## Changing blocks

What `buildStage()` adds is undone at the end. To change many blocks later, and have them undone too:

```php
$changes = new BlockChanges($this->arena->getWorld());
$changes->addFill($from, $to, VanillaBlocks::AIR());
$this->journal->build($changes);
```

If it is a player who changes a block, call `$this->journal->record()` with the old block before.
