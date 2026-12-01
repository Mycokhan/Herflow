<?php

require_once "../config.php";
require_once "../functions.php";
require_once "navigation.php";

requireAdmin();

$message = "";
$messageType = "";

/* =========================
   HANDLE ARTICLE APPROVAL
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!verifyCSRFToken($token)) {
        http_response_code(403);
        exit("Ombi lako halijathibitishwa.");
    }

    $articleId = filter_var(requestString($_POST, 'article_id'), FILTER_VALIDATE_INT) ?: 0;
    $action = requestString($_POST, 'action');

    if ($action === 'save_article') {
        $title = trim(requestString($_POST, 'title'));
        $content = trim(requestString($_POST, 'content'));
        $category = trim(requestString($_POST, 'category'));
        $sourceName = trim(requestString($_POST, 'source_name'));
        $sourceUrlText = trim(requestString($_POST, 'source_url'));
        $sourceUrl = $sourceUrlText === '' ? null : safeSourceUrl($sourceUrlText);

        if (strlen($title) < 3 || strlen($title) > 200 || $content === ''
            || strlen($content) > 60000 || strlen($category) > 100
            || strlen($sourceName) > 150
            || ($sourceUrlText !== '' && $sourceUrl === null)
        ) {
            $message = 'Kagua kichwa, maudhui, kundi na kiungo cha chanzo.';
            $messageType = 'warning';
        } elseif ($articleId > 0) {
            $stmt = $conn->prepare(
                "UPDATE health_articles
                 SET title = ?, content = ?, category = ?, source_name = ?, source_url = ?,
                     review_status = 'pending', status = 'draft', published_at = NULL
                 WHERE id = ?"
            );
            $stmt->execute([$title, $content, $category ?: null, $sourceName ?: null, $sourceUrl, $articleId]);
            $message = 'Makala imesasishwa na inasubiri idhini upya.';
            $messageType = 'success';
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO health_articles
                 (title, content, category, source_name, source_url, source_type,
                  review_status, status, author_id)
                 VALUES (?, ?, ?, ?, ?, 'manual', 'pending', 'draft', ?)"
            );
            $stmt->execute([
                $title,
                $content,
                $category ?: null,
                $sourceName ?: null,
                $sourceUrl,
                (int) $_SESSION['user_id']
            ]);
            $message = 'Makala imehifadhiwa kama rasimu inayosubiri idhini.';
            $messageType = 'success';
        }

    } elseif ($articleId > 0 && $action === "approve") {

        $stmt = $conn->prepare("
            UPDATE health_articles
            SET review_status = 'approved',
                status = 'published',
                published_at = COALESCE(published_at, NOW())
            WHERE id = ?
        ");

        $stmt->execute([$articleId]);

        $log = $conn->prepare(
            "INSERT INTO system_logs (user_id, action, description)
             VALUES (?, 'article_approved', NULL)"
        );
        $log->execute([(int) $_SESSION['user_id']]);
        $message = "Makala imeidhinishwa kikamilifu.";
        $messageType = "success";

    } elseif ($articleId > 0 && $action === "reject") {

        $stmt = $conn->prepare("
            UPDATE health_articles
            SET review_status = 'rejected',
                status = 'draft',
                published_at = NULL
            WHERE id = ?
        ");

        $stmt->execute([$articleId]);

        $log = $conn->prepare(
            "INSERT INTO system_logs (user_id, action, description)
             VALUES (?, 'article_rejected', NULL)"
        );
        $log->execute([(int) $_SESSION['user_id']]);
        $message = "Makala imekataliwa.";
        $messageType = "warning";
    }

    if (!$message) {
        http_response_code(400);
        $message = "Ombi halijatambulika.";
        $messageType = "warning";
    }
}

/* =========================
   SELECT ARTICLES
========================= */

$filter = $_GET["filter"] ?? "pending";

$allowedFilters = ["pending", "approved", "rejected"];

if (!in_array($filter, $allowedFilters, true)) {
    $filter = "pending";
}

