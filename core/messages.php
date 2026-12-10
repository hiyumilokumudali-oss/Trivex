<?php
require_once __DIR__ . '/../config/database.php';

$pageTitle = 'Messages';
$activePage = 'messages';

$dashboardLinks = [
    ['key'=>'dashboard', 'label'=>'Dashboard', 'url'=>'#', 'icon'=>'▦'],
    ['key'=>'projects', 'label'=>'Projects', 'url'=>'#', 'icon'=>'◇'],
    ['key'=>'proposals', 'label'=>'Proposals', 'url'=>'/core/proposals.php', 'icon'=>'▤'],
    ['key'=>'assignments', 'label'=>'Assignments', 'url'=>'/core/hiring-assignment.php', 'icon'=>'▣'],
    ['key'=>'workspace', 'label'=>'Workspace', 'url'=>'/core/project-workspace.php', 'icon'=>'▧'],
    ['key'=>'messages', 'label'=>'Messages', 'url'=>'/core/messages.php', 'icon'=>'✉'],
    ['key'=>'payments', 'label'=>'Payments', 'url'=>'/core/payment-management.php', 'icon'=>'▣'],
    ['key'=>'reviews', 'label'=>'Reviews', 'url'=>'#', 'icon'=>'★'],
    ['key'=>'notifications', 'label'=>'Notifications', 'url'=>'#', 'icon'=>'♧']
];

$pdo = getDatabaseConnection();
$conversations = [];
$conversationMap = [];
$selectedConversationId = 0;
$errorMessage = '';

try {

    // Load conversations
    $conversationSql = "
        SELECT
            c.ConversationID,
            c.AssignmentID,
            pr.ProjectID,
            pr.Title AS ProjectName,
            clientUser.FirstName AS ClientFirstName,
            clientUser.LastName AS ClientLastName,
            freelancerUser.FirstName AS FreelancerFirstName,
            freelancerUser.LastName AS FreelancerLastName
        FROM dbo.Conversations c
        INNER JOIN dbo.ProjectAssignments pa
            ON c.AssignmentID = pa.AssignmentID
        INNER JOIN dbo.Projects pr
            ON pa.ProjectID = pr.ProjectID
        INNER JOIN dbo.ClientProfiles cp
            ON pr.ClientProfileID = cp.ClientProfileID
        INNER JOIN dbo.Users clientUser
            ON cp.UserID = clientUser.UserID
        INNER JOIN dbo.Proposals p
            ON pa.ProposalID = p.ProposalID
        INNER JOIN dbo.FreelancerProfiles fp
            ON p.FreelancerProfileID = fp.FreelancerProfileID
        INNER JOIN dbo.Users freelancerUser
            ON fp.UserID = freelancerUser.UserID
        ORDER BY c.ConversationID
    ";

    $conversationStmt = $pdo->query($conversationSql);
    $conversationRows = $conversationStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($conversationRows as $row) {

        $firstName = $row['FreelancerFirstName'] ?? '';
        $lastName = $row['FreelancerLastName'] ?? '';

        $conversationMap[(int)$row['ConversationID']] = [
            'id' => (int)$row['ConversationID'],
            'name' => trim($firstName . ' ' . $lastName),
            'initials' => strtoupper(
                substr($firstName, 0, 1) . substr($lastName, 0, 1)
            ),
            'project' => 'Project #' . $row['ProjectID'] . ' · ' . $row['ProjectName'],
            'client' => trim(
                ($row['ClientFirstName'] ?? '') . ' ' .
                ($row['ClientLastName'] ?? '')
            ),
            'preview' => 'No messages yet',
            'time' => '',
            'date' => '',
            'messages' => []
        ];
    }

    // Send message
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $conversationId = (int)($_POST['conversation_id'] ?? 0);
        $messageText = trim($_POST['message'] ?? '');

        if (
            $conversationId > 0 &&
            $messageText !== '' &&
            isset($conversationMap[$conversationId])
        ) {

            $messageLength = preg_match_all('/./us', $messageText, $matches);

if ($messageLength > 1000) {
                $errorMessage = 'Message cannot exceed 1000 characters.';
            } else {

                $insert = $pdo->prepare("
                    INSERT INTO dbo.Messages
                        (ConversationID, SenderID, MessageText, SentAt)
                    VALUES
                        (?, 10, ?, SYSDATETIME())
                ");

                $insert->execute([
                    $conversationId,
                    $messageText
                ]);

                header(
                    'Location: messages.php?conversation=' . $conversationId . '&sent=1'
                );
                exit;
            }

        } else {
            $errorMessage = 'Please select a conversation and enter a message.';
        }
    }

    // Load messages
    $messageSql = "
        SELECT
            m.MessageID,
            m.ConversationID,
            m.SenderID,
            u.FirstName,
            u.LastName,
            m.MessageText,
            m.SentAt
        FROM dbo.Messages m
        INNER JOIN dbo.Users u
            ON m.SenderID = u.UserID
        ORDER BY m.ConversationID, m.SentAt, m.MessageID
    ";

    $messageStmt = $pdo->query($messageSql);
    $messageRows = $messageStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($messageRows as $row) {

        $conversationId = (int)$row['ConversationID'];

        if (!isset($conversationMap[$conversationId])) {
            continue;
        }

        // Safely handle SQL Server datetime2 values.
        $sentAtValue = $row['SentAt'] ?? null;

        if ($sentAtValue instanceof DateTimeInterface) {
            $timestamp = $sentAtValue->getTimestamp();
        } elseif ($sentAtValue !== null && $sentAtValue !== '') {
            $timestamp = strtotime((string)$sentAtValue);
        } else {
            $timestamp = false;
        }

        $messageTime = ($timestamp !== false)
            ? date('h:i A', $timestamp)
            : '';

        $messageDate = ($timestamp !== false)
            ? date('d M Y', $timestamp)
            : '';

        $conversationMap[$conversationId]['messages'][] = [
            'type' => ((int)$row['SenderID'] === 10) ? 'sent' : 'received',
            'text' => $row['MessageText'],
            'time' => $messageTime,
            'date' => $messageDate
        ];

        $conversationMap[$conversationId]['preview'] = $row['MessageText'];
        $conversationMap[$conversationId]['time'] = $messageTime;
        $conversationMap[$conversationId]['date'] = $messageDate;
    }

    $conversations = array_values($conversationMap);

    // Select conversation from URL
    $requestedId = (int)($_GET['conversation'] ?? 0);

    if ($requestedId > 0 && isset($conversationMap[$requestedId])) {
        $selectedConversationId = $requestedId;
    } elseif (!empty($conversations)) {
        $selectedConversationId = $conversations[0]['id'];
    }

} catch (Throwable $e) {

    // Keep the actual error in the PHP error log for debugging.
    error_log('Messages page error: ' . $e->getMessage());
$errorMessage = 'Database Error: ' . $e->getMessage();
    
}

