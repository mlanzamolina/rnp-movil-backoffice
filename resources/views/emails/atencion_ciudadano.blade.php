<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; color: #333; }
        .header { background-color: #f58220; color: #fff; padding: 16px 20px; }
        .header h2 { margin: 0; }
        .content { padding: 20px; }
        .mensaje { border: 1px solid #ccc; border-radius: 6px; padding: 16px; background: #f9f9f9; white-space: pre-line; }
        .footer { padding: 16px 20px; color: #777; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Atención al Ciudadano</h2>
    </div>

    <div class="content">
        <p>Estimado(a) {{ $reporte->nombre_completo ?? 'ciudadano(a)' }},</p>

        <p>En relación a su reporte <strong>#{{ $reporte->id }}</strong>, le compartimos el siguiente mensaje:</p>

        <div class="mensaje">{{ $cuerpo }}</div>

        <p style="margin-top:20px;">
            <strong>Estado actual del reporte:</strong>
            {{ ucfirst(str_replace('_', ' ', $reporte->estado)) }}
        </p>
    </div>

    <div class="footer">
        <p>Saludos cordiales,<br>Registro Nacional de las Personas (RNP)</p>
    </div>
</body>
</html>
