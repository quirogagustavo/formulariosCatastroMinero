const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const { test } = require('node:test');

const raiz = path.join(__dirname, '..');
const formularios = [
  'solicitud_permiso_exploracion', 'solicitud_manifestacion', 'solicitud_canteras',
  'denuncia_servidumbre', 'denuncia_labor_legal', 'solicitud_peticion_mensura'
];

function entorno(nombre) {
  const html = fs.readFileSync(path.join(raiz, `formulario_${nombre}.php`), 'utf8');
  const elementos = new Map();
  function elemento(clave) {
    if (!elementos.has(clave)) {
      elementos.set(clave, {
        value: '', readOnly: false, disabled: false, hidden: true, dataset: {},
        listeners: {}, addEventListener(tipo, fn) { this.listeners[tipo] = fn; },
        reportValidity() { return true; }, focus() {}
      });
    }
    return elementos.get(clave);
  }
  for (const etiqueta of html.matchAll(/<input[^>]*name="([^"]+)"[^>]*>/g)) {
    elemento(etiqueta[1]).readOnly = etiqueta[0].includes('readonly');
  }
  const alertas = [];
  const contexto = vm.createContext({
    URLSearchParams, console: { error() {} },
    alert: mensaje => alertas.push(mensaje),
    document: {
      querySelector: selector => elementos.get(selector.match(/name="([^"]+)"/)[1]) || null,
      getElementById: elemento,
      addEventListener(tipo, fn) { this.iniciar = fn; }
    }
  });
  elemento('tipo_expediente_manual');
  elemento('carga_manual').value = '0';
  elemento('btnRechazo').disabled = true;
  for (const script of html.matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script>/g)) {
    const fuente = script[1].match(/src="(expediente(?:_tipo2)?\.js)"/);
    if (fuente) vm.runInContext(fs.readFileSync(path.join(raiz, fuente[1]), 'utf8'), contexto);
    const completar = script[2].match(/function completarFormulario\(expediente\) \{[\s\S]*?\n\}/);
    if (completar) vm.runInContext(completar[0], contexto);
  }
  contexto.document.iniciar();
  elemento('reparticion').value = ' dm ';
  elemento('num_exp').value = '123';
  elemento('ano').value = '2024';
  return {
    contexto, elemento, alertas,
    buscar(respuesta) {
      contexto.fetch = async url => {
        this.url = url;
        if (respuesta instanceof Error) throw respuesta;
        return respuesta;
      };
      return contexto.buscarExpediente();
    }
  };
}

for (const nombre of formularios) {
  test(`${nombre}: carga manual, cambio de número y consulta exitosa`, async () => {
    const e = entorno(nombre);
    await e.buscar({ status: 404 });
    assert.equal(e.elemento('expediente-manual').hidden, false);
    assert.equal(e.elemento('iniciador').readOnly, false);
    assert.equal(e.elemento('reparticion').value, ' dm ');
    assert.equal(e.elemento('num_exp').value, '123');
    assert.equal(e.elemento('ano').value, '2024');
    assert.equal(e.elemento('carga_manual').value, '1');
    assert.equal(e.elemento('tipo_expediente_manual').disabled, false);
    const tipo2 = ['denuncia_labor_legal', 'solicitud_peticion_mensura'].includes(nombre);
    assert.ok(e.url.startsWith(tipo2 ? 'buscar_expediente_get2.php?' : 'buscar_expediente_get.php?'));
    if (tipo2) assert.equal(e.elemento('denominacion').readOnly, false);

    e.elemento('tipo_expediente_manual').value = 'HIST';
    e.elemento('tipo_expediente_manual').listeners.change();
    assert.equal(e.elemento('nroexpediente_usado').value, 'DM-000123-2024-HIST');
    let bloqueado = false;
    const evento = { preventDefault() { bloqueado = true; }, stopImmediatePropagation() {} };
    e.elemento('formulario').listeners.submit(evento);
    assert.equal(bloqueado, true);
    e.elemento('iniciador').value = 'Solicitante / Asunto';
    bloqueado = false;
    e.elemento('formulario').listeners.submit(evento);
    assert.equal(bloqueado, false);
    assert.equal(e.elemento('btnRechazo').disabled, true);

    e.elemento('num_exp').value = '456';
    e.elemento('num_exp').listeners.input();
    assert.equal(e.elemento('nroexpediente_usado').value, '');
    assert.equal(e.elemento('carga_manual').value, '0');
    assert.equal(e.elemento('iniciador').readOnly, true);
    assert.equal(e.elemento('iniciador').value, '');

    await e.buscar({ status: 200, ok: true, json: async () => ({
      expediente: { iniciador: 'Titular', extracto: 'Asunto', nroexpediente_usado: 'DM-000456-2024-EXP', denom: 'Mina' }
    }) });
    assert.equal(e.elemento('nroexpediente_usado').value, 'DM-000456-2024-EXP');
    assert.equal(e.elemento('iniciador').readOnly, true);
    assert.equal(e.elemento('btnRechazo').disabled, false);
    assert.equal(e.elemento('expediente-manual').hidden, true);
    if (tipo2) {
      assert.equal(e.elemento('denominacion').readOnly, true);
      assert.equal(e.elemento('denominacion').value, 'Mina');
    }
  });
}

test('errores HTTP, de red y respuesta incompleta no habilitan carga manual', async () => {
  for (const respuesta of [
    { status: 502, ok: false }, new Error('red'),
    { status: 200, ok: true, json: async () => ({}) }
  ]) {
    const e = entorno(formularios[0]);
    await e.buscar(respuesta);
    assert.equal(e.elemento('carga_manual').value, '0');
    assert.equal(e.elemento('nroexpediente_usado').value, '');
    assert.equal(e.elemento('expediente-manual').hidden, true);
    assert.equal(e.alertas.length, 1);
  }
});

test('una respuesta anterior no completa otro expediente', async () => {
  const e = entorno(formularios[0]);
  let responder;
  e.contexto.fetch = () => new Promise(resolve => { responder = resolve; });
  const pendiente = e.contexto.buscarExpediente();
  e.elemento('num_exp').value = '789';
  e.elemento('num_exp').listeners.input();
  responder({ status: 404 });
  await pendiente;
  assert.equal(e.elemento('carga_manual').value, '0');
  assert.equal(e.elemento('expediente-manual').hidden, true);
});
