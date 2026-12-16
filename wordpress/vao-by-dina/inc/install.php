<?php
/**
 * Installation : crée les pages, importe le contenu d'origine (produits, témoignages,
 * bannière, logos) et les menus. Le contenu n'est importé qu'une seule fois : ensuite,
 * tout se gère dans l'admin. Pour relancer l'import, supprimer l'option
 * « vao_content_installed » puis réactiver le thème.
 *
 * Les images d'origine restent dans le thème (champ _vao_theme_img) : elles s'affichent
 * tant qu'aucune image n'a été choisie dans la médiathèque.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function vao_install() {
	vao_create_pages();
	if ( ! get_option( 'vao_content_installed' ) ) {
		vao_install_content();
		update_option( 'vao_content_installed', VAO_VERSION );
	}
	vao_upgrade();
	if ( ! get_option( 'vao_content_v7' ) ) {
		vao_install_produits_v7();
	}
	if ( ! get_option( 'vao_content_v11' ) ) {
		vao_install_catalogue_v11();
	}
}
// Uniquement à l'activation réelle : l'aperçu en direct (Personnaliser) ne doit rien modifier sur le site.
add_action( 'after_switch_theme', 'vao_install' );

/**
 * Mise à jour du contenu pour un site déjà installé (thème remplacé sans réactivation).
 */
function vao_maybe_upgrade() {
	if ( get_option( 'vao_content_installed' ) && ! get_option( 'vao_content_v2' ) && current_user_can( 'manage_options' ) ) {
		vao_create_pages();
		vao_upgrade();
	}
}
add_action( 'admin_init', 'vao_maybe_upgrade' );

/**
 * Photo d'origine d'un collaborateur livrée avec le thème (assets/img/collaborateurs/<prénom>.jpg), '' sinon.
 */
function vao_collab_photo( $name ) {
	$first = strtolower( remove_accents( strtok( trim( $name ), ' ' ) ) );
	$file  = 'collaborateurs/' . sanitize_file_name( $first ) . '.jpg';
	return $first && file_exists( get_template_directory() . '/assets/img/' . $file ) ? $file : '';
}

/**
 * Photos des collaborateurs (novembre 2026) : remplace les photos provisoires ou l'avatar à initiales
 * sur les fiches existantes, sauf si une image a déjà été choisie dans l'admin. Une seule fois.
 */
function vao_maybe_upgrade_v3() {
	if ( ! get_option( 'vao_content_installed' ) || get_option( 'vao_content_v3' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$posts = get_posts(
		array(
			'post_type'   => 'vao_collaborateur',
			'post_status' => 'any',
			'numberposts' => -1,
			'lang'        => '', // Polylang : toutes les langues.
		)
	);
	foreach ( $posts as $post ) {
		$photo = vao_collab_photo( $post->post_title );
		if ( $photo && ! has_post_thumbnail( $post ) ) {
			update_post_meta( $post->ID, '_vao_theme_img', $photo );
		}
	}
	update_option( 'vao_content_v3', VAO_VERSION );
}
add_action( 'admin_init', 'vao_maybe_upgrade_v3' );

/**
 * Contenu v2 (refonte octobre 2026) : 5 gammes, avis, collaborateurs, actions RSE, offres d'emploi, distributeurs.
 * Une seule fois : ensuite, tout se gère dans l'admin.
 */
function vao_upgrade() {
	if ( get_option( 'vao_content_v2' ) ) {
		return;
	}
	vao_install_gammes_v2();
	vao_install_content_v2();
	update_option( 'vao_content_v2', VAO_VERSION );
}

function vao_create_pages() {
	foreach ( vao_pages() as $slug => $page ) {
		list( $title, $template ) = $page;

		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$id = $existing->ID;
		} else {
			$id = wp_insert_post(
				array(
					'post_title'  => $title,
					'post_name'   => $slug,
					'post_status' => 'publish',
					'post_type'   => 'page',
				)
			);
		}
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}

		if ( $template ) {
			update_post_meta( $id, '_wp_page_template', $template );
		}
		if ( 'accueil' === $slug ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
		}
	}
}

/**
 * Crée un élément avec son image d'origine.
 */
function vao_insert_item( $post_type, $title, $order, $theme_img, $meta = array() ) {
	$meta['_vao_theme_img'] = $theme_img;
	return wp_insert_post(
		array(
			'post_type'   => $post_type,
			'post_title'  => $title,
			'post_status' => 'publish',
			'menu_order'  => $order,
			'meta_input'  => $meta,
		)
	);
}

