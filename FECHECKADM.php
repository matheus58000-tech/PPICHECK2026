<?php
require_once 'sessao.php';
require_once 'conexao.php'; 

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

$id_usuario = (int)$_SESSION['usuario_id'];

$stmt_auth = $conn->prepare("SELECT Nome, Tipo_user, status FROM Usuarios WHERE id_user = ? LIMIT 1");
$stmt_auth->bind_param("i", $id_usuario);
$stmt_auth->execute();
$auth_user = $stmt_auth->get_result()->fetch_assoc();
$stmt_auth->close();

$tipo_db   = strtolower(trim((string)($auth_user['Tipo_user'] ?? '')));
$status_db = strtolower(trim((string)($auth_user['status'] ?? 'ativo')));

if (
    !$auth_user ||
    $status_db === 'bloqueado' ||
    !in_array($tipo_db, ['admin', 'resp'], true)
) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

$_SESSION['usuario_nome'] = $auth_user['Nome'];
$_SESSION['usuario_tipo'] = $tipo_db;

$aba_ativa = "view-catalogo"; 
$sub_aba_ativa = "";

$categorias_disponiveis = $conn->query("SELECT * FROM Categoria WHERE status_cat = 'ativo' OR status_cat IS NULL ORDER BY Nome ASC");
$categorias_array = [];
if ($categorias_disponiveis) {
    while ($cat = $categorias_disponiveis->fetch_assoc()) {
        $categorias_array[] = $cat;
    }
}

global $aba_ativa, $sub_aba_ativa, $conn, $id_usuario;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do administrador - CHECK</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <link rel="stylesheet" href="FECHECKADMCSS.css?v=<?php echo time(); ?>"> 
    <script src="pedidos_api_cliente.js?v=<?php echo time(); ?>"></script>

    <style>
        .main-nav .nav-dropdown .dropdown-content {
            display: flex !important; 
            flex-direction: column;
            visibility: hidden;
            opacity: 0;
            pointer-events: none; 
            transition: visibility 0s 0.5s, opacity 0.2s linear 0.3s;
        }

        .main-nav .nav-dropdown:hover .dropdown-content {
            visibility: visible;
            opacity: 1;
            pointer-events: auto; 
            transition: visibility 0s 0s, opacity 0.2s linear 0s;
        }
    </style>
