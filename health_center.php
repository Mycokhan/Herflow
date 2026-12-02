<?php

require_once "config.php";
require_once "functions.php";

requireLogin();

$user_id = $_SESSION['user_id'];

$error = "";
$article = null;

/* =====================================
   1. GET SELECTED ARTICLE
===================================== */

$article_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($article_id) {

    $stmt = $conn->prepare(
        "SELECT id, title, content, category, created_at
         FROM health_articles
         WHERE id = ? AND status = 'published'
         LIMIT 1"
    );

    $stmt->execute([$article_id]);

    $article = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$article) {
        $error = "Makala uliyochagua haijapatikana.";
    }
}


/* =====================================
   2. GET AVAILABLE CATEGORIES
===================================== */

$stmt = $conn->query(
    "SELECT DISTINCT category
     FROM health_articles
     WHERE status = 'published'
     AND category IS NOT NULL
     AND category != ''
     ORDER BY category ASC"
);

$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);


/* =====================================
   3. GET PUBLISHED ARTICLES
===================================== */

$selected_category = trim(requestString($_GET, 'category'));

if ($selected_category !== '' && !$article) {

    $stmt = $conn->prepare(
        "SELECT id, title, content, category, created_at
         FROM health_articles
         WHERE status = 'published'
         AND category = ?
         ORDER BY created_at DESC"
    );

    $stmt->execute([$selected_category]);

} elseif (!$article) {

    $stmt = $conn->query(
        "SELECT id, title, content, category, created_at
         FROM health_articles
         WHERE status = 'published'
         ORDER BY created_at DESC"
    );

}

$articles = (!$article)
    ? $stmt->fetchAll(PDO::FETCH_ASSOC)
    : [];


/* =====================================
   4. ARTICLE SUMMARY
===================================== */

function articleSummary($content, $limit = 180) {

    $content = trim(strip_tags($content));

    if (strlen($content) > $limit) {
        return substr($content, 0, $limit) . "...";
    }

    return $content;
}

?>

