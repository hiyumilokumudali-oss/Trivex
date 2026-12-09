<?php
/**
 * TRIVEX - Freelancer module bootstrap.
 * Every freelancer page loads this file first.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';

/* ------------------------------------------------------------------
 * CONFIRMED tables (from SSMS) are written directly in the queries:
 *   FreelancerProfiles (FreelancerProfileID, UserID, ProfilePicture,
 *                       Bio, ExperienceLevel, PortfolioURL)
 *   FreelancerServices (FreelancerServiceID, FreelancerProfileID,
 *                       ServiceID, CustomServiceName, Description,
 *                       Price, DeliveryDays)
 *   FreelancerSkills   (FreelancerProfileID, SkillID)
 *
 * NOT YET CONFIRMED: the names below are guesses that follow the same
 * naming style. Open schema.php in the browser to see the real names
 * and change these lines if they are different.
 * ------------------------------------------------------------------ */
const T_USERS        = 'Users';
const C_USER_ID      = 'UserID';
const C_USER_NAME    = 'FullName';
const C_USER_EMAIL   = 'Email';

const T_SKILLS       = 'Skills';
const C_SKILL_ID     = 'SkillID';
const C_SKILL_NAME   = 'SkillName';

const T_SERVICES     = 'Services';
const C_SERVICE_ID   = 'ServiceID';
const C_SERVICE_NAME = 'ServiceName';

/* Suggested values for ExperienceLevel (varchar 20).
   Values already stored in the table are added to the list automatically. */
const EXPERIENCE_LEVELS = ['Beginner', 'Intermediate', 'Expert'];

/* Profile picture uploads */
const UPLOAD_DIR_FS    = __DIR__ . '/../../uploads/profiles/'; // folder on disk
const UPLOAD_DIR_WEB   = 'uploads/profiles/';                 // value saved in the DB
const MAX_UPLOAD_BYTES = 2097152;                             // 2 MB

$pdo = getDatabaseConnection();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

/** Problems with the guessed names above; shown as a yellow banner. */
$schemaWarnings = [];

/* ============================ helpers ============================ */

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Quote a table/column name for SQL Server: Users -> [Users] */
function q(string $name): string
{
    return '[' . str_replace(']', ']]', $name) . ']';
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('This form has expired. Go back, reload the page and try again.');
    }
}

function money($value): string
{
    return 'LKR ' . number_format((float)$value, 2);
}

/** Turn the ProfilePicture value into something an <img> can use. */
function picture_url(?string $path): ?string
{
    if ($path === null || trim($path) === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return '../' . ltrim($path, '/');
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= strtoupper(substr($part, 0, 1));
    }
    return $letters !== '' ? $letters : 'F';
}

function avatar_html(?array $profile, string $name, string $class = 'avatar'): string
{
    $url = picture_url($profile['ProfilePicture'] ?? null);
    if ($url) {
        return '<img class="' . h($class) . '" src="' . h($url) . '" alt="' . h($name) . '">';
    }
    return '<div class="' . h($class) . ' avatar-initials">' . h(initials($name)) . '</div>';
}

/* ======================== current freelancer ======================== */

$currentUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
$devMode = false;

if ($currentUserId === null) {
    // There is no login page yet, so use the first freelancer in the
    // database. Once login sets $_SESSION['user_id'], this is skipped.
    $first = $pdo->query('SELECT TOP 1 UserID FROM FreelancerProfiles ORDER BY FreelancerProfileID')->fetchColumn();
    if ($first !== false) {
        $currentUserId = (int)$first;
        $devMode = true;
    }
}

if ($currentUserId === null) {
    exit('Nobody is logged in and the FreelancerProfiles table is empty. '
        . 'Log in first, or set $_SESSION[\'user_id\'] to a UserID from the ' . T_USERS . ' table.');
}

function load_profile(PDO $pdo, int $userId): ?array
{
    $st = $pdo->prepare(
        'SELECT FreelancerProfileID, UserID, ProfilePicture, Bio, ExperienceLevel, PortfolioURL
           FROM FreelancerProfiles
          WHERE UserID = ?'
    );
    $st->execute([$userId]);
    return $st->fetch() ?: null;
}

$profile   = load_profile($pdo, $currentUserId);
$profileId = $profile ? (int)$profile['FreelancerProfileID'] : null;

$user = ['name' => 'Freelancer', 'email' => ''];
try {
    $st = $pdo->prepare(
        'SELECT ' . q(C_USER_NAME) . ' AS name, ' . q(C_USER_EMAIL) . ' AS email
           FROM ' . q(T_USERS) . '
          WHERE ' . q(C_USER_ID) . ' = ?'
    );
    $st->execute([$currentUserId]);
    if ($row = $st->fetch()) {
        $user = ['name' => $row['name'] ?: 'Freelancer', 'email' => $row['email'] ?? ''];
    }
} catch (PDOException $e) {
    $schemaWarnings[] = 'Could not read the name and email from ' . T_USERS . ' ('
        . C_USER_NAME . ', ' . C_USER_EMAIL . '). Fix the names at the top of includes/bootstrap.php.';
}

