<?php
// Anotacoes.php
// Versão melhorada baseada no seu arquivo original.
// Salva em notas.txt (no mesmo diretório) e valida no servidor:
// - impede notas vazias (trim + strip_tags)
// - limita tamanho
// - usa flock para escrita segura
// - lista com saída escapada

declare(strict_types=1);

$file = __DIR__ . '/notas.txt';

// Helpers
function e(string $s): string {
    return htmlentities($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sanitize(string $s, int $max = 5000): string {
    // remove tags, espaços nas pontas e caracteres nulos
    $s = trim($s);
    $s = strip_tags($s);
    $s = str_replace(["\0"], '', $s);
    if (mb_strlen($s) > $max) {
        $s = mb_substr($s, 0, $max);
    }
    return $s;
}

// Descobrir ação (salvar | listar)
$acao = $_POST['acao'] ?? ($_GET['acao'] ?? '');

if ($acao === 'salvar') {

    // Receber e sanitizar dados
    $nome = sanitize((string)($_POST['nome'] ?? ''), 200);
    $data = sanitize((string)($_POST['data'] ?? ''), 50);
    $notas = sanitize((string)($_POST['notas'] ?? ''), 5000);

    // Validar no servidor: impede campos vazios ou só com espaços
    $erros = [];
    if ($nome === '') {
        $erros[] = 'Nome é obrigatório.';
    }
    if ($data === '') {
        $erros[] = 'Data é obrigatória.';
    }
    if ($notas === '') {
        $erros[] = 'Notas não podem ficar vazias.';
    }
    // Exemplo: exigir tamanho mínimo (opcional)
    if ($notas !== '' && mb_strlen($notas) < 3) {
        $erros[] = 'Notas muito curtas — escreva pelo menos 3 caracteres.';
    }

    if (!empty($erros)) {
        // Mostrar erros e não gravar nada
        echo "<!doctype html><html lang='pt-br'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Erro ao salvar</title></head><body>";
        echo "<h2>Não foi possível salvar a anotação</h2>";
        echo "<ul>";
        foreach ($erros as $err) {
            echo "<li>" . e($err) . "</li>";
        }
        echo "</ul>";
        echo "<p><a href='Notas.html'>&larr; Voltar ao formulário</a></p>";
        echo "</body></html>";
        exit;
    }

    // Substituir quebras de linha problemáticas e montar linha
    $nome = str_replace(["\r", "\n"], ' ', $nome);
    $data = str_replace(["\r", "\n"], ' ', $data);
    // manter quebras no campo notas, mas remover \r para padronizar
    $notas = str_replace("\r", '', $notas);

    $linha = "Nome: {$nome} | Data: {$data} | Notas: {$notas}"  . PHP_EOL;

    // Gravar usando fopen + flock para segurança
    $fp = @fopen($file, 'a');
    if ($fp === false) {
        http_response_code(500);
        echo "Erro ao abrir arquivo para gravação. Verifique permissões no servidor.";
        exit;
    }

    if (flock($fp, LOCK_EX)) {
        $written = fwrite($fp, $linha);
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);

        if ($written === false) {
            http_response_code(500);
            echo "Erro ao gravar no arquivo.";
            exit;
        }

        echo "<!doctype html><html lang='pt-br'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Salvo</title></head><body>";
        echo "<h2>Dados salvos com sucesso!</h2>";
        echo "<p>" . e("Anotação de {$nome} em {$data} registrada.") . "</p>";
        echo "<p><a href='Notas.html'>&larr; Voltar</a> | <a href='Anotacoes.php?acao=listar'>Ver todas as notas</a></p>";
        echo "</body></html>";
        exit;

    } else {
        fclose($fp);
        http_response_code(500);
        echo "Não foi possível bloquear o arquivo para gravação.";
        exit;
    }

} elseif ($acao === 'listar') {

    // Listar conteúdo com saída escapada
    echo "<!doctype html><html lang='pt-br'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Notas Salvas</title></head><body>";
    echo "<h2>Notas Salvas</h2>";

    if (!file_exists($file)) {
        echo "<p>Nenhuma nota encontrada.</p>";
        echo "<p><a href='Notas.html'>&larr; Voltar</a></p></body></html>";
        exit;
    }

    // Ler com file_get_contents (é rápido o suficiente para arquivos pequenos)
    $conteudo = @file_get_contents($file);
    if ($conteudo === false) {
        http_response_code(500);
        echo "Erro ao ler o arquivo de notas.";
        exit;
    }

    // Exibir com quebras convertidas e saída segura
    echo "<pre style='white-space:pre-wrap;word-break:break-word;background:#f8f9fb;padding:12px;border-radius:8px;border:1px solid #e6eef8;'>" . e($conteudo) . "</pre>";
    echo "<p><a href='Notas.html'>&larr; Voltar</a></p>";
    echo "</body></html>";
    exit;

} else {
    // Ação inválida ou acesso direto
    echo "<!doctype html><html lang='pt-br'><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'><title>Ação inválida</title></head><body>";
    echo "<h2>Ação inválida</h2>";
    echo "<p>Use o formulário para salvar ou listar notas.</p>";
    echo "<p><a href='Notas.html'>&larr; Voltar ao formulário</a></p>";
    echo "</body></html>";
    exit;
}
