<? if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
	die();
?>
<!DOCTYPE html>
<html lang="ru">

<head>
	<title><? $APPLICATION->ShowTitle(); ?></title>
	<?
	\Bitrix\Main\Page\Asset::getInstance()->addCss('/local/templates/.default/css/bootstrap.min.css');
	$APPLICATION->ShowHead();
	?>
</head>

<body>
	<div id="panel"><? $APPLICATION->ShowPanel(); ?></div>

	<div class="container">
		<?
		// Цирк костылей, каюсь
		global $OUTPUT;
		echo 'задача 1: ' . '<br>';
		p($OUTPUT);

		if ($_GET['run_auto_create_my_table'] == "Y") {
			global $INSERTED;
			echo 'задача 2: ' . '<br>';
			p($INSERTED);
		}
		?>
		<a href="/?run_auto_create_my_table=Y">Задача 2</a>
	</div>