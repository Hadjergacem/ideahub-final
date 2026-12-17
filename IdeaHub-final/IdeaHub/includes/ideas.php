<?php
// Rules and shared pieces for ideas and comments.
// Lengths use mb_strlen, so one Arabic letter counts as one character.

const CATEGORIES = ['Technology', 'Education', 'Environment', 'Health', 'Business', 'Other'];
const TITLE_MAX = 150;
const DESCRIPTION_MAX = 5000;
const COMMENT_MAX = 2000;
const REASON_MAX = 1000;

function idea_input()
{
    return [
        'title'       => post_text('title'),
        'description' => post_text('description'),
        'category'    => post_text('category'),
    ];
}

function idea_errors(array $idea)
{
    $errors = [];

    if ($idea['title'] === '' || $idea['description'] === '') {
        $errors[] = 'Please fill in all fields.';
    }
    if (mb_strlen($idea['title']) > TITLE_MAX) {
        $errors[] = 'Title must not exceed ' . TITLE_MAX . ' characters.';
    }
    if (mb_strlen($idea['description']) > DESCRIPTION_MAX) {
        $errors[] = 'Description must not exceed ' . DESCRIPTION_MAX . ' characters.';
    }
    if (!in_array($idea['category'], CATEGORIES, true)) {
        $errors[] = 'Please select a valid category.';
    }

    return $errors;
}

/** The form shared by "Add idea" and "Edit idea". */
function render_idea_form(array $idea, $submitLabel)
{
    ?>
    <form method="post">
        <?= csrf_field() ?>

        <label for="title">Idea Title</label>
        <input type="text" id="title" name="title" dir="auto" maxlength="<?= TITLE_MAX ?>"
               value="<?= e($idea['title']) ?>" required>

        <label for="description">Description</label>
        <textarea id="description" name="description" dir="auto" rows="8"
                  maxlength="<?= DESCRIPTION_MAX ?>" required><?= e($idea['description']) ?></textarea>

        <label for="category">Category</label>
        <select id="category" name="category" required>
            <option value="">Select a category</option>
            <?php foreach (CATEGORIES as $category): ?>
                <option value="<?= e($category) ?>" <?= $idea['category'] === $category ? 'selected' : '' ?>>
                    <?= e($category) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <div class="button-row">
            <button type="submit" class="btn"><?= e($submitLabel) ?></button>
            <a class="btn secondary" href="my-ideas.php">Cancel</a>
        </div>
    </form>
    <?php
}

function status_badge($status)
{
    $status = in_array($status, ['pending', 'approved', 'rejected'], true) ? $status : 'pending';

    return '<span class="badge ' . $status . '">' . ucfirst($status) . '</span>';
}

function approved_idea_exists($ideaId)
{
    return (bool) query("SELECT 1 FROM ideas WHERE id = ? AND status = 'approved'", [$ideaId])->fetchColumn();
}

/** Delete an idea together with its comments and reactions. */
function delete_idea($ideaId)
{
    db()->beginTransaction();
    query('DELETE FROM idea_comments WHERE idea_id = ?', [$ideaId]);
    query('DELETE FROM idea_reactions WHERE idea_id = ?', [$ideaId]);
    query('DELETE FROM ideas WHERE id = ?', [$ideaId]);
    db()->commit();
}
