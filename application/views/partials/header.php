<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title ?? 'The Photo Cabin'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo base_url('assets/css/app.css'); ?>">
    <?php if (isset($css) && $css): ?>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/' . $css . '.css'); ?>">
    <?php endif; ?>
    <script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    cabin: { DEFAULT: 'black', card: '#1e1d22', card2: '#2d2c33', accent: '#e0b775' }
                }
            }
        }
    }
    </script>
</head>
<body class="antialiased animate-fadeIn">
