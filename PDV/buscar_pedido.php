
<?php

include 'conexao.php';

header('Content-Type: application/json; charset=utf-8');

$idVenda = (int) ($_GET['id'] ?? 0);

if ($idVenda <= 0) {
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'ID da venda inválido.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$sql = "
    SELECT
        vp.idVendaProdutos,
        COALESCE(vp.nomeProduto, p.nome) AS nomeProduto,
        vp.quantidade,
        COALESCE(vp.valorUnitario, p.valor) AS valorUnitario
    FROM vendaprodutos vp
    LEFT JOIN produtos p
        ON p.idProduto = vp.idProduto
    WHERE vp.idVenda = ?
    ORDER BY vp.idVendaProdutos ASC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Erro ao consultar o pedido.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt->bind_param('i', $idVenda);
$stmt->execute();

$resultado = $stmt->get_result();

$itens = [];
$valorTotal = 0;

while ($item = $resultado->fetch_assoc()) {

    $quantidade = (int) $item['quantidade'];
    $valorUnitario = (float) $item['valorUnitario'];

    $subtotal = round($quantidade * $valorUnitario, 2);

    $itens[] = [
        'nome' => $item['nomeProduto'] ?: 'Produto não identificado',
        'quantidade' => $quantidade,
        'valorUnitario' => $valorUnitario,
        'subtotal' => $subtotal
    ];

    $valorTotal += $subtotal;
}

$stmt->close();

echo json_encode([
    'sucesso' => true,
    'idVenda' => $idVenda,
    'itens' => $itens,
    'valorTotal' => round($valorTotal, 2)
], JSON_UNESCAPED_UNICODE);

$conn->close();
