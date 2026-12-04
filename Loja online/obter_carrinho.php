
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

function responder($sucesso, $mensagem, $dados = []) {
    echo json_encode(array_merge([
        'sucesso' => $sucesso,
        'mensagem' => $mensagem
    ], $dados), JSON_UNESCAPED_UNICODE);
    exit;
}

try {

    if (!isset($_SESSION['carrinho']) ||
        !is_array($_SESSION['carrinho'])) {

        $_SESSION['carrinho'] = [];
    }

    $itens = [];
    $total = 0;
    $quantidadeTotal = 0;

    foreach ($_SESSION['carrinho'] as $id => $produto) {

        $quantidade = (int)($produto['quantidade'] ?? 0);
        $valor = (float)($produto['valor'] ?? 0);

        if ($quantidade <= 0) {
            continue;
        }

        $subtotal = $quantidade * $valor;

        $itens[] = [
            'id' => (int)$id,
            'nome' => $produto['nome'] ?? '',
            'imagem' => $produto['imagem'] ?? '',
            'valor' => $valor,
            'quantidade' => $quantidade,
            'subtotal' => $subtotal
        ];

        $total += $subtotal;
        $quantidadeTotal += $quantidade;
    }

    responder(true, 'Carrinho atualizado.', [
        'itens' => $itens,
        'total' => $total,
        'quantidade' => $quantidadeTotal
    ]);

} catch (Throwable $erro) {

    error_log('Erro ao consultar carrinho: ' . $erro->getMessage());

    responder(false, 'Não foi possível consultar o carrinho.');
}
