<?php
$market = $_GET['market'] ?? 'trendyol';
$page   = $_GET['page'] ?? 'settings';

include "includes/header.php";
include "includes/sidebar.php";
?>

<div class="main">
    <?php include "includes/topbar.php"; ?>

    <?php
    if ($page === 'settings') {
        include "pages/settings_router.php";
    } 

    elseif ($page === 'log') {
    include 'pages/log.php';
}

    else {
        $file = "pages/$page.php";
        if (file_exists($file)) {
            include $file;
        } else {
            echo "Sayfa bulunamadı.";
        }
    }
    ?>
</div>

<?php include "includes/footer.php"; ?>