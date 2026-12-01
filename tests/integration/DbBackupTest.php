<?php

namespace integration;

use db;
use PHPUnit\Framework\TestCase;

class DbBackupTest extends TestCase
{
    public function testSqlBackupSchreibtDatei(): void
    {
        $dumpfile = db::sql_backup();

        $this->assertNotSame('', $dumpfile, 'Datenbanksicherung ist fehlgeschlagen.');
        $this->assertFileExists($dumpfile);
        $this->assertStringContainsString('/system/backups/', $dumpfile);
        $this->assertGreaterThan(0, filesize($dumpfile));
        $this->assertStringContainsString('CREATE TABLE', (string) file_get_contents($dumpfile));

        unlink($dumpfile);
    }
}
