<?php

use PHPUnit\Framework\TestCase;

class StubLoader
{
    public $prefixes = array();

    public function addPsr4($prefix, $path)
    {
        $this->prefixes[$prefix] = $path;
    }
}

class StubModxBootstrap
{
    public static $loader;

    public static function getLoader()
    {
        return self::$loader;
    }
}

class BootstrapTest extends TestCase
{
    public function testBootstrapRegistersPsr4Prefix(): void
    {
        $loader = new StubLoader();
        StubModxBootstrap::$loader = $loader;
        $modx = 'StubModxBootstrap';
        $namespace = array('path' => '/tmp/component/');

        include dirname(__DIR__) . '/core/components/modalconsole/bootstrap.php';

        $this->assertArrayHasKey('modalConsole\\', $loader->prefixes);
        $this->assertSame('/tmp/component/src/', $loader->prefixes['modalConsole\\']);
    }

    public function testTheNamespacedHistoryClassExists(): void
    {
        $this->assertTrue(class_exists('modalConsole\\History'));
        $this->assertTrue(is_a('modalConsoleHistory', 'modalConsole\\History', true));
    }
}
