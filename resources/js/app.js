import './bootstrap';
import TomSelect from 'tom-select';

window.TomSelect = TomSelect;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.searchable-select').forEach((el) => {
        // Limpiar espacios en blanco o saltos de línea accidentales en los <option> generados por Blade
        el.querySelectorAll('option').forEach((opt) => {
            opt.textContent = opt.textContent.replace(/\s+/g, ' ').trim();
        });

        // Permitir personalizar el placeholder mediante atributo 'placeholder', 'data-placeholder' o desde la opción vacía
        const placeholder = el.getAttribute('placeholder') ||
            el.getAttribute('data-placeholder') ||
            el.querySelector('option[value=""]')?.textContent ||
            undefined;

        const sortField = el.dataset.sort === 'none'
            ? [{ field: '$order' }, { field: '$score' }]
            : {
                field: "text",
                direction: "asc"
            };

        new TomSelect(el, {
            create: false,
            placeholder: placeholder,
            sortField: sortField
        });
    });
});

// Funcion para bloquear temporalmente algun boton de envio de un formulario mientras la pagina esta cargando
document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form');

    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            if (this.hasAttribute('data-ajax-form')) {
                return;
            }

            // Si el formulario ya se está enviando, cancelar el nuevo intento
            if (this.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }

            // Marcar el formulario como "enviando"
            this.dataset.submitting = 'true';

            // Buscar el botón de envío y deshabilitarlo
            const submitBtn = this.querySelector('button[type="submit"], input[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-50', 'cursor-not-allowed');

                // Cambiar el texto temporalmente
                if (submitBtn.tagName === 'BUTTON') {
                    submitBtn.innerText = 'Procesando...';
                } else {
                    submitBtn.value = 'Procesando...';
                }
            }
        });
    });
});

