<div align="center">
  <h1>⛏️ Minerware 🎮</h1>
  <p>⚡ Multiple classic microgames on one small platform, inspired by CubeCraft, built for PocketMine-MP</p>

  <img src="https://www.cubecraft.net/attachments/1611046386481-png.184587/" alt="Minerware map banner" width="720">

  [![CI](https://img.shields.io/github/actions/workflow/status/LatamPMDevs/Minerware/ci.yml?label=CI&style=flat&logo=github)](https://github.com/LatamPMDevs/Minerware/actions/workflows/ci.yml)
  [![GitHub Downloads](https://img.shields.io/github/downloads/LatamPMDevs/Minerware/total?style=flat&label=github+downloads&logo=github&logoColor=white)](https://github.com/LatamPMDevs/Minerware/releases)
  [![License](https://img.shields.io/github/license/LatamPMDevs/Minerware?style=flat&logo=opensourceinitiative&logoColor=white)](LICENSE)
</div>

---

## 📃 Description

**Minerware** is a minigame plugin for [PocketMine-MP](https://github.com/pmmp/PocketMine-MP) that recreates the classic **CubeCraft** microgames. Players rotate through quick-fire rounds in instanced arenas, finishing with a **boss microgame**.

> ⚠️ **Warning:** The plugin is still under active development and some features are not yet complete.

---

## ✨ Features

- 🎮 Normal and boss [microgames](docs/microgames.md), with points and a top 3 podium
- 🏟️ Several arenas at once, each on a disposable copy of its map
- 🗺️ Custom maps with an in-game editor
- 🚪 Join signs and NPCs
- 📊 Statistics, with daily, weekly, monthly and all-time leaderboards
- 🌍 Language files; each player can pick theirs

---

## 📥 Download

<div align="center">

[![Nightly Build](https://img.shields.io/badge/dynamic/yaml?url=https://raw.githubusercontent.com/LatamPMDevs/Minerware/master/plugin.yml&query=$.version&label=Nightly+Build&prefix=v&color=blueviolet&style=for-the-badge&logo=github&logoColor=white)](https://github.com/LatamPMDevs/Minerware/releases/download/nightly/Minerware.phar)

*Always up to date from the latest commit*

</div>

---

## 📚 Documentation

- 🚀 [Setup and commands](docs/setup.md)
- 🎮 [Microgames and roadmap](docs/microgames.md)
- ✏️ [Adding a microgame](docs/new-microgames.md)
- 🔌 [API for other plugins](docs/api.md)
- 🌐 [Several servers](docs/network.md)
- 🤝 [Contributing](CONTRIBUTING.md)

---

## 🧩 Built with Ludus

Minerware is the reference game of [Ludus](https://github.com/IvanCraft623/Ludus), a library for minigames. Ludus runs the
arenas; the rest is here.

| From Ludus | Where to see it |
| :--- | :--- |
| Arenas and their phases | [`Arena`](src/LatamPMDevs/minerware/arena/Arena.php), [`arena/phase/`](src/LatamPMDevs/minerware/arena/phase) |
| What players can do, and the events of each arena | [`Microgame`](src/LatamPMDevs/minerware/microgame/Microgame.php), [`arena/handler/`](src/LatamPMDevs/minerware/arena/handler) |
| Matchmaking, signs and NPCs | [`JoinFactory`](src/LatamPMDevs/minerware/join/JoinFactory.php), [`ArenaFactory`](src/LatamPMDevs/minerware/arena/ArenaFactory.php) |
| Maps and their editor | [`map/`](src/LatamPMDevs/minerware/map) |
| Rules an admin changes in one arena | [`ArenaRules`](src/LatamPMDevs/minerware/arena/ArenaRules.php) |
| Leaderboards | [`LeaderboardFactory`](src/LatamPMDevs/minerware/statistics/LeaderboardFactory.php) |
| Reading the config | [`Settings`](src/LatamPMDevs/minerware/Settings.php) |

For teams, private games and more, see the [docs of Ludus](https://github.com/IvanCraft623/Ludus/tree/main/docs).

To read the code, start with `Minerware`, then `Arena`, and then the phases in the order they are played.

---

## 💖 Support the Project

Minerware is and will always be **free and open-source**. If it helps your server, consider supporting its development!

<div align="center">

[![Donate](https://img.shields.io/badge/Donate-Support_Me-ff69b4?style=for-the-badge&logo=githubsponsors&logoColor=white)](https://donate.endergames.org/IvanCraft623)

</div>