require_once __DIR__ . '/../includes/header.php';
?>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #F4F6FA;
    font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
    color: #1F2937;
}

/* TOP BAR */
.trivex-topbar {
    height: 76px;
    width: 100%;
    background: #0B1F3B;
    display: flex;
    align-items: center;
    padding: 0 28px;
    gap: 35px;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 100;
}

.topbar-logo {
    width: 155px;
    min-width: 155px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #fff;
    font-size: 27px;
    font-weight: 750;
}

.topbar-logo img {
    width: 38px;
    height: 38px;
    object-fit: contain;
}

.topbar-search {
    width: min(430px, 42vw);
    height: 42px;
    border: none;
    outline: none;
    border-radius: 30px;
    padding: 0 20px;
    background: #fff;
    font-size: 13px;
}

.topbar-right {
    margin-left: auto;
    display: flex;
    align-items: center;
    color: #fff;
}

.topbar-user {
    display: flex;
    align-items: center;
    gap: 11px;
}

.user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #fff;
    color: #0B1F3B;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
}

.topbar-user strong {
    display: block;
    font-size: 12px;
}

.topbar-user small {
    display: block;
    margin-top: 3px;
    font-size: 10px;
    color: #C5D0DF;
}

/* SIDEBAR */
.dashboard-sidebar {
    position: fixed;
    top: 76px;
    bottom: 0;
    left: 0;
    width: 220px;
    background: #0B1F3B;
    padding: 22px 13px;
    overflow-y: auto;
    z-index: 4;
}

