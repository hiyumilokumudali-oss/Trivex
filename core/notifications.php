<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Notifications';
$activePage = 'notifications';

// Temporary demo identity: Manager account (UserID 10).
// Replace this with the authenticated user's ID after login/session integration.
$notificationUserId = 10;

$notifications = [];
$totalCount = 0;
$unreadCount = 0;
$errorMessage = '';
$successMessage = '';

function notificationCategory(string $title, string $message): string
{
    $text = strtolower($title . ' ' . $message);

    if (strpos($text, 'proposal') !== false) {
        return 'proposals';
    }

    if (strpos($text, 'payment') !== false) {
        return 'payments';
    }

    if (strpos($text, 'message') !== false) {
        return 'messages';
    }

    if (
        strpos($text, 'project') !== false ||
        strpos($text, 'work') !== false ||
        strpos($text, 'assignment') !== false
    ) {
        return 'projects';
    }

    if (strpos($text, 'review') !== false) {
        return 'reviews';
    }

    return 'other';
}

function notificationIcon(string $type): string
{
    $icons = [
        'proposals' => '▱',
        'projects' => '✓',
        'messages' => '▤',
        'payments' => '▣',
        'reviews' => '★',
        'other' => '♧'
    ];

    return $icons[$type] ?? '♧';
}

function notificationTime($date): string
{
    if (empty($date)) {
        return '—';
    }

    if ($date instanceof DateTimeInterface) {
        $timestamp = $date->getTimestamp();
    } else {
        $timestamp = strtotime((string) $date);
    }

    if (!$timestamp) {
        return '—';
    }

    if (date('Y-m-d', $timestamp) === date('Y-m-d')) {
        return date('h:i A', $timestamp);
    }

    if (date('Y-m-d', $timestamp) === date('Y-m-d', strtotime('yesterday'))) {
        return 'Yesterday';
    }

    return date('d M', $timestamp);
}

try {
    $pdo = getDatabaseConnection();

    // Mark all notifications belonging to this user as read.
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST' &&
        ($_POST['notification_action'] ?? '') === 'mark_all_read'
    ) {
        $updateSql = "
            UPDATE dbo.Notifications
            SET IsRead = 1
            WHERE UserID = :userId
              AND IsRead = 0
        ";

        $updateStatement = $pdo->prepare($updateSql);
        $updateStatement->execute([
            ':userId' => $notificationUserId
        ]);

        header('Location: /core/notifications.php?updated=1');
        exit;
    }

    // Load only this demo user's notifications.
    $sql = "
        SELECT
            NotificationID,
            UserID,
            Title,
            Message,
            IsRead,
            CreatedAt
        FROM dbo.Notifications
        WHERE UserID = :userId
        ORDER BY CreatedAt DESC, NotificationID DESC
    ";

    $statement = $pdo->prepare($sql);
    $statement->execute([
        ':userId' => $notificationUserId
    ]);

    $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $type = notificationCategory(
            (string) $row['Title'],
            (string) $row['Message']
        );

        $isRead = (bool) $row['IsRead'];

        $notifications[] = [
            'id' => (int) $row['NotificationID'],
            'type' => $type,
            'icon' => notificationIcon($type),
            'title' => (string) $row['Title'],
            'description' => (string) $row['Message'],
            'time' => notificationTime($row['CreatedAt']),
            'read' => $isRead
        ];
    }

    $totalCount = count($notifications);

    $unreadCount = count(array_filter(
        $notifications,
        fn($notification) => !$notification['read']
    ));

} catch (PDOException $exception) {
    error_log('Notifications database error: ' . $exception->getMessage());
    $errorMessage = 'Unable to load notifications. Please try again later.';
}

if (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $successMessage = 'All notifications have been marked as read.';
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* =========================================================
   PAGE LAYOUT
========================================================= */

.notifications-page {
    min-height: calc(100vh - 76px);
    margin-left: 220px;
    padding: 30px;
    background: var(--page-bg);
}

/* =========================================================
   TOP BAR
========================================================= */

.trivex-topbar {
    height: 76px;
    position: sticky;
    top: 0;
    z-index: 100;

    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 25px;

    width: calc(100% - 220px);
    margin-left: 220px;
    padding: 0 28px;

    background: var(--primary-navy);
}

.topbar-logo {
    display: flex;
    align-items: center;
    flex-shrink: 0;
}

.topbar-logo img {
    display: block;
    width: 150px;
    height: 42px;
    object-fit: contain;
}

.topbar-search {
    width: min(430px, 45%);
    height: 43px;

    padding: 0 18px;

    border: none;
    outline: none;
    border-radius: 25px;

    background: #fff;
    color: var(--text-primary);

    font-family: inherit;
    font-size: 13px;
}

.topbar-user {
    display: flex;
    align-items: center;
    gap: 11px;
    flex-shrink: 0;
    color: #fff;
}

.notification-bell {
    font-size: 19px;
}

.user-avatar {
    width: 40px;
    height: 40px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 50%;
    background: #fff;
    color: var(--primary-navy);

    font-weight: 700;
}

.topbar-user strong {
    display: block;
    font-size: 12px;
}

.topbar-user small {
    display: block;
    margin-top: 3px;
    color: #CBD5E1;
    font-size: 10px;
}

/* =========================================================
   SIDEBAR
========================================================= */

.notifications-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    bottom: 0;
    z-index: 110;

    width: 220px;
    padding: 20px 13px;

    overflow-y: auto;

    background: var(--primary-navy);
}

