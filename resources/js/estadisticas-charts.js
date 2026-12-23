const FALLBACK_PALETTE = [
    '#60a5fa',
    '#1CD6CE',
    '#a855f7',
    '#FEDB39',
    '#4ade80',
    '#f472b6',
    '#fb923c',
    '#818cf8',
];

function initFiltroMes() {
    const inputFiltroMes = document.getElementById('input-filtro-mes');
    const btnFiltroMes = document.getElementById('btn-filtro-mes');

    if (!inputFiltroMes) {
        return true;
    }

    const ahora = new Date();
    const anioMinimo = Number(inputFiltroMes.dataset.anioMinimo || 2026);
    const anioMaximo = Math.max(ahora.getFullYear(), Number(inputFiltroMes.dataset.anioMaximo || ahora.getFullYear()));
    const mesServidor = inputFiltroMes.dataset.mesServidor || '';
    const baseUrl = inputFiltroMes.dataset.baseUrl || window.location.pathname;

    inputFiltroMes.max = `${anioMaximo}-12`;

    const urlParams = new URLSearchParams(window.location.search);
    if (!urlParams.has('mes') && ahora.getFullYear() >= anioMinimo) {
        const mesDispositivo = `${ahora.getFullYear()}-${String(ahora.getMonth() + 1).padStart(2, '0')}`;
        if (mesServidor && mesDispositivo !== mesServidor) {
            urlParams.set('mes', mesDispositivo);
            window.location.replace(`${window.location.pathname}?${urlParams.toString()}`);
            return false;
        }
    }

    const abrirPicker = () => {
        if (inputFiltroMes.showPicker) {
            try {
                inputFiltroMes.showPicker();
            } catch (_) { }
        }
    };

    if (btnFiltroMes) {
        btnFiltroMes.addEventListener('click', abrirPicker);
    }

    inputFiltroMes.addEventListener('click', abrirPicker);

    inputFiltroMes.addEventListener('change', () => {
        const val = inputFiltroMes.value;
        if (!val) {
            return;
        }
        if (inputFiltroMes.min && val < inputFiltroMes.min) {
            return;
        }
        if (inputFiltroMes.max && val > inputFiltroMes.max) {
            return;
        }
        const sep = baseUrl.includes('?') ? '&' : '?';
        window.location.href = `${baseUrl}${sep}mes=${encodeURIComponent(val)}`;
    });

    return true;
}

function buildChartConfig(chartType, chartLabel, labels, valores, colores, totalMes) {
    const esCircular = chartType === 'pie' || chartType === 'doughnut';
    const baseOptions = {
        responsive: true,
        maintainAspectRatio: false,
        devicePixelRatio: Math.min(window.devicePixelRatio || 1, 2),
        animation: { duration: 500 },
    };

    if (esCircular) {
        return {
            type: chartType,
            data: {
                labels,
                datasets: [{
                    label: chartLabel,
                    data: valores,
                    backgroundColor: colores.map((hex) => `${hex}cc`),
                    borderColor: 'rgba(15, 23, 42, 0.8)',
                    borderWidth: 2,
                }],
            },
            options: {
                ...baseOptions,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: 'rgba(255, 255, 255, 0.85)',
                            usePointStyle: true,
                            padding: 16,
                        },
                    },
                    tooltip: {
                        callbacks: {
                            label(ctx) {
                                const valor = Number(ctx.parsed ?? 0);
                                const pct = totalMes > 0 ? ((valor / totalMes) * 100).toFixed(1) : '0.0';
                                return `${ctx.label}: ${valor} (${pct}%)`;
                            },
                        },
                    },
                },
            },
        };
    }

    return {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: chartLabel,
                data: valores,
                backgroundColor: colores.map((hex) => `${hex}73`),
                borderColor: colores,
                borderWidth: 1.5,
                borderRadius: 6,
            }],
        },
        options: {
            ...baseOptions,
            indexAxis: 'y',
            plugins: {
                legend: {
                    display: false,
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0,
                        color: 'rgba(255, 255, 255, 0.75)',
                    },
                    grid: {
                        color: 'rgba(255, 255, 255, 0.08)',
                    },
                },
                y: {
                    ticks: {
                        color: 'rgba(255, 255, 255, 0.9)',
                    },
                    grid: {
                        display: false,
                    },
                },
            },
        },
    };
}

