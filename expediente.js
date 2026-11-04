let versionConsultaExpediente = 0;

function campoExpediente(nombre) {
  return document.querySelector(`[name="${nombre}"]`);
}

function reiniciarExpediente() {
  versionConsultaExpediente++;
  campoExpediente('nroexpediente_usado').value = '';
  campoExpediente('carga_manual').value = '0';
  campoExpediente('iniciador').value = '';
  campoExpediente('iniciador').readOnly = true;
  const denominacion = campoExpediente('denominacion');
  if (denominacion && denominacion.dataset.expediente === 'true') {
    denominacion.value = '';
    denominacion.readOnly = true;
  }
  document.getElementById('expediente-manual').hidden = true;
  const tipo = campoExpediente('tipo_expediente_manual');
  tipo.disabled = true;
  tipo.value = '';
  const boton = document.getElementById('btnRechazo');
  boton.disabled = true;
  boton.onclick = null;
}

function actualizarExpedienteManual() {
  const tipo = campoExpediente('tipo_expediente_manual').value;
  const reparticion = campoExpediente('reparticion').value.trim().toUpperCase();
  const numero = campoExpediente('num_exp').value.trim().padStart(6, '0');
  const ano = campoExpediente('ano').value.trim();
  campoExpediente('nroexpediente_usado').value = tipo
    ? `${reparticion}-${numero}-${ano}-${tipo}`
    : '';
}

function buscarExpediente() {
  return consultarExpediente('buscar_expediente_get.php');
}

async function consultarExpediente(endpoint) {
  const nombres = ['reparticion', 'num_exp', 'ano'];
  for (const nombre of nombres) {
    const campo = campoExpediente(nombre);
    if (!campo.value.trim() || !campo.reportValidity()) {
      alert('Complete repartición, número y año antes de buscar el expediente.');
      campo.focus();
      return;
    }
  }
  const params = new URLSearchParams({
    reparticion: campoExpediente('reparticion').value.trim().toUpperCase(),
    num_exp: campoExpediente('num_exp').value.trim(),
    ano: campoExpediente('ano').value.trim()
  });
  reiniciarExpediente();
  const version = versionConsultaExpediente;

  try {
    const response = await fetch(endpoint + '?' + params.toString());
    if (version !== versionConsultaExpediente) return;

    if (response.status === 404) {
      document.getElementById('expediente-manual').hidden = false;
      campoExpediente('carga_manual').value = '1';
      campoExpediente('tipo_expediente_manual').disabled = false;
      campoExpediente('iniciador').readOnly = false;
      const denominacion = campoExpediente('denominacion');
      if (denominacion && denominacion.dataset.expediente === 'true') {
        denominacion.readOnly = false;
      }
      campoExpediente('iniciador').focus();
      return;
    }
    if (!response.ok) throw new Error(`HTTP ${response.status}`);

    const data = await response.json();
    if (version !== versionConsultaExpediente) return;
    if (!data.expediente || !data.expediente.iniciador || !data.expediente.nroexpediente_usado) {
      throw new Error('Respuesta de expediente incompleta');
    }
    completarFormulario(data.expediente);
    const denominacion = campoExpediente('denominacion');
    if (denominacion && denominacion.dataset.expediente === 'true') {
      denominacion.value = data.expediente.denom || '';
    }
  } catch (error) {
    if (version !== versionConsultaExpediente) return;
    console.error('Error consultando el expediente:', error);
    alert('No se pudo consultar el expediente. Intente nuevamente; no se confirmó que el expediente no exista.');
  }
}

document.addEventListener('DOMContentLoaded', function () {
  const denominacion = campoExpediente('denominacion');
  if (denominacion && denominacion.readOnly) denominacion.dataset.expediente = 'true';
  for (const nombre of ['reparticion', 'num_exp', 'ano']) {
    campoExpediente(nombre).addEventListener('input', reiniciarExpediente);
  }
  campoExpediente('tipo_expediente_manual').addEventListener('change', actualizarExpedienteManual);
  document.getElementById('formulario').addEventListener('submit', function (event) {
    if (campoExpediente('carga_manual').value === '1') actualizarExpedienteManual();
    const manualIncompleto = campoExpediente('carga_manual').value === '1'
      && !campoExpediente('iniciador').value.trim();
    if (!campoExpediente('nroexpediente_usado').value || manualIncompleto) {
      event.preventDefault();
      event.stopImmediatePropagation();
      alert('Busque el expediente o complete los datos de la carga manual antes de enviar.');
    }
  }, true);
});
