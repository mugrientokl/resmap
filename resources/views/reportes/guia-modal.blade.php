<dialog id="guia-modal" class="documento-modal documento-modal-ancho" aria-labelledby="guia-titulo">
    <form id="guia-form" class="documento-form">
        <div class="documento-modal-heading"><h2 id="guia-titulo">Emitir guía de despacho interna</h2><button type="button" data-guia-cerrar class="documento-cerrar" aria-label="Cerrar">×</button></div>
        <p>Documento interno no tributario. Solo las guías de venta descuentan stock.</p>
        <div id="guia-error" role="alert" class="documento-error" hidden></div>
        <div class="documento-grid">
            <div class="documento-wide"><label for="guia-traslado">Tipo de traslado *</label><select id="guia-traslado" name="tipo_traslado" required><option value="">Seleccionar</option>@foreach($traslados as $valor => $descripcion)<option value="{{ $valor }}">{{ $descripcion }}</option>@endforeach</select></div>
            <div><label for="guia-rut">RUT *</label><div class="documento-inline"><input id="guia-rut" name="rut" data-rut required maxlength="12" placeholder="12.345.678-5"><button type="button" id="guia-buscar-cliente" class="documento-btn">Buscar</button></div></div>
            <div><label for="guia-nombre">Razón social *</label><input id="guia-nombre" name="nombre" required maxlength="50" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras placeholder="Razón social"></div>
            <div><label for="guia-giro">Giro *</label><input id="guia-giro" name="giro" required maxlength="100" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras placeholder="Ej.: comercio de repuestos"></div>
            <div><label for="guia-contacto">Atención / contacto *</label><input id="guia-contacto" name="contacto" required maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras placeholder="Nombre de la persona responsable"></div>
            <div><label for="guia-cargo">Cargo o área <span>(opcional)</span></label><input id="guia-cargo" name="cargo" maxlength="25" pattern="{{ \App\Support\TextoPersona::PATRON_HTML }}" data-solo-letras></div>
            <div><label for="guia-correo">Correo electrónico *</label><input id="guia-correo" name="correo" type="email" required maxlength="255" pattern="{{ \App\Rules\CorreoConDominio::PATRON }}" placeholder="Correo"></div>
            <div><label for="guia-telefono">Teléfono *</label><div class="documento-telefono"><span>🇨🇱 +56</span><input id="guia-telefono" name="telefono" required pattern="[2-9][0-9]{8}" maxlength="9" inputmode="numeric" placeholder="912345678"></div></div>
            <div class="documento-wide"><label for="guia-direccion">Dirección <span>(opcional)</span></label><input id="guia-direccion" name="direccion" maxlength="255"></div>
            <div><label for="guia-region">Región *</label><select id="guia-region" name="region" required></select></div>
            <div><label for="guia-comuna">Comuna *</label><select id="guia-comuna" name="comuna" required></select></div>
            <div><label for="guia-ciudad">Ciudad *</label><select id="guia-ciudad" name="ciudad" required></select></div>
            <div><label for="guia-acteco">Giro del emisor y ACTECO *</label><select id="guia-acteco" name="acteco_emisor" required><option value="">Seleccionar</option>@foreach($actividadesGuia as $codigo => $actividad)<option value="{{ $codigo }}">{{ $actividad }} · {{ $codigo }}</option>@endforeach</select></div>
            <div><label for="guia-venta">Tipo de venta *</label><select id="guia-venta" name="tipo_venta" required><option value="del_giro">Del giro</option></select></div>
            <div><label for="guia-compra">Tipo de compra *</label><select id="guia-compra" name="tipo_compra" required><option value="del_giro">Del giro</option></select></div>
            <div><label for="guia-pago">Forma de pago *</label><select id="guia-pago" name="forma_pago" required><option>Contado</option><option>Crédito</option></select></div>
            <div><label for="guia-oc">N.º orden de compra <span>(opcional)</span></label><input id="guia-oc" name="numero_oc" maxlength="20" pattern="[A-Za-z0-9]{1,20}"></div>
        </div>
        <section class="guia-productos-seccion" aria-labelledby="guia-productos-titulo">
            <h3 id="guia-productos-titulo" class="font-bold text-[#721d18]">Productos de la guía</h3>
            <div><label for="guia-buscar-producto">Buscar productos *</label><input id="guia-buscar-producto" type="search" autocomplete="off" placeholder="Nombre o código"></div>
            <div id="guia-resultados" class="space-y-1"></div>
            <div id="guia-productos" class="space-y-2" aria-live="polite"></div>
        </section>
        <div class="documento-acciones"><button type="button" data-guia-cerrar class="documento-btn">Cancelar</button><button type="submit" class="documento-btn">Emitir y descargar</button></div>
    </form>
