<?php
function pocet_kol($pocet) {
	if ($pocet == 1) {
		return 'kolo';
	} else if ($pocet >= 2 && $pocet <= 4) {
		return 'kola';
	}
	return 'kol';
}


if (ja_ziju()) {
	if (libovolny_nepritel_zije() &&
		($_SESSION['kolo_konec'] == 0 ||
		 $_SESSION['kolo'] <= $_SESSION['kolo_konec'])) {
		
	} else {
		if ($_SESSION['kolo_konec'] != 0 &&
			$_SESSION['kolo'] > $_SESSION['kolo_konec'])
		{
			echo "<div class=\"text\">\n";
			echo 'Přežil jsi ' . $_SESSION['kolo_konec'] . ' ' . pocet_kol($_SESSION['kolo_konec']) . " souboje.\n";
			echo "</div>\n";
			
		} else if ($_SESSION['typ_souboje'] == Souboj::Tvari_v_tvar) {
			echo "<div class=\"text\">\n";
			echo "Porazil jsi všechny nepřátele.\n";
			echo "</div>\n";
			
		} else if ($_SESSION['typ_souboje'] == Souboj::Strelba) {
			echo "<div class=\"text\">\n";
			echo "Zabil jsi všechny nepřátele.\n";
			echo "</div>\n";
			
		} else {
			echo "<div class=\"text\">\n";
			echo "Zničil jsi všechna nepřátelská vozidla.\n";
			echo "</div>\n";
		}
		
		echo "<div class=\"link\">\n";
		echo "<a href=\"game.php?action=1\">Pokračovat</a>\n";
		echo "</div>\n";
	}
} else {
	if ($_SESSION['typ_souboje'] == Souboj::Tvari_v_tvar) {
		echo "<div class=\"text\">\n";
		echo "Byl jsi omráčen.\n";
		echo "</div>\n";
		
		if (array_key_exists(1, $mapa[$_SESSION['minuly-stav'] . '-boj'])) {
			echo "<div class=\"link\">\n";
			echo "<a href=\"game.php?action=1\">Pokračovat</a>\n";
			echo "</div>\n";
			
		} else {
			include 'death-link.php';
		}
		
	} else if ($_SESSION['typ_souboje'] == Souboj::Strelba) {
		echo "<div class=\"text\">\n";
		echo "Byl jsi zabit.\n";
		echo "</div>\n";
	
		include 'death-link.php';
		
	} else {
		echo "<div class=\"text\">\n";
		echo "Interceptor byl zničen.\n";
		echo "</div>\n";
	
		include 'death-link.php';
	}
}
?>