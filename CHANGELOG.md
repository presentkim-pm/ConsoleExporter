# Changelog

## 2.3.0 (2026-12-02)

### ✨ Features
- The usage of `/consoleexport` shows the argument with a display name (`<mode: 모드>` in Korean, `mode` in English)
  instead of the internal name of the enum (`libcommand` 3.2 `setDisplayName()`). A wrong argument is marked in the
  message (`commands.generic.syntax`, with a Korean translation).
- `/feedbacksound [on|off|volume <0~1>]` lets each player switch the feedback sounds and set their volume
  (`FeedbackPreferences` of play-sound-utils 4.2; the first plugin that starts registers it). `feedback-sound` of
  `config.yml` still turns them off for the whole server.

### 🔄 Changes
- Requires `presentkim/libcommand` `^3.2` and `presentkim/play-sound-utils` `^4.2` (bundled in the phar).

## 2.2.0 (2026-12-01)

### ✨ Features
- `/consoleexport [start|stop]`: the optional argument starts or stops the recording explicitly; without it the command
  toggles like before. The client auto-completes the argument ([libcommand](https://github.com/presentkim-pm/libcommand) 3.1).
- The messages and the command description are translated per player, English and Korean included
  ([libmultilingual](https://github.com/presentkim-pm/libmultilingual) 2.1).
- A player who starts a recording sees a red recording indicator on the action bar with the elapsed time and the current size,
  refreshed every second.
- When the recording is exported the player hears a success sound and gets the exported file name. The size-limit auto stop
  warns with a warning sound. Sounds can be turned off with `feedback-sound: false` in `config.yml`
  ([play-sound-utils](https://github.com/presentkim-pm/play-sound-utils) 4.1).

### 🔄 Changes
- The command is registered by libcommand instead of `plugin.yml`. The name (`consoleexport`), the alias (`ce`) and the
  permission (`consoleexporter.cmd`, default `op`) are the same. Players are told the file name instead of the full path.

## 2.1.0 (2026-12-01)

### ✨ Features
- Recordings are no longer kept in memory without a limit. When a recording reaches `max-recording-size`
  (`config.yml`, in kilobytes, default `8192`, `0` disables it), it is stopped and exported automatically.

### 🐛 Fixes
- Fixed the "recoding" typo in the command messages.

## 2.0.0 (2026-11-27)

The Poggit plugin version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/ConsoleExporter/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**.
- Distributed as a phar from GitHub Releases instead of Poggit.

### 🔄 Changes
- `composer.json` added (Composer is only used for development and testing); `plugin.yml` has
  `src-namespace-prefix` and the sources are flattened into `src/`.
- PHPUnit tests for the HTML exporter, and CI / release workflows.

### 🐛 Fixes
- Starting a recording crashed the repeating flush task because the `ob_flush` closure does not satisfy the `void`
  return type that `ClosureTask` requires.
- Entering an empty console line while recording caused an `Uninitialized string offset` warning.
- HTML entities for `&`, `"`, `'`, `<` and `>` were missing their trailing `;`, so text such as `&copy` was not escaped.
- `strtr()` warned about empty keys when the terminal has no formatting support.
