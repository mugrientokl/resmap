document.addEventListener('input', event => {
    const campo = event.target.closest('[data-solo-letras]');
    if (!campo) return;

    const limpio = campo.value.replace(/[^\p{L} ]/gu, '').replace(/ {2,}/g, ' ');
    if (campo.value !== limpio) campo.value = limpio;
});

document.addEventListener('click', event => {
    const etiqueta = event.target.closest('label');
    if (!etiqueta || event.target.closest('select, button, input, textarea, a')) return;

    const select = etiqueta.control instanceof HTMLSelectElement
        ? etiqueta.control
        : etiqueta.querySelector('select');
    if (!select) return;

    event.preventDefault();
});

document.addEventListener('change', event => {
    if (!event.target.matches('[name="tipo_cliente"], [name="tipo_cliente_venta"], [name="tipo_cliente_servicio"], #tipo_documento, #tipo_documento_resumen')) {
        return;
    }

    document.querySelectorAll('[data-nombre-persona-empresa]').forEach(campo => {
        const formulario = campo.closest('form') || document;
        const tipoCliente = formulario.querySelector('input[name="tipo_cliente"]:checked, input[name="tipo_cliente_venta"]:checked, input[name="tipo_cliente_servicio"]:checked')?.value;
        const documento = formulario.querySelector('#tipo_documento, #tipo_documento_resumen')?.value;
        const esEmpresa = tipoCliente === 'Empresa' || documento === 'Factura Electrónica';
        campo.maxLength = esEmpresa ? 50 : 25;
    });
});
