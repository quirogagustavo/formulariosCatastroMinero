<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>NUEVA SOLICITUD DE PETICIÓN DE MENSURA</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/proj4js/2.8.0/proj4.js"></script>
  <script src="https://unpkg.com/proj4leaflet"></script>
  <script src="https://unpkg.com/leaflet-providers"></script>
  <script src="https://unpkg.com/@turf/turf@6/turf.min.js"></script>
  <script src="https://unpkg.com/shpjs@4.0.4/dist/shp.min.js"></script>
  
  <!-- Funciones de transformación POSGAR -->
  <script src="posgar_transform.js?v=5.0"></script>

  <link href="style.css" rel="stylesheet" type="text/css" /> 
  <style>
            /* Texto de polígonos (solicitudes) */
        .poligono-label {
        color: green;
        font-weight: bold;
        font-size: 16px;
        text-align: center;
        white-space: nowrap;
        }

        /* Texto de pertenencias */
        .pertenencia-label {
        color: blue;
        font-weight: bold;
        font-size: 14px;
        text-align: center;
        white-space: nowrap;
        }

        /* Texto de vértices */
        .vertice-label {
        color: black;
        font-weight: normal;
        font-size: 11px;
        text-align: center;
        white-space: nowrap;
        }
  </style>

</head>
<body class="bg-light">
  <nav class="navbar navbar-expand-lg navbar-dark btn-orange">
    <div class="container-fluid">
      <span class="navbar-text text-white me-auto">
        👤 Usuario: <strong><?php echo htmlspecialchars($_SESSION['usuario']); ?></strong>
      </span>
      <a href="logout.php" class="btn btn-outline-light btn-sm">Cerrar sesión</a>
    </div>
</nav>
  <div class="container py-4 bg-white shadow rounded-3" style="max-width: 1200px;">
    <h1 class="mb-3">NUEVA SOLICITUD DE PETICIÓN DE MENSURA</h1>
    <h4 class="mb-4 text-muted">FORMULARIO DE INGRESO A BASE DE DATOS GEOGRÁFICA</h4>

    <form method="post" action="guardar_formulario_solicitud_peticion_mensura.php" id="formulario" onsubmit="return prepararEnvio()">
      <?php include 'campos_expediente_manual.php'; ?>
      <div class="row g-3">
        <div class="col-md-5">
          <label class="form-label">Expediente SIGED</label>
          <div class="row">
            <div class="col">
              <input type="text" name="reparticion" class="form-control" required placeholder="Repartición">
            </div>
            <div class="col">
              <input type="text" name="num_exp" class="form-control" required placeholder="N° Expte.">
            </div>
          <div class="col">
          <div class="input-group">
              <input type="number" name="ano" class="form-control" required min="1900" max="2100" placeholder="Año">
              <button class="btn btn-outline-secondary" type="button" onclick="buscarExpediente()" title="Buscar expediente">
              🔍
              </button>
          </div>
      </div>
    </div>
      </div>
      <div class="col-md-7">
          <label class="form-label">Iniciador / Asunto</label>
          <input type="text" name="iniciador" class="form-control" required readonly>
        </div>
        
        <div class="col-12">
          <label class="form-label">Nombre de la Mina</label>
          <input type="text" name="denominacion" class="form-control" required readonly>
        </div>

        <div class="col-md-6">
          <label class="form-label">Fecha solicitud</label>
          <input type="date" name="fecha_alta" class="form-control" required>
        </div>

        <div class="col-md-6">
          <label class="form-label">Departamento</label>
          <select name="departamento" class="form-select" required>
            <option value="">-- DEPARTAMENTO --</option>
            <option value="ALBARDON">ALBARDÓN</option>
            <option value="ANGACO">ANGACO</option>
            <option value="CALINGASTA">CALINGASTA</option>
            <option value="CAPITAL">CAPITAL</option>
            <option value="CAUCETE">CAUCETE</option>
            <option value="CHIMBAS">CHIMBAS</option>
            <option value="IGLESIA">IGLESIA</option>
            <option value="JACHAL">JÁCHAL</option>
            <option value="9 DE JULIO">9 DE JULIO</option>
            <option value="POCITO">POCITO</option>
            <option value="RAWSON">RAWSON</option>
            <option value="RIVADAVIA">RIVADAVIA</option>
            <option value="SAN MARTIN">SAN MARTÍN</option>
            <option value="SANTA LUCIA">SANTA LUCÍA</option>
            <option value="SARMIENTO">SARMIENTO</option>
            <option value="ULLUM">ULLUM</option>
            <option value="VALLE FERTIL">VALLE FÉRTIL</option>
            <option value="25 DE MAYO">25 DE MAYO</option>
            <option value="ZONDA">ZONDA</option>
          </select>
        </div>

         <div class="col-12">
          <label class="form-label">Solicitantes <small>-- Usar 00000000000 par ingreso extranjeros --</small></label>
          <div id="solicitantes-container"></div>
          <button type="button" class="btn btn-secondary mt-2" onclick="agregarSolicitante()">+ Agregar otro solicitante</button>
        </div>
                    
  <div class="col-12">
  <label class="form-label">Minerales Descubiertos <small>Puede seleccionar múltiples minerales con tecla control</small></label>
  <select name="minerales[]" class="form-select" multiple required>
    <!-- Opciones de minerales -->
    <option value="1">Oro</option>
    <option value="2">Plata</option>
    <option value="3">Platino</option>
    <option value="4">Mercurio</option>
    <option value="5">Cobre</option>
    <option value="6">Hierro</option>
    <option value="7">Plomo</option>
    <option value="8">Estaño</option>
    <option value="9">Zinc</option>
    <option value="10">Níquel</option>
    <option value="11">Cobalto</option>
    <option value="12">Bismuto</option>
    <option value="13">Manganeso</option>
    <option value="14">Antimonio</option>
    <option value="15">Wolfram</option>
    <option value="16">Aluminio</option>
    <option value="17">Berilio</option>
    <option value="18">Vanadio</option>
    <option value="19">Cadmio</option>
    <option value="20">Tantalio</option>
    <option value="21">Molibdeno</option>
    <option value="22">Litio</option>
    <option value="23">Potasio</option>
    <option value="24">Hulla</option>
    <option value="25">Lignito</option>
    <option value="26">Antracita</option>
    <option value="27">Hidrocarburos Sólidos</option>
    <option value="28">Arsénico</option>
    <option value="29">Cuarzo</option>
    <option value="30">Feldespato</option>
    <option value="31">Mica</option>
    <option value="32">Fluorita</option>
    <option value="33">Fosfatos Calizos</option>
    <option value="34">Azufre</option>
    <option value="35">Boratos</option>
    <option value="36">Piedras Preciosas</option>
    <option value="37">Vapores Endógenos</option>
    <option value="38">Arenas Metalíferas</option>
    <option value="39">Piedras Preciosas (en lechos de ríos)</option>
    <option value="40">Mineral en aguas corrientes (aluviones)</option>
    <option value="41">Mineral en placeres</option>
    <option value="42">Mineral en desmontes, relaves y escoriales</option>
    <option value="43">Salitres</option>
    <option value="44">Salinas</option>
    <option value="45">Turberas</option>
    <option value="46">Metales no comprendidos en 1° Categ.</option>
    <option value="47">Tierras Piritosas y Aluminosas</option>
    <option value="48">Abrasivos</option>
    <option value="49">Ocres</option>
    <option value="50">Resinas</option>
    <option value="51">Esteatitas</option>
    <option value="52">Baritina</option>
    <option value="53">Caparrosas</option>
    <option value="54">Grafito</option>
    <option value="55">Caolín</option>
    <option value="56">Sales Alcalinas o Alcalino Terrosas</option>
    <option value="57">Amianto</option>
    <option value="58">Bentonita</option>
    <option value="59">Zeolitas o Minerales Permutantes</option>
    <option value="60">Piedras Calizas</option>
    <option value="61">Calcáreas</option>
    <option value="62">Margas</option>
    <option value="63">Yeso</option>
    <option value="64">Alabastro</option>
    <option value="65">Mármoles</option>
    <option value="66">Granitos</option>
    <option value="67">Dolomita</option>
    <option value="68">Pizarras</option>
    <option value="69">Areniscas</option>
    <option value="70">Cuarcitas</option>
    <option value="71">Basaltos</option>
    <option value="72">Arenas No Metalíferas</option>
    <option value="73">Cascajo</option>
    <option value="74">Canto Rodado</option>
    <option value="75">Pedregullo</option>
    <option value="76">Grava</option>
    <option value="77">Conchilla</option>
    <option value="78">Piedra Laja</option>
    <option value="79">Ceniza Volcánica</option>
    <option value="80">Perlita</option>
    <option value="81">Piedra Pómez</option>
    <option value="82">Piedra Afilar</option>
    <option value="83">Puzzolanas</option>
    <option value="84">Pórfidos</option>
    <option value="85">Tobas</option>
    <option value="86">Tosca</option>
    <option value="87">Serpentina</option>
    <option value="88">Piedra Sapo</option>
    <option value="89">Loes</option>
    <option value="90">Arcillas Comunes</option>
    <option value="91">Uranio</option>
    <option value="92">Torio</option>
    <option value="93">Carbón</option>
    <option value="94">Sulfato de Aluminio</option>
    <option value="95">Sulfato de Sodio</option>
    <option value="96">Talco</option>
    <option value="97">Diatomita</option>
    <option value="98">Esquistos Bituminosos</option>
    <option value="99">Sulfato de Calcio</option>
    <option value="100">Sulfuro de Hierro</option>
    <option value="101">Sulfato de Magneso</option>
    <option value="102">Blenda</option>
    <option value="103">Galena</option>
    <option value="104">Tungsteno</option>
  </select>
</div>

<div class="col-6">
          <label class="form-label">Tipo de Yacimiento</label>
          <select name="tipo_yacimiento" id="tipo_yacimiento" class="form-select" required onchange="mostrarDescripcionYacimiento()">
          <option value="">-- Seleccionar --</option>
          <option value="diseminado">Diseminado</option>
          <option value="vetiforme">Vetiforme</option>
          <option value="masas">Masas</option>
          <option value="manto">Manto</option>
          <option value="otros">Otros</option>
          </select>
        </div>

        <div class="col-6" id="descripcion_yacimiento_container" style="display: none;">
          <label class="form-label">Describa el tipo de yacimiento</label>
          <input type="text" name="descripcion_yacimiento" class="form-control" placeholder="Describa aquí...">
        </div>
        <div class="col-md-12">
          <label class="form-label">Área total de mensura solicitada (ha)</label>
          <input type="number" step="0.0001" min="0" name="sup_ha" class="form-control" placeholder="0.0000" required>
        </div>
   

      <hr class="my-4" />
