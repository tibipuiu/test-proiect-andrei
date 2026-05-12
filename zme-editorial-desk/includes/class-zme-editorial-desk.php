<?php
/**
 * Main plugin class.
 *
 * @package ZME_Editorial_Desk
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ZME Editorial Desk.
 */
class ZME_Editorial_Desk {
	const POST_TYPE      = 'zme_assignment';
	const OPTION_KEY     = 'zme_ed_settings';
	const NONCE_ACTION   = 'zme_ed_save_assignment';
	const COMMENT_ACTION = 'zme_ed_add_comment';

	/**
	 * Singleton instance.
	 *
	 * @var ZME_Editorial_Desk|null
	 */
	private static $instance = null;

	/**
	 * Assignment type labels.
	 *
	 * @var array
	 */
	private $types = array(
		'first_edit'      => 'First edit',
		'second_edit'     => 'Second edit',
		'fact_check'      => 'Fact-check',
		'seo_review'      => 'SEO review',
		'headline_review' => 'Headline review',
		'image_review'    => 'Image review',
		'social_copy'     => 'Social copy',
		'newsletter_copy' => 'Newsletter copy',
		'final_approval'  => 'Final approval',
		'rewrite_request' => 'Rewrite request',
		'general_task'    => 'General task',
	);

	/**
	 * Status labels.
	 *
	 * @var array
	 */
	private $statuses = array(
		'not_started'        => 'Not started',
		'in_progress'        => 'In progress',
		'waiting_for_writer' => 'Waiting for writer',
		'waiting_for_editor' => 'Waiting for editor',
		'needs_revision'     => 'Needs revision',
		'ready_for_review'   => 'Ready for review',
		'approved'           => 'Approved',
		'completed'          => 'Completed',
		'blocked'            => 'Blocked',
		'cancelled'          => 'Cancelled',
	);

	/**
	 * Priority labels.
	 *
	 * @var array
	 */
	private $priorities = array(
		'low'    => 'Low',
		'normal' => 'Normal',
		'high'   => 'High',
		'urgent' => 'Urgent',
	);

	/**
	 * Get singleton instance.
	 *
	 * @return ZME_Editorial_Desk
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'handle_form_actions' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_assignment_meta' ), 10, 2 );
		add_filter( 'wp_insert_post_data', array( $this, 'protect_assignment_content_for_assignees' ), 10, 2 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'assignment_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'assignment_column_content' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'assignment_row_actions' ), 10, 2 );
		add_filter( 'user_has_cap', array( $this, 'allow_assignee_read_access' ), 10, 4 );
		add_action( 'pre_get_posts', array( $this, 'restrict_assignment_admin_query' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'dashboard_widget' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
	}

	/**
	 * Plugin activation.
	 *
	 * @return void
	 */
	public static function activate() {
		self::instance()->register_post_type();
		flush_rewrite_rules();
	}

	/**
	 * Register the private assignment post type.
	 *
	 * @return void
	 */
	public function register_post_type() {
		$labels = array(
			'name'               => __( 'Editorial Assignments', 'zme-editorial-desk' ),
			'singular_name'      => __( 'Editorial Assignment', 'zme-editorial-desk' ),
			'add_new_item'       => __( 'New Assignment', 'zme-editorial-desk' ),
			'edit_item'          => __( 'Edit Assignment', 'zme-editorial-desk' ),
			'all_items'          => __( 'All Assignments', 'zme-editorial-desk' ),
			'not_found'          => __( 'No assignments found.', 'zme-editorial-desk' ),
			'not_found_in_trash' => __( 'No assignments found in Trash.', 'zme-editorial-desk' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => $labels,
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor' ),
				'capability_type'     => 'post',
				'capabilities'        => array(
					'create_posts' => 'edit_others_posts',
				),
				'map_meta_cap'        => true,
			)
		);
	}

