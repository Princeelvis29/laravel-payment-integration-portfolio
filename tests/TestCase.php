<?php
namespace Tests;
abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase {
    protected function setUp(): void {
        parent::setUp();
        config(['app.key'=>'base64:'.base64_encode(random_bytes(32))]);
    }
}
