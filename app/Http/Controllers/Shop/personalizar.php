<?php 
/**
 * ARCHIVO: personalizar.php
 */
include dirname(__DIR__, 4) . '/resources/views/layouts/header.php';
$recurso_auto_load = '';
if (isset($_GET['recurso_id']) && isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    $rid = filter_input(INPUT_GET, 'recurso_id', FILTER_VALIDATE_INT);
    $uid = (int)$_SESSION['user_id'];
    if ($rid !== false && $rid > 0) {
        $stmtR = $pdo->prepare("SELECT ruta_imagen FROM biblioteca_recursos WHERE id = ? AND user_id = ?");
        $stmtR->execute([$rid, $uid]);
        $res = $stmtR->fetch();
        if ($res) $recurso_auto_load = $res['ruta_imagen'];
    }
}

// Cargar diseño guardado desde el carrito para editar
$edit_diseno = null;
if (isset($_GET['edit_key']) && !empty($_SESSION['carrito'])) {
    $edit_key = $_GET['edit_key'];
    if (isset($_SESSION['carrito'][$edit_key]) && $_SESSION['carrito'][$edit_key]['id'] === 'CUSTOM_PROD') {
        $item = $_SESSION['carrito'][$edit_key];
        $edit_diseno = [
            'tipo'           => $item['tipo_base']     ?? 'camiseta',
            'talla'          => $item['talla']          ?? 'L',
            'color'          => $item['color']          ?? 'Transparente',
            'color_producto' => $item['color_producto'] ?? 'Negro',
            'notas'          => $item['notas']          ?? '',
            'diseno_front'   => $item['diseno_front']   ?? null,
            'diseno_back'    => $item['diseno_back']    ?? null,
            'diseno_minis'   => $item['diseno_minis']   ?? [],
        ];
    }
}
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
<script defer src="https://cdn.jsdelivr.net/npm/heic2any@0.0.4/dist/heic2any.min.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Bungee&family=Lobster&family=Montserrat:wght@800&family=Playfair+Display:ital,wght@1,700&family=Pacifico&family=Roboto:wght@900&family=Dancing+Script:wght@700&family=Oswald:wght@700&family=Permanent+Marker&family=Bebas+Neue&family=Righteous&family=Satisfy&family=Alfa+Slab+One&family=Press+Start+2P&family=Cinzel:wght@700&family=Abril+Fatface&family=Staatliches&family=Kalam:wght@700&family=Fjalla+One&family=Anton&family=Secular+One&display=swap" rel="stylesheet">

<!-- BARRA STICKY MÓVIL -->
<div class="mobile-sticky-nav" id="mobile-sticky-nav">
    <button class="msn-btn" onclick="document.querySelector('.card-fotos').scrollIntoView({behavior:'smooth',block:'start'})">
        <i class="fas fa-cloud-upload-alt"></i><span>Subir foto</span>
    </button>
    <button class="msn-btn" onclick="document.querySelector('.card-texto').scrollIntoView({behavior:'smooth',block:'start'})">
        <i class="fas fa-font"></i><span>Añadir texto</span>
    </button>
    <button class="msn-btn" onclick="document.querySelector('.card-plantillas').scrollIntoView({behavior:'smooth',block:'start'})">
        <i class="fas fa-layer-group"></i><span>Plantillas</span>
    </button>
    <button class="msn-btn msn-btn-undo" onclick="undoAction()" title="Deshacer">
        <i class="fas fa-undo"></i><span>Deshacer</span>
    </button>
    <button class="msn-btn msn-btn-undo" onclick="redoAction()" title="Rehacer">
        <i class="fas fa-redo"></i><span>Rehacer</span>
    </button>
</div>

<!-- FAB MENÚ FLOTANTE MÓVIL -->
<div class="fab-menu" id="fab-menu">
    <button class="fab-btn fab-main" id="fab-toggle" title="Acciones">
        <i class="fas fa-plus"></i>
    </button>
    <button class="fab-btn fab-sub" onclick="undoAction()" title="Deshacer">
        <i class="fas fa-undo"></i>
    </button>
    <button class="fab-btn fab-sub" onclick="redoAction()" title="Rehacer">
        <i class="fas fa-redo"></i>
    </button>
    <button class="fab-btn fab-sub" onclick="document.getElementById('btn-ver-lienzo').click()" title="Ver diseño">
        <i class="fas fa-eye"></i>
    </button>
    <button class="fab-btn fab-sub" onclick="duplicarElemento()" title="Duplicar">
        <i class="fas fa-copy"></i>
    </button>
</div>