.notifications-sidebar .sidebar-brand {
    display: flex;
    align-items: center;
    gap: 10px;

    margin: 0 12px 35px;

    color: #fff;
    font-size: 27px;
    font-weight: 700;
    letter-spacing: 1px;
    text-decoration: none;
}

.notifications-sidebar .sidebar-brand img {
    width: 40px;
    height: 40px;
    object-fit: contain;
}

.notifications-sidebar nav {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.notifications-sidebar nav a {
    min-height: 43px;

    display: flex;
    align-items: center;
    gap: 13px;

    padding: 0 14px;

    border-radius: 9px;

    color: #F1F5F9;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;

    transition: background .2s ease;
}

.notifications-sidebar nav a:hover {
    background: rgba(255, 255, 255, .10);
}

.notifications-sidebar nav a.active {
    background: var(--primary-orange);
    color: #fff;
}

.menu-icon {
    width: 17px;
    flex-shrink: 0;
    text-align: center;
    font-size: 16px;
}

/* =========================================================
   PAGE HEADING
========================================================= */

.notifications-page h1 {
    margin: 0 0 7px;
    color: var(--primary-navy);
    font-size: 26px;
    font-weight: 700;
}

.notifications-subtitle {
    margin: 0 0 25px;
    color: var(--text-secondary);
    font-size: 13px;
    line-height: 1.6;
}

/* =========================================================
   NOTIFICATION TOOLBAR
========================================================= */

.notification-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;

    margin-bottom: 18px;

    border-bottom: 1px solid var(--border);
}

.notification-tabs {
    display: flex;
    align-items: center;
    gap: 25px;

    overflow-x: auto;
    scrollbar-width: thin;
}

.notification-tab {
    position: relative;

    padding: 12px 8px;

    border: none;
    background: transparent;

    color: var(--text-secondary);
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;

    cursor: pointer;
}

.notification-tab:hover {
    color: var(--primary-navy);
}

.notification-tab.active {
    color: var(--primary-navy);
}

.notification-tab.active::after {
    position: absolute;
    right: 0;
    bottom: -1px;
    left: 0;

    height: 3px;

    border-radius: 3px;
    background: var(--primary-orange);

    content: "";
}

.tab-count {
    margin-left: 4px;
    color: var(--text-secondary);
    font-size: 10px;
}

.mark-read-button {
    padding: 10px 0;

    border: none;
    background: transparent;

    color: #2585B9;
    font-family: inherit;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;

    cursor: pointer;
}

.mark-read-button:hover {
    color: var(--primary-orange);
}

.mark-read-button:disabled {
    color: var(--text-secondary);
    cursor: not-allowed;
    opacity: .6;
}

/* =========================================================
   NOTIFICATION LIST
========================================================= */

.notification-list {
    display: flex;
    flex-direction: column;

    overflow: hidden;

    border: 1px solid var(--border);
    border-radius: 12px;

    background: #fff;
}

.notification-item {
    min-height: 68px;

    display: flex;
    align-items: center;
    gap: 15px;

    padding: 13px 18px;

    border-bottom: 1px solid #EDF0F4;

    transition: background .2s ease;
}

.notification-item:last-child {
    border-bottom: none;
}

.notification-item:hover {
    background: #FAFBFD;
}

.notification-item.unread {
    background: #FBFCFE;
}

.notification-icon {
    width: 38px;
    height: 38px;
    flex-shrink: 0;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 10px;

    font-size: 18px;
    font-weight: 700;
}

.icon-proposals {
    background: #FFF2E4;
    color: #E98525;
}

.icon-projects {
    background: #E8F7EF;
    color: #36A36B;
}

.icon-messages {
    background: #E8F5FC;
    color: #2585B9;
}

.icon-payments {
    background: #EEF1F8;
    color: #425B85;
}

