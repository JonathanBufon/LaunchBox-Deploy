# 🚀 LaunchBox Deploy - Documentação Técnica

## 1. Visão Geral do Projeto

O **LaunchBox Deploy** é uma aplicação web de automação de DevOps projetada para simplificar e centralizar o processo de *deploy* de projetos de software.
O sistema permite que equipas de desenvolvimento e operações registrem projetos versionados no Git (GitHub/GitLab) e servidores de destino, executando implantações remotas de forma segura e controlada.

O público-alvo são **equipas de desenvolvimento** que procuram uma ferramenta visual para gerir *deploys*, reduzir a necessidade de acesso manual a servidores e manter um histórico centralizado de todas as implantações.

### 🎯 Objetivos Principais

* **Automatizar:** Substituir o processo manual de *deploy* via SSH por uma interface web “one-click”.
* **Centralizar:** Manter um registo único de todos os projetos, servidores e histórico de *deploys*.
* **Monitorizar:** Fornecer feedback em tempo real sobre o progresso do *deploy* através de logs.
* **Segurança:** Garantir que todas as credenciais sensíveis (tokens de API, senhas de servidor) sejam armazenadas de forma segura.

---

## 2. Arquitetura do Sistema

O sistema foi construído sobre uma *stack* tecnológica moderna, seguindo os princípios **SOLID** e **GRASP** para garantir modularidade e manutenibilidade.

| **Componente**               | **Tecnologia / Implementação**         | **Responsabilidade**                                                         |
| ---------------------------- | -------------------------------------- | ---------------------------------------------------------------------------- |
| **Backend**                  | Symfony 6 (PHP 8.1+)                   | Lógica de negócio, gestão de rotas, API interna e orquestração dos serviços. |
| **Frontend**                 | Twig com Tailwind CSS                  | Renderização da interface do utilizador.                                     |
| **Base de Dados**            | MariaDB                                | Persistência dos dados (projetos, servidores, *deployments*).                |
| **ORM**                      | Doctrine                               | Mapeamento objeto-relacional e gestão de consultas à base de dados.          |
| **Processamento Assíncrono** | Symfony Messenger (Doctrine Transport) | Execução de tarefas de longa duração (*deploys*) em segundo plano.           |
| **Comunicação Remota**       | phpseclib/phpseclib                    | Conexão e execução de comandos em servidores remotos via SSH.                |
| **Criptografia**             | libsodium (nativo do PHP)              | Criptografia e desencriptação de credenciais sensíveis.                      |
| **Ambiente de Dev.**         | Docker (Nginx, PHP-FPM, MariaDB)       | Ambiente de desenvolvimento consistente e isolado.                           |

### Diagrama Conceitual de Comunicação

```
[Utilizador] <--> [Navegador] <--> [Nginx] <--> [PHP-FPM]
                                               |
     +-----------------------------------------+
     |                                         |
 [Symfony App] <-----> [MariaDB]          [Servidor Remoto]
     |                   |                       ^
     |              (Fila de Tarefas)            | (SSH)
     |                   |                       |
     +-----> [Messenger Worker] -----------------+
```

---

## 3. Fluxo de Funcionamento

O fluxo principal da aplicação é o de iniciar um novo *deploy*, projetado para ser assíncrono e robusto.

### 🗓️ Agendamento do Deploy

1. O utilizador submete o formulário **“Novo Deploy”**, selecionando um projeto, servidor e *branch/card*.
2. O `DeploymentController` recebe a requisição.
3. O `GitService` resolve o nome da *branch* (caso um ID de *card* tenha sido fornecido).
4. Uma nova entidade `Deployment` é criada na base de dados com o estado `pending`.
5. O controller despacha uma `DeployMessage` (com o ID do novo deploy) para a fila do **Symfony Messenger**.
6. O utilizador é imediatamente redirecionado para a página de logs.

### ⚙️ Execução em Background

* Um processo *worker* (`messenger:consume`) recebe a `DeployMessage` da fila.
* O `DeployMessageHandler` é acionado e carrega a entidade `Deployment`.
* O `DeployService` executa a lógica principal do *deploy*.

### 🐳 Processo de Deploy Remoto

1. O `DeployService` atualiza o estado para `running`.
2. Conecta-se ao servidor remoto via SSH.
3. Executa comandos dentro de um contentor Docker:

    * `docker run` → inicia um contentor temporário (ex: `composer:2`) montando o diretório de destino.
    * `docker exec` → executa comandos (`git clone/pull`, `composer install`, etc.).
