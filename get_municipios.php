<?php
require 'config.php';
$conn = getDBConnection();
$depto_id = (int)$_GET['depto_id'];
$result = $conn->query("SELECT id, nombre FROM municipios WHERE departamento_id = $depto_id");
echo '<option value="">Seleccione...</option>';
while($row = $result->fetch_assoc()) {
    echo "<option value='{$row['id']}'>{$row['nombre']}</option>";
}
$conn->close();
?>