// Lógica compartida para formularios de creación de tickets (contador de palabras y campos de reunión)
document.addEventListener('DOMContentLoaded', () => {
    const inputTitulo = document.getElementById('descripcion_problema');
    const contador = document.getElementById('contador-palabras');
    const camposReunion = document.getElementById('campos-reunion');
    const radiosTipo = document.querySelectorAll('input[name="tipo_problema"]');

    if (!inputTitulo || !contador || !camposReunion || !radiosTipo.length) {
        return;
    }

    const TITULO_REUNION = 'Asistencia a Reunión';
    const TITULO_CONSULTA = 'Consulta';
    const TITULO_INSUMOS = 'Insumos';
    const bloqueTitulo = document.getElementById('bloque-titulo-problema') || inputTitulo.parentElement;
    const bloqueSelectDetalle = document.getElementById('bloque-select-detalle');
    const selectDetalle = document.getElementById('detalle_id');
    const bloqueDescripcionOtro = document.getElementById('bloque-descripcion-otro');
    const bloqueCantidadInsumo = document.getElementById('bloque-cantidad-insumo');
    const inputCantidadInsumo = document.getElementById('cantidad_insumo');
    const ayudaCantidadInsumo = document.getElementById('ayuda-cantidad-insumo');
    const detallesData = selectDetalle ? JSON.parse(selectDetalle.dataset.detalles || '[]') : [];
    let detalleInicial = selectDetalle ? (selectDetalle.dataset.oldDetalle || '') : '';
    const inputFecha = document.getElementById('fecha_reunion');
    const inputHorario = document.getElementById('horario_reunion');
    const inputDetalles = document.getElementById('detalles_reunion');
    const claseMuted = contador.classList.contains('text-zinc-400') ? 'text-zinc-400' : 'text-white/50';

    function actualizarContador() {
        const palabras = inputTitulo.value.trim().split(/\s+/).filter(Boolean).length;
        const excede = !inputTitulo.disabled && palabras > 100;
        contador.textContent = `${palabras} / 100 palabras`;
        contador.classList.toggle('text-red-400', excede);
        contador.classList.toggle(claseMuted, !excede);
        inputTitulo.setCustomValidity(excede ? 'El título del problema no puede superar las 100 palabras.' : '');
    }

    function actualizarCantidadInsumo(tipo) {
        if (!bloqueCantidadInsumo || !inputCantidadInsumo || !selectDetalle) {
            return;
        }

        const mostrar = tipo === TITULO_INSUMOS && !selectDetalle.disabled && selectDetalle.value !== '';
        bloqueCantidadInsumo.classList.toggle('hidden', !mostrar);
        inputCantidadInsumo.disabled = !mostrar;
        inputCantidadInsumo.required = mostrar;

        if (!mostrar) {
            inputCantidadInsumo.readOnly = false;
            inputCantidadInsumo.max = '12';
            inputCantidadInsumo.removeAttribute('aria-readonly');
            inputCantidadInsumo.value = '1';
            inputCantidadInsumo.setCustomValidity('');
            if (ayudaCantidadInsumo) {
                ayudaCantidadInsumo.textContent = 'Cantidad solicitada (entre 1 y 12).';
            }
            return;
        }

        const opcionSeleccionada = selectDetalle.options[selectDetalle.selectedIndex];
        const textoProblema = selectDetalle.value === 'otro'
            ? inputTitulo.value
            : (opcionSeleccionada ? opcionSeleccionada.textContent : '');
        const esTinta = /tinta/i.test(textoProblema);

        inputCantidadInsumo.readOnly = esTinta;
        inputCantidadInsumo.max = esTinta ? '1' : '12';

        if (esTinta) {
            inputCantidadInsumo.setAttribute('aria-readonly', 'true');
            inputCantidadInsumo.value = '1';
        } else {
            inputCantidadInsumo.removeAttribute('aria-readonly');
            if (inputCantidadInsumo.value === '') {
                inputCantidadInsumo.value = '1';
            }
        }

        if (ayudaCantidadInsumo) {
            ayudaCantidadInsumo.textContent = esTinta
                ? 'Para solicitudes de tinta la cantidad está bloqueada en 1.'
                : 'Cantidad solicitada (entre 1 y 12).';
        }
    }

    function actualizarDescripcionOtro() {
        if (!selectDetalle || !bloqueDescripcionOtro) {
            return;
        }

        const seleccionado = document.querySelector('input[name="tipo_problema"]:checked')?.value;
        const esOtro = !selectDetalle.disabled && selectDetalle.value === 'otro';
        bloqueDescripcionOtro.classList.toggle('hidden', !esOtro);
        inputTitulo.disabled = !esOtro;
        inputTitulo.required = esOtro;

        if (!esOtro) {
            inputTitulo.value = '';
        }

        actualizarContador();
        actualizarCantidadInsumo(seleccionado);
    }

    function cargarOpcionesProblema(tipo, valorPorSeleccionar) {
        if (!selectDetalle) {
            return;
        }

        const esConsulta = tipo === TITULO_CONSULTA;
        if (bloqueSelectDetalle) {
            bloqueSelectDetalle.classList.toggle('hidden', esConsulta);
        }

        selectDetalle.innerHTML = '';

        if (!tipo) {
            selectDetalle.disabled = true;
            selectDetalle.required = false;
            const optPlaceholder = document.createElement('option');
            optPlaceholder.value = '';
            optPlaceholder.textContent = 'Primero selecciona un tipo de problema...';
            selectDetalle.appendChild(optPlaceholder);
            actualizarDescripcionOtro();
            return;
        }

        if (esConsulta) {
            selectDetalle.disabled = false;
            selectDetalle.required = true;
            const optOtro = document.createElement('option');
            optOtro.value = 'otro';
            optOtro.textContent = 'Otro (especificar)';
            optOtro.selected = true;
            selectDetalle.appendChild(optOtro);
            selectDetalle.value = 'otro';
            actualizarDescripcionOtro();
            return;
        }

        const filtrados = detallesData.filter((d) => d.tipo_problema === tipo);
        selectDetalle.disabled = false;
        selectDetalle.required = true;

        if (filtrados.length > 0) {
            const optPlaceholder = document.createElement('option');
            optPlaceholder.value = '';
            optPlaceholder.disabled = true;
            optPlaceholder.selected = true;
            optPlaceholder.textContent = 'Selecciona el problema...';
            selectDetalle.appendChild(optPlaceholder);

            filtrados.forEach((d) => {
                const opt = document.createElement('option');
                opt.value = String(d.id);
                opt.textContent = d.detalle;
                selectDetalle.appendChild(opt);
            });
        }

        const optOtro = document.createElement('option');
        optOtro.value = 'otro';
        optOtro.textContent = 'Otro (especificar)';
        selectDetalle.appendChild(optOtro);

        const existe = valorPorSeleccionar && (
            valorPorSeleccionar === 'otro' ||
            filtrados.some((d) => String(d.id) === String(valorPorSeleccionar))
        );

        if (existe) {
            selectDetalle.value = String(valorPorSeleccionar);
        } else if (filtrados.length === 0) {
            selectDetalle.value = 'otro';
        }

        actualizarDescripcionOtro();
    }

    function actualizarModoReunion(usarInicial = false) {
        const seleccionado = document.querySelector('input[name="tipo_problema"]:checked')?.value;
        const esReunion = seleccionado === TITULO_REUNION;

        camposReunion.classList.toggle('hidden', !esReunion);
        [inputFecha, inputHorario, inputDetalles].forEach((campo) => {
            if (campo) {
                campo.disabled = !esReunion;
                campo.required = esReunion;
            }
        });

        if (bloqueTitulo) {
            bloqueTitulo.classList.toggle('hidden', esReunion);
        }

        if (selectDetalle) {
            if (esReunion) {
                selectDetalle.disabled = true;
                selectDetalle.required = false;
                if (bloqueSelectDetalle) {
                    bloqueSelectDetalle.classList.remove('hidden');
                }
                if (bloqueDescripcionOtro) {
                    bloqueDescripcionOtro.classList.add('hidden');
                }
                inputTitulo.disabled = true;
                inputTitulo.required = false;
                inputTitulo.value = '';
                actualizarContador();
                actualizarCantidadInsumo(seleccionado);
            } else {
                const valor = usarInicial ? detalleInicial : '';
                detalleInicial = '';
                cargarOpcionesProblema(seleccionado, valor);
            }
            return;
        }

        inputTitulo.disabled = esReunion;
        inputTitulo.required = !esReunion;

        if (esReunion) {
            inputTitulo.value = '';
        }

        actualizarContador();
    }

    inputTitulo.addEventListener('input', () => {
        actualizarContador();
        actualizarCantidadInsumo(document.querySelector('input[name="tipo_problema"]:checked')?.value);
    });
    if (inputCantidadInsumo) {
        const normalizarCantidad = () => {
            if (inputCantidadInsumo.readOnly) {
                inputCantidadInsumo.value = '1';
                return;
            }
            const num = parseInt(inputCantidadInsumo.value, 10);
            inputCantidadInsumo.value = String(Number.isNaN(num) ? 1 : Math.min(12, Math.max(1, num)));
        };
        inputCantidadInsumo.addEventListener('change', normalizarCantidad);
        inputCantidadInsumo.addEventListener('input', () => {
            if (inputCantidadInsumo.readOnly) {
                inputCantidadInsumo.value = '1';
            }
        });
    }
    if (selectDetalle) {
        selectDetalle.addEventListener('change', actualizarDescripcionOtro);
    }
    radiosTipo.forEach((radio) => radio.addEventListener('change', () => actualizarModoReunion(false)));
    actualizarModoReunion(true);

    // Adjuntar foto desde cámara trasera en dispositivos móviles y comprimir a .webp
    const contenedorFoto = document.getElementById('contenedor-foto-movil');
    const btnAdjuntarFoto = document.getElementById('btn-adjuntar-foto');
    const inputFoto = document.getElementById('imagen_problema');
    const estadoFoto = document.getElementById('estado-foto-movil');

    if (contenedorFoto && btnAdjuntarFoto && inputFoto) {
        const esCelular = /Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobi/i.test(navigator.userAgent)
            || navigator.userAgentData?.mobile === true;

        if (esCelular) {
            contenedorFoto.classList.remove('hidden');
        }

        btnAdjuntarFoto.addEventListener('click', () => inputFoto.click());

        inputFoto.addEventListener('change', async () => {
            const archivo = inputFoto.files?.[0];
            if (!archivo) {
                if (estadoFoto) {
                    estadoFoto.classList.add('hidden');
                    estadoFoto.textContent = '';
                }
                return;
            }

            const form = inputFoto.closest('form');
            const submitBtn = form?.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
            }

            try {
                const bitmap = await createImageBitmap(archivo);
                const maxDim = 1600;
                const escala = Math.min(1, maxDim / Math.max(bitmap.width, bitmap.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(bitmap.width * escala));
                canvas.height = Math.max(1, Math.round(bitmap.height * escala));
                canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                bitmap.close?.();

                let blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.8));
                if (!blob || blob.type !== 'image/webp') {
                    blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.8));
                }

                if (blob) {
                    const extension = blob.type === 'image/webp' ? 'webp' : 'jpg';
                    const archivoComprimido = new File([blob], `problema.${extension}`, {
                        type: blob.type,
                        lastModified: Date.now(),
                    });
                    const dt = new DataTransfer();
                    dt.items.add(archivoComprimido);
                    inputFoto.files = dt.files;

                    if (estadoFoto) {
                        estadoFoto.textContent = `Foto comprimida y lista (.${extension})`;
                        estadoFoto.classList.remove('hidden');
                    }
                } else if (estadoFoto) {
                    estadoFoto.textContent = 'Foto adjuntada';
                    estadoFoto.classList.remove('hidden');
                }
            } catch {
                if (estadoFoto) {
                    estadoFoto.textContent = 'Foto adjuntada';
                    estadoFoto.classList.remove('hidden');
                }
            } finally {
                if (submitBtn && form?.dataset.submitting !== 'true') {
                    submitBtn.disabled = false;
                }
            }
        });
    }
});

