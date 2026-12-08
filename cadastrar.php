<?php
require_once __DIR__ . '/sessao.php';
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/envia_email.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit();
}

$is_ajax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');
$chave_token = hash('sha256', __FILE__ . '_CHECK_CADASTRO_HMAC_2026');

function responderJson($dados) {
    header('Content-Type: application/json; charset=utf-8');
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit();
}

function criarTokenCadastro(array $dados, string $secret): string {
    $json = json_encode($dados, JSON_UNESCAPED_UNICODE);
    $b64  = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
    $sig  = hash_hmac('sha256', $b64, $secret);
    return $b64 . '.' . $sig;
}

function lerTokenCadastro(string $token, string $secret): ?array {
    if ($token === '' || !str_contains($token, '.')) return null;
    [$b64, $sig] = explode('.', $token, 2);
    $esperado = hash_hmac('sha256', $b64, $secret);
    if (!hash_equals($esperado, $sig)) return null;
    $json = base64_decode(strtr($b64, '-_', '+/'), true);
    if ($json === false) return null;
    $dados = json_decode($json, true);
    return is_array($dados) ? $dados : null;
}

function mascararEmailDestino($email) {
    if (!str_contains($email, '@')) return $email;
    [$user, $dom] = explode('@', $email, 2);
    $vis = mb_substr($user, 0, min(2, mb_strlen($user)));
    return $vis . '***@' . $dom;
}

function validaCPF($cpf) {
    $c = preg_replace('/[^0-9]/', '', $cpf);
    if (strlen($c) !== 11 || preg_match('/(\d)\1{10}/', $c)) return false;
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $p = 0; $p < $t; $p++) {
            $d += $c[$p] * (($t + 1) - $p);
        }
        $d = ((10 * $d) % 11) % 10;
        if ((int)$c[$p] !== $d) return false;
    }
    return true;
}

$acao = $_POST['acao'] ?? 'iniciar_cadastro';

// Etapa 2: Confirma o código de 4 dígitos e grava a conta no banco
if ($acao === 'confirmar_codigo') {
    $token_post = trim($_POST['token_cadastro'] ?? '');
    $pend = $_SESSION['cadastro_pendente'] ?? lerTokenCadastro($token_post, $chave_token);

    if (!is_array($pend) || empty($pend['email']) || empty($pend['cpf_limpo'])) {
        responderJson(['ok' => false, 'reiniciar' => true, 'msg' => 'Dados do cadastro não encontrados. Clique em CRIAR novamente.']);
    }

    $expira = (int)($_SESSION['codigo_expira'] ?? ($pend['expira'] ?? 0));
    if (time() > $expira) {
        unset(
            $_SESSION['cadastro_pendente'],
            $_SESSION['codigo_verificacao'],
            $_SESSION['codigo_expira'],
            $_SESSION['acao_verificacao'],
            $_SESSION['tentativas_verificacao'],
            $_SESSION['email_destino_verificacao'],
            $_SESSION['email_pendente_envio']
        );
        responderJson(['ok' => false, 'reiniciar' => true, 'msg' => 'O código expirou. Clique em CRIAR novamente.']);
    }

    $codigo_digitado = preg_replace('/\D/', '', $_POST['codigo'] ?? '');
    $codigo_valido = false;

    if (strlen($codigo_digitado) === 4) {
        if (!empty($_SESSION['codigo_verificacao'])) {
            $codigo_valido = hash_equals((string)$_SESSION['codigo_verificacao'], $codigo_digitado);
        } elseif (!empty($pend['codigo_hash'])) {
            $codigo_valido = password_verify($codigo_digitado, $pend['codigo_hash']);
        }
    }

    if (!$codigo_valido) {
        $_SESSION['tentativas_verificacao'] = ($_SESSION['tentativas_verificacao'] ?? 0) + 1;
        $restantes = 5 - $_SESSION['tentativas_verificacao'];
        if ($restantes <= 0) {
            unset(
                $_SESSION['cadastro_pendente'],
                $_SESSION['codigo_verificacao'],
                $_SESSION['codigo_expira'],
                $_SESSION['acao_verificacao'],
                $_SESSION['tentativas_verificacao'],
                $_SESSION['email_destino_verificacao'],
                $_SESSION['email_pendente_envio']
            );
            responderJson(['ok' => false, 'reiniciar' => true, 'msg' => 'Limite de tentativas excedido. Refaça o cadastro.']);
        }
        responderJson(['ok' => false, 'msg' => "Código incorreto. Tentativas restantes: $restantes"]);
    }

    $stmt_dup = $conn->prepare("SELECT id_user FROM Usuarios WHERE CPF = ? OR Matricula = ? OR LOWER(Email) = ?");
    $stmt_dup->bind_param("sss", $pend['cpf_limpo'], $pend['matricula'], $pend['email']);
    $stmt_dup->execute();
    $res_dup = $stmt_dup->get_result();
    if ($res_dup->num_rows > 0) {
        $stmt_dup->close();
        unset(
            $_SESSION['cadastro_pendente'],
            $_SESSION['codigo_verificacao'],
            $_SESSION['codigo_expira'],
            $_SESSION['acao_verificacao'],
            $_SESSION['tentativas_verificacao'],
            $_SESSION['email_destino_verificacao'],
            $_SESSION['email_pendente_envio']
        );
        responderJson(['ok' => false, 'reiniciar' => true, 'msg' => 'CPF, Matrícula/SIAPE ou E-mail já cadastrado.']);
    }
    $stmt_dup->close();

    $validado = 'sim';
    $stmt_insert = $conn->prepare("INSERT INTO Usuarios (Nome, CPF, Matricula, Email, Data_nasc, Senha, Tipo_user, validado) VALUES (?, ?, ?, ?, ?, ?, 'padrao', ?)");
    $stmt_insert->bind_param(
        "sssssss",
        $pend['nome'],
        $pend['cpf_limpo'],
        $pend['matricula'],
        $pend['email'],
        $pend['data_nascimento'],
        $pend['senha_hash'],
        $validado
    );

    if (!$stmt_insert->execute()) {
        $stmt_insert->close();
        $conn->close();
        responderJson(['ok' => false, 'msg' => 'Erro ao salvar conta no banco. Tente novamente.']);
    }

    $novo_id = $stmt_insert->insert_id;
    $stmt_insert->close();
    $conn->close();

    unset(
        $_SESSION['cadastro_pendente'],
        $_SESSION['codigo_verificacao'],
        $_SESSION['codigo_expira'],
        $_SESSION['acao_verificacao'],
        $_SESSION['tentativas_verificacao'],
        $_SESSION['email_destino_verificacao'],
        $_SESSION['email_pendente_envio'],
        $_SESSION['dados_cadastro'],
        $_SESSION['erros_cadastro']
    );

    session_regenerate_id(true);
    $_SESSION['usuario_id']   = $novo_id;
    $_SESSION['usuario_nome'] = $pend['nome'];
    $_SESSION['usuario_tipo'] = 'padrao';

    responderJson(['ok' => true, 'redirect' => 'FECHECKCOMUM.php']);
}

