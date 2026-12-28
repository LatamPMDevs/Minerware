# AGENTS.md

**Minerware** is a minigame plugin for PocketMine-MP 5 (PHP 8.2+) and the reference game of Ludus: its code is also an
example, so keep it simple. Read [docs/new-microgames.md](docs/new-microgames.md) before adding a microgame.

## Checks

```bash
composer test
composer analyse                      # PHPStan, level 9
composer generate-translation-keys    # after changing resources/languages/
composer generate-permissions         # after changing the permissions of plugin.yml
php-cs-fixer fix                      # the version of ci.yml
```

## Layout

| Package | What |
|---|---|
| `arena/` | A match: its players, world, score and rules |
| `arena/phase/` | What happens in each part of a match, in order. `IngamePhase` owns the microgame |
| `arena/stage/` | What is built in the arena: stages, cages and walls |
| `arena/handler/` | The events of an arena outside the microgames |
| `microgame/` | The microgames, their base classes and their queue. `element/` has the pieces they are made of |
| `block/` | Writes many blocks at once, `async` or `sync` |
| `join/` | The ways into a match: matchmaking, signs, NPCs and playing again |
| `map/` | The maps and their editor |
| `statistics/` | What players did, and its leaderboards |
| `storage/` | The database of the players: their statistics, their language and the skins of the best |
| `command/` | A class per subcommand |
| `admin/` | The panel where admins manage the running arenas: a class per screen |
| `event/` | What other plugins can listen to |
| `language/` | The texts, their colors and who reads which language |
| `item/`, `entity/` | The items players get and the entities of the microgames |
| (root) | What the whole plugin uses: `Settings` and `Permissions` |

## How it fits together

- `Minerware` creates the services and gives each class only what it uses. Nothing in `arena/` knows `Minerware`:
  arenas get `ArenaServices`.
- To change phase, return the next one from `tick()` or call `Arena::setPhase()`. Leaving `IngamePhase`, for whatever
  reason, ends its microgame and gives the points.
- Everything a microgame builds goes through its `StageJournal`, which undoes it in a single write.
- While something is being built (`BuildTracker::isBuilding()`), time stops and players can't change blocks.
- Other plugins use `getInstance()` of the class that has what they want: [docs/api.md](docs/api.md). Inside this plugin never call
  it: classes are given what they use. Only `Minerware` creates and connects them.
- No type of a library can be in what a microgame overrides: its namespace changes in every build. `MatchTester` plays
  `examples/stand-on-gold` against the built plugin to prove it.
- The plugin has `load: STARTUP`, so it is enabled before the worlds load: they have its NPCs, and an unknown entity is lost.
- Everything ticks every tick. What needs less, such as the scoreboard, checks `$elapsedTicks` with `%`.
- A new statistic is a case of `Statistic` and, in both SQL files, a column in both tables and in every query that names the others:
  one missing in a `CASE` leaves its leaderboard empty. There are no migrations.

## Conventions

- No `empty()`, `in_array()` or `random_int()`. Units in names or in a comment (`//ticks`).
- Broken invariants throw `AssumptionFailedError`. Catch specific exceptions only.
- `get`, `set`, `is` or `find` in accessors, never "of".
- Guards first, then a blank line, then blocks separated by blank lines. A variable with one use is defined right above it.
- Texts are `TranslationKeys` constants, and what is replaced in them is a `Placeholders` one. They have EnderStyle tags
  (`<ok>`, `<val>`) and never `§`. Every language has the keys and placeholders of `en_US.ini`.
- Minerware's own look is in `MinerwareTheme`, and other plugins replace it with `Messenger::setTheme()`: no text is written
  for the style of one server. In code, never write a tag by hand: colors go in the language files, and the few others come from EnderStyle's `Tag`.
- The database is asked by UUID, never with a `Player`. Whoever asked may have left before the answer: check `isOnline()`.
- Docs are short and have no em dashes.

Forms, menus, titles, signs, NPCs and the map editor can only be checked with a real client.