$stmt = $conn->prepare("
    SELECT *
    FROM health_articles
    WHERE review_status = ?
    ORDER BY created_at DESC
");

$stmt->execute([$filter]);

$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
$editArticle = ['id' => 0, 'title' => '', 'content' => '', 'category' => '', 'source_name' => '', 'source_url' => ''];
$editArticleId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editArticleId) {
    $editStmt = $conn->prepare(
        'SELECT id, title, content, category, source_name, source_url
         FROM health_articles WHERE id = ? LIMIT 1'
    );
    $editStmt->execute([$editArticleId]);
    $editArticle = $editStmt->fetch(PDO::FETCH_ASSOC) ?: $editArticle;
}

function safeSourceUrl($value)
{
    if (!is_string($value) || !filter_var($value, FILTER_VALIDATE_URL)) {
        return null;
    }
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    return in_array($scheme, ['http', 'https'], true) ? $value : null;
}

/* =========================
   HELPER
========================= */

function articleEscape($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="sw">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Usimamizi wa Makala | HERFLOW</title>

    <link rel="stylesheet" href="../style.css">

    <style>

        body {
            background: #FFF7FA;
        }

        .admin-articles {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .page-heading {
            margin-bottom: 25px;
        }

        .page-heading h1 {
            color: #8E3B68;
            margin-bottom: 8px;
        }

        .page-heading p {
            color: #806D7D;
        }

        .filter-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 25px;
        }

        .filter-tabs a {
            padding: 10px 18px;
            border: 1px solid #F0DCE6;
            border-radius: 8px;
            text-decoration: none;
            color: #702D52;
            background: white;
        }

        .filter-tabs a.active {
            background: #8E3B68;
            color: white;
            border-color: #8E3B68;
        }

        .article-card {
            background: white;
            padding: 24px;
            border: 1px solid #F0DCE6;
            border-radius: 14px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .article-card h2 {
            color: #332536;
            margin-bottom: 10px;
        }

        .article-meta {
            color: #806D7D;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .article-content {
            line-height: 1.7;
            color: #514451;
            margin-bottom: 20px;
            white-space: pre-wrap;
        }

        .source-link {
            display: inline-block;
            color: #8E3B68;
            margin-bottom: 18px;
            overflow-wrap: anywhere;
        }

        .article-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-button {
            padding: 10px 18px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        .approve-button {
            background: #27845B;
            color: white;
        }

        .reject-button {
            background: #C74757;
            color: white;
        }

        .alert-message {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #E5F6EC;
            color: #216A43;
        }

        .alert-warning {
            background: #FFF0DC;
            color: #885C19;
        }

        .empty-state {
            background: white;
            padding: 35px;
            text-align: center;
            border-radius: 12px;
            color: #806D7D;
            border: 1px solid #F0DCE6;
        }

        @media(max-width: 600px) {
            .admin-articles {
                padding: 12px;
            }

            .article-card {
                padding: 17px;
            }
        }

    </style>

</head>

<body>

<header class="header">
    <div class="container">
        <a class="logo" href="index.php">HERFLOW <span>Admin</span></a>
        <?php renderAdminNavigation('articles'); ?>
    </div>
</header>

<div class="admin-articles">

    <div class="page-heading">

        <h1>Usimamizi wa Makala</h1>

        <p>
            Kagua, idhinisha au kataa makala kabla hazijaonekana
            kwenye kituo cha elimu ya HERFLOW.
        </p>

    </div>

    <section class="article-card">
        <h2><?= $editArticle['id'] ? 'Hariri makala' : 'Ongeza makala ya elimu'; ?></h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= articleEscape(generateCSRFToken()) ?>">
            <input type="hidden" name="action" value="save_article">
            <input type="hidden" name="article_id" value="<?= (int) $editArticle['id'] ?>">
            <div class="form-group">
                <label for="title">Kichwa cha makala</label>
                <input id="title" name="title" maxlength="200" required value="<?= articleEscape($editArticle['title']) ?>">
            </div>
            <div class="form-group">
                <label for="category">Kundi (si lazima)</label>
                <input id="category" name="category" maxlength="100" value="<?= articleEscape($editArticle['category']) ?>">
            </div>
            <div class="form-group">
                <label for="content">Maudhui</label>
                <textarea id="content" name="content" maxlength="60000" required><?= articleEscape($editArticle['content']) ?></textarea>
            </div>
            <div class="form-group">
                <label for="source_name">Jina la chanzo (si lazima)</label>
                <input id="source_name" name="source_name" maxlength="150" value="<?= articleEscape($editArticle['source_name']) ?>">
            </div>
            <div class="form-group">
                <label for="source_url">Kiungo cha chanzo cha HTTP/HTTPS (si lazima)</label>
                <input id="source_url" name="source_url" type="url" maxlength="500" value="<?= articleEscape($editArticle['source_url']) ?>">
            </div>
            <button type="submit" class="btn">Hifadhi kama rasimu</button>
            <?php if ($editArticle['id']): ?><a href="articles.php" class="btn btn-outline">Acha kuhariri</a><?php endif; ?>
        </form>
    </section>


    <?php if ($message): ?>

        <div class="alert-message alert-<?= articleEscape($messageType) ?>">
            <?= articleEscape($message) ?>
        </div>

    <?php endif; ?>


    <div class="filter-tabs">

        <a href="?filter=pending"
           class="<?= $filter === 'pending' ? 'active' : '' ?>">
            Zinasubiri
        </a>

        <a href="?filter=approved"
           class="<?= $filter === 'approved' ? 'active' : '' ?>">
            Zilizoidhinishwa
        </a>

        <a href="?filter=rejected"
           class="<?= $filter === 'rejected' ? 'active' : '' ?>">
            Zilizokataliwa
        </a>

    </div>


    <?php if (count($articles) > 0): ?>

        <?php foreach ($articles as $article): ?>

            <div class="article-card">

                <h2>
                    <?= articleEscape($article["title"]) ?>
                </h2>

                <div class="article-meta">

                    Kundi:
                    <?= articleEscape($article["category"]) ?>

                    |

                    Chanzo:
                    <?= articleEscape($article["source_name"] ?: "HERFLOW") ?>

                    |

                    Aina:
                    <?= articleEscape($article["source_type"]) ?>

                    <br><br>

                    Tarehe ya kuingizwa:
                    <?= articleEscape($article["created_at"]) ?>

                </div>


                <div class="article-content">
                    <?= articleEscape($article["content"]) ?>
                </div>


                <?php $sourceUrl = safeSourceUrl($article["source_url"] ?? null); ?>
                <?php if ($sourceUrl): ?>

                    <a
                        class="source-link"
                        href="<?= articleEscape($sourceUrl) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        Fungua chanzo cha makala ↗
                    </a>

                <?php endif; ?>


                <?php if ($filter === "pending"): ?>

                    <div class="article-actions">
                        <a class="action-button" href="articles.php?filter=<?= urlencode($filter); ?>&edit=<?= (int) $article['id']; ?>">Hariri</a>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= articleEscape(generateCSRFToken()) ?>"
                            >

                            <input
                                type="hidden"
                                name="article_id"
                                value="<?= (int) $article["id"] ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="approve"
                            >

                            <button
                                type="submit"
                                class="action-button approve-button"
                            >
                                ✓ Idhinisha
                            </button>

                        </form>


                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= articleEscape(generateCSRFToken()) ?>"
                            >

                            <input
                                type="hidden"
                                name="article_id"
                                value="<?= (int) $article["id"] ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="reject"
                            >

                            <button
                                type="submit"
                                class="action-button reject-button"
                                onclick="return confirm('Una uhakika unataka kukataa makala hii?')"
                            >
                                ✕ Kataa
                            </button>

                        </form>

                    </div>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-state">

            <h3>Hakuna makala hapa kwa sasa.</h3>

            <p>
                Makala zitakapoingia kwenye kundi hili,
                zitaonekana hapa.
            </p>

        </div>

    <?php endif; ?>

</div>

</body>
</html>