<fieldset>
  <!-- Selector de Sistema de Coordenadas -->
  <div class="row g-3 mb-3">
    <div class="col-md-6">
      <label class="form-label fw-bold">Sistema de Coordenadas</label>
      <select id="sistema-coordenadas" class="form-select" onchange="actualizarEtiquetasCoordenadas(); toggleMetodoTransformacionMensura();">
        <option value="posgar2007" selected>POSGAR 2007 (EPSG:5344) - Por defecto</option>
        <option value="posgar94">POSGAR 94 (EPSG:22182) - Se transformará a POSGAR 2007</option>
      </select>
      <small class="text-muted">Seleccione el sistema en el que ingresará las coordenadas</small>
    </div>
    <div class="col-md-6" id="divMetodoTransformacionMensura" style="display: none;">
      <label class="form-label fw-bold">Método de Transformación</label>
      <select id="metodoTransformacionMensura" class="form-select">
        <option value="GPAC" selected>GPAC - Fórmula Local San Juan (Predeterminado)</option>
        <option value="IGN">IGN - Parámetros Oficiales (Helmert 7 parámetros)</option>
      </select>
      <small class="text-muted">GPAC: Gestión Provincial de Agrimensura | IGN: Método oficial del Instituto Geográfico Nacional</small>
    </div>
  </div>
  
  <legend class="h4" id="legend-coordenadas">Ingresar Coordenadas Gauss Krüger Faja 2 POSGAR 2007 (EPSG:5344)</legend>
  <div id="info-sistema" class="alert alert-warning small mt-2" style="display: none;">
    <i class="bi bi-info-circle"></i> Las coordenadas serán transformadas automáticamente a POSGAR 2007 antes de guardar
  </div>
  
  <div class="alert alert-info">
    <h6><strong>📋 NORMATIVA CATASTRAL - Secuencia de Vértices:</strong></h6>
    <ul class="mb-0">
      <li><strong>Primer vértice:</strong> Debe ser el punto más al NOROESTE (mayor Norte, menor Este en caso de empate)</li>
      <li><strong>Secuencia:</strong> Continuar en sentido HORARIO (como las manecillas del reloj)</li>
      <li><strong>Importante:</strong> Esta normativa aplica tanto para el perímetro de mensura como para las pertenencias</li>
    </ul>
  </div>

  <!-- ============================================ -->
  <!-- SECCIÓN 1: PERÍMETRO DE MENSURA (UN SOLO POLÍGONO) -->
  <!-- ============================================ -->
  <div class="card mt-4 border-success">
    <div class="card-header bg-success text-white">
      <h5 class="mb-0"><i class="bi bi-geo-alt-fill"></i> PERÍMETRO DE MENSURA</h5>
      <small>Se calcula automáticamente con las pertenencias ingresadas</small>
    </div>
    <div class="card-body">
      <div class="alert alert-success mb-3">
        El perímetro se genera automáticamente a partir de las pertenencias cargadas. Ingrese solo las pertenencias; el sistema calculará el perímetro de mensura con la envolvente exterior.
      </div>
      <div id="perimetro-legacy" style="display:none;">
      
      <!-- Opción 1: Importar desde CSV -->
      <h6 class="text-success"><i class="bi bi-file-earmark-arrow-up"></i> Opción A: Importar desde archivo CSV</h6>
      <div class="col-md-8 mb-3">
        <div class="input-group">
          <input type="file" id="csvSolicitudMensura" accept=".csv" class="form-control">
          <button type="button" class="btn btn-success" onclick="importarSolicitudMensura()">
            <i class="bi bi-upload"></i> Importar Perímetro
          </button>
        </div>
        <small class="form-text text-muted">
          Formato: <code>id_mensura;id_vertice;este;norte</code><br>
          Ejemplo: <code>1;1;2457558,74;6557062,97</code>
        </small>
      </div>

      <div class="text-center my-3">
        <strong>-- O --</strong>
      </div>

      <!-- Opción 2: Ingreso manual -->
      <h6 class="text-success"><i class="bi bi-pencil-square"></i> Opción B: Ingreso manual de vértices</h6>
      <div class="row g-3 align-items-end">
        <div class="col-md-3">
          <label class="form-label fw-bold">X (NORTE)</label>
          <input type="number" id="y_perimetro" class="form-control" step="0.01" placeholder="2XXXXXX.XX">
          <small class="text-muted">Debe comenzar con 2</small>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-bold">Y (ESTE)</label>
          <input type="number" id="x_perimetro" class="form-control" step="0.01" placeholder="6XXXXXX.XX">
          <small class="text-muted">Debe comenzar con 6</small>
        </div>
        <div class="col-md-6">
          <div class="d-flex gap-2">
            <button type="button" onclick="agregarPuntoPerimetro()" class="btn btn-success flex-fill">
              <i class="bi bi-plus-circle"></i> Agregar Punto
            </button>
            <button type="button" onclick="eliminarUltimoPuntoPerimetro()" class="btn btn-danger flex-fill">
              <i class="bi bi-trash"></i> Eliminar Último
            </button>
          </div>
          <div class="d-flex gap-2 mt-2">
            <button type="button" onclick="finalizarPerimetroManual()" class="btn btn-primary flex-fill">
              <i class="bi bi-check-circle-fill"></i> FINALIZAR PERÍMETRO
            </button>
            <button type="button" onclick="limpiarPerimetro()" class="btn btn-secondary flex-fill">
              <i class="bi bi-x-circle"></i> Limpiar
            </button>
          </div>
        </div>
      </div>

      <!-- Tabla de puntos del perímetro -->
      <div class="row mt-3" id="tabla-perimetro-container" style="display: none;">
        <div class="col-12">
          <h6 class="text-success">Vértices del Perímetro:</h6>
          <div class="table-responsive">
            <table class="table table-sm table-striped table-bordered">
              <thead class="table-success">
                <tr>
                  <th style="width: 15%;">Vértice</th>
                  <th style="width: 35%;">X (ESTE)</th>
                  <th style="width: 35%;">Y (NORTE)</th>
                  <th style="width: 15%;">Acciones</th>
                </tr>
              </thead>
              <tbody id="tabla-perimetro-body">
                <!-- Se llenará dinámicamente -->
              </tbody>
            </table>
          </div>
        </div>
      </div>
      </div>
    </div>
  </div>

  <!-- ============================================ -->
  <!-- SECCIÓN 2: PERTENENCIAS (VARIOS POLÍGONOS) -->
  <!-- ============================================ -->
  <div class="card mt-4 border-primary">
    <div class="card-header bg-primary text-white">
      <h5 class="mb-0"><i class="bi bi-square-fill"></i> PERTENENCIAS</h5>
      <small>Ingrese los polígonos de las pertenencias dentro del área de mensura (PUEDEN SER VARIOS POLÍGONOS)</small>
    </div>
    <div class="card-body">
      
      <!-- Opción 1: Importar desde CSV -->
      <h6 class="text-primary"><i class="bi bi-file-earmark-arrow-up"></i> Opción A: Importar desde archivo (CSV, JSON/GeoJSON o Shapefile)</h6>
      <div class="col-md-8 mb-3">
        <div class="input-group">
          <input type="file" id="csvFile" accept=".csv,.json,.geojson,.zip,.shp,.dbf,.prj" multiple class="form-control">
          <button type="button" class="btn btn-primary" onclick="importarDesdeCSV()">
            <i class="bi bi-upload"></i> Importar Pertenencias
          </button>
        </div>
        <small class="form-text text-muted">
          Formato: <code>id_solicitud;id_pertenencia;id_vertice;este;norte</code><br>
          Ejemplo: <code>1;P1;1;2457558,74;6557062,97</code><br>
          JSON/GeoJSON: polígonos, multipolígonos o puntos (vértices agrupados por pertenencia). Shapefile: <code>.zip</code> con .shp/.dbf/.prj, o seleccione juntos los archivos .shp, .shx, .dbf y .prj (recomendado).<br>
          Coordenadas en el sistema seleccionado arriba, o geográficas (lat/lon WGS84) que se convierten automáticamente.
        </small>
      </div>

      <div class="text-center my-3">
        <strong>-- O --</strong>
      </div>

      <!-- Opción 2: Ingreso manual -->
      <h6 class="text-primary"><i class="bi bi-pencil-square"></i> Opción B: Ingreso manual de vértices</h6>
      <div class="row g-3 align-items-end">
        <div class="col-md-3">
          <label class="form-label fw-bold">X (NORTE)</label>
          <input type="number" id="y_pertenencia" class="form-control" step="0.01" placeholder="2XXXXXX.XX">
          <small class="text-muted">Debe comenzar con 2</small>
        </div>
        <div class="col-md-3">
          <label class="form-label fw-bold">Y (ESTE)</label>
          <input type="number" id="x_pertenencia" class="form-control" step="0.01" placeholder="6XXXXXX.XX">
          <small class="text-muted">Debe comenzar con 6</small>
        </div>
        <div class="col-md-6">
          <div class="d-flex gap-2">
            <button type="button" onclick="agregarPuntoPertenencia()" class="btn btn-primary flex-fill">
              <i class="bi bi-plus-circle"></i> Agregar Punto
            </button>
            <button type="button" onclick="eliminarUltimoPuntoPertenencia()" class="btn btn-danger flex-fill">
              <i class="bi bi-trash"></i> Eliminar Último
            </button>
          </div>
          <div class="d-flex gap-2 mt-2">
            <button type="button" onclick="finalizarPertenenciaManual()" class="btn btn-success flex-fill">
              <i class="bi bi-check-circle-fill"></i> FINALIZAR PERTENENCIA
            </button>
            <button type="button" onclick="limpiarPertenencia()" class="btn btn-secondary flex-fill">
              <i class="bi bi-x-circle"></i> Limpiar
            </button>
          </div>
        </div>
      </div>

      <!-- Tabla de puntos de la pertenencia actual -->
      <div class="row mt-3" id="tabla-pertenencia-container" style="display: none;">
        <div class="col-12">
          <h6 class="text-primary">Vértices de la Pertenencia Actual:</h6>
          <div class="table-responsive">
            <table class="table table-sm table-striped table-bordered">
              <thead class="table-primary">
                <tr>
                  <th style="width: 15%;">Vértice</th>
                  <th style="width: 35%;">X (ESTE)</th>
                  <th style="width: 35%;">Y (NORTE)</th>
                  <th style="width: 15%;">Acciones</th>
                </tr>
              </thead>
              <tbody id="tabla-pertenencia-body">
                <!-- Se llenará dinámicamente -->
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

      <div class="col-12 mt-3">
        <div class="d-flex gap-2">
          <button type="button" onclick="analizarPoligonosImportados()" class="btn btn-info">
            🔍 Analizar Secuencia de Polígonos
          </button>
          <small class="align-self-center text-muted">Verificar que los polígonos importados cumplan con la normativa catastral</small>
        </div>
      </div>

      
      <input type="hidden" name="solicitudes_mensura" id="solicitudes_mensura">
      <input type="hidden" name="multipoligonos" id="multipoligonos">
      <input type="hidden" name="sistema_coordenadas" id="sistema_coordenadas_hidden">
      
      <!-- Vista previa de transformación de coordenadas -->
      <div id="preview-transformacion" class="mt-3" style="display: none;"></div>
      
      <div id="map"></div>

      <ul class="mt-3" id="listaPuntos"></ul>   

      <input type="hidden" name="nroexpediente_usado">

      <br>
      <h3>Verificación de condiciones para ingreso a la base de datos</h3>
  <div class="col-md-10">
  <div class="condicion">
    <div class="etiqueta">Labor legal ubicada dentro de los límites del área a mensurar.</div>
    <label class="switch">
      <input type="checkbox" id="cond1" onchange="verificarTodos()">
      <span class="slider"></span>
    </label>
  </div>

  <div class="condicion">
    <div class="etiqueta">Pertenencias solicitadas ubicadas dentro del área de la manifestación de descubrimiento.</div>
    <label class="switch">
      <input type="checkbox" id="cond2" onchange="verificarTodos()">
      <span class="slider"></span>
    </label>
  </div>

  <div class="condicion">
    <div class="etiqueta">El área de las pertenencias es acorde al tipo de yacimiento y mineral.</div>
    <label class="switch">
      <input type="checkbox" id="cond3" onchange="verificarTodos()">
      <span class="slider"></span>
    </label>
  </div>

  <div class="condicion">
    <div class="etiqueta">Secuencia de vértices pertenencias correcta.</div>
    <label class="switch">
      <input type="checkbox" id="cond4" onchange="verificarTodos()">
      <span class="slider"></span>
    </label>
  </div>

 </div>

      <hr class="my-4">
      
      <!-- PANEL DE VERIFICACIÓN FINAL -->
      <div class="alert alert-info mb-4">
        <h5 class="mb-3">📊 Verificación Final - Datos a Persistir</h5>
        <div class="row">
          <div class="col-md-6">
            <small><strong>🟢 Perímetro de Mensura:</strong></small>
            <ul class="small mb-0">
              <li id="verif-perimetro-vertices">Vértices: -</li>
              <li id="verif-perimetro-area">Área: -</li>
              <li id="verif-perimetro-superficie">Superficie declarada: -</li>
            </ul>
          </div>
          <div class="col-md-6">
            <small><strong>🔵 Pertenencias:</strong></small>
            <ul class="small mb-0" id="verif-pertenencias">
              <li>-</li>
            </ul>
          </div>
        </div>
      </div>

      <div class="row mt-4">
        <div class="col-auto">
          <button type="submit" id="btnEnviar" class="btn btn-success" disabled>Enviar Formulario</button>
        </div>
        <div class="col-auto">
          <button type="button" id="btnRechazo" class="btn btn-danger" disabled>Observar Expediente</button>
        </div>
      </div>
    </form>
  </div>

  <script src="mapa_tipo2.js?ver2"></script>
    <script src="expediente.js"></script>
    <script src="expediente_tipo2.js"></script>
    <script src="solicitante.js"></script>
  <script>
  let multipoligonos = [];
  let solicitudesMensura = [];
  let layersPoligonos = [];
  let layersSolicitudes = [];
  // Rótulos (nombre y números de vértice) de cada capa, para poder borrarlos al redibujar
  let etiquetasPoligonos = [];
  let etiquetasSolicitudes = [];
  // Para ingreso manual temporal - PERÍMETRO
  let perimetroVertices = [];
  let perimetroLayers = [];
  // Para ingreso manual temporal - PERTENENCIAS
  let pertenenciaVertices = [];
  let pertenenciaLayers = [];