<!DOCTYPE html>
<html lang="sw">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kituo cha Elimu ya Afya - HERFLOW</title>

    <link rel="stylesheet" href="style.css">

    <style>

        .health-header {
            text-align: center;
            padding: 45px 20px;
        }

        .health-header h1 {
            color: var(--primary);
            font-size: 36px;
            margin-bottom: 12px;
        }

        .health-header p {
            color: var(--text-light);
            max-width: 650px;
            margin: auto;
        }

        .category-filter {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin: 25px 0 35px;
        }

        .category-filter a {
            padding: 9px 18px;
            border: 1px solid var(--border);
            border-radius: 25px;
            background: var(--white);
            color: var(--primary);
            font-size: 14px;
            font-weight: bold;
            transition: 0.3s;
        }

        .category-filter a:hover,
        .category-filter a.active {
            background: var(--primary);
            color: var(--white);
            border-color: var(--primary);
        }

        .articles-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .article-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 13px;
            padding: 24px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
        }

        .article-category {
            display: inline-block;
            width: fit-content;
            padding: 5px 12px;
            background: #FCEAF2;
            color: var(--primary);
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .article-card h3 {
            color: var(--primary);
            margin-bottom: 12px;
            font-size: 19px;
        }

        .article-card p {
            color: var(--text-light);
            font-size: 14px;
            margin-bottom: 20px;
            flex-grow: 1;
        }

        .article-date {
            font-size: 12px;
            color: var(--text-light);
            margin-bottom: 15px;
        }

        .article-content {
            background: var(--white);
            padding: 30px;
            border: 1px solid var(--border);
            border-radius: 13px;
            box-shadow: var(--shadow);
            margin-bottom: 25px;
        }

        .article-content h2 {
            color: var(--primary);
            margin: 15px 0;
        }

        .article-body {
            line-height: 1.9;
            color: var(--text);
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .empty-state {
            background: var(--white);
            padding: 40px 20px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid var(--border);
        }

        .empty-state h3 {
            color: var(--primary);
            margin-bottom: 10px;
        }

        .health-disclaimer {
            margin-top: 35px;
            line-height: 1.8;
        }

        @media(max-width: 900px) {
            .articles-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 600px) {
            .articles-grid {
                grid-template-columns: 1fr;
            }

            .health-header h1 {
                font-size: 28px;
            }

            .article-content {
                padding: 20px;
            }
        }

    </style>

</head>

<body>

<header class="header">

    <div class="container">

        <a href="dashboard.php" class="logo">HERFLOW</a>

        <nav class="navbar">

            <a href="dashboard.php">Dashboard</a>

            <a href="log_period.php">Rekodi Hedhi</a>

            <a href="calendar.php">Kalenda</a>

            <a href="health_center.php">Elimu ya Afya</a>

            <a href="herflow_ai.php" class="nav-ai-link">HERFLOW AI</a>

            <?= logoutForm('logout.php'); ?>

        </nav>

    </div>

</header>


<main class="container">

    <section class="health-header">

        <h1>Kituo cha Elimu ya Afya</h1>

        <p>
            Jifunze zaidi kuhusu mzunguko wa hedhi,
            mabadiliko ya mwili na namna ya kujitunza.
        </p>

    </section>


    <?php if ($article): ?>

        <!-- SINGLE ARTICLE -->

        <div class="article-content">

            <a href="health_center.php" class="btn btn-outline">
                &larr; Rudi kwenye Makala
            </a>

            <br><br>

            <span class="article-category">
                <?= clean($article['category']); ?>
            </span>

            <h2>
                <?= clean($article['title']); ?>
            </h2>

            <p class="article-date">
                Imechapishwa:
                <?= clean(date('d/m/Y', strtotime($article['created_at']))); ?>
            </p>

            <div class="article-body">
                <?= clean($article['content']); ?>
            </div>

        </div>

    <?php else: ?>


        <?php if (!empty($error)): ?>

            <div class="alert alert-error">
                <?= clean($error); ?>
            </div>

        <?php endif; ?>


        <!-- CATEGORY FILTER -->

        <div class="category-filter">

            <a
                href="health_center.php"
                class="<?= $selected_category === '' ? 'active' : ''; ?>"
            >
                Makala Zote
            </a>

            <?php foreach ($categories as $category): ?>

                <a
                    href="health_center.php?category=<?= urlencode($category); ?>"
                    class="<?= $selected_category === $category ? 'active' : ''; ?>"
                >
                    <?= clean($category); ?>
                </a>

            <?php endforeach; ?>

        </div>


        <!-- ARTICLES -->

        <?php if (count($articles) > 0): ?>

            <div class="articles-grid">

                <?php foreach ($articles as $item): ?>

                    <article class="article-card">

                        <span class="article-category">
                            <?= clean($item['category']); ?>
                        </span>

                        <h3>
                            <?= clean($item['title']); ?>
                        </h3>

                        <p>
                            <?= clean(articleSummary($item['content'])); ?>
                        </p>

                        <div class="article-date">

                            <?= clean(date(
                                'd/m/Y',
                                strtotime($item['created_at'])
                            )); ?>

                        </div>

                        <a
                            href="health_center.php?id=<?= (int)$item['id']; ?>"
                            class="btn"
                        >
                            Soma Zaidi
                        </a>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-state">

                <h3>Hakuna Makala Kwa Sasa</h3>

                <p>
                    Bado hakuna makala zilizochapishwa katika kundi hili.
                    Tafadhali rudi tena baadaye.
                </p>

            </div>

        <?php endif; ?>

    <?php endif; ?>


    <!-- HEALTH DISCLAIMER -->

    <section class="card health-disclaimer">

        <h3>Angalizo Muhimu</h3>

        <p>
            Elimu inayopatikana HERFLOW inalenga kuongeza uelewa
            kuhusu afya ya mwili na mzunguko wa hedhi.
        </p>

        <p>
            Makala hizi hazichukui nafasi ya uchunguzi,
            ushauri au matibabu kutoka kwa mtaalamu wa afya.
        </p>

    </section>

</main>


<footer class="footer">

    <p>&copy; HERFLOW 2026. Haki zote zimehifadhiwa.</p>

</footer>

</body>

</html>