function initModalInformeMensual() {
    const modal = document.getElementById('modalInformeMensual');
    const btnAbrir = document.getElementById('btn-abrir-modal-informe-tickets');
    const btnCerrar = document.getElementById('btn-cerrar-modal-informe');
    const form = document.getElementById('form-informe-mensual');
    const selectMes = document.getElementById('informe_mes_num');
    const selectAnio = document.getElementById('informe_anio');
    const inputMes = document.getElementById('informe_mes');
    const resumen = document.getElementById('resumen-informe-mensual');
    const bloqueNota = document.getElementById('bloque-nota-asignados');
    const mensajeNota = document.getElementById('mensaje-nota-asignados');
    const textareaNota = document.getElementById('informe_nota');
    const btnSubmit = document.getElementById('btn-descargar-informe-mensual');

    if (!modal || !btnAbrir || !form || !selectMes || !selectAnio || !inputMes || !btnSubmit) {
        return;
    }

    const urlDatos = modal.dataset.urlDatos;
    let controlador = null;
    let cargando = false;

    const actualizarEstadoBoton = (deshabilitado, texto) => {
        btnSubmit.disabled = deshabilitado;
        btnSubmit.classList.toggle('opacity-50', deshabilitado);
        btnSubmit.classList.toggle('cursor-not-allowed', deshabilitado);
        btnSubmit.textContent = texto;
    };

    const ocultarNota = () => {
        bloqueNota?.classList.add('hidden');
        if (textareaNota) {
            textareaNota.disabled = true;
            textareaNota.required = false;
            textareaNota.value = '';
            textareaNota.setCustomValidity('');
        }
    };

    const verificarMesSeleccionado = async () => {
        const mesValor = `${selectAnio.value}-${selectMes.value}`;
        inputMes.value = mesValor;

        controlador?.abort();
        controlador = new AbortController();
        cargando = true;

        if (resumen) {
            resumen.textContent = 'Verificando tickets del mes seleccionado...';
        }
        actualizarEstadoBoton(true, 'Verificando...');

        try {
            const sep = urlDatos.includes('?') ? '&' : '?';
            const res = await fetch(`${urlDatos}${sep}mes=${encodeURIComponent(mesValor)}`, {
                headers: { Accept: 'application/json' },
                signal: controlador.signal,
            });
            if (!res.ok) {
                throw new Error('HTTP error');
            }

            const datos = await res.json();
            const cerrados = Number(datos.cerrados ?? 0);
            const asignados = Number(datos.asignados ?? 0);
            const total = cerrados + asignados;

            if (resumen) {
                resumen.textContent = `Completados: ${cerrados} · Asignados sin completar: ${asignados} · Total: ${total}`;
            }

            if (asignados > 0) {
                const etiqueta = asignados === 1
                    ? 'Existe 1 ticket asignado sin cerrar en este mes.'
                    : `Existen ${asignados} tickets asignados sin cerrar en este mes.`;
                if (mensajeNota) {
                    mensajeNota.textContent = `${etiqueta} Escriba una nota explicando el motivo antes de generar el informe.`;
                }
                bloqueNota?.classList.remove('hidden');
                if (textareaNota) {
                    textareaNota.disabled = false;
                    textareaNota.required = true;
                }
            } else {
                ocultarNota();
            }

            cargando = false;
            actualizarEstadoBoton(false, 'Descargar Informe');
        } catch (error) {
            if (error?.name === 'AbortError') {
                return;
            }
            cargando = false;
            if (resumen) {
                resumen.textContent = 'No se pudo verificar el resumen previo. Puede intentar descargar el informe.';
            }
            actualizarEstadoBoton(false, 'Descargar Informe');
        }
    };

    const cerrarModal = () => {
        controlador?.abort();
        modal.classList.add('hidden');
    };

    btnAbrir.addEventListener('click', () => {
        modal.classList.remove('hidden');
        verificarMesSeleccionado();
    });

    btnCerrar?.addEventListener('click', cerrarModal);

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            cerrarModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            cerrarModal();
        }
    });

    selectMes.addEventListener('change', verificarMesSeleccionado);
    selectAnio.addEventListener('change', verificarMesSeleccionado);

    textareaNota?.addEventListener('input', () => {
        textareaNota.setCustomValidity('');
    });

    form.addEventListener('submit', (e) => {
        if (cargando) {
            e.preventDefault();
            return;
        }

        inputMes.value = `${selectAnio.value}-${selectMes.value}`;

        if (textareaNota && textareaNota.required && textareaNota.value.trim() === '') {
            e.preventDefault();
            textareaNota.setCustomValidity('Debe escribir una nota explicando el motivo de los tickets asignados sin cerrar.');
            textareaNota.reportValidity();
            return;
        }

        actualizarEstadoBoton(true, 'Generando PDF...');
        setTimeout(() => {
            cerrarModal();
            actualizarEstadoBoton(false, 'Descargar Informe');
        }, 1200);
    });
}

export function initEstadisticasPage() {
    initModalInformeMensual();

    if (!initFiltroMes()) {
        return;
    }

    const canvas = document.getElementById('grafico-estadisticas');
    const contenedorGrafico = document.getElementById('contenedor-grafico');
    const mensajeSinDatos = document.getElementById('mensaje-sin-datos');

    if (!canvas || typeof window.Chart === 'undefined' || !canvas.dataset.chartData) {
        return;
    }

    const chartType = canvas.dataset.chartType || 'bar';
    const chartLabel = canvas.dataset.chartLabel || 'Total';

    try {
        const datos = JSON.parse(canvas.dataset.chartData);
        const labels = Array.isArray(datos.labels) ? datos.labels : [];
        const valores = Array.isArray(datos.valores) ? datos.valores : [];
        const totalMes = Number(datos.total_mes ?? 0);

        if (!labels.length || totalMes === 0) {
            contenedorGrafico?.classList.add('hidden');
            mensajeSinDatos?.classList.remove('hidden');
            return;
        }

        contenedorGrafico?.classList.remove('hidden');
        mensajeSinDatos?.classList.add('hidden');

        const colores = Array.isArray(datos.colores) && datos.colores.length === labels.length
            ? datos.colores
            : labels.map((_, idx) => FALLBACK_PALETTE[idx % FALLBACK_PALETTE.length]);

        const config = buildChartConfig(chartType, chartLabel, labels, valores, colores, totalMes);
        new window.Chart(canvas, config);
    } catch (_) { }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initEstadisticasPage);
} else {
    initEstadisticasPage();
}