// Avisos predeterminados: autocompletado de plantilla y atajos de caducidad
document.addEventListener('DOMContentLoaded', () => {
    const formAviso = document.getElementById('form-publicar-aviso');
    if (!formAviso) {
        return;
    }

    const selectPlantilla = document.getElementById('mensaje_predeterminado_id');
    const textareaMensaje = document.getElementById('aviso_mensaje');
    const selectNivel = document.getElementById('aviso_nivel');
    const inputExpira = document.getElementById('aviso_expira_at');
    const plantillas = selectPlantilla ? JSON.parse(selectPlantilla.dataset.plantillas || '[]') : [];

    if (selectPlantilla && textareaMensaje && selectNivel) {
        selectPlantilla.addEventListener('change', () => {
            const elegida = plantillas.find((p) => String(p.id) === selectPlantilla.value);
            if (!elegida) {
                return;
            }
            textareaMensaje.value = elegida.mensaje;
            selectNivel.value = elegida.nivel;
        });
    }

    const formatearDatetimeLocal = (fecha) => {
        const pad = (n) => String(n).padStart(2, '0');
        return `${fecha.getFullYear()}-${pad(fecha.getMonth() + 1)}-${pad(fecha.getDate())}T${pad(fecha.getHours())}:${pad(fecha.getMinutes())}`;
    };

    formAviso.querySelectorAll('[data-atajo-expira]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!inputExpira) {
                return;
            }
            const ahora = new Date();
            const modo = btn.dataset.atajoExpira;

            if (modo === '24h') {
                ahora.setHours(ahora.getHours() + 24);
            } else if (modo === '48h') {
                ahora.setHours(ahora.getHours() + 48);
            } else if (modo === 'finde') {
                const diasHastaDomingo = (7 - ahora.getDay()) % 7;
                ahora.setDate(ahora.getDate() + diasHastaDomingo);
                ahora.setHours(23, 59, 0, 0);
            }

            inputExpira.value = formatearDatetimeLocal(ahora);
        });
    });
});

