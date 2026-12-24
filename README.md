# Power BI Reports Plugin para GLPI 12

## Descrição
Este plugin permite integrar relatórios do Power BI ao GLPI, funcionando como uma **Central de Relatórios** onde é possível cadastrar e visualizar múltiplos relatórios diretamente na interface do GLPI.

## Funcionalidades
- ✅ Cadastro de múltiplos relatórios do Power BI
- ✅ Central de Relatórios com cards visuais
- ✅ Ícones personalizados para cada relatório
- ✅ Visualização de relatórios embutidos na interface do GLPI
- ✅ Gerenciamento de credenciais (Tenant ID, Client ID, Client Secret)
- ✅ Cache de tokens para melhor performance
- ✅ Controle de permissões do plugin (READ para visualizar, UPDATE para gerenciar)
- ✅ Permissões por relatório (segmentação por usuários e grupos)

## Requisitos
- GLPI 12.0.x
- PHP na versão exigida pelo GLPI 12
- Acesso ao banco de dados MySQL/MariaDB
- Extensão cURL do PHP habilitada
- Extensão fileinfo do PHP habilitada (para upload de ícones)

## Instalação

1. Extraia a pasta `powerbireports` em `glpi/plugins/`.
2. Permita que o servidor web grave os ícones:

```bash
mkdir -p /var/www/glpi/plugins/powerbireports/pics/icons
chown www-data:www-data /var/www/glpi/plugins/powerbireports/pics/icons
```

3. Em **Configuração > Plugins**, clique em **Instalar** e depois em **Ativar**.

A instalação cria as tabelas, cifra o segredo com a chave do GLPI e libera o plugin para o perfil Super-Admin.

### Passo 3: Configurar as credenciais do Power BI

1. Vá em **Plugins > Power BI Reports > Configuração** (ou pelo menu lateral).
2. Preencha os campos na seção **Authorization Settings**:
   - **Tenant ID**: ID do tenant do Azure AD.
   - **Client ID**: ID do aplicativo registrado no Azure AD.
   - **Client Secret**: Segredo do aplicativo.
3. Clique em **Salvar**.

### Passo 4: Cadastrar relatórios

1. Na mesma página de configuração, localize a seção **Add New Report**.
2. Preencha os campos:
   - **Report Name**: Nome amigável para o relatório.
   - **Group ID (Workspace ID)**: ID do workspace no Power BI.
   - **Report ID**: ID do relatório no Power BI.
   - **Description**: Descrição opcional do relatório.
   - **Icon**: Ícone personalizado para o relatório (opcional).
3. Clique em **Add Report**.
4. Repita para adicionar mais relatórios.

### Passo 5: Definir permissões por relatório

1. Em **Configuração > Power BI Reports**, localize a lista de relatórios.
2. Clique em **Edit** no relatório desejado.
3. Na seção **Permissões de Visualização**:
   - Selecione **Usuários Autorizados**, **Grupos Autorizados** e/ou **Perfis Autorizados**.
4. Clique em **Salvar**.

> Regra de acesso: um relatório sem usuário, grupo ou perfil vinculado não fica visível para ninguém, exceto para quem administra o GLPI (direito de atualizar a configuração, por padrão o Super-Admin).

## Ícones Personalizados

Cada relatório pode ter um ícone personalizado que será exibido na Central de Relatórios.

### Formatos suportados
- PNG (recomendado)
- JPG/JPEG
- GIF
- SVG
- WebP

### Tamanhos recomendados
| Tamanho | Uso |
|---------|-----|
| **64x64 px** | Ideal para exibição padrão |
| **128x128 px** | Boa qualidade em telas retina |
| **256x256 px** | Máximo recomendado |

> **Dica:** Use imagens quadradas para melhor visualização. Imagens maiores serão redimensionadas automaticamente para 64x64px na exibição.

### Alterando o ícone
1. Acesse **Plugins > Power BI Reports > Configuração**.
2. Clique em **Edit** no relatório desejado.
3. Faça upload de um novo ícone ou marque "Remover ícone atual" para voltar ao ícone padrão.

## Uso

### Visualizar Relatórios
1. Acesse **Plugins > Power BI Reports**.
2. Na Central de Relatórios, clique em **View Report** no card do relatório desejado.
3. O relatório será carregado diretamente na interface do GLPI.

### Gerenciar Relatórios
1. Acesse **Plugins > Power BI Reports > Configuração**.
2. Na tabela de relatórios registrados, você pode:
   - **View**: Visualizar o relatório
   - **Edit**: Editar os dados do relatório (nome, IDs, descrição, ícone)
   - **Delete**: Excluir o relatório

## Atualização de versões anteriores

**Não é preciso desinstalar.** Faça backup do banco e da pasta do plugin (fora de `plugins/`), substitua os arquivos e clique em **Instalar/Atualizar** e **Ativar** em **Configuração > Plugins**. Tabelas e dados são preservados.

Depois de atualizar:

- Vincule usuários, grupos ou perfis aos relatórios que antes não tinham vínculo.
- Gere um novo segredo do aplicativo no Azure e salve-o na configuração.

## Desinstalação

A desinstalação **preserva** tabelas, credenciais, relatórios e permissões. Para apagar tudo, faça backup e remova manualmente as tabelas `glpi_plugin_powerbireports_*`.

## Estrutura de Arquivos

