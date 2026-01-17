<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../app/Helpers/Performance.php';

class PerformanceTest extends TestCase
{
    public function testCreateCountQuery()
    {
        $sql = "SELECT * FROM users WHERE status = 'active' ORDER BY created_at DESC LIMIT 10";
        $countSql = Performance::createCountQuery($sql);
        
        $this->assertStringContainsString("COUNT(*) as total", $countSql);
        $this->assertStringNotContainsString("ORDER BY", $countSql);
        $this->assertStringNotContainsString("LIMIT", $countSql);
    }
}