</dialog>
<script src="{{ asset('js/rut.js') }}"></script>
<script src="{{ asset('js/chile-location.js') }}"></script>
<script>
(() => {
    const dialog = document.getElementById('guia-modal'), form = document.getElementById('guia-form');
    const error = document.getElementById('guia-error'), input = document.getElementById('guia-buscar-producto');
    const resultados = document.getElementById('guia-resultados'), lista = document.getElementById('guia-productos');
    const zonas = @json($zonasGuia), items = new Map();
    const region = form.elements.region, comuna = form.elements.comuna, ciudad = form.elements.ciudad;
    let clave = resmapDocumentoUuid(), timer, secuencia = 0;
    const opciones = (select, valores, seleccionado = '') => {
        const unicos = [...new Set(valores)].sort((a, b) => a.localeCompare(b, 'es'));
        const bloqueada = zonas.length === 1;
        select.replaceChildren();
        if (!bloqueada) select.add(new Option('Seleccionar', ''));
        unicos.forEach(valor => select.add(new Option(valor, valor, false, valor === seleccionado || bloqueada)));
        select.disabled = bloqueada || unicos.length === 0;
        select.dataset.zonaBloqueada = String(bloqueada);
        select.dispatchEvent(new Event('change'));
    };
    const cargarZona = (inicial = {}) => {
        opciones(region, zonas.map(z => z.region), inicial.region);
        opciones(comuna, zonas.filter(z => z.region === region.value).map(z => z.comuna), inicial.comuna);
        opciones(ciudad, zonas.filter(z => z.region === region.value && z.comuna === comuna.value).map(z => z.ciudad), inicial.ciudad);
    };
    region.addEventListener('change', () => { opciones(comuna, zonas.filter(z => z.region === region.value).map(z => z.comuna)); });
    comuna.addEventListener('change', () => opciones(ciudad, zonas.filter(z => z.region === region.value && z.comuna === comuna.value).map(z => z.ciudad)));
    cargarZona();
    form.elements.telefono.addEventListener('input', () => { form.elements.telefono.value = form.elements.telefono.value.replace(/\D/g, '').slice(0, 9); });
    form.elements.telefono.addEventListener('paste', event => {
        const nacional = window.telefonoNacionalChile(event.clipboardData.getData('text'));
        if (/^[2-9]\d{8}$/.test(nacional)) { event.preventDefault(); form.elements.telefono.value = nacional; }
    });
    document.getElementById('abrir-guia').addEventListener('click', () => dialog.showModal());
    dialog.querySelectorAll('[data-guia-cerrar]').forEach(b => b.addEventListener('click', () => dialog.close()));
    document.getElementById('guia-buscar-cliente').addEventListener('click', async () => {
        error.hidden = true;
        try {
            const rut = form.elements.rut.value;
            const url = new URL(@json(route('guias.cliente')), location.href); url.searchParams.set('rut', rut);
            const datos = await resmapDocumentoFetch(url);
            if (rut !== form.elements.rut.value) return;
            if (!datos.encontrado) throw new Error('Cliente no encontrado. Completa sus datos para registrarlo.');
            ['giro', 'contacto', 'correo', 'direccion'].forEach(campo => { form.elements[campo].value = datos.cliente[campo] || ''; });
            form.elements.nombre.value = datos.cliente.razon_social || datos.cliente.nombre || '';
            form.elements.telefono.value = window.telefonoNacionalChile(datos.cliente.telefono);
            cargarZona(datos.cliente);
        } catch (e) { error.textContent = e.message; error.hidden = false; }
    });
    function dibujar() {
        lista.replaceChildren();
        items.forEach((item, id) => {
            const fila = document.createElement('div'); fila.className = 'guia-productos-fila';
            const nombre = document.createElement('div'); nombre.className = 'guia-productos-nombre';
            const titulo = document.createElement('strong'); titulo.textContent = item.nombre;
            const detalle = document.createElement('span'); detalle.textContent = `${item.codigo} · $${new Intl.NumberFormat('es-CL').format(item.precio)}`;
            nombre.append(titulo, detalle);
            const campo = document.createElement('div');
            const etiqueta = document.createElement('label'); etiqueta.textContent = 'Cantidad'; etiqueta.htmlFor = `guia-cantidad-${id}`;
            const cantidad = document.createElement('input'); cantidad.id = etiqueta.htmlFor; cantidad.type = 'text'; cantidad.inputMode = 'numeric'; cantidad.pattern = '0*[1-9][0-9]*'; cantidad.maxLength = 4; cantidad.required = true; cantidad.value = item.cantidad; cantidad.setAttribute('aria-label', `Cantidad de ${item.nombre}`); cantidad.title = 'Ingresa una cantidad entre 1 y 9999.';
            cantidad.addEventListener('input', () => { cantidad.value = cantidad.value.replace(/[^0-9]/g, '').slice(0, 4); item.cantidad = cantidad.value; });
            const controles = document.createElement('div'); controles.className = 'guia-cantidad-controles';
            const botonCantidad = (texto, cambio, accion) => {
                const boton = document.createElement('button'); boton.type = 'button'; boton.textContent = texto; boton.setAttribute('aria-label', `${accion} cantidad de ${item.nombre}`);
                boton.addEventListener('click', () => {
                    cantidad.value = String(Math.max(1, Math.min(9999, (Number(cantidad.value) || 0) + cambio)));
                    cantidad.dispatchEvent(new Event('input'));
                });
                return boton;
            };
            controles.append(botonCantidad('−', -1, 'Disminuir'), cantidad, botonCantidad('+', 1, 'Aumentar'));
            campo.append(etiqueta, controles);
            const quitar = document.createElement('button'); quitar.type = 'button'; quitar.className = 'guia-productos-quitar'; quitar.setAttribute('aria-label', `Quitar ${item.nombre}`); quitar.title = 'Quitar producto'; quitar.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v6m4-6v6" stroke-linecap="round" stroke-linejoin="round"/></svg>'; quitar.addEventListener('click', () => { items.delete(id); dibujar(); });
            fila.append(nombre, campo, quitar); lista.append(fila);
        });
    }
    input.addEventListener('input', () => {
        clearTimeout(timer); const buscar = input.value.trim(), actual = ++secuencia;
        resultados.replaceChildren(); if (!buscar) return;
        timer = setTimeout(async () => {
            try {
                const url = new URL(@json(route('guias.productos')), location.href); url.searchParams.set('buscar', buscar);
                const respuesta = await fetch(url, {headers: {'Accept': 'application/json'}});
                if (!respuesta.ok) throw new Error('No fue posible buscar productos.');
                const productos = await respuesta.json(); if (actual !== secuencia) return;
                productos.forEach(producto => {
                    const boton = document.createElement('button'); boton.type = 'button'; boton.className = 'block w-full rounded border p-2 text-left';
                    boton.textContent = `${producto.nombre} · ${producto.codigo} · Disponible: ${producto.stock}`;
                    boton.addEventListener('click', () => { if (!items.has(producto.id_producto)) items.set(producto.id_producto, {...producto, cantidad: 1}); dibujar(); resultados.replaceChildren(); input.value = ''; ++secuencia; });
                    resultados.append(boton);
                });
            } catch (e) { error.textContent = e.message; error.hidden = false; }
        }, 250);
    });
    form.addEventListener('submit', async event => {
        event.preventDefault(); error.hidden = true;
        if (!items.size) { error.textContent = 'Agrega al menos un producto.'; error.hidden = false; return; }
        const boton = form.querySelector('[type=submit]'); boton.disabled = true;
        try {
            const datos = Object.fromEntries(new FormData(form)); datos.clave_idempotencia = clave;
            datos.razon_social = datos.nombre;
            datos.telefono = '+56' + datos.telefono;
            [region, comuna, ciudad].forEach(select => { datos[select.name] = select.value; });
            datos.detalles = [...items.entries()].map(([id_producto, item]) => ({id_producto, cantidad: Number(item.cantidad)}));
            const respuesta = await fetch(@json(route('guias.emitir')), {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())}, body: JSON.stringify(datos)});
            const contenido = await respuesta.json();
            if (!respuesta.ok) throw new Error(Object.values(contenido.errors || {}).flat().join(' ') || contenido.message || 'No se pudo emitir la guía.');
            dialog.close(); window.location.assign(contenido.pdf); form.reset(); cargarZona(); items.clear(); dibujar(); clave = resmapDocumentoUuid();
            document.getElementById('guia-aviso').hidden = false;
        } catch (e) { error.textContent = e.message; error.hidden = false; } finally { boton.disabled = false; }
    });
})();
</script>