function vao_install_content() {
	// Bannière.
	$slides = array(
		array( 'Web project 02 Header only-03.png', "Propre à l'œil, mais encore plus frais au nez" ),
		array( 'Web project 02 Header only-04.png', 'Mousse généreuse pour une propreté éclatante' ),
		array( 'Web project 02 Header only-05.png', 'Votre linge, propre comme au premier jour' ),
		array( 'Web project 02 Header only-06.png', 'La propreté qui se voit, la fraîcheur qui se ressent' ),
		array( 'Web project 02 Header only-07.png', 'Puissance contre les taches, fraîcheur sur votre linge' ),
		array( 'Web project 02 Header only_Header 01.png', 'La fraîcheur qui voyage avec vous' ),
		array( 'Web project 02 Header only_Header 02.png', 'Douceur au toucher, fraîcheur au quotidien' ),
	);
	foreach ( $slides as $i => $slide ) {
		vao_insert_item( 'vao_banniere', $slide[1], $i + 1, 'header/' . $slide[0] );
	}

	// Témoignages.
	$testimonials = array(
		array( 'élement_Témoignage.png', 'Distributeur - Haja, Caissier' ),
		array( 'élement-02.png', 'Grossiste - Razery, Vendeuse' ),
		array( 'élement-03.png', 'Client - Robert, père de famille' ),
		array( 'élement-04.png', 'Épicerie - Mme Harisoa, Vendeuse' ),
		array( 'élement-05.png', 'Client - Fara, Mpanasa lamba' ),
		array( 'élement-06.png', 'Client - Noro, Renim-pianakaviana' ),
		array( 'élement-07.png', 'Client - Fara, Mécanicien' ),
		array( 'élement-08.png', 'Client - Fara, Entrepreneuse' ),
	);
	foreach ( $testimonials as $i => $testimonial ) {
		vao_insert_item( 'vao_temoignage', $testimonial[1], $i + 1, 'temoignage/Web project 02 ' . $testimonial[0] );
	}

	// Logos de marques.
	$brands = array(
		array( '004 VLN', 'VAO Line' ),
		array( '005 VBB', 'VAO Bébé' ),
		array( '006 VLX', 'VAO Lux' ),
		array( '007 VCTR', 'VAO Citron' ),
		array( '008 VLM', 'VAO Lemon' ),
		array( '009 VMG', 'VAO Magic' ),
		array( '010 VHT', 'VAO Hôtel' ),
		array( '011 VATQ', 'VAO Antiseptique' ),
		array( '012 Sblanc', 'Savon de ménage Blanc' ),
		array( '013 SJaune', 'Savon de ménage Jaune' ),
		array( '014 SOR', 'Savon de ménage Or' ),
		array( '015 SMarron', 'Savon de ménage Marron' ),
	);
	foreach ( $brands as $i => $brand ) {
		vao_insert_item( 'vao_marque', $brand[1], $i + 1, 'Render element 02/Web project Element 03_' . $brand[0] . '.png' );
	}

	// Gammes et produits : array( n° image, nom, poids, conditionnement, description image, recommandé ).
	$gammes = array(
		'detergent' => array(
			'name'     => 'Détergent',
			'titre'    => 'blanc',
			'bouton'   => 'orange',
			'products' => array(
				array( '001', 'VAO Line', '30g / unité', '48 sachets / 150 sachets', '', 'blue' ),
				array( '002', 'VAO Magic', '140g / unité', '24 morceaux' ),
				array( '003', 'VAO Lemon', '30g / unité', '48 sachets / 150 sachets' ),
			),
		),
		'savonbar'  => array(
			'name'     => 'Savon Bar',
			'titre'    => 'orange',
			'bouton'   => 'orange',
			'products' => array(
				array( '004', 'VAO Citron', '1kg / unité', '6 morceaux', '', 'yellow' ),
				array( '005', 'VAO Lemon', '1kg / unité', '6 morceaux' ),
				array( '006', 'VAO Line', '800g / unité', '6 morceaux' ),
			),
		),
		'toilette'  => array(
			'name'     => 'Savon de toilette',
			'titre'    => 'orange',
			'bouton'   => 'blue',
			'products' => array(
				array( '007', 'VAO Bébé', '70g / unité', '24 morceaux' ),
				array( '008', 'U1', '80g / unité', '36 morceaux' ),
				array( '009', 'SM', '180g / unité', '12 morceaux' ),
				array( '010', 'VAO', '70g / unité', '24 morceaux', 'VAO Antiseptique' ),
				array( '011', 'VAO', '70g / unité', '24 morceaux', 'VAO Germicide' ),
				array( '012', 'VAO Hôtel', '20g / unité', '24 morceaux' ),
				array( '013', 'VAO Lux', '70g / unité', '24 morceaux' ),
				array( '014', 'VAO Lux', '70g / unité', '24 morceaux' ),
				array( '015', 'VAO Lux', '70g / unité', '24 morceaux', '', 'pink' ),
			),
		),
		'menage'    => array(
			'name'     => 'Savon de ménage',
			'titre'    => 'blanc',
			'bouton'   => 'blue',
			'products' => array(
				array( '016', 'U30+', '180g / unité', '36 morceaux' ),
				array( '017', 'V3+', '110g / unité', '30 morceaux' ),
				array( '018', 'O20+', '110g / unité', '24 morceaux' ),
				array( '019', 'Z27', '125g / unité', '36 morceaux' ),
				array( '020', 'U30', '180g / unité', '36 morceaux' ),
				array( '021', 'UP3', '60g / unité', '30 morceaux' ),
				array( '022', 'O27', '110g / unité', '36 morceaux' ),
				array( '023', 'O30', '120g / unité', '24 morceaux' ),
				array( '024', 'Z27', '110g / unité', '24 morceaux' ),
				array( '025', 'UR20', '80g / unité', '36 morceaux' ),
				array( '026', 'V3', '110g / unité', '30 morceaux' ),
				array( '027', 'U27', '150g / unité', '36 morceaux' ),
			),
		),
	);

	$order = 0;
	foreach ( $gammes as $slug => $gamme ) {
		$term = term_exists( $slug, 'vao_gamme' );
		if ( ! $term ) {
			$term = wp_insert_term( $gamme['name'], 'vao_gamme', array( 'slug' => $slug ) );
		}
		if ( is_wp_error( $term ) ) {
			continue;
		}
		$term_id = (int) $term['term_id'];
		update_term_meta( $term_id, 'vao_ordre', ++$order );
		update_term_meta( $term_id, 'vao_titre_couleur', $gamme['titre'] );
		update_term_meta( $term_id, 'vao_bouton_couleur', $gamme['bouton'] );

		foreach ( $gamme['products'] as $i => $p ) {
			$recommended = isset( $p[5] ) ? $p[5] : '';
			$id          = vao_insert_item(
				'vao_produit',
				$p[1],
				$i + 1,
				'savon/Web project Savon élement_' . $p[0] . '.png',
				array(
					'_vao_poids'           => $p[2],
					'_vao_conditionnement' => $p[3],
					'_vao_alt'             => isset( $p[4] ) ? $p[4] : '',
					'_vao_recommande'      => $recommended ? '1' : '',
					'_vao_couleur'         => $recommended ? $recommended : 'blue',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				wp_set_object_terms( $id, $term_id, 'vao_gamme' );
			}
		}
	}
}

/**
 * 5 gammes de l'organigramme : le détergent en barre (VAO Magic) devient une gamme à part.
 * Le texte de présentation de chaque gamme est sa « Description » (Produits > Gammes).
 */
function vao_install_gammes_v2() {
	$gammes = array(
		'menage'          => array( 'Savon de ménage', vao_gamme_texte_v10( 'menage' ) ),
		'savonbar'        => array( 'Savon barre', vao_gamme_texte_v10( 'savonbar' ) ),
		'toilette'        => array( 'Savon de toilette', vao_gamme_texte_v10( 'toilette' ) ),
		'detergent'       => array( 'Détergent en poudre', vao_gamme_texte_v10( 'detergent' ) ),
		'detergent-barre' => array( 'Détergent en barre', vao_gamme_texte_v10( 'detergent-barre' ) ),
	);

	$order = 0;
	foreach ( $gammes as $slug => $gamme ) {
		$term = term_exists( $slug, 'vao_gamme' );
		if ( $term ) {
			wp_update_term( (int) $term['term_id'], 'vao_gamme', array( 'name' => $gamme[0], 'description' => $gamme[1] ) );
		} else {
			$term = wp_insert_term( $gamme[0], 'vao_gamme', array( 'slug' => $slug, 'description' => $gamme[1] ) );
		}
		if ( ! is_wp_error( $term ) ) {
			update_term_meta( (int) $term['term_id'], 'vao_ordre', ++$order );
		}
	}

	$barre = get_term_by( 'slug', 'detergent-barre', 'vao_gamme' );
	$magic = get_posts(
		array(
			'post_type'   => 'vao_produit',
			'title'       => 'VAO Magic',
			'numberposts' => 1,
			'tax_query'   => array( array( 'taxonomy' => 'vao_gamme', 'field' => 'slug', 'terms' => 'detergent' ) ),
		)
	);
	if ( $barre && $magic ) {
		wp_set_object_terms( $magic[0]->ID, (int) $barre->term_id, 'vao_gamme' );
	}
}

/**
 * Crée un élément de contenu (sans image d'origine) avec ses champs.
 */
function vao_insert_post( $post_type, $title, $order, $content = '', $meta = array() ) {
	return wp_insert_post(
		array(
			'post_type'    => $post_type,
			'post_title'   => $title,
			'post_content' => $content,
			'post_status'  => 'publish',
			'menu_order'   => $order,
			'meta_input'   => $meta,
		)
	);
}

/**
 * Liste HTML d'une offre d'emploi : titre de rubrique + puces.
 */
function vao_offre_bloc( $titre, $items, $intro = '' ) {
	$html = '<h3>' . $titre . '</h3>';
	if ( $intro ) {
		$html .= '<p>' . $intro . '</p>';
	}
	return $html . '<ul><li>' . implode( '</li><li>', $items ) . '</li></ul>';
}

function vao_install_content_v2() {
	// Avis consommateurs : captures des commentaires Facebook.
	for ( $i = 1; $i <= 20; $i++ ) {
		vao_insert_item( 'vao_avis', sprintf( 'Avis consommateur %02d', $i ), $i, sprintf( 'avis/avis-%02d.jpg', $i ) );
	}

	// Témoignages des collaborateurs. Photos : vao_collab_photo() (originaux fournis par le client).
	$collaborateurs = array(
		array( 'Sariaka RAKOTOMANANTSOA', 'Responsable Marketing', '3 ans chez SDOI', 'maquette/collab-1.jpg', "Ce qui me plaît dans mon métier, c'est de faire évoluer une marque malgache en accord avec les attentes des consommateurs. J'aime concevoir des stratégies concrètes qui valorisent nos produits locaux et contribuent au développement de la marque. Voir une idée prendre vie sur le terrain et rencontrer son public, c'est ce qui me motive chaque jour." ),
		array( 'Rija RAJAONERA', 'Commercial Grand compte', '1 an chez SDOI', 'maquette/collab-2.jpg', "Ce que j'aime chez SDOI, c'est la proximité avec le terrain. Nous sommes en contact direct avec les distributeurs, ce qui nous permet de mieux comprendre le marché et d'améliorer constamment notre approche. Chaque relation construite avec un grand compte est un pas de plus pour rapprocher nos marques des consommateurs. On sent vraiment qu'on participe à quelque chose de concret." ),
		array( 'Fabrice RAMAROKOTO', 'Chargé Trade Marketing', '2 ans chez SDOI', 'maquette/collab-3.jpg', "Le Trade, c'est le terrain qui donne vie à la stratégie. Derrière chaque action, il y a une équipe, de l'engagement et une même ambition : rapprocher nos marques des consommateurs. Aller à la rencontre des points de vente, observer, ajuster, puis voir les résultats arriver, voilà ce qui me motive. Parce qu'une marque ne se construit pas seulement en bureau, mais surtout sur le terrain, ensemble." ),
		array( 'Nekena', 'Infographiste', '2 ans chez SDOI', 'maquette/collab-4.jpg', "En tant qu'Infographiste, mon quotidien est une véritable immersion au cœur de la création visuelle. Ce que j'aime le plus, c'est traduire des idées et des concepts en univers graphiques percutants : identités visuelles, packagings inspirants, supports de communication engageants. Travailler dans cet environnement dynamique me permet de donner vie à mon imagination et de marquer les esprits." ),
		array( 'Melissa ROVANIAINA', 'Chargée Qualité', '1 an chez SDOI', '', "En tant que Chargée Qualité & Chimiste, ma mission est d'assurer l'excellence et la conformité de nos savons et produits détergents. Ce qui me passionne : garantir à nos consommateurs des formules efficaces, sûres et agréables, grâce à des analyses rigoureuses du laboratoire jusqu'à la production. C'est une vraie fierté de veiller chaque jour sur la qualité de nos marques." ),
		array( 'Vony RASAMOELY', 'Responsable Ressources Humaines', '2 ans chez SDOI', '', "Exercer mon métier de Responsable des Ressources Humaines est une source de passion quotidienne. J'aime voir mes collaborateurs s'épanouir et grandir au sein d'une entreprise où l'humain est réellement au cœur de chaque décision. Travailler dans un cadre stimulant et bienveillant, avec des équipes dynamiques, donne un vrai sens à mon engagement." ),
		array( 'Joel RATOAVINA', 'Préparateur de commande', '', '', "En tant que Magasinier, ma mission est de veiller à une gestion rigoureuse de nos stocks, notamment en assurant que toute la gamme de détergents VAO Line soit parfaitement rangée et classée. Ce qui me passionne, c'est mon rôle clé au cœur de la chaîne logistique : garantir la traçabilité et préparer les commandes avec précision, pour que nos produits arrivent toujours à temps et dans de bonnes conditions." ),
		array( 'Lalaina RAKOTO', 'Opératrice ligne de production', '', '', "En tant qu'Opératrice de ligne, le cœur de mon métier est d'assurer la fabrication de nos savons sur la chaîne de production. Ce qui me passionne, c'est ce savoir-faire technique et la rigueur nécessaire pour garantir que chaque savon respecte nos standards d'excellence. Travailler au sein d'une équipe solidaire et dynamique, c'est une vraie fierté : notre travail contribue à l'hygiène et au bien-être de milliers de familles." ),
	);
	foreach ( $collaborateurs as $i => $c ) {
		$meta = array(
			'_vao_poste'      => $c[1],
			'_vao_anciennete' => $c[2],
			'_vao_texte'      => $c[4],
		);
		$photo = vao_collab_photo( $c[0] );
		vao_insert_item( 'vao_collaborateur', $c[0], $i + 1, $photo ? $photo : $c[3], $meta );
	}

	// Actions RSE.
	$actions = array(
		array( "SDOI s'engage pour la solidarité et le bien-être des enfants.", 'enfants', 16, "À travers sa marque VAO, SDOI, membre du SIM, a soutenu l'initiative « Mbola Mijoro ho an'ny Zaza Malagasy », portée par C'est du Joely, au bénéfice de MealEspoirs et de l'École associative L'Île aux Enfants à Anosibe. Ce soutien s'est concrétisé par un don de produits d'hygiène et d'entretien VAO, contribuant à garantir un environnement propre et sain aux enfants." ),
		array( 'SDOI engagée pour le bien-être des communautés locales', 'communautes', 12, "Dans le cadre de sa démarche de responsabilité sociétale, SDOI a apporté son soutien aux personnes âgées et aux enfants du fokontany d'Ambanitsena, où est implantée l'usine Savony VAO. Cette initiative s'est concrétisée par un don de savons et de détergents, témoignant de l'engagement de l'entreprise en faveur de la solidarité, de l'hygiène et du bien-être des communautés locales." ),
		array( 'VAO, au cœur de la solidarité à Noël', 'noel', 20, "À l'occasion des fêtes de Noël, SDOI a apporté son soutien aux personnes les plus démunies du fokontany d'Ankorondrano à travers une distribution de calendriers et de produits d'hygiène et d'entretien VAO. Une initiative solidaire qui témoigne de l'engagement de l'entreprise en faveur du bien-être des communautés locales." ),
	);
	foreach ( $actions as $i => $a ) {
		$photos = array();
		for ( $n = 1; $n <= $a[2]; $n++ ) {
			$photos[] = sprintf( 'rse/%s-%02d.jpg', $a[1], $n );
		}
		vao_insert_post( 'vao_rse', $a[0], $i + 1, $a[3], array( '_vao_galerie' => $photos ) );
	}

	// Offres d'emploi.
	$offres = array(
		array(
			'Chargé(e) communication',
			'orange',
			'maquette/offre-communication.jpg',
			vao_offre_bloc(
				'Missions',
				array(
					"Développer la notoriété et affirmer l'image de marque de l'entreprise et de ses produits ;",
					"Coordonner les actions de communication interne et externe de l'entreprise ;",
					'Définir et exécuter un plan média (calendrier éditorial, campagnes, publications sponsorisées) sur les différents canaux de communication ;',
					'Veiller à la cohérence et à la qualité visuelle des contenus (correction des créations des infographistes avant publication) ;',
					"Développer l'image de l'entreprise à travers une stratégie digitale globale : mise à jour du site web, animation du compte LinkedIn corporate, amélioration de la présence Facebook et autres supports.",
				),
				'Sous la responsabilité du Responsable Marketing et Communication, le/la Chargé(e) communication aura pour missions principales de :'
			) . vao_offre_bloc(
				'Responsabilités',
				array(
					'Mettre en œuvre le plan de communication suivant la stratégie définie ;',
					"Gérer les actions médias et relations publiques de l'entreprise ;",
					'Collaborer avec les équipes internes (Chargé trade marketing, graphiste, RH…) et les prestataires externes (agences de communication et médias) pour toute action relative à la conception de supports ;',
					'Élaborer un calendrier éditorial mensuel avec le responsable marketing (planning des posts, temps forts, campagnes produit) ;',
					'Relire, corriger et valider les contenus visuels créés par les infographistes avant diffusion ;',
					'Animer, développer et superviser la mise à jour des supports digitaux (site web, LinkedIn, Facebook, etc.) pour garantir une image professionnelle et cohérente ;',
					"Être force de proposition pour renforcer l'identité de la marque et de l'entreprise auprès du public et des partenaires.",
				)
			) . vao_offre_bloc(
				'Profil recherché',
				array(
					'Formation Bac +2/3 en Commerce, Communication ou domaine équivalent ;',
					"Expérience dans la gestion de l'image de marque et dans la stratégie éditoriale en ligne ;",
					'Expérience probante dans un poste similaire, idéalement dans le secteur des produits de grande consommation ;',
					'Aisance sur les plateformes : LinkedIn entreprise, Odoo, Facebook Business Manager ;',
					'Maîtrise des médias, canaux de communication et outils digitaux ;',
					'Excellentes compétences rédactionnelles, relationnelles et sens de la communication ;',
					"Créativité, rigueur, sens de l'organisation et esprit d'analyse ;",
					'Capacité à gérer plusieurs projets simultanément et à travailler en transversal avec différents services ;',
					'Autonomie, dynamisme, proactivité et capacité à travailler en équipe.',
				)
			),
		),
		array(
			'Mécanicien industriel',
			'bleu',
			'maquette/offre-mecanicien.jpg',
			vao_offre_bloc(
				'Missions',
				array(
					'Réaliser les opérations de maintenance curative et préventive des machines industrielles ;',
					"Veiller à la mise en conformité, à la manipulation et à l'exploitation des machines spécifiques ;",
					"Suivre les programmes de maintenance sur l'ensemble des équipements et apporter les mesures correctives idoines.",
				)
			) . vao_offre_bloc(
				'Profil recherché',
				array(
					'Diplôme en génie mécanique industriel ;',
					"3 années d'expérience pratique et probante dans la mécanique industrielle ;",
					'Rigoureux, dynamique, motivé et méticuleux ;',
					'Bonne condition physique ;',
					'Maîtrise de la langue française.',
				)
			) . '<h2>Électricien industriel</h2>' . vao_offre_bloc(
				'Missions',
				array(
					"Assurer l'entretien, la sécurité et la maintenance des installations industrielles existantes ;",
					'Mettre en service les nouveaux équipements électriques ;',
					'Intervenir en maintenance curative et préventive ;',
					'Déterminer des mesures correctives.',
				)
			) . vao_offre_bloc(
				'Profil recherché',
				array(
					"Titulaire d'un diplôme en génie électrique ou équivalent ;",
					'Âgé de plus de 27 ans ;',
					"Minimum 3 ans d'expérience probante dans un poste similaire ;",
					'Maîtrise de la langue française ;',
					'Dynamique.',
				)
			),
		),
		array(
			'Tourneur et/ou fraiseur',
			'orange',
			'maquette/offre-tourneur.jpg',
			vao_offre_bloc(
				'Missions',
				array(
					"Réaliser les opérations d'usinage par tournage et fraisage sur machine ;",
					'Lire et interpréter les plans techniques pour assurer la conformité des pièces ;',
					"Régler les paramètres d'usinage et assurer la mise en route des machines ;",
					'Contrôler la conformité des pièces produites (dimensions, aspect…) ;',
					"Assurer l'entretien des machines et maintenir son poste de travail propre et organisé.",
				)
			) . vao_offre_bloc(
				'Profil recherché',
				array(
					"Bac +2 en mécanique avec 2 années d'expérience minimum ;",
					'Connaissance en commande numérique ;',
					'Rigoureux, précis et minutieux ;',
					'Connaissance des matériaux (acier, inox, alu…).',
				)
			),
		),
	);
	foreach ( $offres as $i => $o ) {
		$id = vao_insert_item( 'vao_offre', $o[0], $i + 1, $o[2], array( '_vao_couleur' => $o[1] ) );
		if ( $id && ! is_wp_error( $id ) ) {
			wp_update_post( array( 'ID' => $id, 'post_content' => $o[3] ) );
		}
	}

	$order = 0;
	foreach ( vao_distributeurs_liste() as $ville => $points ) {
		vao_insert_post( 'vao_distributeur', $ville, ++$order, '', array( '_vao_points' => implode( "\n", $points ) ) );
	}
}

/**
 * Liste complète des distributeurs fournie par le client (novembre 2026).
 */
function vao_distributeurs_liste() {
	return array(
		'ANTANANARIVO ET ENVIRONS' => array( 'MITSINJO : Ampasampito', 'VALIHAJA : Itaosy Ambinisoa', 'AINA : Andoharanofotsy', 'HANTASOA : Andohatapenaka', 'TT HAJATIANA : Sabotsy Namehana', 'VONY : Talatamaty', 'MIHAJA : 67 Ha', 'TRANOMBAROTRA NIRINA : Anosibe', 'LISA DISTRIBUTION : Anosizato', 'ZOLY : 67 Ha', 'TRANOMBAROTRA HN : Andavamamba', 'TRANOMBAROTRA VOLA : Andohatapenaka', 'TRANOMBAROTRA AVOTRA : Ambodivona', 'TRANOMBAROTRA NGAMA : Andravoahangy', 'TRANOMBAROTRA RAVO : Alakamisy Fenoarivo', 'TSARA DISTRIBUTION : Isotry (RMB)', 'SOCIÉTÉ MITIA : Mandrosoa', 'TRANOMBAROTRA FANANTENANA : Andriampamaky', 'ZARA DISTRIBUTION : Andavamamba', 'ZELINE : Sabotsy Namehana', 'NJANAHARY : Itaosy', 'Tr MEVA : Anosipatrana', 'CASIMIR : Anosibe', 'BANI : Ankazomanga', 'LANDRY : Anosibe' ),
		'ANTSIRABE'                => array( 'Centre Ankaratra', 'TSODRANO', 'DALLY' ),
		'AMBATOLAMPY'              => array( 'TB VELO : Tsena Ambatolampy' ),
		'AMBATONDRAZAKA'           => array( 'MAGASIN ANNA' ),
		'AMBILOBE'                 => array( 'DOKANY IMPORTÉ' ),
		'MAHAJANGA'                => array( 'Jaintital : Majunga B', 'Haria Store : en face de BOA Majunga B', 'Zara Store : en face de Leader Price', 'Mouniraly Asgaraly : à côté de la Boulangerie Abad', 'Rahim : en face de l’Hôtel de Ville', 'Chez Ba : pavillon à Tsaramandroso', 'Younouss Yaly Madad : Mahabibo', 'Sheilla Yaly Madad : Mahabibo', 'Central Shop : Manga' ),
		'TOAMASINA'                => array( 'FETYS', 'Tranombarotra HARY', 'Tranombarotra HERY' ),
	);
}

/**
 * Liste complète des distributeurs sur un site déjà installé : ajoute les points de vente et villes
 * manquants sans toucher à ce qui a déjà été saisi dans l'admin. Une seule fois.
 */
function vao_maybe_upgrade_v4() {
	if ( ! get_option( 'vao_content_v2' ) || get_option( 'vao_content_v4' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	// Comparaison insensible aux tirets saisis, aux espaces et à la casse, pour ne pas créer de doublons.
	$key = function ( $line ) {
		return mb_strtoupper( preg_replace( '/\s+/u', ' ', trim( preg_replace( '/^[\s\-–•]+/u', '', $line ) ) ) );
	};
	$posts = get_posts(
		array(
			'post_type'   => 'vao_distributeur',
			'post_status' => array( 'publish', 'draft', 'pending', 'private', 'trash' ),
			'numberposts' => -1,
			'lang'        => '',
		)
	);
	$by_title  = array();
	$max_order = 0;
	foreach ( $posts as $post ) {
		$by_title[ $key( $post->post_title ) ] = $post;
		$max_order                             = max( $max_order, (int) $post->menu_order );
	}
	foreach ( vao_distributeurs_liste() as $ville => $points ) {
		$post = isset( $by_title[ $key( $ville ) ] ) ? $by_title[ $key( $ville ) ] : null;
		if ( ! $post ) {
			vao_insert_post( 'vao_distributeur', $ville, ++$max_order, '', array( '_vao_points' => implode( "\n", $points ) ) );
			continue;
		}
		// Ville mise à la corbeille dans l'admin : volontairement retirée, on ne la complète pas.
		if ( 'trash' === $post->post_status ) {
			continue;
		}
		$current  = (string) get_post_meta( $post->ID, '_vao_points', true );
		$existing = array_map( $key, preg_split( '/\r\n|\r|\n/', $current ) );
		$missing  = array();
		foreach ( $points as $point ) {
			if ( ! in_array( $key( $point ), $existing, true ) ) {
				$missing[] = $point;
			}
		}
		if ( $missing ) {
			update_post_meta( $post->ID, '_vao_points', wp_slash( rtrim( $current ) . ( '' !== trim( $current ) ? "\n" : '' ) . implode( "\n", $missing ) ) );
		}
	}
	update_option( 'vao_content_v4', VAO_VERSION );
}
add_action( 'admin_init', 'vao_maybe_upgrade_v4', 15 );

/**
 * Carte 2 de l'accueil (novembre 2026) : « demande d'échantillon » devient « demande d'informations ».
 * Seules les anciennes valeurs exactes sont remplacées : un texte personnalisé dans l'admin est conservé.
 * Une seule fois.
 */
function vao_maybe_upgrade_v5() {
	if ( get_option( 'vao_content_v5' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$replacements = array(
		'vao_cta2_titre'       => array( 'DEMANDE D’ÉCHANTILLON', 'DEMANDE D’INFORMATIONS' ),
		'vao_cta2_texte'       => array( 'Vous souhaitez découvrir nos produits ? Faites votre demande d’échantillon en remplissant simplement ce formulaire.', 'Vous souhaitez en savoir plus sur nos produits ? Faites votre demande d’informations en remplissant simplement ce formulaire.' ),
		// Champs « en malagasy » du Personnaliser (inc/admin-mg.php), pré-remplis avec l'ancienne traduction.
		'vao_cta2_titre_mgtxt' => array( 'FANGATAHANA SANTIONANY', 'FANGATAHANA FANAZAVANA' ),
		'vao_cta2_texte_mgtxt' => array( 'Te hahafantatra ny vokatray ve ianao ? Angataho ny santionany amin’ny famenoana fotsiny ity taratasy ity.', 'Te hahafantatra bebe kokoa momba ny vokatray ve ianao ? Angataho ny fanazavana ilainao amin’ny famenoana fotsiny ity taratasy ity.' ),
	);
	foreach ( $replacements as $mod => $values ) {
		if ( get_theme_mod( $mod ) === $values[0] ) {
			set_theme_mod( $mod, $values[1] );
		}
	}
	update_option( 'vao_content_v5', VAO_VERSION );
}
add_action( 'admin_init', 'vao_maybe_upgrade_v5', 15 );

/**
 * Logo principal dans l'en-tête (retour client, décembre 2026). Un Personnaliser déjà enregistré garde
 * l'URL de l'ancien logo du thème et masquerait le nouveau défaut : on l'oublie, sauf logo choisi dans la médiathèque.
 * Une seule fois.
 */
function vao_maybe_upgrade_v6() {
	// Option v8 : relance après le passage au logo vertical (la v6 a pu tourner avec le logo horizontal).
	if ( get_option( 'vao_content_v8' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( preg_match( '#logos/logo-vao-(header|principal)\.#', (string) get_theme_mod( 'vao_logo_header' ) ) ) {
		remove_theme_mod( 'vao_logo_header' );
	}
	update_option( 'vao_content_v8', VAO_VERSION );
}
add_action( 'admin_init', 'vao_maybe_upgrade_v6', 15 );

/**
 * Produits du catalogue complet (catalogue 2026 et visuels fournis par le client, décembre 2026), absents
 * de l'import d'origine. Par gamme : array( image dans assets/img/produits/, nom, poids, conditionnement, texte alternatif ).
 * Le nom seul ne distingue pas les couleurs du savon de ménage (UP3 Mavo / UP3 Marron) : le texte alternatif le fait.
 */
function vao_produits_v7_liste() {
	return array(
		'menage'          => array(
			array( 'blanc-u20-plus', 'U20+', '115g / unité', '36 morceaux', 'Savon de ménage Blanc U20+' ),
			array( 'blanc-up20-plus', 'UP20+', '80g / unité', '36 morceaux', 'Savon de ménage Blanc UP20+' ),
			array( 'blanc-u80-plus', 'U80+', '80g / unité', '12 x 3 morceaux', 'Savon de ménage Blanc U80+' ),
			array( 'blanc-v6-plus', 'V6+', '80g / unité', '36 morceaux', 'Savon de ménage Blanc V6+' ),
			array( 'blanc-z30-plus', 'Z30+', '100g / unité', '24 morceaux', 'Savon de ménage Blanc Z30+' ),
			array( 'blanc-z29-plus', 'Z29+', '75g / unité', '24 morceaux', 'Savon de ménage Blanc Z29+' ),
			array( 'blanc-up3-plus', 'UP3+', '60g / unité', '30 morceaux', 'Savon de ménage Blanc UP3+' ),
			array( 'blanc-v30-plus', 'V30+', '140g / unité', '24 morceaux', 'Savon de ménage Blanc V30+' ),
			array( 'mavo-ur20', 'UR20', '80g / unité', '36 morceaux', 'Savon de ménage Mavo UR20' ),
			array( 'mavo-z20', 'Z20', '100g / unité', '36 morceaux', 'Savon de ménage Mavo Z20' ),
			array( 'or-v3', 'V3', '45g / unité', '30 morceaux', 'Savon de ménage Or V3' ),
			array( 'or-v27', 'V27', '175g / unité', '24 morceaux', 'Savon de ménage Or V27' ),
			array( 'marron-u20', 'U20', '115g / unité', '36 morceaux', 'Savon de ménage Marron U20' ),
			array( 'marron-z27', 'Z27', '125g / unité', '36 morceaux', 'Savon de ménage Marron Z27' ),
			array( 'marron-um20', 'UM20', '65g / unité', '24 morceaux', 'Savon de ménage Marron UM20' ),
			array( 'marron-up3', 'UP3', '60g / unité', '30 morceaux', 'Savon de ménage Marron UP3' ),
			array( 'marron-u6', 'U6', '30g / unité', '36 morceaux', 'Savon de ménage Marron U6' ),
			array( 'marron-z30', 'Z30', '100g / unité', '24 morceaux', 'Savon de ménage Marron Z30' ),
			array( 'marron-v20', 'V20', '135g / unité', '36 morceaux', 'Savon de ménage Marron V20' ),
			array( 'marron-v26', 'V26', '150g / unité', '18 morceaux', 'Savon de ménage Marron V26' ),
			array( 'marron-v27', 'V27', '175g / unité', '36 morceaux', 'Savon de ménage Marron V27' ),
			array( 'marron-up-barre', 'UP Barre', '160g / unité', '20 morceaux', 'Savon de ménage Marron UP Barre' ),
			array( 'marron-v30', 'V30', '140g / unité', '24 morceaux', 'Savon de ménage Marron V30' ),
		),
		'savonbar'        => array(
			array( 'citron-barre-500g', 'VAO Citron', '500g / unité', '8 morceaux', 'VAO Citron 500g' ),
			array( 'citron-barre-250g', 'VAO Citron', '250g / unité', '16 morceaux', 'VAO Citron 250g' ),
			array( 'lemon-barre-800g', 'VAO Lemon', '800g / unité', '', 'VAO Lemon Barre 800g' ),
			array( 'line-barre-500g', 'VAO Line', '500g / unité', '', 'VAO Line Barre 500g' ),
			array( 'line-barre-250g', 'VAO Line', '250g / unité', '', 'VAO Line Barre 250g' ),
		),
		'toilette'        => array(
			array( 'v1-toilette', 'V1', '60g / unité', '24 morceaux', 'Savon de toilette V1' ),
			array( 'antiseptique-charbon', 'VAO', '70g / unité', '24 morceaux', 'VAO Antiseptique Charbon' ),
		),
		'detergent'       => array(
			array( 'line-poudre-exotique', 'VAO Line', '30g / unité', '48 sachets / 150 sachets', 'VAO Line Exotique' ),
			array( 'line-poudre-floral', 'VAO Line', '30g / unité', '48 sachets / 150 sachets', 'VAO Line Floral' ),
			array( 'line-poudre-original', 'VAO Line', '30g / unité', '48 sachets / 150 sachets', 'VAO Line Original' ),
		),
		'detergent-barre' => array(
			array( 'magic-140g-bleu', 'VAO Magic', '140g / unité', '24 morceaux', 'VAO Magic Multi-usages bleu' ),
			array( 'magic-140g-rose', 'VAO Magic', '140g / unité', '24 morceaux', 'VAO Magic Multi-usages rose' ),
			array( 'magic-220g-vert', 'VAO Magic', '220g / unité', '16 morceaux', 'VAO Magic Spécial lessive vert' ),
			array( 'magic-220g-blanc', 'VAO Magic', '220g / unité', '16 morceaux', 'VAO Magic Spécial lessive blanc' ),
			array( 'magic-220g-bleu', 'VAO Magic', '220g / unité', '16 morceaux', 'VAO Magic Spécial lessive bleu' ),
		),
	);
}

/**
 * Crée les produits de vao_produits_v7_liste() qui manquent, à la suite des produits de chaque gamme.
 * Un produit est déjà là s'il a la même image d'origine, ou le même nom, poids, conditionnement et texte
 * alternatif dans la gamme. Les produits à la corbeille comptent : retirés volontairement, on ne les recrée pas.
 */
function vao_install_produits_v7() {
	$key = function ( $title, $poids, $cond, $alt ) {
		return mb_strtolower( preg_replace( '/\s+/u', '', $title . '|' . $poids . '|' . $cond . '|' . $alt ) );
	};
	foreach ( vao_produits_v7_liste() as $slug => $products ) {
		$term = get_term_by( 'slug', $slug, 'vao_gamme' );
		// Gamme supprimée dans l'admin : ses produits ne sont pas recréés.
		if ( ! $term ) {
			continue;
		}
		$existing = get_posts(
			array(
				'post_type'   => 'vao_produit',
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
				'numberposts' => -1,
				'lang'        => '',
				'tax_query'   => array( array( 'taxonomy' => 'vao_gamme', 'terms' => (int) $term->term_id ) ),
			)
		);
		$images    = array();
		$keys      = array();
		$max_order = 0;
		foreach ( $existing as $post ) {
			$images[] = (string) get_post_meta( $post->ID, '_vao_theme_img', true );
			$keys[]   = $key( $post->post_title, get_post_meta( $post->ID, '_vao_poids', true ), get_post_meta( $post->ID, '_vao_conditionnement', true ), get_post_meta( $post->ID, '_vao_alt', true ) );
			$max_order = max( $max_order, (int) $post->menu_order );
		}
		foreach ( $products as $p ) {
			$image = 'produits/' . $p[0] . '.png';
			if ( in_array( $image, $images, true ) || in_array( $key( $p[1], $p[2], $p[3], $p[4] ), $keys, true ) ) {
				continue;
			}
			$id = vao_insert_item(
				'vao_produit',
				$p[1],
				++$max_order,
				$image,
				array(
					'_vao_poids'           => $p[2],
					'_vao_conditionnement' => $p[3],
					'_vao_alt'             => $p[4],
					'_vao_recommande'      => '',
					'_vao_couleur'         => 'blue',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				wp_set_object_terms( $id, (int) $term->term_id, 'vao_gamme' );
			}
		}
	}

	// Import d'origine : deux fiches ne correspondaient pas à leur visuel. Corrigées seulement si encore intactes.
	$fixes = array(
		// Visuel 220g en carton de 16 (le 140g a maintenant ses propres fiches).
		array( 'savon/Web project Savon élement_002.png', 'VAO Magic', '140g / unité', '24 morceaux', 'VAO Magic', '220g / unité', '16 morceaux' ),
		// Visuel du savon Or O20 (catalogue 2026 : 90g, pack de 24), importé sous le nom Z27.
		array( 'savon/Web project Savon élement_024.png', 'Z27', '110g / unité', '24 morceaux', 'O20', '90g / unité', '24 morceaux' ),
	);
	foreach ( $fixes as $fix ) {
		$posts = get_posts(
			array(
				'post_type'   => 'vao_produit',
				'post_status' => 'any',
				'numberposts' => -1,
				'lang'        => '',
				'meta_key'    => '_vao_theme_img',
				'meta_value'  => $fix[0],
			)
		);
		foreach ( $posts as $post ) {
			if ( $post->post_title !== $fix[1] || get_post_meta( $post->ID, '_vao_poids', true ) !== $fix[2] || get_post_meta( $post->ID, '_vao_conditionnement', true ) !== $fix[3] ) {
				continue;
			}
			wp_update_post( array( 'ID' => $post->ID, 'post_title' => $fix[4] ) );
			update_post_meta( $post->ID, '_vao_poids', $fix[5] );
			update_post_meta( $post->ID, '_vao_conditionnement', $fix[6] );
		}
	}
	update_option( 'vao_content_v7', VAO_VERSION );
}

/**
 * Catalogue complet sur un site déjà installé (retour client « Tous les produits ne sont pas affichés »). Une seule fois.
 */
function vao_maybe_upgrade_v7() {
	if ( ! get_option( 'vao_content_v2' ) || get_option( 'vao_content_v7' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	vao_install_produits_v7();
}
add_action( 'admin_init', 'vao_maybe_upgrade_v7', 15 );

/**
 * Couleurs du savon de ménage en français (retour client, décembre 2026) : « Mavo » devient « Jaune » dans le
 * texte de la gamme. Seule la phrase d'origine est touchée : un texte réécrit dans l'admin est conservé. Une seule fois.
 */
function vao_maybe_upgrade_v9() {
	if ( get_option( 'vao_content_v9' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$term = get_term_by( 'slug', 'menage', 'vao_gamme' );
	if ( $term && false !== strpos( $term->description, 'Blanc, Mavo, Marron et Or' ) ) {
		wp_update_term( $term->term_id, 'vao_gamme', array( 'description' => str_replace( 'Blanc, Mavo, Marron et Or', 'Blanc, Jaune, Marron et Or', $term->description ) ) );
	}
	update_option( 'vao_content_v9', VAO_VERSION );
}
add_action( 'admin_init', 'vao_maybe_upgrade_v9', 15 );

/**
 * Textes des gammes Savon de ménage et Savon barre fournis par le client (retours du 11/12/2026).
 */
function vao_gamme_texte_v10( $slug ) {
	$textes = array(
		'menage'   => '<p><strong>Pour une maison qui respire le propre</strong></p><p>Que ce soit pour la grande lessive du week-end ou le petit coup de propre du soir, nos savons Blanc, Jaune, Marron et Or sont là pour vous simplifier la vie. Ils moussent bien, attrapent la saleté sans effort et s’adaptent à toutes les tâches du foyer.</p>',
		// Texte corrigé par le client le 16/12/2026 (celui du 11/12 était celui du savon de toilette).
		'savonbar' => "<strong>Trois références, à chacun son usage</strong>\nParce que chaque foyer a ses préférences, la gamme VAO décline son savoir-faire en trois barres multi-usages pratiques, économiques et ultra-efficaces pour tout nettoyer au quotidien.\n• Vao Citron : grand format, parfum citron intense.\n• Vao Lemon : l’essentiel du quotidien, efficace et frais, au parfum citronné.\n• Vao Line Barre : format rectangulaire pratique, senteur douce pour toute la famille.",
		// Textes de la maquette « Web 05 Product only » (décembre 2026). Une ligne par paragraphe, « • » = puce :
		// la mise en forme survit au filtrage des balises par WordPress (voir $vao_gamme_text dans template-gammes.php).
		'toilette'        => "<strong>Prenez soin de votre peau au quotidien.</strong>\nDécouvrez notre gamme de savons de toilette alliant douceur, fraîcheur et hygiène. Des savons traditionnels aux savons parfumés et antiseptiques, profitez d’une peau propre, douce et agréablement parfumée.",
		'detergent'       => "<strong>Faites briller vos vêtements et sentez la différence !</strong>\nFini la corvée de linge compliquée ! Avec notre sélection de poudres lavantes, vous redonnez un coup d’éclat à vos habits dès le premier lavage :\n• Vao Line et ses 4 parfums gourmands\n• Vao Lemon (30g) pour une fraîcheur citronnée express\n• MAX (25g) et ses 5 senteurs pour varier les plaisirs à mini prix\nUn linge éclatant, frais et qui sent bon la maison.\n<strong>*Conditionnement :</strong> 48 pièces assorties par carton ou 150 pièces de chaque parfum par carton.",
		'detergent-barre' => "<strong>Le coup de pouce magique pour vos lessives à la main.</strong>\nVous avez une tache tenace qui refuse de partir ? Ne cherchez plus ! En format 140g ou 220g, le Vao Magic frotte fort sans abîmer vos tissus ni assécher vos mains. Il dure longtemps au lavoir et vous fait gagner un temps précieux.\nL’essayer, c’est clairement l’adopter !",
	);
	return $textes[ $slug ];
}

/**
 * Applique ces textes sur un site déjà installé. Seul le texte d'origine est remplacé (repéré par son titre) :
 * un texte réécrit dans l'admin est conservé. Après v9, qui corrige encore l'ancien texte du savon de ménage. Une seule fois.
 */
function vao_maybe_upgrade_v10() {
	if ( get_option( 'vao_content_v10' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$anciens = array(
		'menage'   => 'Le bon vieux réflexe de nos mamans',
		'savonbar' => 'Trois références, à chacun son usage.',
	);
	foreach ( $anciens as $slug => $titre ) {
		$term = get_term_by( 'slug', $slug, 'vao_gamme' );
		if ( $term && false !== strpos( $term->description, $titre ) ) {
			wp_update_term( $term->term_id, 'vao_gamme', array( 'description' => vao_gamme_texte_v10( $slug ) ) );
			// Un malagasy saisi dans la fiche traduisait l'ancien texte : sans ce retrait, il resterait affiché sous le nouveau.
			delete_term_meta( $term->term_id, 'vao_description_mg' );
		}
	}
	update_option( 'vao_content_v10', VAO_VERSION );
}
add_action( 'admin_init', 'vao_maybe_upgrade_v10', 16 );

/**
 * Catalogue de la maquette « Web 05 Product only » (décembre 2026), dans l'ordre de la maquette.
 * Par gamme : array( image dans assets/img/catalogue/ (sans extension), nom, poids, conditionnement, texte alternatif ).
 * Savon de ménage : la couleur du texte alternatif range le produit dans son bloc (template-gammes.php).
 * Image absente (Or V3, au 16/12/2026) : ajoutée quand le client la fournira ; en attendant,
 * la carte affiche un emplacement neutre.
 */
function vao_catalogue_v11_liste() {
	$menage = function ( $color, $items ) {
		$out = array();
		foreach ( $items as $item ) {
			list( $code, $poids, $mx ) = $item;
			$slug  = strtolower( $color ) . '-' . str_replace( array( '+', ' ' ), array( '-plus', '-' ), strtolower( $code ) );
			$out[] = array( $slug, $code, $poids . 'g / unité', $mx . ' morceaux', 'Savon de ménage ' . $color . ' ' . $code );
		}
		return $out;
	};
	return array(
		'menage'          => array_merge(
			$menage(
				'Marron',
				array(
					array( 'U30', 180, 36 ), array( 'V27', 175, 36 ), array( 'U27', 150, 36 ), array( 'Z27', 125, 36 ),
					array( 'V20', 135, 36 ), array( 'U20', 115, 36 ), array( 'Z30', 95, 24 ), array( 'UP3', 60, 30 ),
					array( 'UR20', 80, 36 ), array( 'UM20', 65, 24 ), array( 'UP Barre', 160, 20 ), array( 'V26', 150, 18 ),
					array( 'U6', 30, 36 ), array( 'V30', 130, 24 ), array( 'V3', 45, 30 ), array( 'B30', 120, 36 ),
				)
			),
			$menage(
				'Jaune',
				array(
					array( 'U30', 180, 36 ), array( 'V27', 175, 36 ), array( 'Z27', 125, 36 ), array( 'Z20', 100, 36 ),
					array( 'UR20', 80, 36 ), array( 'UP3', 60, 30 ), array( 'V3', 45, 30 ), array( 'O20', 90, 24 ),
				)
			),
			$menage(
				'Blanc',
				array(
					array( 'U30+', 180, 36 ), array( 'U20+', 115, 36 ), array( 'UP3+', 60, 30 ), array( 'UP20+', 80, 36 ),
					array( 'U80+', 240, 12 ), array( 'Z30+', 95, 24 ), array( 'V30+', 130, 24 ), array( 'Z29+', 75, 24 ),
					array( 'V6+', 45, 36 ), array( 'V3+', 45, 30 ), array( 'O20+', 90, 24 ), array( 'V6 SD', 30, 36 ),
					array( 'V20 SD', 65, 36 ),
				)
			),
			$menage(
				'Or',
				array( array( 'O30', 120, 24 ), array( 'O20', 90, 24 ), array( 'V3', 45, 30 ), array( 'V27', 175, 24 ), array( 'O27', 110, 36 ) )
			)
		),
		'savonbar'        => array(
			array( 'citron-250', 'VAO Citron', '250g / unité', '16 morceaux', 'VAO Citron 250g' ),
			array( 'citron-500', 'VAO Citron', '500g / unité', '8 morceaux', 'VAO Citron 500g' ),
			array( 'citron-1000', 'VAO Citron', '1000g / unité', '9 morceaux', 'VAO Citron 1kg' ),
			array( 'lemon-barre-800', 'VAO Lemon', '800g / unité', '6 morceaux', 'VAO Lemon Barre 800g' ),
			array( 'lemon-barre-1000', 'VAO Lemon', '1000g / unité', '8 morceaux', 'VAO Lemon Barre 1kg' ),
			array( 'line-barre-125', 'VAO Line', '125g / unité', '16 morceaux', 'VAO Line Barre 125g' ),
			array( 'line-barre-500', 'VAO Line', '500g / unité', '8 morceaux', 'VAO Line Barre 500g' ),
			array( 'line-barre-800', 'VAO Line', '800g / unité', '6 morceaux', 'VAO Line Barre 800g' ),
		),
		'toilette'        => array(
			array( 'hotel', 'VAO Hôtel', '20g / unité', '24 morceaux', 'Savon de toilette VAO Hôtel' ),
			array( 'marseille', 'Savon de Marseille', '180g / unité', '12 morceaux', 'Savon de Marseille' ),
			array( 'u1', 'U1', '80g / unité', '36 morceaux', 'Savon de toilette U1' ),
			array( 'v1', 'V1', '60g / unité', '24 morceaux', 'Savon de toilette V1' ),
			array( 'bebe', 'VAO Bébé', '70g / unité', '24 morceaux', 'Savon de toilette VAO Bébé' ),
			array( 'lux-vert', 'VAO Lux Vert', '70g / unité', '24 morceaux', 'Savon de toilette VAO Lux vert' ),
			array( 'lux-blanc', 'VAO Lux Blanc', '70g / unité', '24 morceaux', 'Savon de toilette VAO Lux blanc' ),
			array( 'lux-rose', 'VAO Lux Rose', '70g / unité', '24 morceaux', 'Savon de toilette VAO Lux rose' ),
			array( 'antiseptique-charbon', 'VAO Antiseptique Charbon actif', '70g / unité', '24 morceaux', 'Savon VAO Antiseptique Charbon actif' ),
			array( 'antiseptique-blanc', 'VAO Antiseptique Blanc', '70g / unité', '24 morceaux', 'Savon VAO Antiseptique Blanc' ),
			array( 'antiseptique-ravintsara', 'VAO Antiseptique Ravintsara', '70g / unité', '24 morceaux', 'Savon VAO Antiseptique Ravintsara' ),
		),
		'detergent'       => array(
			array( 'line-original', 'VAO Line Original', '30g / unité', '150 morceaux', 'Détergent en poudre VAO Line Original' ),
			array( 'line-exotique', 'VAO Line Exotique', '30g / unité', '150 morceaux', 'Détergent en poudre VAO Line Exotique' ),
			array( 'line-lavande', 'VAO Line Lavande', '30g / unité', '150 morceaux', 'Détergent en poudre VAO Line Lavande' ),
			array( 'line-floral', 'VAO Line Floral', '30g / unité', '150 morceaux', 'Détergent en poudre VAO Line Floral' ),
			array( 'lemon-poudre', 'VAO Lemon', '30g / unité', '48 morceaux & 150 morceaux', 'Détergent en poudre VAO Lemon' ),
			array( 'max-multifloral', 'MAX Multifloral', '25g / unité', '150 morceaux', 'Détergent en poudre MAX Multifloral' ),
			array( 'max-tropical', 'MAX Tropical', '25g / unité', '150 morceaux', 'Détergent en poudre MAX Tropical' ),
			array( 'max-fresh', 'MAX Fresh', '25g / unité', '150 morceaux', 'Détergent en poudre MAX Fresh' ),
			array( 'max-citron', 'MAX Citron', '25g / unité', '150 morceaux', 'Détergent en poudre MAX Citron' ),
			array( 'max-fruits-rouges', 'MAX Fruits rouges', '25g / unité', '150 morceaux', 'Détergent en poudre MAX Fruits rouges' ),
		),
		'detergent-barre' => array(
			array( 'magic-140-bleu', 'VAO Magic Vaisselle', '140g / unité', '24 morceaux', 'VAO Magic Vaisselle 140g bleu' ),
			array( 'magic-140-vert', 'VAO Magic Vaisselle', '140g / unité', '24 morceaux', 'VAO Magic Vaisselle 140g vert' ),
			array( 'magic-220-vert', 'VAO Magic Lessive', '220g / unité', '16 morceaux', 'VAO Magic Lessive 220g vert' ),
			array( 'magic-220-blanc', 'VAO Magic Lessive', '220g / unité', '16 morceaux', 'VAO Magic Lessive 220g blanc' ),
			array( 'magic-220-violet', 'VAO Magic Lessive', '220g / unité', '16 morceaux', 'VAO Magic Lessive 220g violet' ),
			array( 'magic-220-bleu', 'VAO Magic Lessive', '220g / unité', '16 morceaux', 'VAO Magic Lessive 220g bleu' ),
		),
	);
}

/**
 * Remplace le catalogue par celui de la maquette (validé par l'utilisateur le 15/12/2026). Les produits importés par
 * le thème (image d'origine hors catalogue/) vont à la corbeille, donc restaurables ; un produit créé dans l'admin
 * (sans image d'origine) est gardé. Un produit du catalogue déjà présent, même à la corbeille, n'est pas recréé.
 */
function vao_install_catalogue_v11() {
	$all  = get_posts(
		array(
			'post_type'   => 'vao_produit',
			'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
			'numberposts' => -1,
			'lang'        => '',
		)
	);
	$have = array();
	foreach ( $all as $post ) {
		$img = (string) get_post_meta( $post->ID, '_vao_theme_img', true );
		if ( 0 === strpos( $img, 'catalogue/' ) ) {
			$have[ $img ] = true;
		} elseif ( '' !== $img && 'trash' !== $post->post_status ) {
			wp_trash_post( $post->ID );
		}
	}
	$order = 0;
	foreach ( vao_catalogue_v11_liste() as $slug => $products ) {
		$term = get_term_by( 'slug', $slug, 'vao_gamme' );
		foreach ( $products as $p ) {
			++$order;
			$image = 'catalogue/' . $p[0] . '.png';
			if ( ! $term || isset( $have[ $image ] ) ) {
				continue;
			}
			$id = vao_insert_item(
				'vao_produit',
				$p[1],
				$order,
				$image,
				array(
					'_vao_poids'           => $p[2],
					'_vao_conditionnement' => $p[3],
					'_vao_alt'             => $p[4],
					'_vao_recommande'      => '',
					'_vao_couleur'         => 'blue',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				wp_set_object_terms( $id, (int) $term->term_id, 'vao_gamme' );
			}
		}
	}
	update_option( 'vao_content_v11', VAO_VERSION );
}

/**
 * Site déjà installé : nouveau catalogue et textes de la maquette (savon de toilette, détergents). Seuls les textes
 * d'origine sont remplacés (repérés par une phrase) ; un malagasy saisi dans la fiche de la gamme traduisait
 * l'ancien texte et est retiré. Après v10. Une seule fois.
 */
function vao_maybe_upgrade_v11() {
	if ( get_option( 'vao_content_v11' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$anciens = array(
		'toilette'        => 'Un doux moment de fraîcheur',
		'detergent'       => 'vos habits préférés dès le premier lavage',
		'detergent-barre' => 'vous fait gagner un temps précieux.',
	);
	foreach ( $anciens as $slug => $marque ) {
		$term = get_term_by( 'slug', $slug, 'vao_gamme' );
		if ( $term && false !== strpos( $term->description, $marque ) && false === strpos( $term->description, 'clairement l’adopter' ) ) {
			wp_update_term( $term->term_id, 'vao_gamme', array( 'description' => vao_gamme_texte_v10( $slug ) ) );
			delete_term_meta( $term->term_id, 'vao_description_mg' );
		}
	}
	vao_install_catalogue_v11();
}
add_action( 'admin_init', 'vao_maybe_upgrade_v11', 17 );

/**
 * Retours client du 16/12/2026 sur un site déjà installé : texte du savon barre (si c'est encore celui du 11/12)
 * et poids du carton Or O30 (120 g et non 100 g, si la fiche n'a pas été modifiée dans l'admin). Une seule fois.
 */
function vao_maybe_upgrade_v12() {
	if ( get_option( 'vao_content_v12' ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$term = get_term_by( 'slug', 'savonbar', 'vao_gamme' );
	if ( $term && false !== strpos( $term->description, 'Un doux moment de fraîcheur pour toute la famille' ) ) {
		wp_update_term( $term->term_id, 'vao_gamme', array( 'description' => vao_gamme_texte_v10( 'savonbar' ) ) );
		delete_term_meta( $term->term_id, 'vao_description_mg' );
	}
	$o30 = get_posts(
		array(
			'post_type'   => 'vao_produit',
			'post_status' => 'any',
			'numberposts' => -1,
			'lang'        => '',
			'meta_key'    => '_vao_theme_img',
			'meta_value'  => 'catalogue/or-o30.png',
		)
	);
	foreach ( $o30 as $post ) {
		if ( '100g / unité' === get_post_meta( $post->ID, '_vao_poids', true ) ) {
			update_post_meta( $post->ID, '_vao_poids', '120g / unité' );
		}
	}
	update_option( 'vao_content_v12', VAO_VERSION );
}
add_action( 'admin_init', 'vao_maybe_upgrade_v12', 18 );
