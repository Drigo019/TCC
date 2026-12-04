
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function responder($sucesso, $mensagem, $dados = []) {
    echo json_encode(array_merge([
        'sucesso' => $sucesso,
        'mensagem' => $mensagem
    ], $dados), JSON_UNESCAPED_UNICODE);
    exit;
}

try {

    // Verificar se o cliente está logado
    if (empty($_SESSION['cliente_id'])) {
        responder(false, 'Você precisa entrar na sua conta para adicionar produtos.');
    }

    // Verificar o método da requisição
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        responder(false, 'Requisição inválida.');
    }

    // Receber o ID do produto
    $idProduto = filter_input(INPUT_POST, 'idProduto', FILTER_VALIDATE_INT);

    if (!$idProduto || $idProduto <= 0) {
        responder(false, 'Produto inválido.');
    }

    // Conectar ao banco
    $conn = new mysqli(
        "localhost",
        "root",
        "",
        "containerdoqueijo",
        3306
    );

    $conn->set_charset("utf8mb4");

    // Inicializar carrinho
    if (!isset($_SESSION['carrinho']) || !is_array($_SESSION['carrinho'])) {
        $_SESSION['carrinho'] = [];
    }

    // Buscar produto no banco
    $sql = "SELECT idProduto, nome, valor, imagem, estoque
            FROM produtos
            WHERE idProduto = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $idProduto);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $produto = $resultado->fetch_assoc();

    $stmt->close();

    if (!$produto) {
        responder(false, 'Produto não encontrado.');
    }

    $estoque = (int)$produto['estoque'];

    // Quantidade atual no carrinho
    $quantidadeAtual = 0;

    if (isset($_SESSION['carrinho'][$idProduto])) {
        $quantidadeAtual = (int)
            $_SESSION['carrinho'][$idProduto]['quantidade'];
    }

    // Verificar estoque
    if ($estoque <= 0) {
        responder(false, 'Este produto está sem estoque.');
    }

    if ($quantidadeAtual >= $estoque) {
        responder(false, 'Você já adicionou todo o estoque disponível.');
    }

    // Adicionar ou aumentar quantidade
    if ($quantidadeAtual > 0) {

        $_SESSION['carrinho'][$idProduto]['quantidade']++;

        // Atualizar informações do produto
        $_SESSION['carrinho'][$idProduto]['nome'] = $produto['nome'];
        $_SESSION['carrinho'][$idProduto]['valor'] = $produto['valor'];
        $_SESSION['carrinho'][$idProduto]['imagem'] = $produto['imagem'];

    } else {

        $_SESSION['carrinho'][$idProduto] = [
            'quantidade' => 1,
            'nome' => $produto['nome'],
            'valor' => $produto['valor'],
            'imagem' => $produto['imagem']
        ];
    }

    $conn->close();

    responder(
        true,
        'Produto adicionado ao carrinho com sucesso!'
    );

} catch (Throwable $erro) {

    error_log('Erro ao adicionar produto: ' . $erro->getMessage());

    responder(
        false,
        'Ocorreu um erro interno ao adicionar o produto. Tente novamente.'
    );
}
