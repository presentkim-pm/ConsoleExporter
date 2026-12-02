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

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\config\CommandConfigData;
use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\EnumParameter;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use kim\present\libmultilingual\traits\MultilingualPluginTrait;
use kim\present\utils\playsound\FeedbackPreferences;
use kim\present\utils\playsound\FeedbackSounds;
use kim\present\utils\playsound\PlaySound;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskHandler;

final class Main extends PluginBase{
    use MultilingualPluginTrait;

    private ConsoleOutputInterceptor $interceptor;
    private ConsoleOutputExporter $exporter;

    /** Who started the current recording, to be notified when it is stopped by the size limit */
    private ?CommandSender $recorder = null;

    private bool $feedbackSound = true;

    /** Unix time when the current recording started */
    private int $recordingStartedAt = 0;

    private ?TaskHandler $indicatorTask = null;

    protected function onLoad() : void{
        $this->interceptor = new ConsoleOutputInterceptor($this);
        $this->exporter = new ConsoleOutputExporter(
            file_get_contents($this->getResourcePath("template.html")),
            file_get_contents($this->getResourcePath("template.js")),
            file_get_contents($this->getResourcePath("template.css")),
            file_get_contents($this->getResourcePath("template.svg"))
        );

        $this->saveDefaultConfig();
        $this->feedbackSound = (bool) $this->getConfig()->get("feedback-sound", true);
        $maxSize = $this->getConfig()->get("max-recording-size", 8192);
        if(!is_int($maxSize) || $maxSize < 0){
            $this->getLogger()->warning("Invalid max-recording-size in config.yml, using default value 8192");
            $maxSize = 8192;
        }
        $this->interceptor->setBufferLimit($maxSize * 1024, function() use ($maxSize) : void{
            $path = $this->stopRecording();
            $recorder = $this->recorder;
            $this->recorder = null;

            $this->getLogger()->notice($this->translate("consoleexporter.limit", [$maxSize, $path]));
            if($recorder instanceof Player && $recorder->isConnected()){
                $recorder->sendMessage($this->translate("consoleexporter.limit", [$maxSize, basename($path)], $recorder));
                $this->playSound($recorder, FeedbackSounds::warn());
            }
        });
    }

    protected function onEnable() : void{
        CompletionRegistry::getInstance()->activate($this);

        $command = new BaseCommand(
            "consoleexporter",
            $this,
            new CommandConfigData("consoleexporter", [
                "name" => "consoleexport",
                "permission" => "op",
                "aliases" => ["ce"]
            ]),
            new ClosureMessageTranslator(
                function(string $id, array $params, ?CommandSender $sender) : ?string{
                    $translated = $this->translate($id, $params, $sender);
                    return $translated === $id ? null : $translated; // null falls back to the English default
                }
            )
        );
        // /consoleexport [start|stop]: without an argument the recording is toggled
        $command->addOverload((new Overload($command))
            ->addParameter((new EnumParameter("mode", true))->setEnum(
                new Enum("consoleexporter.mode", ["start" => "start", "stop" => "stop"])
            )->setDisplayName("consoleexporter.mode.name"))
            ->setHandler($this->handleCommand(...))
        );
        $this->getServer()->getCommandMap()->register($this->getName(), $command);

        //Lets the players switch the feedback sounds with /feedbacksound (only one plugin registers it)
        FeedbackPreferences::registerCommand($this);
    }

    protected function onDisable() : void{
        $this->indicatorTask?->cancel();
        $this->indicatorTask = null;
        $this->interceptor->disable();
        $this->interceptor->flushBuffer();
    }

    /** @param array<int|string, mixed> $args */
    private function handleCommand(CommandSender $sender, array $args, Overload $overload) : bool{
        $mode = $args["mode"] ?? null;
        $recording = $this->interceptor->isEnabled();
        if($mode === "start" && $recording){
            $sender->sendMessage($this->translate("consoleexporter.start.already", [], $sender));
            $this->playSound($sender, FeedbackSounds::error());
        }elseif($mode === "stop" && !$recording){
            $sender->sendMessage($this->translate("consoleexporter.stop.notRecording", [], $sender));
            $this->playSound($sender, FeedbackSounds::error());
        }elseif($recording){
            $path = $this->stopRecording();
            $this->recorder = null;
            $sender->sendMessage($this->translate("consoleexporter.stop.success", [basename($path)], $sender));
            $this->playSound($sender, FeedbackSounds::success());
        }else{
            $this->interceptor->enable();
            $this->recorder = $sender;
            $sender->sendMessage($this->translate("consoleexporter.start.success", [], $sender));
            if($sender instanceof Player){
                $this->startIndicator($sender);
            }
        }
        return true;
    }

    /** Shows the recording time and size on the action bar of the player every second while recording */
    private function startIndicator(Player $player) : void{
        $this->recordingStartedAt = time();
        $this->indicatorTask?->cancel();
        $this->showIndicator($player);
        $this->indicatorTask = $this->getScheduler()->scheduleRepeatingTask(
            new ClosureTask(function() use ($player) : void{
                if($this->recorder !== $player || !$this->interceptor->isEnabled() || !$player->isConnected()){
                    $this->indicatorTask?->cancel();
                    $this->indicatorTask = null;
                    return;
                }
                $this->showIndicator($player);
            }),
            20
        );
    }

    private function showIndicator(Player $player) : void{
        $elapsed = max(0, time() - $this->recordingStartedAt);
        $player->sendActionBarMessage($this->translate("consoleexporter.indicator", [
            sprintf("%02d:%02d", intdiv($elapsed, 60), $elapsed % 60),
            number_format($this->interceptor->getBufferSize() / 1024, 1)
        ], $player));
    }

    private function playSound(CommandSender $sender, PlaySound $sound) : void{
        if($this->feedbackSound && $sender instanceof Player && $sender->isConnected()){
            $sound->send($sender);
        }
    }

    /** Stops the recording and exports it, returns the exported file path */
    private function stopRecording() : string{
        $this->interceptor->disable();
        $this->indicatorTask?->cancel();
        $this->indicatorTask = null;
        if($this->recorder instanceof Player && $this->recorder->isConnected()){
            $this->recorder->sendActionBarMessage(""); // Clears the indicator
        }

        $path = $this->getDataFolder() . "console-exporter-" . date("Y-m-d-H-i-s") . ".html";
        $this->exporter->export($path, $this->interceptor->flushBuffer());
        return $path;
    }
}