<div class="container cg-container">

    <!-- CABECERA -->
    <div class="cg-header">
        <div class="cg-header-top">
            <h1 class="cg-titulo">
                <i class="fas fa-paint-roller"></i> ESTUDIO DE DISEÑO <span>CAMIGLOBO</span>
            </h1>
            <p class="cg-subtitulo">Crea tu producto personalizado en minutos. 100% online, sin complicaciones.</p>
        </div>

        <!-- GUÍA DEL EDITOR -->
        <div class="guia-editor">
            <div class="guia-header" onclick="toggleGuia()" style="cursor:pointer; user-select:none; justify-content:space-between;">
                <span><i class="fas fa-book-open"></i> GUÍA DEL EDITOR — Cómo funciona paso a paso</span>
                <span style="display:flex;gap:10px;align-items:center;">
                    <span id="guia-toggle-icon" style="font-size:14px; transition:transform 0.3s;"><i class="fas fa-chevron-right"></i></span>
                </span>
            </div>
            <div id="guia-contenido" style="display:none;">
            <div class="guia-pasos">

                <div class="gp-item">
                    <div class="gp-icono" style="background:rgba(52,152,219,0.2); color:#74b9ff;">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="gp-texto">
                        <strong>1. Elige producto y color</strong>
                        <span>Selecciona <em>Camiseta, Sudadera, Taza o Cuadro</em>. En ropa elige también la <em>talla</em>. Para el fondo puedes elegir un <em>color sólido</em> o crear un <em>degradado</em> con dos colores y dirección personalizada (→ ↓ ↘ ↙).</span>
                        <div style="margin-top:6px;display:flex;flex-direction:column;gap:4px;">
                            <div style="font-size:10.5px;background:rgba(230,126,34,0.15);border-left:3px solid #e67e22;padding:4px 8px;border-radius:0 4px 4px 0;color:rgba(255,255,255,0.95);line-height:1.4;">
                                <strong style="color:#f39c12;">👕 Color de prenda</strong> = el color físico de la tela que recibirás. <em>No se imprime.</em>
                            </div>
                            <div style="font-size:10.5px;background:rgba(52,152,219,0.15);border-left:3px solid #3498db;padding:4px 8px;border-radius:0 4px 4px 0;color:rgba(255,255,255,0.95);line-height:1.4;">
                                <strong style="color:#74b9ff;">🖼️ Fondo del lienzo</strong> = lo que sí se imprime encima. Ponlo <em>Transparente</em> si tu imagen ya tiene fondo.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="gp-sep"><i class="fas fa-chevron-right"></i></div>

                <div class="gp-item">
                    <div class="gp-icono" style="background:rgba(241,196,15,0.2); color:#f1c40f;">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <div class="gp-texto">
                        <strong>2. Sube tu foto</strong>
                        <span>Pulsa <em>Subir imagen</em> — acepta JPG, PNG, WEBP y HEIC (iPhone). Las fotos se guardan en tu <em>biblioteca de perfil</em> para reutilizarlas en futuros diseños sin volver a subirlas. Una vez en el lienzo: arrastra las esquinas para <em>redimensionar</em>, usa los sliders de <em>escala, rotación y opacidad</em>, o voltéala con los botones de <em>espejo horizontal/vertical</em>. Para mejor calidad sube imágenes de <em>al menos 1000px</em>.</span>
                    </div>
                </div>

                <div class="gp-sep"><i class="fas fa-chevron-right"></i></div>

                <div class="gp-item">
                    <div class="gp-icono" style="background:rgba(52,73,94,0.35); color:#a29bfe;">
                        <i class="fas fa-magic"></i>
                    </div>
                    <div class="gp-texto">
                        <strong>3. Filtros Pro de imagen</strong>
                        <span>Con una foto seleccionada en el lienzo, aplica cualquiera de los <em>16 filtros</em>: <em>Gris, Blanco &amp; Negro, Sepia, Vintage, Kodak, Cine, Polaroid, Contraste, Brillo, Blur, Enfoque, Pixelar, Tinte, Vibrancia</em> y <em>Ruido</em>. Cada filtro se aplica al instante y puedes volver a <em>Original</em> en cualquier momento.</span>
                    </div>
                </div>

                <div class="gp-sep"><i class="fas fa-chevron-right"></i></div>

                <div class="gp-item">
                    <div class="gp-icono" style="background:rgba(231,76,60,0.2); color:#e74c3c;">
                        <i class="fas fa-font"></i>
                    </div>
                    <div class="gp-texto">
                        <strong>4. Añade texto</strong>
                        <span>Pulsa <em>+ Añadir texto</em>, escribe y confirma con Enter. <em>Doble clic</em> sobre un texto del lienzo para editarlo. Personaliza la <em>tipografía</em> (20 fuentes), <em>color</em>, <em>tamaño</em>, <em>espaciado</em> y <em>alineación</em>. Aplica cualquiera de los <em>16 efectos</em>: <em>Sombra, Contorno negro/blanco, Neón verde/azul/rosa, Retro, Hielo, Dorado, Plata, Fuego, Glitch, Contorno grueso</em> y <em>Arcoíris</em> — cada uno se previsualiza en su botón.</span>
                    </div>
                </div>

                <div class="gp-sep"><i class="fas fa-chevron-right"></i></div>

                <div class="gp-item">
                    <div class="gp-icono" style="background:rgba(26,188,156,0.2); color:#1abc9c;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div class="gp-texto">
                        <strong>5. Plantillas y stickers</strong>
                        <span>En <em>Plantillas</em> encuentra diseños listos en 7 categorías: <em>Texto, Composición, Fondos, Layout, Eventos, Deporte y Naturaleza</em>. Aplícalas con <em>Reemplazar</em> o <em>Añadir encima</em>. <em>Doble clic</em> en el hueco 📷 para colocar tu foto desde la biblioteca. En <em>Stickers &amp; Emojis</em> tienes decenas de emojis y símbolos — haz clic para añadirlos al lienzo y ajústalos con los controles de tamaño y rotación.</span>
                    </div>
                </div>

                <div class="gp-sep"><i class="fas fa-chevron-right"></i></div>

                <div class="gp-item">
                    <div class="gp-icono" style="background:rgba(22,160,133,0.2); color:#1abc9c;">
                        <i class="fas fa-tools"></i>
                    </div>
                    <div class="gp-texto">
                        <strong>6. Barra de herramientas</strong>
                        <span>Sobre el lienzo: <em>Deshacer/Rehacer</em> (Ctrl+Z / Ctrl+Y) · <em>Centrar, girar, duplicar</em> (Ctrl+D) · <em>Subir/bajar capa</em> · <em>Eliminar</em> (Supr) · <em>Borrar todo</em>. Las <em>líneas guía</em> aparecen al arrastrar para ayudarte a alinear con precisión.</span>
                        <div style="margin-top:6px;font-size:10.5px;background:rgba(230,126,34,0.15);border-left:3px solid #e67e22;padding:4px 8px;border-radius:0 4px 4px 0;color:rgba(255,255,255,0.95);line-height:1.4;">
                            <strong style="color:#f39c12;">⚠️ Zona de impresión</strong> (línea discontinua) — todo lo que quede <em>fuera</em> de ese rectángulo se recortará al imprimir. Mantén tu diseño dentro.
                        </div>
                    </div>
                </div>

                <div class="gp-sep"><i class="fas fa-chevron-right"></i></div>

                <div class="gp-item">
                    <div class="gp-icono" style="background:rgba(155,89,182,0.2); color:#9b59b6;">
                        <i class="fas fa-tshirt"></i>
                    </div>
                    <div class="gp-texto">
                        <strong>7. Zonas extra (ropa)</strong>
                        <span>Las camisetas y sudaderas incluyen <em>Nuca, Manga izquierda y Manga derecha</em> como lienzos independientes. Haz clic en uno para activarlo y diseña en él igual que en el lienzo principal. <em>Solo se cobran las zonas que uses</em> (+3 € cada una). El precio se actualiza en tiempo real.</span>
                    </div>
                </div>

                <div class="gp-sep"><i class="fas fa-chevron-right"></i></div>

                <div class="gp-item">
                    <div class="gp-icono" style="background:rgba(39,174,96,0.2); color:#2ecc71;">
                        <i class="fas fa-eye"></i>
                    </div>
                    <div class="gp-texto">
                        <strong>8. Previsualiza y pide</strong>
                        <span>Pulsa <em>Ver mi diseño</em> para ver el resultado final en alta calidad — en ropa se muestran delante y detrás. Si quieres ajustes, indícalos en <em>Notas del pedido</em>. Cuando esté listo, pulsa <em>Añadir al carrito</em>. También puedes <em>Descargar</em> el diseño como PNG en cualquier momento.</span>
                    </div>
                </div>

            </div>
            <div class="guia-tips">
                <div class="gt-tip">
                    <i class="fas fa-border-all" style="color:#e67e22;"></i>
                    <span>La <strong>línea discontinua</strong> es la zona de impresión — mantén todo tu diseño dentro para que no se recorte nada.</span>
                </div>
                <div class="gt-sep"></div>
                <div class="gt-tip">
                    <i class="fas fa-keyboard" style="color:#74b9ff;"></i>
                    <span><strong>Ctrl+Z</strong> deshacer · <strong>Ctrl+Y</strong> rehacer · <strong>Supr</strong> eliminar · <strong>Ctrl+D</strong> duplicar · <strong>Doble clic</strong> editar texto.</span>
                </div>
                <div class="gt-sep"></div>
                <div class="gt-tip">
                    <i class="fas fa-palette" style="color:#f1c40f;"></i>
                    <span><strong>Fondo del lienzo</strong> = lo que se imprime. <strong>Color de prenda</strong> = el color físico del producto. Son independientes entre sí.</span>
                </div>
                <div class="gt-sep"></div>
                <div class="gt-tip">
                    <i class="fas fa-image" style="color:#2ecc71;"></i>
                    <span>Los <strong>PNG sin fondo</strong> dan el mejor resultado. Para mayor calidad de impresión, sube fotos de <strong>mínimo 1000px</strong>.</span>
                </div>
            </div>
            </div><!-- fin guia-contenido -->
        </div>
    </div>

    <div class="editor-grid">

        <!-- PANEL HERRAMIENTAS -->
        <div class="tools-panel">

            <!-- TARJETA PRODUCTO: Arriba del panel, ocupa las 2 columnas -->
            <div class="product-top-bar ptb-in-tools">

                <!-- Select oculto para compatibilidad con el JS existente -->
                <select id="product-type" style="display:none;" onchange="updateProductLogic()">
                    <option value="camiseta">Camiseta Premium</option>
                    <option value="sudadera">Sudadera con Capucha</option>
                    <option value="taza">Taza Cerámica</option>
                    <option value="cuadro">Cuadro / Lienzo</option>
                </select>

                <!-- FILA SUPERIOR: tarjetas de producto + talla/colores -->
                <div class="ptb-compact-row">


                    <!-- 4 tarjetas de producto compactas -->
                    <div class="ptb-compact-products">
                        <div class="product-card active" onclick="elegirProducto(this,'camiseta')">
                            <div class="pc-icon-wrap" style="font-size:22px;">👕</div>
                            <div class="pc-name">Camiseta</div>
                            <div class="pc-price">26,00 €</div>
                        </div>
                        <div class="product-card" onclick="elegirProducto(this,'sudadera')">
                            <div class="pc-icon-wrap" style="font-size:22px;">🥼</div>
                            <div class="pc-name">Sudadera</div>
                            <div class="pc-price">35,00 €</div>
                        </div>
                        <div class="product-card" onclick="elegirProducto(this,'taza')">
                            <div class="pc-icon-wrap" style="font-size:22px;">☕</div>
                            <div class="pc-name">Taza</div>
                            <div class="pc-price">12,00 €</div>
                        </div>
                        <div class="product-card" onclick="elegirProducto(this,'cuadro')">
                            <div class="pc-icon-wrap" style="font-size:22px;">🖼️</div>
                            <div class="pc-name">Cuadro</div>
                            <div class="pc-price">30,00 €</div>
                        </div>
                    </div>

                    <div class="ptb-vsep" style="height:auto;align-self:stretch;"></div>

                    <!-- Talla + colores -->
                    <div class="ptb-compact-options">
                        <div class="ptb-group" id="dynamic-option-wrap"></div>
                        <div class="ptb-compact-colores">
                            <div class="ptb-group" id="grupo-color-producto" style="display:none;">
                                <label class="label-sm" id="label-color-producto">
                                    👕 Color de prenda
                                    <span style="font-size:9px;color:#aaa;font-weight:600;"> — color físico del artículo que recibirás</span>
                                </label>
                                <div style="font-size:9px;color:#e67e22;background:rgba(230,126,34,0.08);border-left:3px solid #e67e22;padding:4px 7px;border-radius:0 4px 4px 0;margin-bottom:8px;line-height:1.4;">
                                    <i class="fas fa-info-circle"></i> Este es el color de la tela. <strong>No se imprime</strong> — es el color que se ve donde no hay diseño.
                                </div>
                                <div id="color-producto-options" class="palette-container ptb-palette-scroll"></div>
                                <span id="color-prenda-nombre" class="color-nombre-prenda">Negro</span>
                            </div>
                            <div class="ptb-group">
                                <label class="label-sm">
                                    🖼️ Fondo del lienzo
                                    <span style="font-size:9px;color:#aaa;font-weight:600;"> — color que se imprime sobre el producto</span>
                                </label>
                                <div id="color-options" class="palette-container ptb-palette-scroll"></div>
                                <span id="color-lienzo-nombre" class="color-nombre-display">Transparente</span>
                                <div style="font-size:9px;color:#3498db;background:rgba(52,152,219,0.08);border-left:3px solid #3498db;padding:4px 7px;border-radius:0 4px 4px 0;margin-top:4px;line-height:1.4;">
                                    <i class="fas fa-info-circle"></i> Esto <strong>sí se imprime</strong>. Elige <em>Transparente</em> si tu imagen ya tiene fondo o es un logo.
                                </div>
                                <!-- DEGRADADO — inline bajo la paleta de color -->
                                <div style="margin-top:8px;">
                                    <label class="label-sm" style="display:flex;align-items:center;gap:5px;margin-bottom:5px;">
                                        <i class="fas fa-fill-drip" style="color:#9b59b6;font-size:9px;"></i> O degradado:
                                    </label>
                                    <div style="display:flex;gap:5px;align-items:center;flex-wrap:wrap;">
                                        <input type="color" id="grad-color1" value="#e74c3c" style="width:28px;height:28px;border-radius:6px;border:2px solid #eee;cursor:pointer;padding:1px;flex-shrink:0;">
                                        <input type="color" id="grad-color2" value="#9b59b6" style="width:28px;height:28px;border-radius:6px;border:2px solid #eee;cursor:pointer;padding:1px;flex-shrink:0;">
                                        <button onclick="applyGradient('to bottom')"       class="filter-btn grad-dir-btn" style="width:24px;height:24px;padding:0;font-size:12px;" title="Vertical ↓">↓</button>
                                        <button onclick="applyGradient('to right')"        class="filter-btn grad-dir-btn" style="width:24px;height:24px;padding:0;font-size:12px;" title="Horizontal →">→</button>
                                        <button onclick="applyGradient('to bottom right')" class="filter-btn grad-dir-btn" style="width:24px;height:24px;padding:0;font-size:12px;" title="Diagonal ↘">↘</button>
                                        <button onclick="applyGradient('to bottom left')"  class="filter-btn grad-dir-btn" style="width:24px;height:24px;padding:0;font-size:12px;" title="Diagonal ↙">↙</button>
                                        <button onclick="applyGradient(gradDirActual)" class="filter-btn" style="width:auto;padding:0 8px;height:24px;font-size:10px;font-weight:800;background:#9b59b6;color:#fff;border:none;border-radius:6px;cursor:pointer;white-space:nowrap;" title="Aplicar degradado al lienzo"><i class="fas fa-check" style="margin-right:3px;"></i>Aplicar</button>
                                        <button onclick="removeGradient()" class="filter-btn" style="width:24px;height:24px;padding:0;font-size:11px;" title="Quitar degradado"><i class="fas fa-times"></i></button>
                                    </div>
                                    <div id="grad-preview" style="margin-top:5px;height:14px;border-radius:6px;background:linear-gradient(to right,#e74c3c,#9b59b6);border:1px solid #eee;transition:0.3s;"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- SEPARADOR HORIZONTAL -->
                <div class="ptb-hsep"></div>

                <!-- FILA INFERIOR: descripción del producto -->
                <div id="product-description" class="ptb-desc-row"></div>

            </div>

            <!-- TARJETA 2: Fotos y Filtros -->
            <div class="tool-card card-fotos" style="border-left:6px solid #2c3e50;">

                <label class="btn-upload-label">
                    <i class="fas fa-cloud-upload-alt"></i> SUBIR IMAGEN
                    <input type="file" id="upload-img" hidden onchange="handleImage(event)">
                </label>
                <div id="biblioteca-area" style="display:none; margin-top:20px;">
                    <label class="label-sm">Fotos guardadas en tu perfil:</label>
                    <div id="lista-recursos" class="resource-list"></div>
                </div>

                <!-- Control de escala y rotación -->
                <div style="margin-top: 20px; background: #f8f9fa; padding: 12px; border-radius: 15px; border: 1px solid #eee;">
                    <!-- ESCALA -->
                    <label class="label-sm" style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        Escalar foto seleccionada: <span id="scale-val" style="color: #2c3e50; font-weight: 900;">100%</span>
                    </label>
                    <div style="display: flex; gap: 6px; align-items: center;">
                        <button class="slider-btn" onclick="nudgeSlider('image-scale-slider',-0.05,updateImageScale)" title="Reducir">−</button>
                        <input type="range" id="image-scale-slider" min="0.01" max="2" step="0.01" value="1"
                               oninput="updateImageScale(this.value)" style="flex: 1; cursor: pointer; accent-color: #2c3e50;">
                        <button class="slider-btn" onclick="nudgeSlider('image-scale-slider',0.05,updateImageScale)" title="Aumentar">+</button>
                        <button onclick="resetImageScale()" style="background: #2c3e50; color: white; border: none; border-radius: 8px; width: 30px; height: 30px; cursor: pointer; flex-shrink: 0;" title="Restaurar tamaño original">
                            <i class="fas fa-undo-alt"></i>
                        </button>
                    </div>
                    <p style="font-size: 9px; color: #999; margin-top: 5px; text-align: center; font-weight: 600;">
                        <i class="fas fa-search-plus"></i> Desliza para ajustar el tamaño con precisión
                    </p>

                    <!-- ROTACIÓN -->
                    <label class="label-sm" style="display: flex; justify-content: space-between; margin-bottom: 8px; margin-top: 15px;">
                        Girar foto: <span id="rotation-val" style="color: #2c3e50; font-weight: 900;">0°</span>
                    </label>
                    <div style="display: flex; gap: 6px; align-items: center;">
                        <button class="slider-btn" onclick="nudgeSlider('image-rotation-slider',-5,updateImageRotation)" title="Girar izquierda">−</button>
                        <div style="flex: 1;">
                            <input type="range" id="image-rotation-slider" min="-180" max="180" step="1" value="0"
                                   list="rotation-ticks"
                                   oninput="updateImageRotation(this.value)" style="width: 100%; cursor: pointer; accent-color: #e74c3c;">
                            <datalist id="rotation-ticks">
                                <option value="-180"></option>
                                <option value="-90" label="-90°"></option>
                                <option value="0" label="0°"></option>
                                <option value="90" label="+90°"></option>
                                <option value="180"></option>
                            </datalist>
                            <!-- Etiquetas de referencia -->
                            <div style="display: flex; justify-content: space-between; padding: 0 2px; margin-top: 1px; position: relative;">
                                <span style="font-size: 8px; color: #bbb; font-weight: 800;">-180°</span>
                                <span style="font-size: 8px; color: #e74c3c; font-weight: 900; position: absolute; left: 25%; transform: translateX(-50%);">-90°</span>
                                <span style="font-size: 8px; color: #3498db; font-weight: 900; position: absolute; left: 50%; transform: translateX(-50%);">0°</span>
                                <span style="font-size: 8px; color: #e74c3c; font-weight: 900; position: absolute; left: 75%; transform: translateX(-50%);">+90°</span>
                                <span style="font-size: 8px; color: #bbb; font-weight: 800;">+180°</span>
                            </div>
                        </div>
                        <button class="slider-btn" onclick="nudgeSlider('image-rotation-slider',5,updateImageRotation)" title="Girar derecha">+</button>
                        <button onclick="resetImageRotation()" style="background: #e74c3c; color: white; border: none; border-radius: 8px; width: 30px; height: 30px; cursor: pointer; flex-shrink: 0; margin-bottom: 14px;" title="Restaurar a 0°">
                            <i class="fas fa-undo-alt"></i>
                        </button>
                    </div>

                    <!-- OPACIDAD -->
                    <label class="label-sm" style="display:flex; justify-content:space-between; margin-bottom:8px; margin-top:15px;">
                        Opacidad: <span id="opacity-val" style="color:#8e44ad; font-weight:900;">100%</span>
                    </label>
                    <div style="display:flex; gap:6px; align-items:center;">
                        <button class="slider-btn" onclick="nudgeSlider('opacity-slider',-0.05,updateOpacity)" title="Reducir opacidad">−</button>
                        <input type="range" id="opacity-slider" min="0" max="1" step="0.01" value="1"
                               oninput="updateOpacity(this.value)" style="flex:1; cursor:pointer; accent-color:#8e44ad;">
                        <button class="slider-btn" onclick="nudgeSlider('opacity-slider',0.05,updateOpacity)" title="Aumentar opacidad">+</button>
                        <button onclick="resetOpacity()" style="background:#8e44ad; color:white; border:none; border-radius:8px; width:30px; height:30px; cursor:pointer; flex-shrink:0;" title="Restaurar opacidad">
                            <i class="fas fa-undo-alt"></i>
                        </button>
                    </div>

                    <!-- VOLTEAR -->
                    <label class="label-sm" style="margin-top:15px; margin-bottom:8px;">Voltear imagen:</label>
                    <div style="display:flex; gap:8px;">
                        <button onclick="flipImage('x')" class="filter-btn" style="flex:1; font-size:12px;" title="Voltear horizontal">
                            <i class="fas fa-arrows-alt-h"></i> Horizontal
                        </button>
                        <button onclick="flipImage('y')" class="filter-btn" style="flex:1; font-size:12px;" title="Voltear vertical">
                            <i class="fas fa-arrows-alt-v"></i> Vertical
                        </button>
                    </div>
                </div>

                <div style="margin-top:25px;">
                    <label class="label-sm" id="filter-section">Filtros Pro (Selecciona la foto primero):</label>
                    <div class="filter-grid-modern">
                        <button onclick="applyFilter('none')"        class="fbtn fbtn-reset">✕ Original</button>
                        <button onclick="applyFilter('grayscale')"   class="fbtn fbtn-gray">⬛ Gris</button>
                        <button onclick="applyFilter('blackwhite')"  class="fbtn fbtn-bw">◐ B&amp;N</button>
                        <button onclick="applyFilter('sepia')"       class="fbtn fbtn-sepia">🟫 Sepia</button>
                        <button onclick="applyFilter('brownie')"     class="fbtn fbtn-brownie">☕ Vintage</button>
                        <button onclick="applyFilter('kodak')"       class="fbtn fbtn-kodak">📷 Kodak</button>
                        <button onclick="applyFilter('technicolor')" class="fbtn fbtn-tech">🎨 Cine</button>
                        <button onclick="applyFilter('polaroid')"    class="fbtn fbtn-polar">🔲 Polar.</button>
                        <button onclick="applyFilter('contrast')"    class="fbtn fbtn-contrast">◑ Contr.</button>
                        <button onclick="applyFilter('brightness')"  class="fbtn fbtn-bright">☀️ Brillo</button>
                        <button onclick="applyFilter('blur')"        class="fbtn fbtn-blur">💧 Blur</button>
                        <button onclick="applyFilter('sharpen')"     class="fbtn fbtn-sharp">🔍 Enfoq.</button>
                        <button onclick="applyFilter('pixelate')"    class="fbtn fbtn-pixel">▦ Pixel</button>
                        <button onclick="applyFilter('tint')"        class="fbtn fbtn-tint">🔴 Tinte</button>
                        <button onclick="applyFilter('vibrance')"    class="fbtn fbtn-vib">⚡ Vibran.</button>
                        <button onclick="applyFilter('noise')"       class="fbtn fbtn-noise">📻 Ruido</button>
                    </div>
                </div>

                <!-- STICKERS & EMOJIS -->
                <div style="margin-top:20px;">
                    <label class="label-sm" style="display:flex;align-items:center;gap:6px;margin-bottom:6px;">
                        <i class="fas fa-star" style="color:#e67e22;"></i> Stickers & Emojis (clic para añadir al lienzo):
                    </label>
                    <div style="font-size:10px;color:rgba(255,255,255,0.6);background:rgba(255,255,255,0.05);border-radius:8px;padding:5px 9px;margin-bottom:10px;line-height:1.4;">
                        💡 Selecciona un sticker en el lienzo para <strong style="color:rgba(255,255,255,0.85);">moverlo, redimensionarlo o eliminarlo</strong>. Usa los controles de <strong style="color:rgba(255,255,255,0.85);">tamaño y rotación del panel de texto</strong> para ajustarlo.
                    </div>
                    <div class="sticker-grid" id="sticker-grid">
                        <button class="sticker-btn" onclick="addSticker('❤️')">❤️</button>
                        <button class="sticker-btn" onclick="addSticker('🧡')">🧡</button>
                        <button class="sticker-btn" onclick="addSticker('💛')">💛</button>
                        <button class="sticker-btn" onclick="addSticker('💚')">💚</button>
                        <button class="sticker-btn" onclick="addSticker('💙')">💙</button>
                        <button class="sticker-btn" onclick="addSticker('💜')">💜</button>
                        <button class="sticker-btn" onclick="addSticker('🖤')">🖤</button>
                        <button class="sticker-btn" onclick="addSticker('🤍')">🤍</button>
                        <button class="sticker-btn" onclick="addSticker('⭐')">⭐</button>
                        <button class="sticker-btn" onclick="addSticker('🌟')">🌟</button>
                        <button class="sticker-btn" onclick="addSticker('✨')">✨</button>
                        <button class="sticker-btn" onclick="addSticker('💫')">💫</button>
                        <button class="sticker-btn" onclick="addSticker('🔥')">🔥</button>
                        <button class="sticker-btn" onclick="addSticker('⚡')">⚡</button>
                        <button class="sticker-btn" onclick="addSticker('🌈')">🌈</button>
                        <button class="sticker-btn" onclick="addSticker('☀️')">☀️</button>
                        <button class="sticker-btn" onclick="addSticker('😊')">😊</button>
                        <button class="sticker-btn" onclick="addSticker('😎')">😎</button>
                        <button class="sticker-btn" onclick="addSticker('🥳')">🥳</button>
                        <button class="sticker-btn" onclick="addSticker('😍')">😍</button>
                        <button class="sticker-btn" onclick="addSticker('🤣')">🤣</button>
                        <button class="sticker-btn" onclick="addSticker('😂')">😂</button>
                        <button class="sticker-btn" onclick="addSticker('🤩')">🤩</button>
                        <button class="sticker-btn" onclick="addSticker('😜')">😜</button>
                        <button class="sticker-btn" onclick="addSticker('👑')">👑</button>
                        <button class="sticker-btn" onclick="addSticker('💎')">💎</button>
                        <button class="sticker-btn" onclick="addSticker('🏆')">🏆</button>
                        <button class="sticker-btn" onclick="addSticker('🎯')">🎯</button>
                        <button class="sticker-btn" onclick="addSticker('🎨')">🎨</button>
                        <button class="sticker-btn" onclick="addSticker('🎵')">🎵</button>
                        <button class="sticker-btn" onclick="addSticker('🎸')">🎸</button>
                        <button class="sticker-btn" onclick="addSticker('🎂')">🎂</button>
                        <button class="sticker-btn" onclick="addSticker('🌸')">🌸</button>
                        <button class="sticker-btn" onclick="addSticker('🌺')">🌺</button>
                        <button class="sticker-btn" onclick="addSticker('🌻')">🌻</button>
                        <button class="sticker-btn" onclick="addSticker('🍀')">🍀</button>
                        <button class="sticker-btn" onclick="addSticker('🦋')">🦋</button>
                        <button class="sticker-btn" onclick="addSticker('🌙')">🌙</button>
                        <button class="sticker-btn" onclick="addSticker('❄️')">❄️</button>
                        <button class="sticker-btn" onclick="addSticker('🌊')">🌊</button>
                        <button class="sticker-btn" onclick="addSticker('🐶')">🐶</button>
                        <button class="sticker-btn" onclick="addSticker('🐱')">🐱</button>
                        <button class="sticker-btn" onclick="addSticker('🦁')">🦁</button>
                        <button class="sticker-btn" onclick="addSticker('🐺')">🐺</button>
                        <button class="sticker-btn" onclick="addSticker('🦊')">🦊</button>
                        <button class="sticker-btn" onclick="addSticker('🐻')">🐻</button>
                        <button class="sticker-btn" onclick="addSticker('🐼')">🐼</button>
                        <button class="sticker-btn" onclick="addSticker('🦄')">🦄</button>
                        <button class="sticker-btn" onclick="addSticker('✅')">✅</button>
                        <button class="sticker-btn" onclick="addSticker('❌')">❌</button>
                        <button class="sticker-btn" onclick="addSticker('♾️')">♾️</button>
                        <button class="sticker-btn" onclick="addSticker('☮️')">☮️</button>
                        <button class="sticker-btn" onclick="addSticker('☯️')">☯️</button>
                        <button class="sticker-btn" onclick="addSticker('✝️')">✝️</button>
                        <button class="sticker-btn" onclick="addSticker('🕊️')">🕊️</button>
                        <button class="sticker-btn" onclick="addSticker('💯')">💯</button>
                    </div>
                </div>
            </div>

            <!-- TARJETA 3: Texto -->
            <div class="tool-card card-texto" style="border-left:6px solid #e74c3c;">

                <!-- Botón principal -->
                <button onclick="toggleTextInput()" class="btn-add-text" id="btn-toggle-text-input">
                    <i class="fas fa-plus" id="icon-toggle-text"></i> AÑADIR TEXTO
                </button>

                <!-- Input oculto por defecto -->
                <div class="text-input-wrap" id="text-input-area" style="display:none; margin-top:10px; animation:fadeInDown 0.2s;">
                    <input type="text" id="texto-nuevo" class="text-input-field" placeholder="Escribe tu texto aquí..." maxlength="100"
                           onkeydown="if(event.key==='Enter') addText()">
                    <button onclick="addText()" class="btn-add-text-inline">
                        <i class="fas fa-check"></i> OK
                    </button>
                </div>

                <div class="text-controls-grid">
                    <div>
                        <label class="label-sm" style="display:flex;justify-content:space-between;">
                            Tamaño: <span id="text-size-val" style="color:#e74c3c;font-weight:900;">22px</span>
                        </label>
                        <div style="display:flex;gap:6px;align-items:center;">
                            <button class="slider-btn" onclick="nudgeSlider('text-size-slider',-2,function(v){updateTextStyles('size',v);document.getElementById('text-size-val').innerText=v+'px';})" title="Reducir">−</button>
                            <input type="range" id="text-size-slider" min="4" max="150" value="22"
                                   oninput="updateTextStyles('size', this.value); document.getElementById('text-size-val').innerText=this.value+'px';"
                                   style="flex:1; accent-color:#e74c3c;">
                            <button class="slider-btn" onclick="nudgeSlider('text-size-slider',2,function(v){updateTextStyles('size',v);document.getElementById('text-size-val').innerText=v+'px';})" title="Aumentar">+</button>
                            <button onclick="resetTextSize()" style="background:#e74c3c;color:white;border:none;border-radius:8px;width:30px;height:30px;cursor:pointer;flex-shrink:0;" title="Restaurar tamaño por defecto">
                                <i class="fas fa-undo-alt"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="label-sm">Estilo:</label>
                        <div style="display:flex; gap:8px;">
                            <button onclick="updateTextStyles('bold')"   id="btn-bold"   class="filter-btn" style="flex:1; font-size:14px;" title="Negrita"><i class="fas fa-bold"></i></button>
                            <button onclick="updateTextStyles('italic')" id="btn-italic" class="filter-btn" style="flex:1; font-size:14px;" title="Cursiva"><i class="fas fa-italic"></i></button>
                        </div>
                    </div>
                </div>

                    <!-- Rotación del texto -->
                <div style="background:#f8f9fa; padding:12px; border-radius:15px; border:1px solid #eee; margin-bottom:12px;">
                    <label class="label-sm" style="display:flex;justify-content:space-between;margin-bottom:8px;">
                        Girar texto: <span id="text-rotation-val" style="color:#e74c3c;font-weight:900;">0°</span>
                    </label>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <button class="slider-btn" onclick="nudgeSlider('text-rotation-slider',-5,updateTextRotation)" title="Girar izquierda">−</button>
                        <div style="flex:1;">
                            <input type="range" id="text-rotation-slider" min="-180" max="180" step="1" value="0"
                                   list="text-rotation-ticks"
                                   oninput="updateTextRotation(this.value)" style="width:100%; cursor:pointer; accent-color:#e74c3c;">
                            <datalist id="text-rotation-ticks">
                                <option value="-180"></option>
                                <option value="-90" label="-90°"></option>
                                <option value="0" label="0°"></option>
                                <option value="90" label="+90°"></option>
                                <option value="180"></option>
                            </datalist>
                            <!-- Etiquetas de referencia -->
                            <div style="display:flex;justify-content:space-between;padding:0 2px;margin-top:1px;position:relative;">
                                <span style="font-size:8px;color:#bbb;font-weight:800;">-180°</span>
                                <span style="font-size:8px;color:#e74c3c;font-weight:900;position:absolute;left:25%;transform:translateX(-50%);">-90°</span>
                                <span style="font-size:8px;color:#3498db;font-weight:900;position:absolute;left:50%;transform:translateX(-50%);">0°</span>
                                <span style="font-size:8px;color:#e74c3c;font-weight:900;position:absolute;left:75%;transform:translateX(-50%);">+90°</span>
                                <span style="font-size:8px;color:#bbb;font-weight:800;">+180°</span>
                            </div>
                        </div>
                        <button class="slider-btn" onclick="nudgeSlider('text-rotation-slider',5,updateTextRotation)" title="Girar derecha">+</button>
                        <button onclick="resetTextRotation()" style="background:#e74c3c;color:white;border:none;border-radius:8px;width:30px;height:30px;cursor:pointer;flex-shrink:0;margin-bottom:14px;" title="Restaurar a 0°">
                            <i class="fas fa-undo-alt"></i>
                        </button>
                    </div>

                    <!-- ESPACIADO ENTRE LETRAS -->
                    <label class="label-sm" style="display:flex;justify-content:space-between;margin-bottom:8px;margin-top:15px;">
                        Espaciado letras: <span id="spacing-val" style="color:#16a085;font-weight:900;">0</span>
                    </label>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <button class="slider-btn" onclick="nudgeSlider('letter-spacing-slider',-1,updateLetterSpacing)" title="Reducir">−</button>
                        <input type="range" id="letter-spacing-slider" min="-5" max="50" step="1" value="0"
                               oninput="updateLetterSpacing(this.value)" style="flex:1; cursor:pointer; accent-color:#16a085;">
                        <button class="slider-btn" onclick="nudgeSlider('letter-spacing-slider',1,updateLetterSpacing)" title="Aumentar">+</button>
                        <button onclick="resetLetterSpacing()" style="background:#16a085;color:white;border:none;border-radius:8px;width:30px;height:30px;cursor:pointer;flex-shrink:0;" title="Restaurar espaciado">
                            <i class="fas fa-undo-alt"></i>
                        </button>
                    </div>

                    <!-- ALTURA DE LÍNEA -->
                    <label class="label-sm" style="display:flex;justify-content:space-between;margin-bottom:8px;margin-top:15px;">
                        Altura de línea: <span id="lineheight-val" style="color:#e67e22;font-weight:900;">1.2</span>
                    </label>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <button class="slider-btn" onclick="nudgeSlider('line-height-slider',-0.1,updateLineHeight)" title="Reducir">−</button>
                        <input type="range" id="line-height-slider" min="0.5" max="3" step="0.1" value="1.2"
                               oninput="updateLineHeight(this.value)" style="flex:1; cursor:pointer; accent-color:#e67e22;">
                        <button class="slider-btn" onclick="nudgeSlider('line-height-slider',0.1,updateLineHeight)" title="Aumentar">+</button>
                        <button onclick="resetLineHeight()" style="background:#e67e22;color:white;border:none;border-radius:8px;width:30px;height:30px;cursor:pointer;flex-shrink:0;" title="Restaurar altura de línea">
                            <i class="fas fa-undo-alt"></i>
                        </button>
                    </div>

                    <!-- OPACIDAD DEL TEXTO -->
                    <label class="label-sm" style="display:flex;justify-content:space-between;margin-bottom:8px;margin-top:15px;">
                        Opacidad: <span id="text-opacity-val" style="color:#8e44ad;font-weight:900;">100%</span>
                    </label>
                    <div style="display:flex;gap:6px;align-items:center;">
                        <button class="slider-btn" onclick="nudgeSlider('text-opacity-slider',-0.05,updateTextOpacity)" title="Reducir opacidad">−</button>
                        <input type="range" id="text-opacity-slider" min="0" max="1" step="0.01" value="1"
                               oninput="updateTextOpacity(this.value)" style="flex:1; cursor:pointer; accent-color:#8e44ad;">
                        <button class="slider-btn" onclick="nudgeSlider('text-opacity-slider',0.05,updateTextOpacity)" title="Aumentar opacidad">+</button>
                        <button onclick="updateTextOpacity(1)" style="background:#8e44ad;color:white;border:none;border-radius:8px;width:30px;height:30px;cursor:pointer;flex-shrink:0;" title="Restaurar opacidad">
                            <i class="fas fa-undo-alt"></i>
                        </button>
                    </div>

                </div>

                <label class="label-sm">Color de letra:</label>
                <div id="text-colors" class="palette-container" style="margin-bottom:14px;"></div>

                <label class="label-sm">Tipografía (20 estilos):</label>
                <div class="font-picker" id="font-picker">
                    <!-- Sin serif / Modernas -->
                    <div class="font-option active" onclick="seleccionarFuente(this,'Arial')"            style="font-family:Arial;">Aa Arial</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Oswald')"           style="font-family:'Oswald';">Aa Oswald</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Montserrat')"       style="font-family:'Montserrat';">Aa Montserrat</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Anton')"            style="font-family:'Anton';">Aa Anton</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Fjalla One')"       style="font-family:'Fjalla One';">Aa Fjalla</div>
                    <!-- Display / Impacto -->
                    <div class="font-option"        onclick="seleccionarFuente(this,'Bebas Neue')"       style="font-family:'Bebas Neue';">Aa Bebas</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Staatliches')"      style="font-family:'Staatliches';">Aa Staat</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Alfa Slab One')"    style="font-family:'Alfa Slab One';">Aa Alfa</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Abril Fatface')"    style="font-family:'Abril Fatface';">Aa Abril</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Righteous')"        style="font-family:'Righteous';">Aa Right.</div>
                    <!-- Script / Caligrafía -->
                    <div class="font-option"        onclick="seleccionarFuente(this,'Pacifico')"         style="font-family:'Pacifico';">Aa Pacifico</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Lobster')"          style="font-family:'Lobster';">Aa Lobster</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Dancing Script')"   style="font-family:'Dancing Script';">Aa Dancing</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Satisfy')"          style="font-family:'Satisfy';">Aa Satisfy</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Kalam')"            style="font-family:'Kalam';">Aa Kalam</div>
                    <!-- Especiales / Decorativas -->
                    <div class="font-option"        onclick="seleccionarFuente(this,'Permanent Marker')" style="font-family:'Permanent Marker';">Aa Marker</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Bungee')"           style="font-family:'Bungee';">Aa Bungee</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Cinzel')"           style="font-family:'Cinzel';">Aa Cinzel</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Playfair Display')" style="font-family:'Playfair Display';">Aa Playfair</div>
                    <div class="font-option"        onclick="seleccionarFuente(this,'Press Start 2P')"   style="font-family:'Press Start 2P';font-size:9px;">8bit</div>
                </div>
                <div style="margin-top:25px;">
                    <label class="label-sm">Efectos de texto (Selecciona el texto primero):</label>
                    <div class="filter-grid-modern">
                        <button onclick="aplicarEfectoTexto('none')"          class="fbtn fbtn-reset">✕ Sin efecto</button>
                        <button onclick="aplicarEfectoTexto('shadow')"        class="fbtn" style="background:#dfe6e9;color:#2c3e50;border-color:#b2bec3;text-shadow:2px 2px 4px rgba(0,0,0,0.4);">💫 Sombra</button>
                        <button onclick="aplicarEfectoTexto('stroke-black')"  class="fbtn" style="background:#fff;color:#fff;border:2px solid #222;-webkit-text-stroke:1.5px #000;text-shadow:none;">⬛ C.Negro</button>
                        <button onclick="aplicarEfectoTexto('stroke-white')"  class="fbtn" style="background:#555;color:#555;border:2px solid #ccc;-webkit-text-stroke:1.5px #fff;">⬜ C.Blanco</button>
                        <button onclick="aplicarEfectoTexto('neon')"          class="fbtn" style="background:#0a1a0a;color:#39ff14;border-color:#39ff14;text-shadow:0 0 7px #39ff14,0 0 14px #39ff14;">⚡ Neón</button>
                        <button onclick="aplicarEfectoTexto('neon-blue')"     class="fbtn" style="background:#05101a;color:#00cfff;border-color:#00cfff;text-shadow:0 0 7px #00cfff,0 0 14px #00cfff;">💙 N.Azul</button>
                        <button onclick="aplicarEfectoTexto('neon-pink')"     class="fbtn" style="background:#1a0510;color:#ff2d78;border-color:#ff2d78;text-shadow:0 0 7px #ff2d78,0 0 14px #ff2d78;">🌸 N.Rosa</button>
                        <button onclick="aplicarEfectoTexto('retro')"         class="fbtn" style="background:#ff6b35;color:#fff;border-color:#c0392b;text-shadow:3px 3px 0 #c0392b;">🎨 Retro</button>
                        <button onclick="aplicarEfectoTexto('retro-blue')"    class="fbtn" style="background:#3498db;color:#fff;border-color:#1565c0;text-shadow:3px 3px 0 #1565c0;">🔷 R.Azul</button>
                        <button onclick="aplicarEfectoTexto('ice')"           class="fbtn" style="background:#d6f0ff;color:#0077b6;border-color:#90cdf4;text-shadow:1px 1px 4px rgba(0,180,255,0.5);">❄️ Hielo</button>
                        <button onclick="aplicarEfectoTexto('gold')"          class="fbtn" style="background:#3d2e00;color:#f1c40f;border-color:#d4ac0d;-webkit-text-stroke:1px #d4ac0d;text-shadow:0 0 8px rgba(241,196,15,0.9);">🌟 Dorado</button>
                        <button onclick="aplicarEfectoTexto('silver')"        class="fbtn" style="background:#2d2d2d;color:#e0e0e0;border-color:#aaa;-webkit-text-stroke:1px #aaa;text-shadow:0 0 7px rgba(200,200,200,0.8);">🥈 Plata</button>
                        <button onclick="aplicarEfectoTexto('fire')"          class="fbtn" style="background:linear-gradient(180deg,#3d0a00,#1a0500);color:#ff6b00;border-color:#ff6b00;text-shadow:0 0 6px #ff6b00,0 -3px 8px #ffcc00;">🔥 Fuego</button>
                        <button onclick="aplicarEfectoTexto('glitch')"        class="fbtn" style="background:#1a001a;color:#fff;border-color:#ff00ff;text-shadow:2px 0 #ff0000,-2px 0 #00ffff;">📺 Glitch</button>
                        <button onclick="aplicarEfectoTexto('outline-thick')" class="fbtn" style="background:#fff9c4;color:#333;border-color:#f1c40f;-webkit-text-stroke:2px #222;">🖊️ Grueso</button>
                        <button onclick="aplicarEfectoTexto('rainbow-shadow')" class="fbtn" style="background:linear-gradient(135deg,#1a001a,#00101a);color:#fff;border-color:#9b59b6;text-shadow:3px 0 #e74c3c,6px 0 #e67e22,9px 0 #f1c40f;">🌈 Arcoíris</button>
                    </div>
                </div>
            </div>

           
            <!-- COLUMNA PLANTILLAS + NOTAS -->
            <div class="plantillas-notas-col">

            <!-- TARJETA PLANTILLAS -->
            <div class="tool-card card-plantillas" style="border-left:6px solid #1abc9c;">
                <h3 class="tool-title"><span class="tool-title-icon" style="background:#1abc9c;color:#fff;"><i class="fas fa-layer-group"></i></span> Plantillas de diseño</h3>
                <p style="font-size:10px;color:#aaa;font-weight:600;margin-bottom:12px;">Aplica una plantilla como punto de partida o añádela encima de tu diseño actual.</p>

                <!-- Filtro por categoría -->
                <div class="plantillas-tabs" id="plantillas-tabs">
                    <button class="ptab active" onclick="filtrarPlantillas('texto',this)">✏️ Texto</button>
                    <button class="ptab" onclick="filtrarPlantillas('composicion',this)">🖼️ Comp.</button>
                    <button class="ptab" onclick="filtrarPlantillas('fondo',this)">🎨 Fondos</button>
                    <button class="ptab" onclick="filtrarPlantillas('layout',this)">📐 Layout</button>
                    <button class="ptab" onclick="filtrarPlantillas('eventos',this)">🎉 Eventos</button>
                    <button class="ptab" onclick="filtrarPlantillas('deporte',this)">⚽ Deporte</button>
                    <button class="ptab" onclick="filtrarPlantillas('naturaleza',this)">🌿 Nature</button>
                </div>

                <!-- Navegación paginación -->
                <div class="plantillas-paginacion" id="plantillas-paginacion">
                    <button class="plantillas-arrow" id="plantillas-prev" onclick="cambiarPagPlantillas(-1)" title="Anteriores"><i class="fas fa-chevron-left"></i></button>
                    <span class="plantillas-page-info" id="plantillas-page-info">1 / 1</span>
                    <button class="plantillas-arrow" id="plantillas-next" onclick="cambiarPagPlantillas(1)" title="Siguientes"><i class="fas fa-chevron-right"></i></button>
                </div>

                <!-- Grid de plantillas -->
                <div class="plantillas-grid" id="plantillas-grid"></div>

                <!-- Modal de aplicación -->
                <div id="modal-plantilla" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.7); z-index:99999; align-items:center; justify-content:center; backdrop-filter:blur(4px);" onclick="if(event.target===this)cerrarModalPlantilla()">
                    <div style="background:#1a1a2e; border-radius:22px; padding:24px; max-width:340px; width:90%; position:relative; box-shadow:0 20px 60px rgba(0,0,0,0.5);">
                        <h3 style="color:#fff;font-size:14px;font-weight:900;margin:0 0 6px;"><i class="fas fa-layer-group" style="color:#1abc9c;"></i> Aplicar plantilla</h3>
                        <p id="modal-plantilla-nombre" style="color:#aaa;font-size:11px;font-weight:600;margin:0 0 18px;"></p>
                        <!-- Preview -->
                        <div id="modal-plantilla-preview" style="width:100%;height:120px;border-radius:14px;margin-bottom:16px;border:1px solid rgba(255,255,255,0.1);overflow:hidden;display:flex;align-items:center;justify-content:center;"></div>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <div style="background:rgba(241,196,15,0.12);border:1px solid rgba(241,196,15,0.3);border-radius:10px;padding:10px 12px;font-size:10px;color:rgba(255,255,255,0.75);line-height:1.5;">
                                <strong style="color:#f1c40f;"><i class="fas fa-lightbulb"></i> Consejos:</strong><br>
                                • <strong style="color:#fff;">Doble clic</strong> sobre cualquier texto para editarlo directamente.<br>
                                • <strong style="color:#fff;">Doble clic</strong> en el hueco 📷 <span style="color:#74b9ff;">(borde azul)</span> → te lleva a tus fotos guardadas para elegir cuál colocar.
                            </div>
                            <button onclick="aplicarPlantillaConAviso('reemplazar')" style="background:#1abc9c;color:#fff;border:none;border-radius:12px;padding:12px;font-size:12px;font-weight:900;cursor:pointer;text-transform:uppercase;letter-spacing:0.5px;">
                                <i class="fas fa-sync-alt"></i> Reemplazar lienzo actual
                            </button>
                            <button onclick="aplicarPlantilla('añadir')" style="background:rgba(255,255,255,0.1);color:#fff;border:1px solid rgba(255,255,255,0.2);border-radius:12px;padding:12px;font-size:12px;font-weight:900;cursor:pointer;text-transform:uppercase;letter-spacing:0.5px;">
                                <i class="fas fa-plus"></i> Añadir encima del diseño actual
                            </button>
                            <button onclick="cerrarModalPlantilla()" style="background:transparent;color:#aaa;border:none;padding:8px;font-size:11px;cursor:pointer;font-weight:700;">
                                Cancelar
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- NOTAS DEL PEDIDO -->
            <div class="extras-card tool-card" style="border-left:6px solid #f1c40f;">
                <h3 class="tool-title"><span class="tool-title-icon" style="background:#f1c40f;color:#fff;"><i class="fas fa-sticky-note"></i></span> Notas del pedido</h3>

                <div id="extras-ropa-wrap" style="display:none;"></div>
                <div id="desglose-precio" class="desglose-box" style="display:none;"></div>

                <div class="notas-hints">
                    <div class="notas-hint-title"><i class="fas fa-lightbulb"></i> ¿Qué puedes indicarnos aquí?</div>
                    <div class="notas-hint-lista">
                        <div class="notas-hint-item"><i class="fas fa-text-height" style="color:#3498db;"></i><span><strong>Ajustes de diseño:</strong> "Quiero el texto más grande", "centra la imagen un poco más arriba", "¿podéis eliminar el fondo de la foto?"</span></div>
                        <div class="notas-hint-item"><i class="fas fa-heart" style="color:#e74c3c;"></i><span><strong>Dedicatorias:</strong> "Es un regalo de cumpleaños para mi madre — por favor, envuélvelo si podéis", "Fecha especial: 14 de febrero"</span></div>
                        <div class="notas-hint-item"><i class="fas fa-palette" style="color:#8e44ad;"></i><span><strong>Dudas de color:</strong> "No estoy seguro del color de prenda, ¿el azul marino es muy oscuro?", "¿el rojo es vivo o más anaranjado?"</span></div>
                        <div class="notas-hint-item"><i class="fas fa-ruler" style="color:#27ae60;"></i><span><strong>Talla o ajuste:</strong> "Soy talla M pero llevo ropa holgada, ¿cojo L?", "El destinatario mide 1,85 y pesa 80kg"</span></div>
                        <div class="notas-hint-item"><i class="fas fa-images" style="color:#e67e22;"></i><span><strong>Imagen de mayor calidad:</strong> "Voy a enviaros la foto por email con más resolución — dirección: tu@email.com"</span></div>
                        <div class="notas-hint-item"><i class="fas fa-shipping-fast" style="color:#16a085;"></i><span><strong>Urgencia o fecha límite:</strong> "Lo necesito antes del día 20", "¿hay opción de envío urgente?"</span></div>
                        <div class="notas-hint-item"><i class="fas fa-comment-dots" style="color:#f1c40f;"></i><span><strong>Cualquier otra cosa:</strong> Si algo no cabe en el editor o tienes una idea especial, ¡cuéntanosla aquí sin límite!</span></div>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:8px; margin-bottom:6px; margin-top:4px;">
                    <i class="fas fa-pencil-alt" style="color:#f1c40f; font-size:13px;"></i>
                    <span style="font-size:11px; font-weight:900; color:#2c3e50; text-transform:uppercase; letter-spacing:0.5px;">Escribe aquí tus instrucciones</span>
                    <span style="font-size:10px; color:#aaa; font-weight:600;">(opcional)</span>
                </div>
                <textarea id="notas-extra" class="notas-textarea" placeholder="Ej: quiero el texto más grande, eliminar el fondo de la foto, es un regalo para mi madre..." oninput="this.style.height='auto';this.style.height=this.scrollHeight+'px'"></textarea>
            </div>

            </div><!-- FIN plantillas-notas-col -->

            <!-- TARJETA 5: Compra -->
            <div class="tool-card buy-card">
                <div class="precio-wrap">
                    <span class="precio-label">PRECIO FINAL:</span>
                    <span id="display-price" class="precio-num">26,00 €</span>
                </div>
                <div style="display:flex; flex-direction:column; gap:10px; align-items:flex-end;">
                    <button onclick="abrirPreview()" class="btn-preview btn-preview-pulse">
                        <i class="fas fa-eye"></i> VER MI DISEÑO
                    </button>
                    <div style="font-size:9px;color:#aaa;font-weight:700;text-align:right;line-height:1.4;">👆 Previsualiza antes de añadir al carrito</div>
                    <div class="buy-buttons">
                        <button onclick="downloadDesign()" class="btn-download">
                            <i class="fas fa-download"></i> DESCARGAR
                        </button>
                        <button id="btn-add-cart" onclick="enviarAlCarrito()" class="btn-finish">
                            AÑADIR AL CARRITO <i class="fas fa-shopping-basket"></i>
                        </button>
                    </div>
                </div>
            </div>

        </div><!-- FIN tools-panel -->

        <!-- PANEL CANVAS -->
        <div class="canvas-panel">

            <!-- CONTADOR DE PRECIO ENCIMA DEL LIENZO Y HERRAMIENTAS -->
            <div class="precio-live-wrap" style="margin-bottom:12px;">
                <div class="precio-live-inner">
                    <div class="precio-live-label">
                        <i class="fas fa-tag"></i> Tu precio ahora mismo
                    </div>
                    <div class="precio-live-num" id="precio-live-display">30,00 €</div>
                </div>
                <div id="precio-live-extras" class="precio-live-desglose"></div>
            </div>

            <!-- Botones Delante/Detrás -->
            <div id="view-toggles" style="display:flex; justify-content:center; gap:10px; margin-bottom:12px;">
                <button onclick="cambiarVista('front')" id="btn-vista-front" class="btn-view active">
                    <i class="fas fa-arrow-left"></i> DELANTE
                </button>
                <button onclick="cambiarVista('back')" id="btn-vista-back" class="btn-view">
                    DETRÁS <i class="fas fa-arrow-right"></i>
                </button>
            </div>

            <!-- BLOQUE CENTRADO: toolbar + lienzo -->
            <div class="canvas-center-wrap">

            <!-- BARRA DE HERRAMIENTAS -->
            <div class="pro-toolbar">
                <div class="toolbar-buttons">

                    <!-- Grupo: Historial -->
                    <div class="toolbar-group">
                        <button onclick="undoAction()" class="tool-btn tool-undo" title="Deshacer (Ctrl+Z)">
                            <i class="fas fa-undo"></i>
                            <span class="tool-btn-text">Deshacer</span>
                        </button>
                        <button onclick="redoAction()" class="tool-btn tool-redo" title="Rehacer (Ctrl+Y)">
                            <i class="fas fa-redo"></i>
                            <span class="tool-btn-text">Rehacer</span>
                        </button>
                    </div>

                    <div class="tool-sep"></div>

                    <!-- Grupo: Zona impresión -->
                    <div class="toolbar-group">
                        <button onclick="toggleBoundary()" class="tool-btn tool-boundary" id="btn-boundary" title="Mostrar/ocultar zona de impresión">
                            <i class="fas fa-border-all"></i>
                            <span class="tool-btn-text">Zona</span>
                        </button>
                    </div>

                    <div class="tool-sep"></div>

                    <!-- Grupo: Alineación -->
                    <div class="toolbar-group">
                        <button onclick="centerObj('h')" class="tool-btn" title="Centrar Horizontal">
                            <i class="fas fa-arrows-alt-h"></i>
                            <span class="tool-btn-text">Centro H</span>
                        </button>
                        <button onclick="centerObj('v')" class="tool-btn" title="Centrar Vertical">
                            <i class="fas fa-arrows-alt-v"></i>
                            <span class="tool-btn-text">Centro V</span>
                        </button>
                    </div>

                    <div class="tool-sep"></div>

                    <!-- Grupo: Girar -->
                    <div class="toolbar-group">
                        <button onclick="rotarElemento(-10)" class="tool-btn tool-rotate-l" title="Girar -15°">
                            <i class="fas fa-undo"></i>
                            <span class="tool-btn-text">Girar</span>
                        </button>
                        <button onclick="rotarElemento(10)" class="tool-btn tool-rotate-r" title="Girar +15°">
                            <i class="fas fa-redo"></i>
                            <span class="tool-btn-text">Girar</span>
                        </button>
                    </div>

                    <div class="tool-sep"></div>

                    <!-- Grupo: Restaurar / Duplicar -->
                    <div class="toolbar-group">
                        <button onclick="scaleSelected(0.9)" class="tool-btn" title="Empequeñecer">
                            <i class="fas fa-search-minus"></i>
                            <span class="tool-btn-text">Menor</span>
                        </button>
                        <button onclick="scaleSelected(1.1)" class="tool-btn" title="Agrandar">
                            <i class="fas fa-search-plus"></i>
                            <span class="tool-btn-text">Mayor</span>
                        </button>
                        <button onclick="restaurarTamano()" class="tool-btn tool-restore" title="Restaurar tamaño y rotación">
                            <i class="fas fa-expand-arrows-alt"></i>
                            <span class="tool-btn-text">Reset</span>
                        </button>
                        <button onclick="duplicarElemento()" class="tool-btn tool-duplicate" title="Duplicar elemento (Ctrl+D)">
                            <i class="fas fa-clone"></i>
                            <span class="tool-btn-text">Copiar</span>
                        </button>
                    </div>

                    <div class="tool-sep"></div>

                    <!-- Grupo: Capas -->
                    <div class="toolbar-group">
                        <button onclick="activeCanvas.getActiveObject() && (activeCanvas.bringToFront(activeCanvas.getActiveObject()), activeCanvas.renderAll())" class="tool-btn" title="Traer al frente">
                            <i class="fas fa-layer-group"></i><span class="tool-btn-label">▲</span>
                            <span class="tool-btn-text">Frente</span>
                        </button>
                        <button onclick="changeLayer('up')" class="tool-btn" title="Subir una capa">
                            <i class="fas fa-layer-group"></i><span class="tool-btn-label">+</span>
                            <span class="tool-btn-text">Subir</span>
                        </button>
                        <button onclick="changeLayer('down')" class="tool-btn" title="Bajar una capa">
                            <i class="fas fa-layer-group"></i><span class="tool-btn-label">−</span>
                            <span class="tool-btn-text">Bajar</span>
                        </button>
                        <button onclick="activeCanvas.getActiveObject() && (activeCanvas.sendToBack(activeCanvas.getActiveObject()), activeCanvas.renderAll())" class="tool-btn" title="Enviar al fondo">
                            <i class="fas fa-layer-group"></i><span class="tool-btn-label">▼</span>
                            <span class="tool-btn-text">Fondo</span>
                        </button>
                    </div>

                    <div class="tool-sep"></div>

                    <!-- Grupo: Voltear -->
                    <div class="toolbar-group">
                        <button onclick="flipImage('x')" class="tool-btn" title="Voltear horizontal" style="color:#8e44ad;">
                            <i class="fas fa-exchange-alt"></i>
                            <span class="tool-btn-text">Espejo</span>
                        </button>
                        <button onclick="flipImage('y')" class="tool-btn" title="Voltear vertical" style="color:#8e44ad;">
                            <i class="fas fa-arrows-alt-v"></i>
                            <span class="tool-btn-text">Espejo</span>
                        </button>
                    </div>

                    <div class="tool-sep"></div>

                    <!-- Grupo: Eliminar -->
                    <div class="toolbar-group">
                        <button onclick="deleteSelected()" class="tool-btn tool-del" title="Eliminar elemento (Supr)">
                            <i class="fas fa-trash-alt"></i>
                            <span class="tool-btn-text">Borrar</span>
                        </button>
                        <button onclick="resetCanvas()" class="tool-btn tool-reset" title="Borrar todo el lienzo">
                            <i class="fas fa-sync-alt"></i>
                            <span class="tool-btn-text">Limpiar</span>
                        </button>
                    </div>

                </div>
            </div>

            <div class="lienzo-paralelo-wrap">
                
                <div class="canvas-principal-col">
                <div id="product-container" class="canvas-wrapper" style="position:relative;">
                    <canvas id="tshirt-canvas" width="1200" height="1400"></canvas>
                </div>
                <!-- Botones acción lienzo principal -->
                <div class="main-canvas-tools">
                    <button onclick="setActiveCanvas(canvas, true);" class="mini-btn-text"><i class="fas fa-font"></i> Texto</button>
                    <button onclick="setActiveCanvas(canvas, false); scrollToBiblioteca();" class="mini-btn-upload"><i class="fas fa-image"></i> Imagen</button>
                    <button onclick="abrirModalColorFondo()" class="mini-btn-color"><i class="fas fa-palette"></i> Color</button>
                    <button onclick="deleteSelected()" class="mini-btn-del"><i class="fas fa-trash"></i> Borrar</button>
                </div>

                <!-- Botones Delante/Detrás debajo del lienzo principal -->
                <div id="view-toggles-bottom" style="display:none; justify-content:center; gap:10px; margin-top:10px;">
                    <button onclick="cambiarVista('front')" id="btn-vista-front-bottom" class="btn-view active">
                        <i class="fas fa-arrow-left"></i> DELANTE
                    </button>
                    <button onclick="cambiarVista('back')" id="btn-vista-back-bottom" class="btn-view">
                        DETRÁS <i class="fas fa-arrow-right"></i>
                    </button>
                </div>

                </div>

                <div id="mini-canvas-wrap" class="zonas-extra-col" style="display:none;">

                    <div class="mini-section-title">
                        <i class="fas fa-tshirt"></i> Zonas adicionales — +3€ por zona usada
                    </div>

                    <div class="mini-section-label">🔝 Nuca / Cuello</div>
                    <div class="mini-canvases-row" style="margin-bottom:14px;">
                        <div class="mini-canvas-block" id="mini-block-nuca" style="max-width:100%;">
                            <div class="mini-canvas-label">Etiqueta / Nuca</div>
                            <div class="mini-canvas-inner" style="width:100%; max-width:300px; height:70px;" onclick="setActiveCanvas(miniCanvases['nuca'], false); mostrarAvisoZona(this);">
                                <canvas id="canvas-nuca" width="300" height="70"></canvas>
                                <div class="mini-tap-hint"><i class="fas fa-hand-pointer"></i> Toca para editar esta zona</div>
                            </div>
                            <div class="mini-canvas-tools" style="width:100%; max-width:300px;">
                                <button onclick="setActiveCanvas(miniCanvases['nuca'], true);" class="mini-btn-text"><i class="fas fa-font"></i> Texto</button>
                                <button onclick="setActiveCanvas(miniCanvases['nuca'], false); scrollToBiblioteca();" class="mini-btn-upload"><i class="fas fa-image"></i> Imagen</button>
                                <button onclick="deleteMiniSelected('nuca')" class="mini-btn-del"><i class="fas fa-trash"></i> Borrar</button>
                            </div>
                        </div>
                    </div>

                    <div class="mini-section-label">👕 Mangas</div>
                    <div class="mini-canvases-row">

                        <div class="mini-canvas-block" id="mini-block-manga-izq">
                            <div class="mini-canvas-label">👈 Manga Izq.</div>
                            <div class="mini-canvas-inner" style="width:100%;" onclick="setActiveCanvas(miniCanvases['manga-izq'], false); mostrarAvisoZona(this);">
                                <canvas id="canvas-manga-izq" width="140" height="100"></canvas>
                                <div class="mini-tap-hint"><i class="fas fa-hand-pointer"></i> Toca para editar</div>
                            </div>
                            <div class="mini-canvas-tools" style="width:100%;">
                                <button onclick="setActiveCanvas(miniCanvases['manga-izq'], true);" class="mini-btn-text"><i class="fas fa-font"></i> Texto</button>
                                <button onclick="setActiveCanvas(miniCanvases['manga-izq'], false); scrollToBiblioteca();" class="mini-btn-upload"><i class="fas fa-image"></i> Imagen</button>
                                <button onclick="deleteMiniSelected('manga-izq')" class="mini-btn-del"><i class="fas fa-trash"></i> Borrar</button>
                            </div>
                        </div>

                        <div class="mini-canvas-block" id="mini-block-manga-der">
                            <div class="mini-canvas-label">👉 Manga Der.</div>
                            <div class="mini-canvas-inner" style="width:100%;" onclick="setActiveCanvas(miniCanvases['manga-der'], false); mostrarAvisoZona(this);">
                                <canvas id="canvas-manga-der" width="140" height="100"></canvas>
                                <div class="mini-tap-hint"><i class="fas fa-hand-pointer"></i> Toca para editar</div>
                            </div>
                            <div class="mini-canvas-tools" style="width:100%;">
                                <button onclick="setActiveCanvas(miniCanvases['manga-der'], true);" class="mini-btn-text"><i class="fas fa-font"></i> Texto</button>
                                <button onclick="setActiveCanvas(miniCanvases['manga-der'], false); scrollToBiblioteca();" class="mini-btn-upload"><i class="fas fa-image"></i> Imagen</button>
                                <button onclick="deleteMiniSelected('manga-der')" class="mini-btn-del"><i class="fas fa-trash"></i> Borrar</button>
                            </div>
                        </div>

                    </div>

                </div>
            </div>

            </div><!-- FIN canvas-center-wrap -->


        </div>

    </div>
