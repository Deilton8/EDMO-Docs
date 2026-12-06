<?php

declare(strict_types=1);

namespace App\Modules\Settings\Repositories;

use App\Core\Database;

final class SettingRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return array<string,string> */
    public function all(): array
    {
        $map = [];
        foreach ($this->db->select('SELECT setting_key, setting_value FROM settings') as $row) {
            $map[(string) $row['setting_key']] = (string) $row['setting_value'];
        }

        return $map;
    }

    public function set(string $key, string $value): void
    {
        $this->db->execute(
            'INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)',
            [$key, $value, date('Y-m-d H:i:s')]
        );
    }
}
