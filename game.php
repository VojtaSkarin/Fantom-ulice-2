<html>

<head>
	<title>
	Fantom ulice
	</title>
	<?php
		include 'html-head-common.php';
	?>
</head>

<body>
<div class="page">
<div class="page-content">
	<!-- Signpost table -->
	<?php
	include 'signpost-table.php';
	?>
	
	<!-- Game engine -->
	<?php
	session_start();
	
	/* CONSTANTS */
	{
		define('DEBUG', true);
		define('SKIP_RENDER', array('fight', 'fight-round-result'));
		
		// Content blocks
		define('TITLE_MAIN', 'title_main');
		define('TITLE_MIDDLE', 'title_middle');
		define('STORY', 'story');
		define('ENEMY_TABLE', 'enemy_table');
		define('NOTE', 'note');
		define('IMAGE', 'image');
		define('LUCK_RESULT', 'luck_result');
		define('FIGHT_SKILL_RESULT', 'fight_skill_result');

		// Type of stat
		define('MAX', 'maximum');
		define('ACT', 'actual');
		
		// Type of value
		define('THROWS', 0);
		define('SHIFT', 1);
		define('MAX_TYPE', 2);
		
		// Type of max value
		define('UNBOUNDED', 0);
		define('AS_INITIALIZED', 1);
		
		// Mode of stat change
		define('INITIALIZE', 'initialize');
		define('SET', 'set');
		define('ADD', 'add');
		define('SUBSTRACT', 'substract');
		
		// Stats
		define('LIFE', 'life');
		define('EQUIPMENT', 'equipment');
		define('WEAPON', 'weapon');
		define('FIGHT_SKILL', 'fight_skill');
		define('STAMINA', 'stamina');
		define('LUCK', 'luck');
		define('MED_KIT', 'med_kit');
		define('CREDITS', 'credits');
		define('FIREPOWER', 'firepower');
		define('ARMOUR', 'armour');
		define('ROCKETS', 'rockets');
		define('NAILS', 'nails');
		define('OIL', 'oil');
		define('WHEELS', 'wheels');
		define('FUEL', 'fuel');
		
		// Story options
		define('ALWAYS', 'always');
		define('SURVIVED', 'survived');
		define('DIED', 'died');

		// Life modifiers
		define('KILL', 'kill');
		define('REVIVE', 'revive');
		
		// MARKS
		define('MARKS', array(
			'MARK_LUCK' => '<i>Zkusit štěstí</i>',
			'MARK_FIGHT_SKILL' => '<i>Otestovat své schopnosti</i>',
			/*'MARK_SHOWDOWN' => '<i>Poměřit síly</i>',*/
			'MARK_CONTINUE' => 'Pokračovat',
			'MARK_NEXT' => '<i>Další stránka</i>',
			));
			
		// FIGHT
		define('FIST_FIGHT', 1);
		define('GUN_FIGHT', 2);
		define('VEHICLE_FIGHT', 3);
		
		define("ITEMS", array("HOSE" => "plastiková hadice"));

		define('BOOL_TO_INDEX', array(true => 0, false => 1));
		define('OVERRIDE_OPTIONS', array('luck', 'fight_skill'));
		
		define('NOMINATIVE', 0);
	}

	// Initialize on fresh start
	if (empty($_SESSION['node'])) {
		$_SESSION['node'] = 'intro';
		$_SESSION['executed'] = false;
	}
	
	// GOTO Remove from release
	if (array_key_exists('goto', $_GET)) {
		$_SESSION['node'] = $_GET['goto'];
		$_SESSION['executed'] = false;
		
		//header('Location: game.php');
	}
	
	// ACTION Process player's commands
	if (array_key_exists('action', $_GET)) {
		$valid = true;
		$action = intval($_GET['action']) - 1;
		
		if ($_GET['action'] == 'new-game') {
			$_SESSION['node'] = 'intro';
			
		} else if ($action >= 0 && $action < count($_SESSION['options']) && $_SESSION['alive'] && conditions_met($_SESSION['options'][$action])) {
			if ($_SESSION['node'] == 'luck') {
				$_SESSION['node'] = $_SESSION['options_luck'][BOOL_TO_INDEX[$_SESSION['luck']]];
			} else if ($_SESSION['node'] == 'fight_skill') {
				$_SESSION['node'] = $_SESSION['options_fight_skill'][BOOL_TO_INDEX[$_SESSION['fight_skill']]];
			} else {
				$_SESSION['node'] = $_SESSION['options'][$action]->node;
			}
		} else {
			$valid = false;
		}
		
		if ($valid) {
			$_SESSION['executed'] = false;
		}
	}
	
	// Parse JSON data (already with NEW node)
	{
		$data = null;
		
		if (! in_array($_SESSION['node'], SKIP_RENDER)) {
			$file_content = file_get_contents("content/".$_SESSION['node'].".json");
			$sanitized = str_replace(["\r\n", "\t"], '', $file_content);
			
			try {
				$data = json_decode($sanitized, null, 512, JSON_THROW_ON_ERROR);
				
			} catch (Exception $e) {
				echo "<div style=\"color: red; font-size: 40; font-weight: bold; text-transform: uppercase;\" >".$e->getMessage()."</div>";
			}
		}
	}

	// JSON is loaded AFTER command processing
	if ($data != null) {
		$_SESSION['options'] = $data->options;
	}
	
	// On first loading actions
	if (! $_SESSION['executed']) {
		$_SESSION['executed'] = true;

		// Evaluate luck check
		if ($_SESSION['node'] == 'luck') {
			$_SESSION['throw'] = rand(1, 6) + rand(1, 6);
			$_SESSION['luck'] = $_SESSION['throw'] <= $_SESSION['stats'][LUCK][ACT];
		}
		
		// Evaluate fight skill check
		if ($_SESSION['node'] == 'fight_skill') {
			$_SESSION['throw'] = rand(1, 6) + rand(1, 6);
			$_SESSION['fight_skill'] = $_SESSION['throw'] <= $_SESSION['stats'][FIGHT_SKILL][ACT];
		}

		// Update stats
		if ($data != null && property_exists($data, 'stats')) {
			foreach ($data->stats as $stat) {
				update_stat($stat);
				
				// Check and update death condition
				if (! check_alive() && $_SESSION['node'] != 'intro') {
					break;
				}
			}
		}
		
		// Initialize enemy table
		if ($data != null && property_exists($data, 'fight')) {
			$_SESSION['round'] = 1;
			
			$_SESSION['fight'] = $data->fight;
			
			foreach ($_SESSION['fight']->enemies as $enemy) {
				$enemy->stamina_act = $enemy->stamina_max;
			}
		}
		
		// Proccess one round of fight
		if ($_SESSION['node'] == 'fight-round-result') {
		$input = intval($_GET['action']) - 1;
		$target = intdiv($input, 2);
		$attack_type = $input % 2 == 0;
		
		if (true /*|| ja_ziju()*/) {
			/*if (! libovolny_nepritel_zije() ||
				($_SESSION['kolo_konec'] != 0 &&
				 $_SESSION['kolo'] > $_SESSION['kolo_konec'])) {
				if ($cil == 0) {
					$_SESSION['stav'] = $mapa[$_SESSION['minuly-stav'] . '-boj'][0];
					
					if ($_SESSION['pocet_zasahu'] > 1 &&
						$_SESSION['typ_souboje'] == Souboj::Strelba)
					{
						$_SESSION['umeni_boje_ted'] = max($_SESSION['umeni_boje_ted'] - 1, 0);
					}
				}
				
			} else*/ {
				if (array_key_exists($target, $_SESSION['fight']->enemies) /*&&
					jeden_nepritel_zije($_SESSION['nepritel'][$cil]) &&
					($_SESSION['utok'] == Utok::Zaroven ||
					 $cil == $_SESSION['pristi_cil']) &&
					($typ_utoku ||
					 ($_SESSION['typ_souboje'] == Souboj::Vozidla &&
					  $_SESSION['rakety'] > 0))*/) {					// <-- ZAČÁTEK ZÁVORKY 
					
					$enemy = $_SESSION['fight']->enemies[$target];
					
					/*$_SESSION['cil'] = $_SESSION['pristi_cil'];
					
					do {
						$_SESSION['pristi_cil'] = ($_SESSION['pristi_cil'] + 1) % count($_SESSION['nepritel']);
					} while (! jeden_nepritel_zije($_SESSION['nepritel'][$_SESSION['pristi_cil']]));
						
					for ($i = 0; $i < count($_SESSION['nepritel']); $i++) {
						$nepritel = &$_SESSION['nepritel'][$i];
						
						if (! jeden_nepritel_zije($nepritel) ||
							($_SESSION['utok'] == Utok::Stridave &&
							 $i != $_SESSION['cil'])) {
							$nepritel['poskozeni'] = 0;
							$nepritel['zpusob_smrti'] = true;
							continue;
						}
						
						if (! $typ_utoku) {
							$nepritel['vydrz_ted'] = 0;
							$nepritel['poskozeni'] = 0;
							$nepritel['zpusob_smrti'] = false;
							$_SESSION['rakety']--;
							continue;
						}*/
						
						$attack_power_enemy = rand(1, 6) + rand(1, 6) + $enemy->attack_power;
						$attack_power_me = rand(1, 6) + rand(1, 6); /*+ aktuální změna co platí'];*/
						
						/*if (array_key_exists($_SESSION['kolo'], $_SESSION['utocna_sila_ja_zmena_kola'])) {
							$utocne_cislo_ja += $_SESSION['utocna_sila_ja_zmena_kola'][$_SESSION['kolo']];
						}*/
						
						/*if (in_array($_SESSION['typ_souboje'], $souboje_vozidel)) {
							$utocne_cislo_ja += $_SESSION['palebna_sila_ted'];
						} else */{
							// FIST_FIGHT
							$attack_power_me += $_SESSION['fight_skill'];
							
							/*if ($_SESSION['typ_souboje'] == Souboj::Strelba &&
								in_array('magnum', $_SESSION['vybaveni']))
							{
								$utocne_cislo_ja += 1;
							}*/
						}
						
						/*$nepritel['utocne_cislo_ja'] = $utocne_cislo_ja;
						$nepritel['utocne_cislo_protivnik'] = $utocne_cislo_protivnik;*/
						
						/*if ($_SESSION['typ_souboje'] == Souboj::Tvari_v_tvar)*/ {
							$damage = 0;
							
							if ($attack_power_me > $attack_power_enemy) {
								$damage = $_SESSION['weapon']->damage;
							} else if ($attack_power_me < $attack_power_enemy) {
								$damage = $enemy->weapon;
							}
							
						}/* else if ($_SESSION['typ_souboje'] == Souboj::Srazky) {
							$poskozeni = 2;
							
						} else {
							$poskozeni = rand(1, 6);
						}*/
						
						if ($attack_power_me > $attack_power_enemy) {
							//if ($i == $cil) {
								$enemy['stamina_act'] = max($enemy['stamina_act'] - $damage, 0);
								//$nepritel['poskozeni'] = $poskozeni;
							/*} else {
								$nepritel['poskozeni'] = 0;
								$nepritel['byl_cil'] = false;
							}*/
							
						} else if ($attack_power_me < $attack_power_enemy) {/*
							if (in_array($_SESSION['typ_souboje'], $souboje_vozidel)) {
								$_SESSION['pancir_ted'] = max($_SESSION['pancir_ted'] - $poskozeni, 0);
								
							} else */{
								$_SESSION['stamina_act'] = max($_SESSION['stamina_act'] - $damage, 0);
							}
							
							//$_SESSION['pocet_zasahu'] += 1;
							//$nepritel['poskozeni'] = -$poskozeni;
							
						} /*else {
							$nepritel['poskozeni'] = 0;
							$nepritel['byl_cil'] = $i == $cil;
						}*/
					}
					
					
					$_SESSION['round'] += 1;
					
					$_SESSION['node'] = 'fight-round-result';
				}
			}
		}
		
		//header('Location: game.php');
	}
	
	/* RENDER PAGE */
	// Content
	if (in_array($_SESSION['node'], SKIP_RENDER)) {
		// title_main
		render_title_main($_SESSION['round'] . '. kolo');
		
		// enemy_table
		render_enemy_table();
		
		// Prompt
		echo "<div class=\"text\">\n";
		echo "Čím a na koho chceš zaútočit?\n";
		echo "</div>\n";
		
		// Target choice table
		echo "<table class=\"target-choice\">\n";
		echo "<tr>\n";
		
		// Prompt for type of attack
		if ($_SESSION['fight']->fight_type == FIST_FIGHT) {
			echo "<td>Zaútočit " . $_SESSION['weapon']->name . "</td>\n";
			
		} else if ($_SESSION['fight']->fight_type == VEHICLE_FIGHT) {
			echo "<td>Pálit z kulometu</td>\n";
			echo "<td>Vystřelit raketu</td>\n";
			
		} else if ($_SESSION['fight']->fight_type == GUN_FIGHT) {
			echo "<td>Vystřelit</td>\n";
		}
		
		echo "</tr>\n";
		
		foreach ($_SESSION['fight']->enemies as $i => $enemy) {
			echo "<tr>\n";
			
			if ((true || jeden_nepritel_zije($nepritel)) /*&&
				($_SESSION['utok'] != Utok::Stridave ||
				 $_SESSION['pristi_cil'] == $i)*/)
			{
				echo "<td>\n";
				echo "<div class=\"link\">\n";
				echo "<a href=\"game.php?action=" . (2 * $i + 1) . "\">" . $enemy->name[NOMINATIVE] . "</a>\n";
				echo "</div>\n";
				echo "</td>\n";
				
				// Option to launch rocket
				if ($_SESSION['fight']->fight_type == VEHICLE_FIGHT) {
					echo "<td>\n";
					echo "<div class=\"link\">\n";
					
					if ($_SESSION['rakety'] > 0) {
						echo "<a href=\"game.php?action=" . (2 * $i + 2) . "\">" . $nepritel['jmeno'][0] . "</a>\n";
					}
					
					echo "</div>\n";
					echo "</td>\n";
				}
			}
			
			echo "</tr>\n";
		}
		
		echo "</table>\n";
	
	} else { /* ! $_SESSION['node'] in ['fight', 'fight_round_result'] */
		foreach ($data->content as $content) {
			// TITLE_MAIN
			if ($content->type == TITLE_MAIN) {
				render_title_main($content->text);

			// TITLE_MIDDLE
			} else if ($content->type == TITLE_MIDDLE) {
				echo "<div class=\"title-middle\">\n";
				echo $content->text."\n";
				echo "</div>\n\n";
				
			// STORY
			} else if ($content->type == STORY) {
				if ($content->show == ALWAYS ||
					($content->show == SURVIVED && $_SESSION['alive']) ||
					($content->show == DIED && ! $_SESSION['alive'])) {
					if ($content->start_tag) {
						echo "<div class=\"text\">\n";
					}
					
					echo $content->text."\n";
					
					if ($content->end_tag) {
						echo "</div>\n\n";
					}
				}
			
			// ENEMY TABLE
			} else if ($content->type == ENEMY_TABLE) {
				render_enemy_table();
		
			// NOTE
			} else if ($content->type == NOTE) {
				echo "<div class=\"note\">\n";
				echo $content->text."\n";
				echo "</div>\n\n";
		
			// IMAGE
			} else if ($content->type == IMAGE) {
				if ($content->src != null) {
					echo "<img class=\"fullsize\" src=\"images/".$content->src."\">\n\n";
				} else {
					echo "ERROR: Image is missing!";
				}

			// LUCK CHECK RESULT
			} else if ($content->type == LUCK_RESULT) {
				echo "<div class=\"text\">\n";
				echo "Výsledek hodu: " . $_SESSION['throw'] . "\n";
				echo "</div>\n\n";
				
				echo "<div class=\"text\">\n";
				echo ($_SESSION['luck'] ? "Máš štěstí." : "Máš smůlu.") . "\n";
				echo "</div>\n\n";

			// FIGHT SKILL CHECK RESULT
			} else if ($content->type == FIGHT_SKILL_RESULT) {
				echo "<div class=\"text\">\n";
				echo "Výsledek hodu: " . $_SESSION['throw'] . "\n";
				echo "</div>\n\n";
				
				echo "<div class=\"text\">\n";
				echo ($_SESSION['fight_skill'] ? "Zvládl jsi zareagovat." : "Nezvládl jsi zareagovat.") . "\n";
				echo "</div>\n\n";
			}
		}
	}
	
	// Option links
	{
		if ($data != null) {
			echo "<div class=\"link-block\">\n";
			
			if ($_SESSION['alive']) {
				foreach ($data->options as $i => $option) {
					// If option is to check luck or fight-skill, target has to ba saved to $_SESSION
					if (! in_array($_SESSION['node'], OVERRIDE_OPTIONS) && ! empty($option->target)) {
						$_SESSION['options_luck'] = $_SESSION['options_fight_skill'] = $option->target;
					}
			
					if (! conditions_met($option)) {
						continue;
					}
					
					echo "<div class=\"link\">\n";
					
					$description = replace_marks($option->description);
					$description = str_replace('MARK_TURN', "Otočit na <b>" . $option->node . "</b>", $description);
					
					echo "<a href=\"game.php?action=".($i + 1)."\">".$description."</a>\n";
					echo "</div>\n\n";
				}
			// $_SESSION['alive'] == false
			} else {
				echo "<div class=\"link\">\n";
				echo "<a href=\"index.php\">Přijmout porážku&nbsp;a vrátit se na úvodní stránku</a>\n";
				echo "</div>\n\n";
			}
			
			echo "</div>\n\n";
		}
	}
	
	// Debug prints
	if (DEBUG) {
		echo "<div class=\"stat-block\">\n";
		echo "<i>Node: " . $_SESSION['node'] . "</i>\n";
		echo "<i>Life: " . ($_SESSION['alive'] ? 'Alive' : 'Deceased') . "</i>\n";
		echo "<i>Med-kit: " . $_SESSION['stats'][MED_KIT][ACT] . "</i>\n";
		echo "</div>\n\n";
	}
	
	// HUD
	if ($data == null || $data->show_hud) {
		echo "<div class=\"stat-block\">\n";
		
		// Combat skill
		echo "<div class=\"stat\">\n";
		$csm = $_SESSION['stats'][FIGHT_SKILL][MAX];
		$csa = $_SESSION['stats'][FIGHT_SKILL][ACT];
		echo 'UMĚNÍ BOJE: ' . $csm . '/' . $csa . "\n";
		echo "</div>\n\n";

		// Stamina
		echo "<div class=\"stat\">\n";
		$sm = $_SESSION['stats'][STAMINA][MAX];
		$sa = $_SESSION['stats'][STAMINA][ACT];
		echo 'STAMINA: ' . $sa . '/' . $sm . "\n";
		echo "</div>\n\n";

		// Luck
		echo "<div class=\"stat\">\n";
		$lm = $_SESSION['stats'][LUCK][MAX];
		$la = $_SESSION['stats'][LUCK][ACT];
		echo 'ŠTĚSTÍ: ' . $la . '/' . $lm . "\n";
		echo "</div>\n";
		
		echo "</div>\n\n";

		echo "<div class=\"stat-block\">\n";

		// MedKit
		echo "<div class=\"stat\">\n";
		$medkit = $_SESSION['stats'][MED_KIT][ACT];
		echo 'MED-KIT: ';
		echo "\n<div class=\"image-row\">\n";
		
		for ($_ = 0; $_ < $medkit; $_++) {
			echo "<img class=\"medkit\" src=\"images/medkit.png\">\n";
		}
		
		if ($medkit < 1) {
			echo "žádný";
		}
		
		echo "</div>\n";
		echo "</div>\n\n";

		// Credits
		echo "<div class=\"stat\">\n";
		$credits = $_SESSION['stats'][CREDITS][ACT];
		echo 'KREDITY: ' . $credits;
		echo "\n<div class=\"image-row\">\n";
		echo "<img class=\"credit\" src=\"images/credit.png\">\n";
		echo "</div>\n";
		echo "</div>\n";
		
		echo "</div>\n\n";

		echo "<div class=\"stat-block\">\n";
		
		// Firepower
		echo "<div class=\"stat\">\n";
		$fpm = $_SESSION['stats'][FIREPOWER][MAX];
		$fpa = $_SESSION['stats'][FIREPOWER][ACT];
		echo 'PALEBNÁ SÍLA: ' . $fpa . '/' . $fpm . "\n";
		echo "</div>\n\n";

		// Armour
		echo "<div class=\"stat\">\n";
		$am = $_SESSION['stats'][ARMOUR][MAX];
		$aa = $_SESSION['stats'][ARMOUR][ACT];
		echo 'PANCÍŘ: ' . $aa . '/' . $am . "\n";
		echo "</div>\n";
		
		echo "</div>\n\n";
		
		echo "<div class=\"stat-block\">\n";

		// Rockets
		echo "<div class=\"stat\">\n";
		$rockets = $_SESSION['stats'][ROCKETS][ACT];
		echo 'RAKETY: ';
		echo "\n<div class=\"image-row\">\n";
		for ($i = 0; $i < $rockets; $i++) {
			echo '<img class="rocket" src="images/rocket.png">';
		}
		echo "</div>\n";
		
		if ($rockets < 1) {
			echo "žádné";
		}
		
		echo "\n</div>\n\n";

		// Nails
		echo "<div class=\"stat\">\n";
		$nails = $_SESSION['stats'][NAILS][ACT];
		echo 'ŽELEZNÉ BODCE: ';
		echo "\n<div class=\"image-row\">\n";
		for ($i = 0; $i < $nails; $i++) {
			echo '<img class="nails" src="images/nails.png">';
		}
		echo "</div>\n";
		
		if ($nails < 1) {
			echo "žádné";
		}
		
		echo "\n</div>\n\n";

		// Oil
		echo "<div class=\"stat\">\n";
		$oil = $_SESSION['stats'][OIL][ACT];
		echo 'OLEJ: ';
		echo "\n<div class=\"image-row\">\n";
		for ($i = 0; $i < $oil; $i++) {
			echo '<img class="oil" src="images/oil.png">';
		}
		echo "</div>\n";
		
		if ($oil < 1) {
			echo "žádný";
		}
		
		echo "\n</div>\n\n";

		// Wheels
		echo "<div class=\"stat\">\n";
		$wheels = $_SESSION['stats'][WHEELS][ACT];
		echo 'REZERVNÍ KOLA: ';
		echo "\n<div class=\"image-row\">\n";
		for ($i = 0; $i < $wheels; $i++) {
			echo '<img class="wheel" src="images/wheel.png">';
		}
		echo "</div>\n";
		
		if ($wheels < 1) {
			echo "žádná";
		}
		
		echo "\n</div>\n\n";

		// Fuel
		echo "<div class=\"stat\">\n";
		$fuel = $_SESSION['stats'][FUEL][ACT];
		echo 'PALIVO: ';
		echo "\n<div class=\"image-row\">\n";
		for ($i = 0; $i < $fuel; $i++) {
			echo '<img class="canister" src="images/canister.png">';
		}
		echo "</div>\n";
		
		if ($fuel < 1) {
			echo "žádné";
		}
		
		echo "\n</div>\n";
		
		echo "</div>\n\n";
		
		echo "<div class=\"stat-block\">\n";

		// Equipment
		echo "<div class=\"stat\">\n";
		echo 'VYBAVENÍ: ';
		$equipment = $_SESSION[EQUIPMENT];

		foreach ($equipment as $i => $item) {
			if ($item[0] == '_') {
				continue;
			}
		
			if ($i > 0) {
				echo ', ';
			}
		
			echo $item;
		}

		if (count($equipment) == 0) {
			echo 'žádné';
		}
		
		echo "\n</div>\n";
		echo "</div>\n\n";
	}
	
	/* Helper functions */
	{
		function replace_marks($string) {
			return str_replace(array_keys(MARKS), array_values(MARKS), $string);
		}
		
		function update_stat($change) {
			// Update LIFE
			if ($change->stat == LIFE) {
				if ($change->value == REVIVE) {
					$_SESSION['alive'] = true;
					
				} else if ($change->value == KILL) {
					$_SESSION['alive'] = false;
				}
				
			// Update EQUIPMENT
			} else if ($change->stat == EQUIPMENT) {
				//foreach ($data->equipment as $equipment) {
				if ($change->mode = SET) {
					$_SESSION[EQUIPMENT] = $change->content;
				} /*else if ($data->equipment->mode == INITIALIZE) {
						$_SESSION[EQUIPMENT] = array();
					} else if ($data->equipment->mode == ADD) {
						$_SESSION[EQUIPMENT] = array_merge($_SESSION[$QUIPMENT], $data->equipment->content);
					} else if ($data->equipment->mode == REMOVE) {
						$_SESSION['stats'][EQUIPMENT] = array_diff($_SESSION[EQUIPMENT], $data->equipment->content);
					}
				}*/
			
			// Update WEAPON
			} else if ($change->stat == WEAPON) {
				$_SESSION['weapon'] = $change;
				
			// Update everything else
			} else {
				$stat = &$_SESSION['stats'][$change->stat];
				
				$value = $change->value[SHIFT];
				
				for ($_ = 0; $_ < $change->value[THROWS]; $_++) {
					$value += rand(1, 6);
				}
				
				if ($change->mode == INITIALIZE) {
					$stat[MAX] = $stat[ACT] = $value;
					$stat[MAX_TYPE] = $change->value[MAX_TYPE];
					
				} else if ($change->mode == SET) {
					$stat[ACT] = $value;
					
				} else if ($change->mode == ADD) {
					$stat[ACT] += $value;
					
					if ($stat[MAX_TYPE] != UNBOUNDED)
					{
						if ($stat[MAX_TYPE] == AS_INITIALIZED && $stat[ACT] > $stat[MAX]) {
							$stat[ACT] = $stat[MAX];
						}
					}
				} else if ($change->mode == SUBSTRACT) {
					$stat[ACT] -= $value;
					
					if ($stat[ACT] < 0) {
						$stat[ACT] = 0;
					} 
				}
			}
		}

		function check_alive() {
			return $_SESSION['alive'] = $_SESSION['alive'] && $_SESSION['stats'][STAMINA][ACT] > 0 && $_SESSION['stats'][ARMOUR][ACT] > 0;
		}
		
		function conditions_met($option) {
			$met = true;
			
			foreach ($option->conditions as $condition) {
				if ($condition->type == MED_KIT) {
					$met = $met && $_SESSION['stats'][MED_KIT][ACT] >= $condition->value;
				}
			}
			
			return $met;
		}
		
		function render_title_main($text) {
			echo "<div class=\"title-main\">\n";
			echo $text . "\n";
			echo "</div>\n\n";
		}
		
		function render_enemy_table() {
			echo "<table class=\"enemy_table\">\n";
				
				// Header
				echo "<thead>\n";
				echo "<tr>\n";
				echo "<th></td>\n";
				// buď umění boje nebo palebná síla
				echo "<th class=\"align_center normal\">UMĚNÍ BOJE</td>\n";
				// buď pancíř, nebo stamina
				echo "<th class=\"align_right normal\">STAMINA</td>\n";
				echo "</tr>\n";
				echo "</thead>\n";
				
				// Body
				echo "<tbody>\n";
				
				foreach ($_SESSION['fight']->enemies as $enemy) {
					echo "<tr>\n";
					echo "<td class=\"align_left\">\n" . $enemy->name[NOMINATIVE] . "</td>\n";
					echo "<td class=\"align_center\">\n" . $enemy->attack_power . "</td>\n";
					echo "<td class=\"align_center shift_stamina\">\n" . $enemy->stamina_act . '/' . $enemy->stamina_max . "</td>\n";
					echo "</tr>\n";
				}
				
				echo "</tbody>\n";
				
				echo "</table>\n";
		}
	}

	?>
	
	<!-- Feedback -->
	<?php
	include 'feedback.php';
	?>
</div>
</div>
</body>

</html>