</div>

<!-- MENÚ CONTEXTUAL DE OBJETO (posición fija, funciona en canvas principal y minis) -->
<div id="ctx-menu" style="display:none;position:fixed;z-index:99999;background:#1a1a2e;border:1px solid rgba(255,255,255,0.15);border-radius:10px;padding:6px;box-shadow:0 6px 24px rgba(0,0,0,0.6);flex-direction:column;gap:3px;min-width:155px;">
    <div id="ctx-menu-inner"></div>
</div>

<!-- MODAL COLOR FONDO MINI LIENZO -->
<div id="modal-mini-color" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:99999; align-items:center; justify-content:center; backdrop-filter:blur(4px);" onclick="if(event.target===this)cerrarModalMiniColor()">
    <div style="background:#1a1a2e; border-radius:22px; padding:24px; max-width:360px; width:90%; position:relative; box-shadow:0 20px 60px rgba(0,0,0,0.5);">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
            <div>
                <h3 style="margin:0; color:#fff; font-weight:900; font-size:1rem; letter-spacing:0.5px;">
                    <i class="fas fa-palette" style="color:#8e44ad;"></i> Color de fondo
                </h3>
                <p id="modal-mini-color-zona" style="margin:4px 0 0; color:#aaa; font-size:11px; font-weight:600;"></p>
            </div>
            <button onclick="cerrarModalMiniColor()" style="background:rgba(255,255,255,0.1); border:none; color:white; width:32px; height:32px; border-radius:50%; cursor:pointer; font-size:14px; display:flex; align-items:center; justify-content:center;" onmouseover="this.style.background='rgba(231,76,60,0.7)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="modal-mini-color-grid" style="display:grid; grid-template-columns:repeat(6,1fr); gap:8px; margin-bottom:16px;"></div>
        <button onclick="cerrarModalMiniColor()" style="width:100%; background:rgba(255,255,255,0.1); color:white; border:1px solid rgba(255,255,255,0.2); padding:11px; border-radius:12px; font-weight:900; font-size:12px; cursor:pointer; text-transform:uppercase; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
            <i class="fas fa-check"></i> CERRAR
        </button>
    </div>
