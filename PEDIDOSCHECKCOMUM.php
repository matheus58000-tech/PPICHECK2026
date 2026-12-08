<?php
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: index.php");
    exit();
}
require_once 'pedidos_helpers.php';
?>
<div id="tab-pedidos" class="spa-tab" style="display: none;">

    <div class="filter-actions" style="margin-bottom: 1.5rem;">
        <label for="statusFilter" class="filter-label">Filtrar por:</label>
        <select id="statusFilter" class="filter-select" onchange="filterPedidos(this.value)">
            <option value="todos">Todos</option>
            <option value="aguardando">Aguardando (Análise)</option>
            <option value="producao">Em Produção</option>
            <option value="retirado">Retirados (Comigo)</option>
            <option value="finalizado">Devolvidos/Finalizados</option>
            <option value="recusado">Recusados/Cancelados</option>
        </select>
    </div>

    <div class="pedidos-list" id="lista-de-pedidos-aluno">
        <?php renderPedidosUsuario($conn, $id_usuario); ?>
    </div>
    <div style="text-align: center; margin-top: 20px;">
        <button type="button" id="btn-ver-mais-pedidos" class="btn-ver-mais" onclick="verMaisPedidos()" style="display:none;">
            <i class="bi bi-plus-circle"></i> Ver mais
        </button>
    </div>
</div>