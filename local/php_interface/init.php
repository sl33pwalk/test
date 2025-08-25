<?
global $USER, $APPLICATION, $OUTPUT;

$file = $_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/include/test.php';

if (file_exists($file) && !defined('MY_D7_SCRIPT_INCLUDED')) {
    define('MY_D7_SCRIPT_INCLUDED', true);
    require_once $file;
}

if (isset($_GET['run_auto_create_my_table']) && $_GET['run_auto_create_my_table'] === 'Y') {
    require_once $_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/include/create_and_fill_my_user_element_table_auto.php';
}


function p($p)
{
    echo "<pre class='bg-dark text-danger'>";
    print_r($p);
    echo "</pre>";
}