.icon-reviews {
    background: #FFF7DF;
    color: #D7A52A;
}

.icon-other {
    background: #EEF1F8;
    color: #425B85;
}

.notification-content {
    flex: 1;
    min-width: 0;
}

.notification-content h3 {
    margin: 0 0 5px;

    color: var(--text-primary);
    font-size: 12px;
    font-weight: 700;
}

.notification-content p {
    margin: 0;

    color: var(--text-secondary);
    font-size: 11px;
    line-height: 1.5;
}

.notification-time {
    flex-shrink: 0;

    color: var(--text-secondary);
    font-size: 10px;
}

.unread-dot {
    width: 7px;
    height: 7px;
    flex-shrink: 0;

    border-radius: 50%;
    background: var(--primary-orange);
}

.notification-item[hidden] {
    display: none;
}

/* =========================================================
   EMPTY STATE
========================================================= */

.empty-notifications {
    display: none;

    padding: 35px;

    text-align: center;
    color: var(--text-secondary);
    font-size: 13px;
}

/* =========================================================
   RESPONSIVE DESIGN
========================================================= */

@media (max-width: 800px) {

    .notifications-page {
        margin-left: 190px;
        padding: 22px 18px;
    }

    .notifications-sidebar {
        width: 190px;
    }

    .trivex-topbar {
        width: calc(100% - 190px);
        margin-left: 190px;
        padding: 0 18px;
    }

    .topbar-logo img {
        width: 115px;
    }

    .notifications-sidebar .sidebar-brand {
        font-size: 23px;
    }

    .notification-tabs {
        gap: 15px;
    }
}

@media (max-width: 600px) {

    .notifications-sidebar {
        display: none;
    }

    .notifications-page {
        margin-left: 0;
        padding: 20px 14px;
    }

    .trivex-topbar {
        width: 100%;
        margin-left: 0;
        padding: 0 14px;
        gap: 12px;
    }

    .topbar-logo img {
        width: 90px;
    }

    .topbar-search {
        width: 42%;
        min-width: 100px;
    }

    .topbar-user {
        gap: 6px;
    }

    .topbar-user small {
        display: none;
    }

    .user-avatar {
        width: 34px;
        height: 34px;
    }

    .notification-toolbar {
        align-items: flex-start;
        flex-direction: column;
        gap: 5px;
    }

    .notification-tabs {
        width: 100%;
        gap: 15px;
    }

    .mark-read-button {
        align-self: flex-end;
        padding-top: 0;
    }

    .notification-item {
        gap: 10px;
        padding: 12px;
    }

    .notification-content h3 {
        font-size: 11px;
    }

    .notification-content p {
        font-size: 10px;
    }

    .notification-time {
        font-size: 9px;
    }
}
</style>

<!-- =====================================================
     TOP BAR
===================================================== -->

<header class="trivex-topbar">

    <input
        class="topbar-search"
        type="search"
        placeholder="Search projects, proposals..."
        aria-label="Search"
    >

    <div class="topbar-user">

        <span class="notification-bell" aria-hidden="true">♧</span>

        <span class="user-avatar">M</span>

        <div>
            <strong>Member 02</strong>
            <small>Core Workflow</small>
        </div>

    </div>

</header>

<!-- =====================================================
     SIDEBAR
===================================================== -->

<aside class="notifications-sidebar">

    <a class="sidebar-brand" href="/index.php">

        <img
            src="/assets/images/logo/trivex-logo-full.png"
            alt=""
        >

        <span>TRIVEX</span>

    </a>

    <nav aria-label="Dashboard navigation">

        <a href="#">
            <span class="menu-icon">▦</span>
            <span>Dashboard</span>
        </a>

        <a href="#">
            <span class="menu-icon">◇</span>
            <span>Projects</span>
        </a>

        <a href="/core/proposals.php">
            <span class="menu-icon">▤</span>
            <span>Proposals</span>
        </a>

        <a href="/core/hiring-assignment.php">
            <span class="menu-icon">▣</span>
            <span>Assignments</span>
        </a>

        <a href="/core/project-workspace.php">
            <span class="menu-icon">▧</span>
            <span>Workspace</span>
        </a>

        <a href="/core/messages.php">
            <span class="menu-icon">▣</span>
            <span>Messages</span>
        </a>

        <a href="/core/payment-management.php">
            <span class="menu-icon">▣</span>
            <span>Payments</span>
        </a>

        <a href="/core/reviews.php">
            <span class="menu-icon">★</span>
            <span>Reviews</span>
        </a>

        <a href="/core/notifications.php" class="active" aria-current="page">
            <span class="menu-icon">♧</span>
            <span>Notifications</span>
        </a>

    </nav>

