<?php
if (empty($teacher) || !isset($courseRow, $e)) { http_response_code(403); exit('Forbidden'); }
$courseUrl = $route.'?course_id='.$course;
$active = empty($courseRow['archived_at']);
$failed = $quizFormAction ?? null;
$error = $quizFormError ?? '';
$old = $failed ? array_filter($_POST, 'is_string') : [];
$lengths = ['prompt'=>1000, 'option_a'=>500, 'option_b'=>500, 'option_c'=>500, 'option_d'=>500];
foreach ($lengths as $field => $limit) {
    if (isset($old[$field])) $old[$field] = mb_substr($old[$field], 0, $limit);
}
$questionFields = static function (string $prefix, array $values) use ($e): void { ?>
    <div class="bl-field">
        <label for="<?= $prefix ?>-prompt">Question</label>
        <textarea id="<?= $prefix ?>-prompt" name="prompt" maxlength="1000" required rows="2"><?= "\n".$e($values['prompt'] ?? '') ?></textarea>
    </div>
    <fieldset class="bl-quiz-choice-fields">
        <legend>Answer options</legend>
        <p class="bl-muted">Enter four choices and select the correct answer.</p>
        <?php foreach (['A','B','C','D'] as $key): $field = 'option_'.strtolower($key); ?>
            <div class="bl-quiz-choice-row">
                <div class="bl-field">
                    <label for="<?= $prefix ?>-<?= $key ?>">Option <?= $key ?></label>
                    <input id="<?= $prefix ?>-<?= $key ?>" name="<?= $field ?>" maxlength="500" required value="<?= $e($values[$field] ?? '') ?>">
                </div>
                <label class="bl-quiz-correct">
                    <input type="radio" name="correct_option" value="<?= $key ?>" required<?= ($values['correct_option'] ?? '') === $key ? ' checked' : '' ?>>
                    <span>Correct<span class="bl-quiz-sr-only"> answer is option <?= $key ?></span></span>
                </label>
            </div>
        <?php endforeach; ?>
    </fieldset>
<?php }; ?>

<p><a href="<?= $e($selected ? $courseUrl : $route) ?>">&larr; <?= $selected ? 'Course quizzes' : 'All courses' ?></a></p>
<?php if (!$active): ?><p class="bl-muted">Archived course. Quiz editing is closed.</p><?php endif; ?>
<?php if ($error !== ''): ?><p class="bl-card bl-quiz-error" role="alert"><?= $e($error) ?></p><?php endif; ?>

<?php if (!$selected): ?>
    <h2><?= $e($courseRow['course_name']) ?></h2>
    <?php if ($active): ?>
        <section class="bl-card" aria-labelledby="create-quiz-title">
            <h3 id="create-quiz-title">Create a quiz</h3>
            <form class="bl-quiz-start" method="post" action="<?= $e($courseUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <div class="bl-field">
                    <label for="quiz-title">Quiz title</label>
                    <input id="quiz-title" name="title" required maxlength="150" value="<?= $e(mb_substr($old['title'] ?? '', 0, 150)) ?>">
                </div>
                <button class="bl-button" name="action" value="create">Create draft</button>
            </form>
        </section>
    <?php endif; ?>

    <section class="bl-card" aria-labelledby="course-quizzes-title">
        <h3 id="course-quizzes-title">Course quizzes</h3>
        <?php if (!$quizzes): ?><p>No quizzes yet.</p><?php endif; ?>
        <ul class="bl-quiz-list">
            <?php foreach ($quizzes as $item): ?>
                <li>
                    <a href="<?= $e($courseUrl.'&quiz_id='.(int)$item['id']) ?>"><?= $e($item['title']) ?></a>
                    <span class="bl-muted"><?= $item['published_at'] ? 'Published' : 'Draft' ?>
                        <?php if ($item['deadline']): ?> · Due <?= $e($item['deadline']) ?><?php endif; ?>
                        <?php if ($item['duration_minutes']): ?> · <?= (int)$item['duration_minutes'] ?> min<?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <details class="bl-card bl-quiz-disclosure"<?= $failed === 'bank' ? ' open' : '' ?>>
        <summary>Question bank (<?= count($bank) ?> / 100)</summary>
        <?php if ($active && count($bank) < 100): ?>
            <form method="post" action="<?= $e($courseUrl) ?>">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <?php $questionFields('bank', $failed === 'bank' ? $old : []); ?>
                <button class="bl-button" name="action" value="bank">Save reusable question</button>
            </form>
        <?php endif; ?>
        <?php if (!$bank): ?><p>No saved questions.</p><?php endif; ?>
        <?php foreach ($bank as $item): ?>
            <details class="bl-quiz-question bl-quiz-disclosure">
                <summary><?= $e($item['prompt']) ?></summary>
                <ol type="A">
                    <?php foreach (['a','b','c','d'] as $key): ?><li><?= $e($item['option_'.$key]) ?></li><?php endforeach; ?>
                </ol>
                <p>Correct answer <?= $e($item['correct_option']) ?></p>
            </details>
        <?php endforeach; ?>
    </details>

