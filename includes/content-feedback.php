<?php
/**
 * Listener ratings and moderated reviews for song and video detail pages.
 *
 * Requires: db(), current_user(), verify_csrf(), csrf_field(), flash(), redirect(),
 *           url(), e(), initial(), format_date().
 */
declare(strict_types=1);

/**
 * Handle a rating/review POST and load the feedback shown on the page.
 *
 * @return array{errors:array<int,string>,average:float,count:int,reviews:array<int,array<string,mixed>>,user_rating:int,can_review:bool}
 */
function content_feedback(PDO $pdo, string $type, int $contentId, string $pagePath): array
{
    $user = current_user();
    $errors = [];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['feedback_action'])) {
        $action = (string) $_POST['feedback_action'];

        if (!$user) {
            flash('error', 'Log in to rate or review this release.');
            redirect('login.php');
        }

        if (!in_array($type, ['song', 'video'], true) || $contentId <= 0) {
            $errors[] = 'This release is no longer available.';
        } elseif (!verify_csrf()) {
            $errors[] = 'Your session expired before the form was sent. Please try again.';
        } elseif ($action === 'rating') {
            $rating = (int) ($_POST['rating'] ?? 0);
            if ($rating < 1 || $rating > 5) {
                $errors[] = 'Choose a rating from 1 to 5 stars.';
            } else {
                $exists = $pdo->prepare('SELECT id FROM ratings WHERE user_id = ? AND content_type = ? AND content_id = ? LIMIT 1');
                $exists->execute([(int) $user['id'], $type, $contentId]);
                if ($exists->fetchColumn()) {
                    $errors[] = 'You already rated this release. Only one rating is allowed per account.';
                } else {
                    try {
                        $insert = $pdo->prepare('INSERT INTO ratings (user_id, content_type, content_id, rating) VALUES (?, ?, ?, ?)');
                        $insert->execute([(int) $user['id'], $type, $contentId, $rating]);
                        flash('success', 'Thanks — your ' . $rating . '-star rating is saved.');
                        redirect($pagePath . '#reviews');
                    } catch (PDOException $exception) {
                        $errors[] = 'You already rated this release. Only one rating is allowed per account.';
                    }
                }
            }
        } elseif ($action === 'review') {
            $body = trim((string) ($_POST['body'] ?? ''));
            if (mb_strlen($body) < 10) {
                $errors[] = 'Tell us a little more. Reviews need at least 10 characters.';
            } elseif (mb_strlen($body) > 1500) {
                $errors[] = 'Keep your review under 1,500 characters.';
            } else {
                try {
                    $insert = $pdo->prepare('INSERT INTO reviews (user_id, content_type, content_id, body, status) VALUES (?, ?, ?, ?, \'pending\')');
                    $insert->execute([(int) $user['id'], $type, $contentId, $body]);
                    flash('success', 'Thanks for your review. It will appear once a moderator approves it.');
                    redirect($pagePath . '#reviews');
                } catch (PDOException $exception) {
                    error_log('[SOUND] Review insert failed: ' . $exception->getMessage());
                    $errors[] = 'We could not save your review just now. Please try again.';
                }
            }
        } else {
            $errors[] = 'That feedback action is not supported.';
        }
    }

    $stats = $pdo->prepare('SELECT AVG(rating) AS average, COUNT(*) AS total FROM ratings WHERE content_type = ? AND content_id = ?');
    $stats->execute([$type, $contentId]);
    $row = $stats->fetch() ?: ['average' => 0, 'total' => 0];

    $userRating = 0;
    if ($user) {
        $mine = $pdo->prepare('SELECT rating FROM ratings WHERE user_id = ? AND content_type = ? AND content_id = ? ORDER BY id DESC LIMIT 1');
        $mine->execute([(int) $user['id'], $type, $contentId]);
        $userRating = (int) ($mine->fetchColumn() ?: 0);
    }

    $list = $pdo->prepare(
        'SELECT r.id, r.body, r.created_at, u.name AS author_name,
                (SELECT rt.rating FROM ratings rt
                  WHERE rt.user_id = r.user_id AND rt.content_type = r.content_type AND rt.content_id = r.content_id
                  ORDER BY rt.id DESC LIMIT 1) AS author_rating
         FROM reviews r
         JOIN users u ON u.id = r.user_id
         WHERE r.content_type = ? AND r.content_id = ? AND r.status = \'approved\'
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT 12'
    );
    $list->execute([$type, $contentId]);

    return [
        'errors' => $errors,
        'average' => (float) $row['average'],
        'count' => (int) $row['total'],
        'reviews' => $list->fetchAll(),
        'user_rating' => $userRating,
        'can_review' => $user !== null,
    ];
}

