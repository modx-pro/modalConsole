<?php

use PHPUnit\Framework\TestCase;

class StubCacheManager
{
    public $stored = array();
    public $value = null;
    public $getCalls = 0;

    public function get($key, $options = array())
    {
        $this->getCalls++;
        return $this->value;
    }

    public function set($key, $value, $expires = 0, $options = array())
    {
        $this->stored[$key] = $value;
        return true;
    }

    public function remove($key, $options = array())
    {
        unset($this->stored[$key]);
        return true;
    }

    public function clean($type, $options = array())
    {
        $this->stored = array();
        return true;
    }
}

class ModalConsoleHistoryTest extends TestCase
{
    /**
     * @return array{0: modalConsoleHistory, 1: StubCacheManager}
     */
    private function history($limit = 20, $cached = null)
    {
        $cache = new StubCacheManager();
        $cache->value = $cached;
        $history = new modalConsoleHistory($cache, array('userFolder' => 'test/', 'limit' => $limit));
        return array($history, $cache);
    }

    public function testCacheMissLoadsEmptyHistory(): void
    {
        list($history) = $this->history(20, false);
        $this->assertSame(array(), $history->getKeys());
        $this->assertTrue($history->isEmpty());
        $this->assertSame(0, $history->count());
    }

    public function testNonArrayCacheValueIsIgnored(): void
    {
        list($history) = $this->history(20, 'broken');
        $this->assertSame(array(), $history->getKeys());
        $this->assertSame('', $history->getLastItem());
    }

    public function testArrayCacheValueIsLoaded(): void
    {
        list($history) = $this->history(20, array('a' => 'code a'));
        $this->assertSame(array('a'), $history->getKeys());
        $this->assertSame('code a', $history->getItem('a'));
    }

    public function testLimitKeepsTheLatestItems(): void
    {
        list($history) = $this->history(2);
        $history->addItem('k1', 'c1')->addItem('k2', 'c2')->addItem('k3', 'c3');
        $this->assertSame(array('k2', 'k3'), $history->getKeys());
    }

    public function testZeroLimitDropsItems(): void
    {
        list($history) = $this->history(0);
        $history->addItem('k1', 'c1');
        $this->assertSame(array(), $history->getKeys());
    }

    public function testAddingAnExistingKeyMovesItToTheEnd(): void
    {
        list($history) = $this->history(20);
        $history->addItem('k1', 'c1')->addItem('k2', 'c2')->addItem('k1', 'c1 new');
        $this->assertSame(array('k2', 'k1'), $history->getKeys());
        $this->assertSame('c1 new', $history->getLastItem());
    }

    public function testDeleteItem(): void
    {
        list($history) = $this->history(20);
        $history->addItem('k1', 'c1');
        $history->deleteItem('k1');
        $this->assertFalse($history->hasItem('k1'));
    }

    public function testSaveStoresItemsInCache(): void
    {
        list($history, $cache) = $this->history(20);
        $history->addItem('k1', 'c1');
        $this->assertTrue($history->save());
        $this->assertSame(array('k1' => 'c1'), $cache->stored['history']);
    }

    public function testSaveDoesNothingAtZeroLimit(): void
    {
        list($history, $cache) = $this->history(0);
        $this->assertFalse($history->save());
        $this->assertArrayNotHasKey('history', $cache->stored);
    }

    public function testClearEmptiesHistoryAndCache(): void
    {
        list($history, $cache) = $this->history(20);
        $history->addItem('k1', 'c1');
        $history->clear();
        $this->assertTrue($history->isEmpty());
        $this->assertSame(array(), $cache->stored['history']);
    }
}
