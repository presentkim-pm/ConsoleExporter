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

use pocketmine\console\ConsoleCommandSender;
use pocketmine\event\HandlerListManager;
use pocketmine\event\Listener;
use pocketmine\event\server\CommandEvent;
use pocketmine\plugin\PluginOwnedTrait;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskHandler;
use pocketmine\Server;
use pocketmine\utils\TextFormat;

use function ob_end_flush;
use function ob_flush;
use function ob_start;
use function str_starts_with;
use function trim;

use const PHP_EOL;

final class ConsoleOutputInterceptor implements Listener{
    use PluginOwnedTrait;

    private bool $enabled = false;
    private string $buffer = "";
    private ?TaskHandler $taskHandler = null;

    /** Maximum buffer size in bytes, 0 means unlimited */
    private int $maxBufferSize = 0;
    private bool $limitReached = false;
    /** @var (\Closure() : void)|null */
    private ?\Closure $onLimitReached = null;

    /**
     * Sets the maximum buffer size in bytes, 0 means unlimited.
     * When the buffer reaches it, recording stops collecting and $onLimitReached is called on the next tick.
     *
     * @phpstan-param (\Closure() : void)|null $onLimitReached
     */
    public function setBufferLimit(int $maxBufferSize, ?\Closure $onLimitReached = null) : void{
        if($maxBufferSize < 0){
            throw new \InvalidArgumentException("Max buffer size must be 0 or greater, $maxBufferSize given");
        }
        $this->maxBufferSize = $maxBufferSize;
        $this->onLimitReached = $onLimitReached;
    }

    public function isLimitReached() : bool{
        return $this->limitReached;
    }

    public function flushBuffer() : string{
        $buffer = $this->buffer;
        $this->buffer = "";

        return trim($buffer);
    }

    public function writeBuffer(string $buffer) : string{
        if(!$this->limitReached){
            // Keep the whole chunk to avoid cutting a multibyte character or a format code in half
            $this->buffer .= $buffer;
            if($this->maxBufferSize > 0 && strlen($this->buffer) >= $this->maxBufferSize){
                $this->limitReached = true;
            }
        }

        return $buffer;
    }

    public function isEnabled() : bool{
        return $this->enabled;
    }

    public function enable() : void{
        if($this->enabled){
            return;
        }

        $this->limitReached = false;

        // Start capturing output buffer
        ob_start($this->writeBuffer(...));
        Server::getInstance()->getPluginManager()->registerEvents($this, $this->owningPlugin);

        // Start flushing output buffer for avoid console messages delayed
        // Output buffering can't be stopped inside its own handler, so the size limit is handled here
        $this->taskHandler = $this->owningPlugin->getScheduler()->scheduleRepeatingTask(
            new ClosureTask(function() : void{
                ob_flush();
                if($this->limitReached && $this->onLimitReached !== null){
                    ($this->onLimitReached)();
                }
            }),
            1
        );

        $this->enabled = true;
    }

    /** @priority HIGHEST */
    public function onCommandEvent(CommandEvent $event) : void{
        if(!$this->enabled || !($event->getSender() instanceof ConsoleCommandSender)){
            return;
        }

        $command = trim($event->getCommand());
        if(str_starts_with($command, "#")){ // If command starts with "#", Ignore command (comment line)
            $event->cancel();
        }else{ // Else, Apply italic effect to make a distinction from comments
            $this->writeBuffer(TextFormat::ITALIC);
        }
        $this->writeBuffer(TextFormat::GRAY . $command . TextFormat::RESET . PHP_EOL);
    }

    public function disable() : void{
        if(!$this->enabled){
            return;
        }

        // Stop capturing output buffer
        ob_end_flush();
        HandlerListManager::global()->unregisterAll($this);

        // Stop flushing output buffer
        $this->taskHandler?->cancel();
        $this->taskHandler = null;

        $this->enabled = false;
    }
}
