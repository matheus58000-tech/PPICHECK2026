<?php
require_once __DIR__ . '/sessao.php';

$erro_campo         = $_SESSION['erro_campo'] ?? '';
$erro_msg           = $_SESSION['erro_msg'] ?? '';
$erro_geral         = $_SESSION['erro_geral'] ?? '';
$erros_cadastro     = $_SESSION['erros_cadastro'] ?? [];
$dados_cadastro     = $_SESSION['dados_cadastro'] ?? [];
$login_cpf_anterior = $_SESSION['login_cpf_anterior'] ?? '';
$msg_sucesso        = $_SESSION['msg_sucesso'] ?? '';

unset(
    $_SESSION['erro_campo'],
    $_SESSION['erro_msg'],
    $_SESSION['erro_geral'],
    $_SESSION['msg_sucesso'],
    $_SESSION['erros_cadastro'],
    $_SESSION['dados_cadastro'],
    $_SESSION['login_cpf_anterior']
);

$cadastro_pendente_ativo = isset($_SESSION['cadastro_pendente'], $_SESSION['codigo_verificacao'], $_SESSION['codigo_expira'])
    && time() <= $_SESSION['codigo_expira'];

if (isset($_SESSION['cadastro_pendente']) && !$cadastro_pendente_ativo) {
    unset(
        $_SESSION['cadastro_pendente'],
        $_SESSION['codigo_verificacao'],
        $_SESSION['codigo_expira'],
        $_SESSION['acao_verificacao'],
        $_SESSION['tentativas_verificacao'],
        $_SESSION['email_destino_verificacao'],
        $_SESSION['email_pendente_envio']
    );
}

$dados_pendentes = $cadastro_pendente_ativo ? $_SESSION['cadastro_pendente'] : $dados_cadastro;
$perfil_cadastro = (($dados_pendentes['perfil_cadastro'] ?? 'aluno') === 'professor') ? 'professor' : 'aluno';

$data_nasc_br = '';
if (!empty($dados_pendentes['data_nascimento']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dados_pendentes['data_nascimento'])) {
    $partes_dt = explode('-', $dados_pendentes['data_nascimento']);
    $data_nasc_br = $partes_dt[2] . '/' . $partes_dt[1] . '/' . $partes_dt[0];
}

function mascararEmailCadastro($email) {
    if (!str_contains($email, '@')) return $email;
    [$user, $dom] = explode('@', $email, 2);
    $vis = mb_substr($user, 0, min(2, mb_strlen($user)));
    return $vis . '***@' . $dom;
}