/** Render the star row for a numeric score. */
function feedback_stars(float $score): string
{
    $filled = (int) round(max(0, min(5, $score)));
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="bi ' . ($i <= $filled ? 'bi-star-fill' : 'bi-star') . '" aria-hidden="true"></i>';
    }

    return $html;
}

/** Render the feedback panel for a song or video. */
function render_content_feedback(array $feedback, string $label): void
{
    $count = (int) $feedback['count'];
    $average = (float) $feedback['average'];
    $userRating = (int) $feedback['user_rating'];
    $errors = $feedback['errors'];
    ?>
    <section class="content-feedback reveal" id="reviews" aria-labelledby="feedback-title">
        <div class="feedback-summary">
            <p class="eyebrow">Listener feedback</p>
            <h2 class="subsection-title" id="feedback-title">Rate it. <em>Review it.</em></h2>

            <div class="feedback-score">
                <strong><?= $count > 0 ? e(number_format($average, 1)) : '—' ?></strong>
                <div>
                    <span class="feedback-stars" aria-hidden="true"><?= feedback_stars($count > 0 ? $average : 0) ?></span>
                    <p><?= $count === 1 ? '1 rating' : $count . ' ratings' ?> for this <?= e($label) ?><?= $count > 0 ? ' · average ' . e(number_format($average, 1)) . ' out of 5' : '' ?></p>
                </div>
            </div>

            <?php if ($errors): ?>
                <div class="form-errors" role="alert">
                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                    <div>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <div class="feedback-panel">
                <?php if (!$feedback['can_review']): ?>
                    <p class="feedback-login">Log in to rate this <?= e($label) ?> and leave a review for other listeners.</p>
                    <div class="feedback-login__actions">
                        <a class="btn btn-sound-primary" href="<?= url('login.php') ?>">Log in</a>
                        <a class="btn btn-sound-ghost" href="<?= url('register.php') ?>">Create account</a>
                    </div>
                <?php else: ?>
                    <form class="feedback-form" method="post" action="#reviews">
                        <?= csrf_field() ?>
                        <input type="hidden" name="feedback_action" value="rating">
                        <fieldset class="feedback-rate">
                            <legend>Your rating</legend>
                            <?php if ($userRating > 0): ?>
                                <p class="feedback-rated"><span class="feedback-stars" aria-hidden="true"><?= feedback_stars((float) $userRating) ?></span> You rated this <?= $userRating ?> out of 5.</p>
                            <?php else: ?>
                                <div class="feedback-rate__options" role="radiogroup" aria-label="Rating from 1 to 5 stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <label class="feedback-rate__option">
                                            <input type="radio" name="rating" value="<?= $i ?>" required>
                                            <span><i class="bi bi-star-fill" aria-hidden="true"></i><em><?= $i ?></em></span>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                                <button class="btn btn-sound-ghost btn-sm" type="submit">Save rating</button>
                            <?php endif; ?>
                        </fieldset>
                    </form>

                    <form class="feedback-form feedback-form--review" method="post" action="#reviews">
                        <?= csrf_field() ?>
                        <input type="hidden" name="feedback_action" value="review">
                        <div class="form-field">
                            <label for="feedback-body">Write a review <span class="form-hint">10–1,500 characters · shown after moderation</span></label>
                            <textarea id="feedback-body" name="body" rows="4" maxlength="1500" placeholder="What stayed with you? Tell other listeners." required></textarea>
                        </div>
                        <button class="btn btn-sound-primary btn-sm" type="submit">Submit review <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="feedback-reviews">
            <div class="feedback-reviews__head">
                <h3>Listener reviews</h3>
                <span><?= $feedback['reviews'] ? count($feedback['reviews']) . ' published' : 'Approved by SOUND' ?></span>
            </div>

            <?php if (!$feedback['reviews']): ?>
                <div class="feedback-empty">
                    <i class="bi bi-chat-quote" aria-hidden="true"></i>
                    <p>No approved reviews yet. Be the first to share what you heard.</p>
                </div>
            <?php else: ?>
                <div class="feedback-review-list">
                    <?php foreach ($feedback['reviews'] as $review): ?>
                        <article class="feedback-review">
                            <header>
                                <span class="feedback-review__avatar" aria-hidden="true"><?= e(initial((string) $review['author_name'])) ?></span>
                                <div>
                                    <strong><?= e($review['author_name']) ?></strong>
                                    <small>
                                        <?= e(format_date((string) $review['created_at'])) ?>
                                        <?php if ($review['author_rating'] !== null): ?>
                                            <span aria-hidden="true">·</span>
                                            <span class="feedback-stars feedback-stars--sm" aria-label="Rated <?= (int) $review['author_rating'] ?> out of 5"><?= feedback_stars((float) $review['author_rating']) ?></span>
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </header>
                            <p><?= nl2br(e($review['body'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php
}
