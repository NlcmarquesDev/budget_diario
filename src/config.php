<?php
// Configuração da app. Muda estes valores se precisares.

// Fuso horário usado para saber que dia é "hoje" e para a hora do lembrete.
const APP_TIMEZONE = 'Europe/Brussels';

// Ficheiro da base de dados SQLite (fica fora da pasta pública).
const DB_PATH = APP_ROOT . '/data/budget.sqlite';

// Contacto exigido pelo protocolo das notificações (Web Push).
// Põe aqui o teu email real: alguns serviços (ex.: Apple) recusam endereços inválidos.
const VAPID_SUBJECT = 'mailto:nunolcm@gmail.com';