// Definiciones de proyecciones (ahora en posgar_transform.js)

    const crs22182 = new L.Proj.CRS('EPSG:22182',
    proj4.defs('EPSG:22182'),
    {
      origin: [2200000, 0],
      resolutions: [1024, 512, 256, 128, 64, 32, 16, 8, 4, 2, 1],
    }
    );

    const fromProjection = proj4("EPSG:22182");
    const toProjection = proj4("WGS84"); 

// Dibujar pertinencias con id_vertice
// Dibujar multipolígonos con id_vertice
function dibujarMultipoligonos(){
  layersPoligonos.forEach(l=>map.removeLayer(l));
  layersPoligonos=[];
  etiquetasPoligonos.forEach(l=>map.removeLayer(l));
  etiquetasPoligonos=[];

  multipoligonos.forEach(pol=>{
    if(pol.vertices.length<3) return;
    const coords = pol.vertices.map(p=>{
      // proj4 espera [ESTE, NORTE] = [Y, X] porque p.x=NORTE, p.y=ESTE
      const [lon,lat]=proj4(fromProjection,toProjection,[p.y,p.x]);
      return [lat,lon];
    });

    const layer = L.polygon(coords, {
        color: 'blue',     
        weight: 1,         
        fill: true,        
        dashArray: '4,6'   
      }).addTo(map);
    layersPoligonos.push(layer);

    const latCentroid = coords.reduce((sum,c)=>sum+c[0],0)/coords.length;
    const lonCentroid = coords.reduce((sum,c)=>sum+c[1],0)/coords.length;
   
   
    etiquetasPoligonos.push(L.marker([latCentroid,lonCentroid],{
    icon: L.divIcon({
    className: 'pertenencia-label',
    html: `Pertenencia ${pol.id_p}`
    })
    }).addTo(map));

    pol.vertices.forEach(p=>{
      const [lon,lat] = proj4(fromProjection,toProjection,[p.y,p.x]);
      etiquetasPoligonos.push(L.marker([lat,lon],{
    icon: L.divIcon({
        className: 'vertice-label',
        html: `${p.id_v}`,
        iconAnchor: [-5, -5] 
    })
    }).addTo(map));
    });
  });
  ajustarVista(); 
  actualizarLista();
}

// Dibujar solicitudes con id_vertice
function dibujarSolicitudes(){
  layersSolicitudes.forEach(l=>map.removeLayer(l));
  layersSolicitudes=[];
  etiquetasSolicitudes.forEach(l=>map.removeLayer(l));
  etiquetasSolicitudes=[];

  solicitudesMensura.forEach(pol=>{
    if(!pol.vertices || pol.vertices.length<3) return;

    const coords = pol.vertices.map(p=>{ 
      const [lon,lat]=proj4(fromProjection,toProjection,[p.y,p.x]); 
      return [lat,lon]; 
    });

    const layer = L.polygon(coords, { color:'green', weight:5, fill:false }).addTo(map);
    layersSolicitudes.push(layer);

    const latCentroid = coords.reduce((s,c)=>s+c[0],0)/coords.length;
    const lonCentroid = coords.reduce((s,c)=>s+c[1],0)/coords.length;
    etiquetasSolicitudes.push(L.marker([latCentroid,lonCentroid],{
    icon: L.divIcon({
        className: 'poligono-label',
        html: `Polígono ${pol.id_mensura}`
    })
    }).addTo(map));

    
    pol.vertices.forEach(p=>{
      const [lon,lat] = proj4(fromProjection,toProjection,[p.y,p.x]);
      etiquetasSolicitudes.push(L.marker([lat,lon],{
        icon: L.divIcon({
        className: 'vertice-label',
        html: `${p.id_v}`
        })
        }).addTo(map));
        });
      });

  ajustarVista(); 
  actualizarLista();
}

/**
 * Actualiza las etiquetas según el sistema de coordenadas seleccionado
 */
function actualizarEtiquetasCoordenadas() {
  const sistema = document.getElementById('sistema-coordenadas').value;
  const legend = document.getElementById('legend-coordenadas');
  const infoSistema = document.getElementById('info-sistema');
  
  if (sistema === 'posgar2007') {
    if (legend) legend.textContent = 'Ingresar Coordenadas Gauss Krüger Faja 2 POSGAR 2007 (EPSG:5344)';
    if (infoSistema) infoSistema.style.display = 'none';
  } else {
    if (legend) legend.textContent = 'Ingresar Coordenadas Gauss Krüger Faja 2 POSGAR 94 (EPSG:22182)';
    if (infoSistema) infoSistema.style.display = 'block';
  }
}

/**
 * Muestra u oculta el selector de método de transformación según el sistema de coordenadas
 */
function toggleMetodoTransformacionMensura() {
  const sistema = document.getElementById('sistema-coordenadas').value;
  const divMetodo = document.getElementById('divMetodoTransformacionMensura');
  
  if (sistema === 'posgar94') {
    // POSGAR 94 - Mostrar selector de método
    divMetodo.style.display = 'block';
  } else {
    // POSGAR 2007 - Ocultar selector de método
    divMetodo.style.display = 'none';
  }
}

// ============================================
// FUNCIONES PARA PERÍMETRO DE MENSURA
// ============================================
function agregarPuntoPerimetro(){
  const sistema = document.getElementById('sistema-coordenadas').value;
  const ix = document.getElementById('x_perimetro');
  const iy = document.getElementById('y_perimetro');
  let x = parseFloat(ix.value);
  let y = parseFloat(iy.value);
  
  // Validaciones
  if (isNaN(x) || isNaN(y)){
    alert('Por favor ingresa valores numéricos válidos para X e Y');
    return;
  }
  
  // Validar que X (ESTE) comience con 2
  // Nota: y_perimetro contiene ESTE (Y), x_perimetro contiene NORTE (X)
  if (y < 2000000 || y >= 3000000){
    alert('⚠️ ERROR: La coordenada Y (ESTE) debe comenzar con 2\nEjemplo: 2492370.69');
    iy.focus();
    return;
  }
  
  // Validar que X (NORTE) comience con 6
  if (x < 6000000 || x >= 7000000){
    alert('⚠️ ERROR: La coordenada X (NORTE) debe comenzar con 6\nEjemplo: 6677723.20');
    ix.focus();
    return;
  }
  
  // Convertir si es POSGAR 94
  if (sistema === 'posgar94') {
    const metodoSeleccionado = document.getElementById('metodoTransformacionMensura').value;
    const convertido = convertirPOSGAR94a2007(y, x, metodoSeleccionado);
    y = convertido.este07;
    x = convertido.norte07;
    alert(`✅ Coordenadas convertidas de POSGAR 94 a POSGAR 2007:\nMétodo: ${metodoSeleccionado}\n\nESTE: ${y.toFixed(2)}\nNORTE: ${x.toFixed(2)}`);
  }
  
  // Validar que solo haya UN perímetro
  if (solicitudesMensura.length > 0){
    alert('Ya existe un perímetro de mensura. Si desea modificarlo, primero elimínelo de la lista.');
    return;
  }
  
  perimetroVertices.push({ id_v: perimetroVertices.length + 1, x, y });
  actualizarTablaPerimetro();
  dibujarTemporalPerimetro();
  ix.value = '';
  iy.value = '';
}

function eliminarUltimoPuntoPerimetro(){
  if (perimetroVertices.length === 0){
    alert('No hay puntos del perímetro para eliminar');
    return;
  }
  perimetroVertices.pop();
  actualizarTablaPerimetro();
  dibujarTemporalPerimetro();
}

function eliminarPuntoPerimetroPorIndice(indice){
  if (confirm(`¿Está seguro de eliminar el vértice ${indice + 1}?`)){
    perimetroVertices.splice(indice, 1);
    // Renumerar vértices
    perimetroVertices.forEach((v, i) => v.id_v = i + 1);
    actualizarTablaPerimetro();
    dibujarTemporalPerimetro();
  }
}

function hacerZoomPerimetro(indice){
  if (indice >= 0 && indice < perimetroVertices.length){
    const punto = perimetroVertices[indice];
    // Convertir coordenadas de POSGAR 2007 a WGS84 para el mapa
    const [lon, lat] = proj4(fromProjection, toProjection, [punto.y, punto.x]);
    // Hacer zoom al punto con nivel 17 (bastante cerca)
    map.setView([lat, lon], 17);
  }
}

