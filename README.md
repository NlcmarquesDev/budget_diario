# Budget Diário

App simples para gerir o budget diário de cada mês. Feita em **PHP simples + SQLite**, sem framework e sem servidor de base de dados.
Funciona no telemóvel como uma app (PWA: adicionas ao ecrã inicial) e no computador pelo browser.

## O que faz

- **Este mês:** resumo do mês (budget, gasto, saldo, disponível por dia), barra de progresso e lista dia a dia com gasto acumulado e saldo acumulado.
  Verde = abaixo do budget, vermelho = acima. Os dias sem valor ficam a cinzento e aparece um aviso para os preencheres.
- **Editar dia:** tocas num dia, escreves o total e vês logo a diferença e o saldo do mês. "Não gastei nada" grava 0 €. "Apagar" volta a pôr o dia como "por registar".
- **Relatórios:** meses fechados por ano, com gráfico do saldo de cada mês.
- **Definições:** budget diário (mantém-se nos meses seguintes até o alterares), lembrete diário, PIN, bloqueio automático e exportação (Excel, CSV e cópia da base de dados).
- Cada mês começa do zero: o saldo não passa de um mês para o outro.

## Requisitos

- PHP 8.2 ou mais recente (feito a pensar no 8.5), com as extensões `pdo_sqlite` e `zip`.
- `https` para as notificações e para instalar a app no telemóvel (em `localhost` funciona sem https).
- [Composer](https://getcomposer.org), só para as notificações.

## Instalação (servidor com PHP)

1. Copia a pasta para o servidor.
2. Aponta o site (document root) para a pasta **`public/`**. As pastas `src/`, `bin/` e `data/` ficam fora do acesso público.
   Se não conseguires mudar o document root, as pastas já têm um `.htaccess` que bloqueia o acesso (Apache).
3. Dá permissão de escrita ao PHP na pasta `data/` (é aí que fica o ficheiro `budget.sqlite`).
4. Para os lembretes:
   ```bash
   composer install --no-dev
   ```
   Põe o teu email em `src/config.php` (`VAPID_SUBJECT`) e adiciona ao cron:
   ```
   */5 * * * * php /caminho/para/budget-diario/bin/lembrete.php
   ```
5. Abre o site e **cria logo o teu PIN**. Até lá, qualquer pessoa que abra o endereço o pode criar.

## Instalação com Docker

```bash
docker compose up -d --build
```
A app fica em `http://localhost:8085` e a base de dados em `./data/budget.sqlite`.
O serviço `lembrete` envia as notificações. Se aparecer um erro de permissões na base de dados, corre `sudo chown -R 33:33 data` (33 = utilizador `www-data` do container). Põe a app atrás do teu proxy com https (ex.: o mesmo que usas no gestor de passwords).

## Testar no computador, sem instalar nada

```bash
php -S localhost:8080 -t public
```

## Instalar no telemóvel

- **Android (Chrome):** abre o site › menu ⋮ › *Instalar app*.
- **iPhone (Safari):** botão Partilhar › *Adicionar ao ecrã principal*. As notificações no iPhone só funcionam com a app aberta a partir do ecrã principal.

Depois, em **Definições › Notificações neste dispositivo › Ativar**. Usa "Enviar teste" para confirmar.

## Backup

- **Definições › Os meus dados › Base de dados** descarrega uma cópia completa (`.sqlite`).
- Para restaurar, para a app e substitui `data/budget.sqlite` por essa cópia.
- Excel e CSV servem para veres ou analisares os dados noutro sítio.

## Esqueci-me do PIN

No servidor, corre `php bin/repor-pin.php`. Os dados não se perdem e a app pede um PIN novo na próxima vez que a abrires.
Depois de 5 tentativas erradas, a app bloqueia 5 minutos, e cada novo bloqueio dura o dobro. Se a app estiver na internet, usa um PIN de 6 algarismos.

## Estrutura

```
public/            o que o browser vê
  index.php        todas as páginas (?p=mes, editar, relatorios, definicoes, exportar)
  assets/          app.css, app.js
  sw.js            service worker (app instalável + notificações)
  manifest.webmanifest, icons/
src/
  config.php       fuso horário, caminho da base de dados, email das notificações
  db.php           ligação SQLite e criação das tabelas
  calc.php         todas as contas (saldo, acumulados, relatórios)
  auth.php         PIN, bloqueio, proteção CSRF
  push.php         notificações
  export.php       Excel, CSV e cópia da base de dados
  views/           os ecrãs
bin/
  lembrete.php     envia o lembrete diário (cron)
  repor-pin.php    repõe o PIN
data/              budget.sqlite (criado automaticamente)
```

### Base de dados

| Tabela | Conteúdo |
|---|---|
| `budgets` | budget diário de cada mês (`2026-12` → `4000` cêntimos) |
| `days` | total gasto em cada dia (`2026-12-14` → `3120` cêntimos). Dia sem linha = por registar |
| `settings` | definições (PIN cifrado, lembrete, bloqueio…) |
| `push_subscriptions` | dispositivos que recebem o lembrete |

Os valores são guardados em cêntimos (números inteiros), para não haver erros de arredondamento.