// Modal rápido de recordatorios en la barra de Tickets
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('modal-recordatorios');
    const botonesAbrir = document.querySelectorAll('[data-abrir-recordatorios]');
    if (!modal || !botonesAbrir.length) {
        return;
    }

    const urlIndex = modal.dataset.urlIndex;
    const urlStore = modal.dataset.urlStore;
    const urlCerrarBase = modal.dataset.urlCerrarBase;
    const btnCerrar = document.getElementById('btn-cerrar-modal-recordatorios');
    const form = document.getElementById('form-recordatorio-rapido');
    const btnGuardar = document.getElementById('btn-guardar-recordatorio');
    const selectItem = document.getElementById('rec-item');
    const feedback = document.getElementById('recordatorios-feedback');
    const listaVigentes = document.getElementById('lista-recordatorios-vigentes');
    const listaCerrados = document.getElementById('lista-recordatorios-cerrados');
    let itemsCargados = false;

    const mostrarFeedback = (mensaje, tipo = 'success') => {
        if (!feedback) {
            return;
        }
        feedback.textContent = mensaje;
        feedback.className = 'rounded-xl border p-3 text-sm font-medium ' + (
            tipo === 'error'
                ? 'bg-red-500/15 border-red-400/40 text-red-200'
                : 'bg-emerald-500/15 border-emerald-400/40 text-emerald-200'
        );
    };

    const ocultarFeedback = () => {
        if (!feedback) {
            return;
        }
        feedback.className = 'hidden rounded-xl border p-3 text-sm font-medium';
        feedback.textContent = '';
    };

    const actualizarBadges = (badge) => {
        botonesAbrir.forEach((boton) => {
            const actual = boton.querySelector('[data-recordatorios-badge]');
            if (badge === null || badge === undefined || Number(badge) < 1) {
                actual?.remove();
                return;
            }
            if (actual) {
                actual.textContent = String(badge);
                return;
            }
            const span = document.createElement('span');
            span.setAttribute('data-recordatorios-badge', '');
            span.className = 'ml-auto inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1.5 rounded-full bg-amber-500 text-slate-950 text-xs font-bold leading-none';
            span.textContent = String(badge);
            boton.appendChild(span);
        });

        const btnFunciones = document.querySelector('[data-open-sheet="funciones"] .relative');
        if (btnFunciones) {
            const actualMovil = btnFunciones.querySelector('[data-mobile-funciones-badge]');
            if (badge === null || badge === undefined || Number(badge) < 1) {
                actualMovil?.remove();
            } else if (actualMovil) {
                actualMovil.textContent = String(badge);
            } else {
                const span = document.createElement('span');
                span.setAttribute('data-mobile-funciones-badge', '');
                span.className = 'absolute -top-1.5 -right-2.5 inline-flex items-center justify-center min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-amber-500 text-slate-950 text-[10px] font-bold leading-none';
                span.textContent = String(badge);
                btnFunciones.appendChild(span);
            }
        }
    };

    const crearElementoTexto = (tag, className, text) => {
        const el = document.createElement(tag);
        if (className) {
            el.className = className;
        }
        el.textContent = text;
        return el;
    };

    const renderizarLista = (datos) => {
        actualizarBadges(datos.badge);

        if (selectItem && Array.isArray(datos.items) && !itemsCargados) {
            datos.items.forEach((item) => {
                const opt = document.createElement('option');
                opt.value = String(item.id);
                opt.textContent = item.label;
                selectItem.appendChild(opt);
            });
            itemsCargados = true;
        }

        if (listaVigentes) {
            listaVigentes.replaceChildren();
            if (!datos.vigentes?.length) {
                listaVigentes.appendChild(crearElementoTexto('p', 'text-sm text-white/60 bg-white/5 border border-white/10 rounded-xl p-3', 'No hay recordatorios pendientes.'));
            } else {
                datos.vigentes.forEach((rec) => {
                    const card = document.createElement('div');
                    card.className = 'flex items-start justify-between gap-3 p-3 rounded-xl bg-white/5 border border-white/10';

                    const info = document.createElement('div');
                    info.className = 'min-w-0 space-y-1';
                    info.appendChild(crearElementoTexto('p', 'text-sm font-semibold text-white break-words', rec.titulo));
                    if (rec.descripcion) {
                        info.appendChild(crearElementoTexto('p', 'text-xs text-white/75 break-words', rec.descripcion));
                    }
                    const meta = [rec.item ? `Ítem: ${rec.item}` : null, `Por ${rec.creado_por}`, rec.creado_at].filter(Boolean).join(' · ');
                    info.appendChild(crearElementoTexto('p', 'text-[11px] text-white/50', meta));

                    const btnCompletar = crearElementoTexto('button', 'shrink-0 px-3 py-1.5 rounded-lg bg-emerald-600/80 hover:bg-emerald-500 text-white text-xs font-bold transition-colors cursor-pointer', 'Completar');
                    btnCompletar.type = 'button';
                    btnCompletar.addEventListener('click', async () => {
                        btnCompletar.disabled = true;
                        try {
                            const res = await window.axios.post(`${urlCerrarBase}/${rec.id}/cerrar`);
                            renderizarLista(res.data);
                            mostrarFeedback(res.data.message || 'Recordatorio cerrado.');
                        } catch (error) {
                            mostrarFeedback(error.response?.data?.message || 'No se pudo cerrar el recordatorio.', 'error');
                            btnCompletar.disabled = false;
                        }
                    });

                    card.append(info, btnCompletar);
                    listaVigentes.appendChild(card);
                });
            }
        }

        if (listaCerrados) {
            listaCerrados.replaceChildren();
            if (!datos.cerrados?.length) {
                listaCerrados.appendChild(crearElementoTexto('p', 'text-xs text-white/50', 'Aún no hay recordatorios cerrados.'));
            } else {
                datos.cerrados.forEach((rec) => {
                    const row = document.createElement('div');
                    row.className = 'p-2.5 rounded-lg bg-white/5 border border-white/10 text-xs text-white/70';
                    row.appendChild(crearElementoTexto('p', 'font-semibold text-white/80 line-through', rec.titulo));
                    const meta = [rec.item ? `Ítem: ${rec.item}` : null, `Cerrado por ${rec.cerrado_por}`, rec.cerrado_at].filter(Boolean).join(' · ');
                    row.appendChild(crearElementoTexto('p', 'text-[11px] text-white/50 mt-0.5', meta));
                    listaCerrados.appendChild(row);
                });
            }
        }
    };

    const cargarModal = async () => {
        ocultarFeedback();
        try {
            const res = await window.axios.get(urlIndex);
            renderizarLista(res.data);
        } catch {
            mostrarFeedback('No se pudieron cargar los recordatorios.', 'error');
        }
    };

    botonesAbrir.forEach((btn) => {
        btn.addEventListener('click', () => {
            btn.closest('details')?.removeAttribute('open');
            modal.showModal();
            cargarModal();
        });
    });

    btnCerrar?.addEventListener('click', () => modal.close());
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.close();
        }
    });

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        ocultarFeedback();
        if (btnGuardar) {
            btnGuardar.disabled = true;
        }

        try {
            const payload = Object.fromEntries(new FormData(form).entries());
            if (!payload.item_id) {
                payload.item_id = null;
            }
            const res = await window.axios.post(urlStore, payload);
            form.reset();
            renderizarLista(res.data);
            mostrarFeedback(res.data.message || 'Recordatorio creado.');
        } catch (error) {
            const errores = error.response?.data?.errors;
            const primero = errores ? Object.values(errores).flat()[0] : null;
            mostrarFeedback(primero || error.response?.data?.message || 'Error al guardar el recordatorio.', 'error');
        } finally {
            if (btnGuardar) {
                btnGuardar.disabled = false;
            }
        }
    });
});