.dashboard-sidebar nav {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.dashboard-sidebar nav a {
    height: 43px;
    padding: 0 14px;
    display: flex;
    align-items: center;
    gap: 13px;
    border-radius: 8px;
    text-decoration: none;
    color: #E3EAF3;
    font-size: 13px;
    font-weight: 600;
}

.dashboard-sidebar nav a:hover {
    background: rgba(255,255,255,.09);
}

.dashboard-sidebar nav a.active {
    background: #FF7A00;
    color: #fff;
}

.menu-icon {
    width: 18px;
    text-align: center;
    font-size: 16px;
}

/* MAIN CONTENT */
.dashboard-main {
    margin-left: 220px;
    min-height: calc(100vh - 76px);
    padding: 105px 30px 29px;
}

.page-heading {
    margin-bottom: 22px;
}

.page-heading h1 {
    margin: 0;
    color: #0B1F3B;
    font-size: 27px;
    font-weight: 750;
}

.page-heading p {
    margin: 7px 0 0;
    color: #8490A0;
    font-size: 13px;
}

.message-notice {
    padding: 12px 15px;
    margin-bottom: 15px;
    border-radius: 8px;
    font-size: 12px;
}

.message-notice.success {
    background: #E9F8EF;
    color: #258052;
}

.message-notice.error {
    background: #FDEBEC;
    color: #B42318;
}

/* CHAT CONTAINER */
.chat-container {
    height: calc(100vh - 190px);
    min-height: 520px;
    max-height: 760px;
    display: grid;
    grid-template-columns: 310px minmax(0, 1fr);
    background: #fff;
    border: 1px solid #E3E8EF;
    border-radius: 13px;
    overflow: hidden;
}

/* CONVERSATION LIST */
.conversation-panel {
    border-right: 1px solid #E7EBF0;
    display: flex;
    flex-direction: column;
    min-width: 0;
    background: #fff;
    min-height: 0;
}

.conversation-heading {
    padding: 20px 18px 15px;
    border-bottom: 1px solid #EDF0F4;
}

.conversation-heading h2 {
    margin: 0 0 16px;
    color: #0B1F3B;
    font-size: 17px;
}

.conversation-search {
    width: 100%;
    height: 40px;
    border: 1px solid #E2E7ED;
    border-radius: 8px;
    padding: 0 12px;
    outline: none;
    font-size: 12px;
}

.conversation-search:focus {
    border-color: #00B8FF;
}

.conversation-list {
    overflow-y: auto;
    flex: 1;
    min-height: 0;
}

.conversation-item {
    width: 100%;
    padding: 16px;
    border: none;
    border-bottom: 1px solid #F0F2F5;
    background: #fff;
    display: flex;
    gap: 12px;
    align-items: center;
    text-align: left;
    cursor: pointer;
}

.conversation-item:hover {
    background: #F8FAFD;
}

.conversation-item.active {
    background: #F0F4FC;
    border-left: 4px solid #FF7A00;
    padding-left: 12px;
}

.contact-avatar {
    width: 43px;
    height: 43px;
    min-width: 43px;
    border-radius: 50%;
    background: #6D9998;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 750;
    font-size: 13px;
}

.conversation-info {
    flex: 1;
    min-width: 0;
}

.conversation-info-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 6px;
}

.conversation-info strong {
    font-size: 12px;
    color: #172B45;
}

.conversation-info time {
    font-size: 10px;
    color: #929BA8;
    white-space: nowrap;
}

