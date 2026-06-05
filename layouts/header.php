<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' — ' : '' ?>GoodyStorage</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        .sidebar-link.active { background-color: #af1e1e; color: #fff; }
        .sidebar-link:hover:not(.active) { background-color: #8a1e1e; }
        .badge-low { background-color: #fee2e2; color: #dc2626; }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: { DEFAULT: '#1d4ed8', dark: '#1e40af', light: '#dbeafe' }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50 text-gray-800">
