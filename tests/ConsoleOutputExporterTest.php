<?php

declare(strict_types=1);

namespace kim\present\consoleexporter\tests;

use kim\present\consoleexporter\ConsoleOutputExporter;
use PHPUnit\Framework\TestCase;
use pocketmine\utils\Terminal;
use pocketmine\utils\TextFormat;

final class ConsoleOutputExporterTest extends TestCase{

    private string $path;

    protected function setUp() : void{
        $this->path = sys_get_temp_dir() . '/consoleexporter-test-' . bin2hex(random_bytes(4)) . '.html';
    }

    protected function tearDown() : void{
        if(is_file($this->path)){
            unlink($this->path);
        }
    }

    private function export(string $buffer) : string{
        $exporter = new ConsoleOutputExporter(
            '<html><!--[STYLE]--><body><!--[CONTROLS]--><pre><!--[CONTENTS]--></pre><!--[SCRIPT]--></body></html>',
            'var a = 1;',
            '.t1 { color: red; }',
            '<svg></svg>'
        );
        $exporter->export($this->path, $buffer);
        $contents = file_get_contents($this->path);
        self::assertIsString($contents);
        return $contents;
    }

    public function testTemplatePlaceholdersAreReplaced() : void{
        $html = $this->export('hello');
        self::assertStringContainsString('<script>var a = 1;</script>', $html);
        self::assertStringContainsString('<style>.t1 { color: red; }</style>', $html);
        self::assertStringContainsString('<svg></svg>', $html);
        self::assertStringContainsString('<pre>hello</pre>', $html);
        self::assertStringNotContainsString('<!--[', $html);
    }

    public function testSpecialCharactersAreEscaped() : void{
        $html = $this->export("a <b> & \"c\" 'd'\r\ne");
        self::assertStringContainsString('a&nbsp;&lt;b&gt;&nbsp;&amp;&nbsp;&quot;c&quot;&nbsp;&apos;d&apos;<br/>e', $html);
    }

    public function testColorsAndFormatsBecomeSpanClasses() : void{
        $html = $this->export(TextFormat::RED . 'red' . TextFormat::BOLD . 'bold' . TextFormat::RESET . 'plain');
        self::assertStringContainsString('<span class="tc">red</span>', $html);
        self::assertStringContainsString('<span class="tc tl">bold</span>', $html);
        self::assertStringContainsString('</span>plain', $html);
    }

    public function testColorReplacesPreviousColor() : void{
        $html = $this->export(TextFormat::RED . 'a' . TextFormat::GREEN . 'b');
        self::assertStringContainsString('<span class="tc">a</span>', $html);
        self::assertStringContainsString('<span class="ta">b</span>', $html);
    }

    public function testTrailingWhitespaceIsTrimmed() : void{
        $html = $this->export("line\n\n");
        self::assertStringContainsString('<pre>line</pre>', $html);
    }

    public function testTerminalCodesAreConverted() : void{
        Terminal::init(true);
        try{
            $html = $this->export(Terminal::$COLOR_RED . 'red' . Terminal::$FORMAT_RESET . 'plain');
        }finally{
            Terminal::init(false);
        }
        self::assertStringContainsString('<span class="tc">red</span>', $html);
        self::assertStringContainsString('</span>plain', $html);
    }
}
