<?php
include '../includes/config.php';
include '../includes/auth.php';

if (!isLoggedIn() || getUserType() != 'administrador') {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tipo_reporte = $_POST['tipo_reporte'];
    $formato = $_POST['formato'];
    $fecha_inicio = $_POST['fecha_inicio'];
    $fecha_fin = $_POST['fecha_fin'];
    
    // Construir consulta según tipo de reporte
    switch($tipo_reporte) {
        case 'citas_medico':
            $sql = "SELECT m.nombre as medico, e.nombre as especialidad, 
                           COUNT(*) as total_citas,
                           SUM(CASE WHEN c.estado = 'completada' THEN 1 ELSE 0 END) as completadas,
                           SUM(CASE WHEN c.estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas
                    FROM citas c
                    JOIN usuarios m ON c.medico_id = m.id
                    JOIN especialidades e ON c.especialidad_id = e.id
                    WHERE 1=1";
            $grupo = "GROUP BY c.medico_id";
            $titulo = "Reporte de Citas por Médico";
            break;
            
        case 'citas_especialidad':
            $sql = "SELECT e.nombre as especialidad,
                           COUNT(*) as total_citas,
                           SUM(CASE WHEN c.estado = 'completada' THEN 1 ELSE 0 END) as completadas,
                           SUM(CASE WHEN c.estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas
                    FROM citas c
                    JOIN especialidades e ON c.especialidad_id = e.id
                    WHERE 1=1";
            $grupo = "GROUP BY c.especialidad_id";
            $titulo = "Reporte de Citas por Especialidad";
            break;
            
        case 'citas_fecha':
            $sql = "SELECT DATE(c.fecha_hora) as fecha,
                           COUNT(*) as total_citas,
                           SUM(CASE WHEN c.estado = 'completada' THEN 1 ELSE 0 END) as completadas,
                           SUM(CASE WHEN c.estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas
                    FROM citas c
                    WHERE 1=1";
            $grupo = "GROUP BY DATE(c.fecha_hora)";
            $titulo = "Reporte de Citas por Fecha";
            break;
    }
    
    // Agregar filtros de fecha
    if (!empty($fecha_inicio)) {
        $sql .= " AND DATE(c.fecha_hora) >= ?";
        $params[] = $fecha_inicio;
    }
    if (!empty($fecha_fin)) {
        $sql .= " AND DATE(c.fecha_hora) <= ?";
        $params[] = $fecha_fin;
    }
    
    $sql .= " " . $grupo . " ORDER BY total_citas DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params ?? []);
    $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generar reporte según formato
    if ($formato == 'excel') {
        generarExcel($datos, $titulo);
    } else {
        generarPDF($datos, $titulo, $fecha_inicio, $fecha_fin);
    }
}

function generarExcel($datos, $titulo) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="reporte_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo "<table border='1'>";
    echo "<tr><th colspan='" . (count($datos[0]) + 1) . "'><h2>$titulo</h2></th></tr>";
    echo "<tr>";
    foreach(array_keys($datos[0]) as $columna) {
        echo "<th>" . ucfirst(str_replace('_', ' ', $columna)) . "</th>";
    }
    echo "<th>Porcentaje Completadas</th>";
    echo "</tr>";
    
    foreach($datos as $fila) {
        echo "<tr>";
        foreach($fila as $valor) {
            echo "<td>$valor</td>";
        }
        $porcentaje = $fila['total_citas'] > 0 ? round(($fila['completadas'] / $fila['total_citas']) * 100, 2) : 0;
        echo "<td>$porcentaje%</td>";
        echo "</tr>";
    }
    echo "</table>";
    exit;
}

function generarPDF($datos, $titulo, $fecha_inicio, $fecha_fin) {
    // En un sistema real, usaríamos una librería como TCPDF o Dompdf
    // Aquí simulamos la generación de PDF
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment;filename="reporte_' . date('Y-m-d') . '.pdf"');
    
    $html = "<h1>$titulo</h1>";
    $html .= "<p><strong>Período:</strong> " . 
             ($fecha_inicio ? $fecha_inicio : 'Inicio') . " - " . 
             ($fecha_fin ? $fecha_fin : 'Actual') . "</p>";
    $html .= "<p><strong>Generado:</strong> " . date('d/m/Y H:i') . "</p>";
    $html .= "<table border='1' style='width:100%;border-collapse:collapse;'>";
    $html .= "<tr>";
    foreach(array_keys($datos[0]) as $columna) {
        $html .= "<th style='background:#f2f2f2;padding:8px;'>" . ucfirst(str_replace('_', ' ', $columna)) . "</th>";
    }
    $html .= "<th style='background:#f2f2f2;padding:8px;'>Porcentaje Completadas</th>";
    $html .= "</tr>";
    
    foreach($datos as $fila) {
        $html .= "<tr>";
        foreach($fila as $valor) {
            $html .= "<td style='padding:8px;'>$valor</td>";
        }
        $porcentaje = $fila['total_citas'] > 0 ? round(($fila['completadas'] / $fila['total_citas']) * 100, 2) : 0;
        $html .= "<td style='padding:8px;'>$porcentaje%</td>";
        $html .= "</tr>";
    }
    $html .= "</table>";
    
    // En producción, usaríamos:
    // $pdf = new TCPDF();
    // $pdf->AddPage();
    // $pdf->writeHTML($html, true, false, true, false, '');
    // $pdf->Output('reporte.pdf', 'D');
    
    // Por ahora simulamos con HTML
    echo $html;
    exit;
}
?>