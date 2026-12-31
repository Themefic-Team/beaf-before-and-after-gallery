<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

class BAFG_Widget extends WP_Widget {

    function __construct() {

        parent::__construct(
            'bafg_widget',  // Base ID
            'BEAF Slider'   // Name
        );

        add_action( 'widgets_init', function() {
            register_widget( 'bafg_widget' );
        });

    }

    public $args = array(
        'before_title'  => '<h4 class="widgettitle">',
        'after_title'   => '</h4>',
        'before_widget' => '<div class="widget-wrap">',
        'after_widget'  => '</div>'
    );

    /**
     * Shortcodes the "Enter Shortcode" field may hold, with the attributes each one accepts.
     *
     * Page builders (e.g. SiteOrigin Page Builder) let lower roles such as Contributors save
     * registered widgets and rely on update() to sanitize, so only these BEAF shortcodes are
     * accepted here. Anything else is discarded.
     *
     * @return array tag => list of allowed attribute names.
     */
    protected static function allowed_shortcodes() {
        $allowed = array(
            'bafg'                => array( 'id' ),
            'bafg_gallery'        => array( 'category', 'column', 'items', 'info' ),
            'bafg_filter_gallery' => array( 'categories', 'column', 'info' ),
            'bafg_preview'        => array( 'id' ),
        );

        $allowed = apply_filters( 'bafg_widget_allowed_shortcodes', $allowed );

        return is_array( $allowed ) ? $allowed : array();
    }

    /**
     * Turns a submitted shortcode into a safe, rebuilt BEAF shortcode, or '' when it is not one.
     *
     * The tag must be an allowed and registered BEAF shortcode, the value may hold no HTML or
     * nested brackets, and every attribute value is reduced to the characters BEAF uses
     * (IDs, term IDs, "all", "true", -1, comma lists) before the shortcode is rebuilt.
     *
     * @param mixed $raw Submitted or stored value.
     * @return string
     */
    public static function sanitize_shortcode( $raw ) {
        if ( ! is_scalar( $raw ) ) {
            return '';
        }

        $shortcode = trim( (string) $raw );

        if ( '' === $shortcode || ! preg_match( '/^\[\s*([A-Za-z0-9_-]+)((?:\s[^\[\]<>]*)?)\]$/', $shortcode, $matches ) ) {
            return '';
        }

        $tag     = strtolower( $matches[1] );
        $allowed = self::allowed_shortcodes();

        if ( ! isset( $allowed[ $tag ] ) || ! shortcode_exists( $tag ) ) {
            return '';
        }

        $atts = shortcode_parse_atts( trim( $matches[2] ) );
        $atts = is_array( $atts ) ? $atts : array();

        $output = '[' . $tag;
        foreach ( (array) $allowed[ $tag ] as $name ) {
            if ( ! isset( $atts[ $name ] ) || ! is_scalar( $atts[ $name ] ) ) {
                continue;
            }

            if ( 'id' === $name ) {
                $value = (string) absint( $atts[ $name ] );
                if ( '0' === $value ) {
                    continue;
                }
            } else {
                $value = preg_replace( '/[^A-Za-z0-9_,\- ]/', '', (string) $atts[ $name ] );
                $value = trim( $value );
            }

            if ( '' === $value ) {
                continue;
            }

            $output .= ' ' . sanitize_key( $name ) . '="' . $value . '"';
        }
        $output .= ']';

        return $output;
    }

    public function widget( $args, $instance ) {

        echo wp_kses_post($args['before_widget']);

        if ( ! empty( $instance['title'] ) ) {
            echo wp_kses_post($args['before_title']) . esc_html(apply_filters( 'widget_title', $instance['title'] )) . wp_kses_post($args['after_title']);
        }

        echo '<div class="textwidget">';

		// Values saved before this release were stored unsanitized, so check them again here.
		$shortcode = ! empty( $instance['bafg_shortcode'] ) ? self::sanitize_shortcode( $instance['bafg_shortcode'] ) : '';
		$post_id   = ! empty( $instance['bafg_post_id'] ) && is_scalar( $instance['bafg_post_id'] ) ? absint( $instance['bafg_post_id'] ) : 0;

		if ( '' !== $shortcode ) {
			echo do_shortcode( $shortcode );
		} elseif ( $post_id > 0 ) {
			echo do_shortcode( '[bafg id="' . $post_id . '"]' );
		}

        echo '</div>';
        echo wp_kses_post($args['after_widget']);

    }

    public function form( $instance ) {

        $title          = ! empty( $instance['title'] ) ? $instance['title'] : '';
        $bafg_post_id   = ! empty( $instance['bafg_post_id'] ) && is_scalar( $instance['bafg_post_id'] ) ? absint( $instance['bafg_post_id'] ) : '';
        $bafg_shortcode = ! empty( $instance['bafg_shortcode'] ) && is_scalar( $instance['bafg_shortcode'] ) ? $instance['bafg_shortcode'] : '';
        ?>
        <p>
        <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php echo esc_html__( 'Title:', 'beaf-before-and-after-gallery' ); ?></label>
            <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr( $this->get_field_id( 'bafg_post_id' ) ); ?>"><?php echo esc_html__( 'Select Slider:', 'beaf-before-and-after-gallery' ); ?></label>

            <?php
            $bafg_list = get_posts(array(
                'post_type' => 'bafg',
                'showposts' => 999,
            ));
            ?>

            <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'bafg_post_id' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'bafg_post_id' ) ); ?>">
                <option value=""><?php echo esc_html__('Select a Slider', 'beaf-before-and-after-gallery'); ?></option>
                <?php

				if (!empty($bafg_list) && !is_wp_error($bafg_list)) {
					foreach ($bafg_list as $post) {
						?>
						<option value="<?php echo esc_attr($post->ID); ?>" <?php selected($post->ID, $bafg_post_id); ?>><?php echo esc_html( $post->post_title ); ?></option>
						<?php
					}
				}
				?>
            </select>
        </p>
        <p><label><?php echo esc_html__( 'Or:', 'beaf-before-and-after-gallery' ); ?></label></p>
        <p>
        	<label for="<?php echo esc_attr( $this->get_field_id( 'bafg_shortcode' ) ); ?>"><?php echo esc_html__( 'Enter Shortcode:', 'beaf-before-and-after-gallery' ); ?></label>

            <input class="widefat" type="text" id="<?php echo esc_attr( $this->get_field_id( 'bafg_shortcode' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'bafg_shortcode' ) ); ?>" value="<?php echo esc_attr($bafg_shortcode); ?>">
        </p>
        <?php

    }

    public function update( $new_instance, $old_instance ) {

        $instance = array();

        $title     = ( ! empty( $new_instance['title'] ) && is_scalar( $new_instance['title'] ) ) ? (string) $new_instance['title'] : '';
        $post_id   = ( ! empty( $new_instance['bafg_post_id'] ) && is_scalar( $new_instance['bafg_post_id'] ) ) ? absint( $new_instance['bafg_post_id'] ) : 0;
        $shortcode = ! empty( $new_instance['bafg_shortcode'] ) ? self::sanitize_shortcode( $new_instance['bafg_shortcode'] ) : '';

        $instance['title']          = sanitize_text_field( wp_strip_all_tags( $title ) );
        // A slider ID is a positive integer; anything else is stored as empty.
        $instance['bafg_post_id']   = $post_id > 0 ? $post_id : '';
        // Only a whitelisted BEAF shortcode survives; anything else is stored as empty.
        $instance['bafg_shortcode'] = $shortcode;

        return $instance;
    }

}
$bafg_widget = new BAFG_Widget();