// Verificación de nombre del funcionario al escribir la cédula en el formulario público de tickets
document.addEventListener('DOMContentLoaded', () => {
    const inputCedula = document.getElementById('cedula');
    const ayudaCedula = document.getElementById('ayuda-cedula');
    const urlBuscar = inputCedula?.dataset.urlBuscar;

    if (!inputCedula || !ayudaCedula || !urlBuscar) {
        return;
    }

    const textoDefault = ayudaCedula.dataset.textoDefault || ayudaCedula.textContent.trim();
    let timer = null;
    let controlador = null;

    const mostrarDefault = () => {
        ayudaCedula.textContent = textoDefault;
        ayudaCedula.className = 'mt-1.5 text-xs text-zinc-400';
    };

    const mostrarNombre = (nombre) => {
        ayudaCedula.textContent = nombre;
        ayudaCedula.className = 'mt-2 text-base font-semibold text-white';
    };

    const consultar = async () => {
        const valor = inputCedula.value.trim();

        if (!/^\d{5,15}$/.test(valor)) {
            controlador?.abort();
            mostrarDefault();
            return;
        }

        controlador?.abort();
        controlador = new AbortController();

        try {
            const res = await fetch(`${urlBuscar}?cedula=${encodeURIComponent(valor)}`, {
                headers: { Accept: 'application/json' },
                signal: controlador.signal,
            });
            if (!res.ok) {
                mostrarDefault();
                return;
            }
            const datos = await res.json();
            if (datos?.nombre) {
                mostrarNombre(datos.nombre);
            } else {
                mostrarDefault();
            }
        } catch (error) {
            if (error?.name !== 'AbortError') {
                mostrarDefault();
            }
        }
    };

    inputCedula.addEventListener('input', () => {
        clearTimeout(timer);
        if (!/^\d{5,15}$/.test(inputCedula.value.trim())) {
            controlador?.abort();
            mostrarDefault();
            return;
        }
        timer = setTimeout(consultar, 300);
    });

    if (inputCedula.value.trim() !== '') {
        consultar();
    }
});