// Reenvio: gera novo código, atualiza o token e dispara o e-mail imediatamente
if ($acao === 'novo_codigo') {
    $token_post = trim($_POST['token_cadastro'] ?? '');
    $pend = $_SESSION['cadastro_pendente'] ?? lerTokenCadastro($token_post, $chave_token);

    if (!is_array($pend) || empty($pend['email'])) {
        responderJson(['ok' => false, 'reiniciar' => true, 'msg' => 'Dados expirados. Clique em Alterar dados e depois em CRIAR novamente.']);
    }

    $ultimo = $_SESSION['ultimo_envio_email'] ?? 0;
    $restante = 30 - (time() - $ultimo);
    if ($restante > 0) {
        responderJson(['ok' => false, 'msg' => "Aguarde {$restante}s para reenviar o código."]);
    }

    $email  = $pend['email'];
    $codigo = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    $expira = time() + 600;

    $pend['codigo_hash'] = password_hash($codigo, PASSWORD_DEFAULT);
    $pend['expira']      = $expira;
    $novo_token          = criarTokenCadastro($pend, $chave_token);

    $_SESSION['cadastro_pendente']         = $pend;
    $_SESSION['codigo_verificacao']        = $codigo;
    $_SESSION['codigo_expira']             = $expira;
    $_SESSION['tentativas_verificacao']    = 0;
    $_SESSION['acao_verificacao']          = 'primeiro_login';
    $_SESSION['email_destino_verificacao'] = $email;
    $_SESSION['email_pendente_envio']      = false;
    $_SESSION['ultimo_envio_email']        = time();

    session_write_close();
    $enviado = enviarCodigoEmail($email, $codigo);

    if ($enviado) {
        responderJson(['ok' => true, 'msg' => 'Novo código enviado!', 'token_cadastro' => $novo_token]);
    } else {
        responderJson(['ok' => false, 'msg' => 'Não foi possível enviar o e-mail agora. Tente novamente.', 'token_cadastro' => $novo_token]);
    }
}

// Etapa 1: Valida os campos do cadastro e envia o código imediatamente
$perfil_cadastro = (($_POST['perfil_cadastro'] ?? 'aluno') === 'professor') ? 'professor' : 'aluno';
$nome            = trim($_POST['nome'] ?? '');
$cpf             = trim($_POST['cpf'] ?? '');
$matricula       = preg_replace('/\D/', '', trim($_POST['matricula'] ?? ''));
$email           = mb_strtolower(trim($_POST['email'] ?? ''), 'UTF-8');
$data_nascimento = trim($_POST['data_nascimento'] ?? '');
$senha           = $_POST['senha'] ?? '';
$senha_conf      = $_POST['senha_conf'] ?? '';

$erros = [];

