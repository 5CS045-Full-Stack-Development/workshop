<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

$search  = trim($_GET['q'] ?? '');
$filter  = trim($_GET['filter'] ?? '');
if (!in_array($filter, LEVELS, true)) {
	$filter = ''; // only allow known levels
}
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 6;

$where  = [];
$params = [];
if ($search !== '') {
	$where[] = 'm.title LIKE :search';
	$params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
	$where[] = 'm.level = :filter';
	$params['filter'] = $filter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql  = ' FROM Module m LEFT JOIN Image i ON m.img = i.id';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages   = max(1, (int) ceil($totalRecords / $perPage));
$page   = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT m.id, m.title, m.paragraph, m.level, m.length, m.semester, i.link AS image, i.alt AS image_alt'
     . $fromSql . $whereSql
     . ' ORDER BY m.id DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
	$stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

// Sidebar: all modules grouped by semester
$sidebar = [];
$all = $pdo->query('SELECT id, title, semester FROM Module ORDER BY semester, id')->fetchAll();
foreach ($all as $m) {
	$sidebar[$m['semester'] ?? 0][] = $m;
}

$pageTitle = 'Docs';
$active = 'docs';
require __DIR__ . '/header.php';
?>
	<div class="content">
		<aside class="sidebar">
			<h2>Quick Links</h2>
			<br>
			<?php foreach ($sidebar as $semester => $mods): ?>
				<h3>Semester <?= (int) $semester ?></h3>
				<ul>
					<?php foreach ($mods as $m): ?>
						<li><a href="module.php?id=<?= (int) $m['id'] ?>"><?= e($m['title']) ?></a></li>
					<?php endforeach; ?>
				</ul>
				<br>
			<?php endforeach; ?>
		</aside>

		<section class="content-area">
			<form method="get" action="index.php" class="search-form">
				<input type="search" name="q" placeholder="Search" value="<?= e($search) ?>">
				<select name="filter">
					<option value="">All levels</option>
					<?php foreach (LEVELS as $lvl): ?>
						<option value="<?= e($lvl) ?>" <?= $filter === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit">Search</button>
				<a href="index.php">Reset</a>
			</form>

			<p class="result-count"><?= $totalRecords ?> record(s) found</p>

			<div class="docs">
			<?php if (!$rows): ?>
				<p>No records found.</p>
			<?php endif; ?>

			<?php foreach ($rows as $row): ?>
				<article class="card">
					<h2><a href="module.php?id=<?= (int) $row['id'] ?>"><?= e($row['title']) ?></a></h2>
					<p><?= e($row['paragraph'] ?? '') ?></p>
					<p><?= e($row['level']) ?> - <?= e(formatDuration($row['length'])) ?> - Semester <?= (int) $row['semester'] ?></p>
					<?php if (!empty($row['image'])): ?>
						<img src="uploads/<?= rawurlencode($row['image']) ?>" alt="<?= e($row['image_alt'] ?? '') ?>">
					<?php else: ?>
						<img src="images/module.png" alt="">
					<?php endif; ?>
					<div class="actions">
						<a href="edit.php?id=<?= (int) $row['id'] ?>">Edit</a>
						<a href="delete.php?id=<?= (int) $row['id'] ?>">Delete</a>
					</div>
				</article>
			<?php endforeach; ?>
			</div>

			<div class="pagination">
			<?php
			for ($i = 1; $i <= $totalPages; $i++) {
				$linkParams = ['page' => $i];
				if ($search !== '') {
					$linkParams['q'] = $search;
				}
				if ($filter !== '') {
					$linkParams['filter'] = $filter;
				}
				$url = 'index.php?' . http_build_query($linkParams);
				$cls = $i === $page ? ' class="current"' : '';
				echo '<a' . $cls . ' href="' . htmlspecialchars($url) . '">' . $i . '</a> ';
			}
			?>
			</div>
		</section>
	</div>
<?php require __DIR__ . '/footer.php'; ?>
