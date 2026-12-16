<?php
/**
 * Template Name: Gammes de produits
 *
 * Page « Nos marques » : catalogue des produits, gamme par gamme (menu « Nos marques » et ses ancres).
 * Gammes, textes de présentation (Description de la gamme) et produits : menu « Produits ».
 * Maquette « Web 05 Product only » (décembre 2026) : chaque gamme est découpée en blocs (Savon de ménage : un bloc
 * par couleur ; autres gammes : un bloc). Un bloc montre un produit vedette (le premier qui a une image), les 5 suivants
 * et une carte « N références – Voir tout » qui déplie tous les produits du bloc (assets/js/gammes.js).
 */

get_header();

/**
 * Balise <img> avec ses dimensions réelles (image de la médiathèque ou image d'origine du thème), '' sans image.
 */
$vao_img_tag = function ( $post, $size, $alt ) {
	$width  = 0;
	$height = 0;
	if ( has_post_thumbnail( $post ) ) {
		$data = wp_get_attachment_image_src( get_post_thumbnail_id( $post ), $size );
		if ( ! $data ) {
			return '';
		}
		list( $src, $width, $height ) = $data;
	} else {
		// Image d'origine : .webp, .png ou .jpg du même nom (même règle que vao_img()) ; aucune = pas d'image.
		$stem = preg_replace( '/\.(png|jpe?g)$/i', '', (string) get_post_meta( $post->ID, '_vao_theme_img', true ) );
		$file = '';
		foreach ( array( '.png', '.jpg', '.webp' ) as $ext ) {
			if ( $stem && is_file( get_template_directory() . '/assets/img/' . $stem . $ext ) ) {
				$file = get_template_directory() . '/assets/img/' . $stem . $ext;
				break;
			}
		}
		if ( ! $file ) {
			return '';
		}
		$data = getimagesize( $file );
		if ( $data ) {
			list( $width, $height ) = $data;
		}
		// Version = date du fichier : une photo remplacée sous le même nom n'est plus resservie depuis le cache.
		$src = add_query_arg( 'v', filemtime( $file ), vao_post_img( $post, $size ) );
	}
	return sprintf(
		'<img src="%s" alt="%s"%s loading="lazy">',
		esc_url( $src ),
		esc_attr( $alt ),
		$width && $height ? sprintf( ' width="%d" height="%d"', (int) $width, (int) $height ) : ''
	);
};

/**
 * Texte de présentation d'une gamme. Formes acceptées :
 * - HTML (<p>, <ul>) : affiché tel quel ;
 * - une ligne par paragraphe, « • » en tête de ligne pour une puce (textes de décembre 2026) ;
 * - texte dont WordPress a retiré les balises (seul <strong> reste quand l'auteur n'a pas le droit unfiltered_html) :
 *   lignes recoupées aux collages (« quotidien :Vao Citron »), les lignes après un « : » deviennent une liste.
 */
$vao_gamme_text = function ( $term ) {
	$raw  = (string) $term->description;
	$text = vao_t( $raw );
	// Traduction rangée sous le texte sans balises <p> : la description peut avoir été enregistrée avec ou sans.
	if ( $text === $raw && vao_is_mg() ) {
		$bare = trim( strip_tags( $raw, '<strong>' ) );
		$text = vao_t( $bare ) !== $bare ? vao_t( $bare ) : $raw;
	}
	if ( ! $text || preg_match( '#<(p|ul|br)\b#i', $text ) ) {
		return $text;
	}
	$lines = array_filter( array_map( 'trim', explode( "\n", $text ) ), 'strlen' );
	$html  = '';
	if ( preg_match( '/^•/mu', $text ) ) {
		$in_list = false;
		foreach ( $lines as $line ) {
			$bullet = 0 === strpos( $line, '•' );
			if ( $bullet !== $in_list ) {
				$html   .= $bullet ? '<ul>' : '</ul>';
				$in_list = $bullet;
			}
			$html .= $bullet ? '<li>' . trim( substr( $line, strlen( '•' ) ) ) . '</li>' : '<p>' . $line . '</p>';
		}
		return $in_list ? $html . '</ul>' : $html;
	}
	if ( 1 === count( $lines ) ) {
		$text  = preg_replace( '#^(\s*<strong>.*?</strong>)\s*(?=\S)#su', "$1\n", $text, 1 );
		$text  = preg_replace( '#(?<=[\p{Ll}.:!?])(?=[\p{Lu}])#u', "\n", $text );
		$lines = array_filter( array_map( 'trim', explode( "\n", $text ) ), 'strlen' );
	}
	$list = false;
	foreach ( $lines as $line ) {
		if ( $list ) {
			$html .= '<li>' . $line . '</li>';
			continue;
		}
		$html .= '<p>' . $line . '</p>';
		if ( ':' === substr( wp_strip_all_tags( $line ), -1 ) ) {
			$list  = true;
			$html .= '<ul>';
		}
	}
	return $list ? $html . '</ul>' : $html;
};

