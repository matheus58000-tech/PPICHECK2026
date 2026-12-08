<?php
require_once 'sessao.php';
require_once 'conexao.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_tipo'] !== 'padrao') {
    header("Location: index.php");
    exit();
}

$id_usuario = (int)$_SESSION['usuario_id'];
$aba_ativa = "tab-catalogo";

$sql_cat = "SELECT i.*, c.Nome as nome_categoria 
            FROM Item i 
            LEFT JOIN Categoria c ON i.id_cat = c.id_cat 
            WHERE (i.status_item = 'ativo' OR i.status_item IS NULL) 
            AND (c.status_cat = 'ativo' OR c.status_cat IS NULL)
            ORDER BY i.Nome ASC";
$resultado_itens = $conn->query($sql_cat);

$categorias_disponiveis = $conn->query("SELECT * FROM Categoria WHERE status_cat = 'ativo' OR status_cat IS NULL ORDER BY Nome ASC");
$categorias_array = [];
if ($categorias_disponiveis) {
    while ($cat = $categorias_disponiveis->fetch_assoc()) {
        $categorias_array[] = $cat;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['atualizar_conta'])) {
    $aba_ativa = "tab-conta";
    $novo_email = mb_strtolower(trim($_POST['email'] ?? ''), 'UTF-8');
    $senha_atual = $_POST['senha_atual'] ?? '';
    $nova_senha = $_POST['nova_senha'] ?? '';
    $confirma_senha = $_POST['confirma_senha'] ?? '';

    $stmt_check = $conn->prepare("SELECT Email, Senha FROM Usuarios WHERE id_user = ?");
    $stmt_check->bind_param("i", $id_usuario);
    $stmt_check->execute();
    $user_db = $stmt_check->get_result()->fetch_assoc();
    $stmt_check->close();

    try {
        if (!filter_var($novo_email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['msg_erro'] = "Digite um e-mail válido.";
        } elseif (!empty($nova_senha)) {
            if (strlen($nova_senha) < 8 || !preg_match('/[A-Z]/', $nova_senha) || !preg_match('/[0-9]/', $nova_senha) || !preg_match('/[^A-Za-z0-9]/', $nova_senha)) {
                $_SESSION['msg_erro'] = "A nova senha deve ter mín. 8 caracteres, 1 maiúscula, 1 número e 1 símbolo.";
            } elseif ($nova_senha !== $confirma_senha) {
                $_SESSION['msg_erro'] = "As novas senhas não coincidem.";
            } elseif (!password_verify($senha_atual, $user_db['Senha'])) {
                $_SESSION['msg_erro'] = "A senha atual está incorreta.";
            } else {
                $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
                $stmt_upd = $conn->prepare("UPDATE Usuarios SET Email = ?, Senha = ? WHERE id_user = ?");
                $stmt_upd->bind_param("ssi", $novo_email, $senha_hash, $id_usuario);
                $stmt_upd->execute();
                $stmt_upd->close();
                $_SESSION['msg_sucesso'] = "Dados e senha atualizados com sucesso!";
            }
        } else {
            if ($novo_email !== mb_strtolower($user_db['Email'], 'UTF-8')) {
                $stmt_upd = $conn->prepare("UPDATE Usuarios SET Email = ? WHERE id_user = ?");
                $stmt_upd->bind_param("si", $novo_email, $id_usuario);
                $stmt_upd->execute();
                $stmt_upd->close();
                $_SESSION['msg_sucesso'] = "E-mail atualizado com sucesso!";
            } else {
                $_SESSION['msg_warning'] = "Nenhuma alteração foi feita.";
            }
        }
    } catch (Throwable $e) {
        $_SESSION['msg_erro'] = "Erro: O E-mail digitado já está em uso.";
    }
    session_write_close();
    header("Location: FECHECKCOMUM.php?aba=tab-conta");
    exit();
}

if (isset($_GET['aba']) && in_array($_GET['aba'], ['tab-catalogo', 'tab-carrinho', 'tab-pedidos', 'tab-conta'], true)) {
    $aba_ativa = $_GET['aba'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Aluno - CHECK</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="pedidos_api_cliente.js?v=<?php echo time(); ?>"></script>
    
    <link rel="stylesheet" href="FECHECKCOMUMCSS.css?v=<?php echo time(); ?>"> 
</head>
<body>

    <header class="main-header">
        <div class="logo-container-header" onclick="switchTab(event, 'tab-catalogo', 'Catálogo de Itens', 'nav-catalogo')" title="Ir para o Catálogo">
            <img src="LOGOCHECKSEMDESCR.jpg" alt="Logo Check" class="logo-header"> 
        </div>
        
        <div class="search-container" id="global-search-bar">
            <input type="search" id="search-bar" placeholder="Buscar item...">
            <button type="button" class="filter-btn" id="filter-btn" onclick="toggleFilterMenu(event)" title="Filtrar por categoria">
                <i class="bi bi-funnel"></i>
                <span class="filter-btn-label">Categorias</span>
            </button>
            <button type="button" class="search-btn" onclick="aplicarFiltros()" title="Buscar">
                <i class="bi bi-search"></i> <span class="search-btn-label">Buscar</span>
            </button>

            <div id="filter-dropdown" class="filter-dropdown">
                <div class="filter-dropdown-header">
                    <span>Filtrar por Categoria</span>
                    <button type="button" class="filter-close-btn" onclick="toggleFilterMenu(event)" aria-label="Fechar">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                <div class="filter-options">
                    <button type="button" class="filter-option active" data-cat-id="" onclick="selecionarCategoria('', 'Todas')">
                        <i class="bi bi-grid"></i> Todas as Categorias
                    </button>
                    <?php foreach ($categorias_array as $cat): ?>
                        <button type="button" class="filter-option" data-cat-id="<?php echo (int)$cat['id_cat']; ?>" onclick="selecionarCategoria('<?php echo (int)$cat['id_cat']; ?>', '<?php echo htmlspecialchars($cat['Nome'], ENT_QUOTES); ?>')">
                            <i class="bi bi-tag"></i> <?php echo htmlspecialchars($cat['Nome']); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <nav class="main-nav" aria-label="Navegação principal">
            <a href="#catalogo" onclick="switchTab(event, 'tab-catalogo', 'Catálogo de Itens', 'nav-catalogo')" class="nav-btn active" id="nav-catalogo" title="Catálogo">
                <i class="bi bi-grid-3x3-gap-fill"></i>
                <span class="nav-text">Catálogo</span>
            </a>
            <a href="#carrinho" onclick="switchTab(event, 'tab-carrinho', 'Meu Carrinho', 'nav-carrinho')" class="nav-btn nav-btn-cart" id="nav-carrinho" title="Carrinho">
                <span class="nav-icon-wrap">
                    <i class="bi bi-cart-check"></i>
                    <span class="cart-badge" id="nav-cart-badge" style="display: none;">0</span>
                </span>
                <span class="nav-text">Carrinho</span>
            </a>
            <a href="#pedidos" onclick="switchTab(event, 'tab-pedidos', 'Meus Pedidos', 'nav-pedidos')" class="nav-btn" id="nav-pedidos" title="Meus Pedidos">
                <i class="bi bi-archive"></i>
                <span class="nav-text">Meus Pedidos</span>
            </a>
            <a href="#conta" onclick="switchTab(event, 'tab-conta', 'Minha Conta', 'nav-conta')" class="nav-btn" id="nav-conta" title="Minha Conta">
                <i class="bi bi-person"></i>
                <span class="nav-text">Conta</span>
            </a>
            
            <div class="nav-separator"></div>
            <a href="logout.php" class="logout-btn" title="Sair">
                <i class="bi bi-box-arrow-right"></i>
                <span class="nav-text">Sair</span>
            </a>
        </nav>
    </header>
    
    <main class="app-main-container">
        <div class="page-title-container">
            <h1 id="page-main-title">Catálogo de Itens</h1>
        </div>
        
        <div id="tab-catalogo" class="spa-tab" style="<?php echo $aba_ativa === 'tab-catalogo' ? 'display: block;' : 'display: none;'; ?>">
            <div class="item-grid">
                <?php if ($resultado_itens && $resultado_itens->num_rows > 0): ?>
                    <?php while($item = $resultado_itens->fetch_assoc()): ?>
                        <?php 
                            $quantidade = (int)$item['Qntd']; 
                            $indisponivel = ($quantidade <= 0);
                            $imagem_nome = trim($item['Imagem'] ?? '');
                            
                            if (empty($imagem_nome)) {
                                $imagem = 'LOGOCHECKSEMDESCR.jpg';
                            } elseif (file_exists($imagem_nome)) {
                                $imagem = htmlspecialchars($imagem_nome);
                            } elseif (file_exists('uploads/' . $imagem_nome)) {
                                $imagem = 'uploads/' . htmlspecialchars($imagem_nome);
                            } else {
                                $imagem = 'LOGOCHECKSEMDESCR.jpg';
                            }
                            
                            $nome_completo = htmlspecialchars($item['Nome']);
                            $categoria = htmlspecialchars($item['nome_categoria'] ?? 'Sem Categoria');
                            $descricao = htmlspecialchars($item['Descricao_Item']);
                        ?>
                        <div class="item-card" onclick="openProductModal(this)"
                             data-id="<?php echo (int)$item['id_item']; ?>"
                             data-name="<?php echo $nome_completo; ?>"
                             data-img="<?php echo $imagem; ?>"
                             data-qty="<?php echo $quantidade; ?>"
                             data-cat="<?php echo $categoria; ?>"
                             data-cat-id="<?php echo (int)($item['id_cat'] ?? 0); ?>"
                             data-desc="<?php echo $descricao; ?>"
                             data-stock="<?php echo $quantidade; ?>">
                            <div class="item-image-container">
                                <img src="<?php echo $imagem; ?>" alt="<?php echo $nome_completo; ?>">
                            </div>
                            <div class="item-info">
                                <strong class="item-name"><?php echo $nome_completo; ?></strong>
                                <span class="item-quantity">Disponível: <?php echo $quantidade; ?> un.</span>
                            </div>
                            <?php if ($indisponivel): ?>
                                <div class="add-to-cart-btn out-of-stock" onclick="event.stopPropagation(); openProductModal(this.closest('.item-card'));">
                                    <i class="bi bi-x-lg"></i> Indisponível
                                </div>
                            <?php else: ?>
                                <div class="add-to-cart-btn" onclick="event.stopPropagation(); addToCartFromCard(this.closest('.item-card'));">
                                    <i class="bi bi-plus"></i> Adicionar
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div id="msg-vazia" style="grid-column: 1/-1; text-align: center; padding: 50px 20px; color: #666; width: 100%;">
                        <i class="bi bi-search" style="font-size: 2.5rem; display: block; margin-bottom: 10px; color: #ccc;"></i>
                        Nenhum item corresponde aos critérios de filtragem.
                    </div>
                <?php endif; ?>
            </div>
            <div style="text-align: center; margin-top: 20px;">
                <button type="button" id="btn-ver-mais-catalogo" class="btn-ver-mais" onclick="verMaisCatalogo()" style="display:none;">
                    <i class="bi bi-plus-circle"></i> Ver mais
                </button>
            </div>
        </div>

        <?php
        if (file_exists(__DIR__ . '/CARRINHOCHECKCOMUM.php')) {
            include __DIR__ . '/CARRINHOCHECKCOMUM.php';
        } elseif (file_exists(__DIR__ . '/CARRINHOCHECKCOMUM.PHP')) {
            include __DIR__ . '/CARRINHOCHECKCOMUM.PHP';
        }
        ?>
        <?php include 'PEDIDOSCHECKCOMUM.php'; ?>
        <?php include 'CONTACHECKCOMUM.php'; ?>

    </main>

    <div id="productModal" class="modal-overlay" onclick="if(event.target === this) closeModal('productModal')">
        <div class="modal-content large">
            <div class="modal-header-nav" onclick="closeModal('productModal')">
                <i class="bi bi-arrow-left"></i> Voltar
            </div>
            
            <div class="modal-body-grid">
                <div class="modal-img-col">
                    <img id="modal-img" src="" alt="Detalhe">
                </div>
                
                <div class="modal-info-col">
                    <h2 id="modal-title">Nome</h2>
                    <p class="modal-meta"><strong>Categoria:</strong> <span id="modal-cat">Geral</span></p>
                    <p class="modal-meta"><strong>Disponibilidade:</strong> <span id="modal-stock" class="text-green">0 unidades em estoque</span></p>
                    
                    <hr class="modal-divider">
                    
                    <h3 class="modal-subtitle">Descrição do Item</h3>
                    <p id="modal-desc" class="modal-description">...</p>
                    
                    <div class="modal-actions-row">
                        <div class="qty-group">
                            <label for="modal-qty">Quantidade:</label>
                            <input type="number" id="modal-qty" value="1" min="1">
                        </div>
                        
                        <?php if (isset($status_exibicao) && $status_exibicao === 'bloqueado'): ?>
                            <button type="button" class="btn-submit disabled" onclick="showToast('Sua conta está bloqueada pelo Administrador.', 'error')">
                                <i class="bi bi-slash-circle"></i> Bloqueado
                            </button>
                        <?php else: ?>
                            <button type="button" id="modal-btn-adicionar" class="btn-submit" onclick="addToCartFromModal()">
                                <i class="bi bi-cart-plus"></i> Adicionar ao Carrinho
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="checkoutModal" class="modal-overlay" onclick="if(event.target === this) closeModal('checkoutModal')">
        <div class="modal-content">
            <h3><i class="bi bi-calendar-check"></i> Agendamento do Pedido</h3>
            
            <div class="modal-section" style="margin-top: 20px; text-align: left;">
                <label class="modal-label" style="display:block; font-weight:bold; margin-bottom:10px;">Tipo de Retirada:</label>
                <div style="display: flex; align-items: center; gap: 10px; background: #fff8f8; padding: 12px; border-radius: 8px; border: 1px solid #f5c6cb;">
                    <input type="checkbox" id="retirada-expressa" style="width: 20px; height: 20px; accent-color: #dc3545; cursor:pointer;">
                    <label for="retirada-expressa" style="cursor: pointer; font-weight: 600; color: #dc3545; margin:0;">
                        <i class="bi bi-lightning-charge-fill"></i> Retirada Expressa (Urgente)
                    </label>
                </div>
                <p style="font-size: 0.8rem; color: #666; margin-top: 5px;">* Marque apenas se precisar de separação imediata dos materiais.</p>
            </div>

            <div class="modal-section" style="margin-top: 20px;">
                <label class="modal-label" style="display:block; text-align:left; font-weight:bold; margin-bottom:10px;">Prazo de devolução desejado:</label>
                <div class="days-options" id="devolucaoOptions">
                    <button type="button" class="day-btn selected" onclick="selectOption('devolucao', this, '7')">7 Dias</button>
                    <button type="button" class="day-btn" onclick="selectOption('devolucao', this, '15')">15 Dias</button>
                    <button type="button" class="day-btn" onclick="selectOption('devolucao', this, '30')">30 Dias</button>
                    <button type="button" class="day-btn" onclick="selectOption('devolucao', this, 'dinamico')">Dinâmico</button>
                </div>
                
                <div id="container-dinamico-devolucao" style="display: none; margin-top: 15px; text-align: left;">
                    <label class="modal-label">Data Específica:</label>
                    <input type="date" id="data-dinamica-devolucao" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:8px; margin-bottom:10px; outline:none;">
                    <label class="modal-label">Justificativa (Obrigatória):</label>
                    <textarea id="justificativa-devolucao" rows="3" placeholder="Explique a necessidade deste prazo..." style="width:100%; padding:10px; border:1px solid #ccc; border-radius:8px; outline:none; resize:none;"></textarea>
                </div>
            </div>
            
            <div class="modal-actions-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('checkoutModal')">Cancelar</button>
                <button type="button" class="btn-submit" onclick="confirmOrder()">Confirmar Pedido</button>
            </div>
        </div>
    </div>

    <div id="modalRenovacao" class="modal-overlay" onclick="if(event.target === this) closeModal('modalRenovacao')">
        <div class="modal-content">
            <h3 style="color:#0f006d;"><i class="bi bi-calendar-event"></i> Renovação</h3>
            <p style="margin: 15px 0;">Escolha o novo prazo de devolução desejado:</p>
            
            <div class="days-options" id="renovacaoOptions" style="margin-bottom: 15px;">
                <button type="button" class="day-btn selected" data-prazo="7" onclick="selectOption('renovacao', this, '7')">7 Dias</button>
                <button type="button" class="day-btn" data-prazo="15" onclick="selectOption('renovacao', this, '15')">15 Dias</button>
                <button type="button" class="day-btn" data-prazo="30" onclick="selectOption('renovacao', this, '30')">30 Dias</button>
                <button type="button" class="day-btn" data-prazo="dinamico" onclick="selectOption('renovacao', this, 'dinamico')">Dinâmico</button>
            </div>
            
            <div id="container-dinamico-renovacao" style="display: none; margin-top: 15px; text-align: left;">
                <label class="modal-label">Nova Data de Devolução:</label>
                <input type="date" id="data-dinamica-renovacao" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:8px; margin-bottom:10px; outline:none;">
                <label class="modal-label">Justificativa (Obrigatória):</label>
                <textarea id="justificativa-renovacao" rows="3" placeholder="Por que o prazo precisa ser estendido até esta data?" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:8px; outline:none; resize:none;"></textarea>
            </div>

            <div class="modal-actions-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('modalRenovacao')">Cancelar</button>
                <button type="button" class="btn-submit" onclick="confirmRenewal()">Solicitar</button>
            </div>
        </div>
    </div>

    <div id="modalConfirmCart" class="modal-overlay" style="display: none;" onclick="if(event.target === this) fecharModalCart()">
        <div class="modal-content">
            <h3 class="modal-heading-red" style="margin-top:0; color: #0f006d;">
                <i class="bi bi-exclamation-triangle"></i> Atenção
            </h3>
            <p id="modal-cart-confirm-msg" style="margin-bottom:15px; color:#555; text-align:center; font-size: 1.05rem;">
                Tem certeza que deseja remover este item do carrinho?
            </p>
            <div class="modal-actions-footer">
                <button type="button" class="btn-cancel" onclick="fecharModalCart()">Cancelar</button>
                <button type="button" class="btn-modal-confirm-delete" id="btn-cart-confirmar" style="background-color: #0f006d; color: white;">Remover</button>
            </div>
        </div>
    </div>

    <div id="toast-container"></div>

    <script>
        const USUARIO_BLOQUEADO = <?php echo (isset($status_exibicao) && $status_exibicao === 'bloqueado') ? 'true' : 'false'; ?>;
        const CART_KEY = 'cartComum_<?php echo (int)$_SESSION['usuario_id']; ?>';
        let cart = [];
        try {
            const parsed = JSON.parse(localStorage.getItem(CART_KEY));
            if (Array.isArray(parsed)) cart = parsed;
        } catch (e) {
            cart = [];
        }

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function saveCart() {
            localStorage.setItem(CART_KEY, JSON.stringify(cart));
        }

        function atualizarBadgeCarrinho() {
            const badge = document.getElementById('nav-cart-badge');
            if (!badge) return;
            const totalUnidades = cart.reduce((acc, item) => acc + (parseInt(item.qty) || 0), 0);
            if (totalUnidades > 0) {
                badge.textContent = totalUnidades > 99 ? '99+' : totalUnidades;
                badge.style.display = 'inline-flex';
            } else {
                badge.style.display = 'none';
            }
        }

        function addToCart(item) {
            if (USUARIO_BLOQUEADO) {
                showToast('Sua conta está bloqueada pelo Administrador.', 'error');
                return;
            }
            const existingItem = cart.find(i => i.id === item.id);
            if (existingItem) {
                existingItem.qty += item.qty;
            } else {
                cart.push(item);
            }
            saveCart();
            renderCart();
            showToast('Item adicionado ao carrinho!', 'success');
        }

        function abrirModalCartConfirm(mensagem, callback, rotulo = 'Remover') {
            const modal = document.getElementById('modalConfirmCart');
            document.getElementById('modal-cart-confirm-msg').innerText = mensagem;
            const btnConfirmar = document.getElementById('btn-cart-confirmar');
            btnConfirmar.innerText = rotulo;
            modal.style.display = 'flex';
            btnConfirmar.onclick = function() {
                fecharModalCart();
                if (callback) callback();
            };
        }

        function fecharModalCart() {
            const modal = document.getElementById('modalConfirmCart');
            if (modal) modal.style.display = 'none';
        }

        function removeFromCart(itemId) {
            abrirModalCartConfirm('Tem certeza que deseja excluir este item do carrinho?', function() {
                cart = cart.filter(i => i.id !== itemId);
                saveCart();
                renderCart();
                showToast('Item removido do carrinho', 'warning');
            });
        }

        function updateCartQty(itemId, change) {
            const item = cart.find(i => i.id === itemId);
            if (item) {
                const newQty = item.qty + change;
                if (change > 0 && newQty > item.stock) {
                    showToast(`Estoque insuficiente! Disponível: ${item.stock} unidades.`, 'error');
                    return;
                }
                if (change < 0 && item.qty === 1) {
                    abrirModalCartConfirm('Deseja remover este item do carrinho?', function() {
                        cart = cart.filter(i => i.id !== itemId);
                        saveCart();
                        renderCart();
                        showToast('Item removido do carrinho', 'warning');
                    });
                } else {
                    item.qty = newQty;
                    if (item.qty < 1) item.qty = 1;
                    saveCart();
                    renderCart();
                }
            }
        }

        function renderCart() {
            atualizarBadgeCarrinho();
            const cartList = document.querySelector('#tab-carrinho .cart-list');
            if (!cartList) return;

            if (cart.length === 0) {
                cartList.innerHTML = `
                    <div class="cart-empty">
                        <i class="bi bi-cart-x"></i>
                        <p>Seu carrinho está vazio</p>
                        <span>Adicione itens pelo catálogo para fazer um pedido.</span>
                    </div>`;
                return;
            }

            cartList.innerHTML = cart.map(item => {
                const safeId = escapeHtml(item.id);
                const safeName = escapeHtml(item.name);
                const safeImg = escapeHtml(item.img || 'LOGOCHECKSEMDESCR.jpg');
                const safeCode = escapeHtml(item.code || '000');
                const safeQty = parseInt(item.qty) || 1;
                return `
                <div class="cart-item" data-id="${safeId}" onclick="openCartProductModal(this.dataset.id)">
                    <img src="${safeImg}" alt="${safeName}" class="cart-item-img">
                    <div class="cart-item-info">
                        <strong class="cart-item-name">${safeName}</strong>
                        <span class="cart-item-code">Cód: #${safeCode}</span>
                        ${typeof item.stock === 'number' ? `<span class="cart-item-stock"><i class="bi bi-box-seam"></i> ${item.stock} un. em estoque</span>` : ''}
                    </div>
                    <div class="cart-item-actions">
                        <div class="quantity-controls">
                            <button type="button" class="qty-btn minus" onclick="event.stopPropagation(); updateCartQty(this.closest('.cart-item').dataset.id, -1)"><i class="bi bi-dash"></i></button>
                            <input type="text" value="${safeQty}" class="qty-input" readonly>
                            <button type="button" class="qty-btn plus" onclick="event.stopPropagation(); updateCartQty(this.closest('.cart-item').dataset.id, 1)"><i class="bi bi-plus"></i></button>
                        </div>
                        <button type="button" class="remove-btn" title="Remover item" onclick="event.stopPropagation(); removeFromCart(this.closest('.cart-item').dataset.id)"><i class="bi bi-trash"></i></button>
                    </div>
                </div>`;
            }).join('');
        }

        function showToast(msg, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `custom-toast ${type}`;
            
            let icon = 'bi-check-circle';
            if (type === 'error') icon = 'bi-exclamation-octagon';
            if (type === 'warning') icon = 'bi-exclamation-triangle';

            toast.innerHTML = `<i class="bi ${icon}" style="font-size:1.2rem;"></i> <span>${escapeHtml(msg)}</span>`;
            container.appendChild(toast);

            setTimeout(() => toast.classList.add('show'), 10);
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 3500); 
        }

        let categoriaAtiva = '';

        function toggleFilterMenu(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('filter-dropdown');
            dropdown.classList.toggle('open');
        }

        function selecionarCategoria(catId, catNome) {
            categoriaAtiva = catId;
            document.querySelectorAll('.filter-option').forEach(opt => {
                opt.classList.toggle('active', opt.getAttribute('data-cat-id') === catId);
            });
            const filterBtn = document.getElementById('filter-btn');
            if (filterBtn) {
                filterBtn.classList.toggle('has-filter', catId !== '');
                const label = filterBtn.querySelector('.filter-btn-label');
                if (label) label.textContent = catId === '' ? 'Categorias' : catNome;
            }
            aplicarFiltros();
            document.getElementById('filter-dropdown').classList.remove('open');
        }

        let limiteCatalogo = 30;
        function aplicarLimiteCatalogo() {
            const scope = document.getElementById('tab-catalogo');
            if (!scope) return;
            const cards = [...scope.querySelectorAll('.item-card')];
            const btn = document.getElementById('btn-ver-mais-catalogo');
            let count = 0;
            cards.forEach(card => {
                card.classList.remove('card-extra-hidden');
                count++;
                if (count > limiteCatalogo) card.classList.add('card-extra-hidden');
            });
            const restantes = Math.max(cards.length - limiteCatalogo, 0);
            if (btn) {
                btn.style.display = restantes > 0 ? 'inline-flex' : 'none';
                btn.innerHTML = '<i class="bi bi-plus-circle"></i> Ver mais (' + restantes + ')';
            }
        }
        function verMaisCatalogo() {
            limiteCatalogo += 30;
            aplicarLimiteCatalogo();
        }
        document.addEventListener('DOMContentLoaded', aplicarLimiteCatalogo);

        function aplicarFiltros() {
            const inputBusca = document.getElementById('search-bar');
            const termo = inputBusca ? inputBusca.value.toLowerCase().trim() : '';
            const cards = document.querySelectorAll('.item-card');
            const filtrando = termo !== '' || categoriaAtiva !== '';
            const btnVerMais = document.getElementById('btn-ver-mais-catalogo');
            let encontrou = false;

            if (!filtrando) {
                aplicarLimiteCatalogo();
            } else if (btnVerMais) {
                btnVerMais.style.display = 'none';
            }

            cards.forEach(card => {
                if (filtrando) card.classList.remove('card-extra-hidden');
                const nome = (card.getAttribute('data-name') || '').toLowerCase();
                const catId = String(card.getAttribute('data-cat-id') || '');
                const matchTexto = !termo || nome.includes(termo);
                const matchCat = !categoriaAtiva || catId === String(categoriaAtiva);

                if (matchTexto && matchCat) {
                    card.style.display = 'flex';
                    encontrou = true;
                } else {
                    card.style.display = 'none';
                }
            });

            const grid = document.querySelector('.item-grid');
            let msg = document.getElementById('msg-vazia');
            if (!encontrou) {
                if (!msg && grid) {
                    msg = document.createElement('p');
                    msg.id = 'msg-vazia';
                    msg.style.cssText = 'grid-column: 1/-1; text-align: center; padding: 40px; color: #666;';
                    msg.innerHTML = '<i class="bi bi-search" style="font-size: 2rem; display:block;"></i> Nenhum item encontrado.';
                    grid.appendChild(msg);
                }
            } else if (msg) {
                msg.remove();
            }
        }

        function switchTab(ev, tabId, titleText, navId) {
            if (ev && typeof ev.preventDefault === 'function') ev.preventDefault();

            document.querySelectorAll('.spa-tab').forEach(t => t.style.display = 'none');
            const alvo = document.getElementById(tabId);
            if (alvo) alvo.style.display = 'block';
            document.getElementById('page-main-title').innerText = titleText;

            const searchBar = document.getElementById('global-search-bar');
            if (searchBar) searchBar.style.display = (tabId === 'tab-catalogo') ? 'flex' : 'none';

            document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active'));
            if (navId && document.getElementById(navId)) document.getElementById(navId).classList.add('active');

            const headerEl = document.querySelector('.main-header');
            if (headerEl) headerEl.classList.remove('header-hidden');

            try { sessionStorage.setItem('comumTabAtiva', tabId); } catch (e) {}
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        let limitePedidos = 5;
        function aplicarLimitePedidos() {
            const cards = [...document.querySelectorAll('#lista-de-pedidos-aluno .pedido-card')];
            const btn = document.getElementById('btn-ver-mais-pedidos');
            let count = 0;
            cards.forEach(card => {
                card.classList.remove('pedido-extra-hidden');
                count++;
                if (count > limitePedidos) card.classList.add('pedido-extra-hidden');
            });
            const restantes = Math.max(cards.length - limitePedidos, 0);
            if (btn) {
                btn.style.display = restantes > 0 ? 'inline-flex' : 'none';
                btn.innerHTML = '<i class="bi bi-plus-circle"></i> Ver mais (' + restantes + ')';
            }
        }
        function verMaisPedidos() {
            limitePedidos += 5;
            aplicarLimitePedidos();
        }
        document.addEventListener('DOMContentLoaded', aplicarLimitePedidos);

        function filterPedidos(status) {
            const cards = document.querySelectorAll('#lista-de-pedidos-aluno .pedido-card');
            const btn = document.getElementById('btn-ver-mais-pedidos');
            if (status === 'todos') {
                aplicarLimitePedidos();
            } else if (btn) {
                btn.style.display = 'none';
            }
            cards.forEach(card => {
                if (status !== 'todos') card.classList.remove('pedido-extra-hidden');
                if (status === 'todos' || card.getAttribute('data-status') === status) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        function closeModal(modalId) { document.getElementById(modalId).style.display = 'none'; }
        
        window.onclick = function(e) {
            if (e.target.classList.contains('modal-overlay')) {
                e.target.style.display = 'none';
            }
            
            const dropdown = document.getElementById('filter-dropdown');
            const filterBtn = document.getElementById('filter-btn');
            if (dropdown && filterBtn && dropdown.classList.contains('open') && !dropdown.contains(e.target) && !filterBtn.contains(e.target)) {
                dropdown.classList.remove('open');
            }
        }

        function openProductModal(el) {
            document.getElementById('modal-img').src = el.getAttribute('data-img');
            document.getElementById('modal-title').innerText = el.getAttribute('data-name');
            document.getElementById('modal-cat').innerText = el.getAttribute('data-cat');
            document.getElementById('modal-desc').innerText = el.getAttribute('data-desc');
            
            const qty = parseInt(el.getAttribute('data-qty'));
            const stockEl = document.getElementById('modal-stock');
            const qtyInput = document.getElementById('modal-qty');
            const btnEl = document.getElementById('modal-btn-adicionar');

            if (qty > 0) {
                stockEl.innerText = qty + ' unidades em estoque';
                stockEl.className = 'text-green';
                qtyInput.value = 1;
                qtyInput.max = qty;
                qtyInput.disabled = false;
                
                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.className = 'btn-submit';
                    btnEl.innerHTML = '<i class="bi bi-cart-plus"></i> Adicionar ao Carrinho';
                    btnEl.onclick = addToCartFromModal;
                }
            } else {
                stockEl.innerText = 'Indisponível no momento';
                stockEl.className = 'text-red';
                qtyInput.value = 0;
                qtyInput.disabled = true;
                
                if (btnEl) {
                    btnEl.disabled = true;
                    btnEl.className = 'btn-submit disabled';
                    btnEl.innerHTML = 'Indisponível';
                }
            }
            
            document.getElementById('productModal').style.display = 'flex';
        }

        function addToCartFromModal() {
            const img = document.getElementById('modal-img').src;
            const name = document.getElementById('modal-title').innerText;
            const qty = parseInt(document.getElementById('modal-qty').value) || 1;
            const card = [...document.querySelectorAll('.item-card')].find(c => c.getAttribute('data-name') === name);
            const code = card ? card.getAttribute('data-cat-id') : '000';
            const stock = card ? parseInt(card.getAttribute('data-stock')) : 0;

            if (qty < 1) {
                showToast('Informe uma quantidade válida.', 'error');
                return;
            }
            const existingItem = cart.find(i => i.id === name);
            const currentQty = existingItem ? existingItem.qty : 0;
            if (currentQty + qty > stock) {
                showToast(`Estoque insuficiente! Disponível: ${stock} unidades.`, 'error');
                return;
            }
            addToCart({
                id: name, itemId: card ? card.getAttribute('data-id') : null,
                img: img, name: name, code: code, qty: qty, stock: stock,
                desc: card ? card.getAttribute('data-desc') : ''
            });
            closeModal('productModal');
        }

        function addToCartFromCard(card) {
            const name = card.getAttribute('data-name');
            const stock = parseInt(card.getAttribute('data-stock'));
            const existingItem = cart.find(i => i.id === name);
            const currentQty = existingItem ? existingItem.qty : 0;
            if (currentQty + 1 > stock) {
                showToast(`Estoque insuficiente! Disponível: ${stock} unidades.`, 'error');
                return;
            }
            addToCart({
                id: name, itemId: card.getAttribute('data-id'),
                img: card.getAttribute('data-img'), name: name,
                code: card.getAttribute('data-cat-id'), qty: 1, stock: stock,
                desc: card.getAttribute('data-desc')
            });
        }

        function openCartProductModal(itemId) {
            const item = cart.find(i => i.id === itemId);
            if (!item) return;

            document.getElementById('modal-img').src = item.img;
            document.getElementById('modal-title').innerText = item.name;
            document.getElementById('modal-cat').innerText = item.code;
            document.getElementById('modal-desc').innerText = item.desc || '';

            const qtyInput = document.getElementById('modal-qty');
            const stockEl = document.getElementById('modal-stock');
            const btnEl = document.getElementById('modal-btn-adicionar');

            qtyInput.value = item.qty;
            qtyInput.max = item.stock;

            if (item.stock > 0) {
                stockEl.innerText = `${item.stock} unidades em estoque`;
                stockEl.className = 'text-green';
                qtyInput.disabled = false;

                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.className = 'btn-submit';
                    btnEl.innerHTML = '<i class="bi bi-cart-plus"></i> Atualizar Carrinho';
                    btnEl.onclick = function() {
                        const newQty = parseInt(qtyInput.value) || 1;
                        if (newQty < 1 || newQty > item.stock) {
                            showToast(`Quantidade inválida! Disponível: ${item.stock} unidades.`, 'error');
                            return;
                        }
                        item.qty = newQty;
                        saveCart();
                        renderCart();
                        showToast('Quantidade atualizada!', 'success');
                        closeModal('productModal');
                    };
                }
            } else {
                stockEl.innerText = 'Indisponível no momento';
                stockEl.className = 'text-red';
                qtyInput.value = 0;
                qtyInput.disabled = true;

                if (btnEl) {
                    btnEl.disabled = true;
                    btnEl.className = 'btn-submit disabled';
                    btnEl.innerHTML = 'Indisponível';
                }
            }

            document.getElementById('productModal').style.display = 'flex';
        }

        let prazosSelecionados = { devolucao: '7', renovacao: '7' }; 

        function selectOption(group, btn, val) {
            const container = document.getElementById(group + 'Options');
            container.querySelectorAll('.day-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            
            prazosSelecionados[group] = val;

            const dinamicoContainer = document.getElementById('container-dinamico-' + group);
            if (dinamicoContainer) {
                dinamicoContainer.style.display = (val === 'dinamico') ? 'block' : 'none';
            }
        }
        
        function openCheckoutModal() {
            if (USUARIO_BLOQUEADO) {
                showToast('Sua conta está bloqueada pelo Administrador.', 'error');
                return;
            }
            if (cart.length === 0) { showToast('Seu carrinho está vazio.', 'warning'); return; }
            document.getElementById('checkoutModal').style.display = 'flex';
        }
        
        async function confirmOrder() {
            const prazo = prazosSelecionados['devolucao'];
            const payload = {
                acao: 'criar',
                expressa: document.getElementById('retirada-expressa').checked,
                prazo: prazo,
                data_dinamica: document.getElementById('data-dinamica-devolucao').value,
                justificativa: document.getElementById('justificativa-devolucao').value.trim(),
                itens: []
            };
            if (prazo === 'dinamico' && (!payload.data_dinamica || !payload.justificativa)) {
                showToast('Data e Justificativa são obrigatórias para prazos dinâmicos!', 'error');
                return;
            }
            for (const item of cart) {
                const id = resolverIdItem(item);
                if (!id) { showToast('Item "' + item.name + '" não encontrado. Remova-o e adicione novamente.', 'error'); return; }
                payload.itens.push({ id_item: parseInt(id), qty: item.qty });
            }
            const r = await apiPedidos(payload);
            if (!r.ok) { showToast(r.msg, 'error'); return; }

            cart = [];
            saveCart();
            closeModal('checkoutModal');
            recarregarComMsg(r.codigo ? `Pedido #${r.codigo} enviado para análise!` : 'Pedido enviado!', 'success', 'FECHECKCOMUM.php?aba=tab-pedidos');
        }

        let pedidoRenovacaoId = null;
        function openRenewalModal(id, btn) {
            pedidoRenovacaoId = id;
            let rest = {};
            try { rest = JSON.parse(btn && btn.dataset ? btn.dataset.restantes : '{}') || {}; } catch (e) {}
            const botoes = document.querySelectorAll('#renovacaoOptions .day-btn');
            botoes.forEach(b => {
                const t = b.dataset.prazo;
                const esgotado = t && rest[t] === 0;
                b.classList.toggle('opcao-esgotada', !!esgotado);
                b.style.opacity = esgotado ? '0.4' : '';
                b.style.pointerEvents = esgotado ? 'none' : '';
                b.style.cursor = esgotado ? 'not-allowed' : '';
                b.title = esgotado ? 'Limite de renovações atingido para este prazo' : '';
            });
            const selecionado = document.querySelector('#renovacaoOptions .day-btn.selected');
            if (selecionado && selecionado.classList.contains('opcao-esgotada')) {
                const primeiro = [...botoes].find(b => !b.classList.contains('opcao-esgotada'));
                if (primeiro) primeiro.click();
            }
            document.getElementById('modalRenovacao').style.display = 'flex';
        }
        
        async function confirmRenewal() {
            const prazo = prazosSelecionados['renovacao'];
            const data = document.getElementById('data-dinamica-renovacao').value;
            const just = document.getElementById('justificativa-renovacao').value.trim();
            if (prazo === 'dinamico' && (!data || !just)) {
                showToast('Data e Justificativa são obrigatórias para prazos dinâmicos!', 'error');
                return;
            }
            const r = await apiPedidos({ acao: 'renovar', id_pedido: pedidoRenovacaoId, prazo: prazo, data_dinamica: data, justificativa: just });
            if (!r.ok) { showToast(r.msg, 'error'); return; }
            closeModal('modalRenovacao');
            recarregarComMsg(r.msg, 'success', 'FECHECKCOMUM.php?aba=tab-pedidos');
        }

        function cancelarPedido(id) {
            abrirModalCartConfirm('Deseja cancelar este pedido? Os itens voltarão ao estoque.', async function() {
                const r = await apiPedidos({ acao: 'cancelar', id_pedido: id });
                if (!r.ok) { showToast(r.msg, 'error'); return; }
                recarregarComMsg(r.msg, 'warning', 'FECHECKCOMUM.php?aba=tab-pedidos');
            }, 'Cancelar Pedido');
        }

        // Oculta a navbar ao rolar para baixo e exibe novamente ao rolar para cima
        (function() {
            const header = document.querySelector('.main-header');
            if (!header) return;

            let lastScrollY = window.scrollY;
            let ticking = false;

            window.addEventListener('scroll', function() {
                if (ticking) return;
                ticking = true;

                window.requestAnimationFrame(function() {
                    const currentScrollY = window.scrollY;
                    const dropdown = document.getElementById('filter-dropdown');
                    const dropdownAberto = dropdown && dropdown.classList.contains('open');

                    if (dropdownAberto || currentScrollY <= 60) {
                        header.classList.remove('header-hidden');
                    } else if (currentScrollY > lastScrollY + 8) {
                        header.classList.add('header-hidden');
                    } else if (currentScrollY < lastScrollY - 8) {
                        header.classList.remove('header-hidden');
                    }

                    lastScrollY = Math.max(0, currentScrollY);
                    ticking = false;
                });
            }, { passive: true });
        })();

        document.addEventListener('DOMContentLoaded', function() {
            renderCart();
            const inputBusca = document.getElementById('search-bar');
            if (inputBusca) {
                inputBusca.addEventListener('input', aplicarFiltros);
                inputBusca.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        aplicarFiltros();
                    }
                });
            }
        });

        window.addEventListener('DOMContentLoaded', function() {
            const abasConfig = {
                'tab-catalogo': ['Catálogo de Itens', 'nav-catalogo'],
                'tab-carrinho': ['Meu Carrinho', 'nav-carrinho'],
                'tab-pedidos':  ['Meus Pedidos', 'nav-pedidos'],
                'tab-conta':    ['Minha Conta', 'nav-conta']
            };

            <?php if (isset($_GET['aba']) && in_array($_GET['aba'], ['tab-catalogo', 'tab-carrinho', 'tab-pedidos', 'tab-conta'], true)): ?>
                const abaPhp = '<?php echo $_GET['aba']; ?>';
                switchTab(null, abaPhp, abasConfig[abaPhp][0], abasConfig[abaPhp][1]);
            <?php else: ?>
                let abaSalva = null;
                try { abaSalva = sessionStorage.getItem('comumTabAtiva'); } catch (e) {}
                if (abaSalva && abasConfig[abaSalva]) {
                    switchTab(null, abaSalva, abasConfig[abaSalva][0], abasConfig[abaSalva][1]);
                }
            <?php endif; ?>
        });
    </script>
</body>
</html>