/** Pages that need a profile send the user to Edit Profile first. */
function require_profile(?int $profileId): void
{
    if ($profileId === null) {
        flash('Create your freelancer profile first.', 'info');
        redirect('edit-profile.php');
    }
}

/* ============================ data access ============================ */

function my_skills(PDO $pdo, int $profileId, array &$warnings): array
{
    try {
        $st = $pdo->prepare(
            'SELECT fs.SkillID, s.' . q(C_SKILL_NAME) . ' AS SkillName
               FROM FreelancerSkills fs
               JOIN ' . q(T_SKILLS) . ' s ON s.' . q(C_SKILL_ID) . ' = fs.SkillID
              WHERE fs.FreelancerProfileID = ?
              ORDER BY s.' . q(C_SKILL_NAME)
        );
        $st->execute([$profileId]);
        return $st->fetchAll();
    } catch (PDOException $e) {
        $warnings[] = 'Could not read skill names from ' . T_SKILLS . ' (' . C_SKILL_ID . ', '
            . C_SKILL_NAME . '). Fix the names at the top of includes/bootstrap.php.';
        $st = $pdo->prepare(
            "SELECT SkillID, CONCAT('Skill #', SkillID) AS SkillName
               FROM FreelancerSkills WHERE FreelancerProfileID = ? ORDER BY SkillID"
        );
        $st->execute([$profileId]);
        return $st->fetchAll();
    }
}

function all_skills(PDO $pdo, array &$warnings): array
{
    try {
        return $pdo->query(
            'SELECT ' . q(C_SKILL_ID) . ' AS SkillID, ' . q(C_SKILL_NAME) . ' AS SkillName
               FROM ' . q(T_SKILLS) . ' ORDER BY ' . q(C_SKILL_NAME)
        )->fetchAll();
    } catch (PDOException $e) {
        $warnings[] = 'Could not read the skills list from ' . T_SKILLS
            . '. Fix the names at the top of includes/bootstrap.php.';
        return [];
    }
}

/** Service catalogue (Services table). Returns null if it can't be read. */
function service_catalog(PDO $pdo, array &$warnings): ?array
{
    try {
        return $pdo->query(
            'SELECT ' . q(C_SERVICE_ID) . ' AS ServiceID, ' . q(C_SERVICE_NAME) . ' AS ServiceName
               FROM ' . q(T_SERVICES) . ' ORDER BY ' . q(C_SERVICE_NAME)
        )->fetchAll();
    } catch (PDOException $e) {
        $warnings[] = 'Could not read the service catalogue from ' . T_SERVICES . ' (' . C_SERVICE_ID
            . ', ' . C_SERVICE_NAME . '). Only custom service names can be used until the names in '
            . 'includes/bootstrap.php are fixed.';
        return null;
    }
}

function my_services(PDO $pdo, int $profileId, array &$warnings): array
{
    try {
        $st = $pdo->prepare(
            "SELECT fsv.FreelancerServiceID, fsv.ServiceID, fsv.CustomServiceName, fsv.Description,
                    fsv.Price, fsv.DeliveryDays,
                    COALESCE(NULLIF(fsv.CustomServiceName, ''), sv." . q(C_SERVICE_NAME) . ",
                             CONCAT('Service #', fsv.FreelancerServiceID)) AS DisplayName
               FROM FreelancerServices fsv
               LEFT JOIN " . q(T_SERVICES) . ' sv ON sv.' . q(C_SERVICE_ID) . ' = fsv.ServiceID
              WHERE fsv.FreelancerProfileID = ?
              ORDER BY fsv.FreelancerServiceID DESC'
        );
        $st->execute([$profileId]);
        return $st->fetchAll();
    } catch (PDOException $e) {
        $st = $pdo->prepare(
            "SELECT FreelancerServiceID, ServiceID, CustomServiceName, Description, Price, DeliveryDays,
                    COALESCE(NULLIF(CustomServiceName, ''), CONCAT('Service #', FreelancerServiceID)) AS DisplayName
               FROM FreelancerServices
              WHERE FreelancerProfileID = ?
              ORDER BY FreelancerServiceID DESC"
        );
        $st->execute([$profileId]);
        return $st->fetchAll();
    }
}

/** How complete the profile is, as a checklist and a percentage. */
function profile_completeness(?array $profile, int $skillCount, int $serviceCount): array
{
    $items = [
        'Profile picture'      => !empty($profile['ProfilePicture']),
        'Bio'                  => !empty(trim((string)($profile['Bio'] ?? ''))),
        'Experience level'     => !empty($profile['ExperienceLevel']),
        'Portfolio link'       => !empty($profile['PortfolioURL']),
        'At least one skill'   => $skillCount > 0,
        'At least one service' => $serviceCount > 0,
    ];
    $done = count(array_filter($items));
    return ['items' => $items, 'percent' => (int)round($done / count($items) * 100)];
}
