<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT id, title, paragraph, level, length, semester
     FROM Module
     WHERE id = :id'
);
$stmt->execute(['id' => $id]);
$module = $stmt->fetch();
if (!$module) {
    exit('Module not found.');
}

$stmt = $pdo->prepare(
    'SELECT Teacher.name
     FROM TeacherDocs
     INNER JOIN Teacher ON TeacherDocs.teacher_id = Teacher.id
     WHERE TeacherDocs.module_id = :id
     ORDER BY Teacher.name'
);
$stmt->execute(['id' => $id]);
$teachers = $stmt->fetchAll();

// 4. Docs of this module (Module -> ModuleDocs -> Docs)
$stmt = $pdo->prepare(
    'SELECT Docs.id, Docs.link
     FROM ModuleDocs
     INNER JOIN Docs ON ModuleDocs.docs_id = Docs.id
     WHERE ModuleDocs.module_id = :id
     ORDER BY Docs.id'
);
$stmt->execute(['id' => $id]);
$docs = $stmt->fetchAll();

// 5. Videos of this module (Module -> ModuleVideo -> Video)
$stmt = $pdo->prepare(
    'SELECT Video.id, Video.link
     FROM ModuleVideo
     INNER JOIN Video ON ModuleVideo.video_id = Video.id
     WHERE ModuleVideo.module_id = :id
     ORDER BY Video.id'
);
$stmt->execute(['id' => $id]);
$videos = $stmt->fetchAll();

$sidebar = [];
$all = $pdo->query('SELECT id, title, semester FROM Module ORDER BY semester, id')->fetchAll();
foreach ($all as $m) {
    $sidebar[$m['semester'] ?? 0][] = $m;
}

$pageTitle = $module['title'];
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
			<div class="module-info">
				<h2>Module Name: <?= e($module['title']) ?></h2>
				<p>
					Module Teacher(s):
					<?php if (!$teachers): ?>
						Not assigned
					<?php else: ?>
						<?php
						$names = [];
						foreach ($teachers as $t) {
							$names[] = e($t['name']);
						}
						echo implode(', ', $names);
						?>
					<?php endif; ?>
				</p>
				<p><?= e($module['level']) ?> - <?= e(formatDuration($module['length'])) ?> - Semester <?= (int) $module['semester'] ?></p>
				<p><?= e($module['paragraph'] ?? '') ?></p>

				<h3>Module Docs:</h3>
			</div>

			<div class="docs">
				<?php if (!$docs): ?>
					<p>No docs for this module yet.</p>
				<?php endif; ?>
				<?php foreach ($docs as $i => $doc): ?>
					<a class="card" href="<?= e($doc['link']) ?>" target="_blank" rel="noopener">
						<h2>DOC <?= $i + 1 ?></h2>
						<p><?= e($doc['link']) ?></p>
					</a>
				<?php endforeach; ?>
			</div>

			<div class="module-info">
				<h3>Module Videos:</h3>
			</div>

			<div class="videos">
				<?php if (!$videos): ?>
					<p>No videos for this module yet.</p>
				<?php endif; ?>
				<?php foreach ($videos as $i => $video): ?>
					<div class="video-item">
						<video src="<?= e($video['link']) ?>" controls></video>
						<div class="video-info">
							<h3>Video <?= $i + 1 ?></h3>
							<p><?= e($video['link']) ?></p>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
	</div>
<?php require __DIR__ . '/footer.php'; ?>