<?php else: ?>
    <?php $published = $selected['published_at'] !== null; $editable = $active && !$published; ?>
    <p class="bl-muted bl-quiz-course"><?= $e($courseRow['course_name']) ?></p>
    <h2><?= $e($selected['title']) ?></h2>
    <p class="bl-muted"><?= $published ? 'Published · '.$submittedCount.' submitted' : 'Draft · '.count($questions).' / 30 questions' ?></p>
    <?php if (!$editable): ?>
        <?php if (!empty($selected['deadline'])): ?><p>Due <?= $e($selected['deadline']) ?></p><?php endif; ?>
        <?php if (!empty($selected['duration_minutes'])): ?><p>Time limit <?= (int)$selected['duration_minutes'] ?> minutes</p><?php endif; ?>
    <?php endif; ?>

    <?php if ($active): ?>
        <details class="bl-card bl-quiz-disclosure"<?= $failed === 'schedule' ? ' open' : '' ?>>
            <summary>Quiz settings<?= empty($selected['deadline']) && empty($selected['duration_minutes']) ? ' (optional)' : '' ?></summary>
            <form method="post" action="<?= $e($url) ?>">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <?php $schedule = $failed === 'schedule' ? $old : $selected; ?>
                <div class="bl-field">
                    <label for="quiz-deadline">Deadline</label>
                    <input type="datetime-local" id="quiz-deadline" name="deadline" step="1" value="<?= $e(str_replace(' ', 'T', $schedule['deadline'] ?? '')) ?>">
                </div>
                <?php if (!$published): ?>
                    <div class="bl-field">
                        <label for="quiz-duration">Time limit in minutes</label>
                        <input type="number" id="quiz-duration" name="duration_minutes" min="1" max="1440" value="<?= $e($schedule['duration_minutes'] ?? '') ?>">
                    </div>
                <?php endif; ?>
                <p class="bl-muted">Deadlines use the LMS clock. Leave optional fields blank to clear them.</p>
                <button class="bl-button bl-button-secondary" name="action" value="schedule">Save settings</button>
            </form>
        </details>
    <?php endif; ?>

    <?php if ($editable && count($questions) < 30): ?>
        <section class="bl-card" aria-labelledby="write-question-title">
            <h3 id="write-question-title">Add a question</h3>
            <form method="post" action="<?= $e($url) ?>">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <?php $questionFields('new', $failed === 'add_question' ? $old : []); ?>
                <button class="bl-button" name="action" value="add_question">Add question</button>
            </form>

            <?php
            $used = array_map('intval', array_column($questions, 'bank_id'));
            $available = array_filter($bank, static fn($item) => !in_array((int)$item['id'], $used, true));
            ?>
            <?php if ($available): ?>
                <details class="bl-quiz-disclosure bl-quiz-bank-picker">
                    <summary>Use a saved question</summary>
                    <form method="post" action="<?= $e($url) ?>">
                        <input type="hidden" name="csrf_token" value="<?= $token ?>">
                        <div class="bl-field">
                            <label for="bank-id">Question from this course's bank</label>
                            <select id="bank-id" name="bank_id" required>
                                <option value="">Select a question</option>
                                <?php foreach ($available as $item): ?>
                                    <option value="<?= (int)$item['id'] ?>"><?= $e($item['prompt']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="bl-button bl-button-secondary" name="action" value="add">Add saved question</button>
                    </form>
                </details>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($questions): ?>
        <section class="bl-card" aria-labelledby="quiz-questions-title">
            <h3 id="quiz-questions-title">Quiz questions</h3>
            <?php foreach ($questions as $i => $item): ?>
                <?php $id = (int)$item['id']; $retry = $failed === 'edit_question' && ($old['question_id'] ?? null) === (string)$id; ?>
                <details class="bl-quiz-question bl-quiz-disclosure"<?= $retry ? ' open' : '' ?>>
                    <summary><?= $i + 1 ?>. <?= $e($item['prompt']) ?></summary>
                    <?php if ($editable): ?>
                        <form method="post" action="<?= $e($url) ?>">
                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                            <input type="hidden" name="question_id" value="<?= $id ?>">
                            <?php $questionFields('question-'.$id, $retry ? $old : $item); ?>
                            <button class="bl-button" name="action" value="edit_question">Save changes</button>
                        </form>
                        <form method="post" action="<?= $e($url) ?>">
                            <input type="hidden" name="csrf_token" value="<?= $token ?>">
                            <input type="hidden" name="question_id" value="<?= $id ?>">
                            <button class="bl-button bl-button-secondary" name="action" value="remove">Remove question</button>
                        </form>
                    <?php else: ?>
                        <ol type="A">
                            <?php foreach (['a','b','c','d'] as $key): ?><li><?= $e($item['option_'.$key]) ?></li><?php endforeach; ?>
                        </ol>
                        <p>Correct answer <?= $e($item['correct_option']) ?></p>
                    <?php endif; ?>
                </details>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($editable && $questions): ?>
        <section class="bl-card" aria-labelledby="publish-quiz-title">
            <h3 id="publish-quiz-title">Publish quiz</h3>
            <form method="post" action="<?= $e($url) ?>">
                <input type="hidden" name="csrf_token" value="<?= $token ?>">
                <label class="bl-quiz-confirm">
                    <input type="checkbox" name="confirm_publish" value="1" required>
                    <span>This quiz is ready for students. Publishing locks the questions and time limit.</span>
                </label>
                <button class="bl-button" name="action" value="publish">Publish quiz</button>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($published): ?>
        <section class="bl-card" aria-labelledby="quiz-results-title">
            <h3 id="quiz-results-title">Submitted results</h3>
            <?php if (!($scoreRows ?? [])): ?><p>No submissions on this page.</p><?php else: ?>
                <div class="bl-quiz-results" tabindex="0" role="region" aria-label="Quiz results">
                    <table>
                        <thead><tr><th scope="col">Student</th><th scope="col">Submitted</th><th scope="col">Points</th><th scope="col">Score</th></tr></thead>
                        <tbody>
                            <?php foreach ($scoreRows as $row): ?>
                                <tr>
                                    <td><?= $e($row['username']) ?></td>
                                    <td><?= $e($row['submitted_at']) ?></td>
                                    <td><?= $row['score'] === null ? 'Review required' : ((int)$row['score']['points'].' / '.(int)$row['score']['total']) ?></td>
                                    <td><?= $row['score'] === null ? 'Unavailable' : ((int)$row['score']['percent'].'%') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <?php if (($scorePage ?? 1) > 1 || ($scoreMore ?? false)): ?>
                <nav class="bl-actions" aria-label="Result pages">
                    <?php if ($scorePage > 1): ?><a href="<?= $e($url.'&score_page='.($scorePage - 1)) ?>">Previous</a><?php endif; ?>
                    <span>Page <?= (int)$scorePage ?></span>
                    <?php if ($scoreMore): ?><a href="<?= $e($url.'&score_page='.($scorePage + 1)) ?>">Next</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
