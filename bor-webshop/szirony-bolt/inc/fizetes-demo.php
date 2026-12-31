<?php
/** Demó bankkártyás fizetés: szimulált bankoldal, kártyaadatot NEM kér és nem tárol. */
defined( 'ABSPATH' ) || exit;

class Szirony_Demo_Kartya extends WC_Payment_Gateway {
	public function __construct() {
		$this->id                 = 'sz_demo_kartya';
		$this->method_title       = 'Bankkártya (DEMÓ)';
		$this->method_description = 'Csak bemutatóhoz. Élesben a Barion, a SimplePay vagy a Stripe bővítményt használd.';
		$this->has_fields         = false;
		$this->form_fields        = array( 'enabled' => array( 'title' => 'Bekapcsolva', 'type' => 'checkbox', 'default' => 'yes', 'label' => 'Csak demó módban látszik' ) );
		$this->init_settings();
		$this->enabled     = $this->get_option( 'enabled', 'yes' );
		$this->title       = 'Bankkártya (demó)';
		$this->description = 'Próbafizetés: egy szimulált bankoldalra irányítunk, kártyaadatot nem kérünk.';
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}
	public function is_available() { return parent::is_available() && '1' === szirony_opt( 'demo' ); }
	public function process_payment( $id ) {
		$o = wc_get_order( $id );
		$o->update_status( 'pending', 'Átirányítás a demó bankoldalra.' );
		return array( 'result' => 'success', 'redirect' => add_query_arg( array( 'sz-demo-bank' => $id, 'kulcs' => $o->get_order_key() ), home_url( '/' ) ) );
	}
}
add_filter( 'woocommerce_payment_gateways', function ( $g ) { $g[] = 'Szirony_Demo_Kartya'; return $g; } );
add_action( 'template_redirect', function () {
	if ( empty( $_GET['sz-demo-bank'] ) || '1' !== szirony_opt( 'demo' ) ) { return; } // phpcs:ignore
	$o = wc_get_order( absint( $_GET['sz-demo-bank'] ) ); // phpcs:ignore
	$k = isset( $_GET['kulcs'] ) ? sanitize_text_field( wp_unslash( $_GET['kulcs'] ) ) : ''; // phpcs:ignore
	if ( ! $o instanceof WC_Order || ! hash_equals( $o->get_order_key(), $k ) || 'sz_demo_kartya' !== $o->get_payment_method() ) { wp_die( 'Érvénytelen fizetési hivatkozás.', 403 ); }
	if ( ! $o->needs_payment() ) { wp_safe_redirect( $o->get_checkout_order_received_url() ); exit; }
	if ( isset( $_POST['dontes'], $_POST['_n'] ) && wp_verify_nonce( sanitize_key( $_POST['_n'] ), 'sz_bank_' . $o->get_id() ) ) {
		if ( 'ok' === $_POST['dontes'] ) {
			$o->payment_complete( 'DEMO-' . strtoupper( wp_generate_password( 10, false ) ) );
			WC()->cart->empty_cart();
			wp_safe_redirect( $o->get_checkout_order_received_url() );
		} else {
			$o->update_status( 'failed', 'Demó: a bank elutasította a fizetést.' );
			wc_add_notice( 'A bank elutasította a fizetést. Próbáld újra, vagy válassz másik fizetési módot.', 'error' );
			wp_safe_redirect( $o->get_checkout_payment_url() );
		}
		exit;
	}
	nocache_headers();
	?><!DOCTYPE html><html lang="hu"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="robots" content="noindex"><title>Demó bankoldal</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#e9edf2;font:17px/1.5 system-ui;color:#16202c}main{background:#fff;padding:36px;max-width:420px;width:calc(100% - 32px);box-sizing:border-box}h1{font-size:24px;margin:0 0 6px}b{font-size:30px;display:block;margin:20px 0}button{display:block;width:100%;min-height:48px;margin-top:10px;border:1px solid #16202c;background:#fff;font:inherit;cursor:pointer}button:first-of-type{background:#16202c;color:#fff}</style></head><body><main><h1>Demó bankoldal</h1>Ez egy szimuláció. Valódi pénzmozgás nincs, kártyaadatot nem kérünk.<b><?php echo wp_kses_post( $o->get_formatted_order_total() ); ?></b>Rendelés: <?php echo esc_html( $o->get_order_number() ); ?><form method="post"><?php wp_nonce_field( 'sz_bank_' . $o->get_id(), '_n' ); ?><button name="dontes" value="ok">Sikeres fizetés</button><button name="dontes" value="nem">Elutasított fizetés</button></form></main></body></html><?php
	exit;
}, 1 );
