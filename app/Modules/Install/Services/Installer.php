<?php

declare(strict_types=1);

namespace App\Modules\Install\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Exceptions\ValidationException;
use App\Modules\Settings\Services\SettingsService;
use PDO;
use PDOException;

/** Instalação guiada: verifica requisitos, cria tabelas, administrador, definições e a configuração local. */
final class Installer
{
    public function __construct(private Config $config)
    {
    }

    /** @return list<array{label:string,ok:bool,hint:string}> */
    public function requirements(): array
    {
        $writable = fn (string $path): bool => is_dir($path) && is_writable($path);

        return [
            ['label' => 'PHP 8.1 ou superior (actual: ' . PHP_VERSION . ')', 'ok' => PHP_VERSION_ID >= 80100, 'hint' => 'Altere a versão do PHP no cPanel (MultiPHP Manager).'],
            ['label' => 'Extensão PDO MySQL', 'ok' => extension_loaded('pdo_mysql'), 'hint' => 'Active "pdo_mysql" na selecção de extensões do PHP.'],
            ['label' => 'Extensão mbstring', 'ok' => extension_loaded('mbstring'), 'hint' => 'Active "mbstring" na selecção de extensões do PHP.'],
            ['label' => 'Extensão JSON e ctype', 'ok' => extension_loaded('json') && extension_loaded('ctype'), 'hint' => 'Normalmente activas por defeito.'],
            ['label' => 'Pasta config/ com permissão de escrita', 'ok' => $writable($this->config->path('config')), 'hint' => 'Defina a permissão 755 (ou 775) na pasta config.'],
            ['label' => 'Pasta storage/ com permissão de escrita', 'ok' => $writable($this->config->storagePath()) && $writable($this->config->storagePath('logs')) && $writable($this->config->storagePath('sessions')) && $writable($this->config->storagePath('uploads')), 'hint' => 'Defina a permissão 755 (ou 775) em storage e subpastas.'],
        ];
    }

    public function requirementsMet(): bool
    {
        foreach ($this->requirements() as $requirement) {
            if (!$requirement['ok']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array{host:string,port:int,name:string,user:string,pass:string} $db
     * @param array{name:string,username:string,email:string,password:string} $admin
     * @throws ValidationException
     */
    public function install(array $db, array $admin, callable $hash): void
    {
        $pdo = $this->connect($db);

        if ($this->hasUsers($pdo)) {
            throw ValidationException::field('db_name', 'Esta base de dados já contém um sistema instalado. Use uma base de dados vazia.');
        }

        $this->runSchema($pdo);
        $this->seed($pdo, $admin, $hash);
        $this->writeConfig($db);

        file_put_contents($this->config->storagePath('installed.lock'), 'Instalado em ' . date('Y-m-d H:i:s') . "\n");
    }

    /** @param array{host:string,port:int,name:string,user:string,pass:string} $db */
    private function connect(array $db): PDO
    {
        try {
            return Database::connect($db);
        } catch (PDOException $e) {
            $reason = match ((int) $e->getCode()) {
                1045 => 'utilizador ou palavra-passe da base de dados incorrectos',
                1049 => 'a base de dados indicada não existe',
                2002 => 'não foi possível contactar o servidor da base de dados (verifique o anfitrião)',
                1044 => 'o utilizador não tem permissão nesta base de dados (associe-o à base no cPanel)',
                default => 'erro ' . $e->getCode(),
            };

            throw ValidationException::field('db_name', 'Não foi possível ligar à base de dados: ' . $reason . '.');
        }
    }

    private function hasUsers(PDO $pdo): bool
    {
        $exists = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();

        return $exists !== false && (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    }

    private function runSchema(PDO $pdo): void
    {
        $sql = (string) file_get_contents($this->config->path('database/schema.sql'));
        $sql = (string) preg_replace('/^\s*--.*$/m', '', $sql);

        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $statement) {
            $pdo->exec($statement);
        }
    }

    /**
     * @param array{name:string,username:string,email:string,password:string} $admin
     */
    private function seed(PDO $pdo, array $admin, callable $hash): void
    {
        $now = date('Y-m-d H:i:s');

        $settings = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)
                                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach (SettingsService::DEFAULTS as $key => $value) {
            $settings->execute([$key, $value, $now]);
        }

        $pdo->prepare("INSERT INTO users (name, username, email, password_hash, role, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, 'admin', 1, ?, ?)")
            ->execute([$admin['name'], mb_strtolower($admin['username']), $admin['email'] !== '' ? mb_strtolower($admin['email']) : null, $hash($admin['password']), $now, $now]);
    }

    /** @param array{host:string,port:int,name:string,user:string,pass:string} $db */
    private function writeConfig(array $db): void
    {
        $content = "<?php\n\n// Gerado pelo instalador. Contém credenciais: nunca partilhe este ficheiro.\n"
            . 'return ' . var_export(['db' => $db], true) . ";\n";

        $path = $this->config->path('config/local.php');
        if (@file_put_contents($path, $content, LOCK_EX) === false) {
            throw ValidationException::field('db_name', 'Não foi possível escrever config/local.php. Verifique as permissões da pasta config.');
        }
        @chmod($path, 0640);
    }
}
