<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$conn = getDBConnection();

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

    // Procesar foto a Base64
    $foto_base64 = null;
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
        $stmt = $conn->prepare("INSERT INTO paciente 
            (tipo_documento_id, numero_documento, nombre1, nombre2, apellido1, apellido2, 
             genero_id, departamento_id, municipio_id, correo, foto_base64) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("isssssiiiss", 
            $tipo_doc_id, $num_doc, $nombre1, $nombre2, $apellido1, $apellido2, 
            $genero_id, $depto_id, $muni_id, $correo, $foto_base64);

        if ($stmt->execute()) {
            header("Location: index.php?success=1");
            exit;
        } else {
            $error = "Error al guardar el paciente: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Paciente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h4><i class="fas fa-user-plus"></i> Registrar Nuevo Paciente</h4>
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
                            <?php while($row = $tipos_doc->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nombre']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Número de Documento</label>
                        <input type="text" name="numero_documento" class="form-control" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Primer Nombre</label>
                        <input type="text" name="nombre1" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Segundo Nombre</label>
                        <input type="text" name="nombre2" class="form-control">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Primer Apellido</label>
                        <input type="text" name="apellido1" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Segundo Apellido</label>
                        <input type="text" name="apellido2" class="form-control">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Género</label>
                        <select name="genero_id" class="form-select" required>
                            <?php while($row = $generos->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nombre']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Correo Electrónico</label>
                        <input type="email" name="correo" class="form-control">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Departamento</label>
                        <select name="departamento_id" id="departamento" class="form-select" required onchange="cargarMunicipios()">
                            <option value="">Seleccione...</option>
                            <?php while($row = $departamentos->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>"><?= htmlspecialchars($row['nombre']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Municipio</label>
                        <select name="municipio_id" id="municipio" class="form-select" required>
                            <option value="">Seleccione departamento primero...</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Foto del Paciente</label>
                    <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png,image/gif">
                    <small class="text-muted">Máximo recomendado: 2MB</small>
                </div>

                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <a href="index.php" class="btn btn-secondary me-2">Cancelar</a>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Guardar Paciente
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
        })
        .catch(error => console.error('Error:', error));
}
</script>
</body>
</html>
<?php $conn->close(); ?>