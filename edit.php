<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$conn = getDBConnection();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Obtener datos del paciente
$stmt = $conn->prepare("SELECT * FROM paciente WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$paciente = $result->fetch_assoc();

if (!$paciente) {
    header("Location: index.php");
    exit;
}

// Consultas para selects
$departamentos = $conn->query("SELECT * FROM departamentos ORDER BY nombre");
$tipos_doc     = $conn->query("SELECT * FROM tipos_documento");
$generos       = $conn->query("SELECT * FROM genero");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $tipo_doc_id     = (int)$_POST['tipo_documento_id'];
    $num_doc         = trim($_POST['numero_documento']);
    $nombre1         = trim($_POST['nombre1']);
    $nombre2         = trim($_POST['nombre2'] ?? '');
    $apellido1       = trim($_POST['apellido1']);
    $apellido2       = trim($_POST['apellido2'] ?? '');
    $genero_id       = (int)$_POST['genero_id'];
    $depto_id        = (int)$_POST['departamento_id'];
    $muni_id         = (int)$_POST['municipio_id'];
    $correo          = trim($_POST['correo'] ?? '');

    // Procesar foto (solo si se sube una nueva)
    $foto_base64 = $paciente['foto_base64']; // Mantener foto anterior por defecto
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif'];
        if (in_array($_FILES['foto']['type'], $allowed)) {
            $imageData = file_get_contents($_FILES['foto']['tmp_name']);
            $foto_base64 = 'data:' . $_FILES['foto']['type'] . ';base64,' . base64_encode($imageData);
        } else {
            $error = "Solo se permiten imágenes JPG, PNG o GIF";
        }
    }

    if (!isset($error)) {
        $stmt = $conn->prepare("UPDATE paciente SET 
            tipo_documento_id = ?, numero_documento = ?, nombre1 = ?, nombre2 = ?, 
            apellido1 = ?, apellido2 = ?, genero_id = ?, departamento_id = ?, 
            municipio_id = ?, correo = ?, foto_base64 = ? 
            WHERE id = ?");
        
        $stmt->bind_param("isssssiiissi", 
            $tipo_doc_id, $num_doc, $nombre1, $nombre2, $apellido1, $apellido2, 
            $genero_id, $depto_id, $muni_id, $correo, $foto_base64, $id);

        if ($stmt->execute()) {
            header("Location: index.php?success=2");
            exit;
        } else {
            $error = "Error al actualizar el paciente: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Paciente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="card shadow">
        <div class="card-header bg-warning text-dark">
            <h4><i class="fas fa-user-edit"></i> Editar Paciente</h4>
        </div>
        <div class="card-body">
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Tipo de Documento</label>
                        <select name="tipo_documento_id" class="form-select" required>
                            <?php 
                            $tipos_doc->data_seek(0);
                            while($row = $tipos_doc->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>" <?= $row['id'] == $paciente['tipo_documento_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($row['nombre']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Número de Documento</label>
                        <input type="text" name="numero_documento" class="form-control" 
                               value="<?= htmlspecialchars($paciente['numero_documento']) ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Primer Nombre</label>
                        <input type="text" name="nombre1" class="form-control" 
                               value="<?= htmlspecialchars($paciente['nombre1']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Segundo Nombre</label>
                        <input type="text" name="nombre2" class="form-control" 
                               value="<?= htmlspecialchars($paciente['nombre2']) ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Primer Apellido</label>
                        <input type="text" name="apellido1" class="form-control" 
                               value="<?= htmlspecialchars($paciente['apellido1']) ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Segundo Apellido</label>
                        <input type="text" name="apellido2" class="form-control" 
                               value="<?= htmlspecialchars($paciente['apellido2']) ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Género</label>
                        <select name="genero_id" class="form-select" required>
                            <?php 
                            $generos->data_seek(0);
                            while($row = $generos->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>" <?= $row['id'] == $paciente['genero_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($row['nombre']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="correo" class="form-control" 
                               value="<?= htmlspecialchars($paciente['correo']) ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Departamento</label>
                        <select name="departamento_id" id="departamento" class="form-select" required onchange="cargarMunicipios()">
                            <option value="">Seleccione...</option>
                            <?php 
                            $departamentos->data_seek(0);
                            while($row = $departamentos->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>" <?= $row['id'] == $paciente['departamento_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($row['nombre']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Municipio</label>
                        <select name="municipio_id" id="municipio" class="form-select" required>
                            <!-- Se cargará con JavaScript -->
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Foto Actual</label><br>
                    <?php if ($paciente['foto_base64']): ?>
                        <img src="<?= $paciente['foto_base64'] ?>" class="img-thumbnail mb-2" style="max-height: 150px;">
                    <?php else: ?>
                        <p class="text-muted">No hay foto</p>
                    <?php endif; ?>
                    
                    <label class="form-label mt-3">Subir Nueva Foto (opcional)</label>
                    <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/gif">
                </div>

                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="index.php" class="btn btn-secondary me-2">Cancelar</a>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-save"></i> Actualizar Paciente
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function cargarMunicipios() {
    const deptoId = document.getElementById('departamento').value;
    const muniSelect = document.getElementById('municipio');
    
    if (!deptoId) {
        muniSelect.innerHTML = '<option value="">Seleccione departamento primero...</option>';
        return;
    }

    fetch('get_municipios.php?depto_id=' + deptoId)
        .then(response => response.text())
        .then(html => {
            muniSelect.innerHTML = html;
            // Seleccionar municipio actual después de cargar
            const currentMuni = "<?= $paciente['municipio_id'] ?>";
            if (currentMuni) {
                setTimeout(() => {
                    muniSelect.value = currentMuni;
                }, 100);
            }
        });
}

// Cargar municipios al iniciar
window.onload = cargarMunicipios;
</script>
</body>
</html>
<?php $conn->close(); ?>