/*
 * Nom d'un produit sur deux niveaux, comme sur la maquette : la marque en petit, la variante en grand
 * (« VAO Line Lavande » → VAO LINE / LAVANDE). Sans marque reconnue, le nom entier est en grand.
 */
$vao_name_parts = function ( $title ) {
	// array( début du nom, petite ligne, partie retirée du grand nom ).
	$brands = array(
		array( 'VAO Antiseptique ', 'VAO Antiseptique', 'VAO Antiseptique ' ),
		array( 'VAO Line ', 'VAO Line', 'VAO Line ' ),
		array( 'VAO Magic ', 'VAO', 'VAO ' ),
		array( 'VAO Lux ', 'VAO', 'VAO ' ),
		array( 'MAX ', 'MAX', 'MAX ' ),
		array( 'Savon de ', 'Savon de', 'Savon de ' ),
	);
	foreach ( $brands as $brand ) {
		if ( 0 === stripos( $title, $brand[0] ) ) {
			return array( $brand[1], substr( $title, strlen( $brand[2] ) ) );
		}
	}
	return array( '', $title );
};

/*
 * Poids et conditionnement. Format court des petites cartes : « 135 g • 36 mx » (maquette) ; le malagasy garde
 * le mot entier (pas d'abréviation validée).
 */
$vao_meta = function ( $product ) {
	$poids = (string) get_post_meta( $product->ID, '_vao_poids', true );
	$cond  = (string) get_post_meta( $product->ID, '_vao_conditionnement', true );
	$short = preg_match( '/(\d+)\s*g\b/i', $poids, $m ) ? $m[1] . ' g' : vao_t( $poids );
	$mx    = vao_t( $cond );
	if ( ! vao_is_mg() ) {
		$mx = str_replace( ' morceaux', ' mx', $mx );
	}
	return array(
		'poids' => $poids ? vao_t( $poids ) : '',
		'cond'  => $cond ? vao_t( $cond ) : '',
		'short' => implode( ' • ', array_filter( array( $poids ? $short : '', $cond ? $mx : '' ) ) ),
	);
};

/*
 * Petite carte produit. $with_id : la carte de la grille complète porte l'id visé par la recherche du site
 * (vao_search_catalogue) ; la même carte dans l'aperçu n'en a pas (un id doit être unique).
 */
$vao_card = function ( $product, $with_id ) use ( $vao_img_tag, $vao_name_parts, $vao_meta ) {
	list( $brand, $name ) = $vao_name_parts( trim( get_the_title( $product ) ) );
	$img  = $vao_img_tag( $product, 'medium_large', vao_post_alt( $product ) );
	$meta = $vao_meta( $product );
	?>
	<article class="gcard"<?php echo $with_id ? ' id="produit-' . (int) $product->ID . '"' : ''; ?>>
		<div class="gcard-thumb">
			<?php echo $img ? $img : '<span class="gthumb-empty" aria-hidden="true">VAO</span>'; // Balise construite et échappée par $vao_img_tag. ?>
		</div>
		<h4 class="gcard-name">
			<?php if ( $brand ) : ?>
				<span class="gcard-brand"><?php echo esc_html( $brand ); ?></span>
			<?php endif; ?>
			<?php echo esc_html( $name ); ?>
		</h4>
		<?php if ( $meta['short'] ) : ?>
			<p class="gcard-meta"><?php echo esc_html( $meta['short'] ); ?></p>
		<?php endif; ?>
	</article>
	<?php
};

/*
 * Bloc d'un groupe de produits : vedette + 5 produits + carte « Voir tout », puis la grille complète repliée.
 */
