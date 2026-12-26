<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= e($pageTitle ?? 'Docs') ?></title>
	<link rel="stylesheet" href="style.css">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
</head>
<body>

<header>
	<nav>
		<h2>Swornim Chhetri</h2>
		<div class="navigation">
			<span><a href="index.php"><i class="fa-solid fa-house"></i></a></span>
			<span class="<?= ($active ?? '') === 'docs' ? 'selected' : '' ?>"><a href="index.php">Docs</a></span>
			<span class="<?= ($active ?? '') === 'add' ? 'selected' : '' ?>"><a href="add.php">Add Module</a></span>
			<?php if (isset($_SESSION['user_id'])): ?>
				<span><a href="logout.php">Logout</a></span>
			<?php endif; ?>
		</div>
	</nav>
</header>

<main>
