{{-- Les messageries ignorent les fichiers CSS : les styles sont donc écrits dans les balises. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Vite &amp; Gourmand</title>
</head>
<body style="margin:0;padding:24px;background-color:#F8F1E7;color:#2B1E16;font-family:Arial,sans-serif;font-size:16px;line-height:1.5;">
    <div style="max-width:560px;margin:0 auto;padding:24px;background-color:#FFFDF8;">
        <p style="margin-top:0;font-size:22px;font-weight:bold;">Vite &amp; Gourmand</p>
        @yield('contenu')
        <p style="margin-bottom:0;">L'équipe Vite &amp; Gourmand</p>
    </div>
</body>
</html>