.conversation-preview {
    display: block;
    margin-top: 5px;
    color: #687586;
    font-size: 11px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.conversation-project {
    display: block;
    margin-top: 6px;
    color: #99A2AE;
    font-size: 10px;
    line-height: 1.4;
}

/* CHAT PANEL */
.chat-panel {
    min-width: 0;
    min-height: 0;
    height: 100%;
    display: flex !important;
    flex-direction: column !important;
    background: #FCFDFE;
    overflow: hidden;
}

.chat-header {
    flex: 0 0 76px;
    min-height: 76px;
    padding: 14px 20px;
    display: flex;
    align-items: center;
    gap: 13px;
    background: #fff;
    border-bottom: 1px solid #E9EDF2;
}

.chat-header .contact-avatar {
    width: 44px;
    height: 44px;
    flex: 0 0 44px;
}

.chat-contact {
    flex: 1;
    min-width: 0;
}

.chat-contact strong {
    display: block;
    color: #172B45;
    font-size: 13px;
}

.chat-contact small {
    display: block;
    margin-top: 4px;
    color: #8A95A3;
    font-size: 10px;
}

.chat-info-button {
    width: 34px;
    height: 34px;
    border: 1px solid #E7EBF0;
    border-radius: 50%;
    background: #fff;
    color: #64748B;
    font-size: 16px;
}

/* MESSAGE DISPLAY AREA */
.message-area {
    flex: 1 1 auto !important;
    min-height: 0 !important;
    overflow-y: auto;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.date-divider {
    align-self: center;
    padding: 6px 14px;
    border-radius: 20px;
    background: #F0F3F7;
    color: #8994A2;
    font-size: 10px;
    margin: 5px 0;
}

.message-row {
    display: flex;
    flex-direction: column;
    max-width: 78%;
    width: fit-content;
    gap: 5px;
}

.message-row.received {
    align-self: flex-start;
}

.message-row.sent {
    align-self: flex-end;
    align-items: flex-end;
}

.message-bubble {
    padding: 13px 16px;
    border-radius: 12px;
    font-size: 12px;
    line-height: 1.65;
    overflow-wrap: anywhere;
}

.received .message-bubble {
    background: #fff;
    color: #344256;
    border: 1px solid #E7EBF0;
    border-top-left-radius: 4px;
}

.sent .message-bubble {
    background: #0B1F3B;
    color: #fff;
    border-top-right-radius: 4px;
}

.message-time {
    font-size: 9px;
    color: #9AA3AF;
    padding: 0 3px;
}

/* MESSAGE INPUT */
#messageForm.message-composer {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 12px !important;
    flex: 0 0 72px !important;
    width: 100% !important;
    height: 72px !important;
    min-height: 72px !important;
    margin: 0 !important;
    padding: 13px 17px !important;
    background: #FFFFFF !important;
    border-top: 1px solid #E9EDF2 !important;
    position: relative !important;
    visibility: visible !important;
    opacity: 1 !important;
    z-index: 20 !important;
}

#messageForm .message-input {
    display: block !important;
    flex: 1 1 auto !important;
    width: auto !important;
    min-width: 0 !important;
    height: 43px !important;
    border: 1px solid #E1E6ED !important;
    border-radius: 9px !important;
    padding: 0 14px !important;
    background: #FFFFFF !important;
    color: #1F2937 !important;
    outline: none !important;
    font-size: 12px !important;
}

#messageForm .message-input:focus {
    border-color: #00B8FF !important;
}

#messageForm .message-input::placeholder {
    color: #9AA3AF;
}

#messageForm .attach-button {
    display: flex !important;
    flex: 0 0 34px !important;
    width: 34px !important;
    height: 38px !important;
    align-items: center;
    justify-content: center;
    border: none !important;
    background: transparent !important;
    color: #718096 !important;
    font-size: 19px !important;
    cursor: pointer;
}

#messageForm .send-button {
    display: flex !important;
    flex: 0 0 42px !important;
    width: 42px !important;
    height: 42px !important;
    align-items: center;
    justify-content: center;
    border: none !important;
    border-radius: 9px !important;
    background: #FF7A00 !important;
    color: #FFFFFF !important;
    font-size: 17px !important;
    cursor: pointer;
}

#messageForm .send-button:hover {
    background: #E96E00 !important;
}

.empty-search {
    padding: 25px 12px;
    text-align: center;
    color: #8994A2;
    font-size: 12px;
}

.no-conversation {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #8994A2;
    font-size: 13px;
    padding: 30px;
}

/* RESPONSIVE */
@media(max-width: 900px) {
    .dashboard-sidebar {
        width: 190px;
    }

    .dashboard-main {
        margin-left: 190px;
        padding: 105px 18px 25px;
    }

    .chat-container {
        grid-template-columns: 260px minmax(0, 1fr);
    }

    .topbar-logo {
        width: 130px;
        min-width: 130px;
    }
}

@media(max-width: 650px) {
    .trivex-topbar {
        padding: 0 14px;
        gap: 10px;
    }

    .topbar-logo {
        width: auto;
        min-width: auto;
        font-size: 20px;
    }

    .topbar-search {
        display: none;
    }

    .topbar-user small {
        display: none;
    }

    .dashboard-sidebar {
        width: 68px;
        padding: 15px 8px;
    }

    .dashboard-sidebar nav a {
        justify-content: center;
        padding: 0;
        font-size: 0;
    }

    .menu-icon {
        font-size: 17px;
    }

    .dashboard-main {
        margin-left: 68px;
        padding: 100px 12px 20px;
    }

    .chat-container {
        height: 700px;
        min-height: 650px;
        grid-template-columns: 1fr;
    }

    .conversation-panel {
        height: 240px;
        border-right: 0;
        border-bottom: 1px solid #E7EBF0;
    }

    .chat-panel {
        min-height: 410px;
    }

    .message-area {
        padding: 15px;
    }

    .message-row {
        max-width: 90%;
    }
}
</style>