	/**
	 * Register admin menu pages.
	 *
	 * @return void
	 */
	public function admin_menu() {
		add_menu_page(
			__( 'Editorial Desk', 'zme-editorial-desk' ),
			__( 'Editorial Desk', 'zme-editorial-desk' ),
			'read',
			'zme-editorial-desk',
			array( $this, 'render_all_assignments_page' ),
			'dashicons-clipboard',
			26
		);

		add_submenu_page(
			'zme-editorial-desk',
			__( 'All Assignments', 'zme-editorial-desk' ),
			__( 'All Assignments', 'zme-editorial-desk' ),
			'edit_others_posts',
			'zme-editorial-desk',
			array( $this, 'render_all_assignments_page' )
		);

		add_submenu_page(
			'zme-editorial-desk',
			__( 'My Assignments', 'zme-editorial-desk' ),
			__( 'My Assignments', 'zme-editorial-desk' ),
			'read',
			'zme-ed-my-assignments',
			array( $this, 'render_my_assignments_page' )
		);

		add_submenu_page(
			'zme-editorial-desk',
			__( 'New Assignment', 'zme-editorial-desk' ),
			__( 'New Assignment', 'zme-editorial-desk' ),
			'edit_others_posts',
			'post-new.php?post_type=' . self::POST_TYPE
		);

		add_submenu_page(
			'zme-editorial-desk',
			__( 'Settings', 'zme-editorial-desk' ),
			__( 'Settings', 'zme-editorial-desk' ),
			'manage_options',
			'zme-ed-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'zme_ed_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => $this->default_settings(),
			)
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	private function default_settings() {
		return array(
			'email_notifications'    => 1,
			'notification_emails'    => '',
			'due_soon_hours'         => 48,
			'default_priority'       => 'normal',
			'authors_can_view'       => 1,
			'authors_can_comment'    => 1,
			'overdue_reminders'      => 0,
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	private function settings() {
		$settings = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( is_array( $settings ) ? $settings : array(), $this->default_settings() );
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $input Input settings.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();

		$emails = array_filter(
			array_map(
				'trim',
				preg_split( '/[\r\n,]+/', isset( $input['notification_emails'] ) ? (string) $input['notification_emails'] : '' )
			)
		);

		$emails = array_filter( $emails, 'is_email' );

		return array(
			'email_notifications' => empty( $input['email_notifications'] ) ? 0 : 1,
			'notification_emails' => implode( "\n", $emails ),
			'due_soon_hours'      => max( 1, absint( isset( $input['due_soon_hours'] ) ? $input['due_soon_hours'] : 48 ) ),
			'default_priority'    => $this->valid_key( isset( $input['default_priority'] ) ? $input['default_priority'] : 'normal', $this->priorities, 'normal' ),
			'authors_can_view'    => empty( $input['authors_can_view'] ) ? 0 : 1,
			'authors_can_comment' => empty( $input['authors_can_comment'] ) ? 0 : 1,
			'overdue_reminders'   => empty( $input['overdue_reminders'] ) ? 0 : 1,
		);
	}

	/**
	 * Enqueue small admin styles.
	 *
	 * @param string $hook Current admin hook.
	 * @return void
	 */
	public function admin_assets( $hook ) {
		$screen = get_current_screen();

		if ( ! $screen || ( self::POST_TYPE !== $screen->post_type && false === strpos( $hook, 'zme-ed' ) && false === strpos( $hook, 'zme-editorial-desk' ) ) ) {
			return;
		}

		wp_register_style( 'zme-ed-admin', false, array(), ZME_ED_VERSION );
		wp_enqueue_style( 'zme-ed-admin' );
		wp_add_inline_style(
			'zme-ed-admin',
			'.zme-ed-grid{display:grid;grid-template-columns:160px minmax(0,1fr);gap:10px 14px;max-width:760px}.zme-ed-grid label{font-weight:600}.zme-ed-table .status-completed{color:#167c37}.zme-ed-table .priority-urgent{font-weight:700;color:#b32d2e}.zme-ed-comment,.zme-ed-log{border-bottom:1px solid #dcdcde;padding:10px 0}.zme-ed-muted{color:#646970}.zme-ed-dashboard-list{margin:0}.zme-ed-dashboard-list li{margin:0 0 8px}.zme-ed-badge{display:inline-block;padding:2px 7px;border-radius:4px;background:#f0f0f1}.zme-ed-danger{color:#b32d2e;font-weight:600}.zme-ed-actions{margin:12px 0}.zme-ed-filters{display:flex;gap:8px;align-items:end;flex-wrap:wrap;margin:14px 0}.zme-ed-filters label{display:flex;flex-direction:column;gap:4px}.zme-ed-widefat td,.zme-ed-widefat th{vertical-align:top}'
		);

		if ( self::POST_TYPE === $screen->post_type && ! current_user_can( 'edit_others_posts' ) ) {
			wp_add_inline_style( 'zme-ed-admin', '#titlediv,#postdivrich,#submitdiv{display:none}' );
		}
	}

	/**
	 * Add meta boxes.
	 *
	 * @return void
	 */
	public function add_meta_boxes() {
		add_meta_box( 'zme_ed_details', __( 'Assignment Details', 'zme-editorial-desk' ), array( $this, 'render_details_metabox' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'zme_ed_related_post', __( 'Related Post', 'zme-editorial-desk' ), array( $this, 'render_related_post_metabox' ), self::POST_TYPE, 'side', 'default' );
		add_meta_box( 'zme_ed_assigned_user', __( 'Assigned User', 'zme-editorial-desk' ), array( $this, 'render_assigned_user_metabox' ), self::POST_TYPE, 'side', 'default' );
		add_meta_box( 'zme_ed_status_priority', __( 'Status and Priority', 'zme-editorial-desk' ), array( $this, 'render_status_priority_metabox' ), self::POST_TYPE, 'side', 'default' );
		add_meta_box( 'zme_ed_deadline', __( 'Deadline', 'zme-editorial-desk' ), array( $this, 'render_deadline_metabox' ), self::POST_TYPE, 'side', 'default' );
		add_meta_box( 'zme_ed_internal_notes', __( 'Internal Notes', 'zme-editorial-desk' ), array( $this, 'render_internal_notes_metabox' ), self::POST_TYPE, 'normal', 'default' );
		add_meta_box( 'zme_ed_comments', __( 'Editorial Comments / Discussion', 'zme-editorial-desk' ), array( $this, 'render_comments_metabox' ), self::POST_TYPE, 'normal', 'default' );
		add_meta_box( 'zme_ed_activity', __( 'Activity Log', 'zme-editorial-desk' ), array( $this, 'render_activity_metabox' ), self::POST_TYPE, 'normal', 'default' );

		foreach ( get_post_types( array( 'public' => true ), 'names' ) as $post_type ) {
			add_meta_box( 'zme_ed_post_assignments', __( 'Editorial Assignments', 'zme-editorial-desk' ), array( $this, 'render_post_assignments_metabox' ), $post_type, 'side', 'default' );
		}
	}

	/**
	 * Render assignment details meta box.
	 *
	 * @param WP_Post $post Assignment post.
	 * @return void
	 */
	public function render_details_metabox( $post ) {
		wp_nonce_field( self::NONCE_ACTION, 'zme_ed_nonce' );

		$meta = $this->assignment_meta( $post->ID );

		if ( ! current_user_can( 'edit_others_posts' ) ) {
			?>
			<div class="zme-ed-grid">
				<strong><?php esc_html_e( 'Description', 'zme-editorial-desk' ); ?></strong>
				<div><?php echo wp_kses_post( wpautop( $post->post_content ) ); ?></div>

				<strong><?php esc_html_e( 'Assignment type', 'zme-editorial-desk' ); ?></strong>
				<div><?php echo esc_html( $this->label( $meta['type'], $this->types ) ); ?></div>
			</div>
			<?php
			return;
		}
		?>
		<div class="zme-ed-grid">
			<label for="zme_assignment_type"><?php esc_html_e( 'Assignment type', 'zme-editorial-desk' ); ?></label>
			<?php $this->select_field( 'zme_assignment_type', $this->types, $meta['type'] ); ?>
		</div>
		<?php
	}

	/**
	 * Render related post meta box.
	 *
	 * @param WP_Post $post Assignment post.
	 * @return void
	 */
	public function render_related_post_metabox( $post ) {
		$meta = $this->assignment_meta( $post->ID );
		if ( current_user_can( 'edit_others_posts' ) ) {
			$this->post_select_field( 'zme_related_post_id', $meta['related_post_id'] );
			return;
		}

		echo wp_kses_post( $this->related_post_link( $meta['related_post_id'] ) );
	}

	/**
	 * Render assigned user meta box.
	 *
	 * @param WP_Post $post Assignment post.
	 * @return void
	 */
	public function render_assigned_user_metabox( $post ) {
		$meta = $this->assignment_meta( $post->ID );
		if ( current_user_can( 'edit_others_posts' ) ) {
			$this->user_select_field( 'zme_assigned_user_id', $meta['assigned_user_id'] );
			return;
		}

		echo esc_html( $this->user_name( $meta['assigned_user_id'] ) );
	}

	/**
	 * Render status and priority meta box.
	 *
	 * @param WP_Post $post Assignment post.
	 * @return void
	 */
	public function render_status_priority_metabox( $post ) {
		$meta = $this->assignment_meta( $post->ID );
		if ( current_user_can( 'edit_others_posts' ) ) {
			echo '<p><label for="zme_assignment_status"><strong>' . esc_html__( 'Status', 'zme-editorial-desk' ) . '</strong></label><br>';
			$this->select_field( 'zme_assignment_status', $this->statuses, $meta['status'] );
			echo '</p><p><label for="zme_assignment_priority"><strong>' . esc_html__( 'Priority', 'zme-editorial-desk' ) . '</strong></label><br>';
			$this->select_field( 'zme_assignment_priority', $this->priorities, $meta['priority'] );
			echo '</p>';
			return;
		}

		echo '<p><strong>' . esc_html__( 'Status', 'zme-editorial-desk' ) . '</strong><br>' . esc_html( $this->label( $meta['status'], $this->statuses ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Priority', 'zme-editorial-desk' ) . '</strong><br>' . esc_html( $this->label( $meta['priority'], $this->priorities ) ) . '</p>';
	}

	/**
	 * Render deadline meta box.
	 *
	 * @param WP_Post $post Assignment post.
	 * @return void
	 */
	public function render_deadline_metabox( $post ) {
		$meta = $this->assignment_meta( $post->ID );
		if ( current_user_can( 'edit_others_posts' ) ) {
			echo '<input type="date" id="zme_deadline" name="zme_deadline" value="' . esc_attr( $meta['deadline'] ) . '">';
			return;
		}

		echo esc_html( $this->deadline_label( $meta['deadline'] ) );
	}

	/**
	 * Render internal notes meta box.
	 *
	 * @param WP_Post $post Assignment post.
	 * @return void
	 */
	public function render_internal_notes_metabox( $post ) {
		$meta = $this->assignment_meta( $post->ID );
		if ( current_user_can( 'edit_others_posts' ) ) {
			echo '<textarea id="zme_internal_notes" name="zme_internal_notes" rows="5" class="large-text">' . esc_textarea( $meta['internal_notes'] ) . '</textarea>';
			return;
		}

		echo nl2br( esc_html( $meta['internal_notes'] ) );
	}

	/**
	 * Render comments meta box.
	 *
	 * @param WP_Post $post Assignment post.
	 * @return void
	 */
	public function render_comments_metabox( $post ) {
		$comments = $this->get_comments( $post->ID );

		if ( empty( $comments ) ) {
			echo '<p class="zme-ed-muted">' . esc_html__( 'No internal comments yet.', 'zme-editorial-desk' ) . '</p>';
		} else {
			foreach ( $comments as $comment ) {
				?>
				<div class="zme-ed-comment">
					<strong><?php echo esc_html( $comment['author_name'] ); ?></strong>
					<span class="zme-ed-muted"><?php echo esc_html( $this->format_datetime( $comment['timestamp'] ) ); ?></span>
					<p><?php echo nl2br( esc_html( $comment['text'] ) ); ?></p>
				</div>
				<?php
			}
		}

		if ( $this->current_user_can_comment( $post->ID ) ) {
			?>
			<form method="post" class="zme-ed-actions">
				<?php wp_nonce_field( self::COMMENT_ACTION, 'zme_ed_comment_nonce' ); ?>
				<input type="hidden" name="zme_ed_action" value="add_comment">
				<input type="hidden" name="assignment_id" value="<?php echo esc_attr( $post->ID ); ?>">
				<textarea name="zme_comment_text" rows="4" class="large-text" required></textarea>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Add comment', 'zme-editorial-desk' ); ?></button></p>
			</form>
			<?php
		}
	}

	/**
	 * Render activity log meta box.
	 *
	 * @param WP_Post $post Assignment post.
	 * @return void
	 */
	public function render_activity_metabox( $post ) {
		$log = $this->get_activity_log( $post->ID );

		if ( empty( $log ) ) {
			echo '<p class="zme-ed-muted">' . esc_html__( 'No activity recorded yet.', 'zme-editorial-desk' ) . '</p>';
			return;
		}

		foreach ( $log as $entry ) {
			$user = get_userdata( absint( $entry['user_id'] ) );
			?>
			<div class="zme-ed-log">
				<strong><?php echo esc_html( isset( $entry['event'] ) ? $entry['event'] : '' ); ?></strong>
				<span class="zme-ed-muted">
					<?php
					echo esc_html( $this->format_datetime( isset( $entry['timestamp'] ) ? $entry['timestamp'] : '' ) );
					if ( $user ) {
						echo ' ' . esc_html__( 'by', 'zme-editorial-desk' ) . ' ' . esc_html( $user->display_name );
					}
					?>
				</span>
				<div><?php echo esc_html( isset( $entry['description'] ) ? $entry['description'] : '' ); ?></div>
			</div>
			<?php
		}
	}

	/**
	 * Render linked assignments on post edit screens.
	 *
	 * @param WP_Post $post Related post.
	 * @return void
	 */
	public function render_post_assignments_metabox( $post ) {
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return;
		}

		$assignments = $this->query_assignments(
			array(
				'meta_query' => array(
					array(
						'key'   => '_zme_related_post_id',
						'value' => $post->ID,
					),
				),
				'posts_per_page' => 8,
			)
		);

		if ( empty( $assignments ) ) {
			echo '<p class="zme-ed-muted">' . esc_html__( 'No assignments linked to this post.', 'zme-editorial-desk' ) . '</p>';
		} else {
			echo '<ul>';
			foreach ( $assignments as $assignment ) {
				$meta    = $this->assignment_meta( $assignment->ID );
				$user    = get_userdata( $meta['assigned_user_id'] );
				$comment = $this->latest_comment( $assignment->ID );
				echo '<li>';
				echo '<a href="' . esc_url( get_edit_post_link( $assignment->ID ) ) . '">' . esc_html( get_the_title( $assignment ) ) . '</a><br>';
				echo esc_html( $user ? $user->display_name : __( 'Unassigned', 'zme-editorial-desk' ) ) . ' &middot; ';
				echo esc_html( $this->label( $meta['status'], $this->statuses ) ) . ' &middot; ';
				echo esc_html( $this->label( $meta['priority'], $this->priorities ) );
				if ( $meta['deadline'] ) {
					echo '<br>' . esc_html__( 'Deadline:', 'zme-editorial-desk' ) . ' ' . esc_html( $meta['deadline'] );
				}
				if ( $comment ) {
					echo '<br><span class="zme-ed-muted">' . esc_html( wp_trim_words( $comment['text'], 12 ) ) . '</span>';
				}
				echo '</li>';
			}
			echo '</ul>';
		}

		if ( current_user_can( 'edit_others_posts' ) ) {
			$url = add_query_arg(
				array(
					'post_type'        => self::POST_TYPE,
					'zme_related_post' => $post->ID,
				),
				admin_url( 'post-new.php' )
			);
			echo '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Create linked assignment', 'zme-editorial-desk' ) . '</a></p>';
		}
	}

	/**
	 * Save assignment meta.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post Post object.
	 * @return void
	 */
	public function save_assignment_meta( $post_id, $post ) {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['zme_ed_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['zme_ed_nonce'] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'edit_others_posts' ) ) {
			return;
		}

		$old = $this->assignment_meta( $post_id );
		$new = $this->sanitize_assignment_input( $_POST );
		$is_new_assignment = empty( $old['created_by'] );

		foreach ( $new as $key => $value ) {
			update_post_meta( $post_id, '_zme_' . $key, $value );
		}

		if ( $is_new_assignment ) {
			update_post_meta( $post_id, '_zme_created_by', get_current_user_id() );
			$this->add_activity( $post_id, 'assignment_created', __( 'Assignment created.', 'zme-editorial-desk' ) );
			$this->notify_assignment( $post_id, 'created' );
		}

		update_post_meta( $post_id, '_zme_last_updated_by', get_current_user_id() );

		$this->log_changes( $post_id, $old, $new );

		if ( 'completed' === $new['status'] && 'completed' !== $old['status'] ) {
			update_post_meta( $post_id, '_zme_date_completed', current_time( 'mysql' ) );
			$this->add_activity( $post_id, 'assignment_completed', __( 'Assignment marked as completed.', 'zme-editorial-desk' ) );
		}

		if ( 'completed' !== $new['status'] ) {
			delete_post_meta( $post_id, '_zme_date_completed' );
		}

		if ( ! $is_new_assignment && ( $old['assigned_user_id'] !== $new['assigned_user_id'] || $old['status'] !== $new['status'] || $old['priority'] !== $new['priority'] || $old['deadline'] !== $new['deadline'] ) ) {
			$this->notify_assignment( $post_id, 'updated' );
		}
	}

	/**
	 * Keep assignee access read/comment-only on the native edit screen.
	 *
	 * WordPress requires edit_post to open the assignment screen, so this protects
	 * core post fields if an assigned author submits the form.
	 *
	 * @param array $data Sanitized post data.
	 * @param array $postarr Raw post array.
	 * @return array
	 */
	public function protect_assignment_content_for_assignees( $data, $postarr ) {
		if ( empty( $postarr['ID'] ) || self::POST_TYPE !== get_post_type( absint( $postarr['ID'] ) ) || current_user_can( 'edit_others_posts' ) ) {
			return $data;
		}

		$assignment_id = absint( $postarr['ID'] );
		$assigned_id   = absint( get_post_meta( $assignment_id, '_zme_assigned_user_id', true ) );

		if ( $assigned_id !== get_current_user_id() ) {
			return $data;
		}

		$existing = get_post( $assignment_id );
		if ( ! $existing ) {
			return $data;
		}

		$data['post_title']   = $existing->post_title;
		$data['post_content'] = $existing->post_content;
		$data['post_excerpt'] = $existing->post_excerpt;
		$data['post_status']  = $existing->post_status;
		$data['post_name']    = $existing->post_name;

		return $data;
	}

	/**
	 * Handle comment form actions.
	 *
	 * @return void
	 */
	public function handle_form_actions() {
		if ( ! is_admin() || empty( $_POST['zme_ed_action'] ) || 'add_comment' !== $_POST['zme_ed_action'] ) {
			return;
		}

		$assignment_id = isset( $_POST['assignment_id'] ) ? absint( $_POST['assignment_id'] ) : 0;

		if ( ! $assignment_id || self::POST_TYPE !== get_post_type( $assignment_id ) ) {
			wp_die( esc_html__( 'Invalid assignment.', 'zme-editorial-desk' ) );
		}

		if ( ! isset( $_POST['zme_ed_comment_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['zme_ed_comment_nonce'] ) ), self::COMMENT_ACTION ) ) {
			wp_die( esc_html__( 'Security check failed.', 'zme-editorial-desk' ) );
		}

		if ( ! $this->current_user_can_comment( $assignment_id ) ) {
			wp_die( esc_html__( 'You do not have permission to comment on this assignment.', 'zme-editorial-desk' ) );
		}

		$text = isset( $_POST['zme_comment_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['zme_comment_text'] ) ) : '';
		if ( '' === trim( $text ) ) {
			wp_safe_redirect( get_edit_post_link( $assignment_id, 'raw' ) );
			exit;
		}

		$user     = wp_get_current_user();
		$comments = $this->get_comments( $assignment_id );
		$comments[] = array(
			'author_id'   => get_current_user_id(),
			'author_name' => $user->display_name,
			'timestamp'   => current_time( 'mysql' ),
			'text'        => $text,
		);

		update_post_meta( $assignment_id, '_zme_comments', $comments );
		update_post_meta( $assignment_id, '_zme_last_updated_by', get_current_user_id() );
		$this->add_activity( $assignment_id, 'comment_added', __( 'A new internal comment was added.', 'zme-editorial-desk' ) );
		$this->notify_assignment( $assignment_id, 'comment' );

		wp_safe_redirect( get_edit_post_link( $assignment_id, 'raw' ) );
		exit;
	}

	/**
	 * Sanitize assignment form input.
	 *
	 * @param array $input Raw input.
	 * @return array
	 */
	private function sanitize_assignment_input( $input ) {
		$related_post_id  = isset( $input['zme_related_post_id'] ) ? absint( $input['zme_related_post_id'] ) : 0;
		$assigned_user_id = isset( $input['zme_assigned_user_id'] ) ? absint( $input['zme_assigned_user_id'] ) : 0;
		$deadline         = isset( $input['zme_deadline'] ) ? sanitize_text_field( wp_unslash( $input['zme_deadline'] ) ) : '';

		if ( $related_post_id && ! get_post( $related_post_id ) ) {
			$related_post_id = 0;
		}

		if ( $assigned_user_id && ! get_userdata( $assigned_user_id ) ) {
			$assigned_user_id = 0;
		}

		if ( $deadline && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $deadline ) ) {
			$deadline = '';
		}

		$settings = $this->settings();

		return array(
			'type'             => $this->valid_key( isset( $input['zme_assignment_type'] ) ? sanitize_key( wp_unslash( $input['zme_assignment_type'] ) ) : 'general_task', $this->types, 'general_task' ),
			'related_post_id'  => $related_post_id,
			'assigned_user_id' => $assigned_user_id,
			'status'           => $this->valid_key( isset( $input['zme_assignment_status'] ) ? sanitize_key( wp_unslash( $input['zme_assignment_status'] ) ) : 'not_started', $this->statuses, 'not_started' ),
			'priority'         => $this->valid_key( isset( $input['zme_assignment_priority'] ) ? sanitize_key( wp_unslash( $input['zme_assignment_priority'] ) ) : $settings['default_priority'], $this->priorities, $settings['default_priority'] ),
			'deadline'         => $deadline,
			'internal_notes'   => isset( $input['zme_internal_notes'] ) ? sanitize_textarea_field( wp_unslash( $input['zme_internal_notes'] ) ) : '',
		);
	}

	/**
	 * Get normalized assignment meta.
	 *
	 * @param int $assignment_id Assignment ID.
	 * @return array
	 */
	private function assignment_meta( $assignment_id ) {
		$settings = $this->settings();

		return array(
			'type'             => $this->valid_key( get_post_meta( $assignment_id, '_zme_type', true ), $this->types, 'general_task' ),
			'related_post_id'  => absint( get_post_meta( $assignment_id, '_zme_related_post_id', true ) ),
			'assigned_user_id' => absint( get_post_meta( $assignment_id, '_zme_assigned_user_id', true ) ),
			'created_by'       => absint( get_post_meta( $assignment_id, '_zme_created_by', true ) ),
			'status'           => $this->valid_key( get_post_meta( $assignment_id, '_zme_status', true ), $this->statuses, 'not_started' ),
			'priority'         => $this->valid_key( get_post_meta( $assignment_id, '_zme_priority', true ), $this->priorities, $settings['default_priority'] ),
			'deadline'         => sanitize_text_field( get_post_meta( $assignment_id, '_zme_deadline', true ) ),
			'internal_notes'   => sanitize_textarea_field( get_post_meta( $assignment_id, '_zme_internal_notes', true ) ),
			'date_completed'   => sanitize_text_field( get_post_meta( $assignment_id, '_zme_date_completed', true ) ),
			'last_updated_by'  => absint( get_post_meta( $assignment_id, '_zme_last_updated_by', true ) ),
		);
	}

	/**
	 * Log important meta changes.
	 *
	 * @param int   $post_id Assignment ID.
	 * @param array $old Old meta.
	 * @param array $new New meta.
	 * @return void
	 */
	private function log_changes( $post_id, $old, $new ) {
		$map = array(
			'assigned_user_id' => 'assigned_user_changed',
			'status'           => 'status_changed',
			'priority'         => 'priority_changed',
			'deadline'         => 'deadline_changed',
			'related_post_id'  => 'related_post_changed',
		);

		foreach ( $map as $field => $event ) {
			if ( (string) $old[ $field ] !== (string) $new[ $field ] ) {
				$this->add_activity( $post_id, $event, $this->change_description( $field, $old[ $field ], $new[ $field ] ) );
			}
		}
	}

	/**
	 * Build change description.
	 *
	 * @param string $field Field name.
	 * @param mixed  $old Old value.
	 * @param mixed  $new New value.
	 * @return string
	 */
	private function change_description( $field, $old, $new ) {
		switch ( $field ) {
			case 'assigned_user_id':
				return sprintf(
					/* translators: 1: old user, 2: new user */
					__( 'Assigned user changed from %1$s to %2$s.', 'zme-editorial-desk' ),
					$this->user_name( $old ),
					$this->user_name( $new )
				);
			case 'status':
				return sprintf(
					/* translators: 1: old status, 2: new status */
					__( 'Status changed from %1$s to %2$s.', 'zme-editorial-desk' ),
					$this->label( $old, $this->statuses ),
					$this->label( $new, $this->statuses )
				);
			case 'priority':
				return sprintf(
					/* translators: 1: old priority, 2: new priority */
					__( 'Priority changed from %1$s to %2$s.', 'zme-editorial-desk' ),
					$this->label( $old, $this->priorities ),
					$this->label( $new, $this->priorities )
				);
			case 'deadline':
				return sprintf(
					/* translators: 1: old deadline, 2: new deadline */
					__( 'Deadline changed from %1$s to %2$s.', 'zme-editorial-desk' ),
					$old ? $old : __( 'none', 'zme-editorial-desk' ),
					$new ? $new : __( 'none', 'zme-editorial-desk' )
				);
			case 'related_post_id':
				return sprintf(
					/* translators: 1: old post, 2: new post */
					__( 'Related post changed from %1$s to %2$s.', 'zme-editorial-desk' ),
					$this->post_title( $old ),
					$this->post_title( $new )
				);
			default:
				return __( 'Assignment updated.', 'zme-editorial-desk' );
		}
	}

	/**
	 * Add an activity entry.
	 *
	 * @param int    $assignment_id Assignment ID.
	 * @param string $event Event type.
	 * @param string $description Event description.
	 * @return void
	 */
	private function add_activity( $assignment_id, $event, $description ) {
		$log   = $this->get_activity_log( $assignment_id );
		$log[] = array(
			'timestamp'   => current_time( 'mysql' ),
			'user_id'     => get_current_user_id(),
			'event'       => sanitize_key( $event ),
			'description' => sanitize_text_field( $description ),
		);

		update_post_meta( $assignment_id, '_zme_activity_log', array_slice( $log, -200 ) );
	}

	/**
	 * Get activity log.
	 *
	 * @param int $assignment_id Assignment ID.
	 * @return array
	 */
	private function get_activity_log( $assignment_id ) {
		$log = get_post_meta( $assignment_id, '_zme_activity_log', true );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Get internal comments.
	 *
	 * @param int $assignment_id Assignment ID.
	 * @return array
	 */
	private function get_comments( $assignment_id ) {
		$comments = get_post_meta( $assignment_id, '_zme_comments', true );
		return is_array( $comments ) ? $comments : array();
	}

	/**
	 * Get latest comment.
	 *
	 * @param int $assignment_id Assignment ID.
	 * @return array|null
	 */
	private function latest_comment( $assignment_id ) {
		$comments = $this->get_comments( $assignment_id );
		if ( empty( $comments ) ) {
			return null;
		}

		return end( $comments );
	}

	/**
	 * Send assignment notifications.
	 *
	 * @param int    $assignment_id Assignment ID.
	 * @param string $event Event name.
	 * @return void
	 */
	private function notify_assignment( $assignment_id, $event ) {
		$settings = $this->settings();
		if ( empty( $settings['email_notifications'] ) ) {
			return;
		}

		$assignment = get_post( $assignment_id );
		if ( ! $assignment ) {
			return;
		}

		$meta       = $this->assignment_meta( $assignment_id );
		$recipients = array();

		if ( $meta['assigned_user_id'] ) {
			$user = get_userdata( $meta['assigned_user_id'] );
			if ( $user && is_email( $user->user_email ) ) {
				$recipients[] = $user->user_email;
			}
		}

		if ( $meta['created_by'] ) {
			$creator = get_userdata( $meta['created_by'] );
			if ( $creator && is_email( $creator->user_email ) ) {
				$recipients[] = $creator->user_email;
			}
		}

		$extra = array_filter( array_map( 'trim', preg_split( '/[\r\n,]+/', $settings['notification_emails'] ) ) );
		$recipients = array_unique( array_filter( array_merge( $recipients, $extra ), 'is_email' ) );

		if ( empty( $recipients ) ) {
			return;
		}

		$subject = sprintf(
			/* translators: 1: event, 2: assignment title */
			__( '[ZME Editorial Desk] Assignment %1$s: %2$s', 'zme-editorial-desk' ),
			$event,
			get_the_title( $assignment )
		);

		$related = $meta['related_post_id'] ? get_edit_post_link( $meta['related_post_id'], 'raw' ) : __( 'None', 'zme-editorial-desk' );
		$body    = array(
			sprintf( __( 'Assignment: %s', 'zme-editorial-desk' ), get_the_title( $assignment ) ),
			sprintf( __( 'Event: %s', 'zme-editorial-desk' ), $event ),
			sprintf( __( 'Status: %s', 'zme-editorial-desk' ), $this->label( $meta['status'], $this->statuses ) ),
			sprintf( __( 'Priority: %s', 'zme-editorial-desk' ), $this->label( $meta['priority'], $this->priorities ) ),
			sprintf( __( 'Deadline: %s', 'zme-editorial-desk' ), $meta['deadline'] ? $meta['deadline'] : __( 'None', 'zme-editorial-desk' ) ),
			sprintf( __( 'Related post: %s', 'zme-editorial-desk' ), $related ),
			sprintf( __( 'Open assignment: %s', 'zme-editorial-desk' ), get_edit_post_link( $assignment_id, 'raw' ) ),
		);

		wp_mail( $recipients, $subject, implode( "\n", $body ) );
	}

	/**
	 * Render all assignments page.
	 *
	 * @return void
	 */
	public function render_all_assignments_page() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			$this->render_my_assignments_page();
			return;
		}

		$args        = $this->filtered_query_args();
		$assignments = $this->query_assignments( $args );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Editorial Assignments', 'zme-editorial-desk' ); ?></h1>
			<?php $this->render_filters(); ?>
			<?php $this->render_assignments_table( $assignments, true ); ?>
		</div>
		<?php
	}

	/**
	 * Render my assignments page.
	 *
	 * @return void
	 */
	public function render_my_assignments_page() {
		if ( ! $this->user_can_view_own_assignments() ) {
			wp_die( esc_html__( 'You do not have permission to view assignments.', 'zme-editorial-desk' ) );
		}

		$user_id = get_current_user_id();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'My Assignments', 'zme-editorial-desk' ); ?></h1>
			<?php
			$this->render_assignment_section( __( 'Open assignments', 'zme-editorial-desk' ), $this->query_user_assignments( $user_id, 'open' ) );
			$this->render_assignment_section( __( 'Due soon', 'zme-editorial-desk' ), $this->query_user_assignments( $user_id, 'due_soon' ) );
			$this->render_assignment_section( __( 'Overdue', 'zme-editorial-desk' ), $this->query_user_assignments( $user_id, 'overdue' ) );
			$this->render_assignment_section( __( 'Recently completed', 'zme-editorial-desk' ), $this->query_user_assignments( $user_id, 'completed' ) );
			?>
		</div>
		<?php
	}

	/**
	 * Render a page section.
	 *
	 * @param string $title Section title.
	 * @param array  $assignments Assignments.
	 * @return void
	 */
	private function render_assignment_section( $title, $assignments ) {
		echo '<h2>' . esc_html( $title ) . '</h2>';
		$this->render_assignments_table( $assignments, false );
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change these settings.', 'zme-editorial-desk' ) );
		}

		$settings = $this->settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Editorial Desk Settings', 'zme-editorial-desk' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'zme_ed_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Email notifications', 'zme-editorial-desk' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[email_notifications]" value="1" <?php checked( $settings['email_notifications'] ); ?>> <?php esc_html_e( 'Send assignment emails', 'zme-editorial-desk' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><label for="zme_notification_emails"><?php esc_html_e( 'Default notification emails', 'zme-editorial-desk' ); ?></label></th>
						<td><textarea id="zme_notification_emails" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[notification_emails]" rows="4" class="large-text"><?php echo esc_textarea( $settings['notification_emails'] ); ?></textarea></td>
					</tr>
					<tr>
						<th scope="row"><label for="zme_due_soon_hours"><?php esc_html_e( 'Due-soon window', 'zme-editorial-desk' ); ?></label></th>
						<td><input type="number" min="1" id="zme_due_soon_hours" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[due_soon_hours]" value="<?php echo esc_attr( $settings['due_soon_hours'] ); ?>"> <?php esc_html_e( 'hours', 'zme-editorial-desk' ); ?></td>
					</tr>
					<tr>
						<th scope="row"><label for="zme_default_priority"><?php esc_html_e( 'Default priority', 'zme-editorial-desk' ); ?></label></th>
						<td><?php $this->select_field( self::OPTION_KEY . '[default_priority]', $this->priorities, $settings['default_priority'], 'zme_default_priority' ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Author and contributor access', 'zme-editorial-desk' ); ?></th>
						<td>
							<p><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[authors_can_view]" value="1" <?php checked( $settings['authors_can_view'] ); ?>> <?php esc_html_e( 'Authors and contributors can view their own assignments', 'zme-editorial-desk' ); ?></label></p>
							<p><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[authors_can_comment]" value="1" <?php checked( $settings['authors_can_comment'] ); ?>> <?php esc_html_e( 'Authors and contributors can comment on their own assignments', 'zme-editorial-desk' ); ?></label></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Overdue reminders', 'zme-editorial-desk' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION_KEY ); ?>[overdue_reminders]" value="1" <?php checked( $settings['overdue_reminders'] ); ?>> <?php esc_html_e( 'Enable when WP-Cron reminders are added', 'zme-editorial-desk' ); ?></label></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render filters.
	 *
	 * @return void
	 */
	private function render_filters() {
		?>
		<form method="get" class="zme-ed-filters">
			<input type="hidden" name="page" value="zme-editorial-desk">
			<label><?php esc_html_e( 'Assigned user', 'zme-editorial-desk' ); ?><?php $this->user_select_field( 'assigned_user', isset( $_GET['assigned_user'] ) ? absint( $_GET['assigned_user'] ) : 0, true ); ?></label>
			<label><?php esc_html_e( 'Status', 'zme-editorial-desk' ); ?><?php $this->select_field( 'status', array( '' => __( 'Any', 'zme-editorial-desk' ) ) + $this->statuses, isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '' ); ?></label>
			<label><?php esc_html_e( 'Type', 'zme-editorial-desk' ); ?><?php $this->select_field( 'type', array( '' => __( 'Any', 'zme-editorial-desk' ) ) + $this->types, isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '' ); ?></label>
			<label><?php esc_html_e( 'Priority', 'zme-editorial-desk' ); ?><?php $this->select_field( 'priority', array( '' => __( 'Any', 'zme-editorial-desk' ) ) + $this->priorities, isset( $_GET['priority'] ) ? sanitize_key( wp_unslash( $_GET['priority'] ) ) : '' ); ?></label>
			<label><?php esc_html_e( 'Deadline', 'zme-editorial-desk' ); ?><?php $this->select_field( 'deadline_filter', array( '' => __( 'Any', 'zme-editorial-desk' ), 'overdue' => __( 'Overdue', 'zme-editorial-desk' ), 'due_soon' => __( 'Due soon', 'zme-editorial-desk' ) ), isset( $_GET['deadline_filter'] ) ? sanitize_key( wp_unslash( $_GET['deadline_filter'] ) ) : '' ); ?></label>
			<label><?php esc_html_e( 'Post status', 'zme-editorial-desk' ); ?><?php $this->select_field( 'related_post_status', array( '' => __( 'Any', 'zme-editorial-desk' ), 'draft' => __( 'Draft', 'zme-editorial-desk' ), 'pending' => __( 'Pending', 'zme-editorial-desk' ), 'future' => __( 'Scheduled', 'zme-editorial-desk' ), 'publish' => __( 'Published', 'zme-editorial-desk' ) ), isset( $_GET['related_post_status'] ) ? sanitize_key( wp_unslash( $_GET['related_post_status'] ) ) : '' ); ?></label>
			<button class="button"><?php esc_html_e( 'Filter', 'zme-editorial-desk' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Build filtered query args.
	 *
	 * @return array
	 */
	private function filtered_query_args() {
		$meta_query = array();

		if ( ! empty( $_GET['assigned_user'] ) ) {
			$meta_query[] = array( 'key' => '_zme_assigned_user_id', 'value' => absint( $_GET['assigned_user'] ) );
		}

		foreach ( array( 'status', 'type', 'priority' ) as $field ) {
			if ( ! empty( $_GET[ $field ] ) ) {
				$meta_query[] = array(
					'key'   => '_zme_' . $field,
					'value' => sanitize_key( wp_unslash( $_GET[ $field ] ) ),
				);
			}
		}

		$today = current_time( 'Y-m-d' );
		if ( ! empty( $_GET['deadline_filter'] ) && 'overdue' === $_GET['deadline_filter'] ) {
			$meta_query[] = array(
				'key'     => '_zme_deadline',
				'value'   => $today,
				'compare' => '<',
				'type'    => 'DATE',
			);
		} elseif ( ! empty( $_GET['deadline_filter'] ) && 'due_soon' === $_GET['deadline_filter'] ) {
			$settings = $this->settings();
			$soon     = gmdate( 'Y-m-d', current_time( 'timestamp' ) + ( HOUR_IN_SECONDS * absint( $settings['due_soon_hours'] ) ) );
			$meta_query[] = array(
				'key'     => '_zme_deadline',
				'value'   => array( $today, $soon ),
				'compare' => 'BETWEEN',
				'type'    => 'DATE',
			);
		}

		$args = array(
			'posts_per_page' => 50,
			'meta_query'     => $meta_query,
		);

		if ( ! empty( $_GET['related_post_status'] ) ) {
			$args['related_post_status'] = sanitize_key( wp_unslash( $_GET['related_post_status'] ) );
		}

		return $args;
	}

	/**
	 * Query assignments.
	 *
	 * @param array $args Query args.
	 * @return array
	 */
	private function query_assignments( $args = array() ) {
		$related_status = isset( $args['related_post_status'] ) ? $args['related_post_status'] : '';
		unset( $args['related_post_status'] );

		$defaults = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 20,
			'orderby'        => 'modified',
			'order'          => 'DESC',
		);

		$query = new WP_Query( wp_parse_args( $args, $defaults ) );
		$posts = $query->posts;

		if ( $related_status ) {
			$posts = array_filter(
				$posts,
				function ( $assignment ) use ( $related_status ) {
					$related_id = absint( get_post_meta( $assignment->ID, '_zme_related_post_id', true ) );
					return $related_id && $related_status === get_post_status( $related_id );
				}
			);
		}

		return $posts;
	}

	/**
	 * Query assignments assigned to a user.
	 *
	 * @param int    $user_id User ID.
	 * @param string $bucket Bucket.
	 * @return array
	 */
	private function query_user_assignments( $user_id, $bucket ) {
		$meta_query = array(
			array(
				'key'   => '_zme_assigned_user_id',
				'value' => absint( $user_id ),
			),
		);

		$today = current_time( 'Y-m-d' );

		if ( 'completed' === $bucket ) {
			$meta_query[] = array( 'key' => '_zme_status', 'value' => 'completed' );
		} else {
			$meta_query[] = array( 'key' => '_zme_status', 'value' => array( 'completed', 'cancelled' ), 'compare' => 'NOT IN' );
		}

		if ( 'overdue' === $bucket ) {
			$meta_query[] = array( 'key' => '_zme_deadline', 'value' => $today, 'compare' => '<', 'type' => 'DATE' );
		}

		if ( 'due_soon' === $bucket ) {
			$settings = $this->settings();
			$soon     = gmdate( 'Y-m-d', current_time( 'timestamp' ) + ( HOUR_IN_SECONDS * absint( $settings['due_soon_hours'] ) ) );
			$meta_query[] = array( 'key' => '_zme_deadline', 'value' => array( $today, $soon ), 'compare' => 'BETWEEN', 'type' => 'DATE' );
		}

		return $this->query_assignments(
			array(
				'meta_query'     => $meta_query,
				'posts_per_page' => 'completed' === $bucket ? 10 : 20,
			)
		);
	}

	/**
	 * Render assignments table.
	 *
	 * @param array $assignments Assignments.
	 * @param bool  $show_creator Whether to show creator.
	 * @return void
	 */
	private function render_assignments_table( $assignments, $show_creator ) {
		if ( empty( $assignments ) ) {
			echo '<p class="zme-ed-muted">' . esc_html__( 'No assignments found.', 'zme-editorial-desk' ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped zme-ed-table zme-ed-widefat">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Assignment title', 'zme-editorial-desk' ); ?></th>
					<th><?php esc_html_e( 'Related post', 'zme-editorial-desk' ); ?></th>
					<th><?php esc_html_e( 'Assigned user', 'zme-editorial-desk' ); ?></th>
					<th><?php esc_html_e( 'Assignment type', 'zme-editorial-desk' ); ?></th>
					<th><?php esc_html_e( 'Status', 'zme-editorial-desk' ); ?></th>
					<th><?php esc_html_e( 'Priority', 'zme-editorial-desk' ); ?></th>
					<th><?php esc_html_e( 'Deadline', 'zme-editorial-desk' ); ?></th>
					<th><?php esc_html_e( 'Last updated', 'zme-editorial-desk' ); ?></th>
					<?php if ( $show_creator ) : ?>
						<th><?php esc_html_e( 'Created by', 'zme-editorial-desk' ); ?></th>
					<?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $assignments as $assignment ) : ?>
					<?php $meta = $this->assignment_meta( $assignment->ID ); ?>
					<tr>
						<td><a href="<?php echo esc_url( get_edit_post_link( $assignment->ID ) ); ?>"><?php echo esc_html( get_the_title( $assignment ) ); ?></a></td>
						<td><?php echo wp_kses_post( $this->related_post_link( $meta['related_post_id'] ) ); ?></td>
						<td><?php echo esc_html( $this->user_name( $meta['assigned_user_id'] ) ); ?></td>
						<td><?php echo esc_html( $this->label( $meta['type'], $this->types ) ); ?></td>
						<td class="status-<?php echo esc_attr( $meta['status'] ); ?>"><?php echo esc_html( $this->label( $meta['status'], $this->statuses ) ); ?></td>
						<td class="priority-<?php echo esc_attr( $meta['priority'] ); ?>"><?php echo esc_html( $this->label( $meta['priority'], $this->priorities ) ); ?></td>
						<td><?php echo esc_html( $this->deadline_label( $meta['deadline'] ) ); ?></td>
						<td><?php echo esc_html( get_the_modified_date( '', $assignment ) ); ?></td>
						<?php if ( $show_creator ) : ?>
							<td><?php echo esc_html( $this->user_name( $meta['created_by'] ) ); ?></td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Admin list table columns for CPT screen.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function assignment_columns( $columns ) {
		return array(
			'cb'            => $columns['cb'],
			'title'         => __( 'Assignment title', 'zme-editorial-desk' ),
			'related_post'  => __( 'Related post', 'zme-editorial-desk' ),
			'assigned_user' => __( 'Assigned user', 'zme-editorial-desk' ),
			'type'          => __( 'Assignment type', 'zme-editorial-desk' ),
			'status'        => __( 'Status', 'zme-editorial-desk' ),
			'priority'      => __( 'Priority', 'zme-editorial-desk' ),
			'deadline'      => __( 'Deadline', 'zme-editorial-desk' ),
			'created_by'    => __( 'Created by', 'zme-editorial-desk' ),
			'date'          => $columns['date'],
		);
	}

	/**
	 * Render CPT column content.
	 *
	 * @param string $column Column name.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function assignment_column_content( $column, $post_id ) {
		$meta = $this->assignment_meta( $post_id );

		switch ( $column ) {
			case 'related_post':
				echo wp_kses_post( $this->related_post_link( $meta['related_post_id'] ) );
				break;
			case 'assigned_user':
				echo esc_html( $this->user_name( $meta['assigned_user_id'] ) );
				break;
			case 'type':
				echo esc_html( $this->label( $meta['type'], $this->types ) );
				break;
			case 'status':
				echo esc_html( $this->label( $meta['status'], $this->statuses ) );
				break;
			case 'priority':
				echo esc_html( $this->label( $meta['priority'], $this->priorities ) );
				break;
			case 'deadline':
				echo esc_html( $this->deadline_label( $meta['deadline'] ) );
				break;
			case 'created_by':
				echo esc_html( $this->user_name( $meta['created_by'] ) );
				break;
		}
	}

	/**
	 * Restrict row actions for users viewing their own assignments.
	 *
	 * @param array   $actions Actions.
	 * @param WP_Post $post Post.
	 * @return array
	 */
	public function assignment_row_actions( $actions, $post ) {
		if ( self::POST_TYPE === $post->post_type && ! current_user_can( 'edit_others_posts' ) ) {
			return array_intersect_key( $actions, array( 'edit' => true ) );
		}

		return $actions;
	}

	/**
	 * Keep direct native assignment lists scoped for non-editors.
	 *
	 * @param WP_Query $query Query object.
	 * @return void
	 */
	public function restrict_assignment_admin_query( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || current_user_can( 'edit_others_posts' ) ) {
			return;
		}

		if ( self::POST_TYPE !== $query->get( 'post_type' ) ) {
			return;
		}

		if ( ! $this->user_can_view_own_assignments() ) {
			$query->set( 'post__in', array( 0 ) );
			return;
		}

		$query->set(
			'meta_query',
			array(
				array(
					'key'   => '_zme_assigned_user_id',
					'value' => get_current_user_id(),
				),
			)
		);
	}

	/**
	 * Allow assigned users to open their own assignment edit screens.
	 *
	 * @param array $allcaps All capabilities.
	 * @param array $caps Primitive caps.
	 * @param array $args Arguments.
	 * @param WP_User $user User.
	 * @return array
	 */
	public function allow_assignee_read_access( $allcaps, $caps, $args, $user ) {
		if ( empty( $args[0] ) || ! in_array( $args[0], array( 'edit_post', 'read_post' ), true ) || empty( $args[2] ) ) {
			return $allcaps;
		}

		$post_id = absint( $args[2] );
		if ( self::POST_TYPE !== get_post_type( $post_id ) || empty( $user->ID ) || ! $this->user_can_view_own_assignments() ) {
			return $allcaps;
		}

		$assigned_user_id = absint( get_post_meta( $post_id, '_zme_assigned_user_id', true ) );
		if ( $assigned_user_id === absint( $user->ID ) ) {
			foreach ( $caps as $cap ) {
				$allcaps[ $cap ] = true;
			}
		}

		return $allcaps;
	}

	/**
	 * Add dashboard widget.
	 *
	 * @return void
	 */
	public function dashboard_widget() {
		if ( current_user_can( 'edit_others_posts' ) || $this->user_can_view_own_assignments() ) {
			wp_add_dashboard_widget( 'zme_ed_dashboard', __( 'Editorial Desk', 'zme-editorial-desk' ), array( $this, 'render_dashboard_widget' ) );
		}
	}

	/**
	 * Render dashboard widget.
	 *
	 * @return void
	 */
	public function render_dashboard_widget() {
		if ( current_user_can( 'edit_others_posts' ) ) {
			$this->dashboard_list( __( 'Due today', 'zme-editorial-desk' ), $this->query_assignments( array( 'meta_query' => array( array( 'key' => '_zme_deadline', 'value' => current_time( 'Y-m-d' ), 'type' => 'DATE' ) ), 'posts_per_page' => 5 ) ) );
			$this->dashboard_list( __( 'Overdue', 'zme-editorial-desk' ), $this->query_assignments( array( 'meta_query' => array( array( 'key' => '_zme_deadline', 'value' => current_time( 'Y-m-d' ), 'compare' => '<', 'type' => 'DATE' ) ), 'posts_per_page' => 5 ) ) );
			$this->dashboard_list( __( 'Waiting for editor', 'zme-editorial-desk' ), $this->query_assignments( array( 'meta_query' => array( array( 'key' => '_zme_status', 'value' => 'waiting_for_editor' ) ), 'posts_per_page' => 5 ) ) );
			$this->dashboard_list( __( 'Recently completed', 'zme-editorial-desk' ), $this->query_assignments( array( 'meta_query' => array( array( 'key' => '_zme_status', 'value' => 'completed' ) ), 'posts_per_page' => 5 ) ) );
		} else {
			$user_id = get_current_user_id();
			$this->dashboard_list( __( 'My open assignments', 'zme-editorial-desk' ), $this->query_user_assignments( $user_id, 'open' ) );
			$this->dashboard_list( __( 'My overdue assignments', 'zme-editorial-desk' ), $this->query_user_assignments( $user_id, 'overdue' ) );
			$this->dashboard_list( __( 'My due-soon assignments', 'zme-editorial-desk' ), $this->query_user_assignments( $user_id, 'due_soon' ) );
		}
	}

	/**
	 * Render dashboard list.
	 *
	 * @param string $title List title.
	 * @param array  $assignments Assignments.
	 * @return void
	 */
	private function dashboard_list( $title, $assignments ) {
		echo '<h3>' . esc_html( $title ) . '</h3>';
		if ( empty( $assignments ) ) {
			echo '<p class="zme-ed-muted">' . esc_html__( 'None.', 'zme-editorial-desk' ) . '</p>';
			return;
		}

		echo '<ul class="zme-ed-dashboard-list">';
		foreach ( array_slice( $assignments, 0, 5 ) as $assignment ) {
			$meta = $this->assignment_meta( $assignment->ID );
			echo '<li><a href="' . esc_url( get_edit_post_link( $assignment->ID ) ) . '">' . esc_html( get_the_title( $assignment ) ) . '</a>';
			if ( $meta['deadline'] ) {
				echo ' <span class="zme-ed-muted">' . esc_html( $meta['deadline'] ) . '</span>';
			}
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Can current user comment on assignment?
	 *
	 * @param int $assignment_id Assignment ID.
	 * @return bool
	 */
	private function current_user_can_comment( $assignment_id ) {
		if ( current_user_can( 'edit_others_posts' ) ) {
			return true;
		}

		$settings = $this->settings();
		if ( empty( $settings['authors_can_comment'] ) ) {
			return false;
		}

		return absint( get_post_meta( $assignment_id, '_zme_assigned_user_id', true ) ) === get_current_user_id();
	}

	/**
	 * Can current non-editor view own assignments?
	 *
	 * @return bool
	 */
	private function user_can_view_own_assignments() {
		if ( current_user_can( 'edit_others_posts' ) ) {
			return true;
		}

		$settings = $this->settings();
		return is_user_logged_in() && current_user_can( 'read' ) && ! empty( $settings['authors_can_view'] );
	}

	/**
	 * Render select field.
	 *
	 * @param string $name Name.
	 * @param array  $options Options.
	 * @param string $selected Selected value.
	 * @param string $id Optional ID.
	 * @return void
	 */
	private function select_field( $name, $options, $selected, $id = '' ) {
		$id = $id ? $id : $name;
		echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $options as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '" ' . selected( (string) $selected, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Render user select.
	 *
	 * @param string $name Name.
	 * @param int    $selected Selected user ID.
	 * @param bool   $include_any Include any option.
	 * @return void
	 */
	private function user_select_field( $name, $selected, $include_any = false ) {
		$users = get_users(
			array(
				'fields'  => array( 'ID', 'display_name', 'user_login' ),
				'orderby' => 'display_name',
			)
		);

		echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
		if ( $include_any ) {
			echo '<option value="0">' . esc_html__( 'Any', 'zme-editorial-desk' ) . '</option>';
		} else {
			echo '<option value="0">' . esc_html__( 'Unassigned', 'zme-editorial-desk' ) . '</option>';
		}
		foreach ( $users as $user ) {
			echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( absint( $selected ), absint( $user->ID ), false ) . '>' . esc_html( $user->display_name ? $user->display_name : $user->user_login ) . '</option>';
		}
		echo '</select>';
	}

	/**
	 * Render related post select.
	 *
	 * @param string $name Name.
	 * @param int    $selected Selected post ID.
	 * @return void
	 */
	private function post_select_field( $name, $selected ) {
		if ( empty( $selected ) && ! empty( $_GET['zme_related_post'] ) ) {
			$selected = absint( $_GET['zme_related_post'] );
		}

		$posts = get_posts(
			array(
				'post_type'      => get_post_types( array( 'public' => true ), 'names' ),
				'post_status'    => array( 'draft', 'pending', 'future', 'publish', 'private' ),
				'posts_per_page' => 100,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);

		echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
		echo '<option value="0">' . esc_html__( 'None', 'zme-editorial-desk' ) . '</option>';
		foreach ( $posts as $post ) {
			printf(
				'<option value="%1$d" %2$s>%3$s</option>',
				absint( $post->ID ),
				selected( absint( $selected ), absint( $post->ID ), false ),
				esc_html( sprintf( '%s (%s)', get_the_title( $post ), get_post_status( $post ) ) )
			);
		}
		echo '</select>';
	}

	/**
	 * Get safe label for key.
	 *
	 * @param string $key Key.
	 * @param array  $options Options.
	 * @return string
	 */
	private function label( $key, $options ) {
		return isset( $options[ $key ] ) ? $options[ $key ] : __( 'Unknown', 'zme-editorial-desk' );
	}

	/**
	 * Validate a key.
	 *
	 * @param string $key Key.
	 * @param array  $options Options.
	 * @param string $default Default.
	 * @return string
	 */
	private function valid_key( $key, $options, $default ) {
		return isset( $options[ $key ] ) ? $key : $default;
	}

	/**
	 * User display name.
	 *
	 * @param int $user_id User ID.
	 * @return string
	 */
	private function user_name( $user_id ) {
		$user = get_userdata( absint( $user_id ) );
		return $user ? $user->display_name : __( 'Unassigned', 'zme-editorial-desk' );
	}

	/**
	 * Post title.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function post_title( $post_id ) {
		$post = get_post( absint( $post_id ) );
		return $post ? get_the_title( $post ) : __( 'none', 'zme-editorial-desk' );
	}

	/**
	 * Related post link.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function related_post_link( $post_id ) {
		$post = get_post( absint( $post_id ) );
		if ( ! $post ) {
			return esc_html__( 'None', 'zme-editorial-desk' );
		}

		return '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a><br><span class="zme-ed-muted">' . esc_html( get_post_status( $post ) ) . '</span>';
	}

	/**
	 * Deadline label.
	 *
	 * @param string $deadline Deadline date.
	 * @return string
	 */
	private function deadline_label( $deadline ) {
		if ( ! $deadline ) {
			return __( 'None', 'zme-editorial-desk' );
		}

		if ( $deadline < current_time( 'Y-m-d' ) ) {
			return sprintf(
				/* translators: %s: deadline date */
				__( '%s (overdue)', 'zme-editorial-desk' ),
				$deadline
			);
		}

		return $deadline;
	}

	/**
	 * Format a datetime.
	 *
	 * @param string $datetime MySQL datetime.
	 * @return string
	 */
	private function format_datetime( $datetime ) {
		$timestamp = strtotime( $datetime );
		if ( ! $timestamp ) {
			return '';
		}

		return date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}
}
