<?php
// CS 273 - Phase 7B: Add a player to Basketball 3v3 Tournament Database.
// db.php creates the existing PDO connection in $pdo.
$errors = [];
$teams = [];
$databaseReady = true;
$firstName = '';
$lastName = '';
$dateOfBirth = '';
$teamId = '';

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

try {
    require __DIR__ . '/db.php';

    // Populate the team dropdown with real teams and their database IDs.
    $teams = $pdo->query('SELECT TeamID, TeamName FROM Teams ORDER BY TeamName')->fetchAll();
} catch (Throwable $e) {
    error_log('Player form database error: ' . $e->getMessage());
    $databaseReady = false;
    $errors[] = 'The database is currently unavailable. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_form'])) {
    // trim() removes spaces before and after values submitted through POST.
    $firstName = trim((string)($_POST['first_name'] ?? ''));
    $lastName = trim((string)($_POST['last_name'] ?? ''));
    $dateOfBirth = trim((string)($_POST['date_of_birth'] ?? ''));
    $teamId = trim((string)($_POST['team_id'] ?? ''));

    // Validate required fields, field lengths, and the name format.
    foreach (['First name' => $firstName, 'Last name' => $lastName] as $label => $value) {
        if ($value === '') {
            $errors[] = "$label is required.";
        } elseif (strlen($value) > 50) {
            $errors[] = "$label must be no more than 50 characters.";
        } elseif (!preg_match("/^[\\p{L}][\\p{L}\\p{M} .'-]*$/u", $value)) {
            $errors[] = "$label may contain letters, spaces, apostrophes, hyphens, and periods only.";
        }
    }

    // Validate a real calendar date, not just the input's HTML date format.
    if ($dateOfBirth === '') {
        $errors[] = 'Date of birth is required.';
    } else {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateOfBirth);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (!$date || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $date->format('Y-m-d') !== $dateOfBirth) {
            $errors[] = 'Enter a valid date of birth.';
        } elseif ($date > new DateTimeImmutable('today')) {
            $errors[] = 'Date of birth cannot be in the future.';
        }
    }

    // Only accept a TeamID that exists in the database (a whitelist).
    $validTeamIds = array_map(static fn($team) => (string)$team['TeamID'], $teams);
    if ($teamId === '' || !ctype_digit($teamId) || !in_array($teamId, $validTeamIds, true)) {
        $errors[] = 'Select a valid team from the list.';
    }

    if ($databaseReady && !$errors) {
        try {
            // Prepared statement: values are never concatenated into SQL.
            $stmt = $pdo->prepare(
                'INSERT INTO Players (PlayerFirstName, PlayerLastName, PlayerDateOfBirth, TeamID) '
                . 'VALUES (:first_name, :last_name, :date_of_birth, :team_id)'
            );
            $stmt->bindValue(':first_name', $firstName, PDO::PARAM_STR);
            $stmt->bindValue(':last_name', $lastName, PDO::PARAM_STR);
            $stmt->bindValue(':date_of_birth', $dateOfBirth, PDO::PARAM_STR);
            $stmt->bindValue(':team_id', (int)$teamId, PDO::PARAM_INT);
            $stmt->execute();

            // Post-Redirect-Get prevents duplicate INSERTs when the page is refreshed.
            header('Location: read.php?added=1', true, 303);
            exit;
        } catch (Throwable $e) {
            error_log('Player INSERT error: ' . $e->getMessage());
            $errors[] = 'Unable to save this player. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Basketball 3v3 - Add Player</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, sans-serif; background: #f3f5f9; margin: 0; padding: 30px; color: #183153; }
    .container { max-width: 650px; margin: auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 18px #00000015; }
    h1 { margin-top: 0; }
    p { color: #555; line-height: 1.5; }
    label { display: block; margin-top: 16px; margin-bottom: 7px; font-weight: bold; }
    input, select { display: block; width: 100%; padding: 12px; border: 1px solid #a6b4c5; border-radius: 7px; font: inherit; background: white; color: #183153; }
    input:focus, select:focus { outline: 2px solid #74a7e5; }
    .button { display: inline-block; background: #183153; color: white; border: 0; padding: 12px 18px; margin-top: 22px; border-radius: 7px; cursor: pointer; font: inherit; text-decoration: none; }
    .button:hover { background: #285081; }
    .back { display: inline-block; margin-left: 12px; color: #183153; }
    .errors { background: #fff0ef; color: #8b2424; border: 1px solid #e6aaaa; border-radius: 7px; padding: 13px 17px; }
    .errors ul { margin: 8px 0 0; padding-left: 22px; }
    .help { font-size: 13px; margin-top: 5px; }
</style>
</head>
<body>
<div class="container">
    <h1>Basketball 3v3 Tournament Database</h1>
    <p>Phase 7B - PHP Insert Form</p>
    <h2>Add a New Player</h2>
    <p>Enter the player's information and choose an existing team.</p>

    <?php if ($errors): ?>
        <div class="errors" role="alert">
            <strong>Please correct the following:</strong>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($databaseReady && count($teams) === 0): ?>
        <div class="errors" role="alert">No teams found. Create a team before adding a player.</div>
    <?php endif; ?>

    <form method="post" action="insert.php" novalidate>
        <label for="first_name">First Name *</label>
        <input id="first_name" name="first_name" type="text" maxlength="50" required value="<?= h($firstName) ?>">

        <label for="last_name">Last Name *</label>
        <input id="last_name" name="last_name" type="text" maxlength="50" required value="<?= h($lastName) ?>">

        <label for="date_of_birth">Date of Birth *</label>
        <input id="date_of_birth" name="date_of_birth" type="date" required value="<?= h($dateOfBirth) ?>">
        <div class="help">Use the player's actual birth date (not a future date).</div>

        <label for="team_id">Team *</label>
        <select id="team_id" name="team_id" required>
            <option value="">-- Select a team --</option>
            <?php foreach ($teams as $team): ?>
                <option value="<?= h($team['TeamID']) ?>" <?= $teamId === (string)$team['TeamID'] ? 'selected' : '' ?>><?= h($team['TeamName']) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit" name="submit_form" value="1" class="button" <?= (!$databaseReady || !$teams) ? 'disabled' : '' ?>>Add Player</button>
        <a class="back" href="read.php">Back to Players</a>
    </form>
</div>
</body>
</html>
