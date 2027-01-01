<?php
declare(strict_types=1);

// Hourly batch: delete accounts that were not activated within a day of registration.
// Command line only, never over HTTP. The schedule is described in final-api/README.md.
if (php_sapi_name() !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../app/common/db.php';
require_once __DIR__ . '/../app/common/account_form.php';

const BATCH_LOG_FILE = __DIR__ . '/log/delete_inactive_users.log';
const BATCH_AVATAR_DIR = __DIR__ . '/../web/avatar';
const BATCH_MAX_ATTEMPTS = 3;

/** Append one line such as "2027-01-01 10:00:00  deleted 2 users" to the batch log. */
function batch_log(string $message): void
{
    $line = date('Y-m-d H:i:s') . '  ' . $message . PHP_EOL;
    if (file_put_contents(BATCH_LOG_FILE, $line, FILE_APPEND | LOCK_EX) === false) {
        error_log('[batch] Cannot write the batch log: ' . $message);
    }
}

/** Delete the expired accounts in one transaction and return the rows that were really deleted. */
function delete_inactive_users(PDO $db): array
{
    // Same isolation level as registration, which can replace an expired account at the same time.
    $db->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $db->beginTransaction();
    $users = $db->query(
        'SELECT id, email, avatar FROM users WHERE status = 0 AND created < NOW() - INTERVAL 1 DAY'
    )->fetchAll();

    // The DELETE checks the condition again, so an account activated after the SELECT is kept.
    // Going by id, no account outside the list is deleted and every avatar to remove is known.
    $delete = $db->prepare(
        'DELETE FROM users WHERE id = :id AND status = 0 AND created < NOW() - INTERVAL 1 DAY'
    );
    $deleted = [];
    foreach ($users as $user) {
        $delete->execute(['id' => $user['id']]);
        if ($delete->rowCount() === 1) {
            $deleted[] = $user;
        }
    }
    $db->commit();
    return $deleted;
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

for ($attempt = 1; ; $attempt++) {
    $db = null;
    try {
        $db = db();
        $deleted = delete_inactive_users($db);
        break;
    } catch (PDOException $exception) {
        if ($db !== null && $db->inTransaction()) {
            $db->rollBack();
        }
        $code = $exception->errorInfo[1] ?? $exception->getCode();
        // 1213 (deadlock), for example with a registration that reuses the same email: try again.
        if ($code === 1213 && $attempt < BATCH_MAX_ATTEMPTS) {
            continue;
        }
        error_log('[batch] delete_inactive_users: ' . $exception->getMessage());
        // The web server may serve this log, so the details only go to the PHP error log.
        batch_log('ERROR database error ' . $code . ', see the PHP error log');
        exit(1);
    }
}

// Only after the commit: a rollback must not leave an account without its avatar.
foreach ($deleted as $user) {
    remove_avatar(BATCH_AVATAR_DIR, (string) $user['avatar']);
}
batch_log('deleted ' . count($deleted) . ' users');
exit(0);