<!-- TOP BAR -->
<header class="trivex-topbar">

    <div class="topbar-logo">
        <img src="../assets/images/logo/trivex-logo-full.png" alt="TRIVEX Logo">
        <span>TRIVEX</span>
    </div>

    <input
        class="topbar-search"
        type="search"
        placeholder="Search projects, proposals..."
    >

    <div class="topbar-right">
        <div class="topbar-user">
            <span class="user-avatar">M</span>
            <div>
                <strong>Member 02</strong>
                <small>Core Workflow</small>
            </div>
        </div>
    </div>

</header>


<!-- SIDEBAR -->
<aside class="dashboard-sidebar">

    <nav aria-label="Dashboard navigation">

        <?php foreach ($dashboardLinks as $link): ?>

            <a
                href="<?= e($link['url']) ?>"
                class="<?= $activePage === $link['key'] ? 'active' : '' ?>"
            >
                <span class="menu-icon"><?= e($link['icon']) ?></span>
                <span><?= e($link['label']) ?></span>
            </a>

        <?php endforeach; ?>

    </nav>

</aside>


<!-- MAIN CONTENT -->
<main class="dashboard-main">

    <div class="page-heading">
        <h1>Messages</h1>
        <p>Communicate with clients and freelancers about your projects.</p>
    </div>

    <?php if (isset($_GET['sent'])): ?>
        <div class="message-notice success">
            Message sent successfully.
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="message-notice error">
            <?= e($errorMessage) ?>
        </div>
    <?php endif; ?>


    <section class="chat-container">

        <!-- LEFT: CONVERSATION LIST -->
        <div class="conversation-panel">

            <div class="conversation-heading">
                <h2>Conversations</h2>

                <input
                    type="search"
                    id="conversationSearch"
                    class="conversation-search"
                    placeholder="⌕ Search conversations..."
                >
            </div>

            <div class="conversation-list" id="conversationList">

                <?php foreach ($conversations as $conversation): ?>

                    <button
                        type="button"
                        class="conversation-item <?= $conversation['id'] === $selectedConversationId ? 'active' : '' ?>"
                        data-id="<?= (int)$conversation['id'] ?>"
                        data-name="<?= e(strtolower($conversation['name'])) ?>"
                        data-project="<?= e(strtolower($conversation['project'])) ?>"
                    >

                        <span class="contact-avatar">
                            <?= e($conversation['initials']) ?>
                        </span>

                        <span class="conversation-info">

                            <span class="conversation-info-top">
                                <strong><?= e($conversation['name']) ?></strong>
                                <time><?= e($conversation['time']) ?></time>
                            </span>

                            <span class="conversation-preview">
                                <?= e($conversation['preview']) ?>
                            </span>

                            <span class="conversation-project">
                                <?= e($conversation['project']) ?>
                            </span>

                        </span>

                    </button>

                <?php endforeach; ?>

                <div id="emptySearch" class="empty-search" hidden>
                    No conversations found.
                </div>

                <?php if (empty($conversations)): ?>
                    <div class="empty-search">
                        No conversations available.
                    </div>
                <?php endif; ?>

            </div>

        </div>


        <!-- RIGHT: CHAT PANEL -->
        <div class="chat-panel">

            <?php if (!empty($conversations)): ?>

                <div class="chat-header">

                    <span class="contact-avatar" id="chatAvatar"></span>

                    <div class="chat-contact">
                        <strong id="chatName"></strong>
                        <small id="chatProject"></small>
                    </div>

                    <button
                        type="button"
                        class="chat-info-button"
                        title="Conversation information"
                    >
                        ⓘ
                    </button>

                </div>

                <!-- MESSAGES DISPLAY -->
                <div class="message-area" id="messageArea"></div>

                <!-- MESSAGE INPUT FORM -->
                <form
                    id="messageForm"
                    class="message-composer"
                    method="POST"
                    action="messages.php"
                >

                    <input
                        type="hidden"
                        name="conversation_id"
                        id="conversationIdInput"
                        value="<?= (int)$selectedConversationId ?>"
                    >

                    <input
                        type="text"
                        name="message"
                        id="messageInput"
                        class="message-input"
                        placeholder="Type a message..."
                        autocomplete="off"
                        maxlength="1000"
                        required
                    >

                    <button
                        type="button"
                        class="attach-button"
                        title="Attachment"
                        disabled
                    >
                        ♧
                    </button>

                    <button
                        type="submit"
                        class="send-button"
                        title="Send message"
                    >
                        ➤
                    </button>

                </form>

            <?php else: ?>

                <div class="no-conversation">
                    No conversations available yet.
                </div>

            <?php endif; ?>

        </div>

    </section>