</div>

<!-- MODAL PREVISUALIZACIÓN DEL DISEÑO -->
<div id="modal-preview" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.85); z-index:99999; align-items:center; justify-content:center; backdrop-filter:blur(6px);" onclick="if(event.target===this)cerrarPreview()">
    <div style="background:#1a1a2e; border-radius:25px; padding:20px; max-width:95vw; width:min(700px,95vw); max-height:92vh; overflow-y:auto; position:relative; box-shadow:0 30px 80px rgba(0,0,0,0.5); display:flex; flex-direction:column; align-items:center; gap:16px; box-sizing:border-box;">
        
        <!-- Cabecera -->
        <div style="display:flex; justify-content:space-between; align-items:center; width:100%; gap:30px;">
            <div>
                <h3 style="margin:0; color:white; font-weight:900; font-size:1.1rem; letter-spacing:1px;">
                    <i class="fas fa-eye" style="color:#9b59b6;"></i> PREVISUALIZACIÓN DEL DISEÑO
                </h3>
                <p style="margin:4px 0 0; color:#aaa; font-size:11px; font-weight:600;">Así quedará tu diseño final impreso</p>
            </div>
            <button onclick="cerrarPreview()" style="background:rgba(255,255,255,0.1); border:none; color:white; width:36px; height:36px; border-radius:50%; cursor:pointer; font-size:16px; display:flex; align-items:center; justify-content:center; flex-shrink:0; transition:0.2s;" onmouseover="this.style.background='rgba(231,76,60,0.7)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Imágenes del diseño: delante y detrás lado a lado para ropa -->
        <div id="preview-both-sides" style="display:none; gap:16px; justify-content:center; align-items:flex-start; flex-wrap:wrap; width:100%;">
            <div style="text-align:center;">
                <p style="margin:0 0 8px; color:#74b9ff; font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:1px;"><i class="fas fa-arrow-left"></i> DELANTE</p>
                <div style="background:#fff; border-radius:14px; padding:10px; box-shadow:0 8px 30px rgba(0,0,0,0.4);">
                    <img id="preview-img-front" src="" alt="Delante" style="max-width:min(38vw,240px); max-height:40vh; display:block; border-radius:8px; object-fit:contain;">
                </div>
            </div>
            <div style="text-align:center;">
                <p style="margin:0 0 8px; color:#fd79a8; font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:1px;">DETRÁS <i class="fas fa-arrow-right"></i></p>
                <div style="background:#fff; border-radius:14px; padding:10px; box-shadow:0 8px 30px rgba(0,0,0,0.4);">
                    <img id="preview-img-back" src="" alt="Detrás" style="max-width:min(38vw,240px); max-height:40vh; display:block; border-radius:8px; object-fit:contain;">
                </div>
            </div>
        </div>

        <!-- Imagen única (para productos que no son ropa) -->
        <div id="preview-single" style="background:#fff; border-radius:18px; padding:15px; box-shadow:0 10px 40px rgba(0,0,0,0.4);">
            <img id="preview-img" src="" alt="Previsualización del diseño" style="max-width:min(65vw,500px); max-height:45vh; display:block; border-radius:10px; object-fit:contain;">
        </div>

        <!-- Zonas extra: nuca y mangas (solo ropa) -->
        <div id="preview-zonas-extra" style="display:none; width:100%; max-width:620px; box-sizing:border-box;">
            <p style="margin:0 0 12px; color:#aaa; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:1px; text-align:center; border-top:1px solid rgba(255,255,255,0.1); padding-top:14px;"><i class="fas fa-layer-group"></i> Zonas extra (nuca y mangas)</p>
            <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap; align-items:flex-start;">
                <div id="preview-zona-nuca" style="display:none; text-align:center; flex:1; min-width:160px; max-width:240px;">
                    <p style="margin:0 0 6px; color:#f1c40f; font-size:9px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">🔝 Nuca / Etiqueta</p>
                    <div style="background:#fff; border-radius:10px; padding:8px; box-shadow:0 4px 14px rgba(0,0,0,0.3);">
                        <img id="preview-img-nuca" src="" style="width:100%; max-width:200px; height:auto; border-radius:6px; display:block; object-fit:contain;">
                    </div>
                </div>
                <div id="preview-zona-manga-izq" style="display:none; text-align:center; flex:1; min-width:130px; max-width:180px;">
                    <p style="margin:0 0 6px; color:#74b9ff; font-size:9px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">👈 Manga Izq.</p>
                    <div style="background:#fff; border-radius:10px; padding:8px; box-shadow:0 4px 14px rgba(0,0,0,0.3);">
                        <img id="preview-img-manga-izq" src="" style="width:100%; max-width:160px; height:auto; border-radius:6px; display:block; object-fit:contain;">
                    </div>
                </div>
                <div id="preview-zona-manga-der" style="display:none; text-align:center; flex:1; min-width:130px; max-width:180px;">
                    <p style="margin:0 0 6px; color:#74b9ff; font-size:9px; font-weight:700; text-transform:uppercase; letter-spacing:0.5px;">👉 Manga Der.</p>
                    <div style="background:#fff; border-radius:10px; padding:8px; box-shadow:0 4px 14px rgba(0,0,0,0.3);">
                        <img id="preview-img-manga-der" src="" style="width:100%; max-width:160px; height:auto; border-radius:6px; display:block; object-fit:contain;">
                    </div>
                </div>
            </div>
        </div>

        <!-- Botones de acción -->
        <div style="display:flex; gap:12px; flex-wrap:wrap; justify-content:center;">

            <button onclick="cerrarPreview()" style="background:rgba(255,255,255,0.1); color:white; border:1px solid rgba(255,255,255,0.2); padding:12px 22px; border-radius:12px; font-weight:900; font-size:12px; cursor:pointer; text-transform:uppercase; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.2)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                <i class="fas fa-pencil-alt"></i> SEGUIR EDITANDO
            </button>

            <button onclick="cerrarPreview(); enviarAlCarrito();" style="background:linear-gradient(135deg,#27ae60,#2ecc71); color:white; border:none; padding:12px 28px; border-radius:12px; font-weight:900; font-size:13px; cursor:pointer; text-transform:uppercase; transition:0.2s; box-shadow:0 4px 18px rgba(39,174,96,0.4);" onmouseover="this.style.filter='brightness(1.1)'" onmouseout="this.style.filter='brightness(1)'">
                <i class="fas fa-shopping-basket"></i> AÑADIR AL CARRITO
            </button>
        </div>
    </div>