$vao_block = function ( $key, $label, $more_label, $products ) use ( $vao_img_tag, $vao_name_parts, $vao_meta, $vao_card ) {
	$feature = $products[0];
	foreach ( $products as $product ) {
		if ( $vao_img_tag( $product, 'large', '' ) ) {
			$feature = $product;
			break;
		}
	}
	$others = array_values(
		array_filter(
			$products,
			function ( $product ) use ( $feature ) {
				return $product->ID !== $feature->ID;
			}
		)
	);
	list( $brand, $name ) = $vao_name_parts( trim( get_the_title( $feature ) ) );
	$img     = $vao_img_tag( $feature, 'large', vao_post_alt( $feature ) );
	$meta    = $vao_meta( $feature );
	$all_id  = 'tout-' . $key;
	$count   = count( $products );
	?>
	<div class="gblock gblock--<?php echo esc_attr( $key ); ?>" id="bloc-<?php echo esc_attr( $key ); ?>">
		<div class="gblock-summary">
			<article class="gfeat">
				<h3 class="gfeat-label"><?php echo esc_html( $label ); ?></h3>
				<div class="gfeat-thumb">
					<?php echo $img ? $img : '<span class="gthumb-empty" aria-hidden="true">VAO</span>'; // Balise échappée par $vao_img_tag. ?>
				</div>
				<div class="gfeat-info">
					<p class="gfeat-name">
						<?php if ( $brand ) : ?>
							<span class="gfeat-brand"><?php echo esc_html( $brand ); ?></span>
						<?php endif; ?>
						<?php echo esc_html( $name ); ?>
					</p>
					<p class="gfeat-meta">
						<?php if ( $meta['poids'] ) : ?>
							<span><?php echo esc_html( $meta['poids'] ); ?></span>
						<?php endif; ?>
						<?php if ( $meta['cond'] ) : ?>
							<strong><?php echo esc_html( $meta['cond'] ); ?></strong>
						<?php endif; ?>
					</p>
				</div>
			</article>
			<div class="gmini-grid">
				<?php
				foreach ( array_slice( $others, 0, 5 ) as $product ) {
					$vao_card( $product, false );
				}
				?>
				<button type="button" class="gmore" aria-expanded="false" aria-controls="<?php echo esc_attr( $all_id ); ?>">
					<span class="gmore-num"><?php echo (int) $count; ?></span>
					<span class="gmore-ref"><?php vao_e( 'références' ); ?></span>
					<span class="gmore-label"><?php echo esc_html( $more_label ); ?></span>
					<span class="gmore-link"><?php vao_e( 'Voir tout' ); ?> <span aria-hidden="true">›</span></span>
				</button>
			</div>
		</div>
		<div class="gblock-all" id="<?php echo esc_attr( $all_id ); ?>" hidden>
			<h3 class="gblock-all-title"><?php echo esc_html( $more_label ); ?> <span>(<?php echo (int) $count; ?>)</span></h3>
			<div class="gall-grid">
				<?php
				foreach ( $products as $product ) {
					$vao_card( $product, true );
				}
				?>
			</div>
			<div class="gless-wrap">
				<button type="button" class="gless" data-target="<?php echo esc_attr( $all_id ); ?>"><span aria-hidden="true">&minus;</span> <?php vao_e( 'Replier' ); ?></button>
			</div>
		</div>
	</div>
	<?php
};

/*
 * Savon de ménage : un bloc par couleur, lue dans le texte alternatif ou le nom du produit (« Savon de ménage
 * Marron U20 ») : aucun champ à remplir dans l'admin. Ordre des blocs = ordre de la maquette ; un produit sans
 * couleur reconnue va dans « Autres ».
 */
$vao_color_gammes = array( 'menage' );
// Libellés en français (« Mavo » affiché « Jaune », demande client) ; traduits en malagasy dans inc/i18n.php et strings/gammes.php.
$vao_colors = array(
	'marron' => array( 'Marron', 'Savon Marron' ),
	'jaune'  => array( 'Jaune', 'Savon Jaune' ),
	'blanc'  => array( 'Blanc', 'Savon Blanc' ),
	'or'     => array( 'Or', 'Savon Or' ),
	'rouge'  => array( 'Rouge', 'Savon Rouge' ),
	'rose'   => array( 'Rose', 'Savon Rose' ),
	'vert'   => array( 'Vert', 'Savon Vert' ),
	'bleu'   => array( 'Bleu', 'Savon Bleu' ),
	'noir'   => array( 'Noir', 'Savon Noir' ),
	'autres' => array( 'Autres', 'Autres savons' ),
);
$vao_by_color = function ( $products ) use ( $vao_colors ) {
	$groups = array_fill_keys( array_keys( $vao_colors ), array() );
	foreach ( $products as $product ) {
		$text  = remove_accents( get_post_meta( $product->ID, '_vao_alt', true ) . ' ' . get_the_title( $product ) );
		// Les anciennes fiches disent « Mavo » (jaune en malagasy) : rangées avec le jaune.
		$text  = preg_replace( '/\bmavo\b/i', 'jaune', $text );
		$color = 'autres';
		foreach ( array_keys( $vao_colors ) as $slug ) {
			// Mot entier : « Or » ne doit pas être trouvé dans « Original ».
			if ( 'autres' !== $slug && preg_match( '/\b' . $slug . '\b/i', $text ) ) {
				$color = $slug;
				break;
			}
		}
		$groups[ $color ][] = $product;
	}
	return array_filter( $groups );
};