</main>


<script>
const conversations = <?= json_encode(
    $conversations,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const selectedConversationId = <?= (int)$selectedConversationId ?>;

const messageArea = document.getElementById('messageArea');
const chatName = document.getElementById('chatName');
const chatProject = document.getElementById('chatProject');
const chatAvatar = document.getElementById('chatAvatar');
const conversationIdInput = document.getElementById('conversationIdInput');


function renderMessages(conversation) {

    if (!messageArea) return;

    messageArea.innerHTML = '';

    if (!conversation.messages || conversation.messages.length === 0) {

        const empty = document.createElement('div');
        empty.className = 'no-conversation';
        empty.textContent = 'No messages in this conversation yet.';

        messageArea.appendChild(empty);
        return;
    }

    let previousDate = '';

    conversation.messages.forEach(message => {

        if (message.date && message.date !== previousDate) {

            const divider = document.createElement('div');
            divider.className = 'date-divider';
            divider.textContent = message.date;

            messageArea.appendChild(divider);

            previousDate = message.date;
        }

        const row = document.createElement('div');
        row.className = 'message-row ' + message.type;

        const bubble = document.createElement('div');
        bubble.className = 'message-bubble';
        bubble.textContent = message.text;

        const time = document.createElement('span');
        time.className = 'message-time';
        time.textContent = message.time;

        row.appendChild(bubble);
        row.appendChild(time);

        messageArea.appendChild(row);

    });

    messageArea.scrollTop = messageArea.scrollHeight;
}


function selectConversation(id) {

    const conversation = conversations.find(
        item => Number(item.id) === Number(id)
    );

    if (!conversation) return;

    if (conversationIdInput) {
        conversationIdInput.value = id;
    }

    if (chatName) chatName.textContent = conversation.name;
    if (chatProject) chatProject.textContent = conversation.project;
    if (chatAvatar) chatAvatar.textContent = conversation.initials;

    document.querySelectorAll('.conversation-item').forEach(item => {

        item.classList.toggle(
            'active',
            Number(item.dataset.id) === Number(id)
        );

    });

    renderMessages(conversation);

    // Update URL without reloading the page.
    const newUrl = new URL(window.location.href);
    newUrl.searchParams.set('conversation', id);
    window.history.replaceState({}, '', newUrl);
}


// Conversation click events
document.querySelectorAll('.conversation-item').forEach(item => {

    item.addEventListener('click', function() {
        selectConversation(Number(this.dataset.id));
    });

});


// Conversation search
const searchInput = document.getElementById('conversationSearch');

if (searchInput) {

    searchInput.addEventListener('input', function() {

        const searchValue = this.value.toLowerCase().trim();

        let visibleCount = 0;

        document.querySelectorAll('.conversation-item').forEach(item => {

            const name = item.dataset.name || '';
            const project = item.dataset.project || '';

            const matches =
                name.includes(searchValue) ||
                project.includes(searchValue);

            item.style.display = matches ? 'flex' : 'none';

            if (matches) visibleCount++;

        });

        const emptySearch = document.getElementById('emptySearch');

        if (emptySearch) {
            emptySearch.hidden = visibleCount !== 0;
        }

    });

}


// Initial conversation
if (selectedConversationId > 0) {
    selectConversation(selectedConversationId);
}


// Ensure composer remains visible after page initialization.
const composer = document.getElementById('messageForm');

if (composer) {
    composer.style.setProperty('display', 'flex', 'important');
    composer.style.setProperty('visibility', 'visible', 'important');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>