if (empty($nome) || mb_strlen($nome, 'UTF-8') < 3) {
    $erros['cad_nome'] = "O nome deve ter pelo menos 3 letras.";
}
if (!validaCPF($cpf)) {
    $erros['cad_cpf'] = "CPF inválido.";
}

if ($perfil_cadastro === 'professor') {
    if (empty($matricula) || strlen($matricula) !== 7 || !ctype_digit($matricula)) {
        $erros['cad_matricula'] = "Digite os 7 números do SIAPE.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros['cad_email'] = "Digite um e-mail válido.";
    } elseif (!str_ends_with($email, '@iffarroupilha.edu.br')) {
        $erros['cad_email'] = "Para professor, o e-mail deve ser @iffarroupilha.edu.br.";
    }
} else {
    if (empty($matricula) || strlen($matricula) !== 10 || !ctype_digit($matricula)) {
        $erros['cad_matricula'] = "Digite os 10 números da matrícula.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros['cad_email'] = "Digite um e-mail válido.";
    } elseif (!str_ends_with($email, '@aluno.iffar.edu.br')) {
        $erros['cad_email'] = "Para aluno, o e-mail deve ser @aluno.iffar.edu.br.";
    }
}

$data_atual = date("Y-m-d");
$d_obj = DateTime::createFromFormat('Y-m-d', $data_nascimento);
if (!$d_obj || $d_obj->format('Y-m-d') !== $data_nascimento || $data_nascimento > $data_atual || $data_nascimento < '1920-01-01') {
    $erros['cad_nascimento'] = "Data inválida.";
}

if (strlen($senha) < 8 || !preg_match('/[A-Z]/', $senha) || !preg_match('/[0-9]/', $senha) || !preg_match('/[^A-Za-z0-9]/', $senha)) {
    $erros['cad_senha'] = "A senha não atende aos requisitos mínimos de segurança.";
} elseif ($senha !== $senha_conf) {
    $erros['cad_senha'] = "As senhas não coincidem.";
}

$cpf_limpo = preg_replace('/[^0-9]/', '', $cpf);

$stmt_check = $conn->prepare("SELECT id_user, Email, CPF, Matricula FROM Usuarios WHERE CPF = ? OR Matricula = ? OR LOWER(Email) = ?");
$stmt_check->bind_param("sss", $cpf_limpo, $matricula, $email);
$stmt_check->execute();
$result_check = $stmt_check->get_result();

if ($result_check->num_rows > 0) {
    while ($row = $result_check->fetch_assoc()) {
        if (mb_strtolower($row['Email'], 'UTF-8') === $email) {
            $erros['cad_email'] = "Este e-mail já está cadastrado no sistema.";
        }
        if ($row['CPF'] === $cpf_limpo) {
            $erros['cad_cpf'] = "Este CPF já está cadastrado.";
        }
        if ($row['Matricula'] === $matricula) {
            $erros['cad_matricula'] = ($perfil_cadastro === 'professor')
                ? "Este SIAPE já está cadastrado."
                : "Esta matrícula já está cadastrada.";
        }
    }
}
$stmt_check->close();
$conn->close();

if (count($erros) > 0) {
    if ($is_ajax) {
        responderJson(['ok' => false, 'erros' => $erros]);
    }
    $_SESSION['erros_cadastro'] = $erros;
    $_SESSION['dados_cadastro'] = [
        'perfil_cadastro' => $perfil_cadastro,
        'nome'            => $nome,
        'cpf'             => $cpf,
        'matricula'       => $matricula,
        'email'           => $email,
        'data_nascimento' => $data_nascimento
    ];
    responderJson(['ok' => false, 'erros' => $erros]);
}

$codigo = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
$expira = time() + 600;

$pend = [
    'perfil_cadastro' => $perfil_cadastro,
    'nome'            => $nome,
    'cpf'             => $cpf,
    'cpf_limpo'       => $cpf_limpo,
    'matricula'       => $matricula,
    'email'           => $email,
    'data_nascimento' => $data_nascimento,
    'senha_hash'      => password_hash($senha, PASSWORD_DEFAULT),
    'codigo_hash'     => password_hash($codigo, PASSWORD_DEFAULT),
    'expira'          => $expira
];

$token_cadastro = criarTokenCadastro($pend, $chave_token);

$_SESSION['cadastro_pendente']         = $pend;
$_SESSION['codigo_verificacao']        = $codigo;
$_SESSION['codigo_expira']             = $expira;
$_SESSION['tentativas_verificacao']    = 0;
$_SESSION['acao_verificacao']          = 'primeiro_login';
$_SESSION['email_destino_verificacao'] = $email;
$_SESSION['email_pendente_envio']      = false;
$_SESSION['ultimo_envio_email']        = time();

session_write_close();

$enviado = enviarCodigoEmail($email, $codigo);

if ($is_ajax) {
    responderJson([
        'ok'              => true,
        'etapa'           => 'verificar',
        'email_mascarado' => mascararEmailDestino($email),
        'email_enviado'   => $enviado,
        'token_cadastro'  => $token_cadastro
    ]);
}

header("Location: index.php");
exit();