</div>

<!-- MODAL TALLAS -->
<div id="size-guide-modal" class="custom-modal-overlay" style="display:none;" onclick="if(event.target===this)this.style.display='none'">
    <div class="custom-modal-box">
        <button class="close-modal-btn" onclick="document.getElementById('size-guide-modal').style.display='none'"><i class="fas fa-times"></i></button>

        <!-- Selector de tipo de producto -->
        <div style="display:flex; gap:8px; margin-bottom:15px;">
            <button onclick="showSizeGuide('camiseta')" id="btn-guide-camiseta" style="flex:1; padding:8px 5px; background:#e74c3c; color:white; border:none; border-radius:6px; font-weight:700; cursor:pointer; font-size:12px;">👕 Camiseta</button>
            <button onclick="showSizeGuide('sudadera')" id="btn-guide-sudadera" style="flex:1; padding:8px 5px; background:#ecf0f1; color:#666; border:none; border-radius:6px; font-weight:700; cursor:pointer; font-size:12px;">🧥 Sudadera</button>
        </div>

        <!-- Guía Camiseta -->
        <div id="guide-camiseta-content">
            <h4 style="color:#e74c3c; margin:0 0 5px 0; font-size:14px;">👕 Camiseta Valueweight T</h4>
            <p style="color:#666; font-size:11px; margin:0 0 10px 0;">Ref: 61-036-0 | Fruit of the Loom</p>
            <table class="size-table" style="font-size:11px;">
                <tr><th>Talla</th><th>Ancho</th><th>Largo</th></tr>
                <tr><td>S</td><td>48.5 cm</td><td>69.5 cm</td></tr>
                <tr><td>M</td><td>53.5 cm</td><td>72 cm</td></tr>
                <tr><td>L</td><td>56 cm</td><td>74.5 cm</td></tr>
                <tr><td>XL</td><td>61 cm</td><td>77 cm</td></tr>
                <tr><td>XXL</td><td>66 cm</td><td>78.5 cm</td></tr>
                <tr><td>3XL</td><td>71 cm</td><td>80 cm</td></tr>
                <tr><td>4XL</td><td>76 cm</td><td>81.5 cm</td></tr>
                <tr><td>5XL</td><td>81 cm</td><td>83 cm</td></tr>
            </table>
            <p style="margin:8px 0; font-size:10px; color:#666;">Tolerancia: ±2,5 cm</p>
            <p style="margin:0 0 10px 0; font-size:10px; color:#e74c3c;">4XL-5XL solo Blanco, Negro, Marino, Gris</p>

            <!-- Características Técnicas -->
            <div style="margin-top:12px; border-top:1px solid #eee; padding-top:10px;">
                <p style="margin:0 0 8px 0; font-size:11px; font-weight:700; color:#e74c3c;">📋 Características</p>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:4px; font-size:9px; color:#555;">
                    <div>100% Algodón*</div>
                    <div>160 g/m² (Blanco)</div>
                    <div>165 g/m² (Colores)</div>
                    <div>Cuello Lycra®</div>
                    <div>Corte Unisex</div>
                    <div>Disponible M/Niña</div>
                    <div>Cinta cuello</div>
                    <div>Punto fino</div>
                </div>
                <p style="margin:4px 0 0 0; font-size:8px; color:#888;">*Ceniza 99% | Gris Jaspeado 97% | HD/VF/R6/RX/VH/HP/H1: 50%</p>
            </div>

            <!-- Instrucciones cuidado -->
            <div style="margin-top:10px; padding:8px; background:#fff3cd; border-radius:4px; border-left:3px solid #ffc107;">
                <strong style="color:#856404; font-size:10px; display:block; margin-bottom:8px;">Cuidado:</strong>
                <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-start;">
                    <div style="text-align:center; font-size:9px; color:#856404; width:38px;">
                        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><rect x="3" y="7" width="34" height="26" rx="3" stroke="#856404" stroke-width="2" fill="none"/><text x="20" y="24" text-anchor="middle" font-size="12" font-weight="700" fill="#856404" font-family="sans-serif">40°</text></svg>
                        <div>40°C</div>
                    </div>
                    <div style="text-align:center; font-size:9px; color:#856404; width:38px;">
                        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><polygon points="20,4 36,33 4,33" stroke="#856404" stroke-width="2" fill="none"/><text x="20" y="27" text-anchor="middle" font-size="13" font-weight="700" fill="#856404" font-family="sans-serif">X</text><line x1="5" y1="5" x2="35" y2="35" stroke="#856404" stroke-width="2"/></svg>
                        <div>No lejía</div>
                    </div>
                    <div style="text-align:center; font-size:9px; color:#856404; width:38px;">
                        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="15" stroke="#856404" stroke-width="2" fill="none"/><circle cx="20" cy="20" r="9" stroke="#856404" stroke-width="1.2" fill="none"/></svg>
                        <div>Sí secadora</div>
                    </div>
                    <div style="text-align:center; font-size:9px; color:#856404; width:38px;">
                        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><path d="M6 26 Q6 18 20 18 L34 18 L34 26 Z" stroke="#856404" stroke-width="2" fill="none"/><rect x="17" y="14" width="6" height="5" rx="1" stroke="#856404" stroke-width="1.2" fill="none"/></svg>
                        <div>Se puede planchar</div>
                    </div>
                    <div style="text-align:center; font-size:9px; color:#856404; width:38px;">
                        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="15" stroke="#856404" stroke-width="2" fill="none"/><text x="20" y="25" text-anchor="middle" font-size="13" font-weight="700" fill="#856404" font-family="sans-serif">P</text><line x1="5" y1="5" x2="35" y2="35" stroke="#856404" stroke-width="2"/></svg>
                        <div>No en seco</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Guía Sudadera -->
        <div id="guide-sudadera-content" style="display:none;">
            <h4 style="color:#8e44ad; margin:0 0 5px 0; font-size:14px;">🧥 Sudadera Clásica Capucha</h4>
            <p style="color:#666; font-size:11px; margin:0 0 10px 0;">Ref: 62-208-0 | Fruit of the Loom</p>
            <table class="size-table" style="font-size:11px;">
                <tr><th>Talla</th><th>Ancho</th><th>Largo</th></tr>
                <tr><td>S</td><td>51 cm</td><td>67 cm</td></tr>
                <tr><td>M</td><td>56 cm</td><td>70 cm</td></tr>
                <tr><td>L</td><td>61 cm</td><td>73 cm</td></tr>
                <tr><td>XL</td><td>63.5 cm</td><td>76 cm</td></tr>
                <tr><td>XXL</td><td>68.5 cm</td><td>79 cm</td></tr>
            </table>
            <p style="margin:8px 0 0 0; font-size:10px; color:#666;">Tolerancia: ±2,5 cm</p>

            <!-- Características Técnicas -->
            <div style="margin-top:12px; border-top:1px solid #eee; padding-top:10px;">
                <p style="margin:0 0 8px 0; font-size:11px; font-weight:700; color:#8e44ad;">📋 Características</p>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:4px; font-size:9px; color:#555;">
                    <div>80% Algodón*</div>
                    <div>260 g/m² (Blanco/Gris)</div>
                    <div>280 g/m² (Colores)</div>
                    <div>Capucha doble</div>
                    <div>Cordón plano</div>
                    <div>Bolsillo canguro</div>
                    <div>Puños Lycra®</div>
                    <div>Disponible M/Niño</div>
                </div>
                <p style="margin:4px 0 0 0; font-size:8px; color:#888;">*HD/R6/RX/VF/VH: 60% Algodón</p>
            </div>

            <!-- Instrucciones cuidado -->
            <div style="margin-top:10px; padding:8px; background:#fff3cd; border-radius:4px; border-left:3px solid #ffc107;">
                <strong style="color:#856404; font-size:10px; display:block; margin-bottom:8px;">Cuidado:</strong>
                <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:flex-start;">
                    <div style="text-align:center; font-size:9px; color:#856404; width:38px;">
                        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><rect x="3" y="7" width="34" height="26" rx="3" stroke="#856404" stroke-width="2" fill="none"/><text x="20" y="24" text-anchor="middle" font-size="12" font-weight="700" fill="#856404" font-family="sans-serif">40°</text></svg>
                        <div>40°C</div>
                    </div>
                    <div style="text-align:center; font-size:9px; color:#856404; width:38px;">
                        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><polygon points="20,4 36,33 4,33" stroke="#856404" stroke-width="2" fill="none"/><text x="20" y="27" text-anchor="middle" font-size="13" font-weight="700" fill="#856404" font-family="sans-serif">X</text><line x1="5" y1="5" x2="35" y2="35" stroke="#856404" stroke-width="2"/></svg>
                        <div>No lejía</div>
                    </div>
                    <div style="text-align:center; font-size:9px; color:#856404; width:38px;">
                        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="15" stroke="#856404" stroke-width="2" fill="none"/><circle cx="20" cy="20" r="9" stroke="#856404" stroke-width="1.2" fill="none"/><line x1="5" y1="5" x2="35" y2="35" stroke="#856404" stroke-width="2"/></svg>
                        <div>No secadora</div>
                    </div>
                    <div style="text-align:center; font-size:9px; color:#856404; width:38px;">
                        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><path d="M6 26 Q6 18 20 18 L34 18 L34 26 Z" stroke="#856404" stroke-width="2" fill="none"/><rect x="17" y="14" width="6" height="5" rx="1" stroke="#856404" stroke-width="1.2" fill="none"/></svg>
                        <div>Se puede planchar</div>
                    </div>
                    <div style="text-align:center; font-size:9px; color:#856404; width:38px;">
                        <svg width="28" height="28" viewBox="0 0 40 40" fill="none"><circle cx="20" cy="20" r="15" stroke="#856404" stroke-width="2" fill="none"/><text x="20" y="25" text-anchor="middle" font-size="13" font-weight="700" fill="#856404" font-family="sans-serif">P</text><line x1="5" y1="5" x2="35" y2="35" stroke="#856404" stroke-width="2"/></svg>
                        <div>No en seco</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showSizeGuide(type) {
    document.getElementById('guide-camiseta-content').style.display = type === 'camiseta' ? 'block' : 'none';
    document.getElementById('guide-sudadera-content').style.display = type === 'sudadera' ? 'block' : 'none';
    document.getElementById('btn-guide-camiseta').style.background = type === 'camiseta' ? '#e74c3c' : '#ecf0f1';
    document.getElementById('btn-guide-camiseta').style.color = type === 'camiseta' ? 'white' : '#666';
    document.getElementById('btn-guide-sudadera').style.background = type === 'sudadera' ? '#8e44ad' : '#ecf0f1';
    document.getElementById('btn-guide-sudadera').style.color = type === 'sudadera' ? 'white' : '#666';
}
</script>

