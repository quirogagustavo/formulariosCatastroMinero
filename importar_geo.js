/**
 * Importación de GeoJSON y Shapefile, compartida por los formularios.
 *
 * Requiere: proj4, shpjs (global `shp`) y JSZip. Para archivos en POSGAR 94
 * usa convertirPOSGAR94a2007() de posgar_transform.js.
 *
 * Todas las coordenadas que devuelve son [ESTE, NORTE] en POSGAR 2007 Faja 2.
 *
 * Sistema de origen de cada archivo, en este orden:
 *   1. El que declara el archivo (.prj del shapefile o "crs" del GeoJSON).
 *   2. Si no declara ninguno y son grados: WGS84.
 *   3. Si no declara ninguno y son planas: el elegido en el formulario.
 *
 * Un polígono con algún vértice inválido se descarta entero: omitir solo el
 * vértice cambiaría la figura sin que se note.
 */
const ImportarGeo = (function () {

  const enFaja2 = (este, norte) => este >= 2000000 && este < 3000000 && norte >= 6000000 && norte < 7000000;
  const cm = n => Math.round(n * 100) / 100;
  const extension = nombre => nombre.split('.').pop().toLowerCase();
  const sinExtension = nombre => nombre.replace(/\.[^.]+$/, '');

  if (typeof proj4 !== 'undefined' && !proj4.defs('EPSG:5344')) {
    proj4.defs('EPSG:5344', '+proj=tmerc +lat_0=-90 +lon_0=-69 +k=1 +x_0=2500000 +y_0=0 +ellps=GRS80 +units=m +no_defs');
  }

  // ---------- Sistema de coordenadas declarado ----------

  // Devuelve 'posgar2007' | 'posgar94' | 'geografico' | 'otro'
  function sistemaDePrj(prj) {
    if (/inchauspe/i.test(prj)) {
      throw new Error('está en Campo Inchauspe, que difiere unos 200 m de POSGAR. Reproyéctelo a POSGAR 2007 Faja 2 en QGIS y vuelva a importarlo.');
    }
    if (!/^\s*(PROJCS|PROJCRS)/i.test(prj)) return 'geografico';
    const faja2 = /Central_Meridian"\s*,\s*-69(\.0*)?\s*\]/i.test(prj) && /False_Easting"\s*,\s*2500000(\.0*)?\s*\]/i.test(prj);
    if (faja2 && /POSGAR[ _]*2007/i.test(prj)) return 'posgar2007';
    if (faja2 && /POSGAR[ _]*(19)?94/i.test(prj)) return 'posgar94';
    return 'otro';
  }

  // Devuelve 'posgar2007' | 'posgar94' | 'geografico' | null (sin declarar)
  function sistemaDeGeoJSON(gj) {
    const nombre = gj && gj.crs && gj.crs.properties && gj.crs.properties.name;
    if (!nombre) return null;
    if (/CRS84/i.test(nombre)) return 'geografico';
    const codigo = (/EPSG:+(?:[\d.]*:)?(\d+)$/i.exec(nombre) || [])[1];
    if (codigo === '5344') return 'posgar2007';
    if (codigo === '22182') return 'posgar94';
    if (['4326', '5340', '4694', '4190'].includes(codigo)) return 'geografico';
    throw new Error(`está en un sistema de coordenadas no admitido (${nombre}). Expórtelo en POSGAR 2007 Faja 2 (EPSG:5344) o en WGS84 (EPSG:4326).`);
  }

  // ---------- Lectura de archivos ----------

  /**
   * Reescribe un .shp con sus registros contiguos.
   * QGIS/GDAL a veces dejan bytes sobrantes entre registros al editar en el lugar;
   * GDAL los saltea usando el .shx, pero shpjs lee el .shp de corrido y falla.
   */
  function repararShp(shpBuf, shxBuf) {
    const v = new DataView(shpBuf);
    const largo = shpBuf.byteLength;
    if (largo < 100) return shpBuf;
    const tipo = v.getInt32(32, true);
    const registros = [];   // [offset, largoContenido]

    const valido = (off, nro) => {
      if (off < 100 || off + 12 > largo) return false;
      const n = v.getInt32(off, false), cl = v.getInt32(off + 4, false) * 2, t = v.getInt32(off + 8, true);
      return (nro === null || n === nro) && cl >= 4 && off + 8 + cl <= largo && (t === tipo || t === 0);
    };

    if (shxBuf && shxBuf.byteLength >= 100) {
      const x = new DataView(shxBuf);
      for (let p = 100; p + 8 <= shxBuf.byteLength; p += 8) {
        const off = x.getInt32(p, false) * 2;
        if (valido(off, null)) registros.push([off, v.getInt32(off + 4, false) * 2]);
      }
    } else {
      let off = 100, nro = 1;
      while (off + 12 <= largo) {
        while (off + 12 <= largo && !valido(off, nro)) off++;
        if (off + 12 > largo) break;
        const cl = v.getInt32(off + 4, false) * 2;
        registros.push([off, cl]);
        off += 8 + cl; nro++;
      }
    }

    let esperado = 100, contiguo = true;
    for (const [off, cl] of registros) { if (off !== esperado) { contiguo = false; break; } esperado += 8 + cl; }
    if (contiguo && esperado === largo) return shpBuf;

    const total = 100 + registros.reduce((s, [, cl]) => s + 8 + cl, 0);
    const out = new Uint8Array(total), vista = new DataView(out.buffer);
    out.set(new Uint8Array(shpBuf, 0, 100), 0);
    let pos = 100, nro = 1;
    for (const [off, cl] of registros) {
      out.set(new Uint8Array(shpBuf, off, 8 + cl), pos);
      vista.setInt32(pos, nro++, false);
      pos += 8 + cl;
    }
    vista.setInt32(24, total / 2, false);   // largo del archivo en palabras de 16 bits
    return out.buffer;
  }

  // Abre los .zip y devuelve una lista plana de { nombre, buffer(), texto() }
  async function expandir(files) {
    const lista = [];
    for (const f of files) {
      if (extension(f.name) !== 'zip') {
        lista.push({ nombre: f.name, buffer: () => f.arrayBuffer(), texto: () => f.text() });
        continue;
      }
      if (typeof JSZip === 'undefined') throw new Error('No se pudo cargar la librería para abrir .zip. Verifique la conexión a internet.');
      let zip;
      try { zip = await JSZip.loadAsync(await f.arrayBuffer()); }
      catch (err) { throw new Error(`${f.name}: no es un .zip válido (${err.message})`); }
      Object.values(zip.files)
        .filter(e => !e.dir && !e.name.startsWith('__MACOSX/'))
        .forEach(e => lista.push({ nombre: e.name, buffer: () => e.async('arraybuffer'), texto: () => e.async('string') }));
    }
    return lista;
  }

  async function leerShapefile(shpArch, archivos, avisos) {
    if (typeof shp === 'undefined') throw new Error('No se pudo cargar la librería de Shapefile (shpjs). Verifique la conexión a internet.');
    const base = sinExtension(shpArch.nombre).toLowerCase();
    const hermano = ext => archivos.find(a => extension(a.nombre) === ext && sinExtension(a.nombre).toLowerCase() === base);
    const shx = hermano('shx'), dbf = hermano('dbf'), prjArch = hermano('prj'), cpg = hermano('cpg');

    const prj = prjArch ? await prjArch.texto() : null;
    let sistema = prj ? sistemaDePrj(prj) : null;
    let reproyectar;
    if (sistema === 'otro') {
      // Otra proyección (UTM, otra faja…): shpjs la pasa a lat/lon usando el .prj
      reproyectar = prj;
      sistema = 'geografico';
      const nombre = (/^\s*PROJC\w+\["([^"]+)"/i.exec(prj) || [])[1] || 'desconocido';
      avisos.push(`${shpArch.nombre} está en "${nombre}" y se reproyectó a POSGAR 2007 sin ajuste de datum (puede diferir cerca de 1 m).`);
    }
    // En POSGAR Faja 2 no se le pasa el .prj a shpjs: convertiría a lat/lon tratando
    // POSGAR 94 como WGS84 y se perdería la transformación 94 → 2007.
    const geoms = shp.parseShp(repararShp(await shpArch.buffer(), shx ? await shx.buffer() : null), reproyectar);

    let props = [];
    if (dbf) {
      try { props = shp.parseDbf(await dbf.buffer(), cpg ? (await cpg.texto()).trim() : undefined); }
      catch (err) { avisos.push(`No se pudo leer ${dbf.nombre} (${err.message}); se importó sin atributos.`); }
      if (props.length && props.length !== geoms.length) {
        avisos.push(`${dbf.nombre} no tiene la misma cantidad de registros que el .shp; se importó sin atributos.`);
        props = [];
      }
    }
    return geoms.map((g, i) => ({ geometry: g, properties: props[i] || {}, sistema }));
  }

  async function leerGeoJSON(arch) {
    let gj;
    try { gj = JSON.parse((await arch.texto()).replace(/^﻿/, '')); }
    catch (err) { throw new Error(`no es un JSON válido (${err.message})`); }
    const sistema = sistemaDeGeoJSON(gj);
    const features = !gj ? [] : gj.type === 'FeatureCollection' ? (gj.features || [])
      : gj.type === 'Feature' ? [gj]
      : gj.type ? [{ geometry: gj, properties: {} }] : [];
    return features.filter(f => f && f.geometry).map(f => ({ geometry: f.geometry, properties: f.properties || {}, sistema }));
  }

  // Lee los archivos sin convertir coordenadas: { features: [{ type, geometry, properties, sistema }], avisos }
  async function leerFeatures(fileList) {
    const files = Array.from(fileList || []);
    if (files.length === 0) throw new Error('Seleccione un archivo GeoJSON o Shapefile.');
    const avisos = [];
    const archivos = await expandir(files);
    const shps = archivos.filter(a => extension(a.nombre) === 'shp');
    const jsons = archivos.filter(a => ['json', 'geojson'].includes(extension(a.nombre)));
    if (shps.length + jsons.length === 0) {
      throw new Error('No hay ningún .geojson, .json ni .shp entre los archivos elegidos. Si es un shapefile, seleccione juntos el .shp, .shx, .dbf y .prj, o un .zip que los contenga.');
    }
    const features = [];
    for (const a of [...shps, ...jsons]) {
      try { features.push(...(extension(a.nombre) === 'shp' ? await leerShapefile(a, archivos, avisos) : await leerGeoJSON(a))); }
      catch (err) { throw new Error(`${a.nombre}: ${err.message}`); }
    }
    return { features: features.map(f => ({ type: 'Feature', ...f })), avisos };
  }

  /**
   * Lee los archivos elegidos. Devuelve { poligonos, lineas, puntos, avisos }:
   *   poligonos: [{ nombre, vertices: [[este,norte],...] (sin cierre), ha }]
   *   lineas:    [{ nombre, vertices, props }]
   *   puntos:    [{ nombre, coord: [este,norte], props }]
   * opciones: { sistema: 'posgar2007'|'posgar94', metodo: 'GPAC'|'IGN' }
   */
  async function leer(fileList, opciones) {
    const { features, avisos } = await leerFeatures(fileList);
    return clasificar(features, opciones || {}, avisos);
  }

  // ---------- Coordenadas ----------

  function aPosgar2007(c, sistemaArchivo, opciones) {
    const a = Number(c[0]), b = Number(c[1]);
    if (!isFinite(a) || !isFinite(b)) return null;
    if (Math.abs(a) <= 180 && Math.abs(b) <= 90) {
      const [e, n] = proj4('WGS84', 'EPSG:5344', [a, b]);
      return enFaja2(e, n) ? [cm(e), cm(n)] : null;
    }
    let este, norte;
    if (enFaja2(a, b)) { este = a; norte = b; }
    else if (enFaja2(b, a)) { este = b; norte = a; }
    else return null;
    const sistema = sistemaArchivo || opciones.sistema || 'posgar2007';
    if (sistema === 'posgar94') {
      if (typeof convertirPOSGAR94a2007 !== 'function') throw new Error('Este formulario no admite archivos en POSGAR 94. Expórtelo en POSGAR 2007.');
      const r = convertirPOSGAR94a2007(este, norte, opciones.metodo || 'GPAC');
      este = r.este07; norte = r.norte07;
    }
    return [cm(este), cm(norte)];
  }

  // Área con signo en ejes ESTE/NORTE; positiva = antihorario. Relativa al primer
  // vértice para no perder precisión con coordenadas de millones.
  function areaConSigno(v) {
    const [x0, y0] = v[0] || [0, 0];
    let s = 0;
    for (let i = 0; i < v.length; i++) {
      const [x1, y1] = v[i], [x2, y2] = v[(i + 1) % v.length];
      s += (x1 - x0) * (y2 - y0) - (x2 - x0) * (y1 - y0);
    }
    return s / 2;
  }

  // Normativa catastral: primer vértice al noroeste (mayor NORTE, menor ESTE) y sentido horario
  function ordenarNormativa(v) {
    let r = areaConSigno(v) > 0 ? v.slice().reverse() : v.slice();
    let k = 0;
    r.forEach((p, i) => { if (p[1] > r[k][1] || (p[1] === r[k][1] && p[0] < r[k][0])) k = i; });
    return r.slice(k).concat(r.slice(0, k));
  }

  // ---------- Clasificación por tipo de geometría ----------

  // Campo del que sale el nombre, por prefijo (shapefile trunca a 10 letras: "pertenenci")
  function nombreDe(props, porDefecto) {
    const claves = Object.keys(props);
    const k = claves.find(k => /^(id_?pert|pert)/i.test(k)) || claves.find(k => /^(nombre|name|denom)/i.test(k)) || claves.find(k => /^id$/i.test(k));
    const valor = k === undefined ? undefined : props[k];
    return (valor === undefined || valor === null || typeof valor === 'boolean' || String(valor).trim() === '') ? porDefecto : String(valor).trim();
  }

  function clasificar(features, opciones, avisos) {
    const poligonos = [], lineas = [], puntos = [];
    let enGrados = false;
    const convertir = (c, sistema) => {
      if (Math.abs(c[0]) <= 180 && Math.abs(c[1]) <= 90) enGrados = true;
      return aPosgar2007(c, sistema, opciones);
    };
    const conv = (coords, sistema) => coords.map(c => convertir(c, sistema));
    const sinRepetidos = v => v.filter((p, i) => i === 0 || p[0] !== v[i - 1][0] || p[1] !== v[i - 1][1]);

    const agregarPoligono = (anillos, sistema, nombre) => {
      let v = conv(anillos[0] || [], sistema);
      const fuera = v.filter(p => !p).length;
      if (fuera) { avisos.push(`${nombre}: se descartó, ${fuera} vértice(s) fuera de la Faja 2 de San Juan.`); return; }
      v = sinRepetidos(v);
      if (v.length > 1 && v[0][0] === v[v.length - 1][0] && v[0][1] === v[v.length - 1][1]) v.pop();
      if (v.length < 3 || areaConSigno(v) === 0) { avisos.push(`${nombre}: se descartó, no forma un polígono.`); return; }
      if (anillos.length > 1) avisos.push(`${nombre}: tiene ${anillos.length - 1} hueco(s) interior(es) que no se importan; la superficie incluye los huecos.`);
      v = ordenarNormativa(v);
      poligonos.push({ nombre, vertices: v, ha: Math.abs(areaConSigno(v)) / 10000 });
    };
    const agregarLinea = (coords, sistema, nombre, props) => {
      const v = conv(coords, sistema);
      const fuera = v.filter(p => !p).length;
      if (fuera) { avisos.push(`${nombre}: se descartó, ${fuera} vértice(s) fuera de la Faja 2 de San Juan.`); return; }
      const limpia = sinRepetidos(v);
      if (limpia.length < 2) { avisos.push(`${nombre}: se descartó, tiene menos de 2 vértices.`); return; }
      lineas.push({ nombre, vertices: limpia, props });
    };

    features.forEach((f, i) => {
      const g = f.geometry, t = g.type, n = i + 1;
      if (t === 'Polygon') agregarPoligono(g.coordinates, f.sistema, nombreDe(f.properties, `Polígono ${n}`));
      else if (t === 'MultiPolygon') g.coordinates.forEach((p, j) => agregarPoligono(p, f.sistema, nombreDe(f.properties, `Polígono ${n}`) + (g.coordinates.length > 1 ? ` (parte ${j + 1})` : '')));
      else if (t === 'LineString') agregarLinea(g.coordinates, f.sistema, nombreDe(f.properties, `Línea ${n}`), f.properties);
      else if (t === 'MultiLineString') g.coordinates.forEach((l, j) => agregarLinea(l, f.sistema, nombreDe(f.properties, `Línea ${n}`) + (g.coordinates.length > 1 ? ` (parte ${j + 1})` : ''), f.properties));
      else if (t === 'Point' || t === 'MultiPoint') {
        (t === 'Point' ? [g.coordinates] : g.coordinates).forEach(c => {
          const p = convertir(c, f.sistema);
          puntos.push({ nombre: nombreDe(f.properties, `Punto ${puntos.length + 1}`), coord: p, props: f.properties });
        });
      } else avisos.push(`Elemento ${n}: geometría ${t} no admitida.`);
    });
    if (enGrados && !avisos.some(a => a.includes('se reproyectó'))) {
      avisos.push('El archivo está en lat/lon: la conversión a POSGAR 2007 puede diferir hasta 1 m. Para coordenadas exactas, expórtelo en POSGAR 2007 Faja 2 (EPSG:5344).');
    }
    return { poligonos, lineas, puntos, avisos };
  }

  /**
   * Arma polígonos a partir de vértices sueltos. Agrupa por campo de pertenencia/polígono
   * y ordena por campo de vértice; si los campos vienen cruzados, los intercambia.
   * Respeta la numeración de vértices del archivo (no reordena según normativa).
   */
  function poligonosDePuntos(puntos, avisos) {
    if (puntos.length === 0) return [];
    const claves = Object.keys(puntos[0].props);
    const campo = re => claves.find(k => re.test(k));
    let cGrupo = campo(/^(id_?pert|pert|id_?pol|poligono)/i), cVert = campo(/^(id_?v|vert|orden|nro)/i);
    const agrupar = c => {
      const g = new Map();
      puntos.forEach((p, i) => { const k = c ? String(p.props[c]) : ''; if (!g.has(k)) g.set(k, []); g.get(k).push({ ...p, i }); });
      return g;
    };
    const chicos = g => [...g.values()].every(a => a.length < 3);
    let grupos = agrupar(cGrupo);
    if (cGrupo && chicos(grupos)) {
      if (cVert && !chicos(agrupar(cVert))) [cGrupo, cVert] = [cVert, cGrupo];
      else cGrupo = undefined;
      grupos = agrupar(cGrupo);
    }
    const lista = [];
    grupos.forEach((pts, clave) => {
      const nombre = cGrupo ? `Polígono ${clave}` : `Polígono ${lista.length + 1}`;
      if (cVert) pts.sort((a, b) => (Number(a.props[cVert]) - Number(b.props[cVert])) || a.i - b.i);
      const fuera = pts.filter(p => !p.coord).length;
      if (fuera) { avisos.push(`${nombre}: se descartó, ${fuera} punto(s) fuera de la Faja 2 de San Juan.`); return; }
      const v = pts.map(p => p.coord);
      if (v.length > 1 && v[0][0] === v[v.length - 1][0] && v[0][1] === v[v.length - 1][1]) v.pop();
      if (v.length < 3 || areaConSigno(v) === 0) { avisos.push(`${nombre}: se descartó, no forma un polígono.`); return; }
      lista.push({ nombre, vertices: v, ha: Math.abs(areaConSigno(v)) / 10000 });
    });
    return lista;
  }

  // ---------- Ayudas para los formularios ----------

  // Si hay más de una opción pide elegir. Devuelve el elemento o null si se cancela.
  function elegir(lista, texto, describir) {
    if (lista.length <= 1) return lista[0] || null;
    const max = 20;
    const opciones = lista.slice(0, max).map((x, i) => `${i + 1}. ${describir(x)}`).join('\n') + (lista.length > max ? `\n… y ${lista.length - max} más` : '');
    for (;;) {
      const r = prompt(`${texto} (1 a ${lista.length}):\n\n${opciones}`, '1');
      if (r === null) return null;
      const n = Number(r.trim());
      if (Number.isInteger(n) && n >= 1 && n <= lista.length) return lista[n - 1];
      alert(`Ingrese un número entre 1 y ${lista.length}.`);
    }
  }

  // Lee los archivos de un <input> y devuelve UN polígono, o null si se canceló
  async function leerUnPoligono(idInput, opciones) {
    const r = await leer(document.getElementById(idInput).files, opciones);
    const lista = r.poligonos.length ? r.poligonos : poligonosDePuntos(r.puntos, r.avisos);
    if (lista.length === 0) {
      throw new Error('No se encontró ningún polígono válido en el archivo.' + (r.avisos.length ? '\n\n' + r.avisos.join('\n') : ''));
    }
    const elegido = elegir(lista, `El archivo tiene ${lista.length} polígonos y este formulario admite uno. ¿Cuál importar?`, p => `${p.nombre} (${p.ha.toFixed(2)} ha, ${p.vertices.length} vértices)`);
    return elegido && { ...elegido, avisos: r.avisos };
  }

  // Lee los archivos de un <input> y devuelve UN punto, o null si se canceló
  async function leerUnPunto(idInput, opciones) {
    const r = await leer(document.getElementById(idInput).files, opciones);
    const validos = r.puntos.filter(p => p.coord);
    if (validos.length === 0) {
      throw new Error(r.puntos.length ? 'Los puntos del archivo están fuera de la Faja 2 de San Juan.' : 'El archivo no tiene puntos. Para este dato se necesita una capa de puntos.');
    }
    const elegido = elegir(validos, `El archivo tiene ${validos.length} puntos y se necesita uno. ¿Cuál importar?`, p => `${p.nombre}: ESTE ${p.coord[0].toFixed(2)}, NORTE ${p.coord[1].toFixed(2)}`);
    return elegido && { ...elegido, avisos: r.avisos };
  }

  /**
   * Valida los vértices contra validar_punto.php (mismo criterio que la carga manual).
   * Devuelve [{ color, estado }]; lanza error si alguno no se admite o no se pudo validar.
   */
  async function validarEnProvincia(vertices) {
    const resultado = new Array(vertices.length);
    let siguiente = 0;
    const trabajador = async () => {
      while (siguiente < vertices.length) {
        const i = siguiente++;
        const datos = new FormData();
        datos.append('x', vertices[i][1]);   // x = NORTE
        datos.append('y', vertices[i][0]);   // y = ESTE
        let d;
        try { d = await (await fetch('validar_punto.php', { method: 'POST', body: datos })).json(); }
        catch (err) { throw new Error('No se pudieron validar los vértices contra el límite provincial. Intente nuevamente.'); }
        if (d.error) throw new Error('Error al validar los vértices: ' + d.mensaje);
        if (!d.valido) throw new Error(`El vértice ${i + 1} está a más de 100 km del límite provincial. No se importó el polígono.`);
        resultado[i] = { color: d.color, estado: d.estado_validacion };
      }
    };
    await Promise.all(Array.from({ length: 5 }, trabajador));
    return resultado;
  }

  // Envuelve una importación: deshabilita el botón mientras trabaja y muestra los errores
  async function ejecutar(boton, tarea) {
    const texto = boton.innerHTML;
    boton.disabled = true;
    boton.textContent = 'Importando...';
    try { await tarea(); }
    catch (err) { console.error(err); alert('❌ No se pudo importar:\n\n' + err.message); }
    finally { boton.innerHTML = texto; boton.disabled = false; }
  }

  const textoAvisos = avisos => avisos && avisos.length ? '\n\n⚠️ Avisos:\n' + avisos.join('\n') : '';

  /**
   * Importación completa para formularios que cargan un único polígono en `puntos`.
   *   input:    id del <input type="file">
   *   opciones: { sistema, metodo }
   *   actuales: cantidad de vértices ya cargados (si hay, pide confirmar el reemplazo)
   *   validar:  true para controlar el límite provincial
   *   aplicar:  recibe los puntos con el formato del formulario: { x: NORTE, y: ESTE, z: 0, ... }
   *   nota:     texto extra para el mensaje final
   */
  function importarPoligono(boton, { input, opciones, actuales, validar, aplicar, nota }) {
    return ejecutar(boton, async () => {
      const pol = await leerUnPoligono(input, opciones);
      if (!pol) return;
      const estados = validar ? await validarEnProvincia(pol.vertices) : [];
      if (actuales > 0 && !confirm(`Ya hay ${actuales} vértice(s) cargado(s). ¿Reemplazarlos por "${pol.nombre}"?`)) return;

      aplicar(pol.vertices.map(([este, norte], i) => ({ x: norte, y: este, z: 0, ...(estados[i] || {}) })));

      const avisos = [...pol.avisos];
      const tolerancia = estados.filter(e => e.estado === 'zona_tolerancia').length;
      if (tolerancia) avisos.push(`${tolerancia} vértice(s) están fuera del límite provincial, dentro de la zona de tolerancia (100 km).`);
      alert(`✅ Se importó "${pol.nombre}": ${pol.vertices.length} vértices, ${pol.ha.toFixed(2)} ha (POSGAR 2007).` + (nota ? '\n\n' + nota : '') + textoAvisos(avisos));
    });
  }

  /**
   * Para el botón "Corregir Orden": si 4 puntos { x, y } forman un moño (lados cruzados),
   * devuelve el orden que arma el cuadrilátero; si no, devuelve null.
   */
  function descruzarCuatro(p) {
    if (p.length !== 4) return null;
    const giro = (a, b, c) => Math.sign((b.x - a.x) * (c.y - a.y) - (b.y - a.y) * (c.x - a.x));
    const seCruzan = (a, b, c, d) => giro(a, b, c) * giro(a, b, d) < 0 && giro(c, d, a) * giro(c, d, b) < 0;
    if (seCruzan(p[0], p[1], p[2], p[3])) return [p[0], p[2], p[1], p[3]];
    if (seCruzan(p[1], p[2], p[3], p[0])) return [p[0], p[1], p[3], p[2]];
    return null;
  }

  return { leer, leerFeatures, importarPoligono, leerUnPunto, ejecutar, textoAvisos, aPosgar2007, sistemaDeGeoJSON, descruzarCuatro };
})();
