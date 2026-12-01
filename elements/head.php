<?php

$page_title       = $page_title       ?? 'Todo Viajes - Agencia de Viajes';
$head_base        = $head_base        ?? '';
$head_tailwind    = $head_tailwind    ?? true;
$head_fontawesome = $head_fontawesome ?? true;
$head_imacop      = $head_imacop      ?? true;

$head_dominio = defined('dominio') ? rtrim((string)dominio, '/') : '';
$head_favicon = $head_dominio . '/assets/img/favicon.png?v=2';   

?>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?php echo htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8'); ?></title>
<link rel="icon" type="image/png" href="<?php echo htmlspecialchars($head_favicon, ENT_QUOTES, 'UTF-8'); ?>"/>
<link rel="apple-touch-icon" href="<?php echo htmlspecialchars($head_favicon, ENT_QUOTES, 'UTF-8'); ?>"/>


<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet"/>
<?php if ($head_fontawesome): ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<?php endif; ?>
<?php if ($head_tailwind): ?>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<?php endif; ?>
<?php if ($head_imacop): ?>
<link rel="stylesheet" href="<?php echo $head_base; ?>assets/css/imacop-card.css">
<?php endif; ?>