<script>
window.camigloboConfig = {
    csrfToken: <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>,
    recursoAutoParaCargar: <?php echo json_encode($recurso_auto_load); ?>,
    editDiseno: <?php echo $edit_diseno ? json_encode($edit_diseno) : 'null'; ?>
};
</script>
<!-- ?v= : cambiar la fecha al subir un personalizar.js nuevo (Hostinger lo guarda 7 días en la caché del navegador) -->
<script src="/js/personalizar.js?v=20261101"></script>

<link rel="stylesheet" href="/css/personalizar.css">


<!-- ── MODAL DE CONFIRMACIÓN CUSTOM ── -->
<div id="cg-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="cg-modal-title">
    <div id="cg-modal-box">
        <div id="cg-modal-icon"><i id="cg-modal-icon-i"></i></div>
        <div id="cg-modal-title"></div>
        <div id="cg-modal-msg"></div>
        <div id="cg-modal-actions">
            <button class="cgm-btn cgm-btn-cancel" id="cgm-cancel">Cancelar</button>
            <button class="cgm-btn cgm-btn-confirm" id="cgm-confirm">Confirmar</button>
        </div>
    </div>
</div>

<script>
/**
 * cgConfirm(opciones) → Promise<boolean>
 * Sustituye al confirm() nativo con un modal bonito.
 *
 * opciones = {
 *   titulo:   string,
 *   mensaje:  string,
 *   confirmar: string,   // texto botón OK  (default "Confirmar")
 *   cancelar:  string,   // texto botón NO  (default "Cancelar")
 *   tipo:     'warn' | 'trash' | 'info'   (default 'warn')
 *   colorBtn: 'red' | 'blue'             (default 'red')
 * }
 */
