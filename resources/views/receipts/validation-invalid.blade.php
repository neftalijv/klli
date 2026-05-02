<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Recibo no válido</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
        }

        .container {
            max-width: 920px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
        }

        .badge {
            display: inline-block;
            background: #fee2e2;
            color: #b91c1c;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 18px;
        }

        .title {
            font-size: 34px;
            font-weight: bold;
            margin-bottom: 12px;
        }

        .subtitle {
            color: #475569;
            margin-bottom: 28px;
            line-height: 1.6;
        }

        .grid {
            display: table;
            width: 100%;
            table-layout: fixed;
        }

        .col {
            display: table-cell;
            vertical-align: top;
        }

        .left {
            width: 66%;
            padding-right: 16px;
        }

        .right {
            width: 34%;
        }

        .panel {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            padding: 20px;
            margin-bottom: 16px;
        }

        .label {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 8px;
        }

        .value {
            font-size: 15px;
            font-weight: bold;
            word-break: break-word;
        }

        .status-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 18px;
            padding: 20px;
            color: #991b1b;
        }

        .status-title {
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .status-value {
            font-size: 22px;
            font-weight: bold;
        }

        .helper {
            margin-top: 12px;
            color: #7f1d1d;
            line-height: 1.6;
            font-size: 14px;
        }

        .back-link {
            display: inline-block;
            margin-top: 18px;
            background: #0f172a;
            color: #ffffff;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 14px;
            font-weight: bold;
        }

        .back-link:hover {
            background: #1e293b;
        }

        .footer-note {
            margin-top: 18px;
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="badge">Recibo no válido</div>

            <div class="title">No fue posible validar este recibo</div>

            <div class="subtitle">
                El código de validación proporcionado no corresponde a un recibo registrado en el sistema o ya no se encuentra disponible para verificación.
            </div>

            <div class="grid">
                <div class="col left">
                    <div class="panel">
                        <div class="label">Código consultado</div>
                        <div class="value">{{ $uuid }}</div>
                    </div>

                    <div class="panel">
                        <div class="label">Qué puede haber pasado</div>
                        <div style="line-height: 1.7; color: #334155; font-size: 14px;">
                            • El QR fue leído de forma incorrecta.<br>
                            • El enlace fue alterado o incompleto.<br>
                            • El recibo no fue emitido desde este sistema.
                        </div>
                    </div>

                    <div class="footer-note">
                        Si consideras que este comprobante debería ser válido, solicita al administrador del coto que verifique el folio o vuelva a compartir el recibo original.
                    </div>
                </div>

                <div class="col right">
                    <div class="status-box">
                        <div class="status-title">Estado</div>
                        <div class="status-value">Inválido</div>

                        <div class="helper">
                            Este documento no pudo ser autenticado.
                        </div>
                    </div>

                    <a href="/" class="back-link">Volver al inicio</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