// Control del sidebar vertical (escritorio) y bottom sheets (móvil)
document.addEventListener('DOMContentLoaded', () => {
    const btnToggle = document.getElementById('btn-toggle-sidebar');
    if (btnToggle) {
        const sincronizarToggleDesktop = () => {
            const colapsado = document.documentElement.dataset.sidebarCollapsed === 'true';
            btnToggle.setAttribute('aria-expanded', String(!colapsado));
        };

        btnToggle.addEventListener('click', () => {
            const colapsado = document.documentElement.dataset.sidebarCollapsed === 'true';
            if (colapsado) {
                delete document.documentElement.dataset.sidebarCollapsed;
            } else {
                document.documentElement.dataset.sidebarCollapsed = 'true';
            }
            try {
                localStorage.setItem('infradesk_sidebar_collapsed', colapsado ? '0' : '1');
            } catch (_) {}
            sincronizarToggleDesktop();
        });

        sincronizarToggleDesktop();
    }

    const bottomNav = document.getElementById('mobile-bottom-nav');
    const backdrop = document.getElementById('mobile-sheet-backdrop');
    if (!bottomNav || !backdrop) {
        return;
    }

    const sheets = {
        modulos: document.getElementById('sheet-modulos'),
        funciones: document.getElementById('sheet-funciones'),
    };
    const botonesAbrir = bottomNav.querySelectorAll('[data-open-sheet]');
    let activo = null;

    const cerrarSheets = () => {
        Object.values(sheets).forEach((el) => el?.classList.add('hidden'));
        backdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden', 'md:overflow-auto');
        botonesAbrir.forEach((btn) => {
            btn.setAttribute('aria-expanded', 'false');
            btn.classList.remove('text-blue-400');
            btn.classList.add('text-slate-400');
        });
        activo = null;
    };

    const alternarSheet = (nombre) => {
        if (activo === nombre) {
            cerrarSheets();
            return;
        }
        cerrarSheets();
        const objetivo = sheets[nombre];
        if (!objetivo) {
            return;
        }
        objetivo.classList.remove('hidden');
        backdrop.classList.remove('hidden');
        document.body.classList.add('overflow-hidden', 'md:overflow-auto');
        const btnActivo = bottomNav.querySelector(`[data-open-sheet="${nombre}"]`);
        btnActivo?.setAttribute('aria-expanded', 'true');
        btnActivo?.classList.remove('text-slate-400');
        btnActivo?.classList.add('text-blue-400');
        activo = nombre;
    };

    botonesAbrir.forEach((btn) => {
        btn.addEventListener('click', () => alternarSheet(btn.dataset.openSheet));
    });

    backdrop.addEventListener('click', cerrarSheets);
    document.querySelectorAll('[data-close-sheet]').forEach((btn) => {
        btn.addEventListener('click', cerrarSheets);
    });
    document.querySelectorAll('#sheet-funciones [data-abrir-recordatorios]').forEach((btn) => {
        btn.addEventListener('click', cerrarSheets);
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && activo !== null) {
            cerrarSheets();
        }
    });
});

