<?php

use PHPUnit\Framework\TestCase;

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

    private function assertHistoryCacheOptions(StubCacheManager $cache): void
    {
        $this->assertSame('history', $cache->lastKey);
        $this->assertArrayHasKey(xPDO::OPT_CACHE_KEY, $cache->lastOptions);
        $this->assertSame('test/', $cache->lastOptions[xPDO::OPT_CACHE_KEY]);
    }

    public function testCacheMissLoadsEmptyHistory(): void
    {
        list($history, $cache) = $this->history(20, false);
        $this->assertSame(1, $cache->getCalls);
        $this->assertHistoryCacheOptions($cache);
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

    public function testLoadedHistoryIsTrimmedOnTheNextAdd(): void
    {
        list($history) = $this->history(2, array('a' => '1', 'b' => '2', 'c' => '3'));
        $history->addItem('d', '4');
        $this->assertSame(array('c', 'd'), $history->getKeys());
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
        $this->assertHistoryCacheOptions($cache);
    }

    public function testSaveDoesNothingAtZeroLimit(): void
    {
        list($history, $cache) = $this->history(0);
        $this->assertFalse($history->save());
        $this->assertArrayNotHasKey('history', $cache->stored);
    }

    public function testSaveForcesAtZeroLimit(): void
    {
        list($history, $cache) = $this->history(0);
        $history->addItem('k1', 'c1');
        $this->assertTrue($history->save(true));
        $this->assertSame(array(), $cache->stored['history']);
    }

    public function testClearEmptiesHistoryAndCache(): void
    {
        list($history, $cache) = $this->history(20);
        $history->addItem('k1', 'c1');
        $this->assertTrue($history->clear());
        $this->assertTrue($history->isEmpty());
        $this->assertSame(array(), $cache->stored['history']);
        $this->assertHistoryCacheOptions($cache);
    }
}