</aside>

<!-- =====================================================
     MAIN CONTENT
===================================================== -->

<main class="notifications-page">

    <h1>Notifications</h1>

    <p class="notifications-subtitle">
        Stay updated with your latest activities and project updates.
    </p>

    <?php if ($successMessage !== ''): ?>

        <div style="background:#E4F7ED;color:#27845B;padding:12px 15px;border-radius:8px;margin-bottom:18px;font-size:12px;">
            <?= e($successMessage) ?>
        </div>

    <?php endif; ?>

    <?php if ($errorMessage !== ''): ?>

        <div style="background:#FDECEC;color:#B42318;padding:12px 15px;border-radius:8px;margin-bottom:18px;font-size:12px;">
            <?= e($errorMessage) ?>
        </div>

    <?php endif; ?>

    <div class="notification-toolbar">

        <div class="notification-tabs">

            <button
                type="button"
                class="notification-tab active"
                data-filter="all"
            >
                All
                <span class="tab-count">(<?= $totalCount ?>)</span>
            </button>

            <button
                type="button"
                class="notification-tab"
                data-filter="unread"
            >
                Unread
                <span class="tab-count">(<?= $unreadCount ?>)</span>
            </button>

            <button
                type="button"
                class="notification-tab"
                data-filter="proposals"
            >
                Proposals
            </button>

            <button
                type="button"
                class="notification-tab"
                data-filter="projects"
            >
                Projects
            </button>

            <button
                type="button"
                class="notification-tab"
                data-filter="payments"
            >
                Payments
            </button>

            <button
                type="button"
                class="notification-tab"
                data-filter="messages"
            >
                Messages
            </button>

            <button
                type="button"
                class="notification-tab"
                data-filter="reviews"
            >
                Reviews
            </button>

            <button
                type="button"
                class="notification-tab"
                data-filter="other"
            >
                Other
            </button>

        </div>

        <form method="POST" style="margin:0;">

            <input
                type="hidden"
                name="notification_action"
                value="mark_all_read"
            >

            <button
                type="submit"
                class="mark-read-button"
                id="markAllRead"
                <?= $unreadCount === 0 ? 'disabled' : '' ?>
            >
                Mark All as Read
            </button>

        </form>

    </div>

    <!-- NOTIFICATION ITEMS -->

    <section
        class="notification-list"
        id="notificationList"
        aria-label="Notification list"
    >

        <?php foreach ($notifications as $notification): ?>

            <article
                class="notification-item <?= !$notification['read'] ? 'unread' : '' ?>"
                data-id="<?= (int) $notification['id'] ?>"
                data-type="<?= e($notification['type']) ?>"
                data-read="<?= $notification['read'] ? 'true' : 'false' ?>"
            >

                <div class="notification-icon icon-<?= e($notification['type']) ?>">
                    <?= e($notification['icon']) ?>
                </div>

                <div class="notification-content">

                    <h3><?= e($notification['title']) ?></h3>

                    <p><?= e($notification['description']) ?></p>

                </div>

                <span class="notification-time">
                    <?= e($notification['time']) ?>
                </span>

                <?php if (!$notification['read']): ?>

                    <span class="unread-dot" aria-label="Unread"></span>

                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    </section>

    <div class="empty-notifications" id="emptyNotifications">
        No notifications found.
    </div>

</main>

<!-- =====================================================
     NOTIFICATION JAVASCRIPT
===================================================== -->

<script>
document.addEventListener('DOMContentLoaded', function () {

    const tabs = document.querySelectorAll('.notification-tab');
    const items = document.querySelectorAll('.notification-item');
    const emptyMessage = document.getElementById('emptyNotifications');

    function applyFilter(filter) {

        let visibleCount = 0;

        items.forEach(function (item) {

            const type = item.dataset.type;
            const isUnread = item.dataset.read === 'false';

            let show = false;

            if (filter === 'all') {

                show = true;

            } else if (filter === 'unread') {

                show = isUnread;

            } else {

                show = type === filter;

            }

            item.hidden = !show;

            if (show) {
                visibleCount++;
            }

        });

        emptyMessage.style.display =
            visibleCount === 0 ? 'block' : 'none';

    }

    tabs.forEach(function (tab) {

        tab.addEventListener('click', function () {

            tabs.forEach(function (button) {
                button.classList.remove('active');
            });

            this.classList.add('active');

            applyFilter(this.dataset.filter);

        });

    });

    // Unread count is loaded from the database by PHP.
    // Mark All as Read is submitted to the server and updates dbo.Notifications.

    applyFilter('all');

});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>