```
powerbireports/
├── ajax/
│   ├── get_embed_token.php     # Gera embed token para relatório específico
│   └── get_report_schema.php   # Tabelas e colunas do dataset (exige UPDATE)
├── front/
│   ├── index.php               # Central de Relatórios (página principal)
│   ├── config.form.php         # Configuração e gerenciamento de relatórios
│   ├── report.view.php         # Visualização de relatório individual
│   ├── report.form.php         # Edição de relatório
│   ├── icon.php                # Servidor de ícones (autenticado)
│   ├── test_token.php          # Teste de access token
│   └── test_embed_token.php    # Teste de embed token
├── inc/
│   ├── config.class.php        # Classe de configuração e tokens
│   ├── configitem.class.php    # Model para tabela de configs
│   ├── reportitem.class.php    # Model para tabela de relatórios
│   └── menu.class.php          # Definição do menu
├── install/
│   └── install.php             # Cria e atualiza as tabelas
├── pics/
│   └── icons/                  # Diretório para ícones dos relatórios
├── hook.php                    # Hooks do plugin
├── setup.php                   # Setup do plugin
└── README.md                   # Esta documentação
```

## Estrutura do Banco de Dados

### glpi_plugin_powerbireports_configs
Armazena as credenciais de acesso ao Power BI.

| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | int | Chave primária |
| tenant_id | varchar(255) | ID do tenant do Azure AD |
| client_id | varchar(255) | ID do aplicativo |
| client_secret | varchar(255) | Segredo do aplicativo |
| group_id | varchar(255) | ID do workspace (legacy) |
| report_id | varchar(255) | ID do relatório (legacy) |
| last_token | text | Último access token gerado |
| token_expiry | datetime | Data de expiração do token |
| last_embed_token | text | Último embed token gerado |
| embed_token_expiry | datetime | Data de expiração do embed token |

### glpi_plugin_powerbireports_reports
Armazena os relatórios cadastrados.

| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | int | Chave primária |
| name | varchar(255) | Nome do relatório |
| group_id | varchar(255) | ID do workspace do Power BI |
| report_id | varchar(255) | ID do relatório no Power BI |
| description | text | Descrição do relatório |
| icon_path | varchar(255) | Caminho do ícone personalizado |
| update_mode | varchar(30) | Fonte de atualização (`api` ou `table_column`) |
| update_table | varchar(255) | Tabela para leitura de data de atualização |
| update_column | varchar(255) | Coluna de data de atualização |
| dataset_id | varchar(255) | Dataset ID do Power BI |
| created_at | datetime | Data de criação |
| updated_at | datetime | Data de atualização |

### glpi_plugin_powerbireports_reports_users
Armazena permissões por usuário para cada relatório.

| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | int | Chave primária |
| plugin_powerbireports_reports_id | int | ID do relatório |
| users_id | int | ID do usuário GLPI autorizado |

### glpi_plugin_powerbireports_reports_groups
Armazena permissões por grupo para cada relatório.

| Campo | Tipo | Descrição |
|-------|------|-----------|
| id | int | Chave primária |
| plugin_powerbireports_reports_id | int | ID do relatório |
| groups_id | int | ID do grupo GLPI autorizado |

## Troubleshooting

### Erro 500 ao acessar o plugin
- Verifique os logs do Apache: `tail -f /var/log/apache2/error.log`
- Verifique também `files/_log/php-errors.log` do GLPI
- Verifique as permissões do diretório de ícones

### Ícone não aparece
- Verifique se o diretório `pics/icons/` existe e tem permissões corretas
- Formatos suportados: PNG, JPG, GIF, SVG, WebP
- Tamanho máximo recomendado: 256x256 pixels

### Relatório não carrega
- Teste o Access Token em **Configuração > Test Access Token**
- Teste o Embed Token em **Configuração > Test Embed Token**
- Verifique se as credenciais (Tenant ID, Client ID, Client Secret) estão corretas
- Verifique se o aplicativo no Azure AD tem permissões para Power BI

### Erro "Permission denied"
- O usuário precisa ter permissão READ no perfil para visualizar relatórios
- O usuário precisa ter permissão UPDATE no perfil para gerenciar relatórios
- Configure as permissões em **Administração > Perfis > [Perfil] > Power BI Reports**

## Suporte
Em caso de dúvidas ou problemas, entre em contato com o administrador do sistema.

## Changelog

### v3.0.0
- Compatibilidade com o GLPI 12 (deixa de suportar GLPI 10 e 11)
- Tabelas criadas pela própria instalação e preservadas na desinstalação
- Correções de segurança no controle de acesso e no armazenamento de credenciais
- Relatórios sem vínculo deixam de ser visíveis para todos

### v2.2.0
- Adicionado controle de acesso por perfis
- Incluída tabela de permissões por perfil (`reports_profiles`)
- Atualizada lógica de verificação de permissões para incluir perfis
- Corrigido bug no carregamento de grupos (remoção de filtro `is_active` inválido)

### v2.1.0
- Adicionada segmentação de visualização por relatório (usuários e grupos)
- Incluídas tabelas de permissões por relatório (`reports_users` e `reports_groups`)
- Adicionados campos de atualização por relatório (`update_mode`, `update_table`, `update_column`, `dataset_id`)
- Atualizada documentação de instalação, upgrade e desinstalação para a nova estrutura

### v1.1.0
- Adicionado suporte a ícones personalizados para relatórios
- Novo script `icon.php` para servir ícones de forma segura
- Atualizada documentação com instruções de upgrade

### v1.0.0
- Versão inicial
- Central de Relatórios com cards visuais
- Gerenciamento de múltiplos relatórios
- Integração com Power BI via Azure AD

## Licença
Este plugin é distribuído sob a licença GPLv2+.