function cgConfirm({ titulo = '', mensaje = '', confirmar = 'Confirmar', cancelar = 'Cancelar', tipo = 'warn', colorBtn = 'red' } = {}) {
    return new Promise(function(resolve) {
        const overlay  = document.getElementById('cg-modal-overlay');
        const iconEl   = document.getElementById('cg-modal-icon');
        const iconI    = document.getElementById('cg-modal-icon-i');
        const titleEl  = document.getElementById('cg-modal-title');
        const msgEl    = document.getElementById('cg-modal-msg');
        const btnOk    = document.getElementById('cgm-confirm');
        const btnNo    = document.getElementById('cgm-cancel');

        // Icono
        const iconos = { warn: 'fas fa-exclamation-triangle', trash: 'fas fa-trash-alt', info: 'fas fa-eye' };
        iconEl.className = 'cg-modal-icon ' + tipo;
        iconEl.style.cssText = tipo === 'info'
            ? 'width:52px;height:52px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:20px;background:rgba(52,152,219,0.1);color:#3498db;'
            : 'width:52px;height:52px;border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:20px;background:rgba(231,76,60,0.1);color:#e74c3c;';
        iconI.className = iconos[tipo] || iconos.warn;

        titleEl.textContent = titulo;
        msgEl.textContent   = mensaje;
        btnOk.textContent   = confirmar;
        btnNo.textContent   = cancelar;

        // Color botón confirmar
        btnOk.className = 'cgm-btn cgm-btn-confirm' + (colorBtn === 'blue' ? ' blue' : '');

        overlay.classList.add('active');
        btnNo.focus();

        function cleanup(result) {
            overlay.classList.remove('active');
            btnOk.removeEventListener('click', onOk);
            btnNo.removeEventListener('click', onNo);
            overlay.removeEventListener('click', onOverlay);
            document.removeEventListener('keydown', onKey);
            resolve(result);
        }
        function onOk()      { cleanup(true);  }
        function onNo()      { cleanup(false); }
        function onOverlay(e){ if (e.target === overlay) cleanup(false); }
        function onKey(e)    { if (e.key === 'Escape') cleanup(false); if (e.key === 'Enter') cleanup(true); }

        btnOk.addEventListener('click', onOk);
        btnNo.addEventListener('click', onNo);
        overlay.addEventListener('click', onOverlay);
        document.addEventListener('keydown', onKey);
    });
}
</script>

<!-- BOTÓN FLOTANTE "VER LIENZO" — solo móvil -->
<button id="btn-ver-lienzo" onclick="scrollAlLienzo()" aria-label="Ver lienzo">
    <i class="fas fa-pencil-alt"></i>
    <span>✏️ Editando: Delante</span>
</button>
<?php include dirname(__DIR__, 4) . '/resources/views/layouts/footer.php'; ?>
