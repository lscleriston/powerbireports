<?php

use GlpiPlugin\Powerbireports\Profile;

function plugin_init_powerbireports() {
    global $PLUGIN_HOOKS;

    // Plugin compatível com CSRF
    $PLUGIN_HOOKS['csrf_compliant']['powerbireports'] = true;

    // Campos cifrados com a chave do GLPI (usados na troca de chave)
    $PLUGIN_HOOKS['secured_fields']['powerbireports'] = [
        'glpi_plugin_powerbireports_configs.client_secret',
        'glpi_plugin_powerbireports_configs.last_token',
    ];

    // Only load if the user has the right to use the plugin
    if (Session::haveRight('powerbireports', READ)) {
        // Adiciona o item de menu
        $PLUGIN_HOOKS["menu_toadd"]['powerbireports'] = [
            'tools' => 'PluginPowerbireportsMenu',
        ];
    }

    // Define a página de configuração do plugin
    $PLUGIN_HOOKS['config_page']['powerbireports'] = 'front/config.form.php';

    // Registra a classe Profile para gerenciar direitos
    Plugin::registerClass(Profile::class, [
        'addtabon' => ['Profile']
    ]);
}

function plugin_powerbireports_webdir(): string {
    global $CFG_GLPI;
    return $CFG_GLPI['root_doc'] . '/plugins/powerbireports';
}

function plugin_version_powerbireports() {
    return [
        'name'           => __('Power BI Reports', 'powerbireports'),
        'version'        => '2.3.0',
        'author'         => 'Cleriston Lopes',
        'license'        => 'GPLv3+',
        'homepage'       => 'https://github.com/lscleriston/powerbireports',
        'requirements'   => [
            'glpi' => [
                'min' => '11.0.0',
                'max' => '11.0.99',
            ]
        ]
    ];
}

function plugin_powerbireports_check_prerequisites() {
    if (version_compare(GLPI_VERSION, '11.0.0', '>=')) {
        return true;
    } else {
        echo "GLPI version NOT compatible. Requires GLPI >= 11.0";
        return false;
    }
}

function plugin_powerbireports_check_config($verbose = false) {
    if ($verbose) {
        echo 'Installed / not configured';
    }
    return true;
}