// Validación nativa de confirmación y generación de contraseña en formularios de usuario
document.addEventListener('DOMContentLoaded', () => {
    const password = document.getElementById('password');
    const confirmation = document.getElementById('password_confirmation');
    if (!password || !confirmation) {
        return;
    }

    const syncValidity = () => {
        const mismatch = password.value !== confirmation.value && (confirmation.value !== '' || !confirmation.required);
        confirmation.setCustomValidity(mismatch ? 'Las contraseñas no coinciden.' : '');
    };

    const preview = document.getElementById('generated-password-preview');
    const previewText = preview?.querySelector('[data-generated-password-text]');
    const generateBtn = document.querySelector('[data-generate-password]');
    const hidePreview = () => {
        if (preview && !preview.classList.contains('hidden')) {
            preview.classList.add('hidden');
            preview.classList.remove('inline-flex');
        }
    };

    password.addEventListener('input', () => {
        syncValidity();
        hidePreview();
    });
    confirmation.addEventListener('input', () => {
        syncValidity();
        hidePreview();
    });
    syncValidity();

    if (generateBtn) {
        const upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        const lower = 'abcdefghijklmnopqrstuvwxyz';
        const digits = '0123456789';
        const all = upper + lower + digits;

        const randomInt = (max) => {
            const limit = Math.floor(0x100000000 / max) * max;
            const buf = new Uint32Array(1);
            do {
                window.crypto.getRandomValues(buf);
            } while (buf[0] >= limit);
            return buf[0] % max;
        };

        generateBtn.addEventListener('click', () => {
            const length = 6 + randomInt(5); // 6 a 10 caracteres
            const chars = [
                upper[randomInt(upper.length)],
                lower[randomInt(lower.length)],
                digits[randomInt(digits.length)],
            ];

            while (chars.length < length) {
                chars.push(all[randomInt(all.length)]);
            }

            for (let i = chars.length - 1; i > 0; i--) {
                const j = randomInt(i + 1);
                [chars[i], chars[j]] = [chars[j], chars[i]];
            }

            const generated = chars.join('');
            password.value = generated;
            confirmation.value = generated;
            syncValidity();

            if (preview && previewText) {
                previewText.textContent = generated;
                preview.classList.remove('hidden');
                preview.classList.add('inline-flex');
            }
        });
    }
});
