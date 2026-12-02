<?php
require_once 'functions.php';
requireLogin();

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer', true);

$aiBaseUrl = rtrim((string) (getenv('HERFLOW_AI_URL') ?: 'http://127.0.0.1:5000'), '/');
$aiUrlParts = parse_url($aiBaseUrl);
$aiOrigin = '';
$aiUrlValid = herflowAiUrlIsAllowed($aiBaseUrl);

if ($aiUrlValid) {
    $scheme = strtolower($aiUrlParts['scheme']);
    $aiOrigin = strtolower($scheme . '://' . $aiUrlParts['host']);
    $port = $aiUrlParts['port'] ?? null;
    if ($port !== null && !(($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443))) {
        $aiOrigin .= ':' . $aiUrlParts['port'];
    }

    header("Content-Security-Policy: frame-src " . $aiOrigin . "; form-action 'self' " . $aiOrigin);
}

$bridgeSecret = getenv('HERFLOW_AI_BRIDGE_SECRET');
$bridgeConfigured = is_string($bridgeSecret) && strlen($bridgeSecret) >= 32;
$aiAvailable = $aiUrlValid && herflowAiIsAvailable($aiBaseUrl);
$embedToken = null;
$csrfToken = generateCSRFToken();
$suggestedQuestion = requestString($_GET, 'question');
if (!in_array($suggestedQuestion, herflowAiSuggestedQuestions(), true)) {
    $suggestedQuestion = null;
}
$availabilityMessage = 'HERFLOW AI haipatikani kwa sasa. Hakikisha huduma ya Python imewashwa, kisha ujaribu tena.';

if (!$aiUrlValid) {
    error_log('HERFLOW AI integration URL is invalid.');
    $availabilityMessage = 'Mipangilio ya HERFLOW AI si sahihi. Tafadhali wasiliana na msimamizi wa mfumo.';
} elseif (!$aiAvailable) {
    error_log('HERFLOW AI health check failed.');
}

if (!$bridgeConfigured) {
    error_log('HERFLOW AI bridge secret is missing or too short.');
    $aiAvailable = false;
    $availabilityMessage = 'Huduma ya HERFLOW AI haijasanidiwa. Tafadhali wasiliana na msimamizi wa mfumo.';
} elseif ($aiAvailable) {
    $embedToken = createHerflowAiToken();
    if (!is_string($embedToken)) {
        $aiAvailable = false;
        error_log('HERFLOW AI bridge token could not be created.');
        $availabilityMessage = 'HERFLOW AI haipatikani kwa sasa. Tafadhali jaribu tena baadaye.';
    }
}
?>
<!DOCTYPE html>
<html lang="sw">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HERFLOW AI - HERFLOW</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="header">
    <div class="container">
        <a href="dashboard.php" class="logo">HERFLOW</a>
        <nav class="navbar" aria-label="Urambazaji mkuu">
            <a href="dashboard.php">Dashibodi</a>
            <a href="herflow_ai.php" class="nav-ai-link" aria-current="page">HERFLOW AI</a>
            <?= logoutForm('logout.php'); ?>
        </nav>
    </div>
</header>

<main class="container">
    <section class="hero">
        <h1>HERFLOW AI</h1>
        <p>Msaidizi wa elimu ya afya ya hedhi. Majibu yake si utambuzi wala ushauri wa kitabibu.</p>
        <p>Usiweke jina, namba ya simu, au taarifa nyingine zinazokutambulisha kwenye ujumbe.</p>
    </section>

    <?php if (!$aiAvailable): ?>
        <section class="alert alert-info" role="status"><?= clean($availabilityMessage); ?></section>
    <?php else: ?>
        <section class="card herflow-ai-card" aria-label="Msaidizi wa HERFLOW AI">
            <iframe
                id="herflow-ai-frame"
                name="herflow-ai-frame"
                class="herflow-ai-frame"
                title="Msaidizi wa afya HERFLOW AI"
                referrerpolicy="no-referrer"
            ></iframe>
            <form
                id="herflow-ai-launch"
                method="post"
                action="<?= clean($aiBaseUrl . '/embed'); ?>"
                target="herflow-ai-frame"
            >
                <input type="hidden" name="ticket" value="<?= clean($embedToken); ?>">
                <noscript><button class="btn" type="submit">Fungua HERFLOW AI</button></noscript>
            </form>
        </section>
        <script>
        (function () {
            const frame = document.getElementById('herflow-ai-frame');
            const aiOrigin = <?= json_encode($aiOrigin, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            const csrfToken = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
            const suggestedQuestion = <?= json_encode($suggestedQuestion, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

            window.addEventListener('message', async function (event) {
                const data = event.data;
                if (event.origin !== aiOrigin
                    || event.source !== frame.contentWindow
                    || !data) {
                    return;
                }

                if (data.type === 'HERFLOW_AI_EMBED_READY') {
                    if (suggestedQuestion !== null) {
                        frame.contentWindow.postMessage({
                            type: 'HERFLOW_AI_SUGGESTED_QUESTION',
                            question: suggestedQuestion
                        }, aiOrigin);
                    }
                    return;
                }

                if (data.type !== 'HERFLOW_AI_TOKEN_REQUEST'
                    || typeof data.requestId !== 'string') {
                    return;
                }

                try {
                    const response = await fetch('herflow_ai_token.php', {
                        method: 'POST',
                        credentials: 'same-origin',
                        cache: 'no-store',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams({ csrf_token: csrfToken })
                    });
                    const result = await response.json();
                    frame.contentWindow.postMessage({
                        type: 'HERFLOW_AI_TOKEN_RESPONSE',
                        requestId: data.requestId,
                        token: response.ok ? result.token : null,
                        error: response.ok ? null : (response.status === 401 ? 'auth' : 'unavailable')
                    }, aiOrigin);
                } catch (error) {
                    console.error('HERFLOW AI authorization bridge is unavailable.');
                    frame.contentWindow.postMessage({
                        type: 'HERFLOW_AI_TOKEN_RESPONSE',
                        requestId: data.requestId,
                        token: null,
                        error: 'unavailable'
                    }, aiOrigin);
                }
            });

            document.getElementById('herflow-ai-launch').submit();
        }());
        </script>
    <?php endif; ?>
</main>
</body>
</html>
