<?php

class StubCacheManager
{
    public $stored = array();
    public $value = null;
    public $getCalls = 0;
    public $lastKey = null;
    public $lastOptions = array();

    public function get($key, $options = array())
    {
        $this->getCalls++;
        $this->lastKey = $key;
        $this->lastOptions = $options;
        return $this->value;
    }

    public function set($key, $value, $expires = 0, $options = array())
    {
        $this->lastKey = $key;
        $this->lastOptions = $options;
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
