<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Simulador de inicio de sesión · Desarrollo</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f4f7fb; font-family: system-ui, sans-serif; color: #10294b; }
        main { width: min(420px, 92vw); background: #fff; border: 1px solid #dfe5ee; border-radius: 12px; padding: 28px; }
        .aviso { background: #fff4d6; border: 1px solid #f0c75e; border-radius: 8px; padding: 10px 12px; font-size: 14px; margin-bottom: 18px; }
        label { display: block; font-size: 14px; font-weight: 600; margin: 14px 0 6px; }
        input { width: 100%; box-sizing: border-box; padding: 10px; border: 1px solid #c8d2e0; border-radius: 8px; font-size: 15px; }
        button { margin-top: 20px; width: 100%; padding: 11px; border: 0; border-radius: 8px; background: #1b63d1; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; }
        ul { font-size: 13px; padding-left: 18px; color: #4a5b74; }
    </style>
</head>
<body>
<main>
    <h1 style="font-size: 20px; margin: 0 0 12px">Simulador de inicio de sesión</h1>
    <p class="aviso"><strong>Solo para desarrollo.</strong> Reemplaza a Microsoft mientras no se registra la aplicación en Entra. No pide contraseña y se desactiva con <code>MICROSOFT_SIMULADO=false</code>.</p>
    <form method="GET" action="{{ url('/api/auth/microsoft/callback') }}">
        <label for="email">Correo de la cuenta</label>
        <input id="email" name="email" type="email" required placeholder="L231020133@salinacruz.tecnm.mx" autofocus>
        <label for="nombre">Nombre (solo para alumnos nuevos)</label>
        <input id="nombre" name="nombre" type="text" placeholder="Nombre como aparece en Microsoft">
        <button type="submit">Continuar</button>
    </form>
    <ul>
        <li>Alumno nuevo: L + número de control nuevo, por ejemplo L231020999@salinacruz.tecnm.mx.</li>
        <li>Personal, docentes y empresas: el correo con el que están registrados.</li>
    </ul>
</main>
</body>
</html>