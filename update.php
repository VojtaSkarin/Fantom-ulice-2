<!-- Remove from release -->

<?php
$path = 'C:\xampp\htdocs\Fantom-ulice-2\content';

foreach (scandir($path) as $file) {
	if (pathinfo($file, PATHINFO_EXTENSION) == 'json') {
		$filename = $path . '\\' . $file;
		
		// Decode
		$file_content = file_get_contents($filename);
		$sanitized = str_replace(["\r\n", "\t"], '', $file_content);
		try {
			$data = json_decode($sanitized, null, 512, JSON_THROW_ON_ERROR);
		} catch (Exception $e) {
			echo $e->getMessage();
		}
		
		// Update
		add_content($data);

		// Encode
		$encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		echo $encoded;
		file_put_contents($filename, $encoded);
	}
}

function add_content(&$object) {
	foreach($object->options as &$option) {
		$option->conditions = $option->condition;
		unset($option->condition);
	}
}
?>