$email_pendente_mascarado = $cadastro_pendente_ativo
    ? mascararEmailCadastro($_SESSION['email_destino_verificacao'] ?? '')
    : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Check</title>
    <link rel="stylesheet" href="FELOGINCHECKCSS.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;900&display=swap" rel="stylesheet">

    <style>
        .strength-meter-container { margin-top: -10px; margin-bottom: 15px; width: 100%; }
        .strength-meter { height: 6px; background-color: #eee; border-radius: 3px; overflow: hidden; width: 100%; }
        .strength-meter-fill { height: 100%; width: 0%; transition: width 0.3s ease, background-color 0.3s ease; }
        .strength-text { font-size: 0.75rem; color: #777; margin-top: 5px; display: block; }
        .first-access-hint { font-size: 0.75rem; color: #666; margin-top: -8px; margin-bottom: 14px; display: block; }

        #view-register .error-text[hidden],
        #view-register .error-text-cadastro[hidden] {
            display: none !important;
        }

        .role-toggle-container {
            display: flex;
            background-color: #f0f2f5;
            border: 1px solid #d8dee6;
            border-radius: 10px;
            padding: 4px;
            margin: 12px 0 18px;
            gap: 4px;
            width: 100%;
        }
        .role-toggle-btn {
            flex: 1;
            border: none;
            background: transparent;
            color: #555;
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            font-size: 0.85rem;
            padding: 9px 12px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease;
        }
        .role-toggle-btn:hover:not(.active) {
            color: #004aad;
            background-color: rgba(0, 74, 173, 0.06);
        }
        .role-toggle-btn.active {
            background-color: #004aad;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(0, 74, 173, 0.25);
        }

        .cad-code-container { display: flex; gap: 12px; justify-content: center; margin: 20px 0; }
        .cad-code-box {
            width: 56px;
            height: 64px;
            font-size: 26px;
            text-align: center;
            border: 2px solid #ccc;
            border-radius: 12px;
            font-weight: 700;
            font-family: 'Montserrat', sans-serif;
            color: #333;
            background-color: #f9f9f9;
            transition: all 0.2s ease;
        }
        .cad-code-box:focus {
            border-color: #004aad;
            background-color: #fff;
            outline: none;
            box-shadow: 0 0 8px rgba(0, 74, 173, 0.2);
        }
        .email-status-box {
            font-size: 0.84rem;
            text-align: center;
            padding: 9px 12px;
            border-radius: 8px;
            margin-bottom: 12px;
            background: #f0f6ff;
            color: #004aad;
            border: 1px solid #cce0ff;
        }
        .email-status-box.erro { background: #fff8f8; color: #dc3545; border-color: #ffcaca; }
        .email-status-box.ok { background: #f0fff8; color: #10ac84; border-color: #b8f2d8; }
        .cad-verify-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 14px;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn-link-inline {
            background: none;
            border: none;
            color: #004aad;
            font-weight: 600;
            font-size: 0.83rem;
            cursor: pointer;
            text-decoration: underline;
            padding: 4px 0;
        }
        .btn-link-inline:disabled { color: #999; cursor: not-allowed; text-decoration: none; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">

            <div class="left-panel">
                <div class="logo-container">
                    <img src="LOGOCHECKADAP.jpg" alt="Logo Check" class="logo-img">
                </div>
            </div>

            <div class="divider"></div>

            <div class="right-panel">

                <div id="view-login" class="view-section active">
                    <h2 class="form-title">LOGIN</h2>

                    <?php if(!empty($msg_sucesso)): ?>
                        <div class="success-box"><i class="bi bi-check-circle"></i> <?php echo htmlspecialchars($msg_sucesso); ?></div>
                    <?php endif; ?>

                    <?php if(!empty($erro_geral)): ?>
                        <div class="error-text" style="color: #dc3545; text-align: center; font-weight: bold; margin-bottom: 15px; background: #fff8f8; padding: 10px; border-radius: 6px; border: 1px solid #ffcaca;">
                            <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erro_geral); ?>
                        </div>
                    <?php endif; ?>

                    <form id="login-form" action="login.php" method="POST">
                        <div class="input-group">
                            <input type="text" id="login-cpf" name="usuario" placeholder="CPF" maxlength="14" required
                                   value="<?php echo htmlspecialchars($login_cpf_anterior); ?>"
                                   class="<?php echo ($erro_campo === 'usuario') ? 'input-error' : ''; ?>">
                            <?php if($erro_campo === 'usuario'): ?>
                                <div class="error-text"><i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erro_msg); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="input-group">
                            <input type="password" name="senha" placeholder="Senha (em branco no 1º acesso)"
                                   class="<?php echo ($erro_campo === 'senha') ? 'input-error' : ''; ?>">
                            <i class="bi bi-eye toggle-password"></i>
                            <?php if($erro_campo === 'senha'): ?>
                                <div class="error-text"><i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erro_msg); ?></div>
                            <?php endif; ?>
                        </div>
                        <span class="first-access-hint"><i class="bi bi-info-circle"></i> Conta criada no laboratório? Digite apenas o CPF para criar sua senha.</span>

                        <button type="submit" class="btn-primary">ACESSAR O SISTEMA</button>

                        <a href="catalogo_visitante.php" class="btn-primary" style="display: flex; justify-content: center; align-items: center; margin-top: 15px; text-decoration: none; box-sizing: border-box;">ACESSAR CATÁLOGO</a>
                    </form>

                    <div class="links">
                        <a href="#" id="link-go-register">Não possui uma conta? Crie aqui.</a>
                        <a href="#" id="link-go-recover-login">Esqueceu sua senha?</a>
                    </div>
                </div>

                <div id="view-register" class="view-section hidden">
                    <div id="register-step-form" <?php echo $cadastro_pendente_ativo ? 'hidden' : ''; ?>>
                        <h2 class="form-title" style="margin-bottom: 0;">CADASTRO</h2>
                        <h3 class="form-subtitle" id="cadastro-subtitulo">
                            <?php echo $perfil_cadastro === 'professor' ? 'USUÁRIO PADRÃO — PROFESSOR' : 'USUÁRIO PADRÃO — ALUNO'; ?>
                        </h3>

                        <div id="cad-erro-geral" class="error-text-cadastro" <?php echo isset($erros_cadastro['geral']) ? '' : 'hidden'; ?>>
                            <?php if(isset($erros_cadastro['geral'])): ?>
                                <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erros_cadastro['geral']); ?>
                            <?php endif; ?>
                        </div>

                        <form id="form-cadastro-externo" action="cadastrar.php" method="POST" novalidate>
                            <input type="hidden" name="perfil_cadastro" id="perfil-cadastro-input" value="<?php echo htmlspecialchars($perfil_cadastro); ?>">

                            <div class="role-toggle-container" role="group" aria-label="Tipo de vínculo">
                                <button type="button" class="role-toggle-btn <?php echo $perfil_cadastro === 'aluno' ? 'active' : ''; ?>" data-role="aluno" onclick="selecionarPerfilCadastro('aluno')">
                                    <i class="bi bi-mortarboard-fill"></i> Aluno
                                </button>
                                <button type="button" class="role-toggle-btn <?php echo $perfil_cadastro === 'professor' ? 'active' : ''; ?>" data-role="professor" onclick="selecionarPerfilCadastro('professor')">
                                    <i class="bi bi-person-workspace"></i> Professor
                                </button>
                            </div>

                            <div class="input-group">
                                <input type="text" name="nome" placeholder="Nome Completo" required
                                       value="<?php echo htmlspecialchars($dados_pendentes['nome'] ?? ''); ?>"
                                       class="<?php echo isset($erros_cadastro['cad_nome']) ? 'input-error' : ''; ?>">
                                <div class="error-text" data-err="cad_nome" <?php echo isset($erros_cadastro['cad_nome']) ? '' : 'hidden'; ?>>
                                    <?php if(isset($erros_cadastro['cad_nome'])): ?>
                                        <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erros_cadastro['cad_nome']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="input-row">
                                <div class="input-group">
                                    <input type="text" id="cpf-input" name="cpf" placeholder="CPF" maxlength="14" required
                                           value="<?php echo htmlspecialchars($dados_pendentes['cpf'] ?? ''); ?>"
                                           class="<?php echo isset($erros_cadastro['cad_cpf']) ? 'input-error' : ''; ?>">
                                    <div id="cpf-realtime-feedback" style="font-size: 0.8rem; margin-top: 4px; font-weight: bold;"></div>
                                    <div class="error-text" data-err="cad_cpf" <?php echo isset($erros_cadastro['cad_cpf']) ? '' : 'hidden'; ?>>
                                        <?php if(isset($erros_cadastro['cad_cpf'])): ?>
                                            <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erros_cadastro['cad_cpf']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="input-group">
                                    <input type="text" id="matricula-siape-input" name="matricula" inputmode="numeric"
                                           placeholder="<?php echo $perfil_cadastro === 'professor' ? 'SIAPE (7 dígitos)' : 'Matrícula (10 dígitos)'; ?>"
                                           maxlength="<?php echo $perfil_cadastro === 'professor' ? '7' : '10'; ?>" required
                                           value="<?php echo htmlspecialchars($dados_pendentes['matricula'] ?? ''); ?>"
                                           class="<?php echo isset($erros_cadastro['cad_matricula']) ? 'input-error' : ''; ?>">
                                    <div class="error-text" data-err="cad_matricula" <?php echo isset($erros_cadastro['cad_matricula']) ? '' : 'hidden'; ?>>
                                        <?php if(isset($erros_cadastro['cad_matricula'])): ?>
                                            <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erros_cadastro['cad_matricula']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="input-group">
                                <input type="email" id="reg-email-input" name="email"
                                       placeholder="<?php echo $perfil_cadastro === 'professor' ? 'E-mail (@iffarroupilha.edu.br)' : 'E-mail (@aluno.iffar.edu.br)'; ?>" required
                                       value="<?php echo htmlspecialchars($dados_pendentes['email'] ?? ''); ?>"
                                       class="<?php echo isset($erros_cadastro['cad_email']) ? 'input-error' : ''; ?>">
                                <div class="error-text" data-err="cad_email" <?php echo isset($erros_cadastro['cad_email']) ? '' : 'hidden'; ?>>
                                    <?php if(isset($erros_cadastro['cad_email'])): ?>
                                        <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erros_cadastro['cad_email']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="input-group">
                                <input type="text" id="data_nasc_input" placeholder="Data de Nascimento (DD/MM/AAAA)" maxlength="10" required
                                       value="<?php echo htmlspecialchars($data_nasc_br); ?>"
                                       class="<?php echo isset($erros_cadastro['cad_nascimento']) ? 'input-error' : ''; ?>">
                                <input type="hidden" name="data_nascimento" id="data_nasc_hidden"
                                       value="<?php echo htmlspecialchars($dados_pendentes['data_nascimento'] ?? ''); ?>">
                                <div class="error-text" data-err="cad_nascimento" <?php echo isset($erros_cadastro['cad_nascimento']) ? '' : 'hidden'; ?>>
                                    <?php if(isset($erros_cadastro['cad_nascimento'])): ?>
                                        <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erros_cadastro['cad_nascimento']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="input-group" style="margin-bottom: 25px;">
                                <input type="password" name="senha" id="reg-senha" placeholder="Senha" required class="<?php echo isset($erros_cadastro['cad_senha']) ? 'input-error' : ''; ?>">
                                <i class="bi bi-eye toggle-password"></i>
                                <div class="error-text" data-err="cad_senha" <?php echo isset($erros_cadastro['cad_senha']) ? '' : 'hidden'; ?>>
                                    <?php if(isset($erros_cadastro['cad_senha'])): ?>
                                        <i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erros_cadastro['cad_senha']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="strength-meter-container">
                                <div class="strength-meter">
                                    <div class="strength-meter-fill" id="reg-meter-fill"></div>
                                </div>
                                <span class="strength-text" id="reg-meter-text">Mín. 8 caracteres, 1 maiúscula, 1 número e 1 caractere especial.</span>
                            </div>

                            <div class="input-group">
                                <input type="password" name="senha_conf" placeholder="Confirme sua Senha" required class="<?php echo isset($erros_cadastro['cad_senha']) ? 'input-error' : ''; ?>">
                                <i class="bi bi-eye toggle-password"></i>
                            </div>

                            <button type="submit" id="btn-submit-cadastro" class="btn-primary" style="margin-top: 10px;">CRIAR</button>
                        </form>
                    </div>

                    <div id="register-step-verify" <?php echo $cadastro_pendente_ativo ? '' : 'hidden'; ?>>
                        <h2 class="form-title" style="margin-bottom: 4px;">VERIFICAR E-MAIL</h2>
                        <p style="color: #555; text-align: center; margin-bottom: 12px; font-size: 0.92rem;">
                            Digite o código de 4 dígitos enviado para <strong id="cad-email-mascarado"><?php echo htmlspecialchars($email_pendente_mascarado); ?></strong> para concluir o cadastro:
                        </p>

                        <div id="cad-email-status-banner" class="email-status-box ok">
                            <i class="bi bi-envelope-check"></i> Código enviado! Verifique sua caixa de entrada e spam.
                        </div>

                        <div id="cad-verify-erro" class="error-text" hidden style="color: #dc3545; text-align: center; font-weight: bold; margin-bottom: 12px; background: #fff8f8; padding: 10px; border-radius: 6px; border: 1px solid #ffcaca;"></div>

                        <form id="form-confirmar-cadastro" novalidate>
                            <div class="cad-code-container">
                                <input type="text" class="cad-code-box" maxlength="1" inputmode="numeric" required autocomplete="off">
                                <input type="text" class="cad-code-box" maxlength="1" inputmode="numeric" required autocomplete="off">
                                <input type="text" class="cad-code-box" maxlength="1" inputmode="numeric" required autocomplete="off">
                                <input type="text" class="cad-code-box" maxlength="1" inputmode="numeric" required autocomplete="off">
                            </div>
                            <button type="submit" id="btn-confirmar-codigo-cad" class="btn-primary" style="margin-top: 8px;">CONFIRMAR E CRIAR CONTA</button>
                        </form>

                        <div class="cad-verify-actions">
                            <button type="button" id="btn-voltar-dados-cad" class="btn-link-inline">
                                <i class="bi bi-arrow-left"></i> Alterar dados
                            </button>
                            <button type="button" id="btn-reenviar-codigo-cad" class="btn-link-inline">
                                Reenviar código
                            </button>
                        </div>
                    </div>

                    <div class="links">
                        <a href="#" class="link-go-login">Já possui conta? Faça login aqui</a>
                    </div>
                </div>

                <div id="view-recover" class="view-section hidden">
                    <h2 class="form-title recover-title" style="margin-bottom: 5px;">RECUPERAÇÃO DE CONTA</h2>
                    <p style="color: #555; text-align: center; margin-bottom: 20px; font-size: 0.95rem;">Adicione seu e-mail utilizado no cadastro para receber um código de verificação.</p>

                    <form action="recuperar.php" method="POST">
                        <div class="input-group">
                            <input type="email" name="email_recuperacao" placeholder="Digite seu e-mail de cadastro" required class="<?php echo ($erro_campo === 'recuperacao') ? 'input-error' : ''; ?>">
                            <?php if($erro_campo === 'recuperacao'): ?>
                                <div class="error-text"><i class="bi bi-exclamation-circle-fill"></i> <?php echo htmlspecialchars($erro_msg); ?></div>
                            <?php endif; ?>
                        </div>
                        <button type="submit" class="btn-primary">ENVIAR CÓDIGO</button>
                    </form>

                    <div class="links" style="margin-top: 25px;">
                        <a href="#" class="link-go-login">Voltar para o Login</a>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script>
        const viewLogin = document.getElementById('view-login');
        const viewRegister = document.getElementById('view-register');
        const viewRecover = document.getElementById('view-recover');

        const linkGoRegister = document.getElementById('link-go-register');
        const linkGoRecoverLogin = document.getElementById('link-go-recover-login');
        const linksGoLogin = document.querySelectorAll('.link-go-login');

        let tokenCadastroAtual = '';

        function escapeHtmlCad(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function switchView(viewToShow) {
            viewLogin.classList.add('hidden');
            viewRegister.classList.add('hidden');
            viewRecover.classList.add('hidden');
            viewToShow.classList.remove('hidden');
        }

        linkGoRegister.addEventListener('click', (e) => { e.preventDefault(); switchView(viewRegister); });
        linkGoRecoverLogin.addEventListener('click', (e) => { e.preventDefault(); switchView(viewRecover); });

        linksGoLogin.forEach(link => {
            link.addEventListener('click', (e) => { e.preventDefault(); switchView(viewLogin); });
        });

        <?php if(!empty($erros_cadastro) || $cadastro_pendente_ativo): ?>
            switchView(viewRegister);
        <?php elseif($erro_campo === 'recuperacao'): ?>
            switchView(viewRecover);
        <?php endif; ?>

        function selecionarPerfilCadastro(perfil) {
            const hiddenInput = document.getElementById('perfil-cadastro-input');
            const subtitulo = document.getElementById('cadastro-subtitulo');
            const matInput = document.getElementById('matricula-siape-input');
            const emailInput = document.getElementById('reg-email-input');

            if (hiddenInput) hiddenInput.value = perfil;

            document.querySelectorAll('.role-toggle-btn').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-role') === perfil);
            });

            if (perfil === 'professor') {
                if (subtitulo) subtitulo.innerText = 'USUÁRIO PADRÃO — PROFESSOR';
                if (matInput) {
                    matInput.placeholder = 'SIAPE (7 dígitos)';
                    matInput.maxLength = 7;
                    matInput.value = matInput.value.replace(/\D/g, '').slice(0, 7);
                }
                if (emailInput) emailInput.placeholder = 'E-mail (@iffarroupilha.edu.br)';
            } else {
                if (subtitulo) subtitulo.innerText = 'USUÁRIO PADRÃO — ALUNO';
                if (matInput) {
                    matInput.placeholder = 'Matrícula (10 dígitos)';
                    matInput.maxLength = 10;
                    matInput.value = matInput.value.replace(/\D/g, '').slice(0, 10);
                }
                if (emailInput) emailInput.placeholder = 'E-mail (@aluno.iffar.edu.br)';
            }
        }

        const matSiapeInput = document.getElementById('matricula-siape-input');
        if (matSiapeInput) {
            matSiapeInput.addEventListener('input', function(e) {
                const max = parseInt(e.target.maxLength, 10) || 10;
                e.target.value = e.target.value.replace(/\D/g, '').slice(0, max);
            });
        }

        const stepForm = document.getElementById('register-step-form');
        const stepVerify = document.getElementById('register-step-verify');
        const formCadastro = document.getElementById('form-cadastro-externo');
        const formConfirmar = document.getElementById('form-confirmar-cadastro');
        const cadCodeBoxes = document.querySelectorAll('.cad-code-box');
        const cadStatusBanner = document.getElementById('cad-email-status-banner');
        const btnReenviarCad = document.getElementById('btn-reenviar-codigo-cad');
        const btnVoltarDadosCad = document.getElementById('btn-voltar-dados-cad');
        const cadVerifyErro = document.getElementById('cad-verify-erro');

        cadCodeBoxes.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                e.target.value = e.target.value.replace(/[^0-9]/g, '');
                if (e.target.value !== '' && index < cadCodeBoxes.length - 1) {
                    cadCodeBoxes[index + 1].focus();
                }
            });
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && e.target.value === '' && index > 0) {
                    cadCodeBoxes[index - 1].focus();
                }
            });
            input.addEventListener('paste', (e) => {
                const texto = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 4);
                if (texto.length === 4) {
                    e.preventDefault();
                    cadCodeBoxes.forEach((box, idx) => { box.value = texto[idx] || ''; });
                    cadCodeBoxes[3].focus();
                }
            });
        });

        let cooldownTimerCad = null;
        function iniciarCooldownCadastro(segundos) {
            if (!btnReenviarCad) return;
            if (cooldownTimerCad) clearInterval(cooldownTimerCad);
            let rest = segundos;
            btnReenviarCad.disabled = true;
            btnReenviarCad.innerText = `Reenviar código (${rest}s)`;
            cooldownTimerCad = setInterval(() => {
                rest--;
                if (rest <= 0) {
                    clearInterval(cooldownTimerCad);
                    btnReenviarCad.disabled = false;
                    btnReenviarCad.innerText = 'Reenviar código';
                } else {
                    btnReenviarCad.innerText = `Reenviar código (${rest}s)`;
                }
            }, 1000);
        }

        function limparErrosFormularioCadastro() {
            const geralEl = document.getElementById('cad-erro-geral');
            if (geralEl) {
                geralEl.innerHTML = '';
                geralEl.hidden = true;
            }
            formCadastro.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));
            formCadastro.querySelectorAll('[data-err]').forEach(el => {
                el.innerHTML = '';
                el.hidden = true;
            });
        }

        function exibirErrosFormularioCadastro(erros) {
            const mapaCampos = {
                cad_nome: 'nome',
                cad_cpf: 'cpf',
                cad_matricula: 'matricula',
                cad_email: 'email',
                cad_nascimento: 'data_nasc_input',
                cad_senha: 'senha'
            };

            if (erros.geral) {
                const geralEl = document.getElementById('cad-erro-geral');
                if (geralEl) {
                    geralEl.innerHTML = '<i class="bi bi-exclamation-circle-fill"></i> ' + escapeHtmlCad(erros.geral);
                    geralEl.hidden = false;
                }
            }

            Object.keys(erros).forEach(chave => {
                const box = formCadastro.querySelector(`[data-err="${chave}"]`);
                if (box) {
                    box.innerHTML = '<i class="bi bi-exclamation-circle-fill"></i> ' + escapeHtmlCad(erros[chave]);
                    box.hidden = false;
                }
                const campo = mapaCampos[chave];
                if (campo) {
                    const input = formCadastro.querySelector(`[name="${campo}"]`) || document.getElementById(campo);
                    if (input) input.classList.add('input-error');
                }
            });
        }

        if (formCadastro) {
            formCadastro.addEventListener('submit', async function(e) {
                e.preventDefault();
                limparErrosFormularioCadastro();

                const btn = document.getElementById('btn-submit-cadastro');
                const textoOriginal = btn.innerText;
                btn.disabled = true;
                btn.innerText = 'ENVIANDO CÓDIGO...';

                try {
                    const formData = new FormData(formCadastro);
                    formData.append('acao', 'iniciar_cadastro');

                    const resp = await fetch('cadastrar.php', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData
                    });
                    const res = await resp.json();

                    if (!res.ok) {
                        exibirErrosFormularioCadastro(res.erros || { geral: 'Verifique os campos preenchidos.' });
                    } else {
                        tokenCadastroAtual = res.token_cadastro || '';
                        document.getElementById('cad-email-mascarado').textContent = res.email_mascarado;
                        cadVerifyErro.innerHTML = '';
                        cadVerifyErro.hidden = true;
                        cadCodeBoxes.forEach(b => { b.value = ''; });
                        stepForm.hidden = true;
                        stepVerify.hidden = false;
                        cadCodeBoxes[0].focus();

                        if (res.email_enviado) {
                            cadStatusBanner.className = 'email-status-box ok';
                            cadStatusBanner.innerHTML = '<i class="bi bi-envelope-check"></i> Código enviado! Verifique sua caixa de entrada e spam.';
                            iniciarCooldownCadastro(30);
                        } else {
                            cadStatusBanner.className = 'email-status-box erro';
                            cadStatusBanner.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Não foi possível enviar o e-mail agora. Clique em Reenviar código.';
                            btnReenviarCad.disabled = false;
                        }
                    }
                } catch (err) {
                    exibirErrosFormularioCadastro({ geral: 'Erro de comunicação com o servidor. Tente novamente.' });
                } finally {
                    btn.disabled = false;
                    btn.innerText = textoOriginal;
                }
            });
        }

        if (formConfirmar) {
            formConfirmar.addEventListener('submit', async function(e) {
                e.preventDefault();
                cadVerifyErro.innerHTML = '';
                cadVerifyErro.hidden = true;

                const codigo = [...cadCodeBoxes].map(b => b.value.trim()).join('');
                if (codigo.length !== 4) {
                    cadVerifyErro.innerHTML = '<i class="bi bi-exclamation-circle-fill"></i> Digite os 4 dígitos do código.';
                    cadVerifyErro.hidden = false;
                    return;
                }

                const btn = document.getElementById('btn-confirmar-codigo-cad');
                const textoOriginal = btn.innerText;
                btn.disabled = true;
                btn.innerText = 'CONFIRMANDO...';

                try {
                    const formData = new FormData();
                    formData.append('acao', 'confirmar_codigo');
                    formData.append('codigo', codigo);
                    formData.append('token_cadastro', tokenCadastroAtual);

                    const resp = await fetch('cadastrar.php', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData
                    });
                    const res = await resp.json();

                    if (res.ok && res.redirect) {
                        window.location.href = res.redirect;
                        return;
                    }

                    cadVerifyErro.innerHTML = '<i class="bi bi-exclamation-circle-fill"></i> ' + escapeHtmlCad(res.msg || 'Código inválido.');
                    cadVerifyErro.hidden = false;

                    if (res.reiniciar) {
                        setTimeout(() => {
                            stepVerify.hidden = true;
                            stepForm.hidden = false;
                        }, 1800);
                    }
                } catch (err) {
                    cadVerifyErro.innerHTML = '<i class="bi bi-exclamation-circle-fill"></i> Falha ao validar código. Tente novamente.';
                    cadVerifyErro.hidden = false;
                } finally {
                    btn.disabled = false;
                    btn.innerText = textoOriginal;
                }
            });
        }

        if (btnReenviarCad) {
            btnReenviarCad.addEventListener('click', async () => {
                cadVerifyErro.innerHTML = '';
                cadVerifyErro.hidden = true;
                cadStatusBanner.className = 'email-status-box';
                cadStatusBanner.innerHTML = '<i class="bi bi-hourglass-split"></i> Reenviando código...';
                btnReenviarCad.disabled = true;

                try {
                    const formData = new FormData();
                    formData.append('acao', 'novo_codigo');
                    formData.append('token_cadastro', tokenCadastroAtual);
                    const r = await fetch('cadastrar.php', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        body: formData
                    });
                    const res = await r.json();
                    if (res.token_cadastro) {
                        tokenCadastroAtual = res.token_cadastro;
                    }
                    if (res.ok) {
                        cadStatusBanner.className = 'email-status-box ok';
                        cadStatusBanner.innerHTML = '<i class="bi bi-envelope-check"></i> Novo código enviado! Verifique sua caixa de entrada e spam.';
                        iniciarCooldownCadastro(30);
                    } else {
                        cadStatusBanner.className = 'email-status-box erro';
                        cadStatusBanner.innerHTML = '<i class="bi bi-exclamation-triangle"></i> ' + escapeHtmlCad(res.msg || 'Erro ao reenviar.');
                        btnReenviarCad.disabled = false;
                    }
                } catch (err) {
                    cadStatusBanner.className = 'email-status-box erro';
                    cadStatusBanner.innerHTML = '<i class="bi bi-exclamation-triangle"></i> Falha de conexão ao reenviar.';
                    btnReenviarCad.disabled = false;
                }
            });
        }

        if (btnVoltarDadosCad) {
            btnVoltarDadosCad.addEventListener('click', () => {
                cadVerifyErro.innerHTML = '';
                cadVerifyErro.hidden = true;
                stepVerify.hidden = true;
                stepForm.hidden = false;
            });
        }

        const cpfInput = document.getElementById('cpf-input');
        const feedbackCpf = document.getElementById('cpf-realtime-feedback');
        const submitCadastroBtn = document.getElementById('btn-submit-cadastro');

        if(cpfInput) {
            cpfInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 11) value = value.slice(0, 11);

                let maskedValue = value;
                if (maskedValue.length > 3 && maskedValue.length <= 6) {
                    maskedValue = maskedValue.replace(/(\d{3})(\d)/, '$1.$2');
                } else if (maskedValue.length > 6 && maskedValue.length <= 9) {
                    maskedValue = maskedValue.replace(/(\d{3})(\d{3})(\d)/, '$1.$2.$3');
                } else if (maskedValue.length > 9) {
                    maskedValue = maskedValue.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
                }
                e.target.value = maskedValue;

                if (value.length === 0) {
                    feedbackCpf.innerText = '';
                    cpfInput.style.borderColor = '#ccc';
                    if (submitCadastroBtn) submitCadastroBtn.disabled = false;
                    return;
                }

                if (value.length < 11) {
                    feedbackCpf.style.color = '#e67e22';
                    feedbackCpf.innerHTML = '<i class="bi bi-exclamation-circle"></i> Digitando CPF... (' + value.length + '/11 dígitos)';
                    cpfInput.style.borderColor = '#e67e22';
                    if (submitCadastroBtn) submitCadastroBtn.disabled = true;
                } else if (value.length === 11) {
                    if (validarAlgoritmoCPF(value)) {
                        feedbackCpf.style.color = '#10ac84';
                        feedbackCpf.innerHTML = '<i class="bi bi-check-circle-fill"></i> CPF Válido!';
                        cpfInput.style.borderColor = '#10ac84';
                        if (submitCadastroBtn) submitCadastroBtn.disabled = false;
                    } else {
                        feedbackCpf.style.color = '#dc3545';
                        feedbackCpf.innerHTML = '<i class="bi bi-x-circle-fill"></i> CPF Inválido!';
                        cpfInput.style.borderColor = '#dc3545';
                        if (submitCadastroBtn) submitCadastroBtn.disabled = true;
                    }
                }
            });

            if (cpfInput.value.trim() !== '') {
                cpfInput.dispatchEvent(new Event('input'));
            }
        }

        function validarAlgoritmoCPF(strCPF) {
            if (/^(\d)\1{10}$/.test(strCPF)) return false;
            let Soma = 0, Resto;
            for (let i = 1; i <= 9; i++) Soma += parseInt(strCPF.substring(i-1, i)) * (11 - i);
            Resto = (Soma * 10) % 11;
            if ((Resto == 10) || (Resto == 11)) Resto = 0;
            if (Resto != parseInt(strCPF.substring(9, 10))) return false;
            Soma = 0;
            for (let i = 1; i <= 10; i++) Soma += parseInt(strCPF.substring(i-1, i)) * (12 - i);
            Resto = (Soma * 10) % 11;
            if ((Resto == 10) || (Resto == 11)) Resto = 0;
            if (Resto != parseInt(strCPF.substring(10, 11))) return false;
            return true;
        }

        const loginCpf = document.getElementById('login-cpf');
        if(loginCpf) {
            loginCpf.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 11) value = value.slice(0, 11);
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
                e.target.value = value;
            });
        }

        const dateInput = document.getElementById('data_nasc_input');
        const dateHidden = document.getElementById('data_nasc_hidden');
        if (dateInput) {
            dateInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 8) value = value.slice(0, 8);
                if (value.length > 4) {
                    value = value.replace(/(\d{2})(\d{2})(\d+)/, '$1/$2/$3');
                } else if (value.length > 2) {
                    value = value.replace(/(\d{2})(\d+)/, '$1/$2');
                }
                e.target.value = value;

                if (value.length === 10) {
                    const parts = value.split('/');
                    dateHidden.value = parts[2] + '-' + parts[1] + '-' + parts[0];
                } else {
                    dateHidden.value = '';
                }
            });
        }

        document.querySelectorAll('.toggle-password').forEach(icon => {
            icon.addEventListener('click', function() {
                const input = this.previousElementSibling;
                if (input.type === 'password') {
                    input.type = 'text';
                    this.classList.remove('bi-eye');
                    this.classList.add('bi-eye-slash');
                } else {
                    input.type = 'password';
                    this.classList.remove('bi-eye-slash');
                    this.classList.add('bi-eye');
                }
            });
        });

        const regSenha = document.getElementById('reg-senha');
        const regMeterFill = document.getElementById('reg-meter-fill');
        const regMeterText = document.getElementById('reg-meter-text');

        if(regSenha) {
            regSenha.addEventListener('input', function() {
                const val = this.value;
                let strength = 0;

                if (val.length >= 8) strength++;
                if (/[A-Z]/.test(val)) strength++;
                if (/[0-9]/.test(val)) strength++;
                if (/[^A-Za-z0-9]/.test(val)) strength++;

                let color = 'transparent';
                let width = '0%';
                let msg = 'Mín. 8 caracteres, 1 maiúscula, 1 número e 1 caractere especial.';

                if (val.length > 0) {
                    if (strength <= 2) {
                        color = '#dc3545';
                        width = (strength === 1 ? '25%' : '50%');
                        msg = 'Proteção: Fraca';
                    } else if (strength === 3) {
                        color = '#ffc107';
                        width = '75%';
                        msg = 'Proteção: Média';
                    } else if (strength === 4) {
                        color = '#004aad';
                        width = '100%';
                        msg = 'Proteção: Forte';
                    }
                }

                regMeterFill.style.width = width;
                regMeterFill.style.backgroundColor = color;
                regMeterText.innerText = msg;
                regMeterText.style.color = (val.length > 0) ? color : '#777';
            });
        }
    </script>
</body>
</html>