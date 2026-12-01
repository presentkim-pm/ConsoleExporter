# Changelog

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
