<?php
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: index.php");
    exit();
}
?>
<div id="tab-carrinho" class="spa-tab" style="display: none;">
    <div class="cart-list">
        <p style="text-align:center; padding: 40px; color: #666;">Seu carrinho está vazio.</p>
    </div>

    <div class="cart-footer">
        <a href="#catalogo" onclick="switchTab(event, 'tab-catalogo', 'Catálogo de Itens', 'nav-catalogo')" class="continue-btn">
            <i class="bi bi-grid-3x3-gap-fill"></i> Acessar Catálogo
        </a>
        <button type="button" class="checkout-btn" onclick="openCheckoutModal()">
            Finalizar Pedido <i class="bi bi-arrow-right"></i>
        </button>
    </div>
</div>