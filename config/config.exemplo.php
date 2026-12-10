<?php
// Exemplo de configuração local. Copie para config.php e ajuste os dados.
return [
    'db' => [
        'host' => '127.0.0.1',
        'name' => 'controle',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'url' => 'http://localhost/controle',
        // Em produção, troque para 'producao'. No modo local, o link de
        // recuperação de senha é exibido na tela em vez de enviado por e-mail.
        'ambiente' => 'local',
    ],
];