// Libellé du bloc unique des autres gammes (maquette) ; sinon le nom de la gamme.
$vao_block_labels = array(
	'savonbar'        => 'Barre',
	'toilette'        => 'Toilette',
	'detergent'       => 'En poudre',
	'detergent-barre' => 'En barre',
);

/*
 * Sections affichées. La maquette regroupe le détergent en barre sous « Détergent », après le bloc de la poudre
 * et son propre texte, alors que le menu garde deux entrées : la gamme rattachée garde son ancre sur son texte.
 */
$vao_merge    = array( 'detergent-barre' => 'detergent' );
$vao_sections = array();
foreach ( vao_gammes() as $vao_gamme ) {
	$vao_products = vao_items(
		'vao_produit',
		array(
			'tax_query' => array(
				array(
					'taxonomy' => 'vao_gamme',
					'terms'    => $vao_gamme->term_id,
				),
			),
		)
	);
	if ( ! $vao_products ) {
		continue;
	}
	$vao_part   = array(
		'term'     => $vao_gamme,
		'products' => $vao_products,
	);
	$vao_parent = isset( $vao_merge[ $vao_gamme->slug ] ) ? $vao_merge[ $vao_gamme->slug ] : '';
	if ( $vao_parent && isset( $vao_sections[ $vao_parent ] ) ) {
		$vao_sections[ $vao_parent ]['parts'][] = $vao_part;
		continue;
	}
	$vao_sections[ $vao_gamme->slug ] = array(
		'term'  => $vao_gamme,
		'parts' => array( $vao_part ),
	);
}
?>

<main class="gammes-page">
	<div class="gammes-inner">
		<h1 class="gammes-title"><?php vao_e( 'NOS GAMMES de PRODUITS' ); ?></h1>

		<?php foreach ( $vao_sections as $vao_section ) : ?>
			<?php $vao_gamme = $vao_section['term']; ?>
			<section class="gamme gamme--<?php echo esc_attr( $vao_gamme->slug ); ?>" id="<?php echo esc_attr( $vao_gamme->slug ); ?>">
				<h2 class="gamme-title"><?php vao_e( count( $vao_section['parts'] ) > 1 ? 'Détergent' : $vao_gamme->name ); ?></h2>
				<?php foreach ( $vao_section['parts'] as $vao_i => $vao_part ) : ?>
					<?php
					$vao_term = $vao_part['term'];
					$vao_text = $vao_gamme_text( $vao_term );
					?>
					<?php if ( $vao_i > 0 ) : ?>
						<div class="gamme-text gamme-text--sub" id="<?php echo esc_attr( $vao_term->slug ); ?>">
							<p class="gamme-sub-title"><strong><?php echo esc_html( sprintf( vao_t( 'Et nos %s' ), vao_t( $vao_term->name ) ) ); ?></strong></p>
							<?php echo wp_kses_post( $vao_text ); ?>
						</div>
					<?php elseif ( $vao_text ) : ?>
						<div class="gamme-text"><?php echo wp_kses_post( $vao_text ); ?></div>
					<?php endif; ?>

					<?php
					if ( in_array( $vao_term->slug, $vao_color_gammes, true ) ) {
						foreach ( $vao_by_color( $vao_part['products'] ) as $vao_color => $vao_color_products ) {
							$vao_block( $vao_term->slug . '-' . $vao_color, vao_t( $vao_colors[ $vao_color ][0] ), vao_t( $vao_colors[ $vao_color ][1] ), $vao_color_products );
						}
					} else {
						$vao_label = isset( $vao_block_labels[ $vao_term->slug ] ) ? $vao_block_labels[ $vao_term->slug ] : $vao_term->name;
						$vao_block( $vao_term->slug, vao_t( $vao_label ), vao_t( $vao_term->name ), $vao_part['products'] );
					}
					?>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>
	</div>
</main>

<?php
get_template_part( 'template-parts/brand-strip', null, array( 'muted' => true ) );
get_footer();
