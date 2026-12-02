<!-- PROJECT BADGES -->
<div align="center">

![Version][version-badge]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <img src="https://raw.githubusercontent.com/presentkim-pm/ConsoleExporter/main/assets/icon.png" alt="Logo" width="80" height="80">
  <h3>ConsoleExporter</h3>
  <p align="center">
    A plugin that records the console and exports it to HTML!

[Contact to me][author-discord] · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

### Overview

- **What it does**
  - Records everything printed to the server console and exports it as a standalone HTML file.
  - The HTML file has a controls button to download the recording as a PNG.
- **Why it exists**
  - Useful for creating test images of console-based plugins.

#### Commands and Permissions

|            |         name          | description                                         | extra                                               |
|------------|:---------------------:|-----------------------------------------------------|:----------------------------------------------------|
| Command    | `consoleexport [start\|stop]` | -Start console recording <br/> -Export as html file | aliases: `ce`<br/>permission: `consoleexporter.cmd` |
| Permission | `consoleexporter.cmd` | Allows use consoleexport command                    | default: `op`                                       |

![Project Preview][project-preview]

---

### Installation & Requirements

- **Server**
  - [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` or higher (`plugin.yml` `api: [5.51.0]`),
    which uses BedrockProtocol 64 (Bedrock `1.26.60`).
  - PHP `8.4` or higher.
- **Installation**
  - Download `ConsoleExporter.phar` from [GitHub Releases][releases-url] and place it into your server's `plugins` directory.
  - Restart the server; the plugin will load automatically according to `plugin.yml`.
- **Old versions**
  - The version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) `5.x` (PHP 8.x) is kept on
    the [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/ConsoleExporter/tree/legacy/pmmp-5.44) branch.
- **Development**
  - `composer install` then `composer test` runs the PHPUnit tests.

---

### How To Use

1. Type `/consoleexport` (or `/ce`) to start recording. Without an argument the command toggles the recording;
   `/consoleexport start` and `/consoleexport stop` do one of them only.
2. Do anything you want to record.
3. Retype `/consoleexport` (or `/ce`) to stop recording.
4. The result is output as an HTML file.

- It is exported to `{plugin_data}/ConsoleExporter/console-exporter-{timestamp}.html`
- A recording that reaches `max-recording-size` is stopped and exported automatically.
- While a player's recording runs, the action bar of that player shows a red `●` with the elapsed time and the current size
  in KB. A sound tells that the file is exported, and a warning sound that the size limit stopped the recording.
- Messages follow each player's language (English and Korean are included).
- The usage shows the argument with a readable name, for example `/consoleexport [mode: mode]` in English and
  `/consoleexport [mode: 모드]` in Korean, and a wrong argument is marked in the message (`>>argument<<`).
- `/feedbacksound [on|off|volume <0~1>]` lets each player switch the feedback sounds and set their volume (permission
  `playsoundutils.command.feedbacksound`). It is registered by the first plugin that uses play-sound-utils 4.2.

#### Configuration

```yaml
# Maximum size of a recording kept in memory, in kilobytes. 0 disables the limit.
max-recording-size: 8192

# Plays the feedback sounds for players.
feedback-sound: true
```

#### Advanced usage

- `annotation` : Type anything that starts with `#` into the console. It will not be executed as a command.
- `line-break` : If you type only `#`, it will be replaced with an empty line.

---

### License

Distributed under the **LGPL 3.0**. See [LICENSE][license-url] for more information.

-----

[author-discord]: https://discordapp.com/users/345772340279508993

[version-badge]: https://img.shields.io/github/v/release/presentkim-pm/ConsoleExporter?display_name=tag&style=for-the-badge&label=VERSION

[release-badge]: https://img.shields.io/github/downloads/presentkim-pm/ConsoleExporter/total?style=for-the-badge&label=GITHUB%20

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/ConsoleExporter.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/ConsoleExporter.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/ConsoleExporter/stargazers

[releases-url]: https://github.com/presentkim-pm/ConsoleExporter/releases

[issues-url]: https://github.com/presentkim-pm/ConsoleExporter/issues

[license-url]: https://github.com/presentkim-pm/ConsoleExporter/blob/main/LICENSE

[project-icon]: https://raw.githubusercontent.com/presentkim-pm/ConsoleExporter/main/assets/icon.png

[project-preview]: https://raw.githubusercontent.com/presentkim-pm/ConsoleExporter/main/assets/preview.png