</head>
<body>

    <header class="main-header">
        <div class="logo-container-header">
            <img src="LOGOCHECKSEMDESCR.jpg" alt="Logo Check" class="logo-header"> 
        </div>
        
        <div class="search-container" id="global-search" style="display: none;">
            <input type="search" id="input-busca" placeholder="Buscar item...">
            <button type="button" class="filter-btn" id="filter-btn" onclick="toggleFilterMenu(event)" title="Filtrar por categoria">
                <i class="bi bi-funnel"></i>
                <span class="filter-btn-label">Categorias</span>
            </button>
            <button type="button" class="search-btn" onclick="aplicarFiltros()"><i class="bi bi-search"></i> Buscar</button>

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
        
        <nav class="main-nav">
            <div class="nav-dropdown">
                <a href="#" class="nav-btn" id="nav-lab-btn" onclick="handleLabMenuClick(event)">
                    <i class="bi bi-motherboard"></i>
                    <span class="nav-text">Laboratório</span>
                </a>
                <div class="dropdown-content">
                    <a href="#" onclick="event.preventDefault(); fecharDropdownLab(); navigateToLab('tab-inicio', 'LEPEP de Hardware')"><i class="bi bi-house-door"></i> Início Lab</a>
                    <a href="#" onclick="event.preventDefault(); fecharDropdownLab(); navigateToLab('tab-pedidos-lab', 'Gerenciamento de Pedidos')"><i class="bi bi-archive"></i> Pedidos</a>
                    <a href="#" onclick="event.preventDefault(); fecharDropdownLab(); navigateToLab('tab-usuarios', 'Gerenciamento de Usuários')"><i class="bi bi-people"></i> Usuários</a>
                    <a href="#" onclick="event.preventDefault(); fecharDropdownLab(); navigateToLab('tab-estoque', 'Gerenciamento de Estoque')"><i class="bi bi-box-seam"></i> Estoque</a>
                    <a href="#" onclick="event.preventDefault(); fecharDropdownLab(); navigateToLab('tab-categorias', 'Gerenciamento de Categorias')"><i class="bi bi-tags"></i> Categorias</a>
                </div>
            </div>
            
            <a href="#" class="nav-btn active" id="nav-catalogo-btn" onclick="event.preventDefault(); switchAppView('view-catalogo', this)">
                <i class="bi bi-grid-3x3-gap-fill"></i>
                <span class="nav-text">Catálogo</span>
            </a>
            
            <a href="#" class="nav-btn" id="nav-carrinho-btn" onclick="event.preventDefault(); switchAppView('view-carrinho', this)">
                <i class="bi bi-cart-check"></i>
                <span class="nav-text">Carrinho</span>
            </a>
            
            <a href="#" class="nav-btn" id="nav-pedidos-btn" onclick="event.preventDefault(); switchAppView('view-pedidos', this)">
                <i class="bi bi-archive"></i>
                <span class="nav-text">Meus Pedidos</span>
            </a>
            
            <a href="#" class="nav-btn" id="nav-conta-btn" onclick="event.preventDefault(); switchAppView('view-conta', this)">
                <i class="bi bi-person"></i>
                <span class="nav-text">Conta</span>
            </a>
            
            <div class="nav-separator"></div>
            
            <a href="logout.php" class="logout-btn">
                <i class="bi bi-box-arrow-right"></i>
                <span class="nav-text">Sair</span>
            </a>
        </nav>
    </header>

    <main id="view-catalogo" class="main-view catalog-main-container">
        <div class="page-header-row">
            <h2>Catálogo de Itens</h2>
        </div>
        <div class="item-grid">
            <?php
            $sql = "SELECT i.*, c.Nome as nome_categoria 
                    FROM Item i 
                    LEFT JOIN Categoria c ON i.id_cat = c.id_cat 
                    WHERE (i.status_item = 'ativo' OR i.status_item IS NULL) 
                    AND (c.status_cat = 'ativo' OR c.status_cat IS NULL)
                    ORDER BY i.Nome ASC";

            $result = $conn->query($sql);

            if ($result && $result->num_rows > 0):
                while($item = $result->fetch_assoc()): 
                    $img_db = $item['Imagem'];
                    $img_final = 'item_sem_foto.png'; 

                    if (!empty($img_db)) {
                        if (strpos($img_db, 'uploads/') === false && $img_db !== 'LOGOCHECKSEMDESCR.jpg') {
                            $img_final = "uploads/" . $img_db;
                        } else {
                            $img_final = $img_db;
                        }
                    }

                    $nome_limpo = htmlspecialchars($item['Nome']);
                    $cat_limpa = htmlspecialchars($item['nome_categoria'] ?? 'Sem Categoria');
                    $desc_limpa = htmlspecialchars($item['Descricao_Item'] ?? '');
            ?>

                <div class="item-card" style="position: relative;"
                     onclick="openProductModal(this)"
                     data-id="<?php echo (int)$item['id_item']; ?>"
                     data-name="<?php echo $nome_limpo; ?>"
                     data-img="<?php echo $img_final; ?>"
                     data-qty="<?php echo $item['Qntd']; ?>"
                     data-cat="<?php echo $cat_limpa; ?>"
                     data-cat-id="<?php echo (int)($item['id_cat'] ?? 0); ?>"
                     data-desc="<?php echo $desc_limpa; ?>"
                     data-stock="<?php echo $item['Qntd']; ?>">

                    <div class="item-image-container">
                        <img src="<?php echo $img_final; ?>" alt="<?php echo $nome_limpo; ?>">
                    </div>
                    
                    <div class="item-info">
                        <strong class="item-name"><?php echo $nome_limpo; ?></strong>
                        <span class="item-quantity">Quantidade disponível: <?php echo $item['Qntd']; ?></span>
                    </div>
                    
                    <?php $indisponivel = ((int)$item['Qntd'] <= 0); ?>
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

            <?php 
                endwhile; 
            else: 
            ?>
                <div id="msg-vazia" style="grid-column: 1/-1; text-align: center; padding: 50px 20px; color: #666; width: 100%;">
                    <i class="bi bi-search" style="font-size: 2.5rem; display: block; margin-bottom: 10px; color: #ccc;"></i>
                    Nenhum item disponível no catálogo.
                </div>
            <?php endif; ?>
        </div>
        <div style="text-align: center; margin-top: 20px;">
            <button type="button" id="btn-ver-mais-catalogo" class="btn-ver-mais" onclick="verMaisCatalogo()" style="display:none;">
                <i class="bi bi-plus-circle"></i> Ver mais
            </button>
        </div>
    </main>

    <?php include 'CARRINHOCHECKADM.php'; ?>
    <?php include 'PEDIDOSCHECKADM.php'; ?>
    <?php include 'CONTACHECKADM.php'; ?>
    <?php include 'LABCHECKADM.php'; ?>

    <div id="product-modal" class="modal-overlay" onclick="if(event.target === this) closeProductModal()">
        <div class="modal-card-detail">
            <div class="modal-header-nav" onclick="closeProductModal()"><i class="bi bi-arrow-left"></i> Voltar ao Catálogo</div>
            <div class="modal-body-grid">
                <div class="modal-col-img"><img id="modal-img" src="" alt="Produto"></div>
                <div class="modal-col-info">
                    <h2 id="modal-title">Nome do Produto</h2>
                    <p class="modal-meta"><strong>Categoria:</strong> <span id="modal-cat">Geral</span></p>
                    <p class="modal-meta"><strong>Disponibilidade:</strong> <span id="modal-stock" class="stock-green">0 unidades</span></p>
                    <hr class="modal-divider">
                    <h3 class="modal-subtitle">Descrição do Item</h3>
                    <p id="modal-desc" class="modal-description">Descrição aqui...</p>
                    <div class="modal-actions-row">
                        <div class="qty-group"><label>Quantidade:</label><input type="number" id="modal-qty" value="1" min="1"></div>
                        <button class="modal-add-btn" onclick="addToCartFromModal()"><i class="bi bi-cart-plus"></i> Adicionar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="checkoutModal" class="modal-overlay" onclick="if(event.target === this) closeCheckoutModal()">
        <div class="modal-content">
            <h3 class="modal-heading-blue"><i class="bi bi-calendar-check"></i> Agendamento do Pedido</h3>
            
            <div class="modal-section" style="margin-top: 20px; text-align: left;">
                <label class="modal-label" style="display:block; font-weight:bold; margin-bottom:10px;">Tipo de Retirada:</label>
                <div style="display: flex; align-items: center; gap: 10px; background: #fff8f8; padding: 12px; border-radius: 8px; border: 1px solid #f5c6cb;">
                    <input type="checkbox" id="retirada-expressa-adm" style="width: 20px; height: 20px; accent-color: #dc3545; cursor:pointer;">
                    <label for="retirada-expressa-adm" style="cursor: pointer; font-weight: 600; color: #dc3545; margin:0;">
                        <i class="bi bi-lightning-charge-fill"></i> Retirada Expressa (Urgente)
                    </label>
                </div>
                <p style="font-size: 0.8rem; color: #666; margin-top: 5px;">* Marque apenas se precisar de separação imediata dos materiais.</p>
            </div>

            <div class="modal-section" style="margin-top: 20px;">
                <label class="modal-label" style="display:block; text-align:left; font-weight:bold; margin-bottom:10px;">Prazo de devolução desejado:</label>
                <div class="days-options" id="devolucaoAdmOptions">
                    <button class="day-btn selected" onclick="selectCheckoutOption('devolucaoAdm', this, '7')">7 Dias</button>
                    <button class="day-btn" onclick="selectCheckoutOption('devolucaoAdm', this, '15')">15 Dias</button>
                    <button class="day-btn" onclick="selectCheckoutOption('devolucaoAdm', this, '30')">30 Dias</button>
                    <button class="day-btn" onclick="selectCheckoutOption('devolucaoAdm', this, 'dinamico')">Dinâmico</button>
                </div>
                
                <div id="container-dinamico-devolucaoAdm" style="display: none; margin-top: 15px; text-align: left;">
                    <label class="modal-label">Data Específica:</label>
                    <input type="date" id="data-dinamica-devolucaoAdm" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:8px; margin-bottom:10px; outline:none;">
                    <label class="modal-label">Justificativa (Obrigatória):</label>
                    <textarea id="justificativa-devolucaoAdm" rows="3" placeholder="Explique a necessidade deste prazo..." style="width:100%; padding:10px; border:1px solid #ccc; border-radius:8px; outline:none; resize:none;"></textarea>
                </div>
            </div>
            
            <div style="display: flex; justify-content: flex-end; gap: 15px; margin-top: 25px; width: 100%; border-top: 1px solid #eee; padding-top: 15px;">
                <button class="btn-cancel" onclick="closeCheckoutModal()">Cancelar</button>
                <button class="btn-confirm" onclick="confirmOrder()">Confirmar</button>
            </div>
        </div>
    </div>

    <div id="modalRenovacao" class="modal-overlay" onclick="if(event.target === this) closeRenewalModal()">
        <div class="modal-content">
            <h3 class="modal-heading-blue"><i class="bi bi-calendar-event"></i> Renovação de Empréstimo</h3>
            <p style="margin-bottom:15px; color:#555;">Escolha o novo prazo de devolução:</p>
            
            <div class="days-options" id="renovaOptions" style="margin-bottom: 15px;">
                <button class="day-btn selected" data-prazo="7" onclick="selectCheckoutOption('renova', this, '7')">7 Dias</button>
                <button class="day-btn" data-prazo="15" onclick="selectCheckoutOption('renova', this, '15')">15 Dias</button>
                <button class="day-btn" data-prazo="30" onclick="selectCheckoutOption('renova', this, '30')">30 Dias</button>
                <button class="day-btn" data-prazo="dinamico" onclick="selectCheckoutOption('renova', this, 'dinamico')">Dinâmico</button>
            </div>
            
            <div id="container-dinamico-renova" style="display: none; margin-top: 15px; text-align: left;">
                <label class="modal-label">Nova Data de Devolução:</label>
                <input type="date" id="data-dinamica-renova" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:8px; margin-bottom:10px; outline:none;">
                <label class="modal-label">Justificativa (Obrigatória):</label>
                <textarea id="justificativa-renova" rows="3" placeholder="Por que o prazo precisa ser estendido até esta data?" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:8px; outline:none; resize:none;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 15px; margin-top: 25px; width: 100%; border-top: 1px solid #eee; padding-top: 15px;">
                <button class="btn-cancel" onclick="closeRenewalModal()">Cancelar</button>
                <button class="btn-confirm" onclick="confirmRenewal()">Confirmar</button>
            </div>
        </div>
    </div>

    <div id="modalConfirmCart" class="modal-overlay" style="display: none;">
        <div class="modal-content">
            <h3 class="modal-heading-red" style="margin-top:0; color: #0f006d;">
                <i class="bi bi-exclamation-triangle"></i> Atenção
            </h3>
            <p id="modal-cart-confirm-msg" style="margin-bottom:15px; color:#555; text-align:center; font-size: 1.1rem;">
                Tem certeza que deseja remover este item do carrinho?
            </p>
            <div style="display: flex; justify-content: flex-end; gap: 15px; margin-top: 25px; width: 100%;">
                <button class="btn-cancel" onclick="fecharModalCart()">Cancelar</button>
                <button class="btn-modal-confirm-delete" id="btn-cart-confirmar" style="background-color: #0f006d; color: white;">Remover</button>
            </div>
        </div>
    </div>

    <div id="toast-container"></div>

    <script>
        const CART_KEY = 'cartAdmin_<?php echo (int)$_SESSION['usuario_id']; ?>';
        let cart = JSON.parse(localStorage.getItem(CART_KEY)) || [];
        let modalItemIdAtual = null;

        async function verificarSessaoAtiva() {
            try {
                const res = await fetch('ping_sessao.php', {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store'
                });
                const data = await res.json();
                if (!data.ativo) {
                    showToast('Sua sessão expirou. Redirecionando para o login...', 'warning');
                    setTimeout(() => { window.location.href = 'index.php'; }, 1500);
                }
            } catch (e) {}
        }

        setInterval(verificarSessaoAtiva, 5 * 60 * 1000);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') verificarSessaoAtiva();
        });

        const mainHeader = document.querySelector('.main-header');
        let ultimoScrollY = window.scrollY;
        let scrollTicking = false;

        function mostrarNavbar() {
            if (mainHeader) mainHeader.classList.remove('header-hidden');
        }

        window.addEventListener('scroll', () => {
            if (!mainHeader || scrollTicking) return;

            window.requestAnimationFrame(() => {
                const scrollAtual = window.scrollY;
                const diferenca = scrollAtual - ultimoScrollY;

                const buscaFocada = document.activeElement && document.activeElement.id === 'input-busca';
                const filtroAberto = document.getElementById('filter-dropdown')?.classList.contains('open');
                const labMenuAberto = document.querySelector('.nav-dropdown')?.classList.contains('open');

                if (scrollAtual <= 80 || buscaFocada || filtroAberto || labMenuAberto) {
                    mostrarNavbar();
                } else if (diferenca > 10) {
                    mainHeader.classList.add('header-hidden');
                } else if (diferenca < -10) {
                    mostrarNavbar();
                }

                ultimoScrollY = Math.max(scrollAtual, 0);
                scrollTicking = false;
            });

            scrollTicking = true;
        }, { passive: true });

        function fecharDropdownLab() {
            const dropdown = document.querySelector('.nav-dropdown');
            if (dropdown) dropdown.classList.remove('open');
        }

        function handleLabMenuClick(e) {
            e.preventDefault();
            e.stopPropagation();
            const dropdown = document.querySelector('.nav-dropdown');
            if (window.innerWidth <= 1024 && dropdown) {
                dropdown.classList.toggle('open');
            } else {
                navigateToLab('tab-inicio', 'LEPEP de Hardware');
            }
        }

        function saveCart() {
            localStorage.setItem(CART_KEY, JSON.stringify(cart));
        }

        function addToCart(item) {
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
                showToast('Item removido do carrinho.', 'warning');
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
                        showToast('Item removido do carrinho.', 'warning');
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
            const cartList = document.querySelector('#view-carrinho .cart-list');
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

            cartList.innerHTML = cart.map(item => `
                <div class="cart-item" data-id="${item.id}" onclick="openCartProductModal('${item.id.replace(/'/g, "\\'")}')">
                    <img src="${item.img}" alt="${item.name}" class="cart-item-img">
                    <div class="cart-item-info">
                        <strong class="cart-item-name">${item.name}</strong>
                        <span class="cart-item-code">Cód: #${item.code}</span>
                        ${typeof item.stock === 'number' ? `<span class="cart-item-stock"><i class="bi bi-box-seam"></i> ${item.stock} un. em estoque</span>` : ''}
                    </div>
                    <div class="cart-item-actions">
                        <div class="quantity-controls">
                            <button class="qty-btn minus" onclick="event.stopPropagation(); updateCartQty('${item.id.replace(/'/g, "\\'")}', -1)"><i class="bi bi-dash"></i></button>
                            <input type="text" value="${item.qty}" class="qty-input" readonly>
                            <button class="qty-btn plus" onclick="event.stopPropagation(); updateCartQty('${item.id.replace(/'/g, "\\'")}', 1)"><i class="bi bi-plus"></i></button>
                        </div>
                        <button class="remove-btn" title="Remover item" onclick="event.stopPropagation(); removeFromCart('${item.id.replace(/'/g, "\\'")}')"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            `).join('');
        }

        function showToast(msg, type = 'success') {
            const container = document.getElementById('toast-container');
            const toast = document.createElement('div');
            toast.className = `custom-toast ${type}`;
            
            let icon = 'bi-check-circle';
            if(type === 'error') icon = 'bi-exclamation-octagon';
            if(type === 'warning') icon = 'bi-exclamation-triangle';

            toast.innerHTML = `<i class="bi ${icon}" style="font-size:1.2rem;"></i> <span>${msg}</span>`;
            container.appendChild(toast);

            setTimeout(() => toast.classList.add('show'), 10);
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        function switchAppView(viewId, element) {
            document.querySelectorAll('.main-view').forEach(v => v.style.display = 'none');
            const alvo = document.getElementById(viewId);
            if (alvo) alvo.style.display = 'block';
            document.getElementById('global-search').style.display = (viewId === 'view-catalogo') ? 'flex' : 'none';
            document.querySelectorAll('.main-nav .nav-btn').forEach(btn => btn.classList.remove('active'));
            if (element) element.classList.add('active');
            try { sessionStorage.setItem('admViewAtiva', viewId); } catch (e) {}
            mostrarNavbar();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function navigateToLab(tabId, titleText) {
            switchAppView('view-lab', document.getElementById('nav-lab-btn'));
            switchLabTab(tabId, titleText);
        }

        function switchLabTab(tabId, titleText) {
            document.querySelectorAll('#view-lab .spa-tab').forEach(tab => tab.style.display = 'none');
            const alvo = document.getElementById(tabId);
            if (alvo) alvo.style.display = 'block';
            if (titleText) document.getElementById('page-main-title').innerText = titleText;
            try {
                sessionStorage.setItem('admViewAtiva', 'view-lab');
                sessionStorage.setItem('admLabTabAtiva', tabId);
                if (titleText) sessionStorage.setItem('admLabTitleAtiva', titleText);
            } catch (e) {}
            mostrarNavbar();
        }

        function mudarCampoDinamicoAddUser(tipo) {
            const grupo = document.getElementById('grupo-dinamico-add-user');
            const label = document.getElementById('label-dinamico-add-user');
            const input = document.getElementById('input-dinamico-add-user');

            if (tipo === 'padrao') {
                grupo.style.display = 'block';
                label.innerText = 'Matrícula';
                input.required = true;
                input.placeholder = 'Digite a Matrícula (10 dígitos)';
            } else if (tipo === 'admin' || tipo === 'resp') {
                grupo.style.display = 'block';
                label.innerText = 'SIAPE';
                input.required = true;
                input.placeholder = 'Digite o SIAPE (7 dígitos)';
            } else {
                grupo.style.display = 'none';
                input.required = false;
                input.value = '';
            }
        }
        
        const addCpfInput = document.getElementById('add_cpf');
        const editCpfInput = document.getElementById('edit_cpf');
        
        function formatarValorCPF(raw) {
            let value = String(raw || '').replace(/\D/g, '');
            if (value.length > 11) value = value.slice(0, 11);
            value = value.replace(/(\d{3})(\d)/, '$1.$2');
            value = value.replace(/(\d{3})(\d)/, '$1.$2');
            value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
            return value;
        }

        function aplicarMascaraCPF(e) {
            e.target.value = formatarValorCPF(e.target.value);
        }
        
        if(addCpfInput) addCpfInput.addEventListener('input', aplicarMascaraCPF);
        if(editCpfInput) editCpfInput.addEventListener('input', aplicarMascaraCPF);

        function openProductModal(card) {
            modalItemIdAtual = card.getAttribute('data-id');
            document.getElementById('modal-img').src = card.getAttribute('data-img');
            document.getElementById('modal-title').innerText = card.getAttribute('data-name');
            document.getElementById('modal-cat').innerText = card.getAttribute('data-cat');
            document.getElementById('modal-desc').innerText = card.getAttribute('data-desc');
            const qty = parseInt(card.getAttribute('data-qty'));
            const stockEl = document.getElementById('modal-stock');
            const qtyInput = document.getElementById('modal-qty');
            const btnEl = document.querySelector('.modal-add-btn');
            qtyInput.max = qty;
            qtyInput.value = 1;
            qtyInput.disabled = (qty <= 0);

            if(qty > 0) {
                stockEl.innerText = `${qty} unidades em estoque`;
                stockEl.className = 'stock-green';
                btnEl.disabled = false;
                btnEl.style.backgroundColor = '#0f006d';
                btnEl.innerHTML = '<i class="bi bi-cart-plus"></i> Adicionar ao Carrinho';
                btnEl.onclick = addToCartFromModal;
            } else {
                stockEl.innerText = "Indisponível no momento";
                stockEl.className = 'stock-red';
                btnEl.disabled = true;
                btnEl.style.backgroundColor = '#ccc';
                btnEl.innerHTML = 'Indisponível';
                btnEl.onclick = null;
            }
            document.getElementById('product-modal').style.display = 'flex';
        }
        function closeProductModal() { document.getElementById('product-modal').style.display = 'none'; }

        function addToCartFromModal() {
            const img = document.getElementById('modal-img').src;
            const name = document.getElementById('modal-title').innerText;
            const qty = Math.max(1, parseInt(document.getElementById('modal-qty').value) || 1);
            const card = modalItemIdAtual ? document.querySelector('.item-card[data-id="' + modalItemIdAtual + '"]') : null;
            const code = card ? card.getAttribute('data-cat-id') : '000';
            const stock = card ? parseInt(card.getAttribute('data-stock')) : 0;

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
            closeProductModal();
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

        function updateQty(btn, change) {
            const input = btn.parentElement.querySelector('.qty-input');
            let newValue = parseInt(input.value) + change;
            input.value = newValue < 1 ? 1 : newValue;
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
            const btnEl = document.querySelector('.modal-add-btn');

            qtyInput.value = item.qty;
            qtyInput.max = item.stock;

            if (item.stock > 0) {
                stockEl.innerText = `${item.stock} unidades em estoque`;
                stockEl.className = 'stock-green';
                qtyInput.disabled = false;

                if (btnEl) {
                    btnEl.disabled = false;
                    btnEl.style.backgroundColor = '#0f006d';
                    btnEl.innerHTML = '<i class="bi bi-cart-plus"></i> Atualizar Carrinho';
                    btnEl.onclick = function() {
                        const newQty = Math.max(1, parseInt(qtyInput.value) || 1);
                        if (newQty > item.stock) {
                            showToast(`Estoque insuficiente! Disponível: ${item.stock} unidades.`, 'error');
                            return;
                        }
                        item.qty = newQty;
                        saveCart();
                        renderCart();
                        showToast('Quantidade atualizada!', 'success');
                        closeProductModal();
                    };
                }
            } else {
                stockEl.innerText = 'Indisponível no momento';
                stockEl.className = 'stock-red';
                qtyInput.value = 0;
                qtyInput.disabled = true;

                if (btnEl) {
                    btnEl.disabled = true;
                    btnEl.style.backgroundColor = '#ccc';
                    btnEl.innerHTML = 'Indisponível';
                }
            }

            document.getElementById('product-modal').style.display = 'flex';
        }

        let prazosAdmSelecionados = { devolucaoAdm: '7', renova: '7' }; 

        function openCheckoutModal(e) {
            e.preventDefault();
            if (cart.length === 0) { showToast('Seu carrinho está vazio.', 'warning'); return; }
            document.getElementById('checkoutModal').style.display = 'flex';
        }

        function closeCheckoutModal() { document.getElementById('checkoutModal').style.display = 'none'; }
        
        function selectCheckoutOption(group, btn, val) {
            btn.parentElement.querySelectorAll('.day-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            
            prazosAdmSelecionados[group] = val;

            const dinamicoContainer = document.getElementById('container-dinamico-' + group);
            if (dinamicoContainer) {
                dinamicoContainer.style.display = (val === 'dinamico') ? 'block' : 'none';
            }
        }
        
        async function confirmOrder() {
            const prazo = prazosAdmSelecionados['devolucaoAdm'];
            const payload = {
                acao: 'criar',
                expressa: document.getElementById('retirada-expressa-adm').checked,
                prazo: prazo,
                data_dinamica: document.getElementById('data-dinamica-devolucaoAdm').value,
                justificativa: document.getElementById('justificativa-devolucaoAdm').value.trim(),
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

            cart = []; saveCart();
            closeCheckoutModal();
            try { sessionStorage.setItem('abrirView', 'view-pedidos'); } catch (e) {}
            recarregarComMsg(r.codigo ? `Pedido #${r.codigo} enviado para análise!` : 'Pedido enviado!', 'success', 'FECHECKADM.php');
        }

        function cancelarPedido(id) {
            abrirModalCartConfirm('Deseja cancelar este pedido? Os itens voltarão ao estoque.', async function() {
                const r = await apiPedidos({ acao: 'cancelar', id_pedido: id });
                if (!r.ok) { showToast(r.msg, 'error'); return; }
                try { sessionStorage.setItem('abrirView', 'view-pedidos'); } catch (e) {}
                recarregarComMsg(r.msg, 'warning', 'FECHECKADM.php');
            }, 'Cancelar Pedido');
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
                cards.forEach(card => { card.style.display = 'block'; });
                aplicarLimitePedidos();
                return;
            }
            if (btn) btn.style.display = 'none';
            cards.forEach(card => {
                card.classList.remove('pedido-extra-hidden');
                card.style.display = (card.getAttribute('data-status') === status) ? 'block' : 'none';
            });
        }

        let pedidoRenovacaoId = null;
        function openRenewalModal(id, btn) {
            pedidoRenovacaoId = id;
            let rest = {};
            try { rest = JSON.parse(btn && btn.dataset ? btn.dataset.restantes : '{}') || {}; } catch(e) {}
            const botoes = document.querySelectorAll('#renovaOptions .day-btn');
            botoes.forEach(b => {
                const t = b.dataset.prazo;
                const esgotado = t && rest[t] === 0;
                b.classList.toggle('opcao-esgotada', !!esgotado);
                b.style.opacity = esgotado ? '0.4' : '';
                b.style.pointerEvents = esgotado ? 'none' : '';
                b.style.cursor = esgotado ? 'not-allowed' : '';
                b.title = esgotado ? 'Limite de renovações atingido para este prazo' : '';
            });
            const selecionado = document.querySelector('#renovaOptions .day-btn.selected');
            if (selecionado && selecionado.classList.contains('opcao-esgotada')) {
                const primeiro = [...botoes].find(b => !b.classList.contains('opcao-esgotada'));
                if (primeiro) primeiro.click();
            }
            document.getElementById('modalRenovacao').style.display = 'flex';
        }
        function closeRenewalModal() { document.getElementById('modalRenovacao').style.display = 'none'; }

        async function confirmRenewal() {
            const prazo = prazosAdmSelecionados['renova'];
            const data = document.getElementById('data-dinamica-renova').value;
            const just = document.getElementById('justificativa-renova').value.trim();
            if (prazo === 'dinamico' && (!data || !just)) {
                showToast('Data e Justificativa são obrigatórias para prazos dinâmicos!', 'error');
                return;
            }
            const r = await apiPedidos({ acao: 'renovar', id_pedido: pedidoRenovacaoId, prazo: prazo, data_dinamica: data, justificativa: just });
            if (!r.ok) { showToast(r.msg, 'error'); return; }
            closeRenewalModal();
            try { sessionStorage.setItem('abrirView', 'view-pedidos'); } catch (e) {}
            recarregarComMsg(r.msg, 'success', 'FECHECKADM.php');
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
            const scope = document.getElementById('view-catalogo');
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
            const inputBusca = document.getElementById('input-busca');
            const termo = inputBusca ? inputBusca.value.toLowerCase().trim() : '';
            const cards = document.querySelectorAll('#view-catalogo .item-card');
            const btnVerMais = document.getElementById('btn-ver-mais-catalogo');
            const temFiltro = (termo !== '' || categoriaAtiva !== '');
            let encontrou = false;

            if (!temFiltro) {
                cards.forEach(card => { card.style.display = 'flex'; });
                aplicarLimiteCatalogo();
                const msg = document.getElementById('msg-vazia');
                if (msg && cards.length > 0) msg.remove();
                return;
            }

            if (btnVerMais) btnVerMais.style.display = 'none';

            cards.forEach(card => {
                card.classList.remove('card-extra-hidden');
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

            const grid = document.querySelector('#view-catalogo .item-grid');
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

        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('filter-dropdown');
            const filterBtn = document.getElementById('filter-btn');
            if (dropdown && filterBtn && dropdown.classList.contains('open') && !dropdown.contains(e.target) && !filterBtn.contains(e.target)) {
                dropdown.classList.remove('open');
            }
            const labDropdown = document.querySelector('.nav-dropdown');
            if (labDropdown && !labDropdown.contains(e.target)) {
                labDropdown.classList.remove('open');
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            const inputBusca = document.getElementById('input-busca');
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

        document.addEventListener('DOMContentLoaded', () => {
            renderCart();

            let viewSalva = null, labSalva = null, ultimaView = null, ultimaLabTab = null, ultimoLabTitle = null;
            try {
                viewSalva = sessionStorage.getItem('abrirView'); sessionStorage.removeItem('abrirView');
                labSalva  = sessionStorage.getItem('abrirLab');  sessionStorage.removeItem('abrirLab');
                ultimaView = sessionStorage.getItem('admViewAtiva');
                ultimaLabTab = sessionStorage.getItem('admLabTabAtiva');
                ultimoLabTitle = sessionStorage.getItem('admLabTitleAtiva');
            } catch (e) {}

            <?php if ($aba_ativa === "view-conta"): ?>
                switchAppView('view-conta', document.getElementById('nav-conta-btn'));
            <?php elseif ($aba_ativa === "view-lab"): ?>
                navigateToLab('<?php echo $sub_aba_ativa ?: "tab-inicio"; ?>', 'Gerenciamento');
            <?php else: ?>
                if (labSalva) {
                    navigateToLab(labSalva, 'Gerenciamento de Pedidos');
                } else if (viewSalva === 'view-pedidos') {
                    switchAppView('view-pedidos', document.getElementById('nav-pedidos-btn'));
                } else if (ultimaView === 'view-lab' && ultimaLabTab) {
                    navigateToLab(ultimaLabTab, ultimoLabTitle || 'LEPEP de Hardware');
                } else if (ultimaView && document.getElementById(ultimaView)) {
                    const navMap = {
                        'view-catalogo': 'nav-catalogo-btn',
                        'view-carrinho': 'nav-carrinho-btn',
                        'view-pedidos':  'nav-pedidos-btn',
                        'view-conta':    'nav-conta-btn'
                    };
                    switchAppView(ultimaView, document.getElementById(navMap[ultimaView]));
                } else {
                    switchAppView('view-catalogo', document.getElementById('nav-catalogo-btn'));
                }
            <?php endif; ?>
        });
    </script>
</body>
</html>