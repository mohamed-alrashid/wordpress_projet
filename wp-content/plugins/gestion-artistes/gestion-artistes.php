<?php
/**
 * Plugin Name: Gestion des Artistes
 * Description: Gestion d'une liste d'artistes (nom, prénom, nom de scène, types, coordonnées, biographie) avec annuaire filtrable, barre de recherche et pages individuelles détaillées.
 * Version: 1.7.0
 * Author: Votre Nom
 * Text Domain: gestion-artistes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. Enregistrer le Custom Post Type "artiste" et la taxonomie "type_artiste"
 */
function ga_enregistrer_cpt_et_taxonomie() {
	$labels_cpt = [
		'name'               => 'Artistes',
		'singular_name'      => 'Artiste',
		'menu_name'          => 'Artistes',
		'add_new'            => 'Ajouter un artiste',
		'add_new_item'       => 'Ajouter un nouvel artiste',
		'edit_item'          => 'Modifier l’artiste',
		'new_item'           => 'Nouvel artiste',
		'view_item'          => 'Voir la fiche artiste',
		'search_items'       => 'Rechercher un artiste',
		'not_found'          => 'Aucun artiste trouvé',
		'not_found_in_trash' => 'Aucun artiste dans la corbeille',
	];

	register_post_type( 'artiste', [
		'labels'        => $labels_cpt,
		'public'        => true,
		'show_ui'       => true,
		'show_in_menu'  => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-groups',
		'supports'      => [ 'title', 'thumbnail' ],
		'has_archive'   => true,
		'rewrite'       => [ 'slug' => 'artistes' ],
	] );

	$labels_tax = [
		'name'              => 'Types d’artiste',
		'singular_name'     => 'Type d’artiste',
		'search_items'      => 'Rechercher un type',
		'all_items'         => 'Tous les types',
		'edit_item'         => 'Modifier le type',
		'update_item'       => 'Mettre à jour le type',
		'add_new_item'      => 'Ajouter un type',
		'new_item_name'     => 'Nouveau type',
		'menu_name'         => 'Types d’artiste',
	];

	register_taxonomy( 'type_artiste', [ 'artiste' ], [
		'hierarchical'      => true,
		'labels'            => $labels_tax,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => [ 'slug' => 'type-artiste' ],
	] );
}
add_action( 'init', 'ga_enregistrer_cpt_et_taxonomie' );

/**
 * 2. Ajouter les types par défaut et actualiser les permaliens à l'activation
 */
function ga_ajouter_types_par_defaut() {
	ga_enregistrer_cpt_et_taxonomie();

	$types_defaut = [
		'Comédien(ne)',
		'Figurant(e)',
		'Danseur / Danseuse',
		'Chanteur / Chanteuse',
		'Musicien(ne)',
	];

	foreach ( $types_defaut as $type ) {
		if ( ! term_exists( $type, 'type_artiste' ) ) {
			wp_insert_term( $type, 'type_artiste' );
		}
	}

	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'ga_ajouter_types_par_defaut' );

/**
 * 3. Boîte de saisie : Identité, Nom de scène, Coordonnées et Biographie
 */
