<?php
/**
 * Yamaha Pro Audio: adds the current models that are not on the shop yet (list and prices of 1 Dec 2026), with
 * the photos from Yamaha's own pages. Stock 0, available on order.
 *
 *   wp eval-file wp-content/themes/yamaha-audio/tools/pro-new-2026-12.php            # shows what it would do
 *   wp eval-file wp-content/themes/yamaha-audio/tools/pro-new-2026-12.php apply      # does it
 *   wp eval-file wp-content/themes/yamaha-audio/tools/pro-new-2026-12.php images     # only fetches missing photos
 *
 * Safe to run again: a product with the same SKU is left as it is (only a missing photo is fetched). A product
 * whose photo could not be fetched stays a draft and is listed at the end.
 * Prices: mean of thomann.ro and soundcreation.ro (list price where one had a promotion), nearest 50 minus 1.
 *
 * @package YamahaAudio
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}
$hx_mode  = isset( $args[0] ) ? (string) $args[0] : 'plan';
$hx_apply = in_array( $hx_mode, array( 'apply', 'images' ), true );
$hx_site  = 'https://europe.yamaha.com';

/* category, name before the model, model, SKU, Yamaha page, word in the photo names, family, colours => [ EAN, price ] */
$hx_rows = array(
	array( "mon", "Monitoare de studio active Yamaha", "HS3", "YAM-HS3", "business/audio/products/speakers/hs-series/", "hs34thum", "hs", array( "BK" => array( "4957812689908", 999 ), "WH" => array( "4957812690027", 999 ) ) ),
	array( "mon", "Monitoare de studio active Yamaha", "HS4", "YAM-HS4", "business/audio/products/speakers/hs-series/", "hs34thum", "hs", array( "BK" => array( "4957812690065", 1199 ), "WH" => array( "4957812690331", 1199 ) ) ),
	array( "mon", "Subwoofer de studio activ Yamaha", "HS8S", "YAM-HS8S", "business/audio/products/speakers/hs-series/", "hs8s", "hs8s", array( "" => array( "4957812533157", 2749 ) ) ),
	array( "mon", "Monitor activ Yamaha", "MS101-4", "YAM-MS101-4", "business/audio/products/speakers/ms101-4/", "ms1014", "ms101", array( "" => array( "4957812671552", 899 ) ) ),
	array( "mix", "Mixer Yamaha", "MG06", "YAM-MG06", "business/audio/products/mixers/mg/", "mg06", "mg", array( "" => array( "4957812542791", 749 ) ) ),
	array( "mix", "Mixer Yamaha", "MG10", "YAM-MG10", "business/audio/products/mixers/mg/", "mg10", "mg", array( "" => array( "4957812547963", 1049 ) ) ),
	array( "mix", "Mixer Yamaha", "MG10XU", "YAM-MG10XU", "business/audio/products/mixers/mg/", "mg10xu", "mg", array( "" => array( "4957812547888", 1399 ) ) ),
	array( "mix", "Mixer Yamaha", "MG12", "YAM-MG12", "business/audio/products/mixers/mg/", "mg12", "mg", array( "" => array( "4957812553940", 1849 ) ) ),
	array( "mix", "Mixer Yamaha", "MG12X", "YAM-MG12X", "business/audio/products/mixers/mg/", "mg12x", "mg", array( "" => array( "4957812679831", 1949 ) ) ),
	array( "mix", "Mixer Yamaha", "MG12XU", "YAM-MG12XU", "business/audio/products/mixers/mg/", "mg12xu", "mg", array( "" => array( "4957812553865", 2049 ) ) ),
	array( "mix", "Mixer Yamaha", "MG16", "YAM-MG16", "business/audio/products/mixers/mg/", "mg16", "mg", array( "" => array( "4957812556323", 2599 ) ) ),
	array( "mix", "Mixer Yamaha", "MG16X", "YAM-MG16X", "business/audio/products/mixers/mg/", "mg16x", "mg", array( "" => array( "4957812679763", 2799 ) ) ),
	array( "mix", "Mixer Yamaha", "MG16XU", "YAM-MG16XU", "business/audio/products/mixers/mg/", "mg16xu", "mg", array( "" => array( "4957812556255", 2849 ) ) ),
	array( "mix", "Mixer Yamaha", "MG20", "YAM-MG20", "business/audio/products/mixers/mg/", "mg20", "mg", array( "" => array( "4957812557542", 3799 ) ) ),
	array( "mix", "Mixer Yamaha", "MG20XU", "YAM-MG20XU", "business/audio/products/mixers/mg/", "mg20xu", "mg", array( "" => array( "4957812557481", 4299 ) ) ),
	array( "mix", "Mixer Yamaha", "MGP32X", "YAM-MGP32X", "business/audio/products/mixers/mgp/", "mgp32x", "mgp", array( "" => array( "4957812529419", 8199 ) ) ),
	array( "mix", "Mixer digital Yamaha", "MGX12", "YAM-MGX12", "business/audio/products/mixers/mgx/mgx12/", "mgx12", "mgx", array( "BK" => array( "", 3249 ), "WH" => array( "", 3099 ) ) ),
	array( "mix", "Mixer digital Yamaha", "MGX12V", "YAM-MGX12V", "business/audio/products/mixers/mgx/mgx12v/", "mgx12v", "mgx", array( "BK" => array( "", 4799 ), "WH" => array( "", 4799 ) ) ),
	array( "mix", "Mixer digital Yamaha", "MGX16", "YAM-MGX16", "business/audio/products/mixers/mgx/mgx16/", "mgx16", "mgx", array( "BK" => array( "", 4549 ), "WH" => array( "", 4799 ) ) ),
	array( "mix", "Mixer digital Yamaha", "MGX16V", "YAM-MGX16V", "business/audio/products/mixers/mgx/mgx16v/", "mgx16v", "mgx", array( "BK" => array( "", 5299 ), "WH" => array( "", 5599 ) ) ),
	array( "mix", "Mixer digital Yamaha", "DM3S", "YAM-DM3S", "business/audio/products/mixers/dm3/", "dm3standard", "dm3", array( "" => array( "4957812669450", 8399 ) ) ),
	array( "mix", "Mixer digital Yamaha", "DM3", "YAM-DM3", "business/audio/products/mixers/dm3/", "dm3", "dm3", array( "" => array( "4957812669542", 10199 ) ) ),
	array( "mix", "Mixer digital Yamaha", "TF1", "YAM-TF1", "audio/portable-pa/products/mixers/tf/", "tf1", "tf", array( "" => array( "4957812560382", 18199 ) ) ),
	array( "mix", "Mixer digital Yamaha", "TF3", "YAM-TF3", "audio/portable-pa/products/mixers/tf/", "tf3", "tf", array( "" => array( "4957812560313", 21699 ) ) ),
	array( "mix", "Mixer digital Yamaha", "TF5", "YAM-TF5", "audio/portable-pa/products/mixers/tf/", "tf5", "tf", array( "" => array( "4957812560238", 21949 ) ) ),
	array( "mix", "Mixer digital rack Yamaha", "TF-RACK", "YAM-TF-RACK", "business/audio/products/mixers/tf-rack/", "tfrack", "tf", array( "" => array( "4957812604321", 15199 ) ) ),
	array( "mix", "Mixer amplificat Yamaha", "EMX5", "YAM-EMX5", "business/audio/products/mixers/emx7-emx5/", "emx5", "emx", array( "" => array( "4957812351676", 4099 ) ) ),
	array( "mix", "Mixer amplificat Yamaha", "EMX7", "YAM-EMX7", "business/audio/products/mixers/emx7-emx5/", "emx7", "emx", array( "" => array( "4957812601139", 5249 ) ) ),
	array( "if", "Mixer de streaming Yamaha", "AG03 mk2", "YAM-AG03MK2", "business/audio/products/mixers/ag/ag03mk2/", "ag03mk2", "ag", array( "BK" => array( "4957812677332", 899 ), "WH" => array( "4957812677318", 949 ) ) ),
	array( "if", "Mixer de streaming Yamaha", "AG06 mk2", "YAM-AG06MK2", "business/audio/products/mixers/ag/ag06mk2/", "ag06mk2", "ag", array( "BK" => array( "4957812677370", 1099 ), "WH" => array( "4957812677356", 1099 ) ) ),
	array( "if", "Mixer de streaming Yamaha", "AG08", "YAM-AG08", "business/audio/products/mixers/ag/ag08/", "ag08", "ag", array( "BK" => array( "4957812682930", 2399 ), "WH" => array( "4957812682794", 2399 ) ) ),
	array( "if", "Microfon USB de streaming Yamaha", "AG01", "YAM-AG01", "business/audio/products/mixers/ag/ag01/", "ag01", "ag01", array( "BK" => array( "4957812677479", 1299 ), "WH" => array( "4957812677455", 999 ) ) ),
	array( "if", "Interfață audio USB Yamaha", "URX22", "YAM-URX22", "audio/music-audio-production/products/interfaces/urx/urx22/", "urx22", "urx", array( "BK" => array( "", 1999 ), "WH" => array( "", 1899 ) ) ),
	array( "if", "Interfață audio USB Yamaha", "URX22C", "YAM-URX22C", "audio/music-audio-production/products/interfaces/urx-c/urx22c/", "urx22c", "urxc", array( "" => array( "4957812716260", 949 ) ) ),
	array( "if", "Interfață audio USB Yamaha", "URX44", "YAM-URX44", "audio/music-audio-production/products/interfaces/urx/urx44/", "urx44", "urx", array( "BK" => array( "", 2549 ), "WH" => array( "", 2349 ) ) ),
	array( "if", "Interfață audio USB Yamaha", "URX44C", "YAM-URX44C", "audio/music-audio-production/products/interfaces/urx-c/urx44c/", "urx44c", "urxc", array( "" => array( "4957812716307", 1699 ) ) ),
	array( "if", "Interfață audio USB Yamaha", "URX44V", "YAM-URX44V", "audio/music-audio-production/products/interfaces/urx/urx44v/", "urx44v", "urx", array( "BK" => array( "", 3849 ), "WH" => array( "", 4099 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DBR10", "YAM-DBR10", "business/audio/products/speakers/dbr/", "dbr10", "dbr", array( "" => array( "4957812559690", 2149 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DBR12", "YAM-DBR12", "business/audio/products/speakers/dbr/", "dbr12", "dbr", array( "" => array( "4957812559614", 2499 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DBR15", "YAM-DBR15", "business/audio/products/speakers/dbr/", "dbr15", "dbr", array( "" => array( "4957812559539", 2999 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DHR10", "YAM-DHR10", "business/audio/products/speakers/dhr/", "dhr10", "dhr", array( "" => array( "4957812662178", 2799 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DHR12M", "YAM-DHR12M", "business/audio/products/speakers/dhr/", "dhr12m", "dhr", array( "" => array( "4957812661911", 3349 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DHR15", "YAM-DHR15", "business/audio/products/speakers/dhr/", "dhr15", "dhr", array( "" => array( "4957812662000", 4199 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DXR10 mkIII", "YAM-DXR10MKIII", "business/audio/products/speakers/dxr-mk3/", "dxr10", "dxr", array( "" => array( "", 4749 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DXR12 mkIII", "YAM-DXR12MKIII", "business/audio/products/speakers/dxr-mk3/", "dxr12", "dxr", array( "" => array( "", 4949 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DXR15 mkIII", "YAM-DXR15MKIII", "business/audio/products/speakers/dxr-mk3/", "dxr15", "dxr", array( "" => array( "", 5549 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DZR10", "YAM-DZR10", "business/audio/products/speakers/dzr/", "dzr10", "dzr", array( "" => array( "4957812623674", 6099 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DZR12", "YAM-DZR12", "business/audio/products/speakers/dzr/", "dzr12", "dzr", array( "" => array( "4957812623582", 7699 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DZR15", "YAM-DZR15", "business/audio/products/speakers/dzr/", "dzr15", "dzr", array( "" => array( "4957812623520", 8199 ) ) ),
	array( "spk", "Boxă activă Yamaha", "DZR315", "YAM-DZR315", "business/audio/products/speakers/dzr/", "dzr315", "dzr", array( "" => array( "4957812623469", 9799 ) ) ),
	array( "spk", "Boxă pasivă Yamaha", "CBR10", "YAM-CBR10", "business/audio/products/speakers/cbr/", "cbr10", "cbr", array( "" => array( "4957812574556", 1949 ) ) ),
	array( "spk", "Boxă pasivă Yamaha", "CBR12", "YAM-CBR12", "business/audio/products/speakers/cbr/", "cbr12", "cbr", array( "" => array( "4957812574549", 2099 ) ) ),
	array( "spk", "Boxă pasivă Yamaha", "CBR15", "YAM-CBR15", "business/audio/products/speakers/cbr/", "cbr15", "cbr", array( "" => array( "4957812574532", 2449 ) ) ),
	array( "spk", "Boxă pasivă Yamaha", "CHR10", "YAM-CHR10", "business/audio/products/speakers/chr/", "chr10", "chr", array( "" => array( "4957812661935", 2099 ) ) ),
	array( "spk", "Boxă pasivă Yamaha", "CHR12M", "YAM-CHR12M", "business/audio/products/speakers/chr/", "chr12m", "chr", array( "" => array( "4957812661928", 2549 ) ) ),
	array( "spk", "Boxă pasivă Yamaha", "CHR15", "YAM-CHR15", "business/audio/products/speakers/chr/", "chr15", "chr", array( "" => array( "4957812661904", 2999 ) ) ),
	array( "spk", "Boxă pasivă Yamaha", "CXR10 mkIII", "YAM-CXR10MKIII", "business/audio/products/speakers/cxr-mk3/", "cxr10", "cxr", array( "" => array( "", 3299 ) ) ),
	array( "spk", "Boxă pasivă Yamaha", "CXR12 mkIII", "YAM-CXR12MKIII", "business/audio/products/speakers/cxr-mk3/", "cxr12", "cxr", array( "" => array( "", 3149 ) ) ),
	array( "spk", "Boxă pasivă Yamaha", "CXR15 mkIII", "YAM-CXR15MKIII", "business/audio/products/speakers/cxr-mk3/", "cxr15", "cxr", array( "" => array( "", 3549 ) ) ),
	array( "spk", "Subwoofer activ Yamaha", "DXS12 mkIII", "YAM-DXS12MKIII", "business/audio/products/speakers/dxs-mk3/", "dxs12", "dxs", array( "" => array( "", 7349 ) ) ),
	array( "spk", "Subwoofer activ Yamaha", "DXS15 mkIII", "YAM-DXS15MKIII", "business/audio/products/speakers/dxs-mk3/", "dxs15", "dxs", array( "" => array( "", 7149 ) ) ),
	array( "spk", "Subwoofer activ Yamaha", "DXS18 mkIII", "YAM-DXS18MKIII", "business/audio/products/speakers/dxs-mk3/", "dxs18", "dxs", array( "" => array( "", 9949 ) ) ),
	array( "spk", "Subwoofer activ Yamaha", "DXS15XLF", "YAM-DXS15XLF", "business/audio/products/speakers/dxs-xlf/", "dxs15xlf", "sub", array( "" => array( "4957812623810", 9649 ) ) ),
	array( "spk", "Subwoofer activ Yamaha", "DXS18XLF", "YAM-DXS18XLF", "business/audio/products/speakers/dxs-xlf/", "dxs18xlf", "sub", array( "" => array( "4957812623742", 9399 ) ) ),
	array( "spk", "Subwoofer pasiv Yamaha", "CXS12 mkIII", "YAM-CXS12MKIII", "business/audio/products/speakers/cxs-mk3/", "cxs12", "cxs", array( "" => array( "", 4549 ) ) ),
	array( "spk", "Subwoofer pasiv Yamaha", "CXS15 mkIII", "YAM-CXS15MKIII", "business/audio/products/speakers/cxs-mk3/", "cxs15", "cxs", array( "" => array( "", 5049 ) ) ),
	array( "spk", "Subwoofer pasiv Yamaha", "CXS18 mkIII", "YAM-CXS18MKIII", "business/audio/products/speakers/cxs-mk3/", "cxs18", "cxs", array( "" => array( "", 6749 ) ) ),
	array( "spk", "Subwoofer pasiv Yamaha", "CXS18XLF", "YAM-CXS18XLF", "business/audio/products/speakers/cxs-xlf/", "cxs18xlf", "sub", array( "" => array( "", 5799 ) ) ),
	array( "amp", "Amplificator de putere Yamaha", "PX5", "YAM-PX5", "business/audio/products/power-amplifiers/px-series/", "px5", "px", array( "" => array( "4957812587259", 4299 ) ) ),
	array( "amp", "Amplificator de putere Yamaha", "PX8", "YAM-PX8", "business/audio/products/power-amplifiers/px-series/", "px8", "px", array( "" => array( "4957812587174", 5199 ) ) ),
	array( "amp", "Amplificator de putere Yamaha", "PX10", "YAM-PX10", "business/audio/products/power-amplifiers/px-series/", "px10", "px", array( "" => array( "4957812490153", 6299 ) ) ),
	array( "pa", "Sistem PA portabil Yamaha", "STAGEPAS 100BTR", "YAM-STAGEPAS-100BTR", "business/audio/products/portable-pa-systems/stagepas-100/", "stagepas100btrmkii", "sp100", array( "" => array( "", 1749 ) ) ),
	array( "pa", "Sistem PA portabil Yamaha", "STAGEPAS 200", "YAM-STAGEPAS-200", "business/audio/products/portable-pa-systems/stagepas-200/", "stagepas200", "sp200", array( "" => array( "4957812678773", 2699 ) ) ),
	array( "pa", "Sistem PA portabil Yamaha", "STAGEPAS 200BTR", "YAM-STAGEPAS-200BTR", "business/audio/products/portable-pa-systems/stagepas-200/", "stagepas200btr", "sp200", array( "" => array( "4957812678674", 3399 ) ) ),
	array( "pa", "Sistem PA coloană Yamaha", "DXL1K", "YAM-DXL1K", "business/audio/products/speakers/dxl1k/", "dxl1k", "dxl1k", array( "" => array( "", 5099 ) ) ),
	array( "hp", "Căști Yamaha", "HPH-50", "YAM-HPH-50", "audio/headphones/products/headphones/hph-50/", "hph50", "hph", array( "BK" => array( "4957812586672", 199 ), "WH" => array( "4957812586689", 199 ) ) ),
	array( "hp", "Căști Yamaha", "HPH-100", "YAM-HPH-100", "audio/headphones/products/headphones/hph-100/", "hph100", "hph", array( "BK" => array( "4957812582148", 299 ), "WH" => array( "4957812582155", 299 ) ) ),
);

$hx_cats = array(
	'mon' => array( 'Monitoare de studio', 'monitoare-de-studio' ),
	'hp'  => array( 'Căști monitor', 'casti-monitor' ),
	'mix' => array( 'Mixere', 'mixere' ),
	'pa'  => array( 'Sisteme PA', 'sisteme-pa' ),
	'amp' => array( 'Amplificatoare de putere', 'amplificatoare-de-putere' ),
	'if'  => array( 'Interfețe și streaming', 'interfete-si-streaming' ),
	'spk' => array( 'Boxe PA și subwoofere', 'boxe-pa-si-subwoofere' ),
);
$hx_colors = array( 'BK' => 'Negru', 'WH' => 'Alb' );

/** A short text per family; {N} = driver size in inches, {M} = model. */
$hx_text = array(
	'hs'    => 'Pereche de monitoare de studio active, compacte, din seria HS – pentru birou, home studio și editare video. Amplificare integrată, intrări XLR/TRS combo, RCA și mini-jack, plus controale de ton pentru adaptarea la cameră.',
	'hs8s'  => 'Subwoofer de studio activ cu difuzor de 8" și amplificator de 150 W, gândit pentru monitoarele din seria HS. Filtre low-cut și high-cut reglabile și comutator de fază.',
	'ms101' => 'Monitor activ compact, cu difuzor de 4" și intrări de microfon și linie – pentru monitorizare personală, claviaturi sau prezentări.',
	'mg'    => 'Mixer analogic din seria MG, cu {C} canale, preamplificatoare D-PRE și carcasă metalică. Modelele X au efecte digitale SPX, iar modelele XU adaugă interfață audio USB.',
	'mgp'   => 'Mixer analogic premium cu 32 de canale, preamplificatoare D-PRE, efecte REV-X și SPX și procesare digitală pe canalele stereo.',
	'mgx'   => 'Mixer digital compact din seria MGX, cu ecran tactil, procesare și efecte pe fiecare canal și înregistrare prin USB. Variantele V sunt gândite pentru streaming cu video.',
	'dm3'   => 'Mixer digital compact cu 16 intrări de microfon/linie, ecran tactil de 9" și procesare la 96 kHz. DM3 are rețea audio Dante; DM3S (Standard) este varianta fără Dante.',
	'tf'    => 'Consolă digitală din seria TF, cu interfață tactilă TouchFlow, preamplificatoare D-PRE cu memorare a setărilor și control din aplicații pentru tabletă și telefon.',
	'emx'   => 'Mixer amplificat cu 12 intrări, efecte SPX, egalizor grafic și suprimare automată a microfoniei. EMX5: 2 × 630 W, EMX7: 2 × 710 W.',
	'ag'    => 'Mixer pentru live streaming cu interfață audio USB, funcție loopback, efecte DSP și conexiune pentru smartphone.',
	'ag01'  => 'Microfon USB cu condensator pentru streaming, cu mixer integrat, funcție loopback și efecte DSP.',
	'urx'   => 'Interfață audio USB din seria URX, pentru producție muzicală și streaming, cu preamplificatoare de microfon și procesare DSP integrată.',
	'urxc'  => 'Interfață audio USB-C compactă pentru înregistrare și producție muzicală, cu preamplificatoare de microfon și procesare DSP integrată.',
	'dbr'   => 'Boxă activă din seria DBR, cu difuzor de {N}" pe 2 căi, amplificare în clasă D, procesare DSP FIR-X și mixer integrat cu 2 canale. Poate fi folosită și ca monitor de scenă.',
	'dhr'   => 'Boxă activă din seria DHR, cu difuzor de {N}" pe 2 căi, incintă din lemn, amplificare în clasă D și procesare DSP FIR-X.',
	'dxr'   => 'Boxă activă din seria DXR mkIII, cu difuzor de {N}" pe 2 căi, pentru sonorizări live și instalații.',
	'dzr'   => 'Boxă activă profesională din seria DZR, cu difuzor de {N}", amplificare de 2000 W și procesare DSP la 96 kHz.',
	'cbr'   => 'Boxă pasivă din seria CBR, cu difuzor de {N}" pe 2 căi – ușoară și utilizabilă și ca monitor de scenă.',
	'chr'   => 'Boxă pasivă din seria CHR, cu difuzor de {N}" pe 2 căi și incintă din lemn.',
	'cxr'   => 'Boxă pasivă din seria CXR mkIII, cu difuzor de {N}" pe 2 căi.',
	'dxs'   => 'Subwoofer activ din seria DXS mkIII, cu difuzor de {N}".',
	'cxs'   => 'Subwoofer pasiv din seria CXS mkIII, cu difuzor de {N}".',
	'sub'   => 'Subwoofer din seria XLF, cu difuzor de {N}" și extensie în frecvențele foarte joase.',
	'px'    => 'Amplificator de putere în clasă D din seria PX, cu DSP integrat (crossover, filtre, limitator) și afișaj LCD.',
	'sp100' => 'Sistem PA portabil compact, cu Bluetooth și acumulator încorporat.',
	'sp200' => 'Sistem PA portabil cu mixer digital cu 5 canale și Bluetooth; varianta BTR are și acumulator.',
	'dxl1k' => 'Sistem PA tip coloană: subwoofer de 12" și difuzoare de înalte dispuse în linie, cu procesare DSP.',
	'hph'   => 'Căști închise, supra-auriculare, pentru instrumente digitale, studiu și ascultare de zi cu zi.',
);
$hx_extra = array(
	'DHR12M' => ' DHR12M este un monitor de scenă coaxial.',
	'CHR12M' => ' CHR12M este un monitor de scenă coaxial.',
	'DZR315' => ' Model pe 3 căi.',
	'AG08'   => ' Model cu 8 canale, pad-uri de sunete și schimbător de voce.',
	'TF1'    => ' TF1: 16 intrări de microfon/linie.',
	'TF3'    => ' TF3: 24 de intrări de microfon/linie.',
	'TF5'    => ' TF5: 32 de intrări de microfon/linie.',
	'TF-RACK' => ' Variantă de rack, cu 16 intrări de microfon/linie.',
);

$hx_term = static function ( $name, $slug, $parent ) use ( $hx_apply ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $t ) {
		return (int) $t->term_id;
	}
	if ( ! $hx_apply ) {
		return 0;
	}
	$r = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug, 'parent' => (int) $parent ) );
	return is_wp_error( $r ) ? 0 : (int) $r['term_id'];
};
$hx_sideload = static function ( $url, $post_id, $title ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$tmp = download_url( $url, 60 );
	if ( is_wp_error( $tmp ) ) {
		return 0;
	}
	$name = sanitize_file_name( 'yamaha-' . preg_replace( '/_tcm[\d-]+/', '', basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) );
	$id   = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $tmp ), $post_id, $title );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return (int) $id;
};
/** Photo files named on a Yamaha page (cached per page). */
$hx_page = static function ( $path ) use ( $hx_site ) {
	static $cache = array();
	if ( isset( $cache[ $path ] ) ) {
		return $cache[ $path ];
	}
	$res  = wp_remote_get( $hx_site . '/en/' . $path, array( 'timeout' => 40, 'user-agent' => 'Mozilla/5.0 (compatible; yamaha-audio.ro product import)' ) );
	$html = is_wp_error( $res ) ? '' : (string) wp_remote_retrieve_body( $res );
	preg_match_all( '#/en/files/[A-Za-z0-9_\-.%]+\.(?:jpg|jpeg)#', $html, $m );
	$cache[ $path ] = array_values( array_unique( $m[0] ) );
	return $cache[ $path ];
};
/** The photos of one model (and colour: true = white, false = not white, null = any), best view first. */
$hx_pick = static function ( array $files, $token, $white ) {
	$after = '(mk|d(?=front|angle|rear|side|top)|front|angle|rear|side|top|qtr|over|bottom|black|white|w(?=front|angle|top|rear|side)|\d{3,4}x|$)';
	$out   = array();
	foreach ( $files as $f ) {
		$n = preg_replace( '/[^a-z0-9]/', '', strtolower( preg_replace( '/_tcm.*$/', '', basename( $f ) ) ) );
		if ( ! preg_match( '/' . preg_quote( $token, '/' ) . $after . '/', $n ) || preg_match( '/(icon|logo|banner|ogp|feature|scene|award|bnr|diagram|chart|dimension|spcvr|cover)/', $n ) ) {
			continue;
		}
		$is_white = (bool) preg_match( '/' . preg_quote( $token, '/' ) . 'w(front|angle|top|rear|side)|white/', $n );
		if ( null !== $white && $white !== $is_white ) {
			continue;
		}
		if ( preg_match( '/(rear|bottom|side)/', $n ) ) {
			continue;
		}
		$score = preg_match( '/front/', $n ) ? 0 : ( preg_match( '/(angle|qtr)/', $n ) ? 1 : ( preg_match( '/(top|over)/', $n ) ? 2 : 3 ) );
		$out[] = array( $score, $f );
	}
	usort( $out, static function ( $a, $b ) {
		return $a[0] <=> $b[0];
	} );
	return array_slice( array_column( $out, 1 ), 0, 3 );
};

$hx_color_tax = '';
foreach ( wc_get_attribute_taxonomies() as $tax ) {
	if ( preg_match( '/^culoare$/iu', trim( $tax->attribute_label ) ) || 'culoare' === $tax->attribute_name ) {
		$hx_color_tax = wc_attribute_taxonomy_name( $tax->attribute_name );
		break;
	}
}
$hx_parent = $hx_term( 'Pro Audio', 'pro-audio', 0 );
$hx_added  = 0;
$hx_drafts = array();

foreach ( $hx_rows as $row ) {
	list( $cat, $prefix, $model, $sku, $path, $token, $family, $variants ) = $row;
	$name     = $prefix . ' ' . $model . ( in_array( $model, array( 'HS3', 'HS4' ), true ) ? ' (pereche)' : '' );
	$variable = count( $variants ) > 1;
	$first    = reset( $variants );
	$exists   = wc_get_product_id_by_sku( $sku ) ?: ( $variable ? wp_get_post_parent_id( wc_get_product_id_by_sku( $sku . '-BK' ) ) : 0 );
	$files    = ( $hx_apply || 'plan' === $hx_mode ) ? $hx_page( $path ) : array();

	if ( $exists && 'images' !== $hx_mode ) {
		WP_CLI::log( "already here: $name (#$exists)" );
		continue;
	}
	if ( ! $exists && 'images' === $hx_mode ) {
		continue;
	}
	$photos = $variable ? $hx_pick( $files, $token, false ) : $hx_pick( $files, $token, null );
	if ( ! $photos && $variable ) {
		$photos = $hx_pick( $files, $token, null );
	}
	if ( ! $photos && 'x' === substr( $token, -1 ) ) {
		$photos = $hx_pick( $files, $token . 'u', null ); // the X model looks like its XU sibling.
	}
	WP_CLI::log( sprintf( '%s %s | %s | %s | %s lei | %d photos', 'plan' === $hx_mode ? 'plan' : 'ADD ', $name, $sku . ( $variable ? ' (' . implode( '/', array_keys( $variants ) ) . ')' : '' ), $hx_cats[ $cat ][0], $first[1], count( $photos ) ) );
	if ( ! $hx_apply ) {
		continue;
	}

	if ( $exists ) {
		$product = wc_get_product( $exists );
		if ( ! $product || $product->get_image_id() ) {
			continue;
		}
		$id = $exists;
	} else {
		$size = preg_match( '/(\d{2})(?!\d)/', preg_replace( '/^[A-Z]+3(?=15)/', '', $model ), $mm ) ? $mm[1] : '';
		$chan = preg_match( '/^MG(\d{2})/', $model, $cc ) ? (int) $cc[1] : '';
		$text = strtr( $hx_text[ $family ], array( '{N}' => $size, '{C}' => $chan, '{M}' => $model ) ) . ( $hx_extra[ $model ] ?? '' );
		$product = $variable ? new WC_Product_Variable() : new WC_Product_Simple();
		$product->set_name( $name );
		$product->set_status( 'draft' );
		$product->set_category_ids( array_filter( array( $hx_term( $hx_cats[ $cat ][0], $hx_cats[ $cat ][1], $hx_parent ) ) ) );
		$product->set_short_description( $text );
		$product->set_description( '<p>' . esc_html( $text ) . '</p><p>Produs disponibil la comandă. Pentru specificații complete și termen de livrare, scrie-ne sau sună-ne.</p>' );
		$product->set_reviews_allowed( true );
		if ( ! $variable ) {
			$product->set_sku( $sku );
			$product->set_regular_price( (string) $first[1] );
			$product->set_manage_stock( true );
			$product->set_stock_quantity( 0 );
			$product->set_backorders( 'notify' );
			if ( $first[0] ) {
				try {
					$product->set_global_unique_id( $first[0] );
				} catch ( Exception $e ) {
					WP_CLI::log( "  EAN not set for $sku: " . $e->getMessage() );
				}
			}
		}
		$id = $product->save();
		update_post_meta( $id, '_hx_pro_source_url', esc_url_raw( $hx_site . '/en/' . $path ) );
	}

	$ids = array();
	foreach ( $photos as $f ) {
		$aid = $hx_sideload( $hx_site . $f, $id, $name );
		if ( $aid ) {
			$ids[] = $aid;
		}
	}
	$product = wc_get_product( $id );
	if ( $ids ) {
		$product->set_image_id( $ids[0] );
		$product->set_gallery_image_ids( array_slice( $ids, 1 ) );
	}

	if ( $variable && ! $exists ) {
		$attr  = new WC_Product_Attribute();
		$terms = array();
		foreach ( array_keys( $variants ) as $code ) {
			$label = $hx_colors[ $code ];
			if ( $hx_color_tax ) {
				$t = get_term_by( 'name', $label, $hx_color_tax );
				if ( ! $t ) {
					$r = wp_insert_term( $label, $hx_color_tax );
					$t = is_wp_error( $r ) ? null : get_term( $r['term_id'], $hx_color_tax );
				}
				$terms[ $code ] = $t;
			}
		}
		if ( $hx_color_tax ) {
			$attr->set_id( wc_attribute_taxonomy_id_by_name( $hx_color_tax ) );
			$attr->set_name( $hx_color_tax );
			$attr->set_options( array_map( static function ( $t ) {
				return (int) $t->term_id;
			}, array_values( array_filter( $terms ) ) ) );
		} else {
			$attr->set_name( 'Culoare' );
			$attr->set_options( array_values( array_intersect_key( $hx_colors, $variants ) ) );
		}
		$attr->set_visible( true );
		$attr->set_variation( true );
		$product->set_attributes( array( $attr ) );
		$product->save();
		foreach ( $variants as $code => $v ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $id );
			$variation->set_attributes( array( $hx_color_tax ?: 'culoare' => $hx_color_tax && ! empty( $terms[ $code ] ) ? $terms[ $code ]->slug : $hx_colors[ $code ] ) );
			$variation->set_sku( $sku . '-' . $code );
			$variation->set_regular_price( (string) $v[1] );
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( 0 );
			$variation->set_backorders( 'notify' );
			if ( $v[0] ) {
				try {
					$variation->set_global_unique_id( $v[0] );
				} catch ( Exception $e ) {
					WP_CLI::log( "  EAN not set for $sku-$code: " . $e->getMessage() );
				}
			}
			if ( 'WH' === $code ) {
				$wf = $hx_pick( $files, $token, true );
				$wa = $wf ? $hx_sideload( $hx_site . $wf[0], $id, $name . ' ' . $hx_colors[ $code ] ) : 0;
				if ( $wa ) {
					$variation->set_image_id( $wa );
				}
			} elseif ( $ids ) {
				$variation->set_image_id( $ids[0] );
			}
			$variation->save();
		}
		WC_Product_Variable::sync( $id );
		$product = wc_get_product( $id );
	}
	if ( $product->get_image_id() ) {
		$product->set_status( 'publish' );
	} else {
		$hx_drafts[] = $name;
	}
	$product->save();
	++$hx_added;
}

if ( $hx_apply ) {
	wc_delete_product_transients();
	WP_CLI::success( sprintf( '%d products handled.%s', $hx_added, $hx_drafts ? ' Drafts (no photo): ' . implode( ', ', $hx_drafts ) : '' ) );
} else {
	WP_CLI::success( 'Nothing was written. Run again with "apply".' );
}
