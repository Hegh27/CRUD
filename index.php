<?php
require 'config.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$conn = getDBConnection();

// Eliminar
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM paciente WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: index.php");
    exit;
}

$result = $conn->query("SELECT p.*, t.nombre as tipo_doc, g.nombre as genero_nombre, 
                        d.nombre as depto, m.nombre as muni 
                        FROM paciente p 
                        JOIN tipos_documento t ON p.tipo_documento_id = t.id 
                        JOIN genero g ON p.genero_id = g.id 
                        JOIN departamentos d ON p.departamento_id = d.id 
                        JOIN municipios m ON p.municipio_id = m.id 
                        ORDER BY p.apellido1, p.apellido2");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Pacientes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-hospital-user"></i> Gestión de Pacientes</h2>
        <div>
            <span class="me-3">👤 <?= htmlspecialchars($_SESSION['user_name']) ?></span>
            <a href="logout.php" class="btn btn-outline-danger btn-sm">Cerrar Sesión</a>
        </div>
    </div>

    <a href="create.php" class="btn btn-success mb-3"><i class="fas fa-plus"></i> Nuevo Paciente</a>

    <div class="card shadow">
        <div class="card-body">
            <table class="table table-hover table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Foto</th>
                        <th>Documento</th>
                        <th>Paciente</th>
                        <th>Género</th>
                        <th>Ubicación</th>
                        <th>Correo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <?php if($row['foto_base64']): ?>
                                <img src="<?= $row['foto_base64'] ?>" class="rounded-circle" width="60" height="60" style="object-fit: cover;">
                            <?php else: ?>
                                <i class="fas fa-user-circle fa-3x text-secondary"></i>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['tipo_doc'] . ' ' . $row['numero_documento']) ?></td>
                        <td><?= htmlspecialchars($row['nombre1'].' '.$row['nombre2'].' '.$row['apellido1'].' '.$row['apellido2']) ?></td>
                        <td><?= htmlspecialchars($row['genero_nombre']) ?></td>
                        <td><?= htmlspecialchars($row['depto'] . ' - ' . $row['muni']) ?></td>
                        <td><?= htmlspecialchars($row['correo']) ?></td>
                        <td>
                            <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="index.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" 
                               onclick="return confirm('¿Eliminar este paciente?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>
<?php $conn->close(); ?>