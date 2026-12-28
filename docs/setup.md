# 🚀 Setup

Drop `Minerware.phar` into `plugins/`, add at least one map to `plugin_data/Minerware/maps/`, and start the server. It
needs PocketMine-MP 5 and PHP 8.2+, and `config.yml` explains each option.

## 🚪 Joining

Players join with `/minerware join`, an NPC (`/minerware joinnpc`) or a sign: write `[mw]` in the first line and, if you
want, the name of a map in the second. A match starts on its own once enough players are in.

Joining needs `minerware.join`, which everyone has. Signs need `minerware.sign.create` and `minerware.sign.remove`, which
operators have.

Each match has its own chat, and a message that starts with `!` reaches the whole server. To share one chat, set `chat` to
`server` in `config.yml`.

## 🗺️ Maps

Maps are not bundled inside `Minerware.phar`. To use the four official maps (`City`, `Gladiator`, `Jungle`, `Jurassic`),
download `Minerware-maps.zip` from the [Releases](https://github.com/LatamPMDevs/Minerware/releases) page (or copy the
`.json` and `.zip` files from the [`maps/`](../maps) folder), extract them into `plugin_data/Minerware/maps/`, and restart
the server.

To make your own map, any world with a platform of exactly `24x24` blocks works. Run `/minerware createmap <world>` and
use the tools it gives you. Leave room for the cages of winners and losers: they are 7 blocks wide and 5 high.

To remove a map, delete its `.json` and `.zip` from `plugin_data/Minerware/maps/` and restart.

## 🌍 Languages

To add one, copy `en_US.ini` in the `languages/` folder with the code of yours, such as `fr_FR.ini`, translate it and
restart the server. The files that come with the plugin are replaced on every start, so don't edit them.

## 🤖 Commands

| Command | Description | Permission |
| :--- | :--- | :--- |
| `/minerware join [map]` | Join a match | `minerware.command.join` |
| `/minerware leave` | Leave your match | `minerware.command.leave` |
| `/minerware statistics [user]` | See the statistics of a player | `minerware.command.statistics` |
| `/minerware language [locale]` | Choose your language | `minerware.command.language` |
| `/minerware help` | List the commands | `minerware.command.help` |
| `/minerware credits` | Show who made the plugin | `minerware.command.credits` |
| `/minerware start` | Start your match now | `minerware.command.arena` |
| `/minerware admin` | Manage the matches from a menu | `minerware.command.arena` |
| `/minerware arenas` | List the matches | `minerware.command.arena` |
| `/minerware createmap <world>` | Create a map | `minerware.command.map` |
| `/minerware joinnpc [map]` | Place an NPC that joins players | `minerware.command.npc` |
| `/minerware board [statistic] [period]` | Place a top 10, such as `microgamesWon weekly`. By default, the wins of all time | `minerware.command.npc` |
| `/minerware topnpc <1-3>` | Place an NPC of the first, second or third best player | `minerware.command.npc` |
| `/minerware removenpc` | Remove the next NPC or leaderboard you hit | `minerware.command.npc` |
| `/minerware defaultlanguage <locale>` | Change the default language until the next restart | `minerware.command.defaultlanguage` |

Everyone has the first six, and only operators have the rest.
