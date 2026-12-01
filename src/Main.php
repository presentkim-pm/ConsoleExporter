<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\consoleexporter;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\TextFormat;

use function date;
use function file_get_contents;

final class Main extends PluginBase{

    private ConsoleOutputInterceptor $interceptor;
    private ConsoleOutputExporter $exporter;

    /** Who started the current recording, to be notified when it is stopped by the size limit */
    private ?CommandSender $recorder = null;

    protected function onLoad() : void{
        $this->interceptor = new ConsoleOutputInterceptor($this);
        $this->exporter = new ConsoleOutputExporter(
            file_get_contents($this->getResourcePath("template.html")),
            file_get_contents($this->getResourcePath("template.js")),
            file_get_contents($this->getResourcePath("template.css")),
            file_get_contents($this->getResourcePath("template.svg"))
        );

        $this->saveDefaultConfig();
        $maxSize = $this->getConfig()->get("max-recording-size", 8192);
        if(!is_int($maxSize) || $maxSize < 0){
            $this->getLogger()->warning("Invalid max-recording-size in config.yml, using default value 8192");
            $maxSize = 8192;
        }
        $this->interceptor->setBufferLimit($maxSize * 1024, function() use ($maxSize) : void{
            $path = $this->stopRecording();
            $message = TextFormat::YELLOW . "Console recording reached the size limit ({$maxSize} KB) and stopped. " .
                "File exported to " . TextFormat::GOLD . $path;
            $this->getLogger()->notice($message);
            if($this->recorder instanceof Player && $this->recorder->isConnected()){
                $this->recorder->sendMessage($message);
            }
            $this->recorder = null;
        });
    }

    protected function onDisable() : void{
        $this->interceptor->disable();
        $this->interceptor->flushBuffer();
    }

    public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool{
        if($this->interceptor->isEnabled()){
            $path = $this->stopRecording();
            $this->recorder = null;
            $sender->sendMessage(
                TextFormat::GREEN . "Console recording stopped. File exported to " .
                TextFormat::DARK_GREEN . $path
            );
        }else{
            $this->interceptor->enable();
            $this->recorder = $sender;
            $sender->sendMessage(TextFormat::GREEN . "Console recording started");
        }
        return true;
    }

    /** Stops the recording and exports it, returns the exported file path */
    private function stopRecording() : string{
        $this->interceptor->disable();

        $path = $this->getDataFolder() . "console-exporter-" . date("Y-m-d-H-i-s") . ".html";
        $this->exporter->export($path, $this->interceptor->flushBuffer());
        return $path;
    }
}
