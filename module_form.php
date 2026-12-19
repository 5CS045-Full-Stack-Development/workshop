<div class="module-info">
	<h2><?= e($formHeading) ?></h2>

	<?php if ($errors): ?>
		<ul class="errors">
		<?php foreach ($errors as $error): ?>
			<li><?= e($error) ?></li>
		<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<form method="post" enctype="multipart/form-data" class="form">
		<label for="title">Title</label>
		<input type="text" id="title" name="title" maxlength="255" value="<?= e($values['title']) ?>">

		<label for="paragraph">Description</label>
		<textarea id="paragraph" name="paragraph" rows="5"><?= e($values['paragraph']) ?></textarea>

		<label for="level">Level</label>
		<select id="level" name="level">
			<option value="">Choose a level</option>
			<?php foreach (LEVELS as $lvl): ?>
				<option value="<?= e($lvl) ?>" <?= $values['level'] === $lvl ? 'selected' : '' ?>><?= e($lvl) ?></option>
			<?php endforeach; ?>
		</select>

		<label for="length">Length (weeks)</label>
		<input type="number" id="length" name="length" min="1" max="104" value="<?= e($values['length']) ?>">

		<label for="semester">Semester</label>
		<input type="number" id="semester" name="semester" min="1" max="8" value="<?= e($values['semester']) ?>">

		<?php if (!empty($currentImage)): ?>
			<p>Current image:</p>
			<img class="preview" src="uploads/<?= rawurlencode($currentImage) ?>" alt="">
		<?php endif; ?>

		<label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
		<input type="file" id="file" name="file" accept="image/jpeg,image/png,image/webp">

		<div class="actions">
			<button type="submit"><?= e($submitLabel) ?></button>
			<a href="index.php">Cancel</a>
		</div>
	</form>
</div>
