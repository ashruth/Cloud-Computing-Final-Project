<?php
$pages = [
    'Q1' => 'mobile.php',
    'Q2' => 'population.php',
    'Q3' => 'lifeexpectancy.php',
    'Q4' => 'gdp.php',
    'Q5' => 'mortality.php',
];
$pick = $_POST['selection'] ?? '';
$file = sys_get_temp_dir() . '/query-' . $pick . '.html';
$ttl  = 300; // keep each result for 5 minutes

if (!isset($pages[$pick])) {
    $html = '<p>Please choose a query.</p>';
} elseif (is_file($file) && time() - filemtime($file) < $ttl) {
    header('X-Cache: HIT');
    $html = file_get_contents($file);
} else {
    header('X-Cache: MISS');
    ob_start();
    include 'get-parameters.php';
    include $pages[$pick];
    $html = ob_get_clean();
    // save only real results, never an error page
    if ($ep !== '' && substr_count(strtolower($html), '<td') > 10) {
        $tmp = tempnam(sys_get_temp_dir(), 'q');
        file_put_contents($tmp, $html);
        rename($tmp, $file);
    }
}
?>
<html>
     <body>
          <?php echo $html; ?>
          <div id="Copyright" class="center">
               <h5>&copy; 2020, Amazon Web Services, Inc. or its Affiliates. All rights reserved.</h5>
          </div>
     </body>
</html>