function actualizarTablaPerimetro(){
  const container = document.getElementById('tabla-perimetro-container');
  const tbody = document.getElementById('tabla-perimetro-body');
  
  if (perimetroVertices.length === 0){
    container.style.display = 'none';
    tbody.innerHTML = '';
    return;
  }
  
  container.style.display = 'block';
  tbody.innerHTML = '';
  
  perimetroVertices.forEach((punto, index) => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td class="text-center"><strong>V${punto.id_v}</strong></td>
      <td>${punto.y.toFixed(2)}</td>
      <td>${punto.x.toFixed(2)}</td>
      <td class="text-center">
        <button type="button" class="btn btn-primary btn-sm me-1" onclick="hacerZoomPerimetro(${index})" title="Hacer zoom al punto">
          🔍
        </button>
        <button type="button" class="btn btn-danger btn-sm" onclick="eliminarPuntoPerimetroPorIndice(${index})" title="Eliminar punto">
          <i class="bi bi-trash"></i>
        </button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function limpiarPerimetro(){
  perimetroVertices = [];
  perimetroLayers.forEach(l=>map.removeLayer(l));
  perimetroLayers = [];
  actualizarTablaPerimetro();
}

function dibujarTemporalPerimetro(){
  // eliminar capas previas
  perimetroLayers.forEach(l=>map.removeLayer(l));
  perimetroLayers = [];
  if (perimetroVertices.length === 0) return;

  const coords = perimetroVertices.map(p=>{ const [lon,lat]=proj4(fromProjection,toProjection,[p.y,p.x]); return [lat,lon]; });

  perimetroVertices.forEach(p=>{
    const [lon,lat] = proj4(fromProjection,toProjection,[p.y,p.x]);
    const m = L.marker([lat,lon],{
      icon: L.divIcon({ className: 'vertice-label', html: p.id_v })
    }).addTo(map);
    perimetroLayers.push(m);
  });

  if (perimetroVertices.length > 2){
    const layer = L.polygon(coords, { color:'green', weight:4, fill:false }).addTo(map);
    perimetroLayers.push(layer);
  }
}

function finalizarPerimetroManual(){
  if (perimetroVertices.length < 3){
    alert('Un polígono necesita al menos 3 vértices');
    return;
  }
  
  // Validar que no exista ya un perímetro
  if (solicitudesMensura.length > 0){
    alert('Ya existe un perímetro de mensura. Si desea reemplazarlo, primero elimínelo de la lista.');
    return;
  }
  
  // generar id único
  const pol = { id_mensura: 1, vertices: perimetroVertices.slice(), sup_decl: 0, sup_graf_ha: 0 };
  solicitudesMensura.push(pol);
  document.getElementById('solicitudes_mensura').value = JSON.stringify(solicitudesMensura);
  limpiarPerimetro();
  dibujarSolicitudes();
  alert('✅ Perímetro de mensura finalizado correctamente');
  
  // Preguntar si solo hay una pertenencia
  preguntarPertenenciaUnica();
}

/**
 * Pregunta al usuario si la mensura tiene una sola pertenencia
 * Si responde afirmativamente, crea automáticamente la pertenencia con las coordenadas del perímetro
 */
function preguntarPertenenciaUnica() {
  const respuesta = confirm('¿Esta mensura tiene una sola pertenencia?\n\nSi responde SÍ, se creará automáticamente una pertenencia con las mismas coordenadas del perímetro.');
  
  if (respuesta) {
    crearPertenenciaAutomatica();
  }
}

/**
 * Crea automáticamente una pertenencia con las coordenadas del perímetro
 */
function crearPertenenciaAutomatica() {
  if (solicitudesMensura.length === 0) {
    alert('⚠️ ERROR: No existe un perímetro de mensura.');
    return;
  }
  
  // Verificar que no existan pertenencias ya creadas
  if (multipoligonos.length > 0) {
    const confirmar = confirm('⚠️ ADVERTENCIA: Ya existen pertenencias creadas.\n\n¿Desea crear una nueva pertenencia con las coordenadas del perímetro de todas formas?');
    if (!confirmar) return;
  }
  
  const perimetro = solicitudesMensura[0];
  
  // Solicitar ID de solicitud
  const id_sol = prompt('Ingrese ID de Solicitud (número):', '1');
  if (!id_sol) {
    alert('⚠️ Operación cancelada: No se ingresó ID de Solicitud.');
    return;
  }
  
  // Solicitar ID de pertenencia
  const id_pert = prompt('Ingrese ID de Pertenencia (ej: P1, P2, etc.):', 'P1');
  if (!id_pert) {
    alert('⚠️ Operación cancelada: No se ingresó ID de Pertenencia.');
    return;
  }
  
  // Crear objeto de pertenencia con las mismas coordenadas del perímetro
  const pertenencia = {
    id_sol: id_sol,
    id_p: id_pert,
    vertices: perimetro.vertices.slice(), // Copiar los vértices del perímetro
    sup_decl: 0,
    sup_graf_ha: 0
  };
  
  multipoligonos.push(pertenencia);
  document.getElementById('multipoligonos').value = JSON.stringify(multipoligonos);
  
  dibujarMultipoligonos();
  actualizarLista();
  
  alert('✅ Pertenencia ' + id_pert + ' creada automáticamente con las coordenadas del perímetro');
}

// ============================================
// FUNCIONES PARA PERTENENCIAS
// ============================================
function agregarPuntoPertenencia(){
  const sistema = document.getElementById('sistema-coordenadas').value;
  const ix = document.getElementById('x_pertenencia');
  const iy = document.getElementById('y_pertenencia');
  let x = parseFloat(ix.value);
  let y = parseFloat(iy.value);
  
  // Validaciones
  if (isNaN(x) || isNaN(y)){
    alert('Por favor ingresa valores numéricos válidos para X e Y');
    return;
  }
  
  // Validar que X (ESTE) comience con 2
  // Nota: y_pertenencia contiene ESTE (Y), x_pertenencia contiene NORTE (X)
  if (y < 2000000 || y >= 3000000){
    alert('⚠️ ERROR: La coordenada Y (ESTE) debe comenzar con 2\nEjemplo: 2492370.69');
    iy.focus();
    return;
  }
  
  // Validar que X (NORTE) comience con 6
  if (x < 6000000 || x >= 7000000){
    alert('⚠️ ERROR: La coordenada X (NORTE) debe comenzar con 6\nEjemplo: 6677723.20');
    ix.focus();
    return;
  }
  
  // Convertir si es POSGAR 94
  if (sistema === 'posgar94') {
    const metodoSeleccionado = document.getElementById('metodoTransformacionMensura').value;
    const convertido = convertirPOSGAR94a2007(y, x, metodoSeleccionado);
    y = convertido.este07;
    x = convertido.norte07;
    alert(`✅ Coordenadas convertidas de POSGAR 94 a POSGAR 2007:\nMétodo: ${metodoSeleccionado}\n\nESTE: ${y.toFixed(2)}\nNORTE: ${x.toFixed(2)}`);
  }
  
  pertenenciaVertices.push({ id_v: pertenenciaVertices.length + 1, x, y });
  actualizarTablaPertenencia();
  dibujarTemporalPertenencia();
  ix.value = '';
  iy.value = '';
}

function eliminarUltimoPuntoPertenencia(){
  if (pertenenciaVertices.length === 0){
    alert('No hay puntos de la pertenencia para eliminar');
    return;
  }
  pertenenciaVertices.pop();
  actualizarTablaPertenencia();
  dibujarTemporalPertenencia();
}

function eliminarPuntoPertenenciaPorIndice(indice){
  if (confirm(`¿Está seguro de eliminar el vértice ${indice + 1}?`)){
    pertenenciaVertices.splice(indice, 1);
    // Renumerar vértices
    pertenenciaVertices.forEach((v, i) => v.id_v = i + 1);
    actualizarTablaPertenencia();
    dibujarTemporalPertenencia();
  }
}

function hacerZoomPertenencia(indice){
  if (indice >= 0 && indice < pertenenciaVertices.length){
    const punto = pertenenciaVertices[indice];
    // Convertir coordenadas de POSGAR 2007 a WGS84 para el mapa
    const [lon, lat] = proj4(fromProjection, toProjection, [punto.y, punto.x]);
    // Hacer zoom al punto con nivel 17 (bastante cerca)
    map.setView([lat, lon], 17);
  }
}

function actualizarTablaPertenencia(){
  const container = document.getElementById('tabla-pertenencia-container');
  const tbody = document.getElementById('tabla-pertenencia-body');
  
  if (pertenenciaVertices.length === 0){
    container.style.display = 'none';
    tbody.innerHTML = '';
    return;
  }
  
  container.style.display = 'block';
  tbody.innerHTML = '';
  
  pertenenciaVertices.forEach((punto, index) => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td class="text-center"><strong>V${punto.id_v}</strong></td>
      <td>${punto.y.toFixed(2)}</td>
      <td>${punto.x.toFixed(2)}</td>
      <td class="text-center">
        <button type="button" class="btn btn-primary btn-sm me-1" onclick="hacerZoomPertenencia(${index})" title="Hacer zoom al punto">
          🔍
        </button>
        <button type="button" class="btn btn-danger btn-sm" onclick="eliminarPuntoPertenenciaPorIndice(${index})" title="Eliminar punto">
          <i class="bi bi-trash"></i>
        </button>
      </td>
    `;
    tbody.appendChild(tr);
  });
}

function limpiarPertenencia(){
  pertenenciaVertices = [];
  pertenenciaLayers.forEach(l=>map.removeLayer(l));
  pertenenciaLayers = [];
  actualizarTablaPertenencia();
}

function dibujarTemporalPertenencia(){
  // eliminar capas previas
  pertenenciaLayers.forEach(l=>map.removeLayer(l));
  pertenenciaLayers = [];
  if (pertenenciaVertices.length === 0) return;

  const coords = pertenenciaVertices.map(p=>{ const [lon,lat]=proj4(fromProjection,toProjection,[p.y,p.x]); return [lat,lon]; });

  pertenenciaVertices.forEach(p=>{
    const [lon,lat] = proj4(fromProjection,toProjection,[p.y,p.x]);
    const m = L.marker([lat,lon],{
      icon: L.divIcon({ className: 'vertice-label', html: p.id_v })
    }).addTo(map);
    pertenenciaLayers.push(m);
  });

  if (pertenenciaVertices.length > 2){
    const layer = L.polygon(coords, { color:'blue', weight:4, fill:false, dashArray: '4,6' }).addTo(map);
    pertenenciaLayers.push(layer);
  }
}

// ============================================
// FUNCIONES DE VALIDACIÓN GEOMÉTRICA
// ============================================

/**
 * Verifica si un punto está dentro de un polígono usando el algoritmo Ray Casting
 * @param {Object} punto - {x, y}
 * @param {Array} poligono - Array de {x, y}
 * @return {boolean} true si el punto está dentro o en el borde del polígono
 */
function puntoEnPoligono(punto, poligono) {
  let x = punto.x, y = punto.y;
  let dentro = false;
  
  for (let i = 0, j = poligono.length - 1; i < poligono.length; j = i++) {
    let xi = poligono[i].x, yi = poligono[i].y;
    let xj = poligono[j].x, yj = poligono[j].y;
    
    // Verificar si el punto está en el borde del polígono (tolerancia de 0.01 metros)
    if (puntoEnSegmento(punto, poligono[i], poligono[j], 0.01)) {
      return true;
    }
    
    let intersecta = ((yi > y) != (yj > y)) && (x < (xj - xi) * (y - yi) / (yj - yi) + xi);
    if (intersecta) dentro = !dentro;
  }
  
  return dentro;
}

/**
 * Verifica si un punto está en un segmento de línea
 */
function puntoEnSegmento(punto, p1, p2, tolerancia) {
  let d1 = distancia(punto, p1);
  let d2 = distancia(punto, p2);
  let lineaLen = distancia(p1, p2);
  
  return Math.abs(d1 + d2 - lineaLen) < tolerancia;
}

/**
 * Calcula la distancia euclidiana entre dos puntos
 */
function distancia(p1, p2) {
  return Math.sqrt(Math.pow(p2.x - p1.x, 2) + Math.pow(p2.y - p1.y, 2));
}

/**
 * Verifica si todos los vértices de un polígono están dentro de otro polígono
 * @param {Array} poligonoInterior - Array de {x, y}
 * @param {Array} poligonoExterior - Array de {x, y}
 * @return {Object} {valido: boolean, mensaje: string}
 */
function poligonoEnPoligono(poligonoInterior, poligonoExterior) {
  // Caso especial: si los polígonos son idénticos (mensura con una sola pertenencia)
  if (poligonosIguales(poligonoInterior, poligonoExterior)) {
    return {
      valido: true,
      mensaje: 'Perímetro y pertenencia coinciden (mensura de una sola pertenencia)'
    };
  }
  
  // Verificar que todos los vértices del polígono interior estén dentro del exterior
  for (let i = 0; i < poligonoInterior.length; i++) {
    if (!puntoEnPoligono(poligonoInterior[i], poligonoExterior)) {
      return {
        valido: false,
        mensaje: `El vértice ${i + 1} de la pertenencia (X: ${poligonoInterior[i].x.toFixed(2)}, Y: ${poligonoInterior[i].y.toFixed(2)}) está FUERA del perímetro de mensura`
      };
    }
  }
  
  return {
    valido: true,
    mensaje: 'Todos los vértices de la pertenencia están dentro del perímetro'
  };
}

/**
 * Verifica si dos polígonos son idénticos (mismos vértices, puede variar el orden)
 */
function poligonosIguales(poli1, poli2) {
  if (poli1.length !== poli2.length) return false;
  
  const tolerancia = 0.01; // 1 cm de tolerancia
  
  // Verificar si cada punto de poli1 existe en poli2
  for (let p1 of poli1) {
    let encontrado = false;
    for (let p2 of poli2) {
      if (Math.abs(p1.x - p2.x) < tolerancia && Math.abs(p1.y - p2.y) < tolerancia) {
        encontrado = true;
        break;
      }
    }
    if (!encontrado) return false;
  }
  
  return true;
}

function finalizarPertenenciaManual(){
  if (pertenenciaVertices.length < 3){
    alert('Una pertenencia necesita al menos 3 vértices');
    return;
  }

  // Solicitar ID de solicitud y ID de pertenencia
  const id_sol = prompt('Ingrese ID de Solicitud (número):', '1');
  if (!id_sol) return;
  
  const id_pert = prompt('Ingrese ID de Pertenencia (ej: P1, P2, etc.):', 'P' + (multipoligonos.length + 1));
  if (!id_pert) return;
  
  // Crear objeto de pertenencia
  const pertenencia = {
    id_sol: id_sol,
    id_p: id_pert,
    vertices: pertenenciaVertices.slice(),
    sup_decl: 0,
    sup_graf_ha: 0
  };
  
  multipoligonos.push(pertenencia);
  document.getElementById('multipoligonos').value = JSON.stringify(multipoligonos);

  construirPerimetroDesdePertenencias();
  limpiarPertenencia();
  dibujarMultipoligonos();
  actualizarLista();
  
  alert('✅ Pertenencia ' + id_pert + ' agregada correctamente');
}

function ajustarVista(){
  const allLayers = [...layersPoligonos,...layersSolicitudes];
  if(allLayers.length>0) map.fitBounds(L.featureGroup(allLayers).getBounds());
}


function actualizarLista(){
  const lista = document.getElementById("listaPuntos");
  lista.innerHTML="";

  solicitudesMensura.forEach((pol,idx)=>{
    // Para visualización: convertir a WGS84
    const coords = pol.vertices.map(p=>{ const [lon,lat]=proj4(fromProjection,toProjection,[p.y,p.x]); return [lon,lat]; });
    if(coords.length>2) coords.push(coords[0]);

    // Calcular área con coordenadas proyectadas en metros
    const areaM2 = calcularAreaProyectada(pol.vertices);
    pol.sup_graf_ha = areaM2 / 10000; // Convertir m² a hectáreas
    const areaHa = (isFinite(pol.sup_graf_ha) ? pol.sup_graf_ha : 0).toFixed(2);

    const li = document.createElement("li");
    li.className="list-group-item list-group-item-success";
    li.innerHTML = `
      <div class="d-flex gap-3 align-items-center" style="background-color: #d8e6db; padding: 5px;">
        <div><strong>Polígono ${pol.id_mensura}</strong></div>
        <div>Superficie calculada: ${areaHa} ha</div>
        <div class="d-flex align-items-center gap-2" style="width: 100%; max-width: 350px;">
        <span class="flex-shrink-0">Superficie declarada:</span> 
        <input type="number" step="0.01" class="form-control form-control-sm flex-grow-1" 
            value="${pol.sup_decl ?? ''}"
            onchange="solicitudesMensura[${idx}].sup_decl = parseFloat(this.value)||0"> ha
        </div>
        </div>`;
    lista.appendChild(li);
  });

  multipoligonos.forEach((pol,idx)=>{
    // Para visualización: convertir a WGS84
    const coords = pol.vertices.map(p=>{ 
      const [lon,lat]=proj4(fromProjection,toProjection,[p.y,p.x]); 
      return [lon,lat]; 
    });
    if(coords.length>2) coords.push(coords[0]);

    // Calcular área con coordenadas proyectadas en metros
    const areaM2 = calcularAreaProyectada(pol.vertices);
    pol.sup_graf_ha = areaM2 / 10000; // Convertir m² a hectáreas
    const areaHa = (isFinite(pol.sup_graf_ha) ? pol.sup_graf_ha : 0).toFixed(2);
    
    // Generar tabla de coordenadas
    const tablaCoords = pol.vertices.map((v, vi) => `
      <tr style="font-size: 0.85rem;">
        <td><small>${v.id_v}</small></td>
        <td><small>${v.y.toFixed(2)}</small></td>
        <td><small>${v.x.toFixed(2)}</small></td>
      </tr>
    `).join('');
    
    const li = document.createElement("li");
    li.className="list-group-item list-group-item-primary";
    li.innerHTML = `
      <div class="list-group-item list-group-item-primary" data-index="${idx}" style="padding: 0; margin: 0;">
        <div class="d-flex gap-3 align-items-center" style="background-color: #c6d1f5ff; padding: 8px; margin: 0;">
          <div style="min-width: 120px;"><strong>Pertenencia ${pol.id_p}</strong></div>
          <div style="min-width: 100px;"><small>ID Sol: ${pol.id_sol}</small></div>
          <div style="min-width: 140px;"><small>Área: <b>${areaHa} ha</b></small></div>
          <div class="d-flex align-items-center gap-2" style="flex: 1;">
            <span class="flex-shrink-0" style="min-width: 140px;"><small>Área declarada:</small></span>
            <input type="number" step="0.01" class="form-control form-control-sm sup-decl-input" style="width: 100px;" value="${pol.sup_decl ?? ''}"> ha
          </div>
          <button class="btn btn-sm btn-outline-primary" onclick="toggleCoordinates('coords-${idx}')" title="Ver coordenadas">
            📋
          </button>
        </div>
        <div id="coords-${idx}" style="display: none; padding: 10px; background-color: #f0f3ff; border-top: 1px solid #c6d1f5;">
          <small><strong>Vértices:</strong></small>
          <table class="table table-sm table-borderless" style="font-size: 0.75rem; margin: 5px 0 0 0;">
            <thead style="background-color: #e0e7ff;">
              <tr>
                <th style="padding: 3px;">V</th>
                <th style="padding: 3px;">Este (m)</th>
                <th style="padding: 3px;">Norte (m)</th>
              </tr>
            </thead>
            <tbody>
              ${tablaCoords}
            </tbody>
          </table>
        </div>
      </div>
    `;
    lista.appendChild(li);
  });
}

// Importar Pertenencias: despacha según tipo de archivo (CSV, JSON/GeoJSON, Shapefile)
function importarDesdeCSV(){
  const files = Array.from(document.getElementById("csvFile").files || []);
  if(files.length === 0){ alert("Seleccione un archivo CSV, JSON/GeoJSON o Shapefile"); return; }

  const ext = f => f.name.split('.').pop().toLowerCase();
  const buscar = e => files.find(f => ext(f) === e);

  if (buscar('zip') || buscar('shp')) { importarPertenenciasShapefile(files, buscar); return; }
  if (buscar('json') || buscar('geojson')) { importarPertenenciasJSON(buscar('json') || buscar('geojson')); return; }
  if (buscar('csv')) { importarPertenenciasCSV(buscar('csv')); return; }
  alert("Formato no soportado. Use .csv, .json, .geojson, .zip (shapefile) o .shp/.dbf/.prj");
}

// Aplica las pertenencias importadas (cualquier formato) al formulario y al mapa
function aplicarPertenenciasImportadas(lista){
  multipoligonos = lista;
  document.getElementById("multipoligonos").value = JSON.stringify(multipoligonos);
  construirPerimetroDesdePertenencias();
  dibujarMultipoligonos();
  actualizarPanelVerificacion();
}

// Proyección destino según el sistema elegido en el formulario
function proyeccionDestinoImport(){
  const sel = document.getElementById('sistema-coordenadas');
  return (sel && sel.value === 'posgar94') ? 'EPSG:22182' : 'EPSG:5344';
}

/**
 * Convierte un par [a,b] de GeoJSON a {x: NORTE, y: ESTE}.
 * - Si parece geográfico (lon/lat), proyecta al sistema seleccionado.
 * - Si es proyectado, acepta [ESTE, NORTE] o [NORTE, ESTE] (detecta por rango).
 * Devuelve null si queda fuera de rango POSGAR Faja 2 San Juan.
 */
function coordAVertice(c){
  let a = Number(c[0]), b = Number(c[1]);
  if (isNaN(a) || isNaN(b)) return null;
  let este, norte;
  if (Math.abs(a) <= 180 && Math.abs(b) <= 90) {
    [este, norte] = proj4('WGS84', proyeccionDestinoImport(), [a, b]);
  } else if (a >= 2000000 && a < 3000000 && b >= 6000000 && b < 7000000) {
    este = a; norte = b;
  } else if (b >= 2000000 && b < 3000000 && a >= 6000000 && a < 7000000) {
    este = b; norte = a;
  } else {
    return null;
  }
  if (este < 2000000 || este >= 3000000 || norte < 6000000 || norte >= 7000000) return null;
  return { x: Math.round(norte * 100) / 100, y: Math.round(este * 100) / 100 };
}

// Convierte un FeatureCollection/Feature/Geometry GeoJSON en lista de pertenencias
function geojsonAPertenencias(gj){
  const features = [];
  const colecciones = Array.isArray(gj) ? gj : [gj];
  colecciones.forEach(g => {
    if (!g) return;
    if (g.type === 'FeatureCollection') features.push(...(g.features || []));
    else if (g.type === 'Feature') features.push(g);
    else if (g.type) features.push({ type: 'Feature', properties: {}, geometry: g });
  });

  const lista = [];
  const errores = [];
  const usados = {};
  const puntos = [];   // features de tipo Point/MultiPoint (vértices sueltos)
  features.forEach((f, idx) => {
    const geom = f.geometry;
    if (!geom) return;
    if (geom.type === 'Point' || geom.type === 'MultiPoint') {
      const coords = geom.type === 'Point' ? [geom.coordinates] : geom.coordinates;
      coords.forEach(c => puntos.push({ c, props: f.properties || {}, orden: puntos.length }));
      return;
    }
    const props = f.properties || {};
    const claves = Object.keys(props);
    const prop = nombres => { const k = claves.find(k => nombres.includes(k.toLowerCase())); return k ? props[k] : undefined; };
    // Campo de pertenencia: por prefijo, porque shapefile trunca a 10 letras ("pertenenci") o se abrevia ("Pert")
    const kPert = claves.find(k => /^(id_?pert|pert)/i.test(k));
    let idBase = kPert ? props[kPert] : prop(['nombre', 'name', 'id']);
    if (typeof idBase === 'boolean') idBase = undefined;   // campos "id" booleanos de QGIS no sirven como nombre
    idBase = (idBase !== undefined && idBase !== null && String(idBase).trim() !== '') ? String(idBase).trim() : `P${idx + 1}`;
    if (/^\d+$/.test(idBase)) idBase = `P${idBase}`;     // 3 → P3, igual que en puntos
    const idSol = String(prop(['id_solicitud', 'id_sol', 'id_pol']) ?? '1');

    let poligonos = [];
    if (geom.type === 'Polygon') poligonos = [geom.coordinates];
    else if (geom.type === 'MultiPolygon') poligonos = geom.coordinates;
    else { errores.push(`Elemento ${idx + 1} (${idBase}): geometría ${geom.type} ignorada (se esperan polígonos)`); return; }

    poligonos.forEach((rings, j) => {
      const anillo = (rings && rings[0]) || [];       // solo anillo exterior
      let id_p = poligonos.length > 1 ? `${idBase}-${j + 1}` : idBase;
      if (usados[id_p]) id_p = `${id_p}_${idx + 1}`;
      usados[id_p] = true;

      const vertices = [];
      let fuera = 0;
      anillo.forEach(c => {
        const v = coordAVertice(c);
        if (!v) { fuera++; return; }
        vertices.push(v);
      });
      // Quitar vértice de cierre repetido (GeoJSON/Shapefile repiten el primero al final)
      if (vertices.length > 1) {
        const p0 = vertices[0], pn = vertices[vertices.length - 1];
        if (p0.x === pn.x && p0.y === pn.y) vertices.pop();
      }
      if (fuera > 0) errores.push(`${id_p}: ${fuera} vértice(s) fuera de rango POSGAR Faja 2 omitidos`);
      if (vertices.length < 3) { errores.push(`${id_p}: menos de 3 vértices válidos, se omite`); return; }
      vertices.forEach((v, k) => v.id_v = String(k + 1));
      lista.push({ id_p, id_sol: idSol, vertices });
    });
  });

  if (puntos.length > 0) {
    const r = puntosAPertenencias(puntos, usados);
    lista.push(...r.lista);
    errores.push(...r.errores);
  }
  // Orden natural por nombre (P2 antes que P10), no por el orden en que vienen en el archivo
  lista.sort((a, b) => String(a.id_p).localeCompare(String(b.id_p), 'es', { numeric: true }));
  return { lista, errores };
}

/**
 * Arma pertenencias a partir de vértices sueltos (features Point).
 * Agrupa por un campo de pertenencia y ordena por un campo de vértice.
 * Los nombres de campo de shapefile se truncan a 10 letras (ej. "pertenenci"),
 * por eso se buscan por prefijo. Si con el campo de pertenencia todos los grupos
 * quedan con menos de 3 puntos pero con el de vértice no, se asume que están
 * cruzados y se intercambian.
 */
function puntosAPertenencias(puntos, usados){
  const errores = [];
  const claves = Object.keys(puntos[0].props || {});
  const buscarCampo = prefijos => claves.find(k => prefijos.some(p => k.toLowerCase().startsWith(p)));
  let campoPert = buscarCampo(['id_pert', 'id_p', 'pertenen', 'pert']);
  let campoVert = buscarCampo(['id_vert', 'id_v', 'vertice', 'vert', 'orden', 'nro']);
  const campoSol = buscarCampo(['id_sol', 'id_pol']);

  const agrupar = campo => {
    const g = {};
    puntos.forEach(pt => {
      const k = campo ? String(pt.props[campo] ?? '') : 'P1';
      (g[k] = g[k] || []).push(pt);
    });
    return g;
  };
  const todosChicos = g => Object.values(g).every(arr => arr.length < 3);

  let grupos = agrupar(campoPert);
  if (campoPert && todosChicos(grupos)) {
    if (campoVert && !todosChicos(agrupar(campoVert))) {
      [campoPert, campoVert] = [campoVert, campoPert];
      grupos = agrupar(campoPert);
    } else {
      grupos = agrupar(null);   // un solo polígono con todos los puntos
      campoPert = null;
    }
  }
  console.log(`📍 Puntos: ${puntos.length}, agrupados por "${campoPert || '(ninguno)'}", ordenados por "${campoVert || '(orden del archivo)'}"`);

  const lista = [];
  Object.entries(grupos).forEach(([clave, pts]) => {
    pts.sort((a, b) => {
      if (campoVert) {
        const va = Number(a.props[campoVert]), vb = Number(b.props[campoVert]);
        if (!isNaN(va) && !isNaN(vb) && va !== vb) return va - vb;
      }
      return a.orden - b.orden;
    });
    let id_p = (campoPert && clave !== '') ? (/^\d+$/.test(clave) ? `P${clave}` : clave) : `P${lista.length + 1}`;
    if (usados[id_p]) id_p = `${id_p}_${lista.length + 1}`;
    usados[id_p] = true;

    const vertices = [];
    let fuera = 0;
    pts.forEach(pt => { const v = coordAVertice(pt.c); if (v) vertices.push(v); else fuera++; });
    if (vertices.length > 1) {
      const p0 = vertices[0], pn = vertices[vertices.length - 1];
      if (p0.x === pn.x && p0.y === pn.y) vertices.pop();
    }
    if (fuera > 0) errores.push(`${id_p}: ${fuera} vértice(s) fuera de rango POSGAR Faja 2 omitidos`);
    if (vertices.length < 3) { errores.push(`${id_p}: menos de 3 vértices válidos, se omite`); return; }
    vertices.forEach((v, k) => v.id_v = String(k + 1));
    const idSol = campoSol ? String(pts[0].props[campoSol] ?? '1') : '1';
    lista.push({ id_p, id_sol: idSol, vertices });
  });
  return { lista, errores };
}

function finalizarImportGeo(gj, origen){
  const { lista, errores } = geojsonAPertenencias(gj);
  if (errores.length > 0) alert(`⚠️ ADVERTENCIAS EN ${origen}:\n\n` + errores.join("\n"));
  if (lista.length === 0) { alert(`No se encontraron polígonos válidos en ${origen}`); return; }
  console.log(`✅ ${origen}: ${lista.length} pertenencia(s) importada(s)`);
  aplicarPertenenciasImportadas(lista);
}

// JSON: GeoJSON o el formato interno [{id_p, id_sol, vertices:[{id_v,x,y}]}]
function importarPertenenciasJSON(file){
  const reader = new FileReader();
  reader.onload = e => {
    let data;
    try { data = JSON.parse(e.target.result); }
    catch (err) { alert("El archivo JSON no es válido: " + err.message); return; }

    const esInterno = Array.isArray(data) && data.length > 0 && data[0] && Array.isArray(data[0].vertices);
    if (esInterno) {
      const lista = data.map((p, i) => ({
        id_p: String(p.id_p ?? `P${i + 1}`),
        id_sol: String(p.id_sol ?? '1'),
        vertices: p.vertices.map((v, k) => ({ id_v: String(v.id_v ?? k + 1), x: Number(v.x), y: Number(v.y) }))
      })).filter(p => p.vertices.length >= 3);
      aplicarPertenenciasImportadas(lista);
      return;
    }
    finalizarImportGeo(data, 'JSON');
  };
  reader.readAsText(file, "UTF-8");
}

/**
 * Reescribe un .shp con sus registros contiguos.
 * QGIS/GDAL a veces dejan bytes sobrantes entre registros al editar en el lugar;
 * GDAL los saltea usando el .shx, pero shpjs lee el .shp de corrido y falla.
 * - Con .shx: toma la posición exacta de cada registro desde el índice.
 * - Sin .shx: recorre el .shp y, si un encabezado no es válido, busca el siguiente.
 * Devuelve { buffer, reparado } (reparado=true si hubo que mover algo).
 */
function repararShp(shpBuf, shxBuf){
  const v = new DataView(shpBuf);
  const largo = shpBuf.byteLength;
  if (largo < 100) return { buffer: shpBuf, reparado: false };
  const tipo = v.getInt32(32, true);
  const registros = [];   // [offset, largoContenido]

  const registroValido = (off, nro) => {
    if (off + 12 > largo) return false;
    const n = v.getInt32(off, false), cl = v.getInt32(off + 4, false) * 2;
    const t = v.getInt32(off + 8, true);
    return (nro === null || n === nro) && cl >= 4 && off + 8 + cl <= largo && (t === tipo || t === 0);
  };

  if (shxBuf && shxBuf.byteLength >= 100) {
    const x = new DataView(shxBuf);
    for (let p = 100; p + 8 <= shxBuf.byteLength; p += 8) {
      const off = x.getInt32(p, false) * 2;
      if (registroValido(off, null)) registros.push([off, v.getInt32(off + 4, false) * 2]);
    }
  } else {
    let off = 100, nro = 1;
    while (off + 8 <= largo) {
      if (!registroValido(off, nro)) {
        let k = off + 1;
        while (k + 12 <= largo && !registroValido(k, nro)) k++;
        if (k + 12 > largo) break;
        off = k;
      }
      const cl = v.getInt32(off + 4, false) * 2;
      registros.push([off, cl]);
      off += 8 + cl; nro++;
    }
  }

  // ¿Ya estaba contiguo? Entonces no se toca.
  let esperado = 100, contiguo = true;
  for (const [off, cl] of registros) { if (off !== esperado) { contiguo = false; break; } esperado += 8 + cl; }
  if (contiguo && esperado === largo) return { buffer: shpBuf, reparado: false };

  const total = 100 + registros.reduce((s, [, cl]) => s + 8 + cl, 0);
  const out = new Uint8Array(total);
  out.set(new Uint8Array(shpBuf, 0, 100), 0);
  let pos = 100, nro = 1;
  for (const [off, cl] of registros) {
    out.set(new Uint8Array(shpBuf, off, 8 + cl), pos);
    new DataView(out.buffer).setInt32(pos, nro++, false);   // renumerar
    pos += 8 + cl;
  }
  new DataView(out.buffer).setInt32(24, total / 2, false);   // largo del archivo en palabras de 16 bits
  return { buffer: out.buffer, reparado: true };
}

// Shapefile: .zip completo, o .shp (+ .dbf + .prj) seleccionados juntos
async function importarPertenenciasShapefile(files, buscar){
  if (typeof shp === 'undefined') { alert("No se pudo cargar la librería de Shapefile (shpjs). Verifique la conexión."); return; }
  try {
    let gj;
    const zip = buscar('zip');
    if (zip) {
      try {
        gj = await shp(await zip.arrayBuffer());
      } catch (err) {
        throw new Error(`no se pudo leer ${zip.name}: ${err.message}. ` +
                        `Pruebe seleccionando juntos los archivos sueltos (.shp, .shx, .dbf y .prj): ` +
                        `así el sistema puede reparar shapefiles editados en QGIS.`);
      }
    } else {
      const shpFile = buscar('shp'), dbfFile = buscar('dbf'), prjFile = buscar('prj'), shxFile = buscar('shx');
      const prj = prjFile ? await prjFile.text() : undefined;
      let geoms;
      try {
        const rep = repararShp(await shpFile.arrayBuffer(), shxFile ? await shxFile.arrayBuffer() : null);
        if (rep.reparado) console.warn(`🔧 ${shpFile.name}: tenía bytes sobrantes entre registros; se reordenó antes de leerlo.`);
        geoms = shp.parseShp(rep.buffer, prj);
      } catch (err) {
        throw new Error(`no se pudo leer ${shpFile.name} (${shpFile.size} bytes): ${err.message}. ` +
                        `Verifique que el .shp no esté dañado o incompleto, o expórtelo de nuevo desde QGIS.`);
      }
      let props = geoms.map(() => ({}));
      if (dbfFile) {
        try {
          props = shp.parseDbf(await dbfFile.arrayBuffer());
        } catch (err) {
          console.warn('DBF ilegible:', err);
          alert(`⚠️ No se pudo leer ${dbfFile.name}: ${err.message}\n\nSe importan las geometrías sin atributos (pertenencias P1, P2…).`);
        }
      }
      if (props.length !== geoms.length) props = geoms.map((_, i) => props[i] || {});
      gj = shp.combine([geoms, props]);
    }
    finalizarImportGeo(gj, 'SHAPEFILE');
  } catch (err) {
    console.error(err);
    alert("Error leyendo el Shapefile: " + err.message);
  }
}

// Importar CSV Pertenencias
function importarPertenenciasCSV(file){

  const reader = new FileReader();
  reader.onload = e => {
    const lines = e.target.result.split(/\r?\n/).filter(l=>l.trim()!=="");
    console.log(`📊 CSV: ${lines.length} líneas totales`);
    
    let tempPol = {};
    let errores = [];
    let verticesImportados = 0;
    
    lines.forEach((line, lineNum) => {
      const parts = line.split(";");
      if(parts.length < 5) {
        console.warn(`  Línea ${lineNum+1}: Formato inválido (${parts.length} columnas)`);
        return;
      }
      
      const id_sol = parts[0].trim(); 
      const id_pert = parts[1].trim();
      const id_v = parts[2].trim();
      
      // Formato CSV: columna 3=ESTE, columna 4=NORTE
      // Nuestro código: p.x=NORTE (6M), p.y=ESTE (2M)
      const este = parseFloat(parts[3].replace(",","."));
      const norte = parseFloat(parts[4].replace(",","."));
      
      if(isNaN(este)||isNaN(norte)) {
        console.warn(`  Línea ${lineNum+1}: Coordenadas inválidas (${parts[3]}, ${parts[4]})`);
        return;
      }
      
      // Validar rangos POSGAR 2007 San Juan
      if (este < 2000000 || este >= 3000000) {
        errores.push(`Línea ${lineNum+1}: Y (ESTE)=${este} fuera de rango (debe comenzar con 2)`);
        return;
      }
      if (norte < 6000000 || norte >= 7000000) {
        errores.push(`Línea ${lineNum+1}: X (NORTE)=${norte} fuera de rango (debe comenzar con 6)`);
        return;
      }
      
      const x = norte; // x = NORTE
      const y = este;  // y = ESTE

      if(!tempPol[id_pert]) tempPol[id_pert] = { id_p: id_pert, id_sol: id_sol, vertices: [] };
      tempPol[id_pert].vertices.push({id_v, x, y});
      verticesImportados++;
    });

    if(errores.length > 0) {
      alert("⚠️ ERRORES EN CSV:\n\n" + errores.join("\n") + "\n\nLos puntos con errores fueron omitidos.");
    }

    // Log de vértices importados por pertenencia
    console.log(`✅ Vértices importados: ${verticesImportados} total`);
    Object.values(tempPol).forEach(pol => {
      console.log(`  Pertenencia ${pol.id_p}: ${pol.vertices.length} vértices`);
    });

    aplicarPertenenciasImportadas(Object.values(tempPol));
  };
  reader.readAsText(file,"UTF-8");
}

// Importar CSV Solicitud Mensura
function importarSolicitudMensura(){
  const input=document.getElementById("csvSolicitudMensura");
  const file=input.files[0];
  if(!file){alert("Seleccione un archivo CSV"); return;}
  
  const reader=new FileReader();
  reader.onload=e=>{
    const lines=e.target.result.split(/\r?\n/).filter(l=>l.trim()!=="");
    const tempPol={};
    let errores = [];
    
    lines.forEach((line, lineNum)=>{
      const parts=line.split(";");
      if(parts.length<4) return; // formato: id_mensura;id_vertice;este;norte
      
      const id_mensura=parts[0].trim();
      const id_v=parts[1].trim();
      
      // Formato CSV: columna 2=ESTE, columna 3=NORTE
      // Nuestro código: p.x=NORTE (6M), p.y=ESTE (2M)
      const este=parseFloat(parts[2].replace(",","."));
      const norte=parseFloat(parts[3].replace(",",".")); 
      
      if(isNaN(este)||isNaN(norte)) return;

      // Validar rangos POSGAR 2007 San Juan
      if (este < 2000000 || este >= 3000000) {
        errores.push(`Línea ${lineNum+1}: Y (ESTE)=${este} fuera de rango (debe comenzar con 2)`);
        return;
      }
      if (norte < 6000000 || norte >= 7000000) {
        errores.push(`Línea ${lineNum+1}: X (NORTE)=${norte} fuera de rango (debe comenzar con 6)`);
        return;
      }
      
      const x = norte; // x = NORTE
      const y = este;  // y = ESTE

      if(!tempPol[id_mensura]) tempPol[id_mensura] = { id_mensura, vertices: [], sup_decl: 0, sup_graf_ha: 0 };
      tempPol[id_mensura].vertices.push({id_v, x, y});
    });

    if(errores.length > 0) {
      alert("⚠️ ERRORES EN CSV:\n\n" + errores.join("\n") + "\n\nLos puntos con errores fueron omitidos.");
    }

    solicitudesMensura = Object.values(tempPol);
    document.getElementById("solicitudes_mensura").value = JSON.stringify(solicitudesMensura);
    dibujarSolicitudes();
  };
  reader.readAsText(file,"UTF-8");
}

function prepararEnvio(){

  solicitudesMensura.forEach((pol, idx) => {
    pol.sup_decl = parseFloat(pol.sup_decl) || 0;
  });

  const pertenenciaInputs = document.querySelectorAll('#listaPuntos .sup-decl-input');
  pertenenciaInputs.forEach(input => {
      const listItem = input.closest('li');
      const idx = listItem.getAttribute('data-index');
      if (multipoligonos[idx]) {
          multipoligonos[idx].sup_decl = parseFloat(input.value) || 0;
      }
  });

  // Recalcular perímetro antes de validar
  construirPerimetroDesdePertenencias();

  if (multipoligonos.length === 0) {
    alert('⚠️ Debe ingresar al menos una pertenencia para construir el perímetro de mensura.');
    return false;
  }

  if (solicitudesMensura.length === 0) {
    alert('⚠️ Error: El perímetro de mensura no fue calculado correctamente.');
    return false;
  }

  // VALIDACIÓN: Superficie de pertenencias no puede exceder el perímetro (bloqueante)
  if (!validarSuperficies()) {
    return false;
  }

  // Validar secuencia horaria de polígonos
  // Si el usuario presiona "Cancelar" en la advertencia, no se registra el área
  if (!validarSecuenciaPoligonos()) {
    return false;
  }

  // Capturar el sistema de coordenadas seleccionado
  const sistemaCoordenadas = document.getElementById("sistema-coordenadas").value;
  document.getElementById("sistema_coordenadas_hidden").value = sistemaCoordenadas;

  // LOG FINAL DE PERSISTENCIA
  console.log('📋 RESUMEN FINAL PARA PERSISTENCIA:');
  console.log(`  ✅ Perímetro: ${solicitudesMensura[0].vertices.length} vértices, área: ${(solicitudesMensura[0].sup_graf_ha || 0).toFixed(2)} ha`);
  console.log(`  ✅ Pertenencias: ${multipoligonos.length} unidades`);
  multipoligonos.forEach(p => {
    console.log(`    - ${p.id_p}: ${p.vertices.length} vértices, área: ${(p.sup_graf_ha || 0).toFixed(2)} ha`);
  });

  document.getElementById("solicitudes_mensura").value = JSON.stringify(solicitudesMensura);
  document.getElementById("multipoligonos").value = JSON.stringify(multipoligonos);
  
  console.log('✅ JSON capturado en campos hidden, listo para enviar.');
  return true;
}

// Validar que la suma de superficies de pertenencias no exceda el perímetro
function validarSuperficies() {
  // Si no hay perímetro o no hay pertenencias, no validar
  if (solicitudesMensura.length === 0 || multipoligonos.length === 0) {
    return true;
  }
  
  // Obtener superficie del perímetro (calculada)
  const superficiePerimetro = solicitudesMensura[0].sup_graf_ha || 0;
  
  // Calcular suma de superficies de pertenencias (calculadas)
  let sumaSuperificiesPertenencias = 0;
  multipoligonos.forEach(pert => {
    sumaSuperificiesPertenencias += (pert.sup_graf_ha || 0);
  });
  
  // Validar con tolerancia del 1% (errores de redondeo/cálculo)
  const tolerancia = superficiePerimetro * 0.01;
  
  if (sumaSuperificiesPertenencias > (superficiePerimetro + tolerancia)) {
    const mensaje = `❌ ERROR DE VALIDACIÓN DE SUPERFICIES\n\n` +
                   `La suma de las superficies de las PERTENENCIAS (${sumaSuperificiesPertenencias.toFixed(4)} ha) ` +
                   `EXCEDE la superficie del PERÍMETRO DE MENSURA (${superficiePerimetro.toFixed(4)} ha).\n\n` +
                   `Diferencia: ${(sumaSuperificiesPertenencias - superficiePerimetro).toFixed(4)} ha\n\n` +
                   `Esto es técnicamente imposible ya que las pertenencias deben estar contenidas ` +
                   `dentro del perímetro de mensura.\n\n` +
                   `Posibles causas:\n` +
                   `1. Error en las coordenadas del perímetro\n` +
                   `2. Error en las coordenadas de alguna pertenencia\n` +
                   `3. Pertenencias solapadas (duplicación de área)\n\n` +
                   `Por favor revise las coordenadas antes de continuar.`;
    
    alert(mensaje);
    return false;
  }
  
  // Advertencia si la suma está muy por debajo (más del 50% vacío)
  const porcentajeUtilizado = (sumaSuperificiesPertenencias / superficiePerimetro) * 100;
  if (porcentajeUtilizado < 50 && multipoligonos.length > 0) {
    const continuar = confirm(
      `⚠️ ADVERTENCIA DE SUPERFICIE\n\n` +
      `Superficie perímetro: ${superficiePerimetro.toFixed(2)} ha\n` +
      `Suma pertenencias: ${sumaSuperificiesPertenencias.toFixed(2)} ha\n` +
      `Porcentaje utilizado: ${porcentajeUtilizado.toFixed(1)}%\n\n` +
      `Hay un ${(100 - porcentajeUtilizado).toFixed(1)}% del área sin asignar a pertenencias.\n\n` +
      `¿Es esto correcto? ¿Desea continuar?`
    );
    return continuar;
  }
  
  console.log(`✅ Validación de superficies OK: ${sumaSuperificiesPertenencias.toFixed(2)} ha / ${superficiePerimetro.toFixed(2)} ha (${porcentajeUtilizado.toFixed(1)}%)`);
  return true;
}

// Validar secuencia horaria de todos los polígonos
function validarSecuenciaPoligonos() {
  let erroresEncontrados = [];
  
  // Validar solicitudes de mensura
  solicitudesMensura.forEach((pol, idx) => {
    if (pol.vertices && pol.vertices.length >= 3) {
      const resultado = validarSecuenciaPoligono(pol.vertices, `Polígono de Mensura ${pol.id_mensura}`);
      if (!resultado.valido) {
        erroresEncontrados.push(resultado.mensaje);
      }
    }
  });
  
  // Validar pertenencias
  multipoligonos.forEach((pol, idx) => {
    if (pol.vertices && pol.vertices.length >= 3) {
      const resultado = validarSecuenciaPoligono(pol.vertices, `Pertenencia ${pol.id_p}`);
      if (!resultado.valido) {
        erroresEncontrados.push(resultado.mensaje);
      }
    }
  });
  
  if (erroresEncontrados.length > 0) {
    const mensaje = `⚠️ ERRORES DE SECUENCIA DETECTADOS:\n\n${erroresEncontrados.join('\n\n')}\n\n` +
                   `Para corregir:\n` +
                   `1. Edite los archivos CSV\n` +
                   `2. Asegúrese de que cada polígono comience desde el vértice noroeste\n` +
                   `3. Los vértices deben seguir orden horario\n` +
                   `4. Vuelva a importar los archivos\n\n` +
                   `Se registrará el polígono con estos errores de secuencia.\n` +
                   `Si presiona CANCELAR NO se registrará el área.`;

    // confirm devuelve true si el usuario acepta (registrar) y false si cancela (no registrar)
    return confirm(mensaje + `\n\n¿Desea CONTINUAR de todos modos?`);
  }
  
  return true;
}

// Calcular área de un polígono en metros cuadrados usando fórmula de Shoelace
// vertices: array de objetos {x: NORTE, y: ESTE}
// Retorna: área en metros cuadrados (valor absoluto)
function calcularAreaProyectada(vertices) {
  if (vertices.length < 3) return 0;
  
  // Fórmula Shoelace: area = |Σ(ESTE[j] - ESTE[i]) * (NORTE[j] + NORTE[i])| / 2
  let area = 0;
  const n = vertices.length;
  for (let i = 0; i < n; i++) {
    const j = (i + 1) % n;
    area += (vertices[j].y - vertices[i].y) * (vertices[j].x + vertices[i].x);
  }
  
  return Math.abs(area / 2); // Retornar valor absoluto en m²
}

// Validar secuencia de un polígono individual
function validarSecuenciaPoligono(vertices, nombre) {
  if (vertices.length < 3) {
    return { valido: true, mensaje: "" };
  }
  
  // Encontrar punto noroeste
  let puntoNoroeste = 0;
  for (let i = 1; i < vertices.length; i++) {
    if (vertices[i].y > vertices[puntoNoroeste].y || 
        (vertices[i].y === vertices[puntoNoroeste].y && vertices[i].x < vertices[puntoNoroeste].x)) {
      puntoNoroeste = i;
    }
  }
  
  // Calcular área con signo
  // Recordar: p.x = NORTE (6M), p.y = ESTE (2M)
  // Fórmula Shoelace: area = Σ(ESTE[j] - ESTE[i]) * (NORTE[j] + NORTE[i]) / 2
  let area = 0;
  const n = vertices.length;
  for (let i = 0; i < n; i++) {
    const j = (i + 1) % n;
    area += (vertices[j].y - vertices[i].y) * (vertices[j].x + vertices[i].x);
  }
  area = area / 2;
  
  const errores = [];
  
  if (puntoNoroeste !== 0) {
    errores.push(`❌ El primer vértice NO es el noroeste (debería ser el vértice ${puntoNoroeste + 1})`);
  }
  
  if (area > 0) {
    errores.push(`❌ Los vértices están en sentido ANTIHORARIO (deben ir en sentido horario)`);
  }
  
  if (errores.length > 0) {
    return {
      valido: false,
      mensaje: `🔸 ${nombre}:\n${errores.join('\n')}`
    };
  }
  
  return { valido: true, mensaje: "" };
}

// Función para toggle (mostrar/ocultar) coordenadas de una pertenencia
function toggleCoordinates(elementId) {
  const element = document.getElementById(elementId);
  if (element) {
    element.style.display = element.style.display === 'none' ? 'block' : 'none';
  }
}

// Actualizar panel de verificación final
function actualizarPanelVerificacion() {
  if (solicitudesMensura.length > 0) {
    const perim = solicitudesMensura[0];
    document.getElementById('verif-perimetro-vertices').textContent = `Vértices: ${perim.vertices.length}`;
    document.getElementById('verif-perimetro-area').textContent = `Área calculada: ${(perim.sup_graf_ha || 0).toFixed(2)} ha`;
    document.getElementById('verif-perimetro-superficie').textContent = `Superficie declarada: ${(perim.sup_decl || 0).toFixed(2)} ha`;
  }
  
  if (multipoligonos.length > 0) {
    const html = multipoligonos.map(p => 
      `<li>${p.id_p}: ${p.vertices.length} vértices, ${(p.sup_graf_ha || 0).toFixed(2)} ha</li>`
    ).join('');
    document.getElementById('verif-pertenencias').innerHTML = html;
  }
}

// Función para analizar polígonos importados
function analizarPoligonosImportados() {
  if (solicitudesMensura.length === 0 && multipoligonos.length === 0) {
    alert("No hay polígonos importados para analizar.");
    return;
  }
  
  let informe = "📊 ANÁLISIS DE POLÍGONOS IMPORTADOS:\n\n";
  
  // Analizar solicitudes de mensura
  if (solicitudesMensura.length > 0) {
    informe += "🔹 POLÍGONOS DE MENSURA:\n";
    solicitudesMensura.forEach((pol, idx) => {
      if (pol.vertices && pol.vertices.length >= 3) {
        const resultado = validarSecuenciaPoligono(pol.vertices, `Polígono ${pol.id_mensura}`);
        informe += `  • ${resultado.valido ? '✅' : '❌'} Polígono ${pol.id_mensura} (${pol.vertices.length} vértices)\n`;
        if (!resultado.valido) {
          informe += `    ${resultado.mensaje.replace('🔸 Polígono ' + pol.id_mensura + ':\n', '').replace('❌ ', '    - ')}\n`;
        }
      }
    });
    informe += "\n";
  }
  
  // Analizar pertenencias
  if (multipoligonos.length > 0) {
    informe += "🔹 PERTENENCIAS:\n";
    multipoligonos.forEach((pol, idx) => {
      if (pol.vertices && pol.vertices.length >= 3) {
        const resultado = validarSecuenciaPoligono(pol.vertices, `Pertenencia ${pol.id_p}`);
        informe += `  • ${resultado.valido ? '✅' : '❌'} Pertenencia ${pol.id_p} (${pol.vertices.length} vértices)\n`;
        if (!resultado.valido) {
          informe += `    ${resultado.mensaje.replace('🔸 Pertenencia ' + pol.id_p + ':\n', '').replace('❌ ', '    - ')}\n`;
        }
      }
    });
  }
  
  alert(informe);
}

// Construye el perímetro de mensura a partir de las pertenencias cargadas (envolvente convexa)
/**
 * Arma el perímetro de mensura como la UNIÓN de las pertenencias (contorno exterior real).
 * Se trabaja en coordenadas planas POSGAR [ESTE, NORTE], así los vértices del perímetro
 * coinciden exactamente con los de las pertenencias.
 * - Coordenadas redondeadas a 1 cm antes de unir, para que límites compartidos cierren.
 * - Huecos interiores (separaciones entre pertenencias vecinas) se descartan con aviso.
 * - Si las pertenencias no son contiguas, se usa el bloque más grande y se avisa.
 * - Se quitan vértices alineados (donde un límite interno toca el borde).
 * - Primer vértice al NOROESTE y sentido HORARIO, según la normativa catastral.
 */
function construirPerimetroDesdePertenencias() {
  if (!multipoligonos || multipoligonos.length === 0) {
    solicitudesMensura = [];
    document.getElementById('solicitudes_mensura').value = '';
    dibujarSolicitudes();
    actualizarLista();
    return;
  }

  console.log('🔧 Construyendo perímetro (unión) desde ' + multipoligonos.length + ' pertenencia(s)...');
  const cm = n => Math.round(n * 100) / 100;

  const poligonos = [];
  multipoligonos.forEach(pol => {
    if (!pol.vertices || pol.vertices.length < 3) return;
    const anillo = pol.vertices.map(v => [cm(Number(v.y)), cm(Number(v.x))]);   // [ESTE, NORTE]
    const p0 = anillo[0], pn = anillo[anillo.length - 1];
    if (p0[0] !== pn[0] || p0[1] !== pn[1]) anillo.push([p0[0], p0[1]]);
    if (anillo.length >= 4) poligonos.push(turf.polygon([anillo]));
  });

  if (poligonos.length === 0) {
    console.error('❌ No hay pertenencias válidas para construir el perímetro.');
    return;
  }

  try {
    let union = poligonos[0];
    for (let k = 1; k < poligonos.length; k++) {
      const r = turf.union(union, poligonos[k]);
      if (r) union = r;
    }

    const avisos = [];
    let anillos;   // anillos del polígono elegido: [exterior, ...huecos]
    if (union.geometry.type === 'MultiPolygon') {
      const partes = union.geometry.coordinates;
      partes.sort((a, b) => Math.abs(areaPlana(b[0])) - Math.abs(areaPlana(a[0])));
      anillos = partes[0];
      avisos.push(`Las pertenencias forman ${partes.length} bloques separados; el perímetro se arma con el más grande. Revise que las pertenencias sean contiguas.`);
    } else {
      anillos = union.geometry.coordinates;
    }
    if (anillos.length > 1) {
      const huecos = anillos.slice(1).map(h => Math.abs(areaPlana(h)));
      const total = huecos.reduce((a, b) => a + b, 0);
      avisos.push(`Hay ${huecos.length} hueco(s) entre pertenencias (${total.toFixed(2)} m² en total); no se incluyen en el perímetro. Revise que los límites compartidos coincidan.`);
    }

    // Anillo exterior sin cierre y sin vértices alineados
    let ext = anillos[0].slice(0, -1);
    ext = quitarVerticesAlineados(ext, 0.01);

    // Sentido horario (área con signo negativa en ejes ESTE/NORTE)
    if (areaPlana(ext) > 0) ext.reverse();
    // Primer vértice: mayor NORTE; en empate, menor ESTE
    let inicio = 0;
    ext.forEach((c, i) => {
      const b = ext[inicio];
      if (c[1] > b[1] || (c[1] === b[1] && c[0] < b[0])) inicio = i;
    });
    ext = ext.slice(inicio).concat(ext.slice(0, inicio));

    const verticesPerimetro = ext.map(([este, norte], idx) => ({ id_v: idx + 1, x: norte, y: este }));
    console.log(`✅ Perímetro (unión): ${verticesPerimetro.length} vértices, área: ${(Math.abs(areaPlana(ext)) / 10000).toFixed(2)} ha`);
    if (avisos.length) { console.warn(avisos.join('\n')); alert('⚠️ PERÍMETRO DE MENSURA:\n\n' + avisos.join('\n\n')); }

    solicitudesMensura = [{ id_mensura: 1, vertices: verticesPerimetro, sup_decl: 0, sup_graf_ha: 0 }];
    document.getElementById('solicitudes_mensura').value = JSON.stringify(solicitudesMensura);

    dibujarSolicitudes();
    actualizarLista();
    actualizarPanelVerificacion();

  } catch (error) {
    console.error('❌ Error al construir perímetro:', error);
    alert('⚠️ Error al construir el perímetro: ' + error.message + '\n\nAbre la consola (F12) para ver detalles.');
  }
}

// Área con signo (fórmula del polígono) de un anillo [[x,y],...]; positiva = antihorario
function areaPlana(anillo) {
  let a = 0;
  for (let i = 0, n = anillo.length; i < n; i++) {
    const [x1, y1] = anillo[i], [x2, y2] = anillo[(i + 1) % n];
    a += x1 * y2 - x2 * y1;
  }
  return a / 2;
}

// Quita vértices que están sobre la recta entre su anterior y su siguiente (desvío < tol metros)
function quitarVerticesAlineados(anillo, tol) {
  let pts = anillo.slice();
  let cambio = true;
  while (cambio && pts.length > 3) {
    cambio = false;
    for (let i = 0; i < pts.length && pts.length > 3; i++) {
      const a = pts[(i - 1 + pts.length) % pts.length], b = pts[i], c = pts[(i + 1) % pts.length];
      const largo = Math.hypot(c[0] - a[0], c[1] - a[1]);
      const desvio = largo === 0 ? 0 : Math.abs((c[0] - a[0]) * (a[1] - b[1]) - (a[0] - b[0]) * (c[1] - a[1])) / largo;
      if (desvio < tol) { pts.splice(i, 1); cambio = true; i--; }
    }
  }
  return pts;
}
</script>

<script>
  // Obtengo todos los radios con nombre 'programa'
  const radios = document.querySelectorAll('input[name="programa"]');
  const lugarExtraccion = document.getElementById('lugarExtraccion');
  const inputX = document.getElementById('muestra_x');
  const inputY = document.getElementById('muestra_y');

  radios.forEach(radio => {
    radio.addEventListener('change', () => {
      if (radio.value === 'SI' && radio.checked) {
        lugarExtraccion.style.display = 'block';
        inputX.setAttribute('required', 'required');
        inputY.setAttribute('required', 'required');
      } else if (radio.value === 'NO' && radio.checked) {
        lugarExtraccion.style.display = 'none';
        inputX.removeAttribute('required');
        inputY.removeAttribute('required');
      }
    });
  });
</script>
<script>
function mostrarDescripcionYacimiento() {
  const select = document.getElementById("tipo_yacimiento");
  const descripcion = document.getElementById("descripcion_yacimiento_container");
  if (select.value === "otros") {
    descripcion.style.display = "block";
    descripcion.querySelector("input").setAttribute("required", "required");
  } else {
    descripcion.style.display = "none";
    descripcion.querySelector("input").removeAttribute("required");
  }
}

function verificarTodos() {
    const condiciones = [1, 2, 3, 4];
    const todasOK = condiciones.every(n => document.getElementById(`cond${n}`).checked);

    if (todasOK) {
      document.getElementById('btnEnviar').disabled = false;
    }
    else {
      document.getElementById('btnEnviar').disabled = true;
    }
  }

  function completarFormulario(expediente) {
  if (expediente.iniciador) {
    document.querySelector('[name="iniciador"]').value =
      expediente.iniciador + ' / ' + expediente.extracto + ' / ' + expediente.nroexpediente_usado;
    document.querySelector('[name="nroexpediente_usado"]').value =
      expediente.nroexpediente_usado;

    // Habilitar botones
    
    const btnRechazo = document.getElementById('btnRechazo');
    btnRechazo.disabled = false;
    btnRechazo.onclick = function () {
      window.location.href = 'observar_expediente.php?expediente=' + encodeURIComponent(expediente.nroexpediente_usado) + '&formulario=' + encodeURIComponent("SOLICITUD PETICION MENSURA")
    };
  }
}
</script>
<script src="transformador_coordenadas.js"></script>
</body>
</html>
