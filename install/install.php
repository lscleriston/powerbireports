<?php

/**
 * Cria e atualiza a estrutura do plugin. Pode ser executado várias vezes:
 * tabelas e dados existentes são preservados.
 */
function plugin_powerbireports_runInstall() {
    global $DB;

    $options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

    $tables = [
        'glpi_plugin_powerbireports_configs' => "
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `tenant_id` varchar(255) DEFAULT NULL,
            `client_id` varchar(255) DEFAULT NULL,
            `client_secret` text,
            `group_id` varchar(255) DEFAULT NULL,
            `report_id` varchar(255) DEFAULT NULL,
            `last_token` text,
            `token_expiry` timestamp NULL DEFAULT NULL,
            `last_embed_token` text,
            `embed_token_expiry` timestamp NULL DEFAULT NULL,
            `is_encrypted` tinyint NOT NULL DEFAULT '0',
            PRIMARY KEY (`id`)",
        'glpi_plugin_powerbireports_reports' => "
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `name` varchar(255) NOT NULL,
            `group_id` varchar(255) NOT NULL,
            `report_id` varchar(255) NOT NULL,
            `description` text,
            `icon_path` varchar(255) DEFAULT NULL,
            `update_mode` varchar(30) NOT NULL DEFAULT 'api',
            `update_table` varchar(255) DEFAULT NULL,
            `update_column` varchar(255) DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)",
    ];
    foreach (['users', 'groups', 'profiles'] as $type) {
        $tables["glpi_plugin_powerbireports_reports_{$type}"] = "
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `plugin_powerbireports_reports_id` int unsigned NOT NULL,
            `{$type}_id` int unsigned NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unicity` (`plugin_powerbireports_reports_id`, `{$type}_id`),
            KEY `{$type}_id` (`{$type}_id`)";
    }

    foreach ($tables as $table => $definition) {
        if (!$DB->tableExists($table)) {
            $DB->doQuery("CREATE TABLE `$table` ($definition) $options");
        }
    }

    // Instalações anteriores: colunas que podem faltar
    $reports = 'glpi_plugin_powerbireports_reports';
    $columns = [
        'icon_path'     => "varchar(255) DEFAULT NULL",
        'update_mode'   => "varchar(30) NOT NULL DEFAULT 'api'",
        'update_table'  => "varchar(255) DEFAULT NULL",
        'update_column' => "varchar(255) DEFAULT NULL",
    ];
    foreach ($columns as $column => $type) {
        if (!$DB->fieldExists($reports, $column, false)) {
            $DB->doQuery("ALTER TABLE `$reports` ADD COLUMN `$column` $type");
        }
    }

    plugin_powerbireports_encryptSecrets();
    plugin_powerbireports_installRights();

    return true;
}

/** Cifra, com a chave do GLPI, credenciais gravadas em texto puro. */
function plugin_powerbireports_encryptSecrets() {
    global $DB;

    $table = 'glpi_plugin_powerbireports_configs';
    if (!$DB->fieldExists($table, 'is_encrypted', false)) {
        $DB->doQuery("ALTER TABLE `$table` MODIFY `client_secret` text, ADD COLUMN `is_encrypted` tinyint NOT NULL DEFAULT '0'");
    }

    $key = new GLPIKey();
    foreach ($DB->request(['FROM' => $table, 'WHERE' => ['is_encrypted' => 0]]) as $row) {
        $data = ['is_encrypted' => 1];
        foreach (['client_secret', 'last_token'] as $field) {
            if (!empty($row[$field])) {
                $data[$field] = $key->encrypt($row[$field]);
            }
        }
        $DB->update($table, $data, ['id' => $row['id']]);
    }
}

/** Registra o direito do plugin e libera para quem administra o GLPI (Super-Admin). */
function plugin_powerbireports_installRights() {
    global $DB;

    if (countElementsInTable('glpi_profilerights', ['name' => 'powerbireports']) > 0) {
        return; // mantém as permissões já configuradas
    }

    ProfileRight::addProfileRights(['powerbireports']);

    $admins = $DB->request([
        'SELECT' => ['profiles_id', 'rights'],
        'FROM'   => 'glpi_profilerights',
        'WHERE'  => ['name' => 'config'],
    ]);
    foreach ($admins as $admin) {
        if ($admin['rights'] & UPDATE) {
            $DB->update(
                'glpi_profilerights',
                ['rights' => READ | UPDATE],
                ['name' => 'powerbireports', 'profiles_id' => $admin['profiles_id']]
            );
            if (($_SESSION['glpiactiveprofile']['id'] ?? null) == $admin['profiles_id']) {
                $_SESSION['glpiactiveprofile']['powerbireports'] = READ | UPDATE;
            }
        }
    }
}

/**
 * Desinstalação: tabelas, credenciais e permissões são preservadas de propósito,
 * para que uma reinstalação ou atualização não perca a configuração.
 */
function plugin_powerbireports_runUninstall() {
    return true;
}
