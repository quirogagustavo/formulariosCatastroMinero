<div id="expediente-manual" class="alert alert-warning mt-3" role="status" hidden>
  <p>No se encontró el expediente. Puede continuar completando manualmente
    Iniciador / Asunto, el tipo de expediente y la denominación cuando corresponda.
    Los demás requisitos del formulario se mantienen.</p>
  <label for="tipo-expediente-manual" class="form-label">Tipo de expediente</label>
  <select id="tipo-expediente-manual" name="tipo_expediente_manual" class="form-select" disabled required>
    <option value="">-- Seleccione el tipo --</option>
    <option value="EXP">EXP</option>
    <option value="EXP-CATEO">EXP-CATEO</option>
    <option value="HIST">HIST</option>
    <option value="EXP-MANIF">EXP-MANIF</option>
  </select>
</div>
<input type="hidden" name="carga_manual" value="0">