function ga_ajouter_metabox_identite() {
	add_meta_box(
		'ga_identite_artiste',
		'Fiche complète de l’artiste',
		'ga_afficher_metabox_identite',
		'artiste',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'ga_ajouter_metabox_identite' );

function ga_afficher_metabox_identite( WP_Post $post ) {
	wp_nonce_field( 'ga_sauvegarder_identite', 'ga_identite_nonce' );

	$prenom     = get_post_meta( $post->ID, '_artiste_prenom', true );
	$nom        = get_post_meta( $post->ID, '_artiste_nom', true );
	$nom_scene  = get_post_meta( $post->ID, '_artiste_nom_scene', true );
	$email      = get_post_meta( $post->ID, '_artiste_email', true );
	$telephone  = get_post_meta( $post->ID, '_artiste_telephone', true );
	$biographie = get_post_meta( $post->ID, '_artiste_biographie', true );

	if ( '' === $biographie && ! empty( $post->post_content ) ) {
		$biographie = $post->post_content;
	}
	?>
	<table class="form-table">
		<tr>
			<th><label for="ga_prenom">Prénom *</label></th>
			<td><input type="text" id="ga_prenom" name="ga_prenom" value="<?php echo esc_attr( $prenom ); ?>" class="regular-text" required></td>
		</tr>
		<tr>
			<th><label for="ga_nom">Nom *</label></th>
			<td><input type="text" id="ga_nom" name="ga_nom" value="<?php echo esc_attr( $nom ); ?>" class="regular-text" required></td>
		</tr>
		<tr>
			<th><label for="ga_nom_scene">Nom de scène</label></th>
			<td>
				<input type="text" id="ga_nom_scene" name="ga_nom_scene" value="<?php echo esc_attr( $nom_scene ); ?>" class="regular-text">
				<p class="description">Facultatif. S’il est renseigné, il sera utilisé comme nom principal sur le site public.</p>
			</td>
		</tr>
		<tr>
			<th><label for="ga_email">E-mail public</label></th>
			<td><input type="email" id="ga_email" name="ga_email" value="<?php echo esc_attr( $email ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="ga_telephone">Téléphone public</label></th>
			<td><input type="tel" id="ga_telephone" name="ga_telephone" value="<?php echo esc_attr( $telephone ); ?>" class="regular-text"></td>
		</tr>
		<tr>
			<th><label for="ga_biographie">Biographie</label></th>
			<td>
				<?php
				wp_editor(
					$biographie,
					'ga_biographie',
					[
						'textarea_name' => 'ga_biographie',
						'textarea_rows' => 8,
						'media_buttons' => false,
						'teeny'         => true,
					]
				);
				?>
				<p class="description">Présentation, parcours, spectacles ou formations de l’artiste.</p>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * 4. Sauvegarde des données et synchronisation du titre
 */
function ga_sauvegarder_identite( int $post_id ) {
	if ( ! isset( $_POST['ga_identite_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ga_identite_nonce'] ) ), 'ga_sauvegarder_identite' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$prenom     = isset( $_POST['ga_prenom'] ) ? sanitize_text_field( wp_unslash( $_POST['ga_prenom'] ) ) : '';
	$nom        = isset( $_POST['ga_nom'] ) ? sanitize_text_field( wp_unslash( $_POST['ga_nom'] ) ) : '';
	$nom_scene  = isset( $_POST['ga_nom_scene'] ) ? sanitize_text_field( wp_unslash( $_POST['ga_nom_scene'] ) ) : '';
	$email      = isset( $_POST['ga_email'] ) ? sanitize_email( wp_unslash( $_POST['ga_email'] ) ) : '';
	$telephone  = isset( $_POST['ga_telephone'] ) ? sanitize_text_field( wp_unslash( $_POST['ga_telephone'] ) ) : '';
	$biographie = isset( $_POST['ga_biographie'] ) ? wp_kses_post( wp_unslash( $_POST['ga_biographie'] ) ) : '';

	update_post_meta( $post_id, '_artiste_prenom', $prenom );
	update_post_meta( $post_id, '_artiste_nom', $nom );
	update_post_meta( $post_id, '_artiste_nom_scene', $nom_scene );
	update_post_meta( $post_id, '_artiste_email', $email );
	update_post_meta( $post_id, '_artiste_telephone', $telephone );
	update_post_meta( $post_id, '_artiste_biographie', $biographie );

	$nom_complet = trim( $prenom . ' ' . $nom );
	$titre_fiche = '' !== $nom_scene ? $nom_scene : $nom_complet;

	if ( '' !== $titre_fiche ) {
		remove_action( 'save_post_artiste', 'ga_sauvegarder_identite' );
		wp_update_post( [
			'ID'           => $post_id,
			'post_title'   => $titre_fiche,
			'post_name'    => sanitize_title( $titre_fiche ),
			'post_content' => $biographie,
		] );
		add_action( 'save_post_artiste', 'ga_sauvegarder_identite' );
	}
}
add_action( 'save_post_artiste', 'ga_sauvegarder_identite' );

/**
 * 5. Colonnes personnalisées dans le back-office
 */
function ga_colonnes_artistes( array $columns ): array {
	$nouvelles_colonnes = [];

	foreach ( $columns as $key => $label ) {
		if ( 'title' === $key ) {
			$nouvelles_colonnes['artiste_nom']       = 'Nom';
			$nouvelles_colonnes['artiste_prenom']    = 'Prénom';
			$nouvelles_colonnes['artiste_nom_scene'] = 'Nom de scène';
			$nouvelles_colonnes['artiste_contact']   = 'Contact';
		} else {
			$nouvelles_colonnes[ $key ] = $label;
		}
	}

	unset( $nouvelles_colonnes['title'] );
	return $nouvelles_colonnes;
}
add_filter( 'manage_artiste_posts_columns', 'ga_colonnes_artistes' );

function ga_remplir_colonnes_artistes( string $column, int $post_id ) {
	if ( 'artiste_nom' === $column ) {
		$nom       = get_post_meta( $post_id, '_artiste_nom', true );
		$edit_link = get_edit_post_link( $post_id );
		echo '<strong><a href="' . esc_url( $edit_link ) . '">' . esc_html( $nom ?: '—' ) . '</a></strong>';
	}

	if ( 'artiste_prenom' === $column ) {
		$prenom = get_post_meta( $post_id, '_artiste_prenom', true );
		echo esc_html( $prenom ?: '—' );
	}

	if ( 'artiste_nom_scene' === $column ) {
		$nom_scene = get_post_meta( $post_id, '_artiste_nom_scene', true );
		echo esc_html( $nom_scene ?: '—' );
	}

	if ( 'artiste_contact' === $column ) {
		$email = get_post_meta( $post_id, '_artiste_email', true );
		$tel   = get_post_meta( $post_id, '_artiste_telephone', true );
		echo esc_html( trim( $email . ( $email && $tel ? ' / ' : '' ) . $tel ) ?: '—' );
	}
}
add_action( 'manage_artiste_posts_custom_column', 'ga_remplir_colonnes_artistes', 10, 2 );

/**
 * 6. Filtre par type dans le back-office
 */
function ga_filtre_par_type() {
	global $typenow;

	if ( 'artiste' !== $typenow ) {
		return;
	}

	$selected = isset( $_GET['type_artiste'] ) ? sanitize_text_field( wp_unslash( $_GET['type_artiste'] ) ) : '';

	wp_dropdown_categories( [
		'show_option_all' => 'Tous les types',
		'taxonomy'        => 'type_artiste',
		'name'            => 'type_artiste',
		'orderby'         => 'name',
		'selected'        => $selected,
		'show_count'      => true,
		'hide_empty'      => false,
		'value_field'     => 'slug',
	] );
}
add_action( 'restrict_manage_posts', 'ga_filtre_par_type' );

/**
 * 7. Helper : génère le HTML de la grille des artistes (cartes redirigeant vers la page de l'artiste)
 */
function ga_rendre_grille_artistes( string $filtre_type = '', string $recherche = '' ): string {
	$args = [
		'post_type'      => 'artiste',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	];

	if ( '' !== $filtre_type ) {
		$args['tax_query'] = [
			[
				'taxonomy' => 'type_artiste',
				'field'    => 'slug',
				'terms'    => $filtre_type,
			],
		];
	}

	if ( '' !== $recherche ) {
		$meta_ids = get_posts( [
			'post_type'      => 'artiste',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => [
				'relation' => 'OR',
				[ 'key' => '_artiste_nom', 'value' => $recherche, 'compare' => 'LIKE' ],
				[ 'key' => '_artiste_prenom', 'value' => $recherche, 'compare' => 'LIKE' ],
				[ 'key' => '_artiste_nom_scene', 'value' => $recherche, 'compare' => 'LIKE' ],
			],
		] );

		$title_content_ids = get_posts( [
			'post_type'      => 'artiste',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			's'              => $recherche,
		] );

		$matching_ids     = array_unique( array_merge( $meta_ids, $title_content_ids ) );
		$args['post__in'] = ! empty( $matching_ids ) ? $matching_ids : [ 0 ];
	}

	$query = new WP_Query( $args );

	ob_start();
	if ( $query->have_posts() ) :
		?>
		<div class="ga-grille">
			<?php while ( $query->have_posts() ) : $query->the_post(); ?>
				<?php
				$id          = get_the_ID();
				$prenom      = get_post_meta( $id, '_artiste_prenom', true );
				$nom         = get_post_meta( $id, '_artiste_nom', true );
				$nom_scene   = get_post_meta( $id, '_artiste_nom_scene', true );
				$email       = get_post_meta( $id, '_artiste_email', true );
				$telephone   = get_post_meta( $id, '_artiste_telephone', true );
				$biographie  = get_post_meta( $id, '_artiste_biographie', true );
				$types_list  = get_the_term_list( $id, 'type_artiste', '', ', ' );
				$lien_fiche  = get_permalink( $id );
				$nom_complet = trim( $prenom . ' ' . $nom );
				$nom_affiche = $nom_scene ?: ( $nom_complet ?: get_the_title() );
				?>
				<article class="ga-carte">
					<a href="<?php echo esc_url( $lien_fiche ); ?>" class="ga-carte-lien">
						<?php if ( has_post_thumbnail() ) : ?>
							<?php the_post_thumbnail( 'medium_large' ); ?>
						<?php else : ?>
							<div class="ga-carte-placeholder">Aucune photo</div>
						<?php endif; ?>
					</a>
					<div class="ga-carte-contenu">
						<h3 class="ga-carte-titre">
							<a href="<?php echo esc_url( $lien_fiche ); ?>">
								<?php echo esc_html( $nom_affiche ); ?>
							</a>
						</h3>
						<?php if ( $nom_scene && $nom_complet ) : ?>
							<div class="ga-carte-soustitre"><?php echo esc_html( $nom_complet ); ?></div>
						<?php endif; ?>
						<?php if ( $types_list ) : ?>
							<div class="ga-carte-types"><?php echo esc_html( wp_strip_all_tags( $types_list ) ); ?></div>
						<?php endif; ?>

						<?php if ( $biographie ) : ?>
							<div class="ga-carte-bio"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $biographie ), 18, '…' ) ); ?></div>
						<?php endif; ?>

						<?php if ( $email || $telephone ) : ?>
							<div class="ga-carte-contact">
								<?php if ( $email ) : ?>
									<div>✉ <a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></div>
								<?php endif; ?>
								<?php if ( $telephone ) : ?>
									<div>☎ <a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $telephone ) ); ?>"><?php echo esc_html( $telephone ); ?></a></div>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<a href="<?php echo esc_url( $lien_fiche ); ?>" class="ga-carte-btn">
							Voir la fiche complète
						</a>
					</div>
				</article>
			<?php endwhile; ?>
		</div>
		<?php
		wp_reset_postdata();
	else :
		echo '<p>Aucun artiste ne correspond à votre recherche.</p>';
	endif;

	return ob_get_clean();
}

