<!DOCTYPE html>
<html lang="en">
<head>
<title>Error</title>
<meta charset="utf-8">
<style>
body { background:black; color:#fff; font-family:sans-serif; padding:40px; }
h1 { color:#f87171; font-size:24px; }
p { color:#9CA3AF; margin:10px 0; }
code { background:#2d2c33; padding:2px 6px; border-radius:4px; font-size:13px; }
</style>
</head>
<body>
<h1><?php echo isset($heading) ? $heading : 'Error'; ?></h1>
<p><?php echo isset($message) ? $message : 'An unknown error occurred.'; ?></p>
</body>
</html>
