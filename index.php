<?php

$page_title = "HERFLOW | Karibu";

?>

<!DOCTYPE html>
<html lang="sw">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo $page_title; ?></title>

    <link rel="stylesheet" href="style.css">

</head>

<body>

    <!-- HEADER -->
    <header class="header">

        <a href="index.php" class="logo">
            HER<span>FLOW</span>
        </a>

        <nav class="navbar">

            <a href="index.php">Nyumbani</a>

            <a href="#about">Kuhusu</a>

            <a href="#features">Huduma</a>

            <a href="login.php" class="btn btn-outline">Ingia</a>

            <a href="register.php" class="btn">Jisajili</a>

        </nav>

    </header>


    <!-- HERO SECTION -->
    <main>

        <section class="hero">

            <h1>Elewa Mzunguko Wako.<br>Jielewe Zaidi.</h1>

            <p>
                HERFLOW ni mfumo mahiri unaokusaidia kufuatilia
                mzunguko wako wa hedhi, kupata makadirio ya siku
                zijazo na kuelewa mabadiliko ya mwili wako.
            </p>

            <a href="register.php" class="btn">
                Anza Sasa
            </a>

            <a href="login.php" class="btn btn-outline">
                Ingia kwenye Akaunti
            </a>

        </section>


        <!-- ABOUT SECTION -->
        <section class="container" id="about">

            <div class="card">

                <h2>Kuhusu HERFLOW</h2>

                <p>
                    HERFLOW imeundwa kusaidia wanawake kufuatilia
                    taarifa za mzunguko wao wa hedhi kwa urahisi.
                    Mfumo hutumia taarifa zilizowekwa na mtumiaji
                    kuchambua historia ya mzunguko na kutoa makadirio
                    ya mizunguko ijayo.
                </p>

            </div>

        </section>


        <!-- FEATURES SECTION -->
        <section class="container" id="features">

            <h2 style="text-align:center; color:#8E3B68; margin-bottom:25px;">
                Huduma za HERFLOW
            </h2>

            <div class="dashboard-grid">

                <div class="card">

                    <h3>Ufuatiliaji wa Hedhi</h3>

                    <p>
                        Rekodi tarehe za kuanza na kumaliza hedhi
                        na hifadhi historia yako.
                    </p>

                </div>


                <div class="card">

                    <h3>Makadirio ya Mzunguko</h3>

                    <p>
                        Pata makadirio ya tarehe za hedhi zijazo
                        kwa kutumia historia ya mizunguko yako.
                    </p>

                </div>


                <div class="card">

                    <h3>Uchambuzi wa Dalili</h3>

                    <p>
                        Rekodi dalili na mabadiliko ya hisia
                        ili kuelewa mwenendo wa mwili wako.
                    </p>

                </div>

            </div>

        </section>


        <!-- DISCLAIMER -->
        <section class="container">

            <div class="card">

                <h3>Taarifa Muhimu</h3>

                <p>
                    Makadirio ya HERFLOW ni kwa ajili ya elimu
                    na ufuatiliaji wa afya. Si utambuzi wa kitabibu
                    wala njia ya kuzuia mimba. Siku zinazokadiriwa
                    kuwa na uwezekano mdogo wa kupata ujauzito
                    hazina uhakika wa kutokuwa na uwezekano huo.
                </p>

            </div>

        </section>

    </main>


    <!-- FOOTER -->
    <footer class="footer">

        <p>
            &copy; <?php echo date('Y'); ?> HERFLOW.
            Haki zote zimehifadhiwa.
        </p>

        <p>
            Fuatilia • Kadiria • Elewa • Jitunze
        </p>

    </footer>

</body>

</html>