/**
 * 8. AJAX : Filtrer / rechercher les artistes sans recharger la page
 */
function ga_ajax_filtrer_artistes() {
	check_ajax_referer( 'ga_nonce_action', 'nonce' );

	$filtre_type = isset( $_POST['filtre_type'] ) ? sanitize_text_field( wp_unslash( $_POST['filtre_type'] ) ) : '';
	$recherche   = isset( $_POST['recherche'] ) ? sanitize_text_field( wp_unslash( $_POST['recherche'] ) ) : '';

	wp_send_json_success( [
		'html' => ga_rendre_grille_artistes( $filtre_type, $recherche ),
	] );
}
add_action( 'wp_ajax_ga_filtrer_artistes', 'ga_ajax_filtrer_artistes' );
add_action( 'wp_ajax_nopriv_ga_filtrer_artistes', 'ga_ajax_filtrer_artistes' );

/**
 * 9. Shortcode front-end : [liste_artistes]
 */
function ga_shortcode_liste_artistes( $atts ) {
	$atts = shortcode_atts( [
		'type' => '',
	], $atts, 'liste_artistes' );

	$filtre_actif = isset( $_GET['filtre_type'] ) ? sanitize_text_field( wp_unslash( $_GET['filtre_type'] ) ) : $atts['type'];
	$recherche    = isset( $_GET['recherche_artiste'] ) ? sanitize_text_field( wp_unslash( $_GET['recherche_artiste'] ) ) : '';

	$terms = get_terms( [
		'taxonomy'   => 'type_artiste',
		'hide_empty' => true,
	] );

	$ajax_url = admin_url( 'admin-ajax.php' );
	$nonce    = wp_create_nonce( 'ga_nonce_action' );

	ob_start();
	?>
	<style>
		.ga-recherche-form { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.25rem; }
		.ga-recherche-input { flex: 1; min-width: 220px; padding: 0.55rem 0.9rem; border: 1px solid #ccc; border-radius: 6px; font-size: 0.95rem; }
		.ga-recherche-btn { padding: 0.55rem 1.2rem; background: #111; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 0.95rem; }
		.ga-recherche-btn:hover { background: #333; }
		.ga-recherche-reset { padding: 0.55rem 0.9rem; border: 1px solid #ccc; border-radius: 6px; text-decoration: none; color: inherit; font-size: 0.9rem; display: inline-flex; align-items: center; }
		.ga-recherche-reset:hover { background: #f2f2f2; }
		.ga-filtres { margin-bottom: 1.5rem; display: flex; flex-wrap: wrap; gap: 0.5rem; }
		.ga-filtres a { padding: 0.4rem 0.9rem; border: 1px solid #ccc; border-radius: 20px; text-decoration: none; color: inherit; font-size: 0.9rem; transition: 0.2s; }
		.ga-filtres a:hover, .ga-filtres a.actif { background: #111; color: #fff; border-color: #111; }
		.ga-grille { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1.5rem; }
		.ga-carte { border: 1px solid #e2e2e2; border-radius: 8px; overflow: hidden; background: #fff; display: flex; flex-direction: column; transition: transform 0.2s, box-shadow 0.2s; }
		.ga-carte:hover { transform: translateY(-3px); box-shadow: 0 6px 18px rgba(0,0,0,0.08); }
		.ga-carte-lien { text-decoration: none; color: inherit; display: block; }
		.ga-carte img { width: 100%; height: 250px; object-fit: cover; display: block; }
		.ga-carte-placeholder { width: 100%; height: 250px; background: #f2f2f2; display: flex; align-items: center; justify-content: center; color: #888; font-size: 0.9rem; }
		.ga-carte-contenu { padding: 1.1rem; display: flex; flex-direction: column; flex: 1; }
		.ga-carte-titre { margin: 0 0 0.2rem; font-size: 1.15rem; }
		.ga-carte-titre a { text-decoration: none; color: inherit; }
		.ga-carte-titre a:hover { text-decoration: underline; }
		.ga-carte-soustitre { font-size: 0.85rem; color: #666; margin-bottom: 0.4rem; }
		.ga-carte-types { font-size: 0.85rem; color: #555; font-weight: 600; margin-bottom: 0.6rem; }
		.ga-carte-bio { font-size: 0.88rem; color: #444; margin-bottom: 0.8rem; line-height: 1.45; }
		.ga-carte-contact { font-size: 0.85rem; color: #333; margin-bottom: 0.8rem; line-height: 1.4; }
		.ga-carte-contact a { color: #0066cc; text-decoration: none; }
		.ga-carte-contact a:hover { text-decoration: underline; }
		.ga-carte-btn { margin-top: auto; display: inline-block; padding: 0.45rem 0.9rem; background: #111; color: #fff !important; text-decoration: none; border-radius: 4px; font-size: 0.85rem; text-align: center; }
		.ga-carte-btn:hover { background: #333; }
		.ga-chargement { opacity: 0.55; pointer-events: none; transition: opacity 0.15s; }
	</style>

	<div class="ga-annuaire" id="ga-annuaire-app" data-ajax-url="<?php echo esc_url( $ajax_url ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>" data-fixed-type="<?php echo esc_attr( $atts['type'] ); ?>">
		<form method="get" class="ga-recherche-form" role="search" aria-label="Rechercher un artiste">
			<?php if ( ! empty( $filtre_actif ) && empty( $atts['type'] ) ) : ?>
				<input type="hidden" name="filtre_type" value="<?php echo esc_attr( $filtre_actif ); ?>">
			<?php endif; ?>
			<input
				type="search"
				name="recherche_artiste"
				class="ga-recherche-input"
				placeholder="Rechercher un artiste (nom, prénom, nom de scène...)"
				value="<?php echo esc_attr( $recherche ); ?>"
			>
			<button type="submit" class="ga-recherche-btn">Rechercher</button>
			<a href="<?php echo esc_url( remove_query_arg( [ 'recherche_artiste', 'filtre_type' ] ) ); ?>" class="ga-recherche-reset" <?php echo ( '' === $recherche && '' === $filtre_actif ) ? 'style="display:none;"' : ''; ?>>Réinitialiser</a>
		</form>

		<?php if ( empty( $atts['type'] ) && ! is_wp_error( $terms ) && ! empty( $terms ) ) : ?>
			<nav class="ga-filtres" aria-label="Filtrer les artistes par type">
				<a href="<?php echo esc_url( remove_query_arg( 'filtre_type' ) ); ?>" data-type="" class="<?php echo '' === $filtre_actif ? 'actif' : ''; ?>">Tous</a>
				<?php foreach ( $terms as $term ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'filtre_type', $term->slug ) ); ?>" data-type="<?php echo esc_attr( $term->slug ); ?>" class="<?php echo $filtre_actif === $term->slug ? 'actif' : ''; ?>">
						<?php echo esc_html( $term->name ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<div class="ga-resultats">
			<?php echo ga_rendre_grille_artistes( $filtre_actif, $recherche ); ?>
		</div>
	</div>

	<script>
	(function() {
		const app = document.getElementById('ga-annuaire-app');
		if (!app) return;

		const ajaxUrl = app.dataset.ajaxUrl;
		const nonce = app.dataset.nonce;
		const fixedType = app.dataset.fixedType || '';
		const form = app.querySelector('.ga-recherche-form');
		const inputRecherche = app.querySelector('.ga-recherche-input');
		const resetLink = app.querySelector('.ga-recherche-reset');
		const filtresNav = app.querySelector('.ga-filtres');
		const resultatsBox = app.querySelector('.ga-resultats');

		let currentType = fixedType || (filtresNav ? (filtresNav.querySelector('a.actif')?.dataset.type || '') : '');

		function updateResetVisibility() {
			if (!resetLink) return;
			const hasQuery = (inputRecherche && inputRecherche.value.trim() !== '') || (!fixedType && currentType !== '');
			resetLink.style.display = hasQuery ? 'inline-flex' : 'none';
		}

		function chargerGrilleAJAX() {
			const rechercheVal = inputRecherche ? inputRecherche.value.trim() : '';
			resultatsBox.classList.add('ga-chargement');
			updateResetVisibility();

			const params = new URLSearchParams();
			params.append('action', 'ga_filtrer_artistes');
			params.append('nonce', nonce);
			params.append('filtre_type', currentType);
			params.append('recherche', rechercheVal);

			fetch(ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: params.toString()
			})
			.then(res => res.json())
			.then(data => {
				if (data && data.success && data.data && typeof data.data.html === 'string') {
					resultatsBox.innerHTML = data.data.html;
				}
			})
			.catch(() => {})
			.finally(() => {
				resultatsBox.classList.remove('ga-chargement');
			});
		}

		if (filtresNav) {
			filtresNav.addEventListener('click', function(e) {
				const link = e.target.closest('a[data-type]');
				if (!link) return;
				e.preventDefault();
				currentType = link.dataset.type || '';
				filtresNav.querySelectorAll('a').forEach(a => a.classList.toggle('actif', a === link));
				chargerGrilleAJAX();
			});
		}

		if (form) {
			form.addEventListener('submit', function(e) {
				e.preventDefault();
				chargerGrilleAJAX();
			});
		}

		if (resetLink) {
			resetLink.addEventListener('click', function(e) {
				e.preventDefault();
				if (inputRecherche) inputRecherche.value = '';
				if (!fixedType) {
					currentType = '';
					if (filtresNav) {
						filtresNav.querySelectorAll('a').forEach((a, idx) => a.classList.toggle('actif', idx === 0));
					}
				}
				chargerGrilleAJAX();
			});
		}
	})();
	</script>
	<?php
	return ob_get_clean();
}
add_shortcode( 'liste_artistes', 'ga_shortcode_liste_artistes' );

/**
 * 10. Mise en forme automatique de la page dédiée d'un artiste (/artistes/nom-artiste/)
 */
function ga_enrichir_fiche_artiste( string $content ): string {
	if ( ! is_singular( 'artiste' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$id          = get_the_ID();
	$prenom      = get_post_meta( $id, '_artiste_prenom', true );
	$nom         = get_post_meta( $id, '_artiste_nom', true );
	$nom_scene   = get_post_meta( $id, '_artiste_nom_scene', true );
	$email       = get_post_meta( $id, '_artiste_email', true );
	$telephone   = get_post_meta( $id, '_artiste_telephone', true );
	$biographie  = get_post_meta( $id, '_artiste_biographie', true );
	$types_list  = get_the_term_list( $id, 'type_artiste', '', ', ' );
	$nom_complet = trim( $prenom . ' ' . $nom );

	$texte_bio = '' !== $biographie ? wpautop( $biographie ) : $content;

	ob_start();
	?>
	<style>
		.ga-fiche-entete { display: flex; flex-wrap: wrap; gap: 1.5rem; align-items: flex-start; padding: 1.5rem; background: #f8f9fa; border: 1px solid #e2e2e2; border-radius: 8px; margin-bottom: 1.5rem; }
		.ga-fiche-infos p { margin: 0.45rem 0; font-size: 1rem; }
		.ga-fiche-bio h3 { margin-top: 0; }
		.ga-fiche-retour { margin-top: 2rem; }
		.ga-fiche-retour a { display: inline-block; padding: 0.5rem 1rem; background: #111; color: #fff !important; text-decoration: none; border-radius: 5px; font-size: 0.9rem; }
		.ga-fiche-retour a:hover { background: #333; }
	</style>

	<div class="ga-fiche-entete">
		<div class="ga-fiche-infos">
			<?php if ( $nom_scene && $nom_complet ) : ?>
				<p><strong>Identité :</strong> <?php echo esc_html( $nom_complet ); ?></p>
			<?php endif; ?>
			<?php if ( $types_list ) : ?>
				<p><strong>Spécialité(s) :</strong> <?php echo wp_kses_post( $types_list ); ?></p>
			<?php endif; ?>
			<?php if ( $email ) : ?>
				<p><strong>E-mail :</strong> <a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></p>
			<?php endif; ?>
			<?php if ( $telephone ) : ?>
				<p><strong>Téléphone :</strong> <a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $telephone ) ); ?>"><?php echo esc_html( $telephone ); ?></a></p>
			<?php endif; ?>
		</div>
	</div>

	<?php if ( ! empty( $texte_bio ) ) : ?>
		<div class="ga-fiche-bio">
			<h3>Biographie</h3>
			<?php echo wp_kses_post( $texte_bio ); ?>
		</div>
	<?php endif; ?>

	<p class="ga-fiche-retour">
		<a href="javascript:history.back()">← Retour à la liste des artistes</a>
	</p>
	<?php
	return ob_get_clean();
}
add_filter( 'the_content', 'ga_enrichir_fiche_artiste' );