4. Toda a saída (stdout/stderr) é capturada e escrita no arquivo de log `var/logs/deployments/deployment-ID.log`.
5. Estado final: `success` ou `failed`.
6. O contentor é removido (ou mantido em caso de falha para depuração).

### 🧾 Visualização dos Logs

* A página de detalhes do *deploy* usa AJAX para ler `/deployment/{id}/logs` a cada 2 segundos.
* O endpoint devolve o conteúdo atualizado do log, permitindo atualização em tempo real da interface.

---

## 4. Estrutura de Pastas e Arquivos

```
.
├── config/             
│   └── services.yaml          # Injeção de dependência
├── docker/
│   ├── nginx/
│   └── php/
├── src/
│   ├── Controller/            # Controladores HTTP
│   ├── Entity/                # Entidades Doctrine
│   ├── Form/                  # Formulários Symfony
│   ├── Message/
│   │   ├── DeployMessage.php
│   │   └── MessageHandler/
│   │       └── DeployMessageHandler.php
│   ├── Repository/            # Repositórios DQL
│   └── Service/               # Lógica de negócio
│       ├── EncryptionService.php
│       ├── GitService.php
│       └── DeployService.php
├── templates/                 # Templates Twig
├── var/
│   └── logs/
│       └── deployments/       # Logs de cada deploy
└── docker-compose.yml         # Configuração Docker principal
```

---

## 5. Componentes e Módulos

* **Project / Server / Deployment:** Estrutura CRUD padrão (Controller, Entity, Repository, Form, Templates).
* **EncryptionService:** Encriptação e desencriptação usando `libsodium` e `APP_SECRET`.
* **GitService:** Comunicação com APIs GitHub/GitLab, resolução de *branches* e *cards*.
* **DeployService:** Orquestra o *deploy* remoto via Docker, capturando logs e gerindo estados.

---

## 6. Base de Dados e Modelos

| **Entidade**   | **Campos Principais**                                              | **Relações**                                 |
| -------------- | ------------------------------------------------------------------ | -------------------------------------------- |
| **Project**    | `name`, `provider`, `repositoryUrl`, `apiToken`, `deployDirectory` | (1) Projeto → (N) Deployments                |
| **Server**     | `name`, `host`, `user`, `password`                                 | (1) Servidor → (N) Deployments               |
| **Deployment** | `branch`, `card`, `status`, `logFile`                              | (N) Deployments → (1) Projeto e (1) Servidor |

---

## 7. Pontos Críticos e Decisões Técnicas

* **Processamento Assíncrono:** Uso do *Symfony Messenger* para evitar *timeouts* e suportar cancelamentos futuros.
* **Deploy via Contentor Docker:** Isolamento e consistência de ambiente, facilitando logs e depuração.
* **Logs em Tempo Real:** Polling via AJAX pela simplicidade e compatibilidade universal.

---

## 8. Guia de Instalação e Execução

### 🔧 Pré-requisitos

* Docker
* Docker Compose

### 🪜 Passos

**1. Clonar o Repositório**

```bash
git clone https://gitlab.ixcsoft.com.br/jonathan.bufon/launchbox-deploy.git
cd launchbox-deploy
```

**2. Configurar o Ambiente**
Copie o `.env` e ajuste a `DATABASE_URL` se necessário.

**3. Iniciar os Contentores**

```bash
docker compose up -d --build
```

**4. Instalar Dependências**

```bash
docker compose exec php composer install
```

**5. Configurar Base de Dados**

```bash
# Apaga o banco de dados (caso exista de uma execução anterior)
docker compose exec php php bin/console doctrine:database:drop --force

docker compose exec php php bin/console doctrine:database:create --if-not-exists
docker compose exec php php bin/console make:migration
docker compose exec php php bin/console doctrine:migrations:migrate -n
docker compose exec php php bin/console messenger:setup-transports
```

**6. Iniciar o Worker do Messenger**

```bash
docker compose exec php php bin/console messenger:consume async
```

**7. Aceder à Aplicação**
👉 [http://localhost:8000](http://localhost:8000)

---

## 9. Possíveis Melhorias Futuras

* 🔁 **Restaurar Última Versão:** Botão para *redeploy* da *defaultBranch*.
* ⚙️ **Passos de Deploy Configuráveis:** Customização de comandos por projeto.
* ❌ **Cancelamento de Deploy:** Interrupção manual de tarefas em andamento.
* 🔔 **Notificações:** Alertas de sucesso/falha via e-mail ou integrações externas.
* 🔐 **Autenticação de Utilizadores:** Controle de acesso e permissões.

---
# launchBox-deploy
