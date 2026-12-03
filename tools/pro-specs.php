<?php
/**
 * Specification tables for the Yamaha Pro Audio products, read from Yamaha's own specs pages (europe.yamaha.com)
 * and saved as visible product attributes with Romanian labels. Only touches products with fewer than 4 spec rows.
 *   wp eval-file wp-content/themes/yamaha-audio/tools/pro-specs.php            (report only)
 *   wp eval-file wp-content/themes/yamaha-audio/tools/pro-specs.php apply
 *   wp eval-file wp-content/themes/yamaha-audio/tools/pro-specs.php show YAM-DBR10   (prints the rows for one product)
 */
$hx_mode = isset( $args[0] ) ? (string) $args[0] : 'plan';
$hx_only = isset( $args[1] ) ? (string) $args[1] : '';
$hx_items = array(
	array( 'YAM-HS3', 'HS3', 'business/audio/products/speakers/hs_3_4_inches/' ),
	array( 'YAM-HS4', 'HS4', 'business/audio/products/speakers/hs_3_4_inches/' ),
	array( 'YAM-HS8S', 'HS8S', 'business/audio/products/speakers/hs-series/' ),
	array( 'YAM-MS101-4', 'MS101-4', 'business/audio/products/speakers/ms101-4/' ),
	array( 'YAM-MG06', 'MG06', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG10', 'MG10', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG10XU', 'MG10XU', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG12', 'MG12', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG12X', 'MG12X', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG12XU', 'MG12XU', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG16', 'MG16', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG16X', 'MG16X', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG16XU', 'MG16XU', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG20', 'MG20', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG20XU', 'MG20XU', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MGP32X', 'MGP32X A', 'business/audio/products/mixers/mgp/' ),
	array( 'YAM-MGX12', 'MGX12', 'business/audio/products/mixers/mgx/mgx12/' ),
	array( 'YAM-MGX12V', 'MGX12V', 'business/audio/products/mixers/mgx/mgx12v/' ),
	array( 'YAM-MGX16', 'MGX16', 'business/audio/products/mixers/mgx/mgx16/' ),
	array( 'YAM-MGX16V', 'MGX16V', 'business/audio/products/mixers/mgx/mgx16v/' ),
	array( 'YAM-DM3S', 'DM3 Standard', 'business/audio/products/mixers/dm3/' ),
	array( 'YAM-DM3', 'DM3', 'business/audio/products/mixers/dm3/' ),
	array( 'YAM-TF1', 'TF1', 'audio/portable-pa/products/mixers/tf/' ),
	array( 'YAM-TF3', 'TF3', 'audio/portable-pa/products/mixers/tf/' ),
	array( 'YAM-TF5', 'TF5', 'audio/portable-pa/products/mixers/tf/' ),
	array( 'YAM-TF-RACK', 'TF-RACK', 'business/audio/products/mixers/tf-rack/' ),
	array( 'YAM-EMX5', 'EMX5', 'business/audio/products/mixers/emx7-emx5/' ),
	array( 'YAM-EMX7', 'EMX7', 'business/audio/products/mixers/emx7-emx5/' ),
	array( 'YAM-AG03MK2', 'AG03 mk2', 'business/audio/products/mixers/ag/ag03mk2/' ),
	array( 'YAM-AG06MK2', 'AG06 mk2', 'business/audio/products/mixers/ag/ag06mk2/' ),
	array( 'YAM-AG08', 'AG08', 'business/audio/products/mixers/ag/ag08/' ),
	array( 'YAM-AG01', 'AG01', 'business/audio/products/mixers/ag/ag01/' ),
	array( 'YAM-URX22', 'URX22', 'audio/music-audio-production/products/interfaces/urx/urx22/' ),
	array( 'YAM-URX22C', 'URX22C', 'audio/music-audio-production/products/interfaces/urx-c/urx22c/' ),
	array( 'YAM-URX44', 'URX44', 'audio/music-audio-production/products/interfaces/urx/urx44/' ),
	array( 'YAM-URX44C', 'URX44C', 'audio/music-audio-production/products/interfaces/urx-c/urx44c/' ),
	array( 'YAM-URX44V', 'URX44V', 'audio/music-audio-production/products/interfaces/urx/urx44v/' ),
	array( 'YAM-DBR10', 'DBR10', 'business/audio/products/speakers/dbr/' ),
	array( 'YAM-DBR12', 'DBR12', 'business/audio/products/speakers/dbr/' ),
	array( 'YAM-DBR15', 'DBR15', 'business/audio/products/speakers/dbr/' ),
	array( 'YAM-DHR10', 'DHR10', 'business/audio/products/speakers/dhr/' ),
	array( 'YAM-DHR12M', 'DHR12M', 'business/audio/products/speakers/dhr/' ),
	array( 'YAM-DHR15', 'DHR15', 'business/audio/products/speakers/dhr/' ),
	array( 'YAM-DXR10MKIII', 'DXR10 mkIII', 'business/audio/products/speakers/dxr-mk3/' ),
	array( 'YAM-DXR12MKIII', 'DXR12 mkIII', 'business/audio/products/speakers/dxr-mk3/' ),
	array( 'YAM-DXR15MKIII', 'DXR15 mkIII', 'business/audio/products/speakers/dxr-mk3/' ),
	array( 'YAM-DZR10', 'DZR10', 'business/audio/products/speakers/dzr/' ),
	array( 'YAM-DZR12', 'DZR12', 'business/audio/products/speakers/dzr/' ),
	array( 'YAM-DZR15', 'DZR15', 'business/audio/products/speakers/dzr/' ),
	array( 'YAM-DZR315', 'DZR315', 'business/audio/products/speakers/dzr/' ),
	array( 'YAM-CBR10', 'CBR10', 'business/audio/products/speakers/cbr/' ),
	array( 'YAM-CBR12', 'CBR12', 'business/audio/products/speakers/cbr/' ),
	array( 'YAM-CBR15', 'CBR15', 'business/audio/products/speakers/cbr/' ),
	array( 'YAM-CHR10', 'CHR10', 'business/audio/products/speakers/chr/' ),
	array( 'YAM-CHR12M', 'CHR12M', 'business/audio/products/speakers/chr/' ),
	array( 'YAM-CHR15', 'CHR15', 'business/audio/products/speakers/chr/' ),
	array( 'YAM-CXR10MKIII', 'CXR10 mkIII', 'business/audio/products/speakers/cxr-mk3/' ),
	array( 'YAM-CXR12MKIII', 'CXR12 mkIII', 'business/audio/products/speakers/cxr-mk3/' ),
	array( 'YAM-CXR15MKIII', 'CXR15 mkIII', 'business/audio/products/speakers/cxr-mk3/' ),
	array( 'YAM-DXS12MKIII', 'DXS12 mkIII', 'business/audio/products/speakers/dxs-mk3/' ),
	array( 'YAM-DXS15MKIII', 'DXS15 mkIII', 'business/audio/products/speakers/dxs-mk3/' ),
	array( 'YAM-DXS18MKIII', 'DXS18 mkIII', 'business/audio/products/speakers/dxs-mk3/' ),
	array( 'YAM-DXS15XLF', 'DXS15XLF', 'business/audio/products/speakers/dxs-xlf/' ),
	array( 'YAM-DXS18XLF', 'DXS18XLF', 'business/audio/products/speakers/dxs-xlf/' ),
	array( 'YAM-CXS12MKIII', 'CXS12 mkIII', 'business/audio/products/speakers/cxs-mk3/' ),
	array( 'YAM-CXS15MKIII', 'CXS15 mkIII', 'business/audio/products/speakers/cxs-mk3/' ),
	array( 'YAM-CXS18MKIII', 'CXS18 mkIII', 'business/audio/products/speakers/cxs-mk3/' ),
	array( 'YAM-CXS18XLF', 'CXS18XLF', 'business/audio/products/speakers/cxs-xlf/' ),
	array( 'YAM-PX5', 'PX5', 'business/audio/products/power-amplifiers/px-series/' ),
	array( 'YAM-PX8', 'PX8', 'business/audio/products/power-amplifiers/px-series/' ),
	array( 'YAM-PX10', 'PX10', 'business/audio/products/power-amplifiers/px-series/' ),
	array( 'YAM-STAGEPAS-100BTR', 'STAGEPAS 100BTR', 'business/audio/products/portable-pa-systems/stagepas-100/' ),
	array( 'YAM-STAGEPAS-200', 'STAGEPAS 200', 'business/audio/products/portable-pa-systems/stagepas-200/' ),
	array( 'YAM-STAGEPAS-200BTR', 'STAGEPAS 200BTR', 'business/audio/products/portable-pa-systems/stagepas-200/' ),
	array( 'YAM-DXL1K', 'DXL1K', 'business/audio/products/speakers/dxl1k/' ),
	array( 'YAM-HPH-50', 'HPH-50', 'audio/headphones/products/headphones/hph-50/' ),
	array( 'YAM-HPH-100', 'HPH-100', 'audio/headphones/products/headphones/hph-100/' ),
	array( 'YAM-HS5', 'HS5', 'business/audio/products/speakers/hs-series/' ),
	array( 'YAM-HS7', 'HS7', 'business/audio/products/speakers/hs-series/' ),
	array( 'YAM-HS8', 'HS8', 'business/audio/products/speakers/hs-series/' ),
	array( 'YAM-MG06X', 'MG06X', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-MG10X', 'MG10X', 'business/audio/products/mixers/mg/' ),
	array( 'YAM-PX3', 'PX3', 'business/audio/products/power-amplifiers/px-series/' ),
	array( 'YAM-VXS3F', 'VXS3F', 'business/audio/products/speakers/vxs-f/' ),
	array( 'YAM-VXS3FT', 'VXS3FT', 'business/audio/products/speakers/vxs-f/' ),
	array( 'YAM-VXS5', 'VXS5', 'business/audio/products/speakers/vxs/' ),
	array( 'YAM-VXS8', 'VXS8', 'business/audio/products/speakers/vxs/' ),
	array( 'YAM-MSP3A', 'MSP3A', 'business/audio/products/speakers/msp3a/' ),
	array( 'YAM-HPH-MT8', 'HPH-MT8', 'business/audio/products/headphones/hph-mt8/' ),
	array( 'YAM-HPH-MT7', 'HPH-MT7', 'business/audio/products/headphones/hph-mt7/' ),
	array( 'YAM-HPH-MT5', 'HPH-MT5', 'business/audio/products/headphones/hph-mt5/' ),
	array( 'YAM-MTX3', 'MTX3', 'business/audio/products/processors/mtx/' ),
	array( 'YAM-STAGEPAS-1K-MK2', 'STAGEPAS 1K mkII', 'business/audio/products/portable-pa-systems/stagepas-1k-mkii/' ),
	array( 'YAM-STAGEPAS-400BT', 'STAGEPAS 400BT', 'business/audio/products/portable-pa-systems/stagepas-400bt-600bt/' ),
	array( 'YAM-STAGEPAS-600BT', 'STAGEPAS 600BT', 'business/audio/products/portable-pa-systems/stagepas-400bt-600bt/' ),
	array( 'YAM-RX-300A', 'RX300A', 'audio/home-audio/products/av-receivers-amps/rx300a/' ),
	array( 'YAM-TRUE-X-90A', 'TRUE X SURROUND 90A', 'audio/home-audio/products/sound-bar/truexsurround90a/' ),
	array( 'YAM-TRUEX50', 'TRUE X BAR 50A', 'audio/home-audio/products/sound-bar/truexbar50a/' ),
	array( 'YAM-NX70-NU', 'NX-70A', 'audio/home-audio/products/speakers/nx-70a/' ),
);
/* label pattern (on the lower-cased "Group > Sub" path) => Romanian label; the order is the order in the table */
$hx_map = array(
	'~(speaker type|^outline > type|driver type|specifications > type)$~' => 'Tip',
	'~amplification > channels$~'                                  => 'Canale',
	'~(surround sound decoding formats|surround decoder|surround technology)$~' => 'Formate surround',
	'~(sound modes|surround mode)$~'                               => 'Moduri de sunet',
	'~(room calibration|> ypao)$~'                                 => 'Calibrare cameră',
	'~(receiver > hdmi|input / output > hdmi)$~'                   => 'HDMI',
	'~hdmi features$~'                                             => 'Funcții HDMI',
	'~high dynamic range support$~'                                => 'HDR',
	'~connectivity > speaker output$~'                             => 'Ieșiri boxe',
	'~subwoofer pre-outs$~'                                        => 'Ieșiri subwoofer',
	'~analog rca input$~'                                          => 'Intrări analogice RCA',
	'~(optical input|digital optical)$~'                           => 'Intrare optică',
	'~coaxial input$~'                                             => 'Intrare coaxială',
	'~connectivity > usb$~'                                        => 'USB',
	'~(connectivity|network section) > wi-fi$~'                    => 'Wi‑Fi',
	'~airplay$~'                                                   => 'AirPlay',
	'~general > drivers$~'                                         => 'Difuzoare',
	'~specifications > woofer$~'                                   => 'Woofer',
	'~specifications > tweeter$~'                                  => 'Tweeter',
	'~input > primary$~'                                           => 'Intrări',
	'~output > primary$~'                                          => 'Ieșiri',
	'~components > lf-hf$~'                                        => 'Difuzor',
	'~on-board amplifiers > maximum output power~'                 => 'Putere amplificator',
	'~mixing capacity > input channels$|mixing capability > mixing channels$~' => 'Canale de intrare',
	'~input channels > mono\[mic/line\]$~'                         => 'Intrări mono (MIC/LINE)',
	'~input channels > mono/stereo\[mic/line\]$~'                  => 'Intrări mono/stereo (MIC/LINE)',
	'~input channels > stereo\[line\]$~'                           => 'Intrări stereo (LINE)',
	'~outline > i/o > inputs$~'                                    => 'Intrări',
	'~outline > i/o > outputs$~'                                   => 'Ieșiri',
	'~mixing capacity > mix buses$~'                               => 'Busuri MIX',
	'~mixing capacity > stereo buses$~'                            => 'Busuri stereo',
	'~mixing capacity > aux buses$~'                               => 'Busuri AUX',
	'~^outline > bus$~'                                            => 'Busuri',
	'~on-board processors( > dsp)?$~'                              => 'Procesoare integrate (DSP)',
	'~phantom power$~'                                             => 'Alimentare phantom',
	'~usb > usb audio$~'                                           => 'Audio USB',
	'~frequency range \(-10db\)$~'                                 => 'Răspuns în frecvență (-10 dB)',
	'~frequency response( \(-10db\))?$~'                           => 'Răspuns în frecvență',
	'~nominal coverage > h$~'                                      => 'Dispersie orizontală',
	'~nominal coverage > v$~'                                      => 'Dispersie verticală',
	'~coverage area$~'                                             => 'Arie de acoperire',
	'~components > lf$~'                                           => 'Difuzor joase (LF)',
	'~components > mf$~'                                           => 'Difuzor medii (MF)',
	'~components > hf$~'                                           => 'Difuzor înalte (HF)',
	'~driver unit$~'                                               => 'Difuzor',
	'~crossover$~'                                                 => 'Frecvență de tăiere',
	'~output power$~'                                              => 'Putere de ieșire',
	'~power rating > dynamic$~'                                    => 'Putere dinamică',
	'~power rating > continuous$~'                                 => 'Putere continuă',
	'~power rating > peak$~'                                       => 'Putere de vârf (PEAK)',
	'~power rating > pgm$~'                                        => 'Putere program (PGM)',
	'~power rating > noise$~'                                      => 'Putere nominală (NOISE)',
	'~maximum output level~'                                       => 'Nivel maxim de ieșire (SPL)',
	'~spl > sensitivity~'                                          => 'Sensibilitate',
	'~(sound pressure level|sensitivity \(spl\))$~'                  => 'Sensibilitate',
	'~spl > peak~'                                                 => 'SPL maxim (calculat)',
	'~(nominal impedance|earphones > impedance|specifications > impedance)$~' => 'Impedanță',
	'~transformer taps > 100v$~'                                   => 'Trepte transformator 100 V',
	'~waterproof$~'                                                => 'Protecție la apă',
	'~amplifier class$~'                                           => 'Clasă amplificare',
	'~a/d d/a converters$~'                                        => 'Convertoare A/D și D/A',
	'~sampling frequency rate( > internal)?$~'                     => 'Frecvență de eșantionare',
	'~total harmonic distortion$~'                                 => 'Distorsiuni armonice (THD)',
	'~dynamic range$~'                                             => 'Gamă dinamică',
	'~i/o connectors > analog input$~'                             => 'Intrări analogice',
	'~i/o connectors > analog output$~'                            => 'Ieșiri analogice',
	'~i/o connectors > analog i/o$~'                               => 'Conexiuni analogice',
	'~general specifications > i/o connectors$~'                   => 'Conectori',
	'~i/o connectors > usb to host$~'                              => 'USB',
	'~bluetooth( version/profile)?$~'                              => 'Bluetooth',
	'~(earphones > connectors|specifications > connector)$~'       => 'Conector',
	'~(cable length|specifications > cable)$~'                     => 'Cablu',
	'~standby power consumption$~'                                 => 'Consum în standby',
	'~battery > type$~'                                            => 'Baterie',
	'~battery > operating time$~'                                  => 'Autonomie',
	'~cabinet material$~'                                          => 'Material incintă',
	'~general specifications > finish$~'                           => 'Finisaj',
	'~pole socket$~'                                               => 'Soclu pentru stativ',
	'~power requirements$~'                                        => 'Alimentare',
	'~power consumption$~'                                         => 'Consum',
	'~dimensions \(w x h x d\)$~'                                  => 'Dimensiuni (L × Î × A)',
	'~dimensions > w$~'                                            => '_w',
	'~dimensions > h$~'                                            => '_h',
	'~dimensions > d$~'                                            => '_d',
	'~(net weight|> weight|weight \(with cable\))$~'                 => 'Greutate',
);
$hx_words = array(
	'Bi-amp powered speaker' => 'boxă activă bi-amplificată', 'Powered speaker' => 'boxă activă', 'Powered subwoofer' => 'subwoofer activ', 'Bass-reflex type' => 'bass-reflex', 'Bass-reflex Type' => 'bass-reflex', 'Band-pass type' => 'band-pass',
	'2-way' => '2 căi', '3-way' => '3 căi', 'Diameter:' => 'diametru ', 'Voice Coil:' => 'bobină ', 'Voice coil:' => 'bobină ', 'Magnet:' => 'magnet ', 'Diaphragm:' => 'diafragmă ', 'Type:' => 'tip ',
	'Dynamic:' => 'dinamic ', 'Continuous:' => 'continuu ', ' cone' => ' con', 'throat compression driver' => 'driver de compresie', 'Plywood' => 'placaj', 'Polyurea coating' => 'acoperire poliuree', 'Black' => 'negru', 'White' => 'alb',
	'approx.' => 'aprox.', 'Approx.' => 'aprox.', ' hours' => ' ore', 'Dynamic, closed back' => 'dinamic, închis', 'Class-D' => 'Clasă D', 'Class D' => 'Clasă D', 'with bottom' => 'cu', 'or more' => 'sau mai mult', 'or less' => 'sau mai puțin',
);
$hx_norm = function ( $t ) {
	return str_replace( array( 'MKIII', 'MKII' ), array( 'MK3', 'MK2' ), preg_replace( '/[^A-Z0-9]/', '', strtoupper( $t ) ) );
};
$hx_grid = function ( $table ) {
	$grid = array();
	$ri   = 0;
	foreach ( $table->getElementsByTagName( 'tr' ) as $tr ) {
		$ci = 0;
		foreach ( $tr->childNodes as $c ) {
			if ( XML_ELEMENT_NODE !== $c->nodeType || ! in_array( strtolower( $c->nodeName ), array( 'th', 'td' ), true ) ) {
				continue;
			}
			while ( isset( $grid[ $ri ][ $ci ] ) ) {
				++$ci;
			}
			$text = trim( preg_replace( '/\s+/u', ' ', str_replace( "\xc2\xa0", ' ', $c->textContent ) ) );
			$text = trim( preg_replace( '/\s*delete item$/i', '', $text ) );
			$rs   = max( 1, (int) $c->getAttribute( 'rowspan' ) );
			$cs   = max( 1, (int) $c->getAttribute( 'colspan' ) );
			for ( $a = 0; $a < $rs; $a++ ) {
				for ( $b = 0; $b < $cs; $b++ ) {
					$grid[ $ri + $a ][ $ci + $b ] = array( $text, 'th' === strtolower( $c->nodeName ) );
				}
			}
			$ci += $cs;
		}
		++$ri;
	}
	return $grid;
};
$hx_pages = array();
$hx_rows_for = function ( $model, $path ) use ( &$hx_pages, $hx_grid, $hx_norm, $hx_map, $hx_words ) {
	if ( ! isset( $hx_pages[ $path ] ) ) {
		$r    = wp_remote_get( 'https://europe.yamaha.com/en/' . $path . 'specs.html', array( 'timeout' => 30, 'user-agent' => 'Mozilla/5.0 (compatible; yamaha-audio.ro)' ) );
		$html = is_wp_error( $r ) || 200 !== wp_remote_retrieve_response_code( $r ) ? '' : wp_remote_retrieve_body( $r );
		$grids = array();
		if ( $html ) {
			$doc = new DOMDocument();
			libxml_use_internal_errors( true );
			$doc->loadHTML( '<?xml encoding="utf-8"?>' . $html );
			libxml_clear_errors();
			foreach ( $doc->getElementsByTagName( 'table' ) as $t ) {
				$grids[] = $hx_grid( $t );
			}
		}
		$hx_pages[ $path ] = $grids;
	}
	$want  = $hx_norm( $model );
	$found = array(); // [ label path, value ]
	$named = false;
	$loose = array();
	foreach ( $hx_pages[ $path ] as $grid ) {
		$head = $grid[0] ?? array();
		$col  = null;
		$heads = 0;
		foreach ( $head as $i => $cell ) {
			if ( ! $cell[1] || '' === $cell[0] ) {
				continue;
			}
			++$heads;
			foreach ( explode( '/', $cell[0] ) as $part ) {
				if ( $hx_norm( $part ) === $want ) {
					$col = $i;
				}
			}
		}
		$has_model_head = $heads >= 1 && isset( $head[0] ) && '' === $head[0][0];
		foreach ( $grid as $ri => $row ) {
			if ( 0 === $ri && $has_model_head ) {
				continue;
			}
			$labels = array();
			$last   = null;
			ksort( $row );
			foreach ( $row as $i => $cell ) {
				if ( $cell[1] && '' !== $cell[0] && end( $labels ) !== $cell[0] ) {
					$labels[] = $cell[0];
				}
				if ( ! $cell[1] ) {
					$last = $cell[0];
				}
			}
			if ( ! $labels ) {
				continue;
			}
			if ( null !== $col ) {
				if ( isset( $row[ $col ] ) && ! $row[ $col ][1] && '' !== $row[ $col ][0] ) {
					$found[] = array( implode( ' > ', $labels ), $row[ $col ][0] );
					$named   = true;
				}
			} elseif ( ! $has_model_head && null !== $last && '' !== $last ) {
				$loose[] = array( implode( ' > ', $labels ), $last );
			}
		}
	}
	if ( ! $named ) {
		$found = $loose; // a page about one model: plain label / value tables
	}
	$out = array();
	$dim = array();
	foreach ( $hx_map as $pattern => $label ) {
		foreach ( $found as $f ) {
			if ( ! preg_match( $pattern, mb_strtolower( $f[0] ) ) ) {
				continue;
			}
			$value = trim( strtr( $f[1], $hx_words ) );
			$value = 'Yes' === $value ? 'Da' : preg_replace( '/^Yes \(/', 'Da (', $value );
			if ( 'No' === $value ) {
				continue;
			}
			if ( '' === $value || '-' === $value || '—' === $value || mb_strlen( $value ) > 260 ) {
				continue;
			}
			if ( '_' === $label[0] ) {
				$dim[ $label ] = $value;
			} elseif ( ! isset( $out[ $label ] ) ) {
				$out[ $label ] = $value;
			}
			break;
		}
	}
	if ( 3 === count( $dim ) && ! isset( $out['Dimensiuni (L × Î × A)'] ) ) {
		$weight = $out['Greutate'] ?? null;
		unset( $out['Greutate'] );
		$out['Dimensiuni (L × Î × A)'] = preg_replace( '/\s*\(.*?\)/', '', $dim['_w'] ) . ' × ' . preg_replace( '/\s*\(.*?\)/', '', $dim['_h'] ) . ' × ' . preg_replace( '/\s*\(.*?\)/', '', $dim['_d'] );
		if ( null !== $weight ) {
			$out['Greutate'] = $weight;
		}
	}
	return array_slice( $out, 0, 18, true );
};
$hx_n = array( 'filled' => 0, 'has' => 0, 'none' => array(), 'missing' => array() );
foreach ( $hx_items as $it ) {
	list( $sku, $model, $path ) = $it;
	if ( $hx_only && $hx_only !== $sku ) {
		continue;
	}
	$id = wc_get_product_id_by_sku( $sku );
	if ( ! $id ) { // a product with colours keeps its SKUs on the variations
		foreach ( array( '-BK', '-WH', '-SI' ) as $suffix ) {
			$vid = wc_get_product_id_by_sku( $sku . $suffix );
			if ( $vid ) {
				$id = wp_get_post_parent_id( $vid );
				break;
			}
		}
	}
	$p = $id ? wc_get_product( $id ) : null;
	if ( ! $p ) {
		$hx_n['missing'][] = $sku;
		continue;
	}
	if ( 'show' !== $hx_mode && count( yamaha_audio_spec_rows( $p ) ) >= 4 ) {
		++$hx_n['has'];
		continue;
	}
	$rows = $hx_rows_for( $model, $path );
	if ( 'show' === $hx_mode ) {
		foreach ( $rows as $k => $v ) {
			echo "  $k: $v\n";
		}
	}
	if ( count( $rows ) < 4 ) {
		$hx_n['none'][] = $sku . '(' . count( $rows ) . ')';
		continue;
	}
	++$hx_n['filled'];
	if ( 'apply' !== $hx_mode ) {
		continue;
	}
	$attrs = $p->get_attributes();
	$pos   = count( $attrs );
	foreach ( $rows as $label => $value ) {
		$a = new WC_Product_Attribute();
		$a->set_name( $label );
		$a->set_options( array( $value ) );
		$a->set_visible( true );
		$a->set_variation( false );
		$a->set_position( $pos++ );
		$attrs[ sanitize_title( $label ) ] = $a;
	}
	$p->set_attributes( $attrs );
	$p->save();
}
echo ( 'apply' === $hx_mode ? 'APPLIED' : 'REPORT' ) . ': would fill/filled ' . $hx_n['filled'] . ', already have specs ' . $hx_n['has'] . "\nfewer than 4 rows found: " . implode( ' ', $hx_n['none'] ) . "\nnot on site: " . implode( ' ', $hx_n